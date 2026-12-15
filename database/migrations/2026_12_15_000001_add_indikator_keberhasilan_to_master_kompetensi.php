<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('master_kompetensi', 'indikator_keberhasilan')) {
            Schema::table('master_kompetensi', function (Blueprint $table) {
                // Satu indikator per baris; dipakai sebagai isian awal indikator di form pelatihan.
                $table->text('indikator_keberhasilan')->nullable()->after('deskripsi_default');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('master_kompetensi', 'indikator_keberhasilan')) {
            Schema::table('master_kompetensi', function (Blueprint $table) {
                $table->dropColumn('indikator_keberhasilan');
            });
        }
    }
};
