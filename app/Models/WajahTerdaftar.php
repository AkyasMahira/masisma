<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Template wajah (embedding SFace 128 dimensi) satu akun mahasiswa. Data biometrik: disimpan terenkripsi. */
class WajahTerdaftar extends Model
{
    protected $table = 'wajah_terdaftar';

    protected $fillable = ['user_id', 'embedding', 'foto_path', 'skor_konsistensi', 'persetujuan_at'];

    protected $hidden = ['embedding'];

    protected $casts = [
        'embedding' => 'encrypted:array',
        'persetujuan_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
