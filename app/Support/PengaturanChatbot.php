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
        $res = null;
        for ($coba = 1; $coba <= 2; $coba++) {
            try {
                $res = Http::timeout(30)->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $token,
                ])->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $body);
            } catch (\Throwable $e) {
                // Timeout/putus tidak dicoba ulang agar pengguna tidak menunggu terlalu lama
                return ['ok' => false, 'text' => null, 'error' => 'Koneksi gagal: ' . mb_substr($e->getMessage(), 0, 200)];
            }
            // 503 (server Gemini sibuk) / 429 (antre) biasanya sesaat: coba sekali lagi
            if (in_array($res->status(), [429, 503], true) && $coba === 1) {
                usleep(1500000);
                continue;
            }
            break;
        }

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?: mb_substr($res->body(), 0, 200);
            return ['ok' => false, 'text' => null, 'error' => 'HTTP ' . $res->status() . ': ' . $msg, 'status' => $res->status()];
        }

        $parts = $res->json('candidates.0.content.parts') ?? [];
        $text = trim(implode('', array_map(fn ($p) => $p['text'] ?? '', $parts)));
        if ($text === '') return ['ok' => false, 'text' => null, 'error' => 'Jawaban AI kosong.'];

        return ['ok' => true, 'text' => $text, 'error' => null];
    }
}
