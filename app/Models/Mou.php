<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Mou extends Model
{
    /**
     * Nama tabel
     * @var string
     */
    protected $table = 'mous';

    /**
     * Atribut yang bisa diisi secara massal.
     *
     * @var array
     */
    protected $fillable = [
        // Backwards compatible: keep old column while we migrate clients
        'nama_universitas',
        'nama_instansi',
        'tanggal_masuk',
        'tanggal_keluar',
        'file_mou',
        'surat_keterangan',
        'keterangan',
        'alamat_instansi',
        'rencana_kerja_sama',
        'nama_pic_instansi',
        'nomor_kontak_pic',
        'jenis_instansi',
        'jenis_instansi_lainnya',
        'no_pks',
        'no_pks_instansi',
        'surat_permohonan',
        'sk_pengangkatan_pimpinan',
        'sertifikat_akreditasi_prodi',
        'draft_mou',
        'status_persetujuan',
    ];

    /** Nama global scope yang menyembunyikan pengajuan MoU publik yang belum disetujui admin. */
    const SCOPE_DISETUJUI = 'mou_disetujui';

    const STATUS_MENUNGGU = 'menunggu';
    const STATUS_DISETUJUI = 'disetujui';

    protected static function booted()
    {
        // Pengajuan dari form publik ('menunggu') tidak tampil di mana pun (dropdown registrasi,
        // pra-penelitian, MoU publik, dsb.) sampai disetujui. Halaman kelola MoU admin memakai
        // withoutGlobalScope(Mou::SCOPE_DISETUJUI).
        static::addGlobalScope(self::SCOPE_DISETUJUI, function (Builder $q) {
            $q->where($q->getModel()->getTable() . '.status_persetujuan', '!=', self::STATUS_MENUNGGU);
        });
    }

    /**
     * Route model binding {mou} hanya dipakai di halaman kelola MoU admin,
     * jadi pengajuan yang masih 'menunggu' tetap bisa dibuka/disetujui/dihapus.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        return static::withoutGlobalScope(self::SCOPE_DISETUJUI)
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->first();
    }

    public function menungguPersetujuan()
    {
        return $this->status_persetujuan === self::STATUS_MENUNGGU;
    }

    /**
     * Tipe data bawaan (casting).
     *
     * @var array
     */
    protected $casts = [
        'tanggal_masuk' => 'date',
        'tanggal_keluar' => 'date',
    ];

    // Accessor for a unified 'nama_instansi' value that falls back to the old column
    public function getNamaInstansiAttribute($value)
    {
        if (!empty($value)) return $value;
        return $this->attributes['nama_universitas'] ?? null;
    }

    public function praPenelitians()
    {
        return $this->hasMany(PraPenelitian::class);
    }

    // Akun portal instansi yang dibuat dari MOU ini (role 'instansi')
    public function akun()
    {
        return $this->hasOne(User::class, 'mou_id')->where('role', 'instansi');
    }

    public function bookingRuangans()
    {
        return $this->hasMany(BookingRuangan::class, 'mou_id');
    }
}
