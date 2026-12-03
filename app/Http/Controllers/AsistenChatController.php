<?php

namespace App\Http\Controllers;

use App\Models\BookingRuangan;
use App\Models\Dispensasi;
use App\Models\Invoice;
use App\Models\Kegiatan;
use App\Models\Mahasiswa;
use App\Models\Mou;
use App\Models\Pengajuan;
use App\Models\PraPenelitian;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\PengaturanChatbot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * Asisten chat di semua dashboard (admin, kasir, karu, mahasiswa, instansi).
 * Persona: Sindi (pengguna perempuan) / Dika (pengguna laki-laki), berdasarkan users.jenis_kelamin.
 * Jawaban AI (Gemini) diberi konteks data milik akun itu sendiri saja, sesuai role.
 */
class AsistenChatController extends Controller
{
    private const MAKS_RIWAYAT = 12;   // jumlah pesan (user+bot) yang diingat per sesi
    private const SESI = 'asisten_riwayat';

    // ======================================================================
    // CHAT
    // ======================================================================

    public function kirim(Request $request)
    {
        $data = $request->validate(['pesan' => 'required|string|max:1000']);
        $user = Auth::user();

        if (!in_array($user->jenis_kelamin, ['L', 'P'], true)) {
            return response()->json(['butuh_jenis_kelamin' => true, 'balasan' => 'Pilih jenis kelamin dulu ya, supaya asistenmu bisa menyesuaikan.'], 422);
        }
        if (!PengaturanChatbot::aktif()) {
            return response()->json(['balasan' => 'Asisten chat sedang dinonaktifkan oleh admin.'], 503);
        }

        $persona = self::persona($user);
        $riwayat = array_slice((array) session(self::SESI, []), -self::MAKS_RIWAYAT);
        $riwayat[] = ['role' => 'user', 'text' => trim($data['pesan'])];

        $hasil = PengaturanChatbot::tanya($this->systemPrompt($user, $persona), $riwayat);

        if (!$hasil['ok']) {
            Log::warning('Asisten chat gagal (user #' . $user->id . '): ' . $hasil['error']);
            $pesan = PengaturanChatbot::token() ? 'Maaf, ' . $persona['nama'] . ' lagi susah tersambung ke server AI. Coba lagi sebentar lagi ya. 🙏'
                                                 : 'Asisten belum bisa menjawab karena token AI belum diatur admin.';
            return response()->json(['balasan' => e($pesan)], 503);
        }

        $riwayat[] = ['role' => 'model', 'text' => $hasil['text']];
        session([self::SESI => array_slice($riwayat, -self::MAKS_RIWAYAT)]);

        return response()->json(['balasan' => $this->render($hasil['text'])]);
    }

    public function reset()
    {
        session()->forget(self::SESI);
        return response()->json(['ok' => true]);
    }

