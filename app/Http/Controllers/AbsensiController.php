<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use App\Models\Dispensasi;
use App\Models\Absensi;
use App\Models\Mahasiswa;
use App\Models\Ruangan;
use App\Models\RoomSequence;
use App\Models\ShiftSchedule;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Carbon\CarbonPeriod;
class AbsensiController extends Controller
{
    // Radius absen (meter) dari titik pusat RSUD; dipakai server & tampilan peta kartu absen
    const RADIUS_ABSEN = 300;

    /**
     * Zona di dalam radius absen yang DITUTUP (bukan area RSUD, mis. kos/permukiman di sekitar rumah sakit).
     * Absen dari titik di dalam lingkaran ini ditolak. Ditambah 19-12-2026 dari titik absen mahasiswa yang
     * terbukti (foto selfie) absen dari kos di sisi selatan RSUD.
     */
    const ZONA_TERTUTUP = [
        ['nama' => 'kos / permukiman di sisi selatan RSUD', 'lat' => -7.82233989, 'lng' => 112.05820566, 'radius' => 30],
    ];
    // Akurasi GPS terburuk (meter) yang masih diterima; sama dengan batas di kartu absen
    const AKURASI_MAKS = 200;
    // Titik GPS kembar dengan akurasi <= ini dianggap dugaan lokasi palsu (titik kembar dari Wi-Fi biasanya akurasinya > 5 m)
    const AKURASI_CURIGA = 5;

    // Koordinat Pusat RSUD SLG
    protected $rsudLat = -7.82159559;
    protected $rsudLng = 112.05786417;

   /**
    * Sesi masuk dianggap "hangus" (lupa absen pulang) sehingga mahasiswa boleh
    * absen masuk lagi di hari berikutnya. Diberi kelonggaran shift malam untuk
    * checkout pagi hari sampai jam 10. Sesi hangus TIDAK dapat kredit (jadi Alfa).
    */
   /**
    * Jadwal (shift & jam) mahasiswa untuk hari ini, atau null bila libur / tidak ada jadwal.
    * @return array|null ['shift' => string, 'room_id' => int, 'start' => Carbon, 'end' => Carbon]
    */
   private function jadwalHariIni(Mahasiswa $mahasiswa, Carbon $now)
   {
       $today = $now->toDateString();
       $seq = RoomSequence::where('mahasiswa_id', $mahasiswa->id)
           ->where('start_date', '<=', $today)->where('end_date', '>=', $today)
           ->with('ruangan')->first();
       if (!$seq || !$seq->ruangan) return null;

       if ($seq->ruangan->kategori === 'shift') {
           $jadwal = ShiftSchedule::where('mahasiswa_id', $mahasiswa->id)->where('tanggal', $today)->first();
           if (!$jadwal || strtolower($jadwal->shift_type) === 'libur') return null;
           $shift = $jadwal->shift_type;
       } else {
           $day = $now->dayOfWeekIso;
           if ($day > 5) return null;
           $shift = $day == 5 ? 'Jumat' : 'Reguler';
       }

       $t = $this->getShiftTimes($shift, $now, $seq->ruangan->id);
       if (empty($t['start']) || empty($t['end'])) return null;
       return ['shift' => $shift, 'room_id' => $seq->ruangan->id, 'start' => $t['start'], 'end' => $t['end']];
   }

   /**
    * Dispensasi terlambat hari ini (menunggu ACC atau sudah disetujui) dan belum ada absen masuk hari ini.
    * Mengembalikan dispensasinya (yang terbaru), atau null. Dispensasi yang disetujui sebelum shift dimulai
    * tidak lagi membuat absen masuk di masa depan, jadi masuknya dibuat di sini saat mahasiswa menekan tombol.
    */
   private function dispenTerlambatPending(Mahasiswa $mahasiswa, Carbon $now)
   {
       $today = $now->toDateString();
       $dispen = Dispensasi::where('mahasiswa_id', $mahasiswa->id)
           ->where('kategori', 'terlambat')->whereIn('status', ['pending', 'approved'])
           ->whereDate('tanggal_mulai', '<=', $today)->whereDate('tanggal_selesai', '>=', $today)
           ->orderByDesc('id')->first();
       if (!$dispen) return null;
       $adaMasuk = Absensi::where('mahasiswa_id', $mahasiswa->id)->where('type', 'masuk')
           ->whereDate('created_at', $today)->exists();
       return $adaMasuk ? null : $dispen;
   }

   /**
    * Buat absen masuk sementara "Dispen Terlambat (Pending)" (jam masuk = mulai shift) bila
    * dispensasi terlambat hari ini belum di-ACC dan shift sudah dimulai. Saat ACC, jam masuk
    * & pasangan absen pulangnya disesuaikan oleh DispensasiController.
    */
   /** Jadwal hari ini bila absen masuk sementara (dispensasi terlambat pending) boleh dibuat, selain itu null. */
   private function jadwalMasukSementara(Mahasiswa $mahasiswa, Carbon $now)
   {
       if (!$this->dispenTerlambatPending($mahasiswa, $now)) return null;
       $j = $this->jadwalHariIni($mahasiswa, $now);
       if (!$j || $now->lt($j['start']) || $now->gt($j['end']->copy()->addHours(12))) return null;
       return $j;
   }

   private function masukSementaraDispen(Mahasiswa $mahasiswa, Carbon $now, ?Request $request = null)
   {
       $j = $this->jadwalMasukSementara($mahasiswa, $now);
       if (!$j) return null;
       $disetujui = optional($this->dispenTerlambatPending($mahasiswa, $now))->status === 'approved';

       // Dibuat dari tombol absen (GPS, perangkat & area RSUD sudah divalidasi): simpan titik GPS-nya
       return Absensi::create([
           'mahasiswa_id' => $mahasiswa->id,
           'jam_masuk' => $j['start'],
           'type' => 'masuk',
           'keterangan' => $disetujui ? 'Dispen Disetujui (Shift ' . $j['shift'] . ')' : 'Dispen Terlambat (Pending)',
           'latitude' => $request?->input('lat'),
           'longitude' => $request?->input('lng'),
           'location_accuracy' => $request?->input('acc'),
       ]);
   }

   private function sesiHangus($jamMasukStr, ?Carbon $now = null)
   {
       if (!$jamMasukStr) return false;
       $now = $now ?: Carbon::now();
       try { $masuk = Carbon::parse($jamMasukStr); } catch (\Exception $e) { return false; }
       $bedaHari = $masuk->toDateString() !== $now->toDateString();
       $elapsed  = (int) $masuk->diffInHours($now, true);
       return $elapsed > 16 || ($bedaHari && $now->hour >= 10);
   }

   public function card($token)
    {
        try {
            // if (!auth()->check()) return redirect()->route('login');

            // $currentUser = auth()->user(); 
            
            // Tambahkan relasi 'user' agar kita bisa baca device_id mahasiswanya
            $mahasiswa = Mahasiswa::with(['mou', 'user'])->where('share_token', $token)->first();
            if ($mahasiswa && $mahasiswa->user && $mahasiswa->user->diblokir()) {
                abort(403, $mahasiswa->user->pesanBlokir());
            }
            if (!$mahasiswa) {
                // Link kartu lama (mis. periode sudah diganti): arahkan pemilik akun ke kartu periode aktifnya
                $aktif = auth()->check() ? Mahasiswa::where('user_id', auth()->id())->where('status', 'aktif')->latest('tanggal_mulai')->first() : null;
                if ($aktif && $aktif->share_token) {
                    return redirect()->route('absensi.card', $aktif->share_token);
                }
                abort(404, 'Link kartu absen tidak berlaku. Buka kartu absen terbaru dari Dashboard Magang.');
            }

            // FIX KEAMANAN: Izinkan jika yang buka adalah pemiliknya ATAU dia adalah Admin
            // if ($mahasiswa->user_id !== $currentUser->id && $currentUser->role !== 'admin') {
            //     abort(403, 'Unauthorized action.');
            // }

            $now = Carbon::now();
            $today = $now->toDateString();
            
            // FIX TAMPILAN: Gunakan data akun mahasiswa, BUKAN akun yang sedang login (jika admin)
            $mhsUser = $mahasiswa->user;
            $deviceStatus = is_null($mhsUser->device_id) ? 'need_register' : 'registered';

            $data = [
                'mahasiswa' => $mahasiswa,
                'user' => $mhsUser, // Pass data mahasiswa
                'deviceStatus' => $deviceStatus,
                'absenHariIni' => null,
                'riwayat' => [],
                'dispensasiAktif' => null,
                'ruangan' => null,
                'todayShift' => null,
                'scheduleInfo' => 'Memuat...',
                'shiftCalendar' => [],
                'error_state' => null,
                // Absen wajah (aktif bila dinyalakan admin)
                // Dikecualikan admin (kamera HP bermasalah) -> kartu absen berperilaku seperti absen wajah nonaktif
                'wajahAktif' => \App\Support\AbsenWajah::berlakuUntuk($mhsUser->id),
                'wajahTerdaftar' => \App\Models\WajahTerdaftar::where('user_id', $mhsUser->id)->exists(),
                'arahToleh' => null,
                'wajahWajib' => \App\Support\AbsenWajah::wajib(),
                'wajahWajibMulai' => \App\Support\AbsenWajah::wajibMulai(),
            ];
            if ($data['wajahAktif']) {
                // Arah toleh diacak tiap halaman dibuka; dipakai sekali saat absen/daftar wajah
                $data['arahToleh'] = \App\Support\AbsenWajah::arahAcak();
                session(['absen_wajah_arah.' . $mahasiswa->id => $data['arahToleh']]);
            }

            if ($mahasiswa->status !== 'aktif') {
                $data['error_state'] = 'Akun Nonaktif / Masa Magang Selesai.';
                return view('absensi.card', $data);
            }

            // Sequence Ruangan
            $sequence = RoomSequence::where('mahasiswa_id', $mahasiswa->id)
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->with('ruangan')->first();

            if (!$sequence) {
                $data['error_state'] = 'Tidak ada jadwal ruangan hari ini.';
                return view('absensi.card', $data);
            }

            $data['ruangan'] = $sequence->ruangan;

            // Logic Tampilan Jadwal (Shift/Non-Shift)
            if ($sequence->ruangan->kategori === 'shift') {
                $schedule = ShiftSchedule::where('mahasiswa_id', $mahasiswa->id)->where('tanggal', $today)->first();
                if (!$schedule) {
                    $data['error_state'] = 'Jadwal Shift belum diisi.';
                    $data['scheduleInfo'] = 'Jadwal Kosong';
                } elseif (strtolower($schedule->shift_type) === 'libur') {
                    $data['error_state'] = 'Jadwal: LIBUR.';
                    $data['scheduleInfo'] = 'LIBUR';
                    $data['todayShift'] = 'Libur';
                } else {
                    $data['todayShift'] = $schedule->shift_type;
                    $times = $this->getShiftTimes($schedule->shift_type, $now, $sequence->ruangan->id);
                    if(isset($times['start']) && isset($times['end'])) {
                        $data['scheduleInfo'] = strtoupper($schedule->shift_type) . " (" . $times['start']->format('H:i') . " - " . $times['end']->format('H:i') . ")";
                    } else {
                        $data['scheduleInfo'] = strtoupper($schedule->shift_type);
                    }
                }
            } else {
                // Non-Shift Logic
                $day = $now->dayOfWeekIso;
                if ($day >= 1 && $day <= 5) { // Senin-Kamis = Reguler, Jumat = Jumat
                    $data['todayShift'] = $day == 5 ? 'Jumat' : 'Reguler';
                    // jam diambil dari pengaturan ruangan (sebelumnya teks tetap, beda dengan jam yang dipakai validasi)
                    $t = $this->getShiftTimes($data['todayShift'], $now, $sequence->ruangan->id);
                    $data['scheduleInfo'] = $data['todayShift'] . (!empty($t['start']) && !empty($t['end']) ? ' (' . $t['start']->format('H:i') . ' - ' . $t['end']->format('H:i') . ')' : '');
                } else {
                    $data['error_state'] = 'Hari Libur.';
                    $data['scheduleInfo'] = 'Akhir Pekan';
                }
            }

            // Load Dispensasi
           // Load Dispensasi
            $data['dispensasiAktif'] = Dispensasi::where('mahasiswa_id', $mahasiswa->id)
                ->where('status', 'approved')
                ->where('kategori', 'biasa') // <--- TAMBAHKAN BARIS INI
                ->whereDate('tanggal_mulai', '<=', $today)
                ->whereDate('tanggal_selesai', '>=', $today)->first();

            // Ambil absen terbaru
            // id ikut diurutkan: masuk sementara dispen & pulangnya bisa tercatat pada detik yang sama
            $lastAbsen = Absensi::where('mahasiswa_id', $mahasiswa->id)->orderByDesc('created_at')->orderByDesc('id')->first();

            if ($lastAbsen && $lastAbsen->type === 'masuk') {
                // Sesi masuk yang belum checkout -> hangus bila sudah ganti hari / lewat window.
                if ($this->sesiHangus($lastAbsen->jam_masuk, $now)) {
                    $data['absenHariIni'] = null;
                    $data['error_state'] = 'Sesi sebelumnya hangus karena lupa absen pulang (dihitung Alfa). Silakan absen masuk untuk hari ini. Jika ingin dinilai, ajukan Dispensasi Lupa Pulang dari Dashboard Magang (maks ' . \App\Models\Dispensasi::BATAS_LUPA_PULANG_HARI . ' hari).';
                } else {
                    $data['absenHariIni'] = $lastAbsen;
                    if($data['error_state']) $data['error_state'] = null;
                }
            }

            // Dispensasi terlambat menunggu ACC -> tombol dipakai untuk absen pulang
            $data['dispenPending'] = !$data['absenHariIni'] && $this->jadwalMasukSementara($mahasiswa, $now) !== null;
            $data['dispenDisetujui'] = $data['dispenPending'] && optional($this->dispenTerlambatPending($mahasiswa, $now))->status === 'approved';

            // Load Riwayat
            // Riwayat sejak awal magang (dibatasi 400 baris); selfie hanya tampil bila yang membuka berhak melihat
            $data['riwayat'] = Absensi::where('mahasiswa_id', $mahasiswa->id)
                ->orderBy('created_at', 'desc')->limit(400)->get();
            \App\Support\InfoDispenAbsen::tandai($data['riwayat']);
            $data['bolehLihatFoto'] = auth()->check() && $this->bolehLihatWajah(auth()->user(), $mahasiswa);
            $data['wajahSaya'] = $data['bolehLihatFoto'] ? \App\Models\WajahTerdaftar::where('user_id', $mhsUser->id)->first() : null;

            return view('absensi.card', $data);

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error Buka ID Card: ' . $e->getMessage());
            return abort(404, 'ID Card tidak ditemukan.');
        }
    }

