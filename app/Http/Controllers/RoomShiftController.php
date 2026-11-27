<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ruangan;
use App\Models\RoomShift;

class RoomShiftController extends Controller
{
    // Pastikan hanya admin yang bisa akses
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || auth()->user()->role !== 'admin') {
                abort(403);
            }
            return $next($request);
        });
    }

    // Tampilkan halaman daftar shift per ruangan
    public function index($ruangan_id)
    {
        $ruangan = Ruangan::with('roomShifts')->findOrFail($ruangan_id);
        return view('ruangan.shifts', compact('ruangan'));
    }

    // Simpan shift baru
    public function store(Request $request, $ruangan_id)
    {
        $request->validate([
            'nama_shift'  => 'required|string|max:255',
            'jam_masuk'   => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'jam_keluar'  => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
        ], [
            'jam_masuk.regex'  => 'Format jam masuk harus JJ:MM.',
            'jam_keluar.regex' => 'Format jam keluar harus JJ:MM.',
        ]);
        Ruangan::findOrFail($ruangan_id);

        // Cek duplikat nama shift di ruangan yang sama
        $exists = RoomShift::where('ruangan_id', $ruangan_id)
                           ->where('nama_shift', $request->nama_shift)
                           ->exists();

        if ($exists) {
            return back()->with('error', 'Nama shift tersebut sudah ada di ruangan ini.');
        }

        RoomShift::create([
            'ruangan_id'  => $ruangan_id,
            'nama_shift'  => $request->nama_shift,
            'jam_masuk'   => $request->jam_masuk,
            'jam_keluar'  => $request->jam_keluar,
            // Otomatis dari jam: jam keluar <= jam masuk berarti pulang keesokan hari (shift malam)
            'lintas_hari' => substr($request->jam_keluar, 0, 5) <= substr($request->jam_masuk, 0, 5), 
        ]);

        return back()->with('success', 'Jam Kerja/Shift berhasil ditambahkan!');
    }

    // Hapus shift
    public function destroy($id)
    {
        $shift = RoomShift::findOrFail($id);
        $shift->delete();
        return back()->with('success', 'Jam Kerja/Shift berhasil dihapus!');
    }
}