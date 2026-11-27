<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Mou;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
public function index(Request $request)
{
    $search = $request->input('search');
    $mouId = $request->input('mou_id'); 
    $role = $request->input('role'); // Filter Role
    $sortBy = $request->input('sort', 'created_at');
    $direction = $request->input('direction', 'desc');

    $instansis = Mou::orderBy('nama_universitas', 'asc')->get();

    $query = User::with('mou')->where('id', '!=', auth()->id());

    // Search Nama/Email
    if ($search) {
        $query->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%");
        });
    }

    // Filter Instansi
    if ($mouId) {
        $query->where('mou_id', $mouId);
    }

    // Filter Role
    if ($role) {
        $query->where('role', $role);
    }

    // Logic Sorting
    if ($sortBy == 'name') {
        $query->orderBy('name', $direction);
    } elseif ($sortBy == 'role') {
        $query->orderBy('role', $direction);
    } else {
        $query->orderBy('created_at', $direction);
    }

    $allUsers = $query->paginate(10)->withQueryString();

    return view('users.index', compact('allUsers', 'instansis'));
}
public function update(Request $request, $id)
{
    // 1. Cari user yang akan diupdate
    $user = User::findOrFail($id);
    if ($user->id === auth()->id() && $request->input('role') !== 'admin') {
        return redirect()->back()->withErrors(['error' => 'Role akun Anda sendiri tidak bisa diturunkan dari admin.']);
    }

    // 2. Validasi input
    // email,'.$id bertujuan agar validasi unique mengabaikan email milik user ini sendiri
    $request->validate([
        'name'          => 'required|string|max:255',
        'email'         => 'required|email|unique:users,email,'.$id,
        'role'          => 'required|in:admin,ruangan,user,instansi,kasir',
        'program_studi' => 'nullable|string|max:255',
        'mou_id'        => 'nullable|exists:mous,id',
    ], [
        'name.required'  => 'Nama wajib diisi.',
        'email.unique'   => 'Email sudah digunakan oleh pengguna lain.',
        'role.required'  => 'Role harus dipilih.',
    ]);

    try {
        $mouLama = $user->mou_id;
        $mouBaru = $request->filled('mou_id') ? (int) $request->mou_id : null;

        // 3. Eksekusi Update
        $user->update([
            'name'          => strtoupper($request->name), // Biar rapi pakai huruf besar
            'email'         => $request->email,
            'role'          => $request->role,
            'program_studi' => $request->program_studi,
            'mou_id'        => $mouBaru,
        ]);

        // Asal kampus juga dipakai data magang (rekap, presensi kampus, sertifikat) -> ikut diperbarui bila dicentang
        $pesan = 'Informasi user ' . $user->name . ' berhasil diperbarui!';
        if ((int) $mouLama !== (int) $mouBaru && $request->boolean('sync_magang')) {
            $n = \App\Models\Mahasiswa::where('user_id', $user->id)
                ->where(function ($q) use ($mouLama) {
                    $mouLama ? $q->where('mou_id', $mouLama)->orWhereNull('mou_id') : $q->whereNull('mou_id');
                })
                ->update(['mou_id' => $mouBaru]);
            if ($n) $pesan .= ' Asal kampus pada ' . $n . ' data magang ikut diperbarui.';
        }

        return redirect()->back()->with('success', $pesan);
    } catch (\Exception $e) {
        return redirect()->back()->withErrors(['error' => 'Gagal memperbarui data: ' . $e->getMessage()]);
    }
}

    /** Admin mengganti password user (mis. mahasiswa lupa password). */
    public function gantiPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);
        if ($user->role === 'instansi') {
            return back()->withErrors(['error' => 'Password akun instansi diatur dari menu MoU / Instansi.']);
        }
        $request->validate([
            'password_baru' => 'required|string|min:6|max:64|confirmed',
        ], [
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user->forceFill(['password' => Hash::make($request->password_baru)])->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();

        return back()->with('success', 'Password ' . $user->name . ' berhasil diganti. Sampaikan password baru ke yang bersangkutan dan minta segera menggantinya lewat menu Ganti Password.');
    }

    public function approve($id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_approved' => true]);

        return redirect()->back()->with('success', 'Akun ' . $user->name . ' berhasil disetujui!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return redirect()->back()->withErrors(['error' => 'Akun yang sedang dipakai tidak bisa dihapus.']);
        }

        // Menghapus user ikut menghapus (cascade) ruangan, booking, data magang, penelitian, dll.
        // -> hanya akun yang belum punya data yang boleh dihapus.
        $terkait = array_filter([
            'ruangan'             => \App\Models\Ruangan::where('user_id', $user->id)->count(),
            'booking ruangan'     => \App\Models\BookingRuangan::where('user_id', $user->id)->count(),
            'data magang'         => \App\Models\Mahasiswa::where('user_id', $user->id)->count(),
            'pengajuan'           => \App\Models\Pengajuan::where('user_id', $user->id)->count(),
            'data pra penelitian' => \App\Models\PraPenelitian::where('user_id', $user->id)->count(),
        ]);
        if ($terkait) {
            $daftar = collect($terkait)->map(fn ($n, $k) => $n . ' ' . $k)->implode(', ');
            return redirect()->back()->withErrors(['error' => 'User ' . $user->name . ' tidak bisa dihapus karena masih terhubung ke ' . $daftar . '. Menghapusnya akan ikut menghapus data tersebut.']);
        }

        $user->delete();

        return redirect()->back()->with('success', 'User berhasil dihapus.');
    }


}