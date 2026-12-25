<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penjelasan arti tiap pilihan skor per butir penilaian, mis. {"0":"Tidak melakukan cuci tangan","1":"...","2":"..."}.
        // Kosong = form fasilitator memakai label skala kegiatan seperti sebelumnya.
        if (!Schema::hasColumn('item_penilaian_skill', 'keterangan_skor')) {
            Schema::table('item_penilaian_skill', function (Blueprint $table) {
                $table->text('keterangan_skor')->nullable()->after('aspek_tindakan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('item_penilaian_skill', 'keterangan_skor')) {
            Schema::table('item_penilaian_skill', function (Blueprint $table) {
                $table->dropColumn('keterangan_skor');
            });
        }
    }
};
