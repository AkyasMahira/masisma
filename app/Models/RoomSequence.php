<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomSequence extends Model
{
    protected $fillable = [
        'mahasiswa_id',
        'ruangan_id',
        'stase',
        'start_date',
        'end_date',
    ];

    /** Simpan stase dalam bentuk rapi (spasi dirapikan); kosong = null. */
    public function setStaseAttribute($v): void
    {
        $this->attributes['stase'] = Mahasiswa::rapikanStase($v);
    }

    /** Kunci nilai (nilai_ruangan_json / nilai_evaluasi) untuk penempatan ini. */
    public function getKunciNilaiAttribute(): string
    {
        return Mahasiswa::kunciNilai($this->ruangan_id, $this->stase);
    }

    // Relasi ke Mahasiswa
    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    // Relasi ke Ruangan
    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }
}
