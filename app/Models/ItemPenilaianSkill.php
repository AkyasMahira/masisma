<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemPenilaianSkill extends Model
{
    protected $table = 'item_penilaian_skill';

    protected $fillable = ['kegiatan_id', 'materi_id', 'kategori', 'urutan', 'aspek_tindakan', 'keterangan_skor'];

    // Penjelasan per skor: ['0' => '...', '1' => '...'] (kunci = nilai skor, format KegiatanPenilaianSetting::fmt)
    protected $casts = ['keterangan_skor' => 'array'];

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function nilaiSkill()
    {
        return $this->hasMany(NilaiSkill::class, 'item_penilaian_id');
    }

    /** Penjelasan untuk satu nilai skor pada butir ini, atau null bila belum diisi. */
    public function keteranganUntuk($nilai): ?string
    {
        $k = $this->keterangan_skor[KegiatanPenilaianSetting::fmt($nilai)] ?? null;
        return ($k !== null && trim($k) !== '') ? $k : null;
    }

    /** Ada minimal satu penjelasan skor yang terisi. */
    public function punyaKeteranganSkor(): bool
    {
        return collect($this->keterangan_skor ?? [])->contains(fn ($v) => trim((string) $v) !== '');
    }

    /**
     * Rapikan input form admin menjadi array tersimpan: hanya nilai yang sah pada skala kegiatan,
     * teks dipangkas, yang kosong dibuang. Null bila semuanya kosong.
     */
    public static function rapikanKeteranganSkor($input, array $nilaiSah): ?array
    {
        if (!is_array($input)) return null;
        $hasil = [];
        foreach ($nilaiSah as $v) {
            $kunci = KegiatanPenilaianSetting::fmt($v);
            $teks = trim((string) ($input[$kunci] ?? ''));
            if ($teks !== '') $hasil[$kunci] = mb_substr($teks, 0, 500);
        }
        return $hasil ?: null;
    }
}
