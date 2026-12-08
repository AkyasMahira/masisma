<?php

namespace App\Support;

/**
 * Pesan dari admin untuk mahasiswa tertentu (mis. petunjuk mengatasi kendala absen).
 * Muncul sebagai pop-up wajib-baca di kartu absen & dashboard sampai mahasiswa menekan "Saya sudah membaca".
 * Disimpan di storage/app/pesan_mahasiswa.json, kunci = mahasiswa_id.
 * Format isi: teks biasa; *tebal* jadi huruf tebal, baris baru dipertahankan.
 */
class PesanMahasiswa
{
    private static function path(): string
    {
        return storage_path('app/pesan_mahasiswa.json');
    }

    public static function semua(): array
    {
        $f = self::path();
        if (!is_file($f)) return [];
        $d = json_decode((string) @file_get_contents($f), true);
        return is_array($d) ? $d : [];
    }

    private static function simpanSemua(array $d): void
    {
        @mkdir(dirname(self::path()), 0775, true);
        file_put_contents(self::path(), json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        @chmod(self::path(), 0640);
    }

    public static function kirim(int $mahasiswaId, string $judul, string $isi, $olehUserId = null): void
    {
        $d = self::semua();
        $d[(string) $mahasiswaId] = [
            'judul' => $judul, 'isi' => $isi,
            'dibuat_at' => now()->toDateTimeString(), 'oleh' => $olehUserId, 'dibaca_at' => null,
        ];
        self::simpanSemua($d);
        self::notifikasi([$mahasiswaId], $judul);
    }

    /** Lonceng notifikasi untuk akun mahasiswa penerima pesan. */
    private static function notifikasi(array $mahasiswaIds, string $judul): void
    {
        $userIds = \App\Models\Mahasiswa::whereIn('id', $mahasiswaIds)->pluck('user_id')->all();
        Notif::kirim($userIds, 'pesan', 'Pesan dari Diklat: ' . $judul, 'Buka Dashboard Magang untuk membaca pesan.', route('mahasiswa.dashboard'), 'bi-chat-left-text');
    }

    /** Kirim pesan yang sama ke banyak mahasiswa sekaligus (satu kali tulis file). Pesan lama mereka diganti. */
    public static function kirimBanyak(array $mahasiswaIds, string $judul, string $isi, $olehUserId = null): int
    {
        $d = self::semua();
        $n = 0;
        foreach (array_unique(array_map('intval', $mahasiswaIds)) as $id) {
            if ($id <= 0) continue;
            $d[(string) $id] = ['judul' => $judul, 'isi' => $isi, 'dibuat_at' => now()->toDateTimeString(), 'oleh' => $olehUserId, 'dibaca_at' => null];
            $n++;
        }
        self::simpanSemua($d);
        self::notifikasi($mahasiswaIds, $judul);
        return $n;
    }

    public static function hapus(int $mahasiswaId): void
    {
        $d = self::semua();
        unset($d[(string) $mahasiswaId]);
        self::simpanSemua($d);
    }

    /** Tampilkan lagi pesan yang sudah dibaca (status kembali "belum dibaca"). */
    public static function tampilkanLagi(int $mahasiswaId): void
    {
        $d = self::semua();
        if (!isset($d[(string) $mahasiswaId])) return;
        $d[(string) $mahasiswaId]['dibaca_at'] = null;
        self::simpanSemua($d);
    }

    /** Pesan yang belum dibaca untuk salah satu mahasiswa_id ini, atau null. */
    public static function belumDibaca($mahasiswaIds): ?array
    {
        $d = self::semua();
        foreach ((array) $mahasiswaIds as $id) {
            $p = $d[(string) $id] ?? null;
            if ($p && empty($p['dibaca_at'])) return $p + ['mahasiswa_id' => (int) $id];
        }
        return null;
    }

    public static function tandaiDibaca(int $mahasiswaId): void
    {
        $d = self::semua();
        if (!isset($d[(string) $mahasiswaId]) || !empty($d[(string) $mahasiswaId]['dibaca_at'])) return;
        $d[(string) $mahasiswaId]['dibaca_at'] = now()->toDateTimeString();
        self::simpanSemua($d);
    }

    /** Ubah isi teks jadi HTML aman: escape, *tebal*, baris baru. */
    public static function html(string $isi): string
    {
        $h = e($isi);
        $h = preg_replace('/\*([^*\n]+)\*/u', '<b>$1</b>', $h);
        return nl2br($h);
    }
}