    // =========================================================================
    // 2. TOGGLE ABSEN (INTI SISTEM)
    // =========================================================================
    public function toggle(Request $request, $token)
    {
        // if (!auth()->check()) return redirect()->route('login');
        
$mahasiswa = Mahasiswa::with('user')->where('share_token', $token)->first();

        // 1. CEK: Pastikan data mahasiswa ada (cegah error "property on null" saat token tidak valid)
        if (!$mahasiswa) {
            return back()->with('error', 'Data mahasiswa tidak ditemukan.');
        }
        if ($mahasiswa->user && $mahasiswa->user->diblokir()) {
            return back()->with('error', 'Gagal: ' . $mahasiswa->user->pesanBlokir());
        }

        // 2. CEK: Pastikan masa magang masih aktif
        if ($mahasiswa->status !== 'aktif') {
            return back()->with('error', 'Gagal: Masa magang untuk ID Card ini sudah tidak aktif. Silakan gunakan ID Card periode terbaru Anda dari Dashboard.');
        }

    // 3. CEK: Pastikan relasi user ada
    if (!$mahasiswa->user) {
        return back()->with('error', 'Akun user untuk mahasiswa ini tidak terdaftar.');
    }

    $user = $mahasiswa->user; 
        
// if ($user->id != 120) { 
//             // Validasi Device (Hanya dijalankan jika BUKAN user 120)
//             $clientDeviceId = $request->input('device_id');
//             if (!$user->device_id) return back()->with('error', 'Perangkat belum didaftarkan.');
//             if ($user->device_id !== $clientDeviceId) return back()->with('error', 'Perangkat tidak dikenali.');
//         }
        // Validasi Device
        $clientDeviceId = $request->input('device_id');
        if (!$user->device_id) return back()->with('error', 'Perangkat belum didaftarkan.');
        if ($user->device_id !== $clientDeviceId) return back()->with('error', 'Perangkat tidak dikenali.');
// Wajibkan koordinat terisi
if (!$request->filled('lat') || !$request->filled('lng')) {
    return back()->with('error', 'Gagal: Lokasi GPS tidak terdeteksi. Pastikan GPS aktif, izin lokasi diberikan, dan akses web menggunakan HTTPS.');
}

// Validasi ketat titik koordinat dalam radius RADIUS_ABSEN
if (!$this->isInRsudArea($request->lat, $request->lng, self::RADIUS_ABSEN)) {
    return back()->with('error', 'Gagal: Anda berada di luar jangkauan RSUD SLG. Silakan mendekat ke area rumah sakit.');
}
if ($zona = self::zonaTertutup($request->lat, $request->lng)) {
    \Illuminate\Support\Facades\Log::warning('ABSEN DITOLAK (zona tertutup: ' . $zona['nama'] . '): mhs#' . $mahasiswa->id . ' user#' . $user->id
        . ' lat=' . $request->lat . ' lng=' . $request->lng . ' acc=' . $request->input('acc'));
    return back()->with('error', self::PESAN_ZONA_TERTUTUP);
}

// Akurasi GPS wajib dikirim & cukup baik (sebelumnya hanya dicek di HP, jadi bisa dilewati)
$akurasi = $request->input('acc');
if (!is_numeric($akurasi) || $akurasi <= 0 || $akurasi > self::AKURASI_MAKS) {
    return back()->with('error', 'Gagal: Sinyal GPS belum akurat. Nyalakan "Lokasi presisi", tunggu sampai lokasi terkunci, lalu coba lagi.');
}

// Ciri lokasi palsu (Fake GPS): titik persis sama dengan absen sebelumnya + akurasi "terlalu sempurna".
// GPS asli selalu bergeser beberapa meter tiap kali dibaca, jadi tidak pernah persis sama sampai 7-8 angka desimal.
if ($akurasi <= self::AKURASI_CURIGA && $this->titikGpsPernahDipakai($mahasiswa, $request->lat, $request->lng)) {
    \Illuminate\Support\Facades\Log::warning('ABSEN DITOLAK (dugaan lokasi palsu): mhs#' . $mahasiswa->id . ' user#' . $user->id
        . ' lat=' . $request->lat . ' lng=' . $request->lng . ' acc=' . $akurasi);
    return back()->with('error', 'Gagal: Lokasi tidak wajar (titik GPS persis sama dengan absen sebelumnya). Matikan aplikasi lokasi palsu / Fake GPS, nyalakan ulang GPS, lalu absen langsung dari area RSUD. Kejadian ini tercatat dan dapat dilihat admin Diklat.');
}

        // Verifikasi wajah (selfie + toleh) bila absen wajah diaktifkan admin
        $dataWajah = [];
        $wajahBerlaku = \App\Support\AbsenWajah::berlakuUntuk($user->id);
        $pakaiWajah = $wajahBerlaku
            && (\App\Support\AbsenWajah::wajib() || $request->filled('wajah_depan') || $request->filled('wajah_toleh'));
        if ($wajahBerlaku && !\App\Models\WajahTerdaftar::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Daftarkan wajah Anda dulu sebelum absen.');
        }
        if (\App\Support\AbsenWajah::aktif() && !$wajahBerlaku) {
            // Dikecualikan admin dari absen wajah
            $dataWajah = ['status_wajah' => 'dikecualikan'];
        } elseif ($wajahBerlaku && !$pakaiWajah) {
            // Masa transisi: mahasiswa memilih absen tanpa selfie
            $dataWajah = ['status_wajah' => 'tanpa_wajah'];
        }
        if ($pakaiWajah) {
            // Batasi percobaan per mahasiswa (bukan per IP: semua user lewat 1 NAT IP)
            $kunciCoba = 'absen-wajah:' . $mahasiswa->id;
            if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($kunciCoba, 10)) {
                return back()->with('error', 'Terlalu banyak percobaan verifikasi wajah. Tunggu ' . ceil(\Illuminate\Support\Facades\RateLimiter::availableIn($kunciCoba) / 60) . ' menit lalu coba lagi.');
            }
            \Illuminate\Support\Facades\RateLimiter::hit($kunciCoba, 600);
            $arah = session()->pull('absen_wajah_arah.' . $mahasiswa->id);
            if (!$arah) return back()->with('error', 'Sesi kamera kedaluwarsa. Muat ulang halaman lalu coba lagi.');
            $fotoToleh = \App\Support\AbsenWajah::daftarFotoToleh($request->input('wajah_toleh'), $request->input('wajah_toleh_lain', []));
            if (!\App\Support\AbsenWajah::base64Valid($request->input('wajah_depan')) || !$fotoToleh) {
                return back()->with('error', 'Foto wajah belum diambil. Izinkan kamera lalu coba lagi.');
            }
            $cekWajah = \App\Support\AbsenWajah::verifikasi($user, $request->input('wajah_depan'), $fotoToleh, $arah);
            if (!$cekWajah['ok']) return back()->with('error', 'Verifikasi wajah gagal: ' . $cekWajah['pesan']);
            $dataWajah = ['skor_wajah' => $cekWajah['skor'], 'status_wajah' => $cekWajah['status']];
        }
        $now = Carbon::now();
        $today = $now->toDateString();
     // id ikut diurutkan: masuk sementara dispen & pulangnya bisa tercatat pada detik yang sama
     $lastAbsen = Absensi::where('mahasiswa_id', $mahasiswa->id)->orderByDesc('created_at')->orderByDesc('id')->first();

$isCheckout = false;
if ($lastAbsen && $lastAbsen->type === 'masuk') {
    // Proses PULANG hanya jika sesi masuknya BELUM hangus (belum ganti hari / masih di window).
    // Jika sudah hangus -> bukan checkout, melainkan mulai sesi masuk baru (sesi lama jadi Alfa).
    if (!$this->sesiHangus($lastAbsen->jam_masuk, $now)) {
        $isCheckout = true;
    }
}

// Dispensasi terlambat hari ini masih menunggu ACC & belum ada absen masuk:
// buat absen masuk sementara (jam mulai shift) supaya tetap bisa absen pulang.
$dariDispenPending = false;
if (!$isCheckout) {
    $sementara = $this->masukSementaraDispen($mahasiswa, $now, $request);
    if ($sementara) {
        $lastAbsen = $sementara;
        $isCheckout = true;
        $dariDispenPending = true;
    }
}

