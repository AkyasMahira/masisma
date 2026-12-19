<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Blokir akun oleh admin (Manajemen User): akun tidak bisa login dan tidak bisa absen.
        if (!Schema::hasColumn('users', 'diblokir_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('diblokir_at')->nullable();
                $table->string('alasan_blokir', 255)->nullable();
                $table->unsignedBigInteger('diblokir_oleh')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'diblokir_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['diblokir_at', 'alasan_blokir', 'diblokir_oleh']);
            });
        }
    }
};
