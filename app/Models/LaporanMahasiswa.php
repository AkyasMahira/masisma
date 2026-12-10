<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Laporan rahasia mahasiswa ke Tim Diklat ("Lapor ke Diklat").
 * Identitas pelapor (user_id) hanya ditampilkan di halaman admin; di sisi mahasiswa tampil sebagai anonim.
 */
class LaporanMahasiswa extends Model
{
    protected $table = 'laporan_mahasiswa';

    protected $fillable = [
        'kode', 'user_id', 'mahasiswa_id', 'mou_id', 'kategori', 'ruangan_id', 'lokasi', 'tanggal_kejadian',
        'isi', 'lampiran_path', 'status', 'tanggapan', 'catatan_internal', 'ditangani_oleh', 'ditanggapi_at',
    ];

    protected $casts = [
        'tanggal_kejadian' => 'date',
        'ditanggapi_at' => 'datetime',
    ];

    /** kunci => [label, ikon bootstrap-icons, warna] */
    const KATEGORI = [
        'pelecehan'   => ['Pelecehan / Kekerasan Seksual', 'bi-shield-exclamation', '#dc2626'],
        'perundungan' => ['Perundungan / Intimidasi', 'bi-emoji-frown', '#ea580c'],
        'kekerasan'   => ['Kekerasan Fisik / Verbal', 'bi-hand-index-thumb', '#b91c1c'],
        'bolos'       => ['Teman Bolos / Titip Absen', 'bi-person-x', '#7c3aed'],
        'etik'        => ['Pelanggaran Etik / Disiplin', 'bi-exclamation-octagon', '#0891b2'],
        'pungli'      => ['Pungutan / Gratifikasi', 'bi-cash-coin', '#ca8a04'],
        'fasilitas'   => ['Fasilitas / Keselamatan', 'bi-tools', '#059669'],
        'lainnya'     => ['Lainnya', 'bi-three-dots', '#64748b'],
    ];

    /** kunci => [label, warna bootstrap] */
    const STATUS = [
        'baru'     => ['Baru', 'danger'],
        'diproses' => ['Sedang Ditindaklanjuti', 'warning'],
        'selesai'  => ['Selesai', 'success'],
    ];

    public static function buatKode(): string
    {
        do {
            $kode = 'LP-' . strtoupper(Str::random(6));
        } while (static::where('kode', $kode)->exists());
        return $kode;
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI[$this->kategori][0] ?? ucfirst((string) $this->kategori);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? ucfirst((string) $this->status);
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id');
    }

    public function mou()
    {
        return $this->belongsTo(Mou::class, 'mou_id');
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function penangan()
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }
}
