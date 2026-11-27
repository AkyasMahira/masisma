<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diklat_pesertas', function (Blueprint $table) {
            if (!Schema::hasColumn('diklat_pesertas', 'email_kontak')) {
                $table->string('email_kontak')->nullable()->after('alamat');
            }
            if (!Schema::hasColumn('diklat_pesertas', 'no_hp_kontak')) {
                $table->string('no_hp_kontak')->nullable()->after('email_kontak');
            }
        });
    }

    public function down(): void
    {
        Schema::table('diklat_pesertas', function (Blueprint $table) {
            if (Schema::hasColumn('diklat_pesertas', 'no_hp_kontak')) {
                $table->dropColumn('no_hp_kontak');
            }
            if (Schema::hasColumn('diklat_pesertas', 'email_kontak')) {
                $table->dropColumn('email_kontak');
            }
        });
    }
};