        // =====================================================================
        // SKENARIO KELUAR (PULANG)
        // =====================================================================
        if ($isCheckout && !$dariDispenPending && $lastAbsen->jam_masuk
            && Absensi::where('mahasiswa_id', $mahasiswa->id)->where('type', 'keluar')->where('jam_masuk', $lastAbsen->jam_masuk)->exists()) {
            return back()->with('error', 'Anda sudah absen pulang untuk sesi ini.');
        }
        if ($isCheckout) {
            // 1. Ambil Jam Masuk (Safe Carbon)
            $rawJamMasuk = $lastAbsen->jam_masuk;
            try {
                $jamMasuk = $rawJamMasuk ? Carbon::parse($rawJamMasuk) : $now->copy();
            } catch (\Exception $e) {
                $jamMasuk = $now->copy();
            }

            // 2. Ambil Ruangan -> dari periode yang mencakup TANGGAL MASUK
            // (shift malam lintas hari / pergantian rolling), fallback ke periode hari ini
            $tanggalMasuk = $jamMasuk->toDateString();
            $sequence = RoomSequence::where('mahasiswa_id', $mahasiswa->id)
                ->where('start_date', '<=', $tanggalMasuk)->where('end_date', '>=', $tanggalMasuk)
                ->with('ruangan')->first()
                ?? RoomSequence::where('mahasiswa_id', $mahasiswa->id)
                    ->where('start_date', '<=', $today)->where('end_date', '>=', $today)
                    ->with('ruangan')->first();

            // Default General jika tidak ada sequence (jarang terjadi)
            $roomId = ($sequence && $sequence->ruangan) ? $sequence->ruangan->id : 0;

            // 3. [FIX UTAMA] CEK SHIFT DARI DATABASE JADWAL
            // Kita cari jadwal PADA TANGGAL DIA MASUK (bukan tanggal hari ini, jaga2 shift malam lintas hari)

            $jadwalDb = ShiftSchedule::where('mahasiswa_id', $mahasiswa->id)
                ->where('tanggal', $tanggalMasuk)
                ->first();

            if ($jadwalDb) {
                // Jika ada di tabel shift, pakai itu (Pagi/Siang/Malam)
                $shiftSaatMasuk = $jadwalDb->shift_type;
            } else {
                // Jika tidak ada di tabel shift (berarti Non-Shift / Reguler)
                $dayIso = $jamMasuk->dayOfWeekIso;
                if ($dayIso == 5) $shiftSaatMasuk = 'Jumat';
                elseif ($dayIso >= 1 && $dayIso <= 4) $shiftSaatMasuk = 'Reguler';
                else $shiftSaatMasuk = 'Libur';
            }

            // 4. VALIDASI WAKTU
            // Kirim shift yang sudah didapat dari DB
            $cekPulang = $this->validateStrictExit($shiftSaatMasuk, $jamMasuk, $now, $roomId);
            
            if (!$cekPulang['status']) {
                if ($dariDispenPending) {
                    return back()->with('success', (str_contains((string) $lastAbsen->keterangan, 'Disetujui')
                        ? 'Absen masuk tercatat (dispensasi terlambat sudah disetujui). '
                        : 'Absen masuk sementara tercatat (dispensasi terlambat menunggu ACC). ') . $cekPulang['message']);
                }
                return back()->with('error', $cekPulang['message']);
            }

            // 5. VALIDASI LOKASI
            if ($request->filled('lat') && $request->lat != null) {
                if (!$this->isInRsudArea($request->lat, $request->lng, self::RADIUS_ABSEN)) {
                    return back()->with('error', 'Gagal: Checkout harus di area RSUD.');
                }
                if (self::zonaTertutup($request->lat, $request->lng)) return back()->with('error', self::PESAN_ZONA_TERTUTUP);
            }

            // 6. SIMPAN
            if ($pakaiWajah) $dataWajah['foto_wajah'] = \App\Support\AbsenWajah::simpanFoto($request->input('wajah_depan'), 'absen_wajah');
            $durasi = (int) $jamMasuk->diffInMinutes($now, true);
            Absensi::create([
                'mahasiswa_id' => $mahasiswa->id,
                'jam_masuk' => $jamMasuk,
                'jam_keluar' => $now,
                'type' => 'keluar',
                'durasi_menit' => $durasi,
                'keterangan' => $shiftSaatMasuk, // Simpan agar data kedepannya rapi
                'latitude' => $request->lat,
                'longitude' => $request->lng,
                'location_accuracy' => $request->acc,
            ] + $dataWajah);

            return back()->with('success', $dariDispenPending
                ? (str_contains((string) $lastAbsen->keterangan, 'Disetujui') ? 'Absen PULANG Berhasil. Jam masuk mengikuti dispensasi terlambat yang disetujui.' : 'Absen PULANG Berhasil. Jam masuk menunggu ACC dispensasi terlambat.')
                : 'Absen PULANG Berhasil.');
        }

        // =====================================================================
        // SKENARIO MASUK
        // =====================================================================

        // Jika sesi MASUK sebelumnya tidak pernah checkout (>14 jam / beda hari),
        // tandai record lama agar terlihat di laporan (tanpa memalsukan jam pulang).
        if ($lastAbsen && $lastAbsen->type === 'masuk' && !$isCheckout) {
            if (strpos((string) $lastAbsen->keterangan, 'Tanpa Checkout') === false) {
                $lastAbsen->keterangan = trim(($lastAbsen->keterangan ?? '') . ' (Tanpa Checkout)');
                $lastAbsen->save();
            }
        }

        $sequence = RoomSequence::where('mahasiswa_id', $mahasiswa->id)
            ->where('start_date', '<=', $today)->where('end_date', '>=', $today)
            ->with('ruangan')->first();

        if (!$sequence) return back()->with('error', 'Tidak ada jadwal ruangan.');
        
        $targetShift = 'Reguler'; 
        if ($sequence->ruangan->kategori === 'shift') {
            $schedule = ShiftSchedule::where('mahasiswa_id', $mahasiswa->id)->where('tanggal', $today)->first();
            if (!$schedule) return back()->with('error', 'Shift belum diisi.');
            if ($schedule->shift_type === 'Libur') return back()->with('error', 'Hari ini LIBUR.');
            $targetShift = $schedule->shift_type;
        } else {
            $day = $now->dayOfWeekIso;
            if ($day == 5) $targetShift = 'Jumat';
            elseif ($day > 5) return back()->with('error', 'Hari Libur.');
        }

