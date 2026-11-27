<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom signature_path (file TTD digital invoice) dipakai InvoiceController
 * tetapi belum pernah dibuat oleh migration mana pun. Ditambahkan hanya bila belum ada.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('invoices', 'signature_path')) {
            Schema::table('invoices', function (Blueprint $t) {
                $t->string('signature_path')->nullable()->after('ttd_method');
            });
        }
    }

    public function down()
    {
        // Sengaja tidak menghapus kolom: kolom mungkin sudah ada sebelum migration ini.
    }
};
