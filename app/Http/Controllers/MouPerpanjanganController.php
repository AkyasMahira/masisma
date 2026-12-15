<?php

namespace App\Http\Controllers;

use App\Models\Mou;
use App\Models\MouPerpanjangan;
use App\Support\Notif;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pengajuan perpanjangan MoU/PKS:
 *  - instansi mengajukan dari menu MoU / PKS (+ konfirmasi WhatsApp ke Diklat)
 *  - Tim Diklat (admin) memeriksa data & berkas lalu ACC / tolak; saat ACC masa berlaku MoU diperbarui
 *  - setelah diputuskan, Diklat mengabari PIC instansi lewat WhatsApp
 */
class MouPerpanjanganController extends Controller
{
    // ================================================================ INSTANSI

    private function instansi()
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'instansi', 403, 'Halaman khusus akun instansi mitra.');
        abort_unless($user->mou, 403, 'Akun instansi ini belum terhubung ke data MOU.');
        return $user;
    }

    /** Form pengajuan perpanjangan (isian sama dengan form pengajuan MoU publik, terisi dari data MoU saat ini). */
    public function create()
    {
        $user = $this->instansi();
        $mou = $user->mou;
        $aktif = MouPerpanjangan::where('mou_id', $mou->id)->where('status', MouPerpanjangan::MENUNGGU)->first();
        if ($aktif) {
            return redirect()->route('instansi.mou')->with('error', 'Masih ada pengajuan perpanjangan ' . $aktif->kode() . ' yang menunggu ACC Diklat.');
        }
        $mulaiDefault = $mou->tanggal_keluar ? Carbon::parse($mou->tanggal_keluar)->addDay() : now();
        return view('instansi.perpanjangan_create', compact('mou', 'mulaiDefault'));
    }

    public function store(Request $request)
    {
        $user = $this->instansi();
        $mou = $user->mou;

        if (MouPerpanjangan::where('mou_id', $mou->id)->where('status', MouPerpanjangan::MENUNGGU)->exists()) {
            return redirect()->route('instansi.mou')->with('error', 'Masih ada pengajuan perpanjangan yang menunggu ACC Diklat. Tunggu keputusan atau batalkan dulu pengajuan tersebut.');
        }

        // Nama field sama dengan form pengajuan MoU publik
        $data = $request->validate([
            'nama_instansi'               => 'required|string|max:255',
            'jenis_instansi'              => 'required|string|in:Instansi Pemerintah,Instansi Swasta,Instansi Internasional,Lainnya',
            'jenis_instansi_lainnya'      => 'nullable|required_if:jenis_instansi,Lainnya|string|max:255',
            'alamat_instansi'             => 'nullable|string|max:1024',
            'no_pks'                      => 'nullable|string|max:255',
            'no_pks_instansi'             => 'nullable|string|max:255',
            'tanggal_masuk'               => 'required|date',
            'tanggal_keluar'              => 'required|date|after:tanggal_masuk',
            'rencana_kerja_sama'          => 'nullable|string|max:5000',
            'nama_pic_instansi'           => 'required|string|max:255',
            'nomor_kontak_pic'            => ['required', 'string', 'max:50', 'regex:/^[0-9+\-\s()]{8,}$/'],
            'surat_permohonan'            => 'required|file|mimes:pdf,doc,docx|max:5120',
            'sk_pengangkatan_pimpinan'    => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'sertifikat_akreditasi_prodi' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'draft_mou'                   => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'keterangan'                  => 'nullable|string|max:2000',
        ], [
            'tanggal_keluar.after'            => 'Tanggal keluar harus setelah tanggal masuk.',
            'nomor_kontak_pic.required'       => 'Nomor kontak (WhatsApp) PIC wajib diisi agar Diklat bisa mengabari hasilnya.',
            'nomor_kontak_pic.regex'          => 'Nomor kontak PIC tidak valid.',
            'nama_pic_instansi.required'      => 'Nama PIC instansi wajib diisi.',
            'surat_permohonan.required'       => 'Surat permohonan perpanjangan wajib diunggah.',
            'jenis_instansi_lainnya.required_if' => 'Sebutkan jenis instansi.',
        ]);

        $simpan = fn ($k) => $request->hasFile($k) ? $request->file($k)->store('mou_documents/perpanjangan', 'public') : null;

        $p = MouPerpanjangan::create([
            'mou_id'                      => $mou->id,
            'user_id'                     => $user->id,
            'tanggal_masuk_lama'          => $mou->tanggal_masuk,
            'tanggal_keluar_lama'         => $mou->tanggal_keluar,
            'nama_instansi'               => $data['nama_instansi'],
            'jenis_instansi'              => $data['jenis_instansi'],
            'jenis_instansi_lainnya'      => $data['jenis_instansi'] === 'Lainnya' ? ($data['jenis_instansi_lainnya'] ?? null) : null,
            'alamat_instansi'             => $data['alamat_instansi'] ?? null,
            'tanggal_mulai_usul'          => $data['tanggal_masuk'],
            'tanggal_berakhir_usul'       => $data['tanggal_keluar'],
            'no_pks_usul'                 => $data['no_pks'] ?? null,
            'no_pks_instansi'             => $data['no_pks_instansi'] ?? null,
            'rencana_kerja_sama'          => $data['rencana_kerja_sama'] ?? null,
            'nama_pic'                    => trim($data['nama_pic_instansi']),
            'kontak_pic'                  => trim($data['nomor_kontak_pic']),
            'catatan'                     => $data['keterangan'] ?? null,
            'surat_permohonan'            => $simpan('surat_permohonan'),
            'sk_pengangkatan_pimpinan'    => $simpan('sk_pengangkatan_pimpinan'),
            'sertifikat_akreditasi_prodi' => $simpan('sertifikat_akreditasi_prodi'),
            'draft_mou'                   => $simpan('draft_mou'),
            'status'                      => MouPerpanjangan::MENUNGGU,
        ]);

        Notif::keAdmin('mou_perpanjangan', 'Pengajuan perpanjangan MoU: ' . $p->namaInstansi(),
            'Usulan ' . $p->tanggal_mulai_usul->format('d/m/Y') . ' s/d ' . $p->tanggal_berakhir_usul->format('d/m/Y') . ' (' . $p->kode() . ')',
            route('mou.perpanjangan.index'), 'bi-arrow-repeat');

        return redirect()->route('instansi.mou')
            ->with('perpanjangan_wa', $p->id); // pop-up sukses + ajakan konfirmasi WA ditampilkan di halaman
    }

    /** Tandai sudah konfirmasi WA lalu buka WhatsApp ke Diklat. */
    public function konfirmasiWa(MouPerpanjangan $perpanjangan)
    {
        $user = $this->instansi();
        abort_unless($perpanjangan->mou_id === $user->mou_id, 404);

        if ($perpanjangan->menunggu() && !$perpanjangan->wa_dikonfirmasi_at) {
            $perpanjangan->forceFill(['wa_dikonfirmasi_at' => now()])->save();
        }
        return redirect()->away($perpanjangan->linkWaKeDiklat());
    }

    public function batal(MouPerpanjangan $perpanjangan)
    {
        $user = $this->instansi();
        abort_unless($perpanjangan->mou_id === $user->mou_id, 404);
        if (!$perpanjangan->menunggu()) {
            return back()->with('error', 'Pengajuan ini sudah diproses Diklat sehingga tidak bisa dibatalkan.');
        }
        $perpanjangan->update(['status' => MouPerpanjangan::DIBATALKAN]);
        return back()->with('success', 'Pengajuan perpanjangan ' . $perpanjangan->kode() . ' dibatalkan.');
    }

    // ================================================================ ADMIN (TIM DIKLAT)

    private function admin()
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin', 403);
    }

    public function index(Request $request)
    {
        $this->admin();
        $status = in_array($request->get('status'), ['menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'semua'], true)
            ? $request->get('status') : 'menunggu';

        $q = MouPerpanjangan::with(['mou', 'pengaju', 'pemroses']);
        if ($status !== 'semua') $q->where('status', $status);
        if ($request->filled('search')) {
            $cari = '%' . $request->search . '%';
            $q->whereHas('mou', fn ($m) => $m->where(fn ($w) => $w->where('nama_instansi', 'like', $cari)->orWhere('nama_universitas', 'like', $cari)));
        }
        $daftar = $q->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")->latest()->paginate(10)->withQueryString();

        $jumlah = MouPerpanjangan::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');

        return view('mou.perpanjangan', compact('daftar', 'status', 'jumlah'));
    }

    public function setujui(Request $request, MouPerpanjangan $perpanjangan)
    {
        $this->admin();
        if (!$perpanjangan->menunggu()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }
        $data = $request->validate([
            'tanggal_mulai'    => 'required|date',
            'tanggal_berakhir' => 'required|date|after:tanggal_mulai',
            'no_pks'           => 'nullable|string|max:255',
            'catatan_diklat'   => 'nullable|string|max:2000',
        ], ['tanggal_berakhir.after' => 'Tanggal berakhir harus setelah tanggal mulai.']);

        $mou = $perpanjangan->mou;
        abort_unless($mou, 404, 'Data MoU instansi tidak ditemukan.');

        DB::transaction(function () use ($perpanjangan, $mou, $data) {
            $perpanjangan->update([
                'status'                     => MouPerpanjangan::DISETUJUI,
                'tanggal_mulai_disetujui'    => $data['tanggal_mulai'],
                'tanggal_berakhir_disetujui' => $data['tanggal_berakhir'],
                'no_pks'                     => $data['no_pks'] ?? null,
                'catatan_diklat'             => $data['catatan_diklat'] ?? null,
                'diproses_oleh'              => auth()->id(),
                'diproses_at'                => now(),
            ]);

            // Data MoU diperbarui dengan isian pengajuan (yang kosong tidak menimpa data lama)
            $ubah = ['tanggal_masuk' => $data['tanggal_mulai'], 'tanggal_keluar' => $data['tanggal_berakhir']];
            if (!empty($data['no_pks'])) $ubah['no_pks'] = $data['no_pks'];
            $peta = [
                'nama_instansi' => 'nama_instansi', 'jenis_instansi' => 'jenis_instansi', 'jenis_instansi_lainnya' => 'jenis_instansi_lainnya',
                'alamat_instansi' => 'alamat_instansi', 'no_pks_instansi' => 'no_pks_instansi', 'rencana_kerja_sama' => 'rencana_kerja_sama',
                'nama_pic' => 'nama_pic_instansi', 'kontak_pic' => 'nomor_kontak_pic',
                // berkas terbaru menggantikan tautan dokumen di MoU (berkas lama tetap tersimpan)
                'surat_permohonan' => 'surat_permohonan', 'sk_pengangkatan_pimpinan' => 'sk_pengangkatan_pimpinan',
                'sertifikat_akreditasi_prodi' => 'sertifikat_akreditasi_prodi', 'draft_mou' => 'draft_mou',
            ];
            foreach ($peta as $dari => $ke) {
                if (filled($perpanjangan->$dari)) $ubah[$ke] = $perpanjangan->$dari;
            }
            $mou->update($ubah);
        });

        Log::info('Perpanjangan MoU disetujui', ['id' => $perpanjangan->id, 'mou_id' => $mou->id, 'oleh' => auth()->id(),
            'lama' => optional($perpanjangan->tanggal_keluar_lama)->toDateString(), 'baru' => $data['tanggal_berakhir']]);

        Notif::kirim(Notif::idInstansi($mou->id), 'mou_perpanjangan', 'Perpanjangan MoU disetujui',
            'MoU/PKS berlaku ' . Carbon::parse($data['tanggal_mulai'])->format('d/m/Y') . ' s/d ' . Carbon::parse($data['tanggal_berakhir'])->format('d/m/Y'),
            route('instansi.mou'), 'bi-patch-check');

        return back()->with('success', 'Perpanjangan MoU ' . $perpanjangan->namaInstansi() . ' disetujui, masa berlaku MoU sudah diperbarui. Kabari PIC instansi lewat WhatsApp.')
            ->with('wa_pic', $perpanjangan->id);
    }

    public function tolak(Request $request, MouPerpanjangan $perpanjangan)
    {
        $this->admin();
        if (!$perpanjangan->menunggu()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }
        $data = $request->validate(['catatan_diklat' => 'required|string|max:2000'],
            ['catatan_diklat.required' => 'Tuliskan alasan penolakan agar instansi tahu apa yang perlu diperbaiki.']);

        $perpanjangan->update([
            'status'         => MouPerpanjangan::DITOLAK,
            'catatan_diklat' => $data['catatan_diklat'],
            'diproses_oleh'  => auth()->id(),
            'diproses_at'    => now(),
        ]);

        Notif::kirim(Notif::idInstansi($perpanjangan->mou_id), 'mou_perpanjangan', 'Perpanjangan MoU ditolak',
            mb_substr($data['catatan_diklat'], 0, 200), route('instansi.mou'), 'bi-x-octagon');

        return back()->with('success', 'Pengajuan ' . $perpanjangan->kode() . ' ditolak. Kabari PIC instansi lewat WhatsApp.')
            ->with('wa_pic', $perpanjangan->id);
    }
}
