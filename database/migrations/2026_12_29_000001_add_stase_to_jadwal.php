<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stase (opsional) per penempatan ruangan, mis. PICU minggu 1 = KMB, PICU minggu 3 = Manajemen.
 * Nilai karu disimpan per ruangan+stase sehingga ruangan yang sama bisa menilai lagi di stase lain.
 * Kosong = tanpa stase (perilaku lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('room_sequences', 'stase')) {
            Schema::table('room_sequences', function (Blueprint $t) {
                $t->string('stase', 100)->nullable()->after('ruangan_id');
            });
        }
        if (!Schema::hasColumn('booking_ruangans', 'stase')) {
            Schema::table('booking_ruangans', function (Blueprint $t) {
                $t->string('stase', 100)->nullable()->after('ruangan_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('room_sequences', 'stase')) {
            Schema::table('room_sequences', fn (Blueprint $t) => $t->dropColumn('stase'));
        }
        if (Schema::hasColumn('booking_ruangans', 'stase')) {
            Schema::table('booking_ruangans', fn (Blueprint $t) => $t->dropColumn('stase'));
        }
    }
};
