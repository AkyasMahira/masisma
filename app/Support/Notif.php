<?php

namespace App\Support;

use App\Models\Notifikasi;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Kirim notifikasi lonceng ke akun. Tidak pernah melempar error ke alur utama:
 * bila gagal (mis. tabel belum dimigrasi) hanya dicatat di log.
 * Pelaku aksi tidak diberi notifikasi atas aksinya sendiri.
 */
class Notif
{
    /**
     * @param iterable|int $userIds
     * @param string|null  $url  path internal (mis. /admin/booking) atau hasil route()
     */
    public static function kirim($userIds, string $jenis, string $judul, ?string $pesan = null, ?string $url = null, ?string $ikon = null): int
    {
        try {
            $ids = collect(is_iterable($userIds) ? $userIds : [$userIds])
                ->map(fn ($v) => (int) $v)->filter()->unique()
                ->reject(fn ($id) => auth()->check() && $id === (int) auth()->id())
                ->values();
            if ($ids->isEmpty()) return 0;

            $url = self::pathSaja($url);
            $now = now();
            $baris = $ids->map(fn ($id) => [
                'user_id' => $id, 'jenis' => mb_substr($jenis, 0, 40), 'judul' => mb_substr($judul, 0, 150),
                'pesan' => $pesan !== null ? mb_substr($pesan, 0, 500) : null, 'url' => $url,
                'ikon' => $ikon, 'created_at' => $now, 'updated_at' => $now,
            ])->all();
            foreach (array_chunk($baris, 500) as $potong) Notifikasi::insert($potong);
            return count($baris);
        } catch (\Throwable $e) {
            Log::warning('Notifikasi gagal dikirim: ' . $e->getMessage());
            return 0;
        }
    }

    /** Simpan hanya path+query agar tautan tetap benar walau diakses dari alamat lain. */
    private static function pathSaja(?string $url): ?string
    {
        if (!$url) return null;
        $p = parse_url($url);
        $path = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
        return str_starts_with($path, '/') ? mb_substr($path, 0, 500) : '/' . $path;
    }

    // ---------------------------------------------------------------- penerima

    public static function idAdmin(bool $denganKasir = false): array
    {
        return User::whereIn('role', $denganKasir ? ['admin', 'kasir'] : ['admin'])->pluck('id')->all();
    }

    public static function idKaru($ruanganIds): array
    {
        return Ruangan::whereIn('id', (array) $ruanganIds)->whereNotNull('user_id')->pluck('user_id')->all();
    }

    public static function idInstansi($mouId): array
    {
        if (!$mouId) return [];
        return User::where('role', 'instansi')->where('mou_id', $mouId)->pluck('id')->all();
    }

    public static function keAdmin(string $jenis, string $judul, ?string $pesan = null, ?string $url = null, ?string $ikon = null, bool $denganKasir = false): int
    {
        return self::kirim(self::idAdmin($denganKasir), $jenis, $judul, $pesan, $url, $ikon);
    }
}
