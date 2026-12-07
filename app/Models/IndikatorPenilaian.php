<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndikatorPenilaian extends Model
{
    protected $fillable = ['ruangan_id', 'nama', 'kategori', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    protected static function booted()
    {
        // Nilai evaluasi disimpan per nama indikator: bila namanya diganti, pindahkan nilai lama ke nama baru
        static::updated(function (self $ind) {
            if ($ind->wasChanged('nama')) {
                \App\Support\EvaluasiRuangan::gantiNama((int) $ind->ruangan_id, (string) $ind->getOriginal('nama'), (string) $ind->nama);
            }
        });
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }
}
