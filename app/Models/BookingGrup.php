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

    protected $fillable = ['mou_id', 'user_id', 'total_peserta', 'tanggal_mulai', 'tanggal_selesai', 'keterangan'];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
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

    /** Jumlah orang yang sudah dirinci (rincian yang tidak ditolak). */
    public function jumlahDirinci($kecualiId = null): int
    {
        return (int) $this->rincians()->where('status', '!=', 'rejected')
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->sum('jumlah_peserta');
    }

    public function sisaBelumDirinci(): int
    {
        return max(0, (int) $this->total_peserta - $this->jumlahDirinci());
    }
}
