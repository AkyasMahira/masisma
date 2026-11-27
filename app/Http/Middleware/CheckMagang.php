<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Pengajuan;

class CheckMagang
{
    public function handle($request, Closure $next)
    {
        $user = auth()->user();

        if ($user && $user->role === 'admin') {
            return $next($request);
        }

        $cek = Pengajuan::where('user_id', auth()->id())
            ->where('jenis', 'magang')
            ->where('status', 'approved')
            ->first();

        // Peserta dari booking instansi / input admin tidak lewat menu Pengajuan,
        // tapi sudah punya data magang -> tetap boleh masuk.
        if (!$cek && $user && \App\Models\Mahasiswa::where('user_id', $user->id)->exists()) {
            return $next($request);
        }

        if (!$cek) {
            abort(403, 'Akses ditolak: Anda belum disetujui untuk magang.');
        }

        return $next($request);
    }
}
