<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Induk booking kampus: periode besar + total mahasiswa.
 * Rinciannya (per prodi / tanggal / ruangan minggu pertama) = baris BookingRuangan dengan grup_id ini.
 */
class BookingGrup extends Model
{
    protected $table = 'booking_grups';

    protected $fillable = ['mou_id', 'user_id', 'total_peserta', 'rotasi', 'tanggal_mulai', 'tanggal_selesai', 'keterangan'];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'rotasi'          => 'boolean',
    ];

    /** Maksimal rincian per booking. */
    const MAKS_RINCIAN = 20;

    public function rincians()
    {
        return $this->hasMany(BookingRuangan::class, 'grup_id');
    }

    public function mou()
    {
        return $this->belongsTo(Mou::class, 'mou_id');
    }

    /**
     * Jumlah orang yang sudah dirinci (rincian yang tidak ditolak).
     * Booking rotasi: orang yang sama berpindah ruangan, jadi yang dihitung adalah jumlah orang
     * terbanyak yang bertugas BERSAMAAN pada satu hari — bukan penjumlahan semua rincian.
     * $tambahan = rincian baru yang belum disimpan: [[mulai, selesai, jumlah], ...].
     */
    public function jumlahDirinci($kecualiId = null, array $tambahan = []): int
    {
        $q = $this->rincians()->where('status', '!=', 'rejected')
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId));
        if (!$this->rotasi) {
            return (int) $q->sum('jumlah_peserta') + (int) array_sum(array_column($tambahan, 2));
        }
        $baris = $q->get(['tanggal_mulai', 'tanggal_selesai', 'jumlah_peserta'])
            ->map(fn ($r) => [$r->tanggal_mulai->toDateString(), $r->tanggal_selesai->toDateString(), (int) $r->jumlah_peserta])
            ->all();
        return self::maksBersamaan(array_merge($baris, $tambahan));
    }

    /** Jumlah terbanyak dari rentang [mulai, selesai, jumlah] yang beririsan pada satu hari. */
    public static function maksBersamaan(array $rentang): int
    {
        $titik = [];
        foreach ($rentang as [$s, $e, $n]) {
            $titik[] = [$s, 0, (int) $n];                                                        // masuk (urut lebih dulu di hari sama)
            $titik[] = [\Carbon\Carbon::parse($e)->addDay()->toDateString(), -1, -(int) $n];   // keluar sehari setelah selesai
        }
        usort($titik, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $jalan = 0; $maks = 0;
        foreach ($titik as $t) { $jalan += $t[2]; $maks = max($maks, $jalan); }
        return $maks;
    }

    public function sisaBelumDirinci(): int
    {
        return max(0, (int) $this->total_peserta - $this->jumlahDirinci());
    }
}
