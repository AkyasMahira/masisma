<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking multi-prodi: satu booking (induk / grup) berisi beberapa RINCIAN.
 * Tiap rincian tetap satu baris booking_ruangans (prodi, jumlah, tanggal, ruangan minggu pertama),
 * jadi cek kuota ruangan, peserta & pendaftaran mahasiswa tetap per rincian.
 * grup_id NULL = booking lama (dianggap 1 induk dengan 1 rincian).
 *
 * perubahan_json: pengajuan perubahan dari kampus atas rincian yang sudah disetujui
 * (menunggu ACC admin; selama itu rincian lama tetap berlaku).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('booking_grups', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('mou_id')->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedInteger('total_peserta');
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai');
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::table('booking_ruangans', function (Blueprint $t) {
            $t->unsignedBigInteger('grup_id')->nullable()->after('id')->index();
            $t->json('perubahan_json')->nullable()->after('catatan_admin');
            $t->string('perubahan_status', 20)->nullable()->after('perubahan_json');
            $t->text('perubahan_catatan')->nullable()->after('perubahan_status');
        });
    }

    public function down()
    {
        Schema::table('booking_ruangans', function (Blueprint $t) {
            $t->dropColumn(['grup_id', 'perubahan_json', 'perubahan_status', 'perubahan_catatan']);
        });
        Schema::dropIfExists('booking_grups');
    }
};
