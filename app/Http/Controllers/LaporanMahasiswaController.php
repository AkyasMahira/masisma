<?php

namespace App\Http\Controllers;

use App\Models\LaporanMahasiswa;
use App\Models\Mahasiswa;
use App\Models\RoomSequence;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\Notif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * "Lapor ke Diklat" — kanal laporan rahasia mahasiswa (pelecehan, perundungan, teman bolos, dll).
 *  - Mahasiswa: tidak perlu menulis nama; di halamannya laporan tampil sebagai "Anonim" dan
 *    tidak diteruskan ke karu / kampus / mahasiswa lain.
 *  - Admin Diklat: melihat identitas pelapor (dari akun) agar laporan bisa ditelusuri & ditindaklanjuti.
 */
class LaporanMahasiswaController extends Controller
{
    /* ===================== MAHASISWA ===================== */

    private function cekMahasiswa()
    {
        abort_unless(auth()->check() && auth()->user()->role === 'user', 403, 'Fitur lapor khusus akun mahasiswa.');
    }

    /** Ruangan praktik mahasiswa login (untuk pilihan lokasi kejadian). */
    public static function ruanganSaya()
    {
        $mhsIds = Mahasiswa::where('user_id', auth()->id())->pluck('id');
        $ids = RoomSequence::whereIn('mahasiswa_id', $mhsIds)->whereNotNull('ruangan_id')->distinct()->pluck('ruangan_id');
        $ids = $ids->merge(Mahasiswa::whereIn('id', $mhsIds)->whereNotNull('ruangan_id')->pluck('ruangan_id'))->unique();
        return Ruangan::whereIn('id', $ids)->orderBy('nm_ruangan')->pluck('nm_ruangan', 'id');
    }

    public function saya()
    {
        $this->cekMahasiswa();
        $laporan = LaporanMahasiswa::with('ruangan:id,nm_ruangan')->where('user_id', auth()->id())->orderByDesc('id')->get();
        // Tanggapan Diklat yang belum dibuka dianggap sudah dilihat begitu halaman ini dibuka
        return view('laporan_mahasiswa.saya', compact('laporan'));
    }

