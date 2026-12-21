<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * TNA (Analisis Kebutuhan Pelatihan) Unit/Ruang — mengikuti "Form TNA Kepala Unit & Ruang RSUD SLG Tahun 2027".
 * tna_pelatihan = daftar & matriks pelatihan wajib per unit (sheet Daftar_Pelatihan, 53 baris awal).
 * tna_forms     = isian form per ruangan per tahun (Bagian I identitas; II status pelatihan wajib;
 *                 III masalah mutu; IV usulan pelatihan) — bagian II-IV disimpan sebagai JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tna_pelatihan')) {
            Schema::create('tna_pelatihan', function (Blueprint $t) {
                $t->id();
                $t->unsignedInteger('urutan')->default(0);
                $t->string('kelompok', 20)->default('Umum');
                $t->string('judul', 500);
                $t->string('frekuensi', 255)->nullable();
                $t->string('masa_berlaku', 100)->nullable();
                $t->string('dasar_regulasi', 500)->nullable();
                $t->json('unit_wajib')->nullable();
                $t->boolean('aktif')->default(true);
                $t->timestamps();
            });
            $now = now();
            foreach ($this->awal() as $i => $r) {
                $r['unit_wajib'] = json_encode($r['unit_wajib'], JSON_UNESCAPED_UNICODE);
                $r['dasar_regulasi'] = $r['dasar_regulasi'] !== '' ? $r['dasar_regulasi'] : null;
                DB::table('tna_pelatihan')->insert($r + ['urutan' => $i + 1, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        if (!Schema::hasTable('tna_forms')) {
            Schema::create('tna_forms', function (Blueprint $t) {
                $t->id();
                $t->unsignedSmallInteger('tahun');
                $t->unsignedBigInteger('ruangan_id');
                $t->unsignedBigInteger('user_id')->nullable();
                $t->string('unit', 100)->nullable();
                $t->string('nama_ruangan', 150)->nullable();
                $t->string('nama_kepala', 150)->nullable();
                $t->date('tanggal_pengisian')->nullable();
                $t->unsignedInteger('jumlah_tenaga')->nullable();
                $t->string('kapasitas', 150)->nullable();
                $t->json('status_pelatihan')->nullable();
                $t->json('masalah_mutu')->nullable();
                $t->json('usulan')->nullable();
                $t->string('status', 20)->default('draf'); // draf | dikirim
                $t->timestamp('dikirim_at')->nullable();
                $t->timestamps();
                $t->unique(['tahun', 'ruangan_id']);
                $t->index('ruangan_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tna_forms');
        Schema::dropIfExists('tna_pelatihan');
    }

    private function awal(): array
    {
        return [
            ['kelompok' => 'Umum', 'judul' => 'Orientasi umum dan orientasi unit', 'frekuensi' => 'Sekali, saat pegawai baru/mutasi', 'masa_berlaku' => 'Sekali (saat masuk)', 'dasar_regulasi' => 'STARKES bab KPS', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'Pelatihan Bantuan Hidup Dasar (BHD) dan Aktivasi Code Blue', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf klinis)', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'PPI: kebersihan tangan, APD, limbah, etika batuk', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab PPI; Permenkes 27/2017*', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'Keselamatan pasien dan Sasaran Keselamatan Pasien (SKP)', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab SKP; Permenkes 11/2017*', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'K3RS: ergonomi, bahaya kerja, tertusuk jarum', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'Permenkes 52/2018 dan 66/2016*; STARKES bab MFK', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'MFK: penanggulangan kebakaran, kode darurat, bencana, limbah B3', 'frekuensi' => 'Tahunan (disertai simulasi)', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab MFK', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'Hak pasien dan keluarga, etika, rahasia medis', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'UU 17/2023; Permenkes 6/2026 (pengganti Permenkes 4/2018 dan 42/2018); STARKES bab hak pasien**', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'Komunikasi efektif dan edukasi pasien', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab SKP (komunikasi efektif)', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'Budaya keselamatan dan pelaporan insiden', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab PMKP; Permenkes 6/2026 (bab mutu dan keselamatan pasien)', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
            ['kelompok' => 'Khusus', 'judul' => 'Triase', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['IGD']],
            ['kelompok' => 'Khusus', 'judul' => 'BTCLS', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['IGD']],
            ['kelompok' => 'Khusus', 'judul' => 'ACLS', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['IGD', 'ICU & ICVCU']],
            ['kelompok' => 'Khusus', 'judul' => 'PALS', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['IGD', 'NICU/PICU']],
            ['kelompok' => 'Khusus', 'judul' => 'Penanganan korban massal/bencana', 'frekuensi' => 'Tahunan (simulasi)', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab MFK (manajemen bencana)', 'unit_wajib' => ['IGD']],
            ['kelompok' => 'Khusus', 'judul' => 'Interpretasi EKG', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['IGD', 'ICU & ICVCU']],
            ['kelompok' => 'Khusus', 'judul' => 'Keperawatan kardiovaskular emergensi (BHD-AED, sumbatan jalan napas, terapi listrik, henti jantung, takiaritmia, bradiaritmia, SKA, pasca henti jantung)', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['IGD', 'ICU & ICVCU']],
            ['kelompok' => 'Khusus', 'judul' => 'Keperawatan intensif dasar', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['ICU & ICVCU', 'NICU/PICU']],
            ['kelompok' => 'Khusus', 'judul' => 'Ventilator dan monitoring hemodinamik', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['ICU & ICVCU', 'NICU/PICU']],
            ['kelompok' => 'Khusus', 'judul' => 'Resusitasi neonatus (NRP/HBB)', 'frekuensi' => 'Tiap 2 tahun', 'masa_berlaku' => '2 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['NICU/PICU', 'VK/Perinatologi']],
            ['kelompok' => 'Khusus', 'judul' => 'APN/PONEK', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['VK/Perinatologi']],
            ['kelompok' => 'Khusus', 'judul' => 'Pelatihan Penatalaksanaan Perioperatif bagi Perawat Kamar Bedah', 'frekuensi' => 'Tahunan', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => 'STARKES bab SKP (tepat lokasi, prosedur, pasien)', 'unit_wajib' => ['Kamar Operasi/ IBS']],
            ['kelompok' => 'Khusus', 'judul' => 'Teknik asepsis dan instrumen steril', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab PPI', 'unit_wajib' => ['Kamar Operasi/ IBS', 'CSSD']],
            ['kelompok' => 'Khusus', 'judul' => 'Sterilisasi dan disinfeksi', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab PPI', 'unit_wajib' => ['Kamar Operasi/ IBS', 'CSSD']],
            ['kelompok' => 'Khusus', 'judul' => 'Pengkajian dan asuhan keperawatan', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Rawat Inap']],
            ['kelompok' => 'Khusus', 'judul' => 'Pencegahan pasien jatuh dan dekubitus', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab SKP (risiko jatuh)', 'unit_wajib' => ['Rawat Inap', 'Rehab Medik']],
            ['kelompok' => 'Khusus', 'judul' => 'Pemberian obat aman (high alert/LASA)', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab SKP (keamanan obat)', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Rawat Inap', 'VK/Perinatologi', 'Hemodialisa', 'Farmasi']],
            ['kelompok' => 'Khusus', 'judul' => 'Manajemen nyeri', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Rawat Inap']],
            ['kelompok' => 'Khusus', 'judul' => 'Pelayanan prima dan edukasi pasien', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Rawat Jalan']],
            ['kelompok' => 'Khusus', 'judul' => 'Pelatihan hemodialisa dan penanganan komplikasi dialisis', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Hemodialisa']],
            ['kelompok' => 'Khusus', 'judul' => 'Proteksi radiasi dan keselamatan kerja radiasi', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab MFK', 'unit_wajib' => ['Radiologi']],
            ['kelompok' => 'Khusus', 'judul' => 'Penanganan reaksi kontras', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Radiologi']],
            ['kelompok' => 'Khusus', 'judul' => 'Biosafety dan penanganan spesimen infeksius', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab MFK dan PPI', 'unit_wajib' => ['Laboratorium']],
            ['kelompok' => 'Khusus', 'judul' => 'Mutu laboratorium', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Laboratorium']],
            ['kelompok' => 'Khusus', 'judul' => 'Penanganan tumpahan dan limbah B3', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab MFK; Permenkes 3/2026 (limbah medis, mencabut Permenkes 18/2020)', 'unit_wajib' => ['Laboratorium', 'IPLRS']],
            ['kelompok' => 'Khusus', 'judul' => 'Pelayanan farmasi klinik', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Farmasi']],
            ['kelompok' => 'Khusus', 'judul' => 'Pencampuran steril dan penanganan sitostatika (bila ada)', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Farmasi']],
            ['kelompok' => 'Khusus', 'judul' => 'Asuhan gizi dan diet khusus', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Gizi']],
            ['kelompok' => 'Khusus', 'judul' => 'Higiene dan sanitasi makanan', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Gizi']],
            ['kelompok' => 'Khusus', 'judul' => 'Penggunaan alat terapi rehabilitasi', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab KPS (kompetensi staf sesuai layanan unit)', 'unit_wajib' => ['Rehab Medik']],
            ['kelompok' => 'Umum', 'judul' => 'Evakuasi dan penanganan korban', 'frekuensi' => 'Tahunan (simulasi)', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => 'STARKES bab MFK', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis']],
            ['kelompok' => 'Khusus', 'judul' => 'Pelatihan Preceptorship', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => '', 'unit_wajib' => []],
            ['kelompok' => 'Khusus', 'judul' => 'Pelatihan Training of Trainers (ToT)', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => '', 'unit_wajib' => []],
            ['kelompok' => 'Khusus', 'judul' => 'Pelatihan Penatalaksanaan Pasien PICU NICU bagi Perawat', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => '', 'unit_wajib' => ['NICU/PICU']],
            ['kelompok' => 'Khusus', 'judul' => 'Komunikasi Interpersonal Dalam Tindakan Keperawatan', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Recovery Room']],
            ['kelompok' => 'Khusus', 'judul' => 'Prinsip Etika, Etiket Dalam Keperawatan', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Recovery Room']],
            ['kelompok' => 'Khusus', 'judul' => 'Early Warning System (EWS)', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Recovery Room']],
            ['kelompok' => 'Khusus', 'judul' => 'Pelatihan TB DOTS', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Recovery Room']],
            ['kelompok' => 'Khusus', 'judul' => 'Aseptic Dispensing Sediaan Obat Steril Non Sitoastatika', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['Farmasi']],
            ['kelompok' => 'Khusus', 'judul' => 'Pelatihan Asuhan Keperawatan Perioperatif Anestesi', 'frekuensi' => 'Sekali, penyegaran sesuai kebijakan RS', 'masa_berlaku' => 'Sesuai sertifikat', 'dasar_regulasi' => '', 'unit_wajib' => ['Recovery Room']],
            ['kelompok' => 'Umum', 'judul' => 'Medication error', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Farmasi', 'Recovery Room']],
            ['kelompok' => 'Umum', 'judul' => 'Sistem Utilitas, Peralatan Medis, Bahan Dan Limbah B3, Pelayanan Kesehatan Kerja, Keselamatan, Keamanan, Kebakaran Dan Kondisi Darurat', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Laboratorium', 'Farmasi', 'Laundry', 'IPSRS', 'IPLRS']],
            ['kelompok' => 'Umum', 'judul' => 'Perlindungan Data & Downtime Terencana', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Rehab Medik', 'Recovery Room', 'Rekam Medis']],
            ['kelompok' => 'Umum', 'judul' => 'Mutu Dalam Pelayanan Rumah Sakit', 'frekuensi' => 'Tahunan', 'masa_berlaku' => '1 tahun', 'dasar_regulasi' => '', 'unit_wajib' => ['IGD', 'ICU & ICVCU', 'NICU/PICU', 'Kamar Operasi/ IBS', 'CSSD', 'Rawat Inap', 'VK/Perinatologi', 'Rawat Jalan', 'Hemodialisa', 'Radiologi', 'Laboratorium', 'Farmasi', 'Gizi', 'Rehab Medik', 'Unit Manajemen/ Administrasi', 'Recovery Room', 'Laundry', 'IPSRS', 'Rekam Medis', 'IPLRS']],
        ];
    }
};
