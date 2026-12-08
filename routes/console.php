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

// Kompres foto wajah lama (referensi + selfie absen) ke JPEG <= 400px. Foto baru sudah dikompres saat disimpan.
Artisan::command('wajah:kompres {--pretend}', function () {
    $disk = \Illuminate\Support\Facades\Storage::disk('local');
    $pura = (bool) $this->option('pretend');
    $sebelum = 0; $sesudah = 0; $n = 0;
    $proses = function ($model, string $kolom) use ($disk, $pura, &$sebelum, &$sesudah, &$n) {
        $p = $model->{$kolom};
        if (!$p || !$disk->exists($p)) return;
        $bin = $disk->get($p);
        $kecil = \App\Support\AbsenWajah::kompres($bin);
        if ($kecil === null || !@getimagesizefromstring($kecil)) return;
        $sebelum += strlen($bin); $sesudah += strlen($kecil); $n++;
        if ($pura) return;
        $baru = preg_replace('/\.(png|webp|jpeg)$/i', '.jpg', $p);
        $disk->put($baru, $kecil);
        if ($baru !== $p) {
            $model->{$kolom} = $baru;
            $model->save();
            $disk->delete($p);
        }
    };
    \App\Models\WajahTerdaftar::whereNotNull('foto_path')->chunkById(200, fn ($rows) => $rows->each(fn ($w) => $proses($w, 'foto_path')));
    \App\Models\Absensi::whereNotNull('foto_wajah')->chunkById(500, fn ($rows) => $rows->each(fn ($a) => $proses($a, 'foto_wajah')));
    $this->info(($pura ? '[pretend] ' : '') . "Dikompres: {$n} foto, " . round($sebelum / 1024) . ' KB -> ' . round($sesudah / 1024) . ' KB');
})->describe('Kompres foto wajah lama ke JPEG kecil');

// Selaraskan nilai evaluasi lama dengan nama indikator ruangan sekarang (indikator yang diganti namanya / format lama sikap-keahlian)
Artisan::command('penilaian:selaraskan {--pretend}', function () {
    $pura = (bool) $this->option('pretend');
    [$n, $rincian] = \App\Support\EvaluasiRuangan::selaraskanSemua(!$pura);
    $nama = \App\Models\Ruangan::whereIn('id', array_keys($rincian))->pluck('nm_ruangan', 'id');
    foreach ($rincian as $rid => $jml) $this->line("  " . ($nama[$rid] ?? "#$rid") . ": $jml mahasiswa");
    $this->info(($pura ? '[pretend] ' : '') . "Diselaraskan: {$n} mahasiswa");
})->describe('Pindahkan nilai evaluasi ke nama indikator ruangan yang sekarang');

// Ruangan yang indikatornya masih sama persis dengan standar Tim Diklat -> hapus salinannya agar ikut standar
Artisan::command('penilaian:ikut-diklat {--pretend}', function () {
    $pura = (bool) $this->option('pretend');
    $n = 0;
    foreach (\App\Models\IndikatorPenilaian::orderBy('urutan')->orderBy('id')->get()->groupBy('ruangan_id') as $rid => $items) {
        $baris = $items->where('aktif', true)->map(fn ($i) => ['nama' => $i->nama, 'kategori' => $i->kategori])->values()->all();
        if ($items->contains('aktif', false) || !\App\Support\IndikatorRuangan::samaDenganTemplat($baris)) continue;
        $this->line('  ' . (\App\Models\Ruangan::find($rid)->nm_ruangan ?? "#$rid"));
        if (!$pura) \App\Models\IndikatorPenilaian::where('ruangan_id', $rid)->delete();
        $n++;
    }
    $this->info(($pura ? '[pretend] ' : '') . "Ruangan dialihkan ke standar Tim Diklat: {$n}");
})->describe('Ruangan dengan indikator = standar Tim Diklat dialihkan memakai standar');

Artisan::command('booking:tautkan-aktif {--pretend}', function () {
    $pura = (bool) $this->option('pretend');
    $h = \App\Support\PesertaBooking::tautkanAktif(!$pura);
    $this->info(($pura ? '[pretend] ' : '') . 'Mahasiswa aktif ditautkan ke kuota booking: ' . count($h['ditautkan']));
    foreach ($h['dilewati'] as $alasan => $n) $this->line("  dilewati ({$alasan}): {$n}");
})->describe('Masukkan mahasiswa yang sudah aktif ke kuota booking instansi yang sedang berjalan');

// Notifikasi lonceng: hapus yang sudah dibaca > 90 hari & semua yang > 180 hari agar tabel tetap ramping.
Artisan::command('notifikasi:bersihkan', function () {
    $n = \App\Models\Notifikasi::where(function ($q) {
        $q->where(fn ($w) => $w->whereNotNull('dibaca_at')->where('created_at', '<', now()->subDays(90)))
          ->orWhere('created_at', '<', now()->subDays(180));
    })->delete();
    $this->info("Notifikasi lama dihapus: {$n}");
})->describe('Hapus notifikasi lama');
