<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Poin penilaian dari kampus: daftar [{nama, kategori}] yang diisi instansi saat booking,
     * disalin ke mahasiswa saat peserta disetujui. NULL = pakai indikator penilaian ruangan.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('booking_ruangans', 'poin_penilaian_json')) {
            Schema::table('booking_ruangans', function (Blueprint $table) {
                $table->json('poin_penilaian_json')->nullable();
            });
        }
        if (!Schema::hasColumn('mahasiswas', 'poin_penilaian_json')) {
            Schema::table('mahasiswas', function (Blueprint $table) {
                $table->json('poin_penilaian_json')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('booking_ruangans', 'poin_penilaian_json')) {
            Schema::table('booking_ruangans', function (Blueprint $table) {
                $table->dropColumn('poin_penilaian_json');
            });
        }
        if (Schema::hasColumn('mahasiswas', 'poin_penilaian_json')) {
            Schema::table('mahasiswas', function (Blueprint $table) {
                $table->dropColumn('poin_penilaian_json');
            });
        }
    }
};