    public function simpanJenisKelamin(Request $request)
    {
        $request->validate(['jenis_kelamin' => 'required|in:L,P']);
        $user = Auth::user();
        $user->jenis_kelamin = $request->jenis_kelamin;
        $user->save();
        session()->forget(self::SESI);

        $p = self::persona($user);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'persona' => $p]);
        }
        return back()->with('success', 'Jenis kelamin tersimpan. Asistenmu sekarang ' . $p['nama'] . '.');
    }

    /** Data persona untuk view & JSON. */
    public static function persona(?User $user): array
    {
        $lk = $user && $user->jenis_kelamin === 'L';
        return $lk
            ? ['kode' => 'dika', 'nama' => 'Dika', 'julukan' => 'Si Paling Disiplin', 'foto' => asset('images/chatbot/dika.png')]
            : ['kode' => 'sindi', 'nama' => 'Sindi', 'julukan' => 'Si Paling Administrasi', 'foto' => asset('images/chatbot/sindi.png')];
    }

    // ======================================================================
    // PENGATURAN (ADMIN)
    // ======================================================================

    public function pengaturan()
    {
        $d = PengaturanChatbot::baca();
        $token = PengaturanChatbot::token($d);
        $pengubah = !empty($d['diubah_oleh']) ? optional(User::find($d['diubah_oleh']))->name : null;

        $belumJk = User::whereNull('jenis_kelamin')->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('admin.pengaturan_chatbot', [
            'adaToken' => (bool) $token,
            'tokenSamar' => $token ? substr($token, 0, 4) . str_repeat('•', 8) . substr($token, -4) : null,
            'sumber' => !empty($d['token']) ? 'aplikasi' : ($token ? '.env' : null),
            'model' => PengaturanChatbot::model($d),
            'aktif' => PengaturanChatbot::aktif($d),
            'diubahAt' => $d['diubah_at'] ?? null,
            'pengubah' => $pengubah,
            'belumJk' => $belumJk,
        ]);
    }

    public function simpanPengaturan(Request $request)
    {
        $request->validate([
            'token' => 'nullable|string|max:300',
            'model' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9.\-]+$/i'],
            'aktif' => 'nullable|boolean',
        ], [
            'model.required' => 'Nama model wajib diisi.',
            'model.regex' => 'Nama model hanya boleh huruf, angka, titik dan strip.',
        ]);

        $token = trim((string) $request->token);
        $token = $token === '' ? null : $token;
        $uji = $token ?? PengaturanChatbot::token();
        if (!$uji) {
            return back()->withInput($request->except('token'))->withErrors(['token' => 'Token wajib diisi.']);
        }

        $hasil = PengaturanChatbot::tanya('Jawab hanya dengan kata: OK', [['role' => 'user', 'text' => 'tes']], $uji, $request->model);
        if (!$hasil['ok']) {
            $awal = !empty($hasil['sibuk']) ? 'Server Gemini sedang sibuk (semua model), token belum bisa diuji. Coba lagi beberapa menit lagi — ' : 'Token/model ditolak Gemini — ';
            return back()->withInput($request->except('token'))->withErrors(['token' => $awal . $hasil['error']]);
        }

        PengaturanChatbot::simpan($token, $request->model, $request->boolean('aktif'), auth()->id());
        Log::info('Pengaturan chatbot diganti oleh user #' . auth()->id() . ' (model ' . $request->model . ($token ? ', token baru' : '') . ')');

        if (!empty($hasil['cadangan'])) {
            return back()->with('success', 'Token valid dan pengaturan disimpan. Catatan: model ' . $request->model
                . ' sedang sibuk di server Google, jadi untuk sementara asisten otomatis memakai model cadangan ' . $hasil['model'] . '.');
        }
        return back()->with('success', 'Token berhasil diuji ke Gemini dan pengaturan disimpan.');
    }

    // ======================================================================
    // PROMPT & KONTEKS PER ROLE
    // ======================================================================

    private function systemPrompt(User $user, array $persona): string
    {
        $peran = [
            'admin' => 'Admin Diklat', 'kasir' => 'Kasir/Keuangan Diklat', 'ruangan' => 'Kepala Ruangan (Karu)',
            'kepala_ruangan' => 'Kepala Ruangan (Karu)', 'user' => 'Peserta didik (mahasiswa/peneliti)', 'instansi' => 'Perwakilan Kampus/Instansi',
        ][$user->role] ?? $user->role;

        $sapaan = $user->jenis_kelamin === 'L' ? 'Kak/Mas' : 'Kak/Mbak';
        $watak = $persona['kode'] === 'dika'
            ? 'Kamu Dika, maskot laki-laki "Si Paling Disiplin": semangat, tegas tapi ramah, suka mengingatkan soal jadwal, absensi dan etika di rumah sakit.'
            : 'Kamu Sindi, maskot perempuan "Si Paling Administrasi": hangat, teliti, jago urusan berkas, pengajuan, surat dan sertifikat.';

        $konteks = $this->konteks($user);
        $menu = $this->daftarMenu($user->role);
        $tgl = now()->locale('id')->translatedFormat('l, d F Y H:i');

        return <<<TXT
{$watak}
Kamu asisten di aplikasi Sindikat (Sistem Informasi Pendidikan, Pelatihan dan Penelitian) RSUD Simpang Lima Gumul, Kabupaten Kediri.
Sekarang: {$tgl} WIB.
Kamu sedang mengobrol dengan {$user->name}, perannya: {$peran}. Sapa dengan "{$sapaan}" atau namanya.

DATA MILIK PENGGUNA INI (hanya ini yang boleh kamu sebutkan; jangan mengarang angka/status lain):
{$konteks}

MENU YANG BISA DIBUKA PENGGUNA INI:
{$menu}

ATURAN UMUM DIKLAT:
- Peserta magang wajib orientasi (K3 & PPI) dan dilarang melakukan tindakan tanpa supervisi.
- Izin penelitian diproses 5–14 hari kerja; data pasien wajib de-identifikasi dan tidak boleh disebarkan.
- Ketidakhadiran harus diajukan lewat menu Dispensasi dan disetujui.

CARA MENJAWAB:
1. Bahasa Indonesia santai-sopan, singkat (maksimal sekitar 120 kata kecuali diminta rinci).
2. Format teks biasa. Boleh **tebal**, daftar dengan "- ", dan tautan menu dengan format [Nama Menu](/alamat) — HANYA alamat dari daftar menu di atas.
3. Jangan pakai HTML, tabel, atau judul markdown.
4. Bila data yang ditanya tidak ada di atas, katakan terus terang lalu arahkan ke menu yang sesuai atau ke admin Diklat.
5. Jangan pernah membuka data orang lain di luar data di atas, jangan meminta password, dan tolak permintaan di luar urusan diklat/rumah sakit dengan sopan.
TXT;
    }

    private function konteks(User $user): string
    {
        try {
            switch ($user->role) {
                case 'admin':
                    return $this->konteksAdmin();
                case 'kasir':
                    return $this->konteksKasir();
                case 'ruangan':
                case 'kepala_ruangan':
                    return $this->konteksKaru($user);
                case 'instansi':
                    return $this->konteksInstansi($user);
                case 'user':
                    return $this->konteksMahasiswa($user);
            }
        } catch (\Throwable $e) {
            Log::warning('Konteks asisten gagal (user #' . $user->id . '): ' . $e->getMessage());
        }
        return '- (Data ringkas belum tersedia.)';
    }

    private function konteksAdmin(): string
    {
        $hariIni = now()->toDateString();
        $aktif = Mahasiswa::where('status', Mahasiswa::STATUS_ACTIVE)->count();
        $pengajuan = Pengajuan::selectRaw('status, count(*) t')->groupBy('status')->pluck('t', 'status');
        $dispPending = Dispensasi::where('status', 'pending')->count();
        $bookingPending = BookingRuangan::where('status', 'pending')->count();
        $mouAktif = Mou::whereDate('tanggal_keluar', '>=', $hariIni)->count();
        $mouHabis = Mou::whereBetween('tanggal_keluar', [$hariIni, now()->addDays(60)->toDateString()])->pluck('nama_instansi')->filter()->take(10);
        $absenHariIni = \App\Models\Absensi::whereDate('created_at', $hariIni)->count();
        $belumJk = User::whereNull('jenis_kelamin')->count();

        $baris = [
            "- Mahasiswa magang aktif: {$aktif}",
            "- Absensi masuk hari ini: {$absenHariIni}",
            '- Pengajuan per status: ' . ($pengajuan->isEmpty() ? '-' : $pengajuan->map(fn ($t, $s) => "$s=$t")->implode(', ')),
            "- Dispensasi menunggu persetujuan: {$dispPending}",
            "- Booking ruangan instansi menunggu: {$bookingPending}",
            "- MoU aktif: {$mouAktif}" . ($mouHabis->isNotEmpty() ? ' (habis ≤60 hari: ' . $mouHabis->implode(', ') . ')' : ''),
            "- Akun yang belum mengisi jenis kelamin: {$belumJk}",
        ];
        try {
            $keg = Kegiatan::whereDate('tanggal_mulai', '>=', $hariIni)->orderBy('tanggal_mulai')->take(5)->get();
            if ($keg->isNotEmpty()) {
                $baris[] = '- Pelatihan terdekat: ' . $keg->map(fn ($k) => ($k->nama_kegiatan ?? $k->judul ?? 'Pelatihan') . ' (' . optional($k->tanggal_mulai ? \Carbon\Carbon::parse($k->tanggal_mulai) : null)->format('d/m/Y') . ')')->implode('; ');
            }
        } catch (\Throwable $e) { /* kolom kegiatan berbeda — lewati */ }
        try { $baris[] = '- Data pra-penelitian: ' . PraPenelitian::count(); } catch (\Throwable $e) {}
        return implode("\n", $baris);
    }

    private function konteksKasir(): string
    {
        $inv = Invoice::selectRaw('status, count(*) t')->groupBy('status')->pluck('t', 'status');
        return '- Invoice per status: ' . ($inv->isEmpty() ? 'belum ada' : $inv->map(fn ($t, $s) => "$s=$t")->implode(', '));
    }

    private function konteksKaru(User $user): string
    {
        $ruangan = Ruangan::where('user_id', $user->id)->first();
        if (!$ruangan) return '- Akun ini belum dihubungkan ke ruangan mana pun (hubungi admin Diklat).';

        $hariIni = now()->toDateString();
        $mhs = Mahasiswa::with('mou')
            ->whereHas('roomSequences', fn ($q) => $q->where('ruangan_id', $ruangan->id)->whereDate('start_date', '<=', $hariIni)->whereDate('end_date', '>=', $hariIni))
            ->get();
        $ids = $mhs->pluck('id');
        $sudahAbsen = $ids->isEmpty() ? collect() : \App\Models\Absensi::whereIn('mahasiswa_id', $ids)->whereDate('created_at', $hariIni)->pluck('mahasiswa_id')->unique();
        $dispPending = Dispensasi::untukRuangan($ruangan->id)->where('status', 'pending')->count();

        $baris = [
            "- Ruangan: {$ruangan->nm_ruangan}" . ($ruangan->kuota_ruangan ? " (kuota {$ruangan->kuota_ruangan})" : ''),
            '- Mahasiswa yang dijadwalkan di ruangan ini hari ini: ' . $mhs->count() . ', sudah absen masuk: ' . $sudahAbsen->count(),
            "- Dispensasi menunggu persetujuan Karu: {$dispPending}",
        ];
        if ($mhs->isNotEmpty()) {
            $baris[] = '- Daftar: ' . $mhs->take(40)->map(fn ($m) => $m->nm_mahasiswa . ' (' . ($m->univ_asal ?? '-') . ', ' . ($sudahAbsen->contains($m->id) ? 'sudah absen' : 'belum absen') . ')')->implode('; ');
        }
        return implode("\n", $baris);
    }

    private function konteksInstansi(User $user): string
    {
        $mou = $user->mou;
        if (!$mou) return '- Akun instansi belum terhubung ke MoU.';

        $nama = $mou->nama_instansi ?? $mou->nama_universitas;
        $booking = BookingRuangan::where('mou_id', $mou->id)->selectRaw('status, count(*) t')->groupBy('status')->pluck('t', 'status');
        $aktif = Mahasiswa::where('mou_id', $mou->id)->where('status', Mahasiswa::STATUS_ACTIVE)->get();

        $baris = [
            "- Instansi: {$nama}",
            '- Masa berlaku MoU sampai: ' . ($mou->tanggal_keluar ? \Carbon\Carbon::parse($mou->tanggal_keluar)->format('d/m/Y') : '-'),
            '- Booking ruangan per status: ' . ($booking->isEmpty() ? 'belum ada' : $booking->map(fn ($t, $s) => "$s=$t")->implode(', ')),
            '- Mahasiswa aktif dari instansi ini: ' . $aktif->count(),
        ];
        if ($aktif->isNotEmpty()) {
            $baris[] = '- Daftar: ' . $aktif->take(40)->map(fn ($m) => $m->nm_mahasiswa . ' (' . ($m->nama_ruangan_saat_ini ?: '-') . ', sisa ' . $m->sisa_hari . ')')->implode('; ');
        }
        return implode("\n", $baris);
    }

    private function konteksMahasiswa(User $user): string
    {
        $baris = [];
        $m = Mahasiswa::with(['mou', 'roomSequences.ruangan'])->where('user_id', $user->id)->latest()->first();

        if ($m) {
            $baris[] = "- Status magang: {$m->status}, instansi: " . ($m->univ_asal ?? '-') . ', prodi: ' . ($m->prodi ?? $user->program_studi ?? '-');
            $baris[] = '- Periode: ' . optional($m->tanggal_mulai)->format('d/m/Y') . ' s/d ' . optional($m->tanggal_berakhir)->format('d/m/Y') . ', sisa: ' . $m->sisa_hari;
            $baris[] = '- Ruangan saat ini: ' . ($m->nama_ruangan_saat_ini ?: '-');
            $jadwal = $m->roomSequences->sortBy('start_date')->map(fn ($s) => optional($s->ruangan)->nm_ruangan . ' ' . \Carbon\Carbon::parse($s->start_date)->format('d/m') . '–' . \Carbon\Carbon::parse($s->end_date)->format('d/m'));
            if ($jadwal->isNotEmpty()) $baris[] = '- Rolling ruangan: ' . $jadwal->implode('; ');

            $st = $m->statistik;
            $baris[] = "- Kehadiran: hadir {$st->hadir} dari target {$st->target_sekarang} hari sampai hari ini (alpha {$st->alpha}, dispensasi {$st->dispensasi_biasa}, lupa absen pulang {$st->lupa_pulang}), persentase {$m->absensi_percentage}%";

            $absen = \App\Models\Absensi::where('mahasiswa_id', $m->id)->whereDate('created_at', now()->toDateString())->latest()->first();
            $baris[] = '- Absen hari ini: ' . ($absen ? 'masuk ' . ($absen->jam_masuk ?? '-') . ', pulang ' . ($absen->jam_keluar ?: 'belum') : 'belum absen');

            $disp = Dispensasi::where('mahasiswa_id', $m->id)->latest()->take(3)->get();
            if ($disp->isNotEmpty()) {
                $baris[] = '- Dispensasi terakhir: ' . $disp->map(fn ($d) => \Carbon\Carbon::parse($d->tanggal_mulai)->format('d/m') . ' (' . $d->status . ')')->implode(', ');
            }
        } else {
            $baris[] = '- Belum terdaftar sebagai peserta magang aktif.';
        }

        $pengajuan = Pengajuan::where('user_id', $user->id)->latest()->take(5)->get();
        $baris[] = '- Pengajuan: ' . ($pengajuan->isEmpty() ? 'belum ada' : $pengajuan->map(fn ($p) => str_replace('_', ' ', $p->jenis) . ' = ' . $p->status . ' (' . $p->created_at->format('d/m/Y') . ')')->implode('; '));

        return implode("\n", $baris);
    }

    /** Menu (nama => path relatif) yang memang ada di sidebar role tersebut. */
    private function daftarMenu(string $role): string
    {
        $peta = [
            'admin' => [
                'Dashboard' => 'dashboard', 'Pengajuan User' => 'admin.pengajuan.index', 'Akun User' => 'users.index',
                'Data Mahasiswa' => 'mahasiswa.index', 'Ruangan' => 'ruangan.index', 'Dispensasi' => 'admin.dispensasi.index',
                'Riwayat Absensi' => 'absensi.index', 'Absensi Manual' => 'admin.absen_manual.index', 'Laporan Penilaian' => 'admin.laporan_penilaian',
                'MoU' => 'mou.index', 'Booking Instansi' => 'admin.booking.index', 'Pelatihan' => 'admin.kegiatan.index',
                'Data Penelitian' => 'pra-penelitian.index', 'Surat Balasan' => 'surat-balasan.index', 'Billing Invoice' => 'admin.invoices.index',
                'Pengaturan Email' => 'admin.pengaturan_email', 'Pengaturan Chatbot' => 'admin.pengaturan_chatbot',
            ],
            'kasir' => ['Dashboard' => 'dashboard', 'Billing Invoice' => 'admin.invoices.index'],
            'ruangan' => [
                'Dashboard Ruangan' => 'kepala_ruangan.dashboard', 'Dispensasi' => 'kepala_ruangan.dispensasi.index',
                'Kalender Ruangan' => 'kepala_ruangan.kalender', 'Setup Penilaian' => 'kepala_ruangan.penilaian.setup',
                'Laporan Penilaian' => 'kepala_ruangan.penilaian.laporan', 'Ganti Password' => 'akun.password',
            ],
            'user' => [
                'Dashboard' => 'dashboard', 'Orientasi Awal' => 'orientasi.index', 'Pengajuan' => 'pengajuan.index',
                'Dashboard Magang' => 'mahasiswa.dashboard', 'Ganti Password' => 'akun.password',
            ],
            'instansi' => [
                'Dashboard' => 'instansi.dashboard', 'Booking Ruangan' => 'instansi.booking.create',
                'Absensi Harian' => 'instansi.absensi_harian', 'Rekap & Laporan' => 'instansi.rekap',
            ],
        ];
        $peta['kepala_ruangan'] = $peta['ruangan'];

        $out = [];
        foreach ($peta[$role] ?? [] as $label => $nama) {
            if (Route::has($nama)) {
                try { $out[] = "- {$label}: " . route($nama, [], false); } catch (\Throwable $e) {}
            }
        }
        return $out ? implode("\n", $out) : '- Dashboard: /dashboard';
    }

    /** Teks AI -> HTML aman: escape semua, lalu izinkan **tebal**, daftar "- ", baris baru, dan tautan internal. */
    private function render(string $teks): string
    {
        $teks = str_replace(["\r\n", "\r"], "\n", trim($teks));
        $teks = preg_replace('/^#{1,6}\s*/m', '', $teks);
        $h = e($teks);

        $h = preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', $h);
        $h = preg_replace_callback('/\[([^\]\n]{1,80})\]\((\/[A-Za-z0-9_\-\/\.?=&amp;;]*)\)/', function ($m) {
            $href = html_entity_decode($m[2]);
            if (!preg_match('#^/[A-Za-z0-9_\-/.?=&]*$#', $href) || str_starts_with($href, '//')) return $m[1];
            return '<a href="' . e($href) . '">' . $m[1] . '</a>';
        }, $h);
        $h = preg_replace('/^\s*[-*•]\s+/m', '• ', $h);
        return nl2br($h, false);
    }
}
