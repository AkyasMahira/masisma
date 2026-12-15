<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterKompetensi extends Model
{
    protected $table = 'master_kompetensi';
    protected $fillable = ['nama_kompetensi', 'deskripsi_default', 'indikator_keberhasilan'];

    /** Indikator keberhasilan sebagai daftar (satu per baris, tanda bullet/nomor dibuang). */
    public function getDaftarIndikatorAttribute(): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $this->indikator_keberhasilan))
            ->map(fn ($s) => trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', $s)))
            ->filter()->values()->all();
    }

    // Relasi ke tabel pivot kegiatan nantinya
    public function kegiatan()
    {
        return $this->belongsToMany(Kegiatan::class, 'kegiatan_kompetensi', 'kompetensi_id', 'kegiatan_id')
                    ->withPivot('indikator_keberhasilan')
                    ->withTimestamps();
    }
}