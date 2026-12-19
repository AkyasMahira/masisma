<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Akun yang diblokir admin langsung dikeluarkan dari semua sesi yang masih terbuka
 * (HP/laptop lain, "ingat saya") pada permintaan berikutnya.
 */
class TolakAkunDiblokir
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'diblokir') && $user->diblokir()) {
            $pesan = $user->pesanBlokir();
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $pesan, 'pesan' => $pesan], 403);
            }
            return redirect()->route('login')->withErrors(['email' => $pesan]);
        }

        return $next($request);
    }
}
