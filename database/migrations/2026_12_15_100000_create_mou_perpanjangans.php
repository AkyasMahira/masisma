<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan perpanjangan MoU/PKS dari akun instansi -> diverifikasi & di-ACC Tim Diklat (admin).
 * Instansi wajib konfirmasi lewat WhatsApp ke Diklat setelah mengajukan.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('mou_perpanjangans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mou_id')->constrained('mous')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Snapshot masa berlaku lama saat diajukan
            $t->date('tanggal_masuk_lama')->nullable();
            $t->date('tanggal_keluar_lama')->nullable();
            // Usulan instansi
            $t->date('tanggal_mulai_usul');
            $t->date('tanggal_berakhir_usul');
            $t->string('no_pks_instansi')->nullable();
            $t->string('nama_pic')->nullable();
            $t->string('kontak_pic', 50)->nullable();
            $t->text('catatan')->nullable();
            $t->string('surat_permohonan')->nullable();
            $t->string('draft_mou')->nullable();
            // Konfirmasi WhatsApp oleh instansi
            $t->timestamp('wa_dikonfirmasi_at')->nullable();
            // Keputusan Diklat
            $t->string('status', 20)->default('menunggu')->index();
            $t->date('tanggal_mulai_disetujui')->nullable();
            $t->date('tanggal_berakhir_disetujui')->nullable();
            $t->string('no_pks')->nullable();
            $t->text('catatan_diklat')->nullable();
            $t->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('diproses_at')->nullable();
            $t->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('mou_perpanjangans');
    }
};
