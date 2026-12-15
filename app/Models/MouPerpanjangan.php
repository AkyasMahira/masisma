<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouPerpanjangan extends Model
{
    protected $table = 'mou_perpanjangans';

    const MENUNGGU = 'menunggu';
    const DISETUJUI = 'disetujui';
    const DITOLAK = 'ditolak';
    const DIBATALKAN = 'dibatalkan';

    /** Nomor WhatsApp Tim Diklat RSUD SLG (sama dengan tombol WA di halaman lain). */
    const WA_DIKLAT = '6282245415977';

    protected $fillable = [
        'mou_id', 'user_id', 'tanggal_masuk_lama', 'tanggal_keluar_lama',
        'nama_instansi', 'jenis_instansi', 'jenis_instansi_lainnya', 'alamat_instansi',
        'tanggal_mulai_usul', 'tanggal_berakhir_usul', 'no_pks_usul', 'no_pks_instansi', 'rencana_kerja_sama',
        'nama_pic', 'kontak_pic', 'catatan', 'surat_permohonan', 'sk_pengangkatan_pimpinan',
        'sertifikat_akreditasi_prodi', 'draft_mou', 'wa_dikonfirmasi_at', 'status',
        'tanggal_mulai_disetujui', 'tanggal_berakhir_disetujui', 'no_pks', 'catatan_diklat',
        'diproses_oleh', 'diproses_at',
    ];

    protected $casts = [
        'tanggal_masuk_lama' => 'date',
        'tanggal_keluar_lama' => 'date',
        'tanggal_mulai_usul' => 'date',
        'tanggal_berakhir_usul' => 'date',
        'tanggal_mulai_disetujui' => 'date',
        'tanggal_berakhir_disetujui' => 'date',
        'wa_dikonfirmasi_at' => 'datetime',
        'diproses_at' => 'datetime',
    ];

    public function mou()
    {
        return $this->belongsTo(Mou::class)->withoutGlobalScope(Mou::SCOPE_DISETUJUI);
    }

    public function pengaju()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pemroses()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function menunggu(): bool
    {
        return $this->status === self::MENUNGGU;
    }

    public function kode(): string
    {
        return 'PMOU-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function namaInstansi(): string
    {
        if ($this->nama_instansi) return $this->nama_instansi;
        $m = $this->mou;
        return $m ? ($m->nama_instansi ?: $m->nama_universitas ?: '-') : '-';
    }

    public function labelJenis(): ?string
    {
        if (!$this->jenis_instansi) return null;
        return $this->jenis_instansi === 'Lainnya' ? ($this->jenis_instansi_lainnya ?: 'Lainnya') : $this->jenis_instansi;
    }

    /** Berkas pengajuan: [label, path, ikon]. */
    public function berkas(): array
    {
        return array_filter([
            ['Surat Permohonan', $this->surat_permohonan, 'bi-envelope-paper'],
            ['SK Pengangkatan Pimpinan', $this->sk_pengangkatan_pimpinan, 'bi-person-badge'],
            ['Sertifikat Akreditasi', $this->sertifikat_akreditasi_prodi, 'bi-award'],
            ['Draft MoU', $this->draft_mou, 'bi-file-earmark-richtext'],
        ], fn ($b) => !empty($b[1]));
    }

    public function labelStatus(): array
    {
        return [
            self::MENUNGGU => ['Menunggu ACC Diklat', '#a16207', '#fef9c3'],
            self::DISETUJUI => ['Disetujui', '#15803d', '#dcfce7'],
            self::DITOLAK => ['Ditolak', '#b91c1c', '#fee2e2'],
            self::DIBATALKAN => ['Dibatalkan', '#475569', '#f1f5f9'],
        ][$this->status] ?? [$this->status, '#475569', '#f1f5f9'];
    }

    /** Nomor HP -> format wa.me (62...). Null bila kosong/tidak valid. */
    public static function nomorWa(?string $hp): ?string
    {
        $n = preg_replace('/\D/', '', (string) $hp);
        if ($n === '') return null;
        if (str_starts_with($n, '0')) $n = '62' . substr($n, 1);
        elseif (str_starts_with($n, '8')) $n = '62' . $n;
        return strlen($n) >= 10 ? $n : null;
    }

    /** Tautan WA instansi -> Diklat untuk konfirmasi pengajuan. */
    public function linkWaKeDiklat(): string
    {
        $teks = "Halo Tim Diklat RSUD Simpang Lima Gumul,\n"
            . "kami mengonfirmasi pengajuan *perpanjangan MoU/PKS* di Sindikat.\n\n"
            . 'Kode: ' . $this->kode() . "\n"
            . 'Instansi: ' . $this->namaInstansi() . "\n"
            . 'Usulan masa berlaku: ' . $this->tanggal_mulai_usul->translatedFormat('d M Y') . ' s/d ' . $this->tanggal_berakhir_usul->translatedFormat('d M Y') . "\n"
            . 'PIC: ' . ($this->nama_pic ?: '-') . ' (' . ($this->kontak_pic ?: '-') . ")\n\n"
            . 'Mohon dicek di Sindikat. Terima kasih.';
        return 'https://wa.me/' . self::WA_DIKLAT . '?text=' . rawurlencode($teks);
    }

    /** Tautan WA Diklat -> PIC instansi (memberi tahu hasil / minta kelengkapan). Null bila nomor PIC tidak ada. */
    public function linkWaKePic(): ?string
    {
        $no = self::nomorWa($this->kontak_pic ?: optional($this->mou)->nomor_kontak_pic);
        if (!$no) return null;
        $sapa = 'Halo ' . ($this->nama_pic ?: 'Bapak/Ibu') . ' (' . $this->namaInstansi() . "),\n"
            . 'kami dari Tim Diklat RSUD Simpang Lima Gumul terkait pengajuan perpanjangan MoU/PKS ' . $this->kode() . ".\n\n";
        if ($this->status === self::DISETUJUI) {
            $isi = 'Pengajuan telah *DISETUJUI*. Masa berlaku MoU/PKS baru: '
                . $this->tanggal_mulai_disetujui->translatedFormat('d M Y') . ' s/d ' . $this->tanggal_berakhir_disetujui->translatedFormat('d M Y')
                . ($this->no_pks ? "\nNo. PKS RSUD: " . $this->no_pks : '')
                . ($this->catatan_diklat ? "\nCatatan: " . $this->catatan_diklat : '')
                . "\n\nDetail dapat dilihat di menu MoU / PKS akun Sindikat instansi.";
        } elseif ($this->status === self::DITOLAK) {
            $isi = 'Mohon maaf, pengajuan belum dapat disetujui.'
                . ($this->catatan_diklat ? "\nAlasan: " . $this->catatan_diklat : '')
                . "\n\nSilakan ajukan kembali melalui menu MoU / PKS di Sindikat.";
        } else {
            $isi = 'Pengajuan sudah kami terima dan sedang kami periksa. ';
        }
        return 'https://wa.me/' . $no . '?text=' . rawurlencode($sapa . $isi);
    }
}
