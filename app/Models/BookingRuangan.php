<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingRuangan extends Model
{
    protected $table = 'booking_ruangans';

    protected $fillable = [
        'mou_id', 'ruangan_id', 'stase', 'user_id', 'jenjang', 'prodi', 'semester',
        'jumlah_peserta', 'tanggal_mulai', 'tanggal_selesai', 'ruangan_selesai', 'keterangan',
        'status', 'catatan_admin', 'batas_pengisian', 'kompetensi_dimiliki_json',
        'poin_penilaian_json', 'grup_id', 'perubahan_json', 'perubahan_status', 'perubahan_catatan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'ruangan_selesai' => 'date',
        'batas_pengisian' => 'date',
        'kompetensi_dimiliki_json' => 'array',
        'poin_penilaian_json' => 'array',
        'perubahan_json' => 'array',
    ];

    /** Booking instansi: ruangan dipesan untuk minggu pertama saja (7 hari, tidak melewati akhir periode). */
    const HARI_RUANGAN_INSTANSI = 7;

    /** Maksimal poin penilaian kampus per booking. */
    const MAKS_POIN_PENILAIAN = 40;

    /**
     * Rapikan input poin penilaian dari kampus (poin_nama[] + poin_kategori[]).
     * Hasil: list ['nama' => string, 'kategori' => string|null]; nama kosong dibuang,
     * nama maks 150 & kategori maks 80 karakter, nama ganda (tanpa beda huruf besar/kecil) dibuang, maks 40 poin.
     */
    public static function bersihkanPoin(array $nama, array $kategori): array
    {
        $hasil = [];
        $sudah = [];
        foreach (array_values($nama) as $i => $n) {
            // Kurung siku dipakai sebagai kunci input form (evaluasi[nilai][nama]) -> ganti kurung biasa
            $n = is_scalar($n) ? trim(strtr((string) $n, ['[' => '(', ']' => ')'])) : '';
            if ($n === '' || $n === 'catatan') continue;   // 'catatan' = kunci catatan evaluasi
            $n = mb_substr($n, 0, 150);
            $kunci = mb_strtolower($n);
            if (isset($sudah[$kunci])) continue;
            $k = array_values($kategori)[$i] ?? null;
            $k = is_scalar($k) ? trim((string) $k) : '';
            $hasil[] = ['nama' => $n, 'kategori' => $k === '' ? null : mb_substr($k, 0, 80)];
            $sudah[$kunci] = true;
            if (count($hasil) >= self::MAKS_POIN_PENILAIAN) break;
        }
        return $hasil;
    }

    /**
     * Kunci pembanding nama prodi: huruf besar, tanpa tanda baca/spasi, sinonim umum disamakan
     * (mis. "D3 TLM" = "D3 Analis Kesehatan (TLM)" = "D3 Teknologi Laboratorium Medis").
     */
    public static function kunciProdi($prodi): string
    {
        $s = mb_strtoupper(trim((string) $prodi));
        $s = preg_replace('/\bANALIS KESEHATAN\s*\(TLM\)|\bANALIS KESEHATAN\b|\bTEKNOLOGI LABORATORIUM MEDI[KS]\b/u', 'TLM', $s);
        $s = preg_replace('/\bREKAM MEDIK\b/u', 'REKAM MEDIS', $s);
        $s = preg_replace('/\(.*?\)/u', '', $s);
        return preg_replace('/[^A-Z0-9]/u', '', $s);
    }

    /**
     * Apakah booking ini boleh dipilih mahasiswa dengan prodi $prodiMhs?
     * Booking tanpa prodi: cocok bila jenjangnya sama (atau jenjang kosong = semua prodi).
     */
    public function cocokProdi($prodiMhs): bool
    {
        $mhs = self::kunciProdi($prodiMhs);
        if ($mhs === '') return false;
        $bk = self::kunciProdi($this->prodi);
        if ($bk !== '') return $bk === $mhs;
        $jj = self::kunciProdi($this->jenjang);
        return $jj === '' || str_starts_with($mhs, $jj);
    }

    public static function akhirMingguPertama($mulai, $selesai)
    {
        $akhir = \Carbon\Carbon::parse($mulai)->addDays(self::HARI_RUANGAN_INSTANSI - 1);
        $selesai = \Carbon\Carbon::parse($selesai);
        return ($akhir->lt($selesai) ? $akhir : $selesai)->toDateString();
    }

    /** Akhir pemakaian ruangan (untuk kuota & kalender). NULL ruangan_selesai = seluruh periode. */
    public function getAkhirRuanganAttribute()
    {
        return $this->ruangan_selesai ?: $this->tanggal_selesai;
    }

    // Apakah pengisian peserta masih dibuka (belum lewat batas)
    public function pengisianDibuka()
    {
        if (!$this->batas_pengisian) return true;
        return \Carbon\Carbon::parse($this->batas_pengisian)->endOfDay()->gte(\Carbon\Carbon::now());
    }

    /** Jumlah peserta yang sudah memakai jatah rincian ini (peserta ditolak tidak dihitung). */
    public function jumlahTerisi(): int
    {
        return (int) $this->pesertaTerkait()->where(function ($q) {
            $q->whereNull('status')->orWhere('status', '!=', 'rejected');
        })->count();
    }

    /** Booking induknya mode rotasi (mahasiswa yang sama berpindah ruangan per periode). */
    public function isRotasi(): bool
    {
        return (bool) optional($this->grup)->rotasi;
    }

    /**
     * Peserta yang memakai rincian ini: yang terdaftar langsung di rincian ini, plus — pada booking rotasi —
     * peserta yang dijadwalkan ke rincian ini lewat rotasi_json.
     */
    public function pesertaTerkait()
    {
        $id = (int) $this->id;
        return BookingPeserta::query()->where(function ($q) use ($id) {
            $q->where('booking_ruangan_id', $id);
            if ($this->isRotasi()) $q->orWhereJsonContains('rotasi_json', $id);
        })->orderBy('id');
    }

    /**
     * Rincian lanjutan pada booking rotasi (bukan periode pertama). Peserta tidak didaftarkan langsung ke sini —
     * mereka diisi sekali di periode pertama lalu dijadwalkan. Tidak ditawarkan untuk daftar mandiri / tautan otomatis.
     */
    public function lanjutanRotasi(): bool
    {
        if (!$this->isRotasi() || !$this->tanggal_mulai) return false;
        static $awal = [];
        $awal[$this->grup_id] ??= BookingRuangan::where('grup_id', $this->grup_id)->where('status', '!=', 'rejected')->min('tanggal_mulai');
        return $awal[$this->grup_id] && $this->tanggal_mulai->toDateString() > substr((string) $awal[$this->grup_id], 0, 10);
    }

    public function adaPerubahanMenunggu(): bool
    {
        return $this->perubahan_status === 'menunggu' && is_array($this->perubahan_json);
    }

    public function grup()
    {
        return $this->belongsTo(BookingGrup::class, 'grup_id');
    }

    public function mou()
    {
        return $this->belongsTo(Mou::class, 'mou_id');
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pesertas()
    {
        return $this->hasMany(BookingPeserta::class, 'booking_ruangan_id');
    }
}