    public function store(Request $request)
    {
        $this->cekMahasiswa();

        // Batas per akun (semua pengguna lewat 1 IP NAT -> jangan per IP)
        $kunci = 'lapor-diklat:' . auth()->id();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);
            return back()->withInput()->with('error', 'Terlalu banyak laporan dalam waktu singkat. Coba lagi dalam ' . ceil($detik / 60) . ' menit, atau hubungi Tim Diklat langsung bila mendesak.');
        }

        $data = $request->validate([
            'kategori'         => ['required', Rule::in(array_keys(LaporanMahasiswa::KATEGORI))],
            'isi'              => 'required|string|min:10|max:5000',
            'ruangan_id'       => 'nullable|integer|exists:ruangans,id',
            'lokasi'           => 'nullable|string|max:150',
            'tanggal_kejadian' => 'nullable|date|before_or_equal:today',
            'lampiran'         => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf',
        ], [
            'kategori.required' => 'Pilih jenis laporan.',
            'isi.required'      => 'Ceritakan kejadiannya.',
            'isi.min'           => 'Ceritakan kejadiannya sedikit lebih lengkap (minimal 10 karakter).',
            'lampiran.max'      => 'Lampiran maksimal 5 MB.',
            'lampiran.mimes'    => 'Lampiran harus berupa foto (jpg/png/webp) atau PDF.',
            'tanggal_kejadian.before_or_equal' => 'Tanggal kejadian tidak boleh di masa depan.',
        ]);

        $mhs = Mahasiswa::where('user_id', auth()->id())->latest('id')->first();
        $lap = new LaporanMahasiswa([
            'kode'             => LaporanMahasiswa::buatKode(),
            'user_id'          => auth()->id(),
            'mahasiswa_id'     => optional($mhs)->id,
            'mou_id'           => optional($mhs)->mou_id,
            'kategori'         => $data['kategori'],
            'ruangan_id'       => $data['ruangan_id'] ?? null,
            'lokasi'           => $data['lokasi'] ?? null,
            'tanggal_kejadian' => $data['tanggal_kejadian'] ?? null,
            'isi'              => $data['isi'],
            'status'           => 'baru',
        ]);
        if ($request->hasFile('lampiran')) {
            // Disimpan di disk privat (bukan public) — hanya bisa diunduh admin lewat route ber-otorisasi
            $lap->lampiran_path = $request->file('lampiran')->store('laporan_mahasiswa', 'local');
        }
        $lap->save();
        RateLimiter::hit($kunci, 3600);

        // Lonceng untuk admin Diklat: tanpa isi laporan / identitas (cukup kategori & kode)
        Notif::kirim(
            User::where('role', 'admin')->pluck('id'), 'laporan_mahasiswa',
            'Laporan mahasiswa baru: ' . $lap->kategori_label, 'Kode ' . $lap->kode . ' — segera ditindaklanjuti.',
            route('admin.laporan_mahasiswa.show', $lap->id, false), 'bi-shield-exclamation'
        );

        return redirect()->route('laporan.saya')->with('success', 'Laporan terkirim dengan kode ' . $lap->kode . '. Laporan Anda bersifat rahasia dan hanya dibaca Tim Diklat.');
    }

    /* ===================== ADMIN ===================== */

    public function adminIndex(Request $request)
    {
        $q = LaporanMahasiswa::with(['pelapor:id,name,email', 'mahasiswa:id,nm_mahasiswa,prodi', 'mou:id,nama_instansi,nama_universitas', 'ruangan:id,nm_ruangan']);
        if ($request->filled('status'))   $q->where('status', $request->status);
        if ($request->filled('kategori')) $q->where('kategori', $request->kategori);
        if ($request->filled('q')) {
            $s = trim($request->q);
            $q->where(function ($w) use ($s) {
                $w->where('kode', 'like', "%$s%")->orWhere('isi', 'like', "%$s%")->orWhere('lokasi', 'like', "%$s%")
                  ->orWhereHas('pelapor', fn ($p) => $p->where('name', 'like', "%$s%"))
                  ->orWhereHas('mahasiswa', fn ($p) => $p->where('nm_mahasiswa', 'like', "%$s%"));
            });
        }
        $laporan = $q->orderByRaw("FIELD(status, 'baru', 'diproses', 'selesai')")->orderByDesc('id')->paginate(20)->withQueryString();

        $hitung = LaporanMahasiswa::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');
        $perKategori = LaporanMahasiswa::selectRaw('kategori, COUNT(*) n')->groupBy('kategori')->pluck('n', 'kategori');
        return view('admin.laporan_mahasiswa.index', compact('laporan', 'hitung', 'perKategori'));
    }

    public function adminShow($id)
    {
        $lap = LaporanMahasiswa::with(['pelapor', 'mahasiswa.mou', 'mahasiswa.roomSequences.ruangan', 'mou', 'ruangan', 'penangan'])->findOrFail($id);
        $lainDariPelapor = LaporanMahasiswa::where('user_id', $lap->user_id)->where('id', '!=', $lap->id)->orderByDesc('id')->get(['id', 'kode', 'kategori', 'status', 'created_at']);
        return view('admin.laporan_mahasiswa.show', compact('lap', 'lainDariPelapor'));
    }

    public function adminUpdate(Request $request, $id)
    {
        $lap = LaporanMahasiswa::findOrFail($id);
        $data = $request->validate([
            'status'           => ['required', Rule::in(array_keys(LaporanMahasiswa::STATUS))],
            'tanggapan'        => 'nullable|string|max:5000',
            'catatan_internal' => 'nullable|string|max:5000',
        ]);
        $tanggapanBaru = trim((string) ($data['tanggapan'] ?? '')) !== '' && $data['tanggapan'] !== $lap->tanggapan;
        $statusBerubah = $data['status'] !== $lap->status;

        $lap->fill($data);
        $lap->ditangani_oleh = auth()->id();
        if ($tanggapanBaru || $statusBerubah) $lap->ditanggapi_at = now();
        $lap->save();

        if ($tanggapanBaru || $statusBerubah) {
            Notif::kirim($lap->user_id, 'laporan_mahasiswa', 'Laporan ' . $lap->kode . ': ' . $lap->status_label,
                $tanggapanBaru ? 'Tim Diklat menanggapi laporan Anda.' : 'Status laporan Anda diperbarui.',
                route('laporan.saya', [], false), 'bi-shield-check');
        }
        return back()->with('success', 'Tindak lanjut laporan ' . $lap->kode . ' disimpan.');
    }

    public function lampiran($id)
    {
        $lap = LaporanMahasiswa::findOrFail($id);
        // Admin, atau pelapor sendiri
        abort_unless(auth()->user()->role === 'admin' || (int) $lap->user_id === (int) auth()->id(), 403);
        abort_unless($lap->lampiran_path && Storage::disk('local')->exists($lap->lampiran_path), 404, 'Lampiran tidak ditemukan.');
        return Storage::disk('local')->response($lap->lampiran_path, $lap->kode . '.' . pathinfo($lap->lampiran_path, PATHINFO_EXTENSION));
    }

    public function destroy($id)
    {
        $lap = LaporanMahasiswa::findOrFail($id);
        if ($lap->lampiran_path) Storage::disk('local')->delete($lap->lampiran_path);
        $lap->delete();
        return redirect()->route('admin.laporan_mahasiswa.index')->with('success', 'Laporan ' . $lap->kode . ' dihapus.');
    }
}
