<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

/** Lonceng notifikasi: daftar, ringkasan (untuk polling), buka (tandai dibaca + arahkan), tandai semua. */
class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'belum' ? 'belum' : 'semua';
        $notif = Notifikasi::where('user_id', auth()->id())
            ->when($filter === 'belum', fn ($q) => $q->whereNull('dibaca_at'))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('notifikasi.index', [
            'notif' => $notif,
            'filter' => $filter,
            'jumlahBelum' => Notifikasi::where('user_id', auth()->id())->whereNull('dibaca_at')->count(),
        ]);
    }

    /** JSON ringkas: jumlah belum dibaca + 8 terbaru. Dipanggil lonceng tiap ±60 detik. */
    public function ringkas()
    {
        $uid = auth()->id();
        $daftar = Notifikasi::where('user_id', $uid)->orderByDesc('id')->limit(8)->get()->map(fn ($n) => [
            'id' => $n->id,
            'judul' => $n->judul,
            'pesan' => $n->pesan,
            'ikon' => $n->ikon ?: 'bi-bell',
            'dibaca' => (bool) $n->dibaca_at,
            'waktu' => $n->created_at->diffForHumans(),
            'buka' => route('notifikasi.buka', $n->id),
        ]);

        return response()->json([
            'belum' => Notifikasi::where('user_id', $uid)->whereNull('dibaca_at')->count(),
            'daftar' => $daftar,
        ])->header('Cache-Control', 'no-store');
    }

    public function buka(Notifikasi $notifikasi)
    {
        abort_unless((int) $notifikasi->user_id === (int) auth()->id(), 404);
        if (!$notifikasi->dibaca_at) $notifikasi->update(['dibaca_at' => now()]);

        // Hanya tautan internal (path) yang diikuti
        $url = (string) $notifikasi->url;
        return redirect(str_starts_with($url, '/') && !str_starts_with($url, '//') ? url($url) : route('notifikasi.index'));
    }

    public function bacaSemua(Request $request)
    {
        Notifikasi::where('user_id', auth()->id())->whereNull('dibaca_at')->update(['dibaca_at' => now()]);
        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
