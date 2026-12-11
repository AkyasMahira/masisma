<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Ruangan;
use App\Models\Mou;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class InvoiceController extends Controller
{
    /**
     * Tampilkan daftar invoice dengan filter dan pagination.
     */
 public function index(Request $request)
    {
        // 1. Tangkap semua request
        $search  = $request->get('search');
        $status  = $request->get('status');
        $jenis   = $request->get('jenis');
        $bulan   = $request->get('bulan');
        $tahun   = $request->get('tahun');
        
        // Default sorting: created_at, descending
        $sortBy  = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');

        // Setup Pagination Manual
        $page    = max(1, (int) $request->get('page', 1));
        $perPage = 10;
        $offset  = ($page - 1) * $perPage;

        $query = Invoice::query();

        // 2. Terapkan Filter
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('no_invoice', 'like', "%$search%")
                  ->orWhere('instansi', 'like', "%$search%")
                  ->orWhere('prodi', 'like', "%$search%");
            });
        }
        if ($status) { $query->where('status', $status); }
        if ($jenis)  { $query->where('jenis_kegiatan', $jenis); }
        if ($bulan)  { $query->whereMonth('created_at', $bulan); }
        if ($tahun)  { $query->whereYear('created_at', $tahun); }

        // 3. Hitung Data & Eksekusi Query
        $totalData  = $query->count();
        $totalPages = ceil($totalData / $perPage);
        
        // Pastikan array valid agar tidak error SQL Injection dari parameter URL
        $allowedSorts = ['created_at', 'no_invoice', 'jumlah_dibayarkan'];
        $sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'created_at';
        $sortDir = in_array(strtolower($sortDir), ['asc', 'desc']) ? $sortDir : 'desc';

        $invoices = $query->orderBy($sortBy, $sortDir)
                          ->offset($offset)
                          ->limit($perPage)
                          ->get();
        // Paginator standar agar tampilan pagination seragam dengan halaman lain
        $pager = new \Illuminate\Pagination\LengthAwarePaginator($invoices, $totalData, $perPage, $page,
            ['path' => $request->url(), 'query' => $request->except('page')]);

        return view('admin.invoices.index', compact(
            'invoices', 'pager', 'totalPages', 'page', 'search', 'totalData', 
            'status', 'jenis', 'bulan', 'tahun', 'sortBy', 'sortDir'
        ));
    }
    public function create()
    {
        $nextNo   = Invoice::generateNumber();
        $ruangans = Ruangan::orderBy('nm_ruangan', 'asc')->get();
        $mous     = Mou::orderBy('nama_instansi', 'asc')->get();
        
        return view('admin.invoices.create', compact('nextNo', 'ruangans', 'mous'));
    }

    /**
     * Simpan data invoice baru dengan status awal 'Perlu TTD'.
     */
