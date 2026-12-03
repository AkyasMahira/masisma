<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');

// Absen wajah: hapus selfie absen > 180 hari & template wajah mahasiswa yang magangnya selesai > 90 hari.
Artisan::command('wajah:bersihkan {--hari=180} {--pretend}', function () {
    $batas = now()->subDays((int) $this->option('hari'));
    $pura = (bool) $this->option('pretend');
    $disk = \Illuminate\Support\Facades\Storage::disk('local');

    $n = 0;
    \App\Models\Absensi::whereNotNull('foto_wajah')->where('created_at', '<', $batas)->chunkById(500, function ($rows) use ($disk, $pura, &$n) {
        foreach ($rows as $a) {
            $n++;
            if ($pura) continue;
            $disk->delete($a->foto_wajah);
            $a->foto_wajah = null;
            $a->saveQuietly();
        }
    });

    $aktif = \App\Models\Mahasiswa::where(function ($q) {
        $q->where('status', \App\Models\Mahasiswa::STATUS_ACTIVE)->orWhereDate('tanggal_berakhir', '>=', now()->subDays(90));
    })->pluck('user_id')->filter()->unique();
    $tpl = \App\Models\WajahTerdaftar::whereNotIn('user_id', $aktif)->get();
    foreach ($tpl as $w) {
        if ($pura) continue;
        if ($w->foto_path) $disk->delete($w->foto_path);
        $w->delete();
    }
    $this->info(($pura ? '[pretend] ' : '') . "Selfie absen dihapus: {$n}; template wajah dihapus: {$tpl->count()}");
})->describe('Hapus data wajah yang sudah melewati masa simpan');
