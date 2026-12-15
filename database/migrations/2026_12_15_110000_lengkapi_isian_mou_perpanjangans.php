<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Isian pengajuan perpanjangan MoU disamakan dengan form pengajuan MoU publik
 * (identitas instansi, alamat, rencana kerja sama, SK pimpinan, sertifikat akreditasi, No. PKS RSUD).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('mou_perpanjangans', function (Blueprint $t) {
            $t->string('nama_instansi')->nullable()->after('tanggal_keluar_lama');
            $t->string('jenis_instansi')->nullable()->after('nama_instansi');
            $t->string('jenis_instansi_lainnya')->nullable()->after('jenis_instansi');
            $t->string('alamat_instansi', 1024)->nullable()->after('jenis_instansi_lainnya');
            $t->string('no_pks_usul')->nullable()->after('tanggal_berakhir_usul');
            $t->text('rencana_kerja_sama')->nullable()->after('no_pks_instansi');
            $t->string('sk_pengangkatan_pimpinan')->nullable()->after('surat_permohonan');
            $t->string('sertifikat_akreditasi_prodi')->nullable()->after('sk_pengangkatan_pimpinan');
        });
    }

    public function down()
    {
        Schema::table('mou_perpanjangans', function (Blueprint $t) {
            $t->dropColumn(['nama_instansi', 'jenis_instansi', 'jenis_instansi_lainnya', 'alamat_instansi',
                'no_pks_usul', 'rencana_kerja_sama', 'sk_pengangkatan_pimpinan', 'sertifikat_akreditasi_prodi']);
        });
    }
};
