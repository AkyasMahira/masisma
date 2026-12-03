<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Token AI (Google Gemini) untuk asisten chat Sindi/Dika di dashboard, diatur admin dari aplikasi.
 * Disimpan di storage/app/pengaturan_chatbot.json; token dienkripsi dengan APP_KEY.
 * Bila belum diisi, dipakai GEMINI_API_KEY dari .env (config services.gemini.key).
 */
class PengaturanChatbot
{
    public const MODEL_DEFAULT = 'gemini-3.8-flash';

    private static function path()
    {
        return storage_path('app/pengaturan_chatbot.json');
    }

    public static function baca(): ?array
    {
        $f = self::path();
        if (!is_file($f)) return null;
        $d = json_decode((string) @file_get_contents($f), true);
        return is_array($d) ? $d : null;
    }

    /** Token aktif: dari aplikasi bila ada, jika tidak dari .env. */
    public static function token(?array $d = null): ?string
    {
        $d = $d ?? self::baca();
        if (!empty($d['token'])) {
            try { return Crypt::decryptString($d['token']); } catch (\Throwable $e) { /* jatuh ke .env */ }
        }
        $env = (string) config('services.gemini.key');
        return $env !== '' ? $env : null;
    }

    public static function model(?array $d = null): string
    {
        $d = $d ?? self::baca();
        $m = trim((string) ($d['model'] ?? ''));
        return preg_match('/^[a-z0-9.\-]+$/i', $m) ? $m : self::MODEL_DEFAULT;
    }

    public static function aktif(?array $d = null): bool
    {
        $d = $d ?? self::baca();
        return $d === null ? true : (bool) ($d['aktif'] ?? true);
    }

    public static function simpan(?string $tokenPolos, string $model, bool $aktif, $olehUserId): void
    {
        $lama = self::baca() ?? [];
        $d = [
            'token' => $tokenPolos !== null ? Crypt::encryptString($tokenPolos) : ($lama['token'] ?? null),
            'model' => $model,
            'aktif' => $aktif,
            'diubah_at' => now()->toDateTimeString(),
            'diubah_oleh' => $olehUserId,
        ];
        @mkdir(dirname(self::path()), 0775, true);
        file_put_contents(self::path(), json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        @chmod(self::path(), 0640);
    }

    /**
     * Kirim percakapan ke Gemini. $riwayat = [['role'=>'user'|'model','text'=>...], ...]
     * Mengembalikan ['ok'=>bool, 'text'=>string|null, 'error'=>string|null].
     */
    public static function tanya(string $systemPrompt, array $riwayat, ?string $token = null, ?string $model = null): array
    {
        $token = $token ?? self::token();
        if (!$token) return ['ok' => false, 'text' => null, 'error' => 'Token AI belum diatur.'];
        $model = $model ?? self::model();

        $contents = [];
        foreach ($riwayat as $r) {
            $contents[] = ['role' => $r['role'] === 'model' ? 'model' : 'user', 'parts' => [['text' => (string) $r['text']]]];
        }

        $body = [
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => $contents,
            'generationConfig' => ['temperature' => 0.6, 'maxOutputTokens' => 1024],
        ];
        // Model utama dulu; bila server Gemini sibuk (macet/timeout, 429, 5xx) langsung pindah ke model
        // cadangan yang ringan supaya pengguna tidak menunggu lama. Token ditolak (401/403) tidak dicoba ulang.
        $urutan = array_values(array_unique(array_merge([$model], self::MODEL_CADANGAN)));
        $hasilUtama = null;
        foreach ($urutan as $i => $m) {
            $r = self::kirim($token, $m, $body, $i === 0 ? 12 : 15);
            if ($i === 0) $hasilUtama = $r;
            if ($r['ok']) {
                return $r + ['model' => $m, 'cadangan' => $i > 0, 'error_utama' => $i > 0 ? $hasilUtama['error'] : null];
            }
            if (empty($r['sibuk'])) break;
        }
        return $hasilUtama;
    }

    /** Model ringan yang dipakai otomatis bila model utama sedang sibuk di sisi Google. */
    public const MODEL_CADANGAN = ['gemini-flash-lite-latest', 'gemini-3.5-flash-lite'];

    private static function kirim(string $token, string $model, array $body, int $timeout): array
    {
        try {
            $res = Http::connectTimeout(8)->timeout($timeout)->withHeaders([
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $token,
            ])->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $body);
        } catch (\Throwable $e) {
            $macet = str_contains($e->getMessage(), 'timed out') || str_contains($e->getMessage(), 'error 28');
            return ['ok' => false, 'text' => null, 'sibuk' => true,
                'error' => $macet ? "Server Gemini tidak menjawab dalam {$timeout} detik (model {$model} sedang sibuk)." : 'Koneksi gagal: ' . mb_substr($e->getMessage(), 0, 200)];
        }
        if (!$res->successful()) {
            $msg = $res->json('error.message') ?: mb_substr($res->body(), 0, 200);
            $s = $res->status();
            return ['ok' => false, 'text' => null, 'status' => $s, 'sibuk' => $s === 429 || $s >= 500,
                'error' => 'HTTP ' . $s . ': ' . $msg];
        }
        $parts = $res->json('candidates.0.content.parts') ?? [];
        $text = trim(implode('', array_map(fn ($p) => $p['text'] ?? '', $parts)));
        if ($text === '') return ['ok' => false, 'text' => null, 'sibuk' => true, 'error' => 'Jawaban AI kosong.'];
        return ['ok' => true, 'text' => $text, 'error' => null];
    }
}
