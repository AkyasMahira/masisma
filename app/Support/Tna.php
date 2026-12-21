<?php

namespace App\Support;

/**
 * Pilihan & perhitungan TNA — sama dengan rumus di "Form TNA Kepala Unit & Ruang RSUD SLG Tahun 2027.xlsx".
 *  Bagian II : Perlu dilatih = Akan kadaluarsa + Kadaluarsa/belum; % Valid = Valid / Jumlah staf wajib;
 *              Cek = "OK" bila Jumlah staf wajib = Valid + Akan kadaluarsa + Kadaluarsa/belum, selain itu "Periksa".
 *  Bagian IV : Skor = Urgensi x Dampak; Prioritas Tinggi bila skor >= 15, Sedang 8-14, Rendah < 8.
 */
class Tna
{
    public const TAHUN_DEFAULT = 2027;

    public const UNIT = ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi',
        'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik',
        'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS'];

    public const METODE = ['In House Training', 'Ex House Training', 'On the job training', 'E-learning', 'Workshop/simulasi', 'Seminar', 'Webinar'];
    public const SUMBER_DATA = ['Rekap sertifikat', 'Indikator mutu', 'Insiden keselamatan pasien', 'Audit/supervisi',
        'Regulasi/akreditasi', 'Observasi/penilaian kinerja', 'Rencana layanan baru'];
    public const DASAR_USULAN = ['Wajib (regulasi/akreditasi)', 'Gap kompetensi staf', 'Masalah mutu/kinerja unit',
        'Layanan/alat/prosedur baru', 'Insiden keselamatan pasien', 'Hasil Audit/survei', 'Keluhan/survei kepuasan pasien'];
    public const WAKTU = ['Segera', 'Triwulan I', 'Triwulan II', 'Triwulan III', 'Triwulan IV'];
    public const PENYEBAB = ['Ya', 'Sebagian', 'Tidak'];

    public const URGENSI = [1 => 'Dapat ditunda', 2 => 'Dijadwalkan bila waktu/anggaran memungkinkan', 3 => 'Perlu dilaksanakan tahun ini',
        4 => 'Perlu segera (dalam 6 bulan)', 5 => 'Segera/sudah melewati batas waktu'];
    public const DAMPAK = [1 => 'Dampak kecil pada layanan', 2 => 'Berdampak ringan pada efisiensi/kenyamanan layanan', 3 => 'Memengaruhi mutu layanan',
        4 => 'Berisiko tinggi terhadap mutu/keselamatan layanan', 5 => 'Langsung memengaruhi keselamatan pasien'];

    public static function angka($v): ?int
    {
        return ($v === null || $v === '' || !is_numeric($v)) ? null : max(0, (int) $v);
    }

    /** Lengkapi satu baris Bagian II dengan hasil hitung. */
    public static function hitungStatus(array $r): array
    {
        $wajib = self::angka($r['wajib'] ?? null);
        $valid = self::angka($r['valid'] ?? null);
        $akan = self::angka($r['akan'] ?? null);
        $kad = self::angka($r['kadaluarsa'] ?? null);
        $r['perlu'] = $wajib === null ? null : (int) $akan + (int) $kad;
        $r['persen_valid'] = ($wajib === null || $wajib === 0) ? null : round(((int) $valid) / $wajib * 100, 1);
        $r['cek'] = $wajib === null ? null : ($wajib === (int) $valid + (int) $akan + (int) $kad ? 'OK' : 'Periksa');
        return $r;
    }

    public static function skor($urgensi, $dampak): ?int
    {
        $u = self::angka($urgensi); $d = self::angka($dampak);
        return ($u && $d) ? $u * $d : null;
    }

    public static function prioritas(?int $skor): ?string
    {
        if ($skor === null) return null;
        return $skor >= 15 ? 'Tinggi' : ($skor >= 8 ? 'Sedang' : 'Rendah');
    }

    public static function hitungUsulan(array $r): array
    {
        $r['skor'] = self::skor($r['urgensi'] ?? null, $r['dampak'] ?? null);
        $r['prioritas'] = self::prioritas($r['skor']);
        return $r;
    }

    /** Ringkasan satu form untuk rekap admin. */
    public static function ringkas($form): array
    {
        $status = collect($form->status_pelatihan ?? [])->map(fn ($r) => self::hitungStatus($r));
        $usulan = collect($form->usulan ?? [])->map(fn ($r) => self::hitungUsulan($r));
        $wajib = $status->sum(fn ($r) => (int) ($r['wajib'] ?? 0));
        return [
            'jml_pelatihan' => $status->count(),
            'perlu' => $status->sum(fn ($r) => (int) ($r['perlu'] ?? 0)),
            'persen_valid' => $wajib ? round($status->sum(fn ($r) => (int) ($r['valid'] ?? 0)) / $wajib * 100, 1) : null,
            'periksa' => $status->where('cek', 'Periksa')->count(),
            'jml_usulan' => $usulan->count(),
            'tinggi' => $usulan->where('prioritas', 'Tinggi')->count(),
            'sedang' => $usulan->where('prioritas', 'Sedang')->count(),
            'rendah' => $usulan->where('prioritas', 'Rendah')->count(),
        ];
    }
}
