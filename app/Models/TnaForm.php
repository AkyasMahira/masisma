<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Form TNA satu ruangan untuk satu tahun. */
class TnaForm extends Model
{
    protected $table = 'tna_forms';
    protected $fillable = ['tahun', 'ruangan_id', 'user_id', 'unit', 'nama_ruangan', 'nama_kepala', 'tanggal_pengisian',
        'jumlah_tenaga', 'kapasitas', 'status_pelatihan', 'masalah_mutu', 'usulan', 'status', 'dikirim_at'];
    protected $casts = ['status_pelatihan' => 'array', 'masalah_mutu' => 'array', 'usulan' => 'array',
        'tanggal_pengisian' => 'date', 'dikirim_at' => 'datetime'];

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sudahDikirim(): bool
    {
        return $this->status === 'dikirim';
    }
}
