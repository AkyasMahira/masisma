<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $fillable = ['user_id', 'jenis', 'judul', 'pesan', 'url', 'ikon', 'dibaca_at'];

    protected $casts = ['dibaca_at' => 'datetime'];

    public function scopeBelumDibaca($q)
    {
        return $q->whereNull('dibaca_at');
    }
}
