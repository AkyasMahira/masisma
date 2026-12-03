<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wajah_terdaftar')) {
            Schema::create('wajah_terdaftar', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->text('embedding');                 // terenkripsi (cast encrypted:array)
                $table->string('foto_path')->nullable();   // foto referensi (disk local, bukan publik)
                $table->decimal('skor_konsistensi', 5, 4)->nullable();
                $table->timestamp('persetujuan_at')->nullable();
                $table->timestamps();
                $table->index('created_at');
            });
        }

        Schema::table('absensis', function (Blueprint $table) {
            if (!Schema::hasColumn('absensis', 'foto_wajah')) {
                $table->string('foto_wajah')->nullable()->after('location_accuracy');
            }
            if (!Schema::hasColumn('absensis', 'skor_wajah')) {
                $table->decimal('skor_wajah', 5, 4)->nullable()->after('foto_wajah');
            }
            if (!Schema::hasColumn('absensis', 'status_wajah')) {
                // cocok | tidak_terverifikasi (layanan wajah mati) | null (absen tanpa wajah / data lama)
                $table->string('status_wajah', 30)->nullable()->after('skor_wajah');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wajah_terdaftar');
        Schema::table('absensis', function (Blueprint $table) {
            foreach (['foto_wajah', 'skor_wajah', 'status_wajah'] as $c) {
                if (Schema::hasColumn('absensis', $c)) $table->dropColumn($c);
            }
        });
    }
};