        // FIX: Hanya blokir scan absen manual HARI INI jika dia sedang Izin Biasa (Full Day)
        $isIzinBiasa = Dispensasi::where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'approved')
            ->where('kategori', 'biasa') // Tambahkan baris ini
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->exists();
            
        if ($isIzinBiasa) return back()->with('error', 'Anda sedang izin (Dispensasi Biasa).');

        // Validasi Masuk (Kirim ID Ruangan untuk Merak Check)
        $cekMasuk = $this->validateStrictEntry($targetShift, $now, $sequence->ruangan->id);
        if (!$cekMasuk['status']) return back()->with('error', $cekMasuk['message']);

        if ($request->filled('lat') && !$this->isInRsudArea($request->lat, $request->lng, self::RADIUS_ABSEN)) {
            return back()->with('error', 'Gagal: Di luar jangkauan RSUD.');
        }
        if ($request->filled('lat') && self::zonaTertutup($request->lat, $request->lng)) return back()->with('error', self::PESAN_ZONA_TERTUTUP);

        if ($pakaiWajah) $dataWajah['foto_wajah'] = \App\Support\AbsenWajah::simpanFoto($request->input('wajah_depan'), 'absen_wajah');
        Absensi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'jam_masuk' => $now,
            'type' => 'masuk',
            'keterangan' => $targetShift,
            'latitude' => $request->lat,
            'longitude' => $request->lng,
            'location_accuracy' => $request->acc,
        ] + $dataWajah);

        return back()->with('success', 'Absen MASUK Berhasil.');
    }

    /**
     * Absen Pulang untuk sesi yang LUPA CHECKOUT (backdate maksimal Dispensasi::BATAS_LUPA_PULANG_HARI hari).
     * Jam pulang = jam selesai shift/jadwal pada tanggal masuk sesi tsb.
     */
    public function backdatePulang(Request $request, $token)
    {
        $mahasiswa = Mahasiswa::with('user')->where('share_token', $token)->first();
        if (!$mahasiswa) return back()->with('error', 'Data mahasiswa tidak ditemukan.');
        if ($mahasiswa->user && $mahasiswa->user->diblokir()) return back()->with('error', 'Gagal: ' . $mahasiswa->user->pesanBlokir());

        $batasBawah = Carbon::today()->subDays(\App\Models\Dispensasi::BATAS_LUPA_PULANG_HARI)->startOfDay();
        $batasAtas  = Carbon::today()->startOfDay();                // sebelum hari ini

        // Cari sesi MASUK yang belum ada checkout (dalam batas hari terakhir, bukan hari ini)
        $target = null;
        $masukRecs = Absensi::where('mahasiswa_id', $mahasiswa->id)
            ->where('type', 'masuk')
            ->whereBetween('jam_masuk', [$batasBawah, $batasAtas])
            ->orderBy('jam_masuk', 'desc')->get();
        foreach ($masukRecs as $mk) {
            $sudahKeluar = Absensi::where('mahasiswa_id', $mahasiswa->id)
                ->where('type', 'keluar')->where('jam_masuk', $mk->jam_masuk)->exists();
            if (!$sudahKeluar) { $target = $mk; break; }
        }

        if (!$target) {
            return back()->with('error', 'Tidak ada sesi masuk yang lupa checkout dalam ' . \App\Models\Dispensasi::BATAS_LUPA_PULANG_HARI . ' hari terakhir.');
        }

        $jamMasuk = Carbon::parse($target->jam_masuk);
        $tglMasuk = $jamMasuk->toDateString();

        // Tentukan ruangan & shift pada tanggal masuk tsb
        $sequence = RoomSequence::where('mahasiswa_id', $mahasiswa->id)
            ->where('start_date', '<=', $tglMasuk)->where('end_date', '>=', $tglMasuk)
            ->with('ruangan')->first();
        $roomId = $sequence && $sequence->ruangan ? $sequence->ruangan->id : 0;

        $jadwalDb = ShiftSchedule::where('mahasiswa_id', $mahasiswa->id)->where('tanggal', $tglMasuk)->first();
        if ($jadwalDb) {
            $shift = $jadwalDb->shift_type;
        } else {
            $dayIso = $jamMasuk->dayOfWeekIso;
            $shift = $dayIso == 5 ? 'Jumat' : (($dayIso >= 1 && $dayIso <= 4) ? 'Reguler' : 'Libur');
        }

        // Jam selesai shift
        $times = $this->getShiftTimes($shift, $jamMasuk, $roomId);
        $jamKeluar = ($times && !empty($times['end'])) ? $times['end']->copy() : $jamMasuk->copy()->addHours(7);
        if ($jamKeluar->lte($jamMasuk)) $jamKeluar = $jamMasuk->copy()->addHours(7);

        Absensi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'jam_masuk'    => $jamMasuk,
            'jam_keluar'   => $jamKeluar,
            'type'         => 'keluar',
            'durasi_menit' => (int) $jamMasuk->diffInMinutes($jamKeluar, true),
            'keterangan'   => 'Backdate Lupa Checkout (' . $shift . ')',
            // Catat di TANGGAL sesi yang lupa pulang, bukan tanggal hari ini (tanggal input/ACC)
            'created_at'   => $jamKeluar,
            'updated_at'   => $jamKeluar,
        ]);

        return back()->with('success', 'Absen pulang (lupa checkout) untuk ' . $jamMasuk->isoFormat('D MMM') . ' berhasil dicatat (jam pulang: ' . $jamKeluar->format('H:i') . ').');
    }

    // =========================================================================
    // ABSEN WAJAH: pendaftaran template & tampil foto
    // =========================================================================
    public function daftarWajah(Request $request, $token)
    {
        $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'persetujuan' => 'accepted',
            'depan' => 'required|array|size:2',
        ], ['persetujuan.accepted' => 'Centang persetujuan penggunaan data wajah dulu.']);

        $mahasiswa = Mahasiswa::with('user')->where('share_token', $token)->firstOrFail();
        $user = $mahasiswa->user;
        if (!$user) return response()->json(['ok' => false, 'pesan' => 'Akun tidak ditemukan.'], 404);
        if ($user->diblokir()) return response()->json(['ok' => false, 'pesan' => $user->pesanBlokir()], 403);
        $kunciCoba = 'daftar-wajah:' . $mahasiswa->id;
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($kunciCoba, 10)) {
            return response()->json(['ok' => false, 'pesan' => 'Terlalu banyak percobaan. Tunggu beberapa menit lalu coba lagi.'], 429);
        }
        \Illuminate\Support\Facades\RateLimiter::hit($kunciCoba, 600);

        // Hanya dari HP yang sudah dikunci ke akun ini
        if (!$user->device_id || !hash_equals((string) $user->device_id, (string) $request->device_id)) {
            return response()->json(['ok' => false, 'pesan' => 'Daftarkan wajah dari HP yang sudah dikunci ke akun ini.'], 403);
        }
        if (!\App\Support\AbsenWajah::aktif()) {
            return response()->json(['ok' => false, 'pesan' => 'Absen wajah belum diaktifkan admin.'], 400);
        }
        $arah = session()->pull('absen_wajah_arah.' . $mahasiswa->id);
        if (!$arah) return response()->json(['ok' => false, 'pesan' => 'Sesi kamera kedaluwarsa. Muat ulang halaman.'], 419);

        $depan = array_values($request->input('depan'));
        $toleh = \App\Support\AbsenWajah::daftarFotoToleh($request->input('toleh'));
        foreach ($depan as $f) {
            if (!\App\Support\AbsenWajah::base64Valid($f)) return response()->json(['ok' => false, 'pesan' => 'Foto tidak valid. Ulangi.'], 422);
        }
        if (!$toleh) return response()->json(['ok' => false, 'pesan' => 'Foto tidak valid. Ulangi.'], 422);

        $hasil = \App\Support\AbsenWajah::daftar($user, $depan, $toleh, $arah);
        // Arah baru untuk percobaan berikutnya (tanpa muat ulang halaman)
        $arahBaru = \App\Support\AbsenWajah::arahAcak();
        session(['absen_wajah_arah.' . $mahasiswa->id => $arahBaru]);

        return response()->json($hasil + ['arah_baru' => $arahBaru], $hasil['ok'] ? 200 : 422);
    }

    /** Foto wajah terdaftar milik mahasiswa (dilihat dari kartu absen). Aturan akses sama dengan selfie absen. */
    public function fotoWajahTerdaftar(\App\Models\WajahTerdaftar $wajah)
    {
        $mhs = Mahasiswa::where('user_id', $wajah->user_id)->latest('id')->first();
        abort_unless($mhs && $this->bolehLihatWajah(auth()->user(), $mhs), 403);
        abort_unless($wajah->foto_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($wajah->foto_path), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->response($wajah->foto_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    /** Foto selfie absen. Boleh dilihat: admin, pemilik, karu ruangan terkait, kampus asal. */
    public function fotoWajah(Absensi $absensi)
    {
        abort_unless($absensi->foto_wajah, 404);
        $mhs = Mahasiswa::find($absensi->mahasiswa_id);
        abort_unless($mhs && $this->bolehLihatWajah(auth()->user(), $mhs, $absensi->created_at), 403);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($absensi->foto_wajah), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($absensi->foto_wajah, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function bolehLihatWajah($u, Mahasiswa $mhs, $tanggal = null): bool
    {
        if (!$u) return false;
        if ($u->role === 'admin' || $mhs->user_id === $u->id) return true;
        if ($u->role === 'instansi') return $u->mou_id && (int) $u->mou_id === (int) $mhs->mou_id;
        if ($u->role === 'ruangan') {
            // Karu boleh melihat bila pada tanggal itu mahasiswa bertugas di (salah satu) ruangannya:
            // lewat rolling (room_sequences), jadwal shift, atau data lama mahasiswas.ruangan_id
            $ruanganIds = \App\Models\Ruangan::where('user_id', $u->id)->pluck('id');
            if ($ruanganIds->isEmpty()) return false;
            $tgl = $tanggal ? Carbon::parse($tanggal)->toDateString() : now()->toDateString();
            if (RoomSequence::where('mahasiswa_id', $mhs->id)->whereIn('ruangan_id', $ruanganIds)
                ->whereDate('start_date', '<=', $tgl)->whereDate('end_date', '>=', $tgl)->exists()) return true;
            if (\App\Models\ShiftSchedule::where('mahasiswa_id', $mhs->id)->whereIn('ruangan_id', $ruanganIds)
                ->whereDate('tanggal', $tgl)->exists()) return true;
            return $mhs->ruangan_id && $ruanganIds->contains($mhs->ruangan_id)
                && !RoomSequence::where('mahasiswa_id', $mhs->id)->exists();
        }
        return false;
    }

    // =========================================================================
    // 3. REGISTER DEVICE & HELPER
    // =========================================================================
 // Tambahkan parameter $token
    public function registerDevice(Request $request, $token) {
        // Format dari getDeviceId() di absensi/card: 'dev-' + [a-z0-9]
        $request->validate(['device_id' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/']]);

        // Cari user berdasarkan token QR-nya
        $mahasiswa = Mahasiswa::where('share_token', $token)->firstOrFail();
        $user = $mahasiswa->user;
        if ($user && $user->diblokir()) return response()->json(['status'=>'error', 'message'=>$user->pesanBlokir()], 403);

        if ($user->device_id) return response()->json(['status'=>'error', 'message'=>'Akun sudah terkunci.'], 400);
        $user->update(['device_id' => $request->device_id]);
        return response()->json(['status'=>'success']);
    }

    /**
     * Pindahkan kunci perangkat ke browser/HP yang sedang dipakai, dibuktikan dengan verifikasi wajah
     * (selfie cocok dengan wajah terdaftar + gerakan menoleh). Pengganti reset manual oleh admin untuk
     * kasus umum "Perangkat Salah" karena link dibuka di browser lain / browser dalam aplikasi.
     * Dibatasi: 5 percobaan per 10 menit, 1 kali berhasil per 24 jam per akun.
     */
    public function pindahPerangkat(Request $request, $token)
    {
        $request->validate([
            'device_id' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'depan' => 'required|string',
        ]);
        $mahasiswa = Mahasiswa::with('user')->where('share_token', $token)->firstOrFail();
        $user = $mahasiswa->user;
        if (!$user) return response()->json(['ok' => false, 'pesan' => 'Akun tidak ditemukan.'], 404);
        if ($user->diblokir()) return response()->json(['ok' => false, 'pesan' => $user->pesanBlokir()], 403);
        if (!\App\Support\AbsenWajah::aktif()) {
            return response()->json(['ok' => false, 'pesan' => 'Absen wajah belum aktif. Hubungi admin Diklat untuk reset perangkat.'], 400);
        }
        if (!\App\Models\WajahTerdaftar::where('user_id', $user->id)->exists()) {
            return response()->json(['ok' => false, 'pesan' => 'Wajah akun ini belum terdaftar, jadi perangkat hanya bisa direset oleh admin Diklat.'], 403);
        }
        if ($user->device_id === $request->device_id) return response()->json(['ok' => true]);

        $kunciCoba = 'pindah-perangkat-coba:' . $mahasiswa->id;
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($kunciCoba, 5)) {
            return response()->json(['ok' => false, 'pesan' => 'Terlalu banyak percobaan. Tunggu ' . ceil(\Illuminate\Support\Facades\RateLimiter::availableIn($kunciCoba) / 60) . ' menit lalu coba lagi.'], 429);
        }
        $kunciSelesai = 'pindah-perangkat-ok:' . $user->id;
        if (\Illuminate\Support\Facades\Cache::has($kunciSelesai)) {
            return response()->json(['ok' => false, 'pesan' => 'Perangkat akun ini baru saja dipindah (maksimal 1 kali per 24 jam). Pakai browser yang terakhir dipakai, atau hubungi admin Diklat.'], 429);
        }
        \Illuminate\Support\Facades\RateLimiter::hit($kunciCoba, 600);

        $arah = session()->pull('absen_wajah_arah.' . $mahasiswa->id);
        $arahBaru = \App\Support\AbsenWajah::arahAcak();
        session(['absen_wajah_arah.' . $mahasiswa->id => $arahBaru]);
        if (!$arah) return response()->json(['ok' => false, 'pesan' => 'Sesi kamera kedaluwarsa. Muat ulang halaman.', 'arah_baru' => $arahBaru], 419);

        $toleh = \App\Support\AbsenWajah::daftarFotoToleh($request->input('toleh'));
        if (!\App\Support\AbsenWajah::base64Valid($request->input('depan')) || !$toleh) {
            return response()->json(['ok' => false, 'pesan' => 'Foto tidak valid. Ulangi.', 'arah_baru' => $arahBaru], 422);
        }
        $cek = \App\Support\AbsenWajah::verifikasi($user, $request->input('depan'), $toleh, $arah);
        if (!$cek['ok']) return response()->json(['ok' => false, 'pesan' => $cek['pesan'], 'arah_baru' => $arahBaru], 422);
        if (($cek['status'] ?? null) !== 'cocok') {
            return response()->json(['ok' => false, 'pesan' => 'Layanan pencocok wajah sedang tidak aktif, perangkat belum bisa dipindah. Hubungi admin Diklat.', 'arah_baru' => $arahBaru], 503);
        }

        $lama = $user->device_id;
        $user->update(['device_id' => $request->device_id]);
        \Illuminate\Support\Facades\Cache::put($kunciSelesai, true, now()->addDay());
        \Illuminate\Support\Facades\Log::warning('Kunci perangkat dipindah lewat verifikasi wajah: user #' . $user->id . ' skor ' . $cek['skor']
            . ' dari ' . ($lama ?: '-') . ' ke ' . $request->device_id . ' UA: ' . mb_substr((string) $request->userAgent(), 0, 160));

        return response()->json(['ok' => true, 'pesan' => 'Perangkat berhasil dipindah ke browser ini.']);
    }

    /** Catatan error kamera dari kartu absen (tanpa foto), untuk diagnosis "kamera tidak bisa dibuka". */
    public function laporKamera(Request $request, $token)
    {
        $mahasiswa = Mahasiswa::where('share_token', $token)->first();
        if (!$mahasiswa) return response()->noContent();
        $kunci = 'lapor-kamera:' . $mahasiswa->id;
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($kunci, 20)) return response()->noContent();
        \Illuminate\Support\Facades\RateLimiter::hit($kunci, 3600);
        \Illuminate\Support\Facades\Log::info('Absen wajah kamera gagal: mahasiswa #' . $mahasiswa->id
            . ' pesan="' . mb_substr((string) $request->input('pesan'), 0, 200) . '"'
            . ' galat="' . mb_substr((string) $request->input('galat'), 0, 150) . '"'
            . ' mediaDevices=' . ($request->boolean('media') ? 1 : 0) . ' https=' . ($request->boolean('aman') ? 1 : 0)
            . ' sentuh=' . (int) $request->input('sentuh')
            . ' ' . preg_replace('/[^a-zA-Z0-9= ]/', '', mb_substr((string) $request->input('diag'), 0, 120))
            . ' UA: ' . mb_substr((string) $request->userAgent(), 0, 200));
        return response()->noContent();
    }

    /** Mahasiswa menandai pesan admin sudah dibaca (dari kartu absen, tanpa login). */
    public function pesanDibaca($token)
    {
        $mahasiswa = Mahasiswa::where('share_token', $token)->firstOrFail();
        \App\Support\PesanMahasiswa::tandaiDibaca($mahasiswa->id);
        return response()->json(['ok' => true]);
    }

    // --- HELPER TIME LOGIC ---
    // private function getShiftTimes($shift, $refDate, $roomId) {
    //     // $refDate harus Carbon object
    //     $d = $refDate->copy()->startOfDay();
    //     $t = ['start' => null, 'end' => null];

    //     // 1. Non-Shift
    //     if ($shift === 'Reguler') { 
    //         $t['start'] = $d->copy()->setTime(7, 15); 
    //         $t['end']   = $d->copy()->setTime(15, 30); 
    //     }
    //     elseif ($shift === 'Jumat') { 
    //         $t['start'] = $d->copy()->setTime(7, 0); 
    //         $t['end']   = $d->copy()->setTime(14, 30); 
    //     }
    //     // 2. Shift Normal
    //     elseif ($shift === 'Pagi') { 
    //         $t['start'] = $d->copy()->setTime(7, 0); 
    //         $t['end']   = $d->copy()->setTime(14, 0); 
    //     }
    //     elseif ($shift === 'Siang') { 
    //         $t['start'] = $d->copy()->setTime(14, 0); 
    //         $t['end']   = $d->copy()->setTime(21, 0); 
    //     }
    //     // 3. Shift Malam (Cek Ruang Merak ID 6)
    //     elseif ($shift === 'Malam') { 
    //         if ($roomId == 6) {
    //             // Merak: 20:00 - 07:00
    //             $t['start'] = $d->copy()->setTime(20, 0); 
    //         } else {
    //             // Normal: 21:00 - 07:00
    //             $t['start'] = $d->copy()->setTime(21, 0); 
    //         }
    //         $t['end'] = $d->copy()->addDay()->setTime(7, 0); 
    //     }
    //     // Fallback
    //     else {
    //         $t['start'] = $d->copy()->setTime(7, 0);
    //         $t['end']   = $d->copy()->setTime(14, 0);
    //     }
    //     return $t;
    // }
// private function getShiftTimes($shift, $refDate, $roomId) {
//         // $refDate harus Carbon object
//         $d = $refDate->copy()->startOfDay();
//         $t = ['start' => null, 'end' => null];

//         // --- TAMBAHAN: CEK RUANG RR (Berdasarkan ID) ---
//         if ($roomId == 57) {
//             // Cek apakah hari Sabtu atau Minggu (Libur)
//             if ($d->isWeekend()) {
//                 // Kembalikan null untuk menandakan libur
//                 $t['start'] = null;
//                 $t['end']   = null;
//                 return $t; 
//             }

//             // Jika Senin - Jumat, shift selalu 07:00 - 15:30
//             $t['start'] = $d->copy()->setTime(7, 0);
//             $t['end']   = $d->copy()->setTime(15, 30);
            
//             return $t; // Return langsung agar logika bawah tidak jalan
//         }
//         // --- END TAMBAHAN RR ---


//         // --- TAMBAHAN: CEK INSTALASI GIZI ---
//         // Cari nama ruangan untuk mengecek Gizi
//         $ruangan = \App\Models\Ruangan::find($roomId);
//         // Pastikan nama ruangan di database mengandung kata "Gizi" (Case insensitive)
//         $isGizi = $ruangan && \Illuminate\Support\Str::contains(strtolower($ruangan->nm_ruangan), 'gizi');

//         if ($isGizi) {
//             if ($shift === 'Pagi') {
//                 // Pagi 04:30 - 12:40
//                 $t['start'] = $d->copy()->setTime(4, 30);
//                 $t['end']   = $d->copy()->setTime(12, 40);
//             } elseif ($shift === 'Siang') {
//                 // Siang 11:20 - 19:30
//                 $t['start'] = $d->copy()->setTime(11, 20);
//                 $t['end']   = $d->copy()->setTime(19, 30);
//             } elseif ($shift === 'Reguler' || $shift === 'Non-Shift') {
//                 // Reguler 07:15 - 15:25
//                 $t['start'] = $d->copy()->setTime(7, 15);
//                 $t['end']   = $d->copy()->setTime(15, 25);
//             } else {
//                 // Fallback jika ada shift lain (misal Libur)
//                 $t['start'] = $d->copy()->setTime(7, 0);
//                 $t['end']   = $d->copy()->setTime(14, 0);
//             }
//             return $t; // <--- Return langsung biar logika bawah tidak jalan
//         }
//         // --- END TAMBAHAN GIZI ---

//         // 1. Non-Shift (Logic Lama untuk ruangan lain)
//         if ($shift === 'Reguler') { 
//             $t['start'] = $d->copy()->setTime(7, 15);  
//             $t['end']   = $d->copy()->setTime(15, 30); 
//         }
//         elseif ($shift === 'Jumat') { 
//             $t['start'] = $d->copy()->setTime(7, 0); 
//             $t['end']   = $d->copy()->setTime(14, 00); 
//         }
//         // 2. Shift Normal
//         elseif ($shift === 'Pagi') { 
//             $t['start'] = $d->copy()->setTime(7, 0); 
//             $t['end']   = $d->copy()->setTime(14, 0); 
//         }
//         elseif ($shift === 'Siang') { 
//             $t['start'] = $d->copy()->setTime(14, 0); 
//             $t['end']   = $d->copy()->setTime(21, 0); 
//         }
//         // 3. Shift Malam (Cek Ruang Merak ID 6)
//         elseif ($shift === 'Malam') { 
//             if ($roomId == 6) { // Sesuaikan ID Merak jika perlu
//                 $t['start'] = $d->copy()->setTime(20, 0); 
//             } else {
//                 $t['start'] = $d->copy()->setTime(21, 0); 
//             }
//             $t['end'] = $d->copy()->addDay()->setTime(7, 0); 
//         }
//         // Fallback
//         else {
//             $t['start'] = $d->copy()->setTime(7, 0);
//             $t['end']   = $d->copy()->setTime(14, 0);
//         }
        
//         return $t;
//     }
public function getShiftTimes($shift, $refDate, $roomId) {
        $d = $refDate->copy()->startOfDay();
        $t = ['start' => null, 'end' => null];

        // =====================================================================
        // 1. CEK JAM KERJA DINAMIS DARI DATABASE (FITUR BARU)
        // =====================================================================
        // Sistem akan mencari apakah ruangan ini sudah punya custom shift
        $customShift = \App\Models\RoomShift::where('ruangan_id', $roomId)
                                            ->where('nama_shift', $shift)
                                            ->first();

        if ($customShift) {
            // Set jam masuk berdasarkan data di database
            $t['start'] = $d->copy()->setTimeFromTimeString($customShift->jam_masuk);
            
            // Set jam keluar berdasarkan data di database
            $t['end'] = $d->copy()->setTimeFromTimeString($customShift->jam_keluar);

            // Lintas hari ditentukan dari jamnya: jam keluar <= jam masuk (mis. 21:00 -> 07:00) = pulang besok.
            // Centang lintas_hari tidak dipakai agar salah centang (mis. Pagi 07-14) tidak membuat pulang jadi besok.
            if ($t['end']->lte($t['start'])) {
                $t['end']->addDay();
            }

            return $t; // Langsung kembalikan hasil, abaikan kode legacy di bawah
        }

        // =====================================================================
        // 2. FALLBACK LEGACY (JIKA RUANGAN BELUM DIATUR JAMNYA)
        // =====================================================================

        // --- CEK RUANG RR (Berdasarkan ID) ---
        if ($roomId == 57) {
            if ($d->isWeekend()) {
                $t['start'] = null;
                $t['end']   = null;
                return $t; 
            }
            $t['start'] = $d->copy()->setTime(7, 0);
            $t['end']   = $d->copy()->setTime(15, 30);
            return $t; 
        }

        // --- CEK INSTALASI GIZI ---
        $ruangan = \App\Models\Ruangan::find($roomId);
        $isGizi = $ruangan && \Illuminate\Support\Str::contains(strtolower($ruangan->nm_ruangan), 'gizi');

        if ($isGizi) {
            if ($shift === 'Pagi') {
                $t['start'] = $d->copy()->setTime(4, 30);
                $t['end']   = $d->copy()->setTime(12, 40);
            } elseif ($shift === 'Siang') {
                $t['start'] = $d->copy()->setTime(11, 20);
                $t['end']   = $d->copy()->setTime(19, 30);
            } elseif ($shift === 'Reguler' || $shift === 'Non-Shift') {
                $t['start'] = $d->copy()->setTime(7, 15);
                $t['end']   = $d->copy()->setTime(15, 25);
            } else {
                $t['start'] = $d->copy()->setTime(7, 0);
                $t['end']   = $d->copy()->setTime(14, 0);
            }
            return $t; 
        }

        // 1. Non-Shift (Logic Lama untuk ruangan lain)
        if ($shift === 'Reguler') { 
            $t['start'] = $d->copy()->setTime(7, 15);  
            $t['end']   = $d->copy()->setTime(15, 30); 
        }
        elseif ($shift === 'Jumat') { 
            $t['start'] = $d->copy()->setTime(7, 0); 
            $t['end']   = $d->copy()->setTime(11, 30); 
        }
        // 2. Shift Normal
        elseif ($shift === 'Pagi') { 
            $t['start'] = $d->copy()->setTime(7, 0); 
            $t['end']   = $d->copy()->setTime(14, 0); 
        }
        elseif ($shift === 'Siang') { 
            $t['start'] = $d->copy()->setTime(14, 0); 
            $t['end']   = $d->copy()->setTime(21, 0); 
        }
        // 3. Shift Malam (Cek Ruang Merak ID 6)
        elseif ($shift === 'Malam') { 
            if ($roomId == 6) { 
                $t['start'] = $d->copy()->setTime(20, 0); 
            } else {
                $t['start'] = $d->copy()->setTime(21, 0); 
            }
            $t['end'] = $d->copy()->addDay()->setTime(7, 0); 
        }
        // Fallback
        else {
            $t['start'] = $d->copy()->setTime(7, 0);
            $t['end']   = $d->copy()->setTime(14, 0);
        }
        
        return $t;
    }
    // VALIDASI MASUK (30 MENIT TOLERANSI)
// VALIDASI MASUK (30 MENIT TOLERANSI)
    private function validateStrictEntry($shift, $now, $roomId) {
        $times = $this->getShiftTimes($shift, $now, $roomId);
        $start = $times['start'];

        if ($shift === 'Malam' && $now->hour < 5) return ['status'=>false, 'message'=>'Gagal: Shift malam harusnya masuk kemarin.'];
        
        // --- PERBAIKAN: Ubah subHour() menjadi subMinutes(30) ---
        if ($now->lt($start->copy()->subMinutes(30))) return ['status'=>false, 'message'=>'Terlalu awal (Maksimal absen 30 menit sebelum shift).'];
        
        if ($now->gt($start->copy()->addMinutes(15))) {
            $telat = (int) $now->diffInMinutes($start, true);
            return ['status'=>false, 'message'=>"Terlambat $telat menit. Batas 15 menit."];
        }
        return ['status'=>true];
    }


    // VALIDASI PULANG (ANTI ERROR & TOLERANSI 0 MENIT)
    private function validateStrictExit($shift, $jamMasukRaw, $now, $roomId) {
        
        // 1. Safe Date Creation
        try {
            if ($jamMasukRaw instanceof Carbon) {
                $baseDate = $jamMasukRaw->clone(); 
            } elseif (!empty($jamMasukRaw)) {
                $baseDate = Carbon::parse($jamMasukRaw);
            } else {
                $baseDate = Carbon::now();
            }
        } catch (\Exception $e) {
            $baseDate = Carbon::now();
        }

        // 2. Hitung Jadwal Pulang
        $times = $this->getShiftTimes($shift, $baseDate, $roomId);
        $end = $times['end'];

        // 3. Cek Waktu Pulang (Toleransi 0 menit)
        if ($now->lt($end)) {
            $secondsLeft = (int) $now->diffInSeconds($end, true);
            // Jika kurang dari 60 detik (0 menit), boleh pulang.
            if ($secondsLeft > 60) {
                $menit = ceil($secondsLeft / 60);
                return ['status'=>false, 'message'=>"Belum waktunya pulang ($menit menit lagi)."];
            }
        }

        // 4. Expired 12 Jam
        if ($now->gt($end->copy()->addHours(12))) {
            return ['status'=>false, 'message'=>'Sesi absen kadaluarsa.'];
        }

        return ['status'=>true];
    }

    private function isInRsudArea($lat, $lng, $rad) {
        // Hanya untuk uji di komputer developer (APP_ENV=lokal); tidak pernah berlaku di server produksi
        if (app()->environment('lokal')) return true;
        if (empty($lat) || empty($lng)) return false;
        $earthRadius = 6371000;
        $dLat = deg2rad($this->rsudLat - $lat);
        $dLon = deg2rad($this->rsudLng - $lng);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat)) * cos(deg2rad($this->rsudLat)) * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return ($earthRadius * $c) <= $rad;
    }

    const PESAN_ZONA_TERTUTUP = 'Gagal: Lokasi Anda terbaca di area kos / permukiman sekitar RSUD, bukan di dalam rumah sakit. Absen hanya bisa dilakukan dari dalam area RSUD. Kejadian ini tercatat dan dapat dilihat admin Diklat.';

    /** Zona tertutup yang memuat titik ini (lihat ZONA_TERTUTUP), atau null. */
    public static function zonaTertutup($lat, $lng): ?array
    {
        if (!is_numeric($lat) || !is_numeric($lng)) return null;
        foreach (self::ZONA_TERTUTUP as $z) {
            $dLat = deg2rad($z['lat'] - $lat);
            $dLon = deg2rad($z['lng'] - $lng);
            $a = sin($dLat / 2) ** 2 + cos(deg2rad((float) $lat)) * cos(deg2rad($z['lat'])) * sin($dLon / 2) ** 2;
            if (6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a)) <= $z['radius']) return $z;
        }
        return null;
    }

    /** Jarak (meter) sebuah titik dari titik pusat RSUD; null bila koordinat kosong. */
    private function jarakDariRsud($lat, $lng)
    {
        if ($lat === null || $lng === null || $lat === '' || $lng === '') return null;
        $lat = (float) $lat; $lng = (float) $lng;
        $dLat = deg2rad($this->rsudLat - $lat);
        $dLon = deg2rad($this->rsudLng - $lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($this->rsudLat)) * sin($dLon / 2) ** 2;
        return (int) round(6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /** Apakah titik GPS ini (persis sama sampai 8 desimal) sudah pernah dipakai absen oleh orang yang sama. */
    private function titikGpsPernahDipakai(Mahasiswa $mahasiswa, $lat, $lng): bool
    {
        if (!is_numeric($lat) || !is_numeric($lng)) return false;
        // semua periode magang milik akun yang sama
        $idMhs = $mahasiswa->user_id
            ? Mahasiswa::where('user_id', $mahasiswa->user_id)->pluck('id')->all()
            : [$mahasiswa->id];
        return Absensi::whereIn('mahasiswa_id', $idMhs ?: [$mahasiswa->id])
            ->whereRaw('latitude = CAST(? AS DECIMAL(11,8))', [number_format((float) $lat, 8, '.', '')])
            ->whereRaw('longitude = CAST(? AS DECIMAL(11,8))', [number_format((float) $lng, 8, '.', '')])
            ->exists();
    }

    /** SQL: titik GPS absen ini (persis sama) dipakai lebih dari sekali dalam periode magang yang sama.
     *  Bentuk "IN (subquery GROUP BY)" sengaja dipilih: di MySQL 5.7 server produksi ~0,1 detik,
     *  sedangkan bentuk EXISTS berkorelasi butuh >30 detik (tidak ada indeks di latitude/longitude). */
    private const SQL_TITIK_KEMBAR = '(absensis.mahasiswa_id, absensis.latitude, absensis.longitude) in (
        select k.mahasiswa_id, k.latitude, k.longitude from absensis k where k.latitude is not null
        group by k.mahasiswa_id, k.latitude, k.longitude having count(*) > 1)';

    /**
     * Lengkapi tiap baris absen dengan info lokasi untuk Riwayat Absensi:
     * jarak_rsud (m), titik_kembar (berapa kali titik persis sama dipakai orang itu), lokasi_status.
     * lokasi_status: tanpa_gps | palsu | berulang | luar | dalam
     */
    private function lengkapiInfoLokasi($rows): void
    {
        $adaGps = collect($rows)->filter(function ($a) { return $a->latitude !== null && $a->longitude !== null; });
        $kembar = [];
        if ($adaGps->isNotEmpty()) {
            $userIds = $adaGps->map(function ($a) { return optional($a->mahasiswa)->user_id; })->filter()->unique()->values()->all();
            $mhsIds  = $adaGps->pluck('mahasiswa_id')->unique()->values()->all();
            // semua periode magang milik akun-akun di halaman ini (pencarian lewat indeks mahasiswa_id)
            if ($userIds) $mhsIds = array_values(array_unique(array_merge($mhsIds, Mahasiswa::whereIn('user_id', $userIds)->pluck('id')->all())));
            $hitung = \Illuminate\Support\Facades\DB::table('absensis as b')
                ->join('mahasiswas as mb', 'mb.id', '=', 'b.mahasiswa_id')
                ->whereIn('b.mahasiswa_id', $mhsIds)
                ->whereIn('b.latitude', $adaGps->pluck('latitude')->unique()->values()->all())
                // masuk sementara dispen memakai GPS absen pulangnya (request yang sama): jangan dihitung kembar
                ->where(function ($q) { $q->whereNull('b.keterangan')->orWhere('b.keterangan', 'not like', 'Dispen%'); })
                ->groupBy('kunci_orang', 'b.latitude', 'b.longitude')
                ->selectRaw("coalesce(concat('u', mb.user_id), concat('m', b.mahasiswa_id)) as kunci_orang, b.latitude, b.longitude, count(*) as n, count(distinct date(b.created_at)) as hari")
                ->get();
            foreach ($hitung as $h) $kembar[$h->kunci_orang . '|' . $h->latitude . '|' . $h->longitude] = $h;
        }
        foreach ($rows as $a) {
            $a->jarak_rsud = $this->jarakDariRsud($a->latitude, $a->longitude);
            $a->titik_kembar = 0; $a->titik_kembar_hari = 0;
            if ($a->jarak_rsud === null) { $a->lokasi_status = 'tanpa_gps'; continue; }
            $uid = optional($a->mahasiswa)->user_id;
            $h = str_starts_with((string) $a->keterangan, 'Dispen') ? null
                : ($kembar[($uid ? 'u' . $uid : 'm' . $a->mahasiswa_id) . '|' . $a->latitude . '|' . $a->longitude] ?? null);
            if ($h && $h->n > 1) { $a->titik_kembar = (int) $h->n; $a->titik_kembar_hari = (int) $h->hari; }
            if ($a->titik_kembar > 1 && $a->location_accuracy !== null && $a->location_accuracy <= self::AKURASI_CURIGA) $a->lokasi_status = 'palsu';
            elseif ($a->jarak_rsud > self::RADIUS_ABSEN) $a->lokasi_status = 'luar';
            elseif (self::zonaTertutup($a->latitude, $a->longitude)) $a->lokasi_status = 'zona_tertutup';
            elseif ($a->titik_kembar > 1) $a->lokasi_status = 'berulang';
            else $a->lokasi_status = 'dalam';
        }
    }
// API Export Presensi Kampus (JSON - Format Matrix)
    public function exportPresensiKampusJson(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $query = \App\Models\Mahasiswa::with([
            'absensis' => function ($q) use ($request) {
                $q->whereBetween('created_at', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
            },
            'dispensasis' => function ($q) use ($request) {
                $q->where('status', 'approved');
            },
            'mou'
        ]);

        // Filter Kampus & Prodi
        if ($request->filled('mou_id')) {
            $query->where('mou_id', $request->mou_id);
        }
        if ($request->filled('prodi')) {
            $query->where('prodi', $request->prodi);
        }

        $mahasiswas = $query->get();
        $period = \Carbon\CarbonPeriod::create($request->start_date, $request->end_date);
        $result = [];
        $no = 1;

        foreach ($mahasiswas as $mhs) {
            // Struktur Awal Baris (Kiri)
            $row = [
                'No' => $no++,
                'Nama Mahasiswa' => $mhs->nm_mahasiswa,
                'Prodi' => $mhs->prodi ?? '-',
                'Instansi' => $mhs->univ_asal ?? '-',
            ];

            $totalHadir = 0;
            $totalIzin = 0;

            // Generate Kolom Tanggal Dinamis ke Kanan
            foreach ($period as $date) {
                $dateStr = $date->format('Y-m-d');
                $colName = $date->format('d/m'); // Nama kolom jadi 01/06, 02/06 dst
$isDispen = $mhs->dispensasis->contains(function ($d) use ($dateStr) {
    // Parsing ke format String (Y-m-d) agar aman saat dibandingkan
    $mulai = $d->tanggal_mulai ? \Carbon\Carbon::parse($d->tanggal_mulai)->format('Y-m-d') : null;
    $selesai = $d->tanggal_selesai ? \Carbon\Carbon::parse($d->tanggal_selesai)->format('Y-m-d') : null;
    
    return $dateStr >= $mulai && $dateStr <= $selesai;
});

                if ($isDispen) {
                    $row[$colName] = 'Izin';
                    $totalIzin++;
                    continue;
                }

                $absenMasuk = $mhs->absensis->first(function ($a) use ($dateStr) {
                    return $a->type === 'masuk' && $a->created_at && $a->created_at->format('Y-m-d') === $dateStr;
                });

                if ($absenMasuk) {
                    $absenKeluar = $mhs->absensis->first(function ($a) use ($dateStr) {
                        return $a->type === 'keluar' && $a->created_at && $a->created_at->format('Y-m-d') === $dateStr;
                    });
                    
                    $jamM = $absenMasuk->created_at->format('H:i');
                    $jamK = $absenKeluar ? $absenKeluar->created_at->format('H:i') : '?';
                    
                    $row[$colName] = "$jamM - $jamK";
                    $totalHadir++;
                } else {
                    $row[$colName] = '-'; // Kosong / Alpha / Libur
                }
            }

            // Struktur Akhir Baris (Kanan)
            $row['Total Hadir'] = $totalHadir;
            $row['Total Izin'] = $totalIzin;

            $result[] = $row;
        }
        
        return response()->json($result);
    }

    // API Export Nilai Akhir (JSON)
public function exportNilaiAkhirJson(Request $request)
{
    $query = \App\Models\Mahasiswa::with(['mou', 'ruangan', 'roomSequences.ruangan', 'absensis']);

    if ($request->filled('mou_id')) {
        $query->where('mou_id', $request->mou_id);
    }
    if ($request->filled('prodi')) {
        $query->where('prodi', $request->prodi); 
    }
    
    // PERBAIKAN 1: Gunakan logika "Overlap" agar mahasiswa yang jadwal magangnya 
    // bersinggungan dengan rentang tanggal tetap ditarik.
    if ($request->filled('start_date') && $request->filled('end_date')) {
        $query->where(function($q) use ($request) {
            $q->whereDate('tanggal_mulai', '<=', $request->end_date)
              ->whereDate('tanggal_berakhir', '>=', $request->start_date);
        });
    }

    $mahasiswas = $query->get();
    $result = [];

    foreach ($mahasiswas as $mhs) {
        $nilaiAbsensi = (float) $mhs->absensi_percentage;
        
        // PERBAIKAN 2: Tarik nilai dari JSON multi-ruangan, lalu ambil rata-ratanya
        $nilaiJson = is_string($mhs->nilai_ruangan_json) 
            ? json_decode($mhs->nilai_ruangan_json, true) 
            : ($mhs->nilai_ruangan_json ?? []);

        $nilaiKaruAngka = 0;
        
        if (!empty($nilaiJson) && is_array($nilaiJson)) {
            // Jika mahasiswa magang di 2 ruangan (misal IGD dan ICU), kita ambil rata-ratanya
            $nilaiKaruAngka = array_sum($nilaiJson) / count($nilaiJson);
        } else {
            // Fallback: Jika data mahasiswa lama yang nilainya masih tersimpan di kolom nilai_karu
            $rawNilaiKaru = $mhs->nilai_karu ?? 0;
            if (is_numeric($rawNilaiKaru)) {
                $nilaiKaruAngka = (float) $rawNilaiKaru;
            } else {
                switch(strtoupper(trim($rawNilaiKaru))) {
                    case 'A': $nilaiKaruAngka = 90; break;
                    case 'B': $nilaiKaruAngka = 75; break;
                    case 'C': $nilaiKaruAngka = 65; break;
                    case 'D': $nilaiKaruAngka = 50; break;
                }
            }
        }

        $bobotAbsensi = $nilaiAbsensi * 0.60;
        $bobotKaru    = $nilaiKaruAngka * 0.40;
        $totalNilai   = round($bobotAbsensi + $bobotKaru, 1);

        $predikat = 'Kurang';
        if ($totalNilai >= 80) { $predikat = 'Baik Sekali'; }
        elseif ($totalNilai >= 70) { $predikat = 'Baik'; }
        elseif ($totalNilai >= 60) { $predikat = 'Cukup'; }

        $tglMulai = $mhs->tanggal_mulai ? \Carbon\Carbon::parse($mhs->tanggal_mulai)->format('d/m/Y') : '-';
        $tglAkhir = $mhs->tanggal_berakhir ? \Carbon\Carbon::parse($mhs->tanggal_berakhir)->format('d/m/Y') : '-';
        $periode = "$tglMulai s/d $tglAkhir";

        $result[] = [
            'Nama Mahasiswa' => $mhs->nm_mahasiswa,
            'Kampus' => $mhs->univ_asal ?? '-',
            'Program Studi' => $mhs->prodi ?? '-',
            'Ruangan' => $mhs->nama_ruangan_saat_ini ?? '-',
            'Periode Magang' => $periode,
            'Nilai Karu (40%)' => round($nilaiKaruAngka, 1),
            'Nilai Absensi (60%)' => round($nilaiAbsensi, 1),
            'Total Nilai' => $totalNilai,
            'Predikat' => $predikat
        ];
    }
    
    return response()->json($result);
}
public function index(Request $request) {
    if (!auth()->check() || auth()->user()->role !== 'admin') abort(403);

    $query = \App\Models\Absensi::with(['mahasiswa', 'mahasiswa.ruangan']);

    // Filter Pencarian, Ruangan, Tipe, Tanggal... (Bawaan)
    if ($request->filled('search')) {
        $searchTerm = $request->search;
        $query->whereHas('mahasiswa', function ($q) use ($searchTerm) {
            $q->where('nm_mahasiswa', 'like', "%{$searchTerm}%");
        });
    }
    if ($request->filled('ruangan_id')) {
        $query->whereHas('mahasiswa', function ($q) use ($request) {
            $q->where('ruangan_id', $request->ruangan_id);
        });
    }
    if ($request->filled('type')) {
        $query->where('type', $request->type);
    }
    if ($request->filled('start_date')) {
        $query->whereDate('created_at', '>=', $request->start_date);
    }
    if ($request->filled('end_date')) {
        $query->whereDate('created_at', '<=', $request->end_date);
    }
    // Filter lokasi GPS
    if ($request->lokasi === 'palsu') {
        $query->whereNotNull('latitude')->where('location_accuracy', '<=', self::AKURASI_CURIGA)->whereRaw(self::SQL_TITIK_KEMBAR);
    } elseif ($request->lokasi === 'berulang') {
        $query->whereNotNull('latitude')->whereRaw(self::SQL_TITIK_KEMBAR);
    } elseif ($request->lokasi === 'luar') {
        // kotak kasar ~RADIUS_ABSEN di sekitar RSUD (1 derajat ~ 111 km); jarak persisnya dihitung per baris
        $d = self::RADIUS_ABSEN / 111000;
        $query->whereNotNull('latitude')->where(function ($q) use ($d) {
            $q->whereNotBetween('latitude', [$this->rsudLat - $d, $this->rsudLat + $d])
              ->orWhereNotBetween('longitude', [$this->rsudLng - $d, $this->rsudLng + $d]);
        });
    } elseif ($request->lokasi === 'zona_tertutup') {
        // kotak kasar di sekitar tiap zona; titik di sudut kotak (di luar lingkaran) tetap tampil dengan badge biasa
        $query->whereNotNull('latitude')->where(function ($q) {
            foreach (self::ZONA_TERTUTUP as $z) {
                $d = $z['radius'] / 111000;
                $q->orWhere(function ($w) use ($z, $d) {
                    $w->whereBetween('latitude', [$z['lat'] - $d, $z['lat'] + $d])->whereBetween('longitude', [$z['lng'] - $d, $z['lng'] + $d]);
                });
            }
        });
    } elseif ($request->lokasi === 'tanpa_gps') {
        $query->whereNull('latitude');
    }

    $absensi = $query->orderBy('created_at', 'desc')->paginate(15);
    $this->lengkapiInfoLokasi($absensi->getCollection());
    \App\Support\InfoDispenAbsen::tandai($absensi->getCollection());
    $ruangans = \App\Models\Ruangan::all();
    $mous = \App\Models\Mou::all(); 

    // TAMBAHAN: Ambil daftar Prodi unik langsung dari tabel mahasiswa
    $prodis = \App\Models\Mahasiswa::whereNotNull('prodi')
                ->where('prodi', '!=', '')
                ->distinct()
                ->orderBy('prodi', 'asc')
                ->pluck('prodi');

    $jumlahCuriga = \Illuminate\Support\Facades\Cache::remember('absensi_curiga_30hari', 300, function () {
        return \App\Models\Absensi::where('created_at', '>=', now()->subDays(30))->whereNotNull('latitude')
            ->where('location_accuracy', '<=', self::AKURASI_CURIGA)->whereRaw(self::SQL_TITIK_KEMBAR)->count();
    });

    $stats = [
        'curiga_30hari' => $jumlahCuriga,
        'total_today' => \App\Models\Absensi::whereDate('created_at', today())->count(),
        'masuk_today' => \App\Models\Absensi::whereDate('created_at', today())->where('type', 'masuk')->count(),
        'keluar_today' => \App\Models\Absensi::whereDate('created_at', today())->where('type', 'keluar')->count(),
    ];

    return view('absensi.index', compact('absensi', 'ruangans', 'stats', 'mous', 'prodis'));
}
/**
 * Hapus absen (admin). Absen MASUK ikut menghapus absen PULANG pasangannya (jam_masuk sama)
 * agar tidak ada data pulang yatim. Foto selfie ikut dihapus dari storage.
 * Mengembalikan jumlah baris yang terhapus.
 */
private function hapusAbsenBeserta(array $ids): int
{
    $rows = \App\Models\Absensi::whereIn('id', $ids)->get();
    if ($rows->isEmpty()) return 0;

    $semua = collect();
    foreach ($rows as $a) {
        $semua->put($a->id, $a);
        if ($a->type === 'masuk' && $a->jam_masuk) {
            \App\Models\Absensi::where('mahasiswa_id', $a->mahasiswa_id)->where('type', 'keluar')
                ->where('jam_masuk', $a->jam_masuk)->get()
                ->each(function ($k) use ($semua) { $semua->put($k->id, $k); });
        }
    }

    $foto = $semua->pluck('foto_wajah')->filter()->unique()->values();
    \Illuminate\Support\Facades\DB::transaction(function () use ($semua) {
        \App\Models\Absensi::whereIn('id', $semua->keys())->delete();
    });
    foreach ($foto as $f) {
        // Foto hanya dihapus bila tidak dipakai absen lain.
        if (!\App\Models\Absensi::where('foto_wajah', $f)->exists()) {
            try { \Illuminate\Support\Facades\Storage::disk('local')->delete($f); } catch (\Throwable $e) {}
        }
    }

    \Illuminate\Support\Facades\Log::info('Absen dihapus admin', [
        'oleh' => auth()->id(),
        'absen' => $semua->map(function ($a) { return $a->id . ':' . $a->mahasiswa_id . ':' . $a->type . ':' . $a->created_at; })->values()->all(),
    ]);
    return $semua->count();
}

public function hapus(\App\Models\Absensi $absensi)
{
    if (!auth()->check() || auth()->user()->role !== 'admin') abort(403);
    $nama = optional($absensi->mahasiswa)->nm_mahasiswa ?? 'mahasiswa';
    $jenis = $absensi->type === 'masuk' ? 'masuk' : 'pulang';
    $waktu = $absensi->created_at ? $absensi->created_at->format('d M Y H:i') : '';
    $n = $this->hapusAbsenBeserta([$absensi->id]);
    $ext = ($jenis === 'masuk' && $n > 1) ? ' beserta absen pulangnya' : '';
    return back()->with('success', "Absen {$jenis} {$nama} ({$waktu}){$ext} dihapus.");
}

public function hapusBanyak(Request $request)
{
    if (!auth()->check() || auth()->user()->role !== 'admin') abort(403);
    $request->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer']);
    $n = $this->hapusAbsenBeserta($request->input('ids'));
    if ($n === 0) return back()->with('error', 'Tidak ada absen yang dihapus.');
    return back()->with('success', "{$n} data absen dihapus (absen pulang pasangan dari absen masuk ikut terhapus).");
}

public function generateSertifikatPublik(Request $request, $identifier)
{
    // =========================================================================
    // 1. Deteksi ID atau Token secara Aman (Mencegah MySQL Type Casting Error)
    // =========================================================================
    $query = \App\Models\Mahasiswa::with(['mou', 'absensis', 'shiftSchedules', 'roomSequences.ruangan']);
    $isAdmin = auth()->check() && auth()->user()->role === 'admin';

    // Publik hanya lewat share_token. ID numerik hanya diizinkan untuk admin yang login.
    if (!is_numeric($identifier) || \Illuminate\Support\Str::isUuid($identifier)) {
        $query->where('share_token', $identifier);
    } elseif ($isAdmin) {
        $query->where('id', $identifier);
    } else {
        abort(404, "Data mahasiswa tidak ditemukan.");
    }

    $mahasiswa = $query->first();

    if (!$mahasiswa) {
        return abort(404, "Data mahasiswa tidak ditemukan.");
    }

    // Refresh model untuk memastikan kita ambil data statistik/relasi paling mutakhir
    $mahasiswa->refresh();

    // GATE: pemilik akun wajib mengisi evaluasi magang dulu sebelum unduh sertifikat.
    // Pengunjung yang belum login diperlakukan seperti pemilik (gate tetap berlaku).
    // Admin / instansi / karu (login, bukan pemilik) tidak terkena gate.
    $isGuest = !auth()->check();
    $isOwner = auth()->check() && (int) auth()->id() === (int) $mahasiswa->user_id;

    if (($isGuest || $isOwner) && empty($mahasiswa->evaluasi_at)) {
        if ($isGuest) {
            abort(403, 'Sertifikat belum tersedia: mahasiswa belum mengisi evaluasi magang.');
        }
        return redirect()->route('evaluasi.magang.form', ['m' => $mahasiswa->id])
            ->with('error', 'Silakan isi evaluasi magang terlebih dahulu untuk mengunduh sertifikat.');
    }

    // GATE: pemilik akun baru bisa unduh jika semua ruangan rolling periode ini sudah dinilai karu.
    if ($isGuest || $isOwner) {
        $belumDinilai = $mahasiswa->ruanganBelumDinilai();
        if ($belumDinilai->isNotEmpty()) {
            if ($isGuest) {
                abort(403, 'Sertifikat belum tersedia: nilai dari semua ruangan belum lengkap diinput.');
            }
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Sertifikat belum bisa diunduh. Nilai dari ruangan berikut belum diinput: ' . $belumDinilai->implode(', ') . '.');
        }
    }

    // =========================================================================
    // 2. AMBIL STATISTIK DARI MODEL
    // =========================================================================
    $statistik = $mahasiswa->statistik; 
    
    // Pastikan fallback ke 0 jika statistik belum ada
    $totalActualDays = $statistik ? $statistik->hadir : 0; 

    // Hitung total izin dari tabel Dispensasi
    $totalIzin = \App\Models\Dispensasi::where('mahasiswa_id', $mahasiswa->id)
        ->where('status', 'approved')
        ->count();

    // Tentukan Persentase Absensi
    if ($isAdmin && $request->filled('override_percentage')) {
        $percentage = (float) $request->override_percentage;
    } else {
        $percentage = (float) $mahasiswa->absensi_percentage;
    }

    // =========================================================================
    // 3. HITUNG NILAI GABUNGAN (ABSENSI 60% + KARU 40%)
    // =========================================================================
    $nilaiAbsensi = $percentage;

    $rawNilaiKaru = $mahasiswa->nilai_karu ?? 0;

    // Evaluasi nilai Karu
// Konversi nilai Karu jika input berupa huruf
    if (is_numeric($rawNilaiKaru)) {
        $nilaiKaruAngka = (float) $rawNilaiKaru;
    } else {
        switch(strtoupper(trim($rawNilaiKaru))) {
            case 'A': $nilaiKaruAngka = 90; break; // Ambil nilai tengah 80-100
            case 'B': $nilaiKaruAngka = 75; break; // Ambil nilai tengah 70-79
            case 'C': $nilaiKaruAngka = 65; break; // Ambil nilai tengah 60-69
            case 'D': $nilaiKaruAngka = 50; break; // Nilai di bawah 60
            default:  $nilaiKaruAngka = 0;   
        }
    }

    // GANTI BAGIAN INI: Cukup panggil Accessor yang sudah kita buat
    $nilaiKaruAngka = $mahasiswa->nilai_karu_final;

    // Hitung pembobotan
    $bobotAbsensi = $nilaiAbsensi * 0.60;  // 60%
    $bobotKaru    = $nilaiKaruAngka * 0.40; // 40%

    
    // Total Nilai Keseluruhan
    $totalNilai   = round($bobotAbsensi + $bobotKaru, 1);

    // Konversi Total Nilai menjadi Predikat Kelulusan (SESUAI PEDOMAN)
    if ($totalNilai >= 80) {          // 80 - 100
        $predikatAkhir = 'Baik Sekali'; // Boleh ditambahkan " (A)" jika perlu
    } elseif ($totalNilai >= 70) {    // 70 - 79.9
        $predikatAkhir = 'Baik';      
    } elseif ($totalNilai >= 60) {    // 60 - 69.9
        $predikatAkhir = 'Cukup';     
    } else {                          // < 60
        $predikatAkhir = 'Kurang';    
    }
    // =========================================================================
    // 4. GENERATE QR CODE & VALIDASI
    // =========================================================================
    
    // Sinkronisasi Token (Gunakan UUID sesuai Model)
    if (empty($mahasiswa->share_token)) {
        $mahasiswa->share_token = (string) \Illuminate\Support\Str::uuid();
        $mahasiswa->save();
    }

    $linkValidasi = route('sertifikat.validasi', $mahasiswa->share_token);
    $qrUrl = "https://quickchart.io/qr?text=" . urlencode($linkValidasi) . "&size=300";
    $qrBase64 = '';
    
    try {
        $imgData = @file_get_contents($qrUrl);
        if ($imgData) {
            $qrBase64 = 'data:image/png;base64,' . base64_encode($imgData);
        }
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error('Gagal generate QR Code Sertifikat: ' . $e->getMessage());
        $qrBase64 = ''; 
    }

    // =========================================================================
    // 5. RENDER PDF
    // =========================================================================
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('sertifikat.template', [
        'mahasiswa'      => $mahasiswa,
        'nilaiAbsensi'   => $nilaiAbsensi,
        'nilaiKaruAngka' => $nilaiKaruAngka,
        'bobotAbsensi'   => $bobotAbsensi,
        'bobotKaru'      => $bobotKaru,
        'totalNilai'     => $totalNilai,
        'predikatAkhir'  => $predikatAkhir,
        'total_hadir'    => $totalActualDays, 
        'total_izin'     => $totalIzin,       
        'tanggal_terbit' => ($mahasiswa->tanggal_berakhir ? \Carbon\Carbon::parse($mahasiswa->tanggal_berakhir) : \Carbon\Carbon::now())->isoFormat('D MMMM YYYY'),
        'qr_base64'      => $qrBase64 
    ]);

    $pdf->setPaper('a4', 'landscape');
    
    $fileName = 'Sertifikat-' . \Illuminate\Support\Str::slug($mahasiswa->nm_mahasiswa) . '-' . time() . '.pdf';

    if ($request->has('download')) {
        return $pdf->download(\App\Support\NamaFile::aman($fileName));
    }

    return $pdf->stream(\App\Support\NamaFile::aman($fileName))->withHeaders([
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
}
    // Helper (Private)
    private function fetchRemoteImage($url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 1,
            CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'Mozilla/5.0'
        ]);
        $data = curl_exec($ch);
        curl_close($ch);
        return $data ? 'data:image/png;base64,' . base64_encode($data) : null;
    }
public function validasiSertifikat($token)
    {
        try {
            // 1. CEK UNTUK PEGAWAI / PESERTA KEGIATAN (Format: PGW-{id}-{hash})
            if (str_starts_with($token, 'PGW-')) {
                $parts = explode('-', $token);
                if (count($parts) === 3) {
                    $id = $parts[1];
                    $hash = $parts[2];
                    
                    $secretKey = 'sindikat_rsud_slg_secret';
                    
                    // Verifikasi Hash untuk keamanan
                    if ($hash === md5($id . $secretKey)) {
                        $peserta = \App\Models\KegiatanPeserta::with(['kegiatan', 'instansi'])->findOrFail($id);
                        return view('sertifikat.validasi', [
                            'tipe' => 'pegawai',
                            'data' => $peserta
                        ]);
                    }
                }
            }

            // 2. CEK UNTUK MAHASISWA MAGANG (Format UUID Biasa)
            $mahasiswa = \App\Models\Mahasiswa::with(['mou'])
                        ->where('share_token', $token)
                        ->first();
                        
            if ($mahasiswa) {
                return view('sertifikat.validasi', [
                    'tipe' => 'mahasiswa',
                    'data' => $mahasiswa
                ]);
            }

            // Jika tidak ditemukan di kedua tabel
            return abort(404, 'Dokumen Sertifikat tidak ditemukan atau QR Code tidak valid.');
            
        } catch (\Exception $e) {
            return abort(404, 'Terjadi kesalahan saat memvalidasi dokumen.');
        }
    }
    
}