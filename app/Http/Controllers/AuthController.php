<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Mou;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log; // Untuk mencatat error di log file
use Illuminate\Validation\ValidationException; // PENTING: Untuk menangani error validasi
use Exception; // PENTING: Untuk menangani error sistem umum
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
class AuthController extends Controller
{
    /**
     * Menampilkan halaman login & register.
     */
     
     /**
 * Menampilkan form minta link reset password
 */
public function showLinkRequestForm()
{
    return view('auth.passwords.email');
}

/**
 * Kirim link reset ke email
 */
public function sendResetLinkEmail(Request $request)
{
    $request->validate(['email' => 'required|email']);

    // Akun portal instansi (@sindikat.com) bukan kotak surat sungguhan -> permintaan diteruskan ke admin Diklat
    $akunInstansi = \App\Models\User::where('email', trim($request->email))->where('role', 'instansi')->first();
    if ($akunInstansi || \Illuminate\Support\Str::endsWith(strtolower(trim($request->email)), '@' . \App\Support\AkunInstansi::DOMAIN)) {
        if ($akunInstansi) {
            $akunInstansi->forceFill(['reset_diminta_at' => now()])->save();
        }
        return back()->with('status', 'Permintaan reset password sudah diteruskan ke admin Diklat RSUD SLG. Password baru akan dikirim ke PIC instansi Anda. Bila mendesak, hubungi admin Diklat.');
    }

    try {
        $status = Password::sendResetLink($request->only('email'));
    } catch (\Throwable $e) {
        // mis. SMTP Gmail menolak login -> jangan tampilkan halaman error 500
        Log::error('Kirim link reset password gagal: ' . $e->getMessage());
        return back()->withInput()->withErrors(['email' => 'Maaf, pengiriman email sedang gangguan. Silakan coba lagi nanti atau hubungi admin Diklat RSUD SLG untuk reset password.']);
    }

    if ($status === Password::RESET_LINK_SENT) {
        return back()->with('status', 'Link reset password telah dikirim ke email Anda! Cek juga folder Spam.');
    }
    if ($status === Password::RESET_THROTTLED) {
        return back()->withInput()->withErrors(['email' => 'Link reset baru saja dikirim. Tunggu 1 menit sebelum meminta lagi, dan cek folder Spam.']);
    }
    return back()->withInput()->withErrors(['email' => 'Email tidak terdaftar di Sindikat.']);
}

/** Halaman ganti password (akun yang sedang login). */
public function showGantiPassword()
{
    return view('auth.ganti_password');
}

public function gantiPassword(Request $request)
{
    $request->validate([
        'password_lama' => 'required',
        'password' => 'required|min:6|confirmed|different:password_lama',
    ], [
        'password_lama.required' => 'Password lama wajib diisi.',
        'password.required' => 'Password baru wajib diisi.',
        'password.min' => 'Password baru minimal 6 karakter.',
        'password.confirmed' => 'Konfirmasi password baru tidak sama.',
        'password.different' => 'Password baru harus berbeda dari password lama.',
    ]);

    $user = $request->user();
    if (!Hash::check($request->password_lama, $user->password)) {
        return back()->withErrors(['password_lama' => 'Password lama salah.']);
    }

    $user->forceFill(['password' => Hash::make($request->password)])->setRememberToken(Str::random(60));
    $user->save();

    return back()->with('success', 'Password berhasil diganti. Gunakan password baru saat login berikutnya.');
}

/**
 * Menampilkan form input password baru
 */
public function showResetForm($token)
{
    return view('auth.passwords.reset', ['token' => $token]);
}

/**
 * Update password ke database
 */
public function resetPassword(Request $request)
{
    $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:6|confirmed',
    ]);

    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password)
            ])->setRememberToken(Str::random(60));
            $user->save();

            event(new PasswordReset($user));
        }
    );

    return $status === Password::PASSWORD_RESET
        ? redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan login.')
        : back()->withErrors(['email' => 'Terjadi kesalahan saat mereset password.']);
}
    public function showLoginForm()
    {
        try {
            // Ambil data MoU yang masih aktif
            $universitas = Mou::whereDate('tanggal_keluar', '>=', now())
                ->orderBy('nama_universitas')
                ->get();

            return view('auth.login', compact('universitas'));
        } catch (Exception $e) {
            // Jika gagal load halaman (misal DB mati), tampilkan error 500
            return response()->view('errors.500', ['exception' => $e], 500);
        }
    }

    /**
     * Proses Login
     */
    public function login(Request $request)
    {
        try {
            // 1. Validasi Input
            $credentials = $request->validate([
                'email'    => 'required|email',
                'password' => 'required',
            ], [
                'email.required'    => 'Email wajib diisi.',
                'email.email'       => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.',
            ]);

            // 2. Coba Login
            if (Auth::attempt($credentials)) {
                $user = Auth::user();

                // Akun diblokir admin: tolak masuk
                if ($user->diblokir()) {
                    $pesan = $user->pesanBlokir();
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return back()->withErrors(['email' => $pesan])->withInput($request->only('email'));
                }

                $request->session()->regenerate();

                // 3. Cek Status Approval
                // Aturan: User biasa (bukan admin/ruangan) harus diapprove dulu
                // if (!in_array($user->role, ['admin', 'ruangan'])) {
                //     if (!$user->is_approved) {
                //         Auth::logout(); // Tendang keluar
                //         return back()->withErrors([
                //             'email' => 'Akun Anda sedang menunggu persetujuan Admin. Silakan hubungi Diklat.'
                //         ]);
                //     }
                // }

                // 4. Redirect Berdasarkan Role
                if ($user->role === 'admin') {
                    return redirect()->intended('/dashboard');
                } elseif ($user->role === 'ruangan') {
                    return redirect()->route('kepala_ruangan.dashboard');
                } elseif ($user->role === 'instansi') {
                    return redirect()->route('instansi.dashboard');
                } else {
                    // Pastikan route 'dashboard' ini ada di web.php
                    return redirect()->route('dashboard'); 
                }
            }

            // 5. Jika Gagal Login (Password Salah / Email tidak ditemukan)
            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->withInput();

        } catch (ValidationException $e) {
            // Lempar error validasi agar ditangani Laravel (kembali ke form dengan pesan error input)
            throw $e;
        } catch (Exception $e) {
            // Tangkap Error Sistem (DB mati, Typo, dll)
            Log::error("Error saat Login: " . $e->getMessage());
            return back()->withErrors([
                'email' => 'Terjadi kesalahan sistem. Silakan coba lagi.'
            ])->withInput();
        }
    }

    /**
     * Proses Register
     */
    /**
     * Daftar ruangan (booking kampus yang disetujui & masih berjalan) untuk form Daftar:
     * disaring per instansi + prodi, beserta sisa kuota realtime. Tanpa data pribadi.
     */
    public function ruanganTersedia(Request $request)
    {
        $mouId = (int) $request->get('mou');
        $prodi = (string) $request->get('prodi', '');
        if (!$mouId || trim($prodi) === '') return response()->json([]);
        $data = \App\Models\BookingRuangan::with('ruangan', 'grup')->withCount('pesertas')
            ->where('mou_id', $mouId)->where('status', 'approved')
            ->whereDate('tanggal_selesai', '>=', now()->toDateString())
            ->orderBy('tanggal_mulai')->get()
            ->filter(fn ($b) => $b->cocokProdi($prodi) && !$b->lanjutanRotasi())
            ->map(fn ($b) => [
                'id'      => $b->id,
                'ruangan' => optional($b->ruangan)->nm_ruangan ?? 'Ruangan',
                'prodi'   => trim(($b->jenjang && stripos((string) $b->prodi, (string) $b->jenjang) !== 0 ? $b->jenjang . ' ' : '') . ($b->prodi ?: 'Semua prodi')),
                'periode' => $b->tanggal_mulai->translatedFormat('d M Y') . ' – ' . $b->tanggal_selesai->translatedFormat('d M Y'),
                'ruang_sd'=> optional($b->ruangan_selesai)->translatedFormat('d M Y'),
                'kuota'   => (int) $b->jumlah_peserta,
                'terisi'  => (int) $b->pesertas_count,
                'sisa'    => max(0, (int) $b->jumlah_peserta - (int) $b->pesertas_count),
            ])->values();
        return response()->json($data)->header('Cache-Control', 'no-store');
    }

    public function register(Request $request)
    {
        try {
            // 1. Validasi Input (Custom Bahasa Indonesia)
            $request->validate([
                'name'          => 'required|string|max:255',
                'jenis_kelamin' => 'required|in:L,P',
                'email'         => 'required|string|email|max:255|unique:users',
                'password'      => 'required|string|min:6|confirmed',
                'program_studi' => 'required|string|max:255',
                'mou_id'        => 'required|exists:mous,id',
                'keperluan'     => 'required|in:magang,penelitian',
                'booking_id'    => 'required_if:keperluan,magang|nullable|integer',
            ], [
                'keperluan.required' => 'Pilih keperluan: Magang/PKL atau Penelitian.',
                'booking_id.required_if' => 'Pilih ruangan awal sesuai booking kampus Anda.',
                'name.required'      => 'Nama lengkap wajib diisi.',
                'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
                'jenis_kelamin.in'   => 'Jenis kelamin tidak valid.',
                'email.required'     => 'Email wajib diisi.',
                'email.email'        => 'Format email tidak valid.',
                'email.unique'       => 'Email ini sudah terdaftar. Silakan Login saja.',
                'password.required'  => 'Password wajib diisi.',
                'password.min'       => 'Password minimal 6 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'program_studi.required' => 'Program studi wajib dipilih.',
                'mou_id.required'    => 'Instansi/Universitas wajib dipilih.',
            ]);

            // 2. Validasi Tambahan: Cek Keaktifan MoU Manual
            $mou = Mou::where('id', $request->mou_id)
                ->whereDate('tanggal_keluar', '>=', now())
                ->first();

            if (!$mou) {
                // Lempar error validasi manual jika MoU expired
                throw ValidationException::withMessages([
                    'mou_id' => 'MoU instansi tersebut sudah kedaluwarsa atau tidak aktif.'
                ]);
            }

            // 3. Magang/PKL: wajib memilih ruangan dari booking kampus (instansi + prodi sama, kuota masih ada).
            //    Satu kursi langsung dipesan atas nama akun ini (tampil di daftar peserta portal kampus).
            $user = \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
                $booking = null;
                if ($request->keperluan === 'magang') {
                    $booking = \App\Models\BookingRuangan::with('ruangan')->whereKey($request->booking_id)->lockForUpdate()->first();
                    if (!$booking || (int) $booking->mou_id !== (int) $request->mou_id || $booking->status !== 'approved'
                        || $booking->tanggal_selesai->lt(now()->startOfDay())) {
                        throw ValidationException::withMessages(['booking_id' => 'Ruangan yang dipilih bukan booking instansi Anda atau sudah tidak berlaku. Pilih ulang ruangan.']);
                    }
                    if (!$booking->cocokProdi($request->program_studi)) {
                        throw ValidationException::withMessages(['booking_id' => 'Ruangan yang dipilih untuk prodi ' . ($booking->prodi ?: $booking->jenjang) . ', tidak sesuai prodi Anda.']);
                    }
                    if ($booking->pesertas()->count() >= (int) $booking->jumlah_peserta) {
                        throw ValidationException::withMessages(['booking_id' => 'Kuota ruangan ' . optional($booking->ruangan)->nm_ruangan . ' baru saja penuh. Pilih ruangan lain.']);
                    }
                }

                $user = User::create([
                    'name'          => strtoupper($request->name),
                    'jenis_kelamin' => $request->jenis_kelamin,
                    'email'         => $request->email,
                    'password'      => Hash::make($request->password),
                    'role'          => 'user',
                    'mou_id'        => $request->mou_id,
                    'program_studi' => $request->program_studi,
                    'is_approved'   => 1,
                ]);

                if ($booking) {
                    \App\Models\BookingPeserta::create([
                        'booking_ruangan_id' => $booking->id,
                        'nama'           => $user->name,
                        'email'          => $user->email,
                        'prodi'          => $user->program_studi,
                        'tipe_mahasiswa' => 'magang',
                        'jenis_kelamin'  => $user->jenis_kelamin,
                        'status'         => 'approved',
                        'catatan_admin'  => 'Mendaftar sendiri saat daftar akun (menunggu isi Data Magang).',
                        'user_id'        => $user->id,
                    ]);
                }
                return $user;
            });


            // 4. Auto Login & Redirect
            Auth::login($user);
            $request->session()->regenerate();
            
            // Redirect ke dashboard dengan pesan sukses
            return redirect()->route('dashboard')->with('success', 'Registrasi berhasil! Selamat datang.');

        } catch (ValidationException $e) {
            // --- KUNCI: Lempar balik error validasi ke Laravel ---
            // Ini membuat error "Email sudah terdaftar" muncul di bawah kolom input, 
            // BUKAN sebagai error "The given data was invalid" di try-catch umum.
            throw $e;
            
        } catch (Exception $e) {
            // --- FALLBACK ERROR SISTEM ---
            // Ini menangkap error kodingan, database mati, route tidak ditemukan, dll.
            Log::error("Error saat Register: " . $e->getMessage());

            return back()->withInput()->withErrors([
                'email' => 'Gagal mendaftar karena kesalahan sistem. Silakan coba lagi.'
            ]);
        }
    }

    /**
     * Proses Logout
     */
    public function logout(Request $request)
    {
        try {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login');
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error saat Logout: ' . $e->getMessage());
            return back()->withErrors(['email' => 'Gagal logout. Silakan coba lagi.']);
        }
    }
}