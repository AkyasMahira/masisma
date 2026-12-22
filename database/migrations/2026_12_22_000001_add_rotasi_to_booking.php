<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking rotasi: mahasiswa yang SAMA berpindah ruangan per periode (mis. 7 orang, 3 minggu, 3 ruangan).
 * - booking_grups.rotasi        : total dihitung dari jumlah orang bersamaan per hari, bukan penjumlahan rincian.
 * - booking_pesertas.rotasi_json: daftar id rincian (booking_ruangans) tempat peserta ditugaskan per periode.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('booking_grups', 'rotasi')) {
            Schema::table('booking_grups', function (Blueprint $t) {
                $t->boolean('rotasi')->default(false)->after('total_peserta');
            });
        }
        if (!Schema::hasColumn('booking_pesertas', 'rotasi_json')) {
            Schema::table('booking_pesertas', function (Blueprint $t) {
                $t->json('rotasi_json')->nullable()->after('booking_ruangan_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('booking_pesertas', 'rotasi_json')) {
            Schema::table('booking_pesertas', fn (Blueprint $t) => $t->dropColumn('rotasi_json'));
        }
        if (Schema::hasColumn('booking_grups', 'rotasi')) {
            Schema::table('booking_grups', fn (Blueprint $t) => $t->dropColumn('rotasi'));
        }
    }
};
