<?php

namespace App\Support;

use App\Models\BookingRuangan;
use App\Models\Dispensasi;
use App\Models\Invoice;
use App\Models\Mahasiswa;
use App\Models\Mou;
use App\Models\Pengajuan;
use App\Models\PraPenelitian;
use App\Models\Presentasi;
use App\Models\RoomSequence;
use App\Models\Ruangan;
use App\Models\SuratBalasan;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;

/**
 * Badge angka di menu sidebar: jumlah data baru / berubah sejak akun terakhir membuka menu itu.
 * Membuka menu (path halaman diawali path menu) = menandai sudah dilihat -> badge hilang.
 * Akun yang belum pernah membuka sebuah menu mulai dihitung sejak badge pertama kali dihitung
 * (supaya tidak langsung muncul ribuan data lama).
 */
class BadgeMenu
{
    private static ?array $hasil = null;

    /** Definisi menu per role: kunci => [nama route, fungsi hitung(User, Carbon $sejak): int]. */
    private static function definisi(User $u): array
    {
        $baru = fn ($q, $sejak, $kolom = 'updated_at') => $q->where($kolom, '>', $sejak)->count();
        // Data milik sendiri: hanya hitung bila diubah pihak lain setelah dibuat (status, catatan, dll.)
        $berubah = fn ($q, $sejak) => $q->where('updated_at', '>', $sejak)->whereColumn('updated_at', '>', 'created_at')->count();

        switch ($u->role) {
            case 'admin':
            case 'kasir':
                $d = [
                    'invoice' => ['admin.invoices.index', fn ($s) => $baru(Invoice::query(), $s)],
                ];
                if ($u->role === 'kasir') return $d;
                return $d + [
                    'akun_user' => ['users.index', fn ($s) => $baru(User::whereIn('role', ['user', 'instansi']), $s, 'created_at')],
                    'pengajuan' => ['admin.pengajuan.index', fn ($s) => $baru(Pengajuan::query(), $s)],
                    'mou' => ['mou.index', fn ($s) => $baru(Mou::query(), $s)],
                    // Perpanjangan MoU: selalu jumlah yang MENUNGGU ACC
                    'mou_perpanjangan' => ['mou.perpanjangan.index', fn ($s) => \App\Models\MouPerpanjangan::where('status', 'menunggu')->count(), true],
                    'booking' => ['admin.booking.index', fn ($s) => $baru(BookingRuangan::query(), $s)],
                    'mahasiswa' => ['mahasiswa.index', fn ($s) => $baru(Mahasiswa::query(), $s, 'created_at')],
                    'dispensasi' => ['admin.dispensasi.index', fn ($s) => $baru(Dispensasi::query(), $s)],
                    'pra_penelitian' => ['pra-penelitian.index', fn ($s) => $baru(PraPenelitian::query(), $s)],
                    'surat_balasan' => ['surat-balasan.index', fn ($s) => $baru(SuratBalasan::query(), $s, 'created_at')],
                    'presentasi' => ['admin.presentasi.index', fn ($s) => $baru(Presentasi::query(), $s)],
                    // Laporan mahasiswa: selalu jumlah yang BELUM ditindaklanjuti (status baru)
                    'laporan_mahasiswa' => ['admin.laporan_mahasiswa.index', fn ($s) => \App\Models\LaporanMahasiswa::where('status', 'baru')->count(), true],
                ];

            case 'ruangan':
            case 'kepala_ruangan':
                $ruanganIds = Ruangan::where('user_id', $u->id)->pluck('id');
                return [
                    'karu_dashboard' => ['kepala_ruangan.dashboard', fn ($s) => $baru(RoomSequence::whereIn('ruangan_id', $ruanganIds), $s, 'created_at')],
                    // Dispensasi: tetap jumlah yang MENUNGGU keputusan (bukan sejak dilihat)
                    'karu_dispensasi' => ['kepala_ruangan.dispensasi.index', fn ($s) => $ruanganIds->sum(fn ($id) => Dispensasi::untukRuangan($id)->where('status', 'pending')->count()), true],
                ];

            case 'instansi':
                $mouId = $u->mou_id;
                return [
                    'instansi_dashboard' => ['instansi.dashboard', fn ($s) => $mouId ? $baru(Mahasiswa::where('mou_id', $mouId), $s, 'created_at') : 0],
                    'instansi_booking' => ['instansi.booking.create', fn ($s) => $mouId ? $berubah(BookingRuangan::where('mou_id', $mouId), $s) : 0],
                    'instansi_mou' => ['instansi.mou', fn ($s) => $mouId ? $berubah(\App\Models\MouPerpanjangan::where('mou_id', $mouId), $s) : 0],
                ];

            case 'user':
                $mhsIds = Mahasiswa::where('user_id', $u->id)->pluck('id');
                return [
                    'mhs_pengajuan' => ['pengajuan.index', fn ($s) => $berubah(Pengajuan::where('user_id', $u->id), $s)],
                    'mhs_magang' => ['mahasiswa.dashboard', fn ($s) => $berubah(Dispensasi::whereIn('mahasiswa_id', $mhsIds), $s)
                        + $baru(RoomSequence::whereIn('mahasiswa_id', $mhsIds), $s, 'created_at')
                        + (PesanMahasiswa::belumDibaca($mhsIds->all()) ? 1 : 0)],
                    'mhs_lapor' => ['laporan.saya', fn ($s) => $berubah(\App\Models\LaporanMahasiswa::where('user_id', $u->id), $s)],
                    'mhs_penelitian' => ['pengajuan.detail', fn ($s) => $berubah(PraPenelitian::where('user_id', $u->id), $s)
                        + $berubah(Presentasi::where('user_id', $u->id), $s), false, ['jenis' => 'pra_penelitian']],
                ];
        }
        return [];
    }

