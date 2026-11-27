<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\NilaiTeori;
class KegiatanPeserta extends Model
{
    protected $table = 'kegiatan_peserta';
protected $fillable = [
    'kegiatan_id', 'nama_lengkap_gelar', 'profesi', 'instansi_id', 'ruangan_id',
    'email_pj', 'no_hp_pj', 'alamat_instansi', 'tempat_lahir', 'tanggal_lahir',
    'nik', 'jabatan', 'email_plataran_sehat', 'no_hp_peserta', 'pendidikan_terakhir',
    'status_pegawai', 'nip', 'pangkat_golongan', 'metode_pelatihan', 'ukuran_kaos',
    'punya_akun_lms', 'bukti_bayar', 'status_pendaftaran'
];

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }

    public function instansi()
    {
        return $this->belongsTo(MasterInstansi::class, 'instansi_id');
    }
    public function nilaiTeori()
    {
        // 1 peserta hanya punya 1 baris nilai teori (unique di kegiatan_peserta_id)
        return $this->hasOne(NilaiTeori::class, 'kegiatan_peserta_id');
    }

    public function nilaiSkill()
    {
        return $this->hasMany(\App\Models\NilaiSkill::class, 'kegiatan_peserta_id');
    }

    // Relasi: tanda tangan digital fasilitator/instruktur untuk peserta ini
    public function ttdPenilaian()
    {
        return $this->hasMany(\App\Models\TtdPenilaian::class, 'kegiatan_peserta_id');
    }
    public function ruangan()
    {
        return $this->belongsTo(MasterRuangan::class, 'ruangan_id');
    }

    // SPASI SUDAH DIHILANGKAN DI SINI
    public function absensiAktual()
    {
        // Dibatasi ke kegiatan milik peserta (bekerja untuk lazy & eager load).
        // Kegiatan multi-hari: utamakan baris berstatus 'hadir' bila ada.
        return $this->hasOne(AbsensiKegiatan::class, 'kegiatan_peserta_id')
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                  ->from('kegiatan_peserta as kp_aktual')
                  ->whereColumn('kp_aktual.id', 'absensi_kegiatan.kegiatan_peserta_id')
                  ->whereColumn('kp_aktual.kegiatan_id', 'absensi_kegiatan.kegiatan_id');
            })
            ->orderByRaw("CASE WHEN absensi_kegiatan.status_kehadiran = 'hadir' THEN 0 ELSE 1 END")
            ->orderBy('absensi_kegiatan.id');
    }

    /**
     * Peserta yang boleh absen / mendapat sertifikat.
     * Pendaftar publik (selalu punya bukti_bayar) wajib 'terverifikasi'.
     * Peserta lama/internal (status NULL, atau 'pending' default migrasi tanpa bukti bayar) tetap diizinkan.
     */
    public function scopeBolehAbsen($query)
    {
        return $query->where(function ($q) {
            $q->where('kegiatan_peserta.status_pendaftaran', 'terverifikasi')
              ->orWhereNull('kegiatan_peserta.status_pendaftaran')
              ->orWhereNull('kegiatan_peserta.bukti_bayar');
        });
    }

    public function isBolehAbsen(): bool
    {
        return $this->status_pendaftaran === 'terverifikasi'
            || is_null($this->status_pendaftaran)
            || is_null($this->bukti_bayar);
    }
}