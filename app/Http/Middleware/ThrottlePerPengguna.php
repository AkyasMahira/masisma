<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Pengganti alias 'throttle'.
 *
 * Semua pengunjung Sindikat masuk lewat NAT 192.168.244.1 (tanpa X-Forwarded-For), sehingga
 * pembatasan bawaan Laravel yang dihitung per IP menjadi batas BERSAMA untuk seluruh pengguna.
 * Di sini kunci pembatas dihitung per:
 *  - akun (bila sudah login),
 *  - email yang dicoba (login & lupa/reset password -> menahan tebak password per akun),
 *  - sesi browser (pengunjung publik lain).
 */
class ThrottlePerPengguna extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $rute = $request->route();
        $kunciRute = $rute ? ($rute->getName() ?: $rute->uri()) : $request->path();

        if ($user = $request->user()) {
            return sha1('akun|' . $user->getAuthIdentifier() . '|' . $kunciRute);
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        if ($email !== '' && in_array($kunciRute, ['login.post', 'password.email', 'password.update', 'register.post'], true)) {
            return sha1('email|' . $email . '|' . $kunciRute);
        }

        $sesi = $request->hasSession() ? $request->session()->getId() : '';
        return sha1('sesi|' . $sesi . '|' . $request->ip() . '|' . $kunciRute);
    }
}