public function store(Request $request)
{
    $request->validate([
        'items'                => 'required|array|min:1',
        'items.*.deskripsi'    => 'required|string|max:255',
        'items.*.jml_mhs'      => 'required|integer|min:0',
        'items.*.jml_minggu'   => 'required|integer|min:0',
        'items.*.harga_satuan' => 'required|numeric|min:0',
        'biaya_konsumsi'       => 'nullable|numeric|min:0',
    ], [
        'items.required' => 'Rincian biaya minimal 1 baris.',
        'items.min'      => 'Rincian biaya minimal 1 baris.',
    ]);

    // 1. Hitung subtotal per item & total di server (tidak memakai nilai subtotal/total dari form)
    $items = collect($request->input('items'))->values()->map(function ($item) {
        $jmlMhs    = (int) $item['jml_mhs'];
        $jmlMinggu = (int) $item['jml_minggu'];
        $harga     = (float) $item['harga_satuan'];
        return [
            'deskripsi'    => $item['deskripsi'],
            'jml_mhs'      => $jmlMhs,
            'jml_minggu'   => $jmlMinggu,
            'harga_satuan' => $harga,
            'subtotal'     => $jmlMhs * $jmlMinggu * $harga,
        ];
    });
    $totalHargaItems = $items->sum('subtotal');
    $biayaKonsumsi   = (float) ($request->biaya_konsumsi ?? 0);

    // 2. Ambil data dari baris pertama untuk memenuhi kolom jml_mhs, dsb (DB Lama)
    $firstItem = $items->first();

    // 3. Simpan dalam transaksi; nomor invoice dikunci (lockForUpdate) & dicoba ulang bila tetap bentrok
    $attempt = 0;
    while (true) {
        try {
            DB::transaction(function () use ($request, $items, $firstItem, $totalHargaItems, $biayaKonsumsi) {
                $invoice = Invoice::create([
                    'no_invoice'        => Invoice::generateNumber(),
                    'payment_token'     => (string) Str::uuid(),
                    'instansi'          => $request->instansi,
                    'prodi'             => $request->prodi,
                    'jenjang'           => $request->jenjang,
                    'jenis_kegiatan'    => $request->jenis_kegiatan,
                    'tgl_mulai'         => $request->tgl_mulai,
                    'tgl_akhir'         => $request->tgl_akhir,
                    'tgl_invoice'       => $request->tgl_invoice ?? now()->toDateString(),
                    'tgl_jatuh_tempo'   => $request->tgl_jatuh_tempo,
                    'penanggung_jawab'  => $request->penanggung_jawab,
                    'ruangan_ci'        => is_array($request->ruangan_ci) ? implode(', ', $request->ruangan_ci) : $request->ruangan_ci,
                    'biaya_konsumsi'    => $biayaKonsumsi,
                    'status'            => 'Perlu TTD',
                    'ttd_method'        => 'manual',

                    // --- SYARAT DATABASE LAMA ---
                    'total_harga'       => $totalHargaItems,
                    'jumlah_dibayarkan' => $totalHargaItems + $biayaKonsumsi, // Total Harga + Konsumsi
                    'jml_mhs'           => $firstItem['jml_mhs'],
                    'jml_minggu'        => $firstItem['jml_minggu'],
                    'harga_satuan'      => $firstItem['harga_satuan'],
                ]);

                // 4. Simpan rincian ke tabel invoice_items
                foreach ($items as $item) {
                    $invoice->items()->create($item);
                }
            });
            break;
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            if (++$attempt >= 3) {
                return back()->withInput()->with('error', 'Nomor invoice bentrok, silakan coba simpan lagi.');
            }
        }
    }

    return redirect()->route('admin.invoices.index')->with('success', "Invoice berhasil diterbitkan!");
}

    public function edit(Invoice $invoice)
    {
        $ruangans = Ruangan::orderBy('nm_ruangan', 'asc')->get();
        $mous     = Mou::orderBy('nama_instansi', 'asc')->get();
        $selectedRuangan = explode(', ', $invoice->ruangan_ci);

        return view('admin.invoices.edit', compact('invoice', 'ruangans', 'mous', 'selectedRuangan'));
    }

    // Pastikan import ini ada di atas

public function update(Request $request, Invoice $invoice)
{
    $request->validate([
        'items'                => 'required|array|min:1',
        'items.*.deskripsi'    => 'required|string|max:255',
        'items.*.jml_mhs'      => 'required|integer|min:0',
        'items.*.jml_minggu'   => 'required|integer|min:0',
        'items.*.harga_satuan' => 'required|numeric|min:0',
        'biaya_konsumsi'       => 'nullable|numeric|min:0',
        'status'               => 'nullable|in:Perlu TTD,Menunggu Pembayaran,Proses,Selesai,Batal',
        'ruangan_ci'           => 'nullable|array',
        'tgl_mulai'            => 'nullable|date',
        'tgl_akhir'            => 'nullable|date',
        'tgl_jatuh_tempo'      => 'nullable|date',
    ], [
        'items.required' => 'Rincian biaya minimal 1 baris.',
        'items.min'      => 'Rincian biaya minimal 1 baris.',
    ]);

    // Subtotal & total dihitung di server (nilai subtotal/total dari form diabaikan)
    $items = collect($request->input('items'))->values()->map(function ($item) {
        $jmlMhs = (int) $item['jml_mhs'];
        $jmlMinggu = (int) $item['jml_minggu'];
        $harga = (float) $item['harga_satuan'];
        return [
            'deskripsi'    => $item['deskripsi'],
            'jml_mhs'      => $jmlMhs,
            'jml_minggu'   => $jmlMinggu,
            'harga_satuan' => $harga,
            'subtotal'     => $jmlMhs * $jmlMinggu * $harga,
        ];
    });

    \DB::transaction(function () use ($request, $invoice, $items) {
        $totalHargaItems = $items->sum('subtotal');
        $biayaKonsumsi = (float) ($request->biaya_konsumsi ?? 0);
        $firstItem = $items->first();

        // 1. Data utama: hanya kolom yang ada di form edit (nomor, token, TTD, bukti bayar tidak bisa diubah dari sini)
        $data = $request->only(['jenis_kegiatan', 'jenjang', 'prodi', 'instansi', 'tgl_mulai', 'tgl_akhir', 'tgl_jatuh_tempo', 'status', 'penanggung_jawab']);
        if ($request->has('ruangan_ci')) {
            $data['ruangan_ci'] = implode(', ', (array) $request->ruangan_ci);
        }
        $data['biaya_konsumsi']    = $biayaKonsumsi;
        $data['jumlah_dibayarkan'] = $totalHargaItems + $biayaKonsumsi;

        // --- SYARAT DATABASE LAMA ---
        $data['total_harga']  = $totalHargaItems;
        $data['jml_mhs']      = $firstItem['jml_mhs'];
        $data['jml_minggu']   = $firstItem['jml_minggu'];
        $data['harga_satuan'] = $firstItem['harga_satuan'];

        $invoice->update($data);

        // 2. Update rincian (milik invoice ini saja)
        $invoice->items()->delete();
        foreach ($items as $item) {
            $invoice->items()->create($item);
        }
    });

    return redirect()->route('admin.invoices.index')->with('success', 'Data invoice diperbarui!');
}
public function report(Request $request)
{
    // Default rentang tanggal (awal bulan s/d hari ini)
    $startDate = $request->get('start_date', date('Y-m-01'));
    $endDate = $request->get('end_date', date('Y-m-d'));

    $query = Invoice::whereBetween('tgl_invoice', [$startDate, $endDate]);

    // Clone query untuk statistik agar tidak terpengaruh pagination jika nanti ditambah
    $statsQuery = clone $query;

    // 1. Total Billing (Semua yang tidak batal)
    $totalBilling = $statsQuery->where('status', '!=', 'Batal')->sum('jumlah_dibayarkan');

    // 2. Billing Bayar (Selesai/Lunas)
    $totalPaid = Invoice::whereBetween('tgl_invoice', [$startDate, $endDate])
                ->where('status', 'Selesai')->sum('jumlah_dibayarkan');

    // 3. Billing Belum Bayar (Perlu TTD, Menunggu, Proses)
    $totalUnpaid = Invoice::whereBetween('tgl_invoice', [$startDate, $endDate])
                ->whereIn('status', ['Perlu TTD', 'Menunggu Pembayaran', 'Proses'])
                ->sum('jumlah_dibayarkan');

    // 4. Billing Aktual (Uang yang benar-benar masuk berdasarkan tgl_pembayaran)
    $billingAktual = Invoice::whereBetween('tgl_pembayaran', [$startDate, $endDate])
                    ->where('status', 'Selesai')->sum('jumlah_dibayarkan');

    $invoices = $query->orderBy('tgl_invoice', 'desc')->get();

    return view('admin.invoices.report', compact(
        'invoices', 'totalBilling', 'totalPaid', 'totalUnpaid', 'billingAktual', 'startDate', 'endDate'
    ));
}
/**
 * Cetak PDF untuk Publik (Tanpa Login)
 */
