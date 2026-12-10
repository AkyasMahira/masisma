<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. laporan_mahasiswa : "Lapor ke Diklat" — laporan rahasia mahasiswa (pelecehan, bolos, dll).
 *    Pelapor tercatat (user_id) tapi HANYA terlihat oleh admin Diklat; mahasiswa melihatnya sebagai anonim.
 * 2. evaluasis.ruangan_id : evaluasi mahasiswa terhadap ruangan / karu.
 * 3. Unsur evaluasi baru: jenis 'instansi' (instansi mitra -> RSUD, U1-U9) dan 'karu' (mahasiswa -> karu, K1-K8).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('laporan_mahasiswa')) {
            Schema::create('laporan_mahasiswa', function (Blueprint $t) {
                $t->id();
                $t->string('kode', 12)->unique();
                $t->unsignedBigInteger('user_id')->index();          // pelapor (rahasia, hanya admin)
                $t->unsignedBigInteger('mahasiswa_id')->nullable()->index();
                $t->unsignedBigInteger('mou_id')->nullable()->index();
                $t->string('kategori', 30)->index();
                $t->unsignedBigInteger('ruangan_id')->nullable()->index();
                $t->string('lokasi', 150)->nullable();
                $t->date('tanggal_kejadian')->nullable();
                $t->text('isi');
                $t->string('lampiran_path')->nullable();
                $t->string('status', 15)->default('baru')->index(); // baru | diproses | selesai
                $t->text('tanggapan')->nullable();                     // balasan Diklat (dibaca pelapor)
                $t->text('catatan_internal')->nullable();              // catatan Diklat (tidak dibaca pelapor)
                $t->unsignedBigInteger('ditangani_oleh')->nullable();
                $t->timestamp('ditanggapi_at')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasColumn('evaluasis', 'ruangan_id')) {
            Schema::table('evaluasis', function (Blueprint $t) {
                $t->unsignedBigInteger('ruangan_id')->nullable()->after('pra_penelitian_id')->index();
            });
        }

        $now = now();
        $unsur = [
            'instansi' => [
                ['U1', 'Kesesuaian persyaratan kerja sama/praktik dengan jenis layanan pendidikan'],
                ['U2', 'Kemudahan prosedur pengajuan MoU, booking ruangan, dan administrasi'],
                ['U3', 'Kecepatan waktu dalam menanggapi pengajuan dan memberikan pelayanan'],
                ['U4', 'Kewajaran biaya/tarif praktik dan layanan pendidikan'],
                ['U5', 'Kesesuaian kegiatan praktik dengan kompetensi yang disepakati'],
                ['U6', 'Kompetensi/kemampuan pembimbing (CI) dan petugas Diklat'],
                ['U7', 'Kesopanan dan keramahan petugas dan pembimbing'],
                ['U8', 'Kualitas sarana dan prasarana praktik (termasuk sistem SINDIKAT)'],
                ['U9', 'Penanganan pengaduan, saran, dan masukan'],
            ],
            'karu' => [
                ['K1', 'Orientasi ruangan yang diberikan saat pertama kali masuk jelas dan lengkap'],
                ['K2', 'Bimbingan dan arahan dari kepala ruangan/CI selama praktik'],
                ['K3', 'Kesempatan mempraktikkan kompetensi sesuai target praktik'],
                ['K4', 'Kesediaan menjawab pertanyaan dan membantu kesulitan mahasiswa'],
                ['K5', 'Sikap, kesopanan, dan keramahan kepala ruangan/CI'],
                ['K6', 'Keadilan dan objektivitas dalam memberikan penilaian'],
                ['K7', 'Kejelasan pembagian jadwal dinas dan tugas'],
                ['K8', 'Dukungan dan suasana kerja tim ruangan terhadap mahasiswa'],
            ],
        ];
        foreach ($unsur as $jenis => $daftar) {
            if (DB::table('master_evaluasi')->where('jenis', $jenis)->exists()) continue;
            foreach ($daftar as $i => [$kode, $tanya]) {
                DB::table('master_evaluasi')->insert([
                    'jenis' => $jenis, 'kegiatan_id' => null, 'kode' => $kode, 'pertanyaan' => $tanya,
                    'tipe' => 'rating', 'urutan' => $i + 1, 'aktif' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_mahasiswa');
        if (Schema::hasColumn('evaluasis', 'ruangan_id')) {
            Schema::table('evaluasis', function (Blueprint $t) { $t->dropColumn('ruangan_id'); });
        }
        $ids = DB::table('master_evaluasi')->whereIn('jenis', ['instansi', 'karu'])->pluck('id');
        if ($ids->isNotEmpty() && !DB::table('evaluasi_jawaban')->whereIn('master_evaluasi_id', $ids)->exists()) {
            DB::table('master_evaluasi')->whereIn('id', $ids)->delete();
        }
    }
};
