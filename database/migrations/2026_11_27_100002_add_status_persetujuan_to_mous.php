<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan MoU dari form publik harus disetujui admin dulu ('menunggu' -> 'disetujui').
 * Data lama otomatis 'disetujui' lewat default.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('mous', function (Blueprint $t) {
            $t->string('status_persetujuan', 20)->default('disetujui')->index();
        });
    }

    public function down()
    {
        Schema::table('mous', function (Blueprint $t) {
            $t->dropIndex(['status_persetujuan']);
            $t->dropColumn('status_persetujuan');
        });
    }
};
