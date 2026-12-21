<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Daftar & matriks pelatihan wajib per unit (TNA). */
class TnaPelatihan extends Model
{
    protected $table = 'tna_pelatihan';
    protected $fillable = ['urutan', 'kelompok', 'judul', 'frekuensi', 'masa_berlaku', 'dasar_regulasi', 'unit_wajib', 'aktif'];
    protected $casts = ['unit_wajib' => 'array', 'aktif' => 'boolean'];

    public function scopeUrut($q)
    {
        return $q->orderBy('urutan')->orderBy('id');
    }

    /** Pelatihan wajib (aktif) untuk satu unit, urut sesuai matriks. */
    public static function wajibUntuk(?string $unit)
    {
        if (!$unit) return collect();
        return static::where('aktif', true)->urut()->get()
            ->filter(fn ($p) => in_array($unit, (array) $p->unit_wajib, true))->values();
    }
}