    /** @return array<string,int> kunci menu => jumlah badge */
    public static function untuk(?User $u = null): array
    {
        if (self::$hasil !== null) return self::$hasil;
        $u = $u ?? auth()->user();
        if (!$u) return self::$hasil = [];

        try {
            $def = self::definisi($u);
            if (!$def) return self::$hasil = [];

            $dilihat = DB::table('menu_dilihat')->where('user_id', $u->id)->pluck('dilihat_at', 'kunci');
            $now = now();
            $path = trim(request()->path(), '/');
            $baruDitandai = false;

            foreach ($def as $kunci => $d) {
                $menuPath = trim((string) parse_url(route($d[0], $d[3] ?? []), PHP_URL_PATH), '/');
                $sedangDibuka = request()->isMethod('GET') && ($path === $menuPath || str_starts_with($path, $menuPath . '/'));
                if ($sedangDibuka || !isset($dilihat[$kunci])) {
                    DB::table('menu_dilihat')->upsert([['user_id' => $u->id, 'kunci' => $kunci, 'dilihat_at' => $now]], ['user_id', 'kunci'], ['dilihat_at']);
                    $dilihat[$kunci] = $now;
                    $baruDitandai = true;
                }
            }
            if ($baruDitandai) { try { Cache::forget('badge_menu:' . $u->id); } catch (\Throwable $e) { /* abaikan */ } }

            // Hitungan di-cache 45 detik agar tiap pindah halaman tidak menjalankan belasan query
            $kunciCache = 'badge_menu:' . $u->id;
            $hitung = function () use ($def, $dilihat) {
                $out = [];
                foreach ($def as $kunci => $d) {
                    $out[$kunci] = (int) ($d[1])(\Carbon\Carbon::parse($dilihat[$kunci]));
                }
                return $out;
            };
            try {
                $hasil = Cache::remember($kunciCache, 45, $hitung);
            } catch (\Throwable $e) {
                // Cache tidak bisa ditulis (mis. izin folder): tetap hitung langsung
                $hasil = $hitung();
            }
            // Menu yang sedang dibuka selalu 0 (kecuali badge jenis "menunggu keputusan")
            foreach ($def as $kunci => $d) {
                $menuPath = trim((string) parse_url(route($d[0], $d[3] ?? []), PHP_URL_PATH), '/');
                if (empty($d[2]) && ($path === $menuPath || str_starts_with($path, $menuPath . '/'))) $hasil[$kunci] = 0;
            }
            return self::$hasil = $hasil;
        } catch (\Throwable $e) {
            Log::warning('Badge menu gagal dihitung: ' . $e->getMessage());
            return self::$hasil = [];
        }
    }

    /** Badge kecil untuk satu menu atau jumlah beberapa menu (menu induk/dropdown). */
    public static function html($kunci, string $kelas = ''): HtmlString
    {
        $b = self::untuk();
        $n = array_sum(array_map(fn ($k) => $b[$k] ?? 0, (array) $kunci));
        if ($n <= 0) return new HtmlString('');
        $teks = $n > 99 ? '99+' : (string) $n;
        return new HtmlString('<span class="sb-badge ' . e($kelas) . '" title="' . $n . ' data baru/berubah">' . $teks . '</span>');
    }
}
