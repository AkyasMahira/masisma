<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Token acak untuk link penilaian CI (menggantikan ID berurutan yang mudah ditebak).
 * Dibuat otomatis saat link pertama kali ditampilkan di halaman detail admin.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('presentasi', function (Blueprint $t) {
            $t->string('token_penilaian', 64)->nullable()->unique();
        });
    }

    public function down()
    {
        Schema::table('presentasi', function (Blueprint $t) {
            $t->dropUnique(['token_penilaian']);
            $t->dropColumn('token_penilaian');
        });
    }
};