public function publicPrint($token)
{
    // Cari invoice berdasarkan token, bukan ID (lebih aman)
    $invoice = Invoice::where('payment_token', $token)->firstOrFail();
    
    // Kita panggil fungsi print yang sudah ada supaya tidak nulis kode double
    return $this->print($invoice);
}
    public function updateStatus(Request $request, Invoice $invoice)
    {
        $invoice->update(['status' => $request->status]);
        return back()->with('success', 'Status invoice diperbarui!');
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->bukti_bayar) {
            Storage::disk('public')->delete($invoice->bukti_bayar);
        }
        if ($invoice->signature_path) {
            Storage::disk('public')->delete($invoice->signature_path);
        }
        $invoice->delete();
        return back()->with('success', 'Invoice berhasil dihapus!');
    }

    /**
     * Cetak Invoice ke PDF.
     * REVISI 4: Load relasi 'items' agar foreach tidak error.
     */
    public function print(Invoice $invoice)
    {
        // Pastikan items dimuat (Eager Loading)
        $invoice->load('items'); 

        $terbilang = ucwords($this->penyebut($invoice->jumlah_dibayarkan)) . " Rupiah";

        // Logo Base64
        $logoPath = public_path('logors.png');
        $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));

        // Stempel Base64
        $stempelBase64 = $logoBase64; 

        // Signature Base64
        $signatureBase64 = null;
        if ($invoice->ttd_method == 'digital') {
            if ($invoice->signature_path && Storage::disk('public')->exists($invoice->signature_path)) {
                $sigData = Storage::disk('public')->get($invoice->signature_path);
                $signatureBase64 = 'data:image/png;base64,' . base64_encode($sigData);
            } else {
                $ttdStatis = public_path('img/ttd_bendahara.png');
                if(file_exists($ttdStatis)){
                    $signatureBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($ttdStatis));
                }
            }
        }

        $pdf = Pdf::loadView('admin.invoices.print', compact(
            'invoice', 'terbilang', 'logoBase64', 'stempelBase64', 'signatureBase64'
        ));
        
        return $pdf->stream(\App\Support\NamaFile::aman('Invoice-' . $invoice->no_invoice . '.pdf'));
    }

    /**
     * Verifikasi Invoice + Simpan E-Signature.
     */
    public function verify(Request $request, Invoice $invoice)
    {
        $request->validate(['ttd_method' => 'required']);

        // Hanya status 'Perlu TTD' (-> Menunggu Pembayaran) dan 'Proses' (-> Selesai) yang bisa diverifikasi
        if (!in_array($invoice->status, ['Perlu TTD', 'Proses'], true)) {
            return back()->with('error', 'Invoice dengan status "' . $invoice->status . '" tidak dapat diverifikasi.');
        }

        $signaturePath = $invoice->signature_path;

        if ($request->ttd_method == 'digital' && $request->signature) {
            $image_base64 = (string) $request->signature;
            if (!preg_match('#^data:image/(png|jpe?g);base64,([A-Za-z0-9+/=\s]+)$#', $image_base64, $m)) {
                return back()->with('error', 'Format tanda tangan digital tidak valid.');
            }
            $image_base64_decode = base64_decode($m[2], true);
            if ($image_base64_decode === false || $image_base64_decode === '') {
                return back()->with('error', 'Format tanda tangan digital tidak valid.');
            }

            $fileName = 'signature_' . $invoice->id . '_' . time() . '_' . \Illuminate\Support\Str::random(12) . '.png';
            $signaturePath = 'signatures/' . $fileName;

            Storage::disk('public')->put($signaturePath, $image_base64_decode);
        }

        // Jika diverifikasi dari status 'Perlu TTD', ubah ke 'Menunggu Pembayaran'
        // Jika diverifikasi dari status 'Proses' (bukti bayar sudah ada), ubah ke 'Selesai'
        $newStatus = ($invoice->status == 'Proses') ? 'Selesai' : 'Menunggu Pembayaran';

        $invoice->update([
            'ttd_method'     => $request->ttd_method,
            'signature_path' => $signaturePath,
            'status'         => $newStatus,
        ]);

        return back()->with('success', 'Invoice berhasil ditandatangani & diverifikasi!');
    }

    public function publicPayment($token)
    {
        $invoice = Invoice::where('payment_token', $token)->firstOrFail();
        return view('public.payment_upload', compact('invoice'));
    }

  public function submitPayment(Request $request, $token)
{
    $invoice = Invoice::where('payment_token', $token)->firstOrFail();

    if ($invoice->status !== 'Menunggu Pembayaran') {
        return back()->with('error', 'Bukti pembayaran hanya dapat diunggah saat invoice berstatus Menunggu Pembayaran.');
    }

    // 1. TAMBAHKAN PENGECEKAN JATUH TEMPO DI SINI
    if (\Carbon\Carbon::parse($invoice->tgl_jatuh_tempo)->endOfDay()->isPast()) {
        return back()->with('error', 'Gagal upload: Batas waktu pembayaran (Jatuh Tempo) sudah lewat.');
    }

    // Lanjut ke validasi normal jika belum expired
    $request->validate([
        'bank' => 'required',
        'bukti_bayar' => 'required|image|max:1024' // Pastikan max 1024 KB (1MB) sesuai validasi JS
    ]);

    if ($request->hasFile('bukti_bayar')) {
        $path = $request->file('bukti_bayar')->store('bukti_transfer', 'public');

        // Hapus bukti lama (disimpan di disk public)
        if ($invoice->bukti_bayar && $invoice->bukti_bayar !== $path) {
            Storage::disk('public')->delete($invoice->bukti_bayar);
        }

        $invoice->update([
            'bukti_bayar'    => $path,
            'bank'           => $request->bank,
            'status'         => 'Proses',
            'tgl_pembayaran' => now()
        ]);
    }

    return back()->with('success', 'Bukti berhasil diunggah! Mohon tunggu verifikasi admin.');
}

    private function penyebut($nilai) {
        $nilai = abs($nilai);
        $huruf = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
        $temp = "";
        if ($nilai < 12) { $temp = " ". $huruf[$nilai]; } 
        else if ($nilai < 20) { $temp = $this->penyebut($nilai - 10). " belas"; } 
        else if ($nilai < 100) { $temp = $this->penyebut($nilai/10)." puluh". $this->penyebut($nilai % 10); } 
        else if ($nilai < 200) { $temp = " seratus" . $this->penyebut($nilai - 100); } 
        else if ($nilai < 1000) { $temp = $this->penyebut($nilai/100) . " ratus" . $this->penyebut($nilai % 100); } 
        else if ($nilai < 2000) { $temp = " seribu" . $this->penyebut($nilai - 1000); } 
        else if ($nilai < 1000000) { $temp = $this->penyebut($nilai/1000) . " ribu" . $this->penyebut($nilai % 1000); } 
        else if ($nilai < 1000000000) { $temp = $this->penyebut($nilai/1000000) . " juta" . $this->penyebut($nilai % 1000000); }
        return $temp;
    }
}