<?php

namespace App\Support;

use App\Models\User;
use App\Models\WajahTerdaftar;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Absen wajah: pengaturan (storage/app/pengaturan_absen_wajah.json), panggilan ke face-service,
 * pendaftaran template wajah, dan verifikasi selfie + liveness (tolehkan kepala) saat absen.
 *
 * Liveness: dari 5 titik wajah, r = (x_hidung - x_tengah_mata) / jarak_mata.
 * Wajah asli (3D) yang menoleh mengubah r secara nyata; foto/kertas yang diputar hampir tidak.
 * Arah toleh diacak server per kunjungan sehingga rekaman lama sulit dipakai ulang.
 */
class AbsenWajah
{
    public const AMBANG_DEFAULT = 0.40;   // cosine SFace (rekomendasi OpenCV 0.363)
    public const AMBANG_TOLEH = 0.10;      // perubahan r minimal saat menoleh
    public const AMBANG_SAMA_TOLEH = 0.25; // foto toleh vs foto depan harus orang yang sama
    public const AMBANG_KONSISTEN = 0.55;  // antar foto depan saat pendaftaran

    // ------------------------------------------------------------------ pengaturan

    private static function path(): string
    {
        return storage_path('app/pengaturan_absen_wajah.json');
    }

    public static function baca(): array
    {
        $f = self::path();
        $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($d) ? $d : [];
    }

    /** Default NONAKTIF: absen tetap seperti biasa sampai admin menyalakan. */
    public static function aktif(): bool
    {
        return (bool) (self::baca()['aktif'] ?? false);
    }

    public static function ambang(): float
    {
        $a = (float) (self::baca()['ambang'] ?? self::AMBANG_DEFAULT);
        return ($a >= 0.25 && $a <= 0.8) ? $a : self::AMBANG_DEFAULT;
    }

