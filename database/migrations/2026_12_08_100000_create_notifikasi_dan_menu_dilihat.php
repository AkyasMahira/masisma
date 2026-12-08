<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * notifikasi    : lonceng notifikasi per akun (admin, kasir, karu, instansi, mahasiswa).
 * menu_dilihat  : kapan akun terakhir membuka tiap menu sidebar -> badge "data baru / berubah".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notifikasi')) {
            Schema::create('notifikasi', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->string('jenis', 40);
                $t->string('judul', 150);
                $t->string('pesan', 500)->nullable();
                $t->string('url', 500)->nullable();
                $t->string('ikon', 40)->nullable();
                $t->timestamp('dibaca_at')->nullable();
                $t->timestamps();
                $t->index(['user_id', 'dibaca_at']);
                $t->index(['user_id', 'id']);
            });
        }

        if (!Schema::hasTable('menu_dilihat')) {
            Schema::create('menu_dilihat', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->string('kunci', 60);
                $t->timestamp('dilihat_at');
                $t->unique(['user_id', 'kunci']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_dilihat');
        Schema::dropIfExists('notifikasi');
    }
};