    /**
     * Tanggal absen wajah mulai WAJIB (Y-m-d). Sebelum tanggal ini = masa transisi:
     * mahasiswa wajib sudah daftar wajah, tetapi boleh memilih absen dengan/tanpa selfie.
     */
    public static function wajibMulai(): ?string
    {
        $t = (string) (self::baca()['wajib_mulai'] ?? '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) ? $t : null;
    }

    /** Absen wajib memakai selfie (aktif dan masa transisi sudah lewat). */
    public static function wajib(): bool
    {
        if (!self::aktif()) return false;
        $t = self::wajibMulai();
        return $t === null || now()->toDateString() >= $t;
    }

    public static function simpan(bool $aktif, float $ambang, $olehUserId, ?string $wajibMulai = null): void
    {
        $d = ['aktif' => $aktif, 'ambang' => round($ambang, 3), 'wajib_mulai' => $wajibMulai, 'diubah_at' => now()->toDateTimeString(), 'diubah_oleh' => $olehUserId];
        @mkdir(dirname(self::path()), 0775, true);
        file_put_contents(self::path(), json_encode($d, JSON_PRETTY_PRINT), LOCK_EX);
    }

    // ------------------------------------------------------------------ pengecualian

    /**
     * Mahasiswa yang dikecualikan admin dari absen wajah (mis. kamera HP tidak bisa dipakai browser).
     * File terpisah agar tidak tertimpa saat pengaturan disimpan. Kunci = user_id.
     */
    private static function pathPengecualian(): string
    {
        return storage_path('app/pengecualian_absen_wajah.json');
    }

    public static function pengecualian(): array
    {
        $f = self::pathPengecualian();
        $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($d) ? $d : [];
    }

    public static function dikecualikan($userId): bool
    {
        return $userId && isset(self::pengecualian()[(string) $userId]);
    }

    public static function kecualikan(int $userId, string $alasan, $olehUserId): void
    {
        $d = self::pengecualian();
        $d[(string) $userId] = ['alasan' => $alasan, 'oleh' => $olehUserId, 'at' => now()->toDateTimeString()];
        file_put_contents(self::pathPengecualian(), json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    public static function hapusPengecualian(int $userId): void
    {
        $d = self::pengecualian();
        unset($d[(string) $userId]);
        file_put_contents(self::pathPengecualian(), json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /** Absen wajah berlaku untuk user ini (aktif dan tidak dikecualikan). */
    public static function berlakuUntuk($userId): bool
    {
        return self::aktif() && !self::dikecualikan($userId);
    }

    // ------------------------------------------------------------------ layanan

    public static function sehat(): bool
    {
        try {
            return (bool) Http::timeout(3)->get(rtrim(config('services.wajah.url'), '/') . '/sehat')->json('ok');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Kirim satu gambar ke face-service.
     * @return array ['ok'=>true, 'embedding'=>[...], 'landmark'=>[...]] | ['ok'=>false,'kode'=>..,'pesan'=>..]
     */
    public static function embed(string $base64): array
    {
        try {
            $res = Http::timeout(15)
                ->withHeaders(['X-Token' => (string) config('services.wajah.token')])
                ->post(rtrim(config('services.wajah.url'), '/') . '/embed', ['gambar' => $base64]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'kode' => 'layanan_mati', 'pesan' => 'Layanan wajah tidak bisa dihubungi.'];
        }
        $j = $res->json();
        if (!is_array($j)) return ['ok' => false, 'kode' => 'layanan_mati', 'pesan' => 'Layanan wajah tidak merespons dengan benar.'];
        if ($res->status() === 401) return ['ok' => false, 'kode' => 'layanan_mati', 'pesan' => 'Token layanan wajah salah.'];
        if (!($j['ok'] ?? false)) {
            // Catat alasan foto ditolak (tanpa isi gambar) untuk evaluasi ambang & petunjuk di layar
            Log::info('Absen wajah foto ditolak: ' . ($j['kode'] ?? '?') . (isset($j['ketajaman']) ? ' ketajaman=' . $j['ketajaman'] : ''));
        }
        return $j;
    }

    public static function cosinus(array $a, array $b): float
    {
        $dot = 0.0; $na = 0.0; $nb = 0.0;
        $n = min(count($a), count($b));
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }
        return ($na > 0 && $nb > 0) ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }

    /** Rasio posisi hidung terhadap tengah mata (negatif/positif = menoleh). */
    public static function rasioToleh(array $landmark): ?float
    {
        $a = $landmark['mata_a'] ?? null; $b = $landmark['mata_b'] ?? null; $h = $landmark['hidung'] ?? null;
        if (!$a || !$b || !$h) return null;
        $jarak = abs($a[0] - $b[0]);
        if ($jarak < 1) return null;
        return ($h[0] - ($a[0] + $b[0]) / 2) / $jarak;
    }

    /**
     * Cek gerakan menoleh. Gambar dari kamera depan TIDAK dicerminkan: menoleh ke KIRI pengguna
     * membuat hidung bergeser ke kanan gambar (r naik); ke KANAN -> r turun.
     */
    public static function cekToleh(array $depan, array $toleh, string $arah): array
    {
        $r0 = self::rasioToleh($depan['landmark'] ?? []);
        $r1 = self::rasioToleh($toleh['landmark'] ?? []);
        if ($r0 === null || $r1 === null) return ['ok' => false, 'delta' => null];
        $delta = $r1 - $r0;
        $ok = $arah === 'kiri' ? $delta >= self::AMBANG_TOLEH : $delta <= -self::AMBANG_TOLEH;
        return ['ok' => $ok, 'delta' => round($delta, 3), 'r0' => round($r0, 3), 'r1' => round($r1, 3)];
    }

    /** Maksimal foto toleh per percobaan (diambil beruntun di HP; server memilih gerakan paling jelas). */
    public const MAKS_FOTO_TOLEH = 3;

    /** Ambil daftar foto toleh yang valid dari input (string tunggal atau array), maksimal MAKS_FOTO_TOLEH. */
    public static function daftarFotoToleh($utama, $lain = []): array
    {
        $semua = array_merge(is_array($utama) ? array_values($utama) : [$utama], is_array($lain) ? array_values($lain) : []);
        $valid = array_values(array_filter($semua, fn ($f) => self::base64Valid($f)));
        return array_slice($valid, 0, self::MAKS_FOTO_TOLEH);
    }

    /**
     * Dari beberapa foto toleh, pilih yang gerakannya paling jelas ke arah yang diminta.
     * @return array ['ok'=>bool, 'pesan'=>?string, 'toleh'=>?array (hasil cekToleh terbaik), 'jumlah'=>int]
     */
    public static function pilihToleh(array $depan, array $fotoToleh, string $arah): array
    {
        $terbaik = null; $nilaiTerbaik = null; $beda = false; $galat = null;
        foreach (array_slice($fotoToleh, 0, self::MAKS_FOTO_TOLEH) as $f) {
            $tol = self::embed($f);
            if (!($tol['ok'] ?? false)) { $galat = $tol['pesan'] ?? 'tidak valid.'; continue; }
            if (self::cosinus($depan['embedding'], $tol['embedding']) < self::AMBANG_SAMA_TOLEH) { $beda = true; continue; }
            $t = self::cekToleh($depan, $tol, $arah);
            if ($t['delta'] === null) continue;
            $nilai = $arah === 'kiri' ? $t['delta'] : -$t['delta'];   // positif = menoleh ke arah yang benar
            if ($nilaiTerbaik === null || $nilai > $nilaiTerbaik) { $terbaik = $t; $nilaiTerbaik = $nilai; }
        }
        $n = count($fotoToleh);
        if ($terbaik === null) {
            if ($beda) return ['ok' => false, 'jumlah' => $n, 'pesan' => 'Wajah saat menoleh berbeda dengan wajah depan. Ulangi.'];
            return ['ok' => false, 'jumlah' => $n, 'pesan' => 'Wajah tidak terlihat saat menoleh (' . rtrim((string) ($galat ?? 'titik wajah tidak terbaca'), '.') . '). Menoleh secukupnya saja, wajah tetap di dalam lingkaran.'];
        }
        if ($terbaik['ok']) return ['ok' => true, 'jumlah' => $n, 'toleh' => $terbaik];
        $label = self::labelArah($arah);
        if ($nilaiTerbaik <= -self::AMBANG_TOLEH) {
            return ['ok' => false, 'jumlah' => $n, 'toleh' => $terbaik,
                'pesan' => "Kepala menoleh ke arah sebaliknya. Ikuti panah: tolehkan ke {$label} (" . ($arah === 'kiri' ? 'kiri Anda sendiri' : 'kanan Anda sendiri') . '), lalu tahan sampai selesai.'];
        }
        return ['ok' => false, 'jumlah' => $n, 'toleh' => $terbaik,
            'pesan' => "Kepala belum cukup menoleh saat foto diambil. Tolehkan lebih jauh ke {$label} (sekitar seperempat putaran) dan TAHAN sampai kamera selesai."];
    }

    public static function arahAcak(): string
    {
        return random_int(0, 1) ? 'kiri' : 'kanan';
    }

    public static function labelArah(string $arah): string
    {
        return $arah === 'kiri' ? 'KIRI' : 'KANAN';
    }

    // ------------------------------------------------------------------ pendaftaran

    /**
     * Daftarkan wajah dari 2 foto depan + 1 foto toleh.
     * @return array ['ok'=>bool, 'pesan'=>string]
     */
    public static function daftar(User $user, array $fotoDepan, $fotoToleh, string $arah): array
    {
        if (WajahTerdaftar::where('user_id', $user->id)->exists()) {
            return ['ok' => false, 'pesan' => 'Wajah akun ini sudah terdaftar. Hubungi admin Diklat bila perlu daftar ulang.'];
        }

        $hasil = [];
        foreach ($fotoDepan as $i => $b64) {
            $h = self::embed($b64);
            if (!($h['ok'] ?? false)) return ['ok' => false, 'pesan' => $h['pesan'] ?? 'Foto tidak valid.'];
            $hasil[] = $h;
        }
        $konsisten = self::cosinus($hasil[0]['embedding'], $hasil[1]['embedding']);
        if ($konsisten < self::AMBANG_KONSISTEN) {
            return ['ok' => false, 'pesan' => 'Foto tidak konsisten (wajah berubah/bergerak). Ulangi dengan wajah tetap di tengah.'];
        }
        $pilih = self::pilihToleh($hasil[0], (array) $fotoToleh, $arah);
        if (isset($pilih['toleh'])) self::logKalibrasi('daftar', $user->id, $pilih['toleh'] + ['arah' => $arah, 'foto' => $pilih['jumlah']], $konsisten);
        if (!$pilih['ok']) return ['ok' => false, 'pesan' => $pilih['pesan']];

        // Template = rata-rata embedding foto depan, dinormalisasi
        $n = count($hasil[0]['embedding']);
        $rata = array_fill(0, $n, 0.0);
        foreach ($hasil as $h) foreach ($h['embedding'] as $k => $v) $rata[$k] += $v / count($hasil);
        $norma = sqrt(array_sum(array_map(fn ($v) => $v * $v, $rata))) ?: 1.0;
        $rata = array_map(fn ($v) => round($v / $norma, 6), $rata);

        $path = self::simpanFoto($fotoDepan[0], 'wajah_referensi');
        WajahTerdaftar::create([
            'user_id' => $user->id,
            'embedding' => $rata,
            'foto_path' => $path,
            'skor_konsistensi' => round($konsisten, 4),
            'persetujuan_at' => now(),
        ]);

        return ['ok' => true, 'pesan' => 'Wajah berhasil didaftarkan.'];
    }

    // ------------------------------------------------------------------ verifikasi absen

    /**
     * Verifikasi selfie absen.
     * @return array ['ok'=>bool, 'pesan'=>?, 'status'=>'cocok'|'tidak_terverifikasi', 'skor'=>?]  (foto disimpan pemanggil saat absen tercatat)
     */
    public static function verifikasi(User $user, string $fotoDepan, $fotoToleh, string $arah): array
    {
        $tpl = WajahTerdaftar::where('user_id', $user->id)->first();
        if (!$tpl) return ['ok' => false, 'pesan' => 'Wajah belum didaftarkan. Daftarkan wajah dulu di kartu absen.'];

        $depan = self::embed($fotoDepan);

        // Layanan wajah mati: absen tetap diterima tapi ditandai, supaya tidak memblokir semua peserta.
        if (($depan['kode'] ?? null) === 'layanan_mati') {
            Log::error('Absen wajah: layanan mati (user #' . $user->id . '): ' . ($depan['pesan'] ?? ''));
            return ['ok' => true, 'status' => 'tidak_terverifikasi', 'skor' => null];
        }
        if (!($depan['ok'] ?? false)) return ['ok' => false, 'pesan' => $depan['pesan'] ?? 'Foto tidak valid.'];

        $skor = self::cosinus($tpl->embedding, $depan['embedding']);
        if ($skor < self::ambang()) {
            Log::warning('Absen wajah TIDAK COCOK user #' . $user->id . ' skor ' . round($skor, 3));
            return ['ok' => false, 'pesan' => 'Wajah tidak cocok dengan wajah terdaftar. Pastikan pencahayaan cukup dan wajah tidak tertutup, lalu coba lagi.', 'skor' => $skor];
        }

        $pilih = self::pilihToleh($depan, (array) $fotoToleh, $arah);
        if (isset($pilih['toleh'])) self::logKalibrasi('absen', $user->id, $pilih['toleh'] + ['arah' => $arah, 'foto' => $pilih['jumlah']], $skor);
        if (!$pilih['ok']) return ['ok' => false, 'pesan' => $pilih['pesan']];

        return ['ok' => true, 'status' => 'cocok', 'skor' => round($skor, 4)];
    }

    // ------------------------------------------------------------------ util

    /** Simpan JPEG (base64) ke disk local (tidak bisa diakses publik). */
    public static function simpanFoto(string $base64, string $folder): ?string
    {
        $bin = base64_decode(Str::after($base64, ','), true);
        if ($bin === false || strlen($bin) < 100 || strlen($bin) > 3 * 1024 * 1024) return null;
        $info = @getimagesizefromstring($bin);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return null;
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]];
        $kecil = self::kompres($bin);
        if ($kecil !== null) { $bin = $kecil; $ext = 'jpg'; }
        $path = $folder . '/' . now()->format('Y/m') . '/' . Str::uuid() . '.' . $ext;
        Storage::disk('local')->put($path, $bin);
        return $path;
    }

    /** Sisi terpanjang & kualitas JPEG foto wajah yang disimpan (cukup untuk bukti, hemat disk). */
    public const FOTO_MAKS = 400;
    public const FOTO_KUALITAS = 72;

    /**
     * Perkecil & kompres foto (JPEG, sisi terpanjang <= $maks). Mengembalikan null bila GD tidak ada /
     * gambar rusak / hasilnya tidak lebih kecil — pemanggil lalu memakai data asli.
     */
    public static function kompres(string $bin, int $maks = self::FOTO_MAKS, int $kualitas = self::FOTO_KUALITAS): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;
        $src = @imagecreatefromstring($bin);
        if (!$src) return null;
        $w = imagesx($src); $h = imagesy($src);
        $skala = min(1, $maks / max($w, $h));
        $nw = max(1, (int) round($w * $skala)); $nh = max(1, (int) round($h * $skala));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($dst, true);
        ob_start(); imagejpeg($dst, null, $kualitas); $out = ob_get_clean();
        imagedestroy($src); imagedestroy($dst);
        return ($out && strlen($out) < strlen($bin)) ? $out : null;
    }

    /** Validasi kasar data URL / base64 gambar dari form. */
    public static function base64Valid($v): bool
    {
        return is_string($v) && strlen($v) > 200 && strlen($v) < 4 * 1024 * 1024
            && preg_match('#^(data:image/(jpeg|png|webp);base64,)?[A-Za-z0-9+/=\r\n]+$#', $v);
    }

    private static function logKalibrasi(string $jenis, int $userId, array $toleh, float $skor): void
    {
        Log::info("Absen wajah [$jenis] user #$userId skor=" . round($skor, 3) . ' toleh=' . json_encode($toleh));
    }
}
