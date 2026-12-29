<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Mahasiswa;
use App\Models\Ruangan;
use App\Models\RuanganKetersediaan;
use App\Models\Mou; // Model Universitas
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use App\Services\RoomSyncService; //
use App\Models\RoomSequence;
class MahasiswaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Create a User record for a mahasiswa and return the created user object.
     * The returned object will include a `plain_password` attribute (not saved to DB)
     * so admin can see the generated credentials immediately.
     */
    private function createUserForMahasiswa($name, $phone = null, $email = null)
    {
        // Pakai email yang diberikan; bila kosong buat placeholder unik
        $email = is_string($email) ? trim($email) : null;
        if (empty($email)) {
            $base = Str::slug(substr($name, 0, 50)) ?: 'mahasiswa';
            $suffix = Str::random(4);
            $email = $base . '.' . $suffix . '@mahasiswa.local';
        }

        $plain = Str::random(8);
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($plain),
            'role' => 'user',
            'is_approved' => 1,
        ]);

        // Attach plain password temporarily for admin display
        $user->plain_password = $plain;
        return $user;
    }

 
   public function index(Request $request, RoomSyncService $roomSyncService)
    {
        // [1] JALANKAN SYNC OTOMATIS
        $roomSyncService->syncRooms();

        // [2] AMBIL DATA UNTUK DROPDOWN (Ringan, hanya select kolom yang diperlukan)
        $mous = \App\Models\Mou::select('id', 'nama_instansi', 'nama_universitas')->orderBy('nama_instansi')->get();
        $ruangans = \App\Models\Ruangan::select('id', 'nm_ruangan')->orderBy('nm_ruangan')->get();
        
        // Ambil Gelombang & Tahun unik dari tabel orientasi_results
        $gelombangs = \Illuminate\Support\Facades\DB::table('orientasi_results')->whereNotNull('gelombang')->distinct()->orderBy('gelombang')->pluck('gelombang');
        $tahuns = \Illuminate\Support\Facades\DB::table('orientasi_results')->whereNotNull('tahun')->distinct()->orderBy('tahun', 'desc')->pluck('tahun');

        // [3] INISIASI QUERY UTAMA DENGAN EAGER LOADING
        $query = \App\Models\Mahasiswa::with(['mou', 'ruangan', 'user.mou']);

        // --- FILTER ADVANCED ---
        
        // 1. Filter Instansi/MOU
        if ($request->filled('mou_id')) {
            $query->where('mou_id', $request->mou_id);
        }

        // 2. Filter Ruangan
        if ($request->filled('ruangan_id')) {
            $query->where('ruangan_id', $request->ruangan_id);
        }

        // 3. Pencarian Nama
        if ($request->filled('search')) {
            $query->where('nm_mahasiswa', 'like', '%' . $request->search . '%');
        }

        // 4. Filter Rentang Waktu (Berdasarkan Tanggal Mulai Magang)
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('tanggal_mulai', [$request->start_date, $request->end_date]);
        } elseif ($request->filled('start_date')) {
            $query->where('tanggal_mulai', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->where('tanggal_mulai', '<=', $request->end_date);
        }

        // 5. Filter Gelombang Orientasi (Subquery agar enteng)
        if ($request->filled('gelombang')) {
            $query->whereIn('user_id', function ($q) use ($request) {
                $q->select('user_id')->from('orientasi_results')->where('gelombang', $request->gelombang);
            });
        }

        // 6. Filter Tahun Orientasi (Subquery agar enteng)
        if ($request->filled('tahun')) {
            $query->whereIn('user_id', function ($q) use ($request) {
                $q->select('user_id')->from('orientasi_results')->where('tahun', $request->tahun);
            });
        }

        // [4] HITUNG STATISTIK MINI DASHBOARD
        // Dihitung berdasarkan filter di atas, SEBELUM filter status diterapkan
        $baseQueryForStats = clone $query;
        $totalAktif = (clone $baseQueryForStats)->where('status', 'aktif')->count();
        $totalNonAktif = (clone $baseQueryForStats)->where('status', 'nonaktif')->count();
        $totalSemua = $totalAktif + $totalNonAktif;

        // [5] FILTER STATUS (Default: Aktif saat pertama kali load)
        $statusFilter = $request->input('status_filter', 'aktif');
        if ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        // Jumlah laki-laki / perempuan sesuai daftar yang tampil (filter + status).
        // Sumber: users.jenis_kelamin, cadangan: jenis kelamin di data peserta booking.
        $subJk = (clone $query)->reorder()->select('mahasiswas.id', 'mahasiswas.user_id');
        $jkRows = \Illuminate\Support\Facades\DB::query()->fromSub($subJk, 'mjk')
            ->leftJoin('users as ujk', 'ujk.id', '=', 'mjk.user_id')
            ->selectRaw("COALESCE(CASE WHEN ujk.jenis_kelamin IN ('L','P') THEN ujk.jenis_kelamin END,
                (SELECT MAX(bp.jenis_kelamin) FROM booking_pesertas bp WHERE bp.mahasiswa_id = mjk.id AND bp.jenis_kelamin IN ('L','P')), '-') AS jk, COUNT(*) AS n")
            ->groupBy('jk')->pluck('n', 'jk');
        $totalLaki = (int) ($jkRows['L'] ?? 0);
        $totalPerempuan = (int) ($jkRows['P'] ?? 0);
        $totalJkKosong = (int) ($jkRows['-'] ?? 0);

        // Filter jenis kelamin (klik kartu Jenis Kelamin) — logika sama dengan hitungan di atas
        $jkFilter = in_array($request->input('jk'), ['L', 'P', '-'], true) ? $request->input('jk') : null;
        if ($jkFilter) {
            $akunJk = function ($q) { $q->select(\Illuminate\Support\Facades\DB::raw(1))->from('users as ujf')->whereColumn('ujf.id', 'mahasiswas.user_id')->whereIn('ujf.jenis_kelamin', ['L', 'P']); };
            $bookingJk = function ($jk) { return function ($q) use ($jk) { $q->select(\Illuminate\Support\Facades\DB::raw(1))->from('booking_pesertas as bpf')->whereColumn('bpf.mahasiswa_id', 'mahasiswas.id')->whereIn('bpf.jenis_kelamin', $jk); }; };
            if ($jkFilter === '-') {
                $query->whereNotExists($akunJk)->whereNotExists($bookingJk(['L', 'P']));
            } else {
                $query->where(function ($q) use ($jkFilter, $akunJk, $bookingJk) {
                    $q->whereExists(function ($s) use ($jkFilter) {
                        $s->select(\Illuminate\Support\Facades\DB::raw(1))->from('users as ujf')->whereColumn('ujf.id', 'mahasiswas.user_id')->where('ujf.jenis_kelamin', $jkFilter);
                    })->orWhere(function ($q2) use ($jkFilter, $akunJk, $bookingJk) {
                        $q2->whereNotExists($akunJk)->whereExists($bookingJk([$jkFilter]));
                    });
                });
            }
        }

        // [6] EKSEKUSI PAGINATION
        $mahasiswas = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Trigger sisa hari
        $mahasiswas->getCollection()->transform(function ($m) {
            $m->sisa_hari; 
            return $m->fresh();
        });

        return view('mahasiswa.index', compact(
            'mahasiswas', 'ruangans', 'mous', 'gelombangs', 'tahuns',
            'totalAktif', 'totalNonAktif', 'totalSemua', 'statusFilter',
            'totalLaki', 'totalPerempuan', 'totalJkKosong', 'jkFilter'
        ));
    }

    /**
     * Sisa kuota booking (realtime) untuk form pendaftaran: { id: {sisa, terisi, kuota} }.
     * Hanya angka kuota booking yang masih aktif & disetujui; tanpa data pribadi.
     */
    public function bookingKuota(Request $request)
    {
        $ids = collect(explode(',', (string) $request->get('ids')))->map(fn ($x) => (int) $x)->filter()->unique()->take(200);
        $hasil = \App\Models\BookingRuangan::whereIn('id', $ids)->where('status', 'approved')
            ->whereDate('tanggal_selesai', '>=', now()->toDateString())
            ->withCount('pesertas')->get(['id', 'jumlah_peserta'])
            ->mapWithKeys(fn ($b) => [$b->id => [
                'kuota'  => (int) $b->jumlah_peserta,
                'terisi' => (int) $b->pesertas_count,
                'sisa'   => max(0, (int) $b->jumlah_peserta - (int) $b->pesertas_count),
            ]]);
        return response()->json($hasil)->header('Cache-Control', 'no-store');
    }

    /** Kursi booking yang dipesan saat daftar akun (belum jadi data mahasiswa) & bookingnya masih berlaku. */
    private function reservasiBooking($userId)
    {
        if (!$userId) return null;
        return \App\Models\BookingPeserta::with(['booking' => fn ($q) => $q->with('ruangan', 'grup')->withCount('pesertas')])
            ->where('user_id', $userId)->whereNull('mahasiswa_id')->latest('id')->get()
            ->first(fn ($p) => $p->booking && $p->booking->status === 'approved' && $p->booking->tanggal_selesai->gte(now()->startOfDay()));
    }

    public function create()
    {
        $ruangans = Ruangan::all();
        $mous = Mou::orderBy('nama_instansi', 'asc')->get(); // Ambil data MOU (kolom baru)
        // Mahasiswa mendaftar sesuai booking instansinya: hanya booking disetujui yang kuotanya masih ada
        $pakaiBooking = auth()->user()->role !== 'admin';
        $bookingTersedia = $pakaiBooking
            ? \App\Models\BookingRuangan::with('ruangan', 'grup')->withCount('pesertas')
                ->where('status', 'approved')->whereDate('tanggal_selesai', '>=', now()->toDateString())
                ->orderBy('tanggal_mulai')->get()
                ->filter(fn ($b) => $b->pesertas_count < (int) $b->jumlah_peserta && !$b->lanjutanRotasi())->values()
            : collect();
        // Ruangan sudah dipilih saat daftar akun -> hanya booking itu, sudah terpilih
        $reservasi = $pakaiBooking ? $this->reservasiBooking(auth()->id()) : null;
        if ($reservasi) $bookingTersedia = collect([$reservasi->booking]);
        return view('mahasiswa.create', compact('ruangans', 'mous', 'pakaiBooking', 'bookingTersedia', 'reservasi'));
    }

    public function store(Request $request)
    {
        if ($request->has('data')) {
            return $this->importMahasiswa($request);
        }
        return $this->storeSingleMahasiswa($request);
    }
    
    // ... method lain ...

    // 1. TAMPILKAN HALAMAN EDIT
    public function editRolling($id)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        $mahasiswa = Mahasiswa::with(['roomSequences', 'shiftSchedules'])->findOrFail($id);
        
     $ruangans = \App\Models\Ruangan::with('roomShifts')->orderBy('nm_ruangan')->get();

        return view('mahasiswa.manage_rolling', compact('mahasiswa', 'ruangans'));
    }

    // 2. SIMPAN PERUBAHAN
  // 2. SIMPAN PERUBAHAN
    public function updateRolling(Request $request, $id)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        $mahasiswa = Mahasiswa::findOrFail($id);

        // Validasi
        $request->validate([
            'sequences.*.ruangan_id' => 'required|exists:ruangans,id',
            'sequences.*.stase'      => 'nullable|string|max:100',
            'sequences.*.start_date' => 'required|date',
            'sequences.*.end_date'   => 'required|date|after_or_equal:sequences.*.start_date',
            'shifts.*.tanggal'       => 'required|date',
            // FIX: Ubah validasi menjadi string agar menerima nama shift custom dari database
            'shifts.*.shift_type'    => 'nullable|string', 
            'shifts.*.ruangan_id'    => 'required|exists:ruangans,id',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($mahasiswa, $request) {
            
            // A. UPDATE ROOM SEQUENCES (Jadwal Rolling)
            // Lepas tautan shift -> periode dulu: FK shift_schedules.room_sequence_id ON DELETE CASCADE
            // akan ikut menghapus shift bila periode dihapus.
            \App\Models\ShiftSchedule::where('mahasiswa_id', $mahasiswa->id)->update(['room_sequence_id' => null]);
            $mahasiswa->roomSequences()->delete();

            $periodeBaru = [];
            foreach ((array) $request->input('sequences', []) as $seq) {
                $periodeBaru[] = $mahasiswa->roomSequences()->create([
                    'ruangan_id' => $seq['ruangan_id'],
                    'stase'      => $seq['stase'] ?? null,
                    'start_date' => $seq['start_date'],
                    'end_date'   => $seq['end_date'],
                ]);
            }

            // B. UPDATE SHIFT SCHEDULES (Jadwal Harian) — TANPA hapus massal:
            //  - tanggal yang diisi: dibuat / diperbarui
            //  - tanggal yang dikirim kosong: nilai lama dibiarkan (tidak dihapus)
            //  - shift di luar semua periode baru: dihapus
            foreach ((array) $request->input('shifts', []) as $shift) {
                if (empty($shift['shift_type'])) continue;
                $tgl = substr($shift['tanggal'], 0, 10);
                $periode = collect($periodeBaru)->first(function ($p) use ($tgl) {
                    return substr($p->start_date, 0, 10) <= $tgl && substr($p->end_date, 0, 10) >= $tgl;
                });
                \App\Models\ShiftSchedule::updateOrCreate(
                    ['mahasiswa_id' => $mahasiswa->id, 'tanggal' => $tgl],
                    ['shift_type' => $shift['shift_type'], 'ruangan_id' => $shift['ruangan_id'], 'room_sequence_id' => $periode ? $periode->id : null]
                );
            }

            $sisa = \App\Models\ShiftSchedule::where('mahasiswa_id', $mahasiswa->id);
            if (empty($periodeBaru)) {
                $sisa->delete();
            } else {
                $sisa->where(function ($w) use ($periodeBaru) {
                    foreach ($periodeBaru as $p) {
                        $w->whereNot(function ($x) use ($p) {
                            $x->whereBetween('tanggal', [substr($p->start_date, 0, 10), substr($p->end_date, 0, 10)]);
                        });
                    }
                })->delete();
            }

            // Tautkan kembali shift lama (yang tidak dikirim ulang) ke periodenya
            foreach ($periodeBaru as $p) {
                \App\Models\ShiftSchedule::where('mahasiswa_id', $mahasiswa->id)->whereNull('room_sequence_id')
                    ->whereBetween('tanggal', [substr($p->start_date, 0, 10), substr($p->end_date, 0, 10)])
                    ->update(['room_sequence_id' => $p->id]);
            }
        });

        return redirect()->route('mahasiswa.show', $mahasiswa->id)
            ->with('success', 'Jadwal Rolling & Shift berhasil diperbarui!');
    }
    
    public function show($id)
    {
        // 1. DATA UTAMA
        $mahasiswa = Mahasiswa::with([
            'mou', 
            'ruangan', 
            'absensis', 
            'roomSequences.ruangan', 
            'roomSequences.ruangan.roomShifts',
            'shiftSchedules'
        ])->findOrFail($id);

        $today = now()->toDateString();
        $tglMulai = $mahasiswa->tanggal_mulai;
        $tglAkhir = $mahasiswa->tanggal_berakhir;
        $statusJadwal = 'Global';

        // Cek Jadwal Rolling Aktif
        $jadwalAktif = $mahasiswa->roomSequences()
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();

        if ($jadwalAktif) {
            $tglMulai = $jadwalAktif->start_date;
            $tglAkhir = $jadwalAktif->end_date;
            $statusJadwal = 'Rolling';
        }

// ==========================================================
// BUILD CALENDAR EVENTS (LOGIKA TERPADU: SHIFT & NON-SHIFT)
// ==========================================================
// $events = [];
// // Index shift manual berdasarkan tanggal agar pencarian cepat
// $manualShifts = $mahasiswa->shiftSchedules->keyBy('tanggal');

// // --- LOOP BERDASARKAN ROTASI RUANGAN (SEQUENCE) ---
// foreach ($mahasiswa->roomSequences as $seq) {
//     $period = \Carbon\CarbonPeriod::create($seq->start_date, $seq->end_date);
//     $kategoriRuangan = $seq->ruangan->kategori ?? 'non_shift';
//     $ruangName = $seq->ruangan->nm_ruangan;
    
//     // Flag Deteksi Ruangan Khusus
//     $isGizi = \Illuminate\Support\Str::contains(strtolower($ruangName), 'gizi');
//     $isMerak = \Illuminate\Support\Str::contains(strtolower($ruangName), 'merak');

//     foreach ($period as $dt) {
//         $dStr = $dt->format('Y-m-d');
        
//         // --- A. LOGIKA RUANGAN NON-SHIFT (Reguler & Jumat) ---
//         if ($kategoriRuangan === 'non_shift') {
            
//             // 1. Logika Weekend (Sabtu & Minggu) -> Tampilkan LIBUR
//             if ($dt->isWeekend()) {
//                 $events[] = [
//                     'title' => 'LIBUR',
//                     'start' => $dStr,
//                     'color' => '#6c757d', // Warna Abu-abu
//                     'extendedProps' => [
//                         'jam' => 'Sabtu/Minggu', 
//                         'ruang' => $ruangName, 
//                         'type' => 'jadwal'
//                     ]
//                 ];
//                 continue; // Lanjut ke hari berikutnya
//             }

//                  // 2. Logika Hari Kerja (Senin - Jumat)
//             $isJumat = $dt->dayOfWeekIso == 5;
// // --- A. LOGIKA RUANGAN NON-SHIFT (Reguler & Jumat) ---
// if ($kategoriRuangan === 'non_shift') {
    
//     // 1. Logika Weekend (Sabtu & Minggu) tetap LIBUR
//     if ($dt->isWeekend()) {
//         $events[] = [
//             'title' => 'LIBUR',
//             'start' => $dStr,
//             'color' => '#6c757d',
//             'extendedProps' => [
//                 'jam' => 'Sabtu/Minggu', 
//                 'ruang' => $ruangName, 
//                 'type' => 'jadwal'
//             ]
//         ];
//         continue;
//     }

//     // 2. Logika Jam Kerja Berdasarkan Hari (Senin-Kamis vs Jumat)
//     $dayOfWeek = $dt->dayOfWeekIso; // 1 (Senin) s/d 7 (Minggu)

//     if ($dayOfWeek == 5) {
//         // HARI JUMAT
//         $jam = '07:00 - 14:30';
//         $title = 'Jumat';
//     } else {
//         // SENIN - KAMIS (Reguler)
//         $jam = '07:15 - 15:30'; // Sudah diubah ke 15:00 sesuai permintaan
//         $title = 'Reguler';
//     }
    
//     $events[] = [
//         'title' => $title,
//         'start' => $dStr,
//         'color' => '#7c1316',
//         'extendedProps' => [
//             'jam' => $jam, 
//             'ruang' => $ruangName, 
//             'type' => 'jadwal'
//         ]
//     ];
    
// }

//         } 
        
//         // --- B. LOGIKA RUANGAN SHIFT (Manual Input Admin) ---
//         else {
//             // Hanya tampil jika Admin sudah mengisi di tabel shift_schedules
//             if (isset($manualShifts[$dStr])) {
//                 $shift = $manualShifts[$dStr];
//                 $type = $shift->shift_type;
//                 $jamShift = '';

//                 // Logika Jam Berdasarkan Ruangan & Tipe Shift
//                 if ($isGizi) {
//                     // Jam Khusus Instalasi Gizi
//                     if ($type == 'Pagi') $jamShift = '04:30 - 12:40';
//                     elseif ($type == 'Siang') $jamShift = '11:20 - 19:30';
//                     elseif ($type == 'Reguler') $jamShift = '07:15 - 15:25';
//                     else $jamShift = 'Libur Shift';
//                 } else {
//                     // Jam Standar Ruangan Lain
//                     if ($type == 'Pagi') $jamShift = '07:00 - 14:00';
//                     elseif ($type == 'Siang') $jamShift = '14:00 - 21:00';
//                     elseif ($type == 'Malam') {
//                         $jamShift = $isMerak ? '20:00 - 07:00' : '21:00 - 07:00';
//                     } else $jamShift = 'Libur Shift';
//                 }

//                 $events[] = [
//                     'title' => ucfirst($type),
//                     'start' => $dStr,
//                     'color' => ($type == 'Libur' ? '#6c757d' : '#7c1316'), // Biru untuk Shift
//                     'extendedProps' => [
//                         'jam' => ($type == 'Libur' ? 'Istirahat' : $jamShift), 
//                         'ruang' => $ruangName, 
//                         'type' => 'jadwal'
//                     ]
//                 ];
//             }
//         }
//     }
// }
// ==========================================================
// BUILD CALENDAR EVENTS (LOGIKA DINAMIS DARI DATABASE)
// ==========================================================
        // Kalender: satu sumber dari model (identik dgn dashboard mahasiswa)
        $events = $mahasiswa->kalenderEvents();

        return view('mahasiswa.show', compact(
            'mahasiswa', 'tglMulai', 'tglAkhir', 'statusJadwal', 'events'
        ));
    }
    
public function resetDevice($id)
{
    // 1. Cari mahasiswanya
    $mahasiswa = \App\Models\Mahasiswa::findOrFail($id);

    // 2. Cari usernya secara manual menggunakan user_id yang ada di tabel mahasiswa
    $user = \App\Models\User::find($mahasiswa->user_id);

    if ($user) {
        // 3. Set device_id jadi null dan simpan
        $user->device_id = null;
        $user->save();

        return back()->with('success', 'Device ID berhasil di-reset!');
    }

    return back()->with('error', 'Akun User tidak ditemukan untuk mahasiswa ini.');
}

public function resetEdit($id)
{
    // 1. Cari mahasiswanya
    $mahasiswa = \App\Models\Mahasiswa::findOrFail($id);

    // 2. Langsung ubah nilai is_edited milik mahasiswa tersebut
    $mahasiswa->is_edited = 0; // Ubah ke 0 (karena 1 berarti sedang diedit)
    
    // 3. Simpan perubahan ke database
    $mahasiswa->save();

    return back()->with('success', 'Akses Edit berhasil di-buka (di-reset)!');
}
    /**
     * Import Excel Logic
     */
    public function importExcel(Request $request)
    {
        // Alias untuk method private di bawah agar konsisten dengan route
        return $this->importMahasiswa($request);
    }

    private function importMahasiswa(Request $request)
    {
        try {
            $rows = json_decode($request->data, true);
            $processed = 0;
            $errors = [];
            $createdCredentials = []; // collect created user credentials for admin

            foreach ($rows as $i => $row) {
                $name = $row['Nama'] ?? $row['nama'] ?? null;
                $univName = $row['Universitas'] ?? null;
                $ruanganName = $row['Ruangan'] ?? null;
                $status = isset($row['Status']) ? strtolower($row['Status']) : 'aktif';
                $tanggalMulai = $row['Tanggal Mulai'] ?? null;
                $tanggalBerakhir = $row['Tanggal Berakhir'] ?? null;

                // Validasi Dasar
                if (empty($name)) {
                    $errors[] = "Baris " . ($i + 2) . ": nama kosong";
                    continue;
                }
                if (empty($tanggalMulai) || empty($tanggalBerakhir)) {
                    $errors[] = "Baris " . ($i + 2) . ": tanggal tidak lengkap";
                    continue;
                }

                // 1. Cari ID Ruangan
                $ruanganId = null;
                $nmRuangan = null;
                if ($ruanganName) {
                    $ruanganDb = Ruangan::where('nm_ruangan', 'like', '%' . $ruanganName . '%')->first();
                    if ($ruanganDb) {
                        $ruanganId = $ruanganDb->id;
                        $nmRuangan = $ruanganDb->nm_ruangan;
                    } else {
                        $nmRuangan = $ruanganName; // Simpan string jika tidak ketemu (opsional)
                    }
                }

                // 2. Cari ID MOU (Universitas)
                $mouId = null;
                if ($univName) {
                    $mouDb = Mou::where('nama_instansi', 'like', '%' . $univName . '%')
                        ->orWhere('nama_universitas', 'like', '%' . $univName . '%')
                        ->first();
                    if ($mouDb) {
                        $mouId = $mouDb->id;
                    }
                }

                // Data Preparation
                $dataToSave = [
                    'nm_mahasiswa' => $name,
                    'mou_id' => $mouId, // Pakai ID Relasi
                    'prodi' => $row['Prodi'] ?? null,
                    'no_hp' => $row['No HP'] ?? $row['no_hp'] ?? null,
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_berakhir' => $tanggalBerakhir,
                    'status' => in_array($status, ['aktif', 'nonaktif']) ? $status : 'aktif',
                    'ruangan_id' => $ruanganId,
                    'nm_ruangan' => $nmRuangan,
                ];

                // 3. Cek Data Lama (Untuk Update) atau Buat Baru
                // Kita cari berdasarkan nama & mou_id agar spesifik
            // 3. Cek Data Lama (Untuk Update) atau Buat Baru
                // Kita cari berdasarkan nama & mou_id agar spesifik
                $mahasiswa = Mahasiswa::where('nm_mahasiswa', $name)
                    ->when($mouId, function ($q) use ($mouId) {
                        return $q->where('mou_id', $mouId);
                    })
                    ->where('status', 'aktif') // KUNCI PERBAIKAN: Hanya timpa data jika status magangnya MASIH AKTIF
                    ->first();
                // Jika statusnya sudah nonaktif (lulus), sistem akan otomatis menganggapnya mahasiswa baru dan membuatkan row/periode baru!

                $today = now()->toDateString();

                // Mahasiswa yang sama tapi tanggal mulai SETELAH periode aktifnya berakhir = periode baru (jangan ditimpa)
                if ($mahasiswa && $this->periodeBaru($mahasiswa, $tanggalMulai)) {
                    $this->buatPeriodeBaru($mahasiswa, $dataToSave);
                    $processed++;
                    continue;
                }

                if ($mahasiswa) {
                    // === UPDATE LOGIC (Cek Pindah Ruangan) ===
                    $oldRuanganId = $mahasiswa->ruangan_id;

                    if ($ruanganId && $ruanganId != $oldRuanganId) {
                        // Kembalikan kuota ruangan lama
                        if ($oldRuanganId) {
                            $oldSnap = RuanganKetersediaan::firstOrCreate(
                                ['ruangan_id' => $oldRuanganId, 'tanggal' => $today],
                                ['tersedia' => 0]
                            );
                            $oldSnap->increment('tersedia');
                        }

                        // Kurangi kuota ruangan baru
                        $newRuangan = Ruangan::find($ruanganId);
                        $terisi = Mahasiswa::where('ruangan_id', $ruanganId)->count();
                        $tersedia = $newRuangan->kuota_ruangan - $terisi;

                        if ($tersedia <= 0) {
                            $errors[] = "Baris " . ($i + 2) . ": Update gagal, ruangan $ruanganName penuh.";
                            continue;
                        }

                        $newSnap = RuanganKetersediaan::firstOrCreate(
                            ['ruangan_id' => $ruanganId, 'tanggal' => $today],
                            ['tersedia' => $tersedia]
                        );

                        if (!$newSnap->wasRecentlyCreated) {
                            $newSnap->decrement('tersedia');
                        }
                    }
                    $mahasiswa->update($dataToSave);
                } else {
                    // === CREATE LOGIC ===
                    if ($ruanganId) {
                        $ruangan = Ruangan::find($ruanganId);
                        $terisi = Mahasiswa::where('ruangan_id', $ruanganId)->count();
                        $tersedia = $ruangan->kuota_ruangan - $terisi;

                        if ($tersedia <= 0) {
                            $errors[] = "Baris " . ($i + 2) . ": Ruangan $ruanganName penuh.";
                            continue;
                        }

                        $snapshot = RuanganKetersediaan::firstOrCreate(
                            ['ruangan_id' => $ruanganId, 'tanggal' => $today],
                            ['tersedia' => $tersedia]
                        );

                        if (!$snapshot->wasRecentlyCreated) {
                            $snapshot->decrement('tersedia');
                        }
                    }
                    // Create a User account for the mahasiswa when importing
                    $createdUser = $this->createUserForMahasiswa($name, $row['No HP'] ?? $row['no_hp'] ?? null);
                    $dataToSave['user_id'] = $createdUser->id;
                    Mahasiswa::create($dataToSave);

                    // Record credentials to return to admin
                    $createdCredentials[] = [
                        'nama' => $createdUser->name,
                        'email' => $createdUser->email,
                        'password' => $createdUser->plain_password,
                    ];
                }
                $processed++;
            }

            return response()->json([
                'success' => true,
                'message' => "Berhasil memproses $processed data.",
                'errors' => $errors,
                'created' => $createdCredentials,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
/**
     * Helper: Pesan Validasi Bahasa Indonesia
     */
    private function getValidationMessages()
    {
        return [
            // --- 1. SOLUSI UTAMA (Target Spesifik) ---
            // Ini akan menimpa error 'validation.max.file' khusus untuk field foto
            'foto.max'   => 'Ukuran Pas Foto terlalu besar. Maksimal 2MB (2048 KB).',
            'foto.image' => 'File yang diupload harus berupa gambar.',
            'foto.mimes' => 'Format foto harus: jpg, jpeg, atau png.',

            // --- 2. Pesan Error Umum ---
            'required'       => ':attribute wajib diisi.',
            'string'         => ':attribute harus berupa teks.',
            'date'           => 'Format tanggal tidak valid.',
            'numeric'        => ':attribute harus berupa angka.',
            'exists'         => 'Data :attribute tidak ditemukan di sistem.',
            'in'             => 'Pilihan :attribute tidak valid.',
            
            // Error Tanggal
            'after'          => 'Tanggal selesai harus setelah tanggal mulai.',
            'after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',

            // --- 3. Ganti Nama Kolom Jadi Enak Dibaca ---
            'attributes' => [
                'nm_mahasiswa'     => 'Nama Lengkap',
                'tipe_mahasiswa'   => 'Tipe Mahasiswa',
                'no_hp'            => 'Nomor WhatsApp',
                'mou_id'           => 'Instansi / Universitas',
                'prodi'            => 'Program Studi',
                'tanggal_mulai'    => 'Tanggal Mulai',
                'tanggal_berakhir' => 'Tanggal Berakhir',
                'foto'             => 'Pas Foto',
                'ruangan_id'       => 'Ruangan',
                'weekend_aktif'    => 'Opsi Weekend',
            ],
        ];
    }

private function storeSingleMahasiswa(Request $request)
{
    $user = auth()->user();
    $mahasiswaLamaDinonaktifkan = null; // dinonaktifkan setelah validasi, di dalam transaksi

    // =====================================================================
    // 1. PENCEGAHAN DUPLIKAT UNTUK USER BIASA (MAHASISWA)
    // =====================================================================
    if ($user && $user->role !== 'admin') {
        $mahasiswaLama = Mahasiswa::where('user_id', $user->id)->latest()->first();
        $pengajuanTerbaru = \App\Models\Pengajuan::where('user_id', $user->id)
                                ->where('jenis', 'magang')
                                ->latest()
                                ->first();

        // Jika user punya data magang yang masih "aktif" di database
        if ($mahasiswaLama && $mahasiswaLama->status === 'aktif') {
            
            // Pengecekan: Apakah user punya pengajuan magang BARU yang sudah di-approve admin?
            $isPengajuanBaru = ($pengajuanTerbaru && 
                                $pengajuanTerbaru->status === 'approved' && 
                                $mahasiswaLama->created_at < $pengajuanTerbaru->created_at);

            if ($isPengajuanBaru) {
                // Jika YA (Berhak bikin baru), status mahasiswa lama dimatikan nanti
                // (setelah validasi lolos, di dalam transaksi) agar tidak bentrok
                $mahasiswaLamaDinonaktifkan = $mahasiswaLama;
            } else {
                // Jika BUKAN dari pengajuan baru, blokir dan lempar kembali ke dashboard
                return redirect()->route('dashboard')
                    ->withErrors(['Akses ditolak: Anda masih memiliki periode magang yang sedang berjalan.']);
            }
        }
    }

    // =====================================================================
    // 2. VALIDASI INPUT
    // =====================================================================
    $data = $request->validate([
        'nm_mahasiswa'     => 'required|string|max:255',
        'email'            => 'nullable|email|unique:users,email', 
        'prodi'            => 'nullable|string|max:255',
        'mou_id'           => 'required|exists:mous,id',
        'booking_id'       => ($user && $user->role !== 'admin') ? 'required|integer' : 'nullable',
        'tanggal_mulai'    => ($user && $user->role !== 'admin') ? 'nullable' : 'required|date',
        'tanggal_berakhir' => ($user && $user->role !== 'admin') ? 'nullable' : 'required|date|after_or_equal:tanggal_mulai',
        'weekend_aktif'    => 'nullable|boolean',
        'tipe_mahasiswa'   => 'required|in:magang,pkl',
        'no_hp'            => 'nullable|string|max:20',
        'ruangan_id'       => 'nullable|exists:ruangans,id',
        'foto'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048', 
        'kompetensi'       => 'nullable|array',
        'kompetensi.*'     => 'nullable|string|max:255',
    ], $this->getValidationMessages());

    // --- PENDAFTARAN SESUAI BOOKING (mahasiswa) ---
    // Periode, prodi, ruangan pertama & poin penilaian mengikuti booking instansi yang dipilih.
    $bookingDipilih = null;
    if ($user && $user->role !== 'admin') {
        $bookingDipilih = \App\Models\BookingRuangan::where('id', $data['booking_id'])
            ->where('mou_id', $data['mou_id'])->where('status', 'approved')
            ->whereDate('tanggal_selesai', '>=', now()->toDateString())->first();
        if (!$bookingDipilih) {
            $namaIns = optional(Mou::find($data['mou_id']))->nama_instansi ?? 'instansi yang dipilih';
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_id' => "Booking yang dipilih bukan milik {$namaIns}, belum disetujui, atau sudah berakhir. Pilih booking dari instansi Anda.",
            ]);
        }
        // Ruangan/booking harus sesuai prodi yang dipilih mahasiswa
        if (!$bookingDipilih->cocokProdi($data['prodi'] ?? '')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_id' => 'Booking yang dipilih untuk prodi ' . ($bookingDipilih->prodi ?: $bookingDipilih->jenjang)
                    . ', tidak sesuai prodi Anda (' . ($data['prodi'] ?? '-') . '). Pilih booking untuk prodi Anda.',
            ]);
        }
        // Kursi sudah dipesan saat daftar akun -> wajib booking yang sama (ganti ruangan lewat kampus)
        $reservasi = $this->reservasiBooking($user->id);
        if ($reservasi && (int) $reservasi->booking_ruangan_id !== (int) $bookingDipilih->id) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_id' => 'Ruangan Anda sudah dipesan saat daftar akun (' . optional($reservasi->booking->ruangan)->nm_ruangan . '). Untuk mengganti, minta kampus Anda menghapus pesanan itu dulu.',
            ]);
        }
        $data['tanggal_mulai'] = $bookingDipilih->tanggal_mulai->toDateString();
        $data['tanggal_berakhir'] = $bookingDipilih->tanggal_selesai->toDateString();
        $data['ruangan_id'] = null; // kuota dipegang booking; penempatan dibuat dari booking di bawah
        $data['kompetensi_dimiliki_json'] = $bookingDipilih->kompetensi_dimiliki_json ?: [];
        $data['poin_penilaian_json'] = $bookingDipilih->poin_penilaian_json ?: null;
    }
    unset($data['booking_id']);

    // --- LOGIKA KOMPETENSI ---
    if ($request->has('kompetensi')) {
        $kompetensiBersih = array_filter($request->kompetensi);
        $data['kompetensi_json'] = array_values($kompetensiBersih);
    } else {
        $data['kompetensi_json'] = [];
    }
    unset($data['kompetensi']);

    // =====================================================================
    // 3. LOGIC USER & PEMBUATAN AKUN (ADMIN)
    // =====================================================================
    if ($user && $user->role === 'admin') {
        $createdUser = $this->createUserForMahasiswa(
            $data['nm_mahasiswa'], 
            $data['no_hp'],
            $request->email
        );
        $data['user_id'] = $createdUser->id;
        
        session()->flash('created_mahasiswa_credentials', [
            'name' => $createdUser->name, 
            'email' => $createdUser->email, 
            'password' => $createdUser->plain_password,
        ]);
    } else {
        $data['user_id'] = $user->id;
    }

    // --- UPLOAD FOTO ---
    if ($request->hasFile('foto')) {
        $file = $request->file('foto');
        $nama_file = time() . '_' . $file->hashName(); // nama acak + ekstensi dari isi file
        $file->move(public_path('uploads/pas_foto'), $nama_file);
        $data['foto_path'] = 'uploads/pas_foto/' . $nama_file;
    }

    // PASTIKAN UNSET FOTO TETAP ADA DI SINI
    unset($data['foto']);

    unset($data['email']);

    try {
    $reservasi = $reservasi ?? null;
    DB::transaction(function () use (&$data, $mahasiswaLamaDinonaktifkan, $bookingDipilih, $reservasi) {
    // Kunci booking & cek kuota peserta (cegah dua mahasiswa merebut slot terakhir bersamaan)
    if ($bookingDipilih) {
        $bk = \App\Models\BookingRuangan::whereKey($bookingDipilih->id)->lockForUpdate()->first();
        // Kursi yang sudah dipesan saat daftar akun sudah terhitung di kuota
        if (!$bk || (!$reservasi && $bk->pesertas()->count() >= (int) $bk->jumlah_peserta)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_id' => 'Kuota booking yang dipilih sudah penuh. Pilih booking lain atau hubungi kampus Anda.',
            ]);
        }
    }
    // Nonaktifkan periode lama di dalam transaksi (rollback bila kuota penuh / gagal simpan)
    if ($mahasiswaLamaDinonaktifkan) {
        $mahasiswaLamaDinonaktifkan->update(['status' => 'nonaktif']);
    }

    // --- LOGIC KUOTA RUANGAN ---
    if (!empty($data['ruangan_id'])) {
        $ruangan = Ruangan::find($data['ruangan_id']);
        if ($ruangan) {
            $terisi = Mahasiswa::where('ruangan_id', $ruangan->id)->where('status', 'aktif')->count();
            $tersedia = $ruangan->kuota_ruangan - $terisi;

            if ($tersedia <= 0) {
                // Lempar exception agar transaksi di-rollback (status lama tetap aktif)
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'ruangan_id' => 'Mohon maaf, kuota ruangan penuh.',
                ]);
            }

            $today = now()->toDateString();
            $snapshot = RuanganKetersediaan::firstOrCreate(
                ['ruangan_id' => $ruangan->id, 'tanggal' => $today],
                ['tersedia' => $ruangan->kuota_ruangan]
            );
            
            if (!$snapshot->wasRecentlyCreated) {
                $snapshot->decrement('tersedia');
            } else {
                $snapshot->update(['tersedia' => max(0, $tersedia - 1)]);
            }

            $data['nm_ruangan'] = $ruangan->nm_ruangan;
        }
    } else {
        $data['ruangan_id'] = null;
        $data['nm_ruangan'] = null;
    }

    // --- CREATE DATA MAHASISWA ---
    $mhsBaru = Mahasiswa::create($data);

    if ($bookingDipilih) {
        if ($bookingDipilih->ruangan_id) {
            RoomSequence::create([
                'mahasiswa_id' => $mhsBaru->id,
                'ruangan_id'   => $bookingDipilih->ruangan_id,
                'stase'        => $bookingDipilih->stase,
                'start_date'   => $bookingDipilih->tanggal_mulai,
                'end_date'     => $bookingDipilih->akhir_ruangan,
            ]);
        }
        if ($reservasi) {
            $reservasi->update([
                'nama'           => $mhsBaru->nm_mahasiswa,
                'prodi'          => $mhsBaru->prodi,
                'tipe_mahasiswa' => in_array($mhsBaru->tipe_mahasiswa, ['magang', 'pkl']) ? $mhsBaru->tipe_mahasiswa : 'magang',
                'weekend_aktif'  => (bool) $mhsBaru->weekend_aktif,
                'no_hp'          => $mhsBaru->no_hp,
                'foto_path'      => $mhsBaru->foto_path,
                'catatan_admin'  => 'Mendaftar sendiri sesuai booking.',
                'mahasiswa_id'   => $mhsBaru->id,
            ]);
        } else {
            \App\Support\PesertaBooking::tautkan($mhsBaru->fresh('user'), $bookingDipilih, 'Mendaftar sendiri sesuai booking.');
        }
    }
    });
    } catch (\Throwable $e) {
        // Gagal simpan (mis. kuota penuh): batalkan akun & foto yang sudah terlanjur dibuat
        if (isset($createdUser) && $createdUser) {
            $createdUser->delete();
            session()->forget('created_mahasiswa_credentials');
        }
        if (!empty($data['foto_path']) && file_exists(public_path($data['foto_path']))) {
            @unlink(public_path($data['foto_path']));
        }
        throw $e;
    }

    if ($user->role === 'admin') {
        return redirect()->route('mahasiswa.index')->with('success', 'Mahasiswa berhasil dibuat!');
    }

    return redirect()->route('mahasiswa.dashboard')->with('success', 'Biodata berhasil disimpan!');
}
    public function edit($id)
    {
        $mahasiswa = Mahasiswa::findOrFail($id);
        // Non-admin hanya boleh mengedit data miliknya sendiri
        if (auth()->user()->role !== 'admin' && (int) $mahasiswa->user_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak berhak mengubah data ini.');
        }
        $ruangans = Ruangan::all();
        $mous = Mou::orderBy('nama_instansi', 'asc')->get(); // Data untuk dropdown (kolom baru)
        return view('mahasiswa.edit', compact('mahasiswa', 'ruangans', 'mous'));
    }

// =========================================================================
    // 2. UPDATE (PROSES SIMPAN, LOGIC RUANGAN, & KUNCI AKUN)
    // =========================================================================
    public function update(Request $request, $id)
    {
        $fotoLamaUntukDihapus = null; // dihapus setelah transaksi DB sukses

        $response = DB::transaction(function () use ($request, $id, &$fotoLamaUntukDihapus) {
            // A. AMBIL DATA & CEK SECURITY
            $mahasiswa = Mahasiswa::findOrFail($id);
            $user = Auth::user();
            $account = $mahasiswa->user; // Ambil data user terkait

            // Non-admin hanya boleh mengubah data miliknya sendiri
            if ($user->role !== 'admin' && (int) $mahasiswa->user_id !== (int) $user->id) {
                abort(403, 'Anda tidak berhak mengubah data ini.');
            }

            // [SECURITY CHECK] 1x Edit Limit untuk User Biasa
            if ($user->role !== 'admin' && $mahasiswa->is_edited == 1) {
                return redirect()->route('dashboard')
                    ->with('error', 'Akses Ditolak: Profil Anda sudah terkunci (Hanya bisa edit 1 kali).');
            }

            // B. VALIDASI INPUT
            $data = $request->validate([
                'nm_mahasiswa'     => 'required|string|max:255',
                'prodi'            => 'nullable|string|max:255',
                'email'            => 'nullable|email|unique:users,email,' . ($account ? $account->id : 'NULL'),
                'mou_id'           => 'nullable|exists:mous,id',
                'tanggal_mulai'    => 'nullable|date',
                'tanggal_berakhir' => 'nullable|date|after_or_equal:tanggal_mulai',
                'weekend_aktif'    => 'nullable|boolean',
                'no_hp'            => 'nullable|string|max:20',
                'status'           => 'nullable|in:aktif,nonaktif', 
                'ruangan_id'       => 'nullable|exists:ruangans,id',
                'foto'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'kompetensi'       => 'nullable|array',
                'kompetensi.*'     => 'nullable|string|max:255',
            ], $this->getValidationMessages());

            // Pertahankan nilai lama jika input tidak terkirim dari form (misal field di-disable)
            $data['status'] = $data['status'] ?? $mahasiswa->status;
            $data['tanggal_mulai'] = $data['tanggal_mulai'] ?? $mahasiswa->tanggal_mulai;
            $data['tanggal_berakhir'] = $data['tanggal_berakhir'] ?? $mahasiswa->tanggal_berakhir;

            // Non-admin tidak boleh mengubah status, periode, dan ruangan (pakai nilai lama)
            if ($user->role !== 'admin') {
                $data['status'] = $mahasiswa->status;
                $data['tanggal_mulai'] = $mahasiswa->tanggal_mulai;
                $data['tanggal_berakhir'] = $mahasiswa->tanggal_berakhir;
                $data['ruangan_id'] = $mahasiswa->ruangan_id;
            }

            // C. FORMATTING DATA
            $data['nm_mahasiswa'] = strtoupper($data['nm_mahasiswa']);
            if (!empty($data['prodi'])) {
                $data['prodi'] = strtoupper($data['prodi']);
            }
            $data['weekend_aktif'] = $request->boolean('weekend_aktif');

            // UPDATE DATA USER (Email & Nama)
            if ($account) {
                $account->update([
                    'email' => $data['email'] ?? $account->email,
                    'name'  => $data['nm_mahasiswa'],
                ]);
            }
            unset($data['email']); // Hapus email dari array data tabel mahasiswa

            // D. HANDLE UPLOAD FOTO
            if ($request->hasFile('foto')) {
                // Foto lama baru dihapus setelah update DB berhasil (lihat akhir method)
                if ($mahasiswa->foto_path) {
                    $fotoLamaUntukDihapus = $mahasiswa->foto_path;
                }
                $file = $request->file('foto');
                $nama_file = time() . '_' . $file->hashName(); // nama acak + ekstensi dari isi file
                $file->move(public_path('uploads/pas_foto'), $nama_file);
                $data['foto_path'] = 'uploads/pas_foto/' . $nama_file;
            }
            
            // Hapus atribut foto objek agar tidak error saat update query DB
            unset($data['foto']);

            // E. LOGIC MANAJEMEN RUANGAN (KUOTA)
            $oldRuanganId = $mahasiswa->ruangan_id;
            $newRuanganId = $data['ruangan_id'] ?? null;
            $today = now()->toDateString();

            // SKENARIO 1: Mahasiswa dinonaktifkan (Keluar dari ruangan)
            if ($mahasiswa->status === 'aktif' && $data['status'] === 'nonaktif' && $oldRuanganId) {
                $oldRoom = Ruangan::find($oldRuanganId);
                if ($oldRoom) {
                    $snap = RuanganKetersediaan::firstOrCreate(
                        ['ruangan_id' => $oldRoom->id, 'tanggal' => $today],
                        ['tersedia' => $oldRoom->kuota_ruangan]
                    );
                    $snap->increment('tersedia');
                }
                $data['ruangan_id'] = null;
                $data['nm_ruangan'] = null;
            }
            // SKENARIO 2: Pindah Ruangan
            elseif ($newRuanganId && $newRuanganId != $oldRuanganId) {
                // Kembalikan kuota ruangan lama
                if ($oldRuanganId) {
                    $oldRoom = Ruangan::find($oldRuanganId);
                    if ($oldRoom) {
                        $snapOld = RuanganKetersediaan::firstOrCreate(
                            ['ruangan_id' => $oldRoom->id, 'tanggal' => $today],
                            ['tersedia' => $oldRoom->kuota_ruangan]
                        );
                        $snapOld->increment('tersedia');
                    }
                }

                // Cek ketersediaan kuota ruangan baru
                $newRoom = Ruangan::findOrFail($newRuanganId);
                $terisi = Mahasiswa::where('ruangan_id', $newRoom->id)->where('status', 'aktif')->count();
                $tersedia = $newRoom->kuota_ruangan - $terisi;

                if ($tersedia <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'ruangan_id' => "Ruangan {$newRoom->nm_ruangan} penuh."
                    ]);
                }

                // Kurangi kuota ruangan baru
                $snapNew = RuanganKetersediaan::firstOrCreate(
                    ['ruangan_id' => $newRoom->id, 'tanggal' => $today],
                    ['tersedia' => $tersedia]
                );
                if (!$snapNew->wasRecentlyCreated) {
                    $snapNew->decrement('tersedia');
                } else {
                    $snapNew->update(['tersedia' => $tersedia - 1]);
                }

                $data['nm_ruangan'] = $newRoom->nm_ruangan;
            }
            // SKENARIO 3: Batal Pilih Ruangan (Dikosongkan)
            elseif (!$newRuanganId && $oldRuanganId) {
                $oldRoom = Ruangan::find($oldRuanganId);
                if ($oldRoom) {
                    $snap = RuanganKetersediaan::firstOrCreate(
                        ['ruangan_id' => $oldRoom->id, 'tanggal' => $today],
                        ['tersedia' => $oldRoom->kuota_ruangan]
                    );
                    $snap->increment('tersedia');
                }
                $data['nm_ruangan'] = null;
            }

            // HANDLE KOMPETENSI
            if ($request->has('kompetensi')) {
                $kompetensiBersih = array_filter($request->kompetensi);
                $data['kompetensi_json'] = array_values($kompetensiBersih);
            } else {
                $data['kompetensi_json'] = [];
            }
            unset($data['kompetensi']);

            // F0. Tanggal digeser melewati akhir periode -> buat periode baru (periode lama & sertifikatnya tetap ada)
            if ($this->periodeBaru($mahasiswa, $data['tanggal_mulai'] ?? null)) {
                $baru = $this->buatPeriodeBaru($mahasiswa, $data);
                $fotoLamaUntukDihapus = null; // periode lama masih memakai foto lamanya
                $pesan = 'Periode baru ' . Carbon::parse($baru->tanggal_mulai)->format('d/m/Y') . ' – ' . Carbon::parse($baru->tanggal_berakhir)->format('d/m/Y')
                    . ' dibuat sebagai data terpisah. Periode lama tetap tersimpan beserta absensi, nilai & sertifikatnya. Atur rolling periode baru di menu Rolling.';
                return $user->role === 'admin'
                    ? redirect()->route('mahasiswa.index')->with('success', $pesan)
                    : redirect()->route('mahasiswa.dashboard')->with('success', $pesan);
            }

            // F. UPDATE DATA UTAMA
            $mahasiswa->update($data);

            // G. KUNCI AKUN (Hanya untuk Mahasiswa / Non-Admin)
            if ($user->role !== 'admin') {
                $mahasiswa->is_edited = 1;
                $mahasiswa->save();
            }

            // H. REDIRECT
            if ($user->role === 'admin') {
                return redirect()->route('mahasiswa.index')->with('success', 'Data diperbarui.');
            } else {
                return redirect()->route('mahasiswa.dashboard')->with('success', 'Profil berhasil disimpan. Data Anda kini TERKUNCI.');
            }
        });

        // Transaksi sukses -> baru hapus file foto lama
        if ($fotoLamaUntukDihapus && File::exists(public_path($fotoLamaUntukDihapus))) {
            File::delete(public_path($fotoLamaUntukDihapus));
        }

        return $response;
    }
    /** Tanggal mulai baru jatuh SETELAH periode lama berakhir -> ini periode baru, bukan edit periode lama. */
    private function periodeBaru(Mahasiswa $lama, $tanggalMulaiBaru)
    {
        if (!$tanggalMulaiBaru || !$lama->tanggal_berakhir) return false;
        try {
            return Carbon::parse($tanggalMulaiBaru)->startOfDay()->gt(Carbon::parse($lama->tanggal_berakhir)->startOfDay());
        } catch (\Throwable $e) {
            return false;   // format tanggal tak dikenal: perlakukan seperti biasa
        }
    }

    /**
     * Buat record periode baru untuk akun yang sama (biodata disalin), periode lama tetap utuh & dinonaktifkan,
     * agar rolling, absensi, nilai & sertifikat tiap periode tidak tergabung.
     */
    private function buatPeriodeBaru(Mahasiswa $lama, array $data)
    {
        $baru = $lama->replicate(['share_token', 'nilai_karu', 'nilai_ruangan_json', 'nilai_evaluasi', 'evaluasi_at', 'created_at', 'updated_at']);
        $baru->fill($data);
        $baru->status = 'aktif';
        do {
            $token = (string) Str::uuid();
        } while (Mahasiswa::where('share_token', $token)->exists());
        $baru->share_token = $token;
        $baru->save();

        $lama->update(['status' => 'nonaktif']);
        return $baru;
    }

    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $mhs = Mahasiswa::findOrFail($id);

            // Hapus file foto fisik
            if ($mhs->foto_path && File::exists(public_path($mhs->foto_path))) {
                File::delete(public_path($mhs->foto_path));
            }

            // Kembalikan kuota ruangan
            if ($mhs->ruangan_id) {
                $ruangan = Ruangan::find($mhs->ruangan_id);
                if ($ruangan) {
                    $snap = RuanganKetersediaan::where('ruangan_id', $ruangan->id)
                        ->where('tanggal', now()->toDateString())
                        ->first();
                    if ($snap) $snap->increment('tersedia');
                }
            }

            $mhs->delete();
            return redirect()->route('mahasiswa.index')->with('success', 'Mahasiswa dihapus.');
        });
    }

    public function getRuanganInfo($id)
    {
        $ruangan = Ruangan::find($id);
        if (!$ruangan) return response()->json(['error' => 'Not Found'], 404);

        $terisi = Mahasiswa::where('ruangan_id', $ruangan->id)->count();
        $tersedia = max(0, $ruangan->kuota_ruangan - $terisi);

        return response()->json([
            'nm_ruangan' => $ruangan->nm_ruangan,
            'kuota_total' => $ruangan->kuota_ruangan,
            'tersedia' => $tersedia,
            'terisi' => $terisi,
        ]);
    }

    public function searchUniversitas(Request $request)
    {
        $search = $request->query('q', '');
        // Cari di tabel mous
        $universitas = Mou::where('nama_instansi', 'like', '%' . $search . '%')
            ->orWhere('nama_universitas', 'like', '%' . $search . '%')
            ->limit(10)
            ->get()
            ->map(function($m){ return $m->nama_instansi ?? $m->nama_universitas; });

        return response()->json($universitas);
    }

    public function copyLinks(Request $request)
    {
        $query = Mahasiswa::with('mou'); // Eager load

        // Filter relasi MOU
        if ($request->has('univ_asal') && !empty($request->univ_asal)) {
            $query->whereHas('mou', function ($q) use ($request) {
                $q->where('nama_instansi', 'like', '%' . $request->univ_asal . '%')
                  ->orWhere('nama_universitas', 'like', '%' . $request->univ_asal . '%');
            });
        }
        if ($request->has('ruangan_id') && !empty($request->ruangan_id)) {
            $query->where('ruangan_id', $request->ruangan_id);
        }
        if ($request->has('search') && !empty($request->search)) {
            $query->where('nm_mahasiswa', 'like', '%' . $request->search . '%');
        }

        $rows = $query->orderBy('created_at', 'desc')->get();

        $data = $rows->map(function ($m) {
            return [
                'nama' => $m->nm_mahasiswa,
                'link' => route('absensi.card', $m->share_token)
            ];
        });

        return response()->json($data);
    }

    // --- Sertifikat Logic ---
 public function showSertifikatSummary($id)
    {
        // 1. Ambil Data Lengkap (Termasuk relasi ke User dan Dispensasi)
        $mahasiswa = Mahasiswa::with([
            'absensis', 
            'shiftSchedules', 
            'roomSequences.ruangan', 
            'roomSequences.ruangan.roomShifts',
            'dispensasis',
            'user'
        ])->findOrFail($id);

        // 2. Data Orientasi (per periode/mahasiswa_id, bukan user_id -> orientasi reset tiap pengajuan)
        $orientasi = \App\Models\OrientasiResult::where('mahasiswa_id', $mahasiswa->id)->first();

        // 3. Setup Variabel Statistik Global
        $totalExpectedDays = 0; // Total Hari Kerja Keseluruhan
        $totalActualDays = 0;   // Masuk
        $totalIzin = 0;         // Dispen
        $totalAlpaDays = 0;     // Alfa

        if ($mahasiswa->tanggal_mulai && $mahasiswa->tanggal_berakhir) {
            $period = \Carbon\CarbonPeriod::create($mahasiswa->tanggal_mulai, $mahasiswa->tanggal_berakhir);
            
            // --- Indexing Shift ---
            $shiftMap = [];
            foreach ($mahasiswa->shiftSchedules as $shift) {
                $shiftMap[\Carbon\Carbon::parse($shift->tanggal)->format('Y-m-d')] = $shift->shift_type;
            }

            // --- Indexing Absen ---
            $absenIndexed = [];
            foreach($mahasiswa->absensis as $a) {
                if ($a->created_at && $a->type === 'masuk') {
                    $absenIndexed[\Carbon\Carbon::parse($a->created_at)->format('Y-m-d')] = $a; 
                }
            }

            // --- Indexing Dispen ---
            $dispenIndexed = [];
            foreach($mahasiswa->dispensasis->where('status', 'approved') as $d) {
                if ($d->tanggal_mulai && $d->tanggal_selesai) {
                    $dPeriod = \Carbon\CarbonPeriod::create($d->tanggal_mulai, $d->tanggal_selesai);
                    foreach($dPeriod as $dt) {
                        $dispenIndexed[$dt->format('Y-m-d')] = true;
                    }
                }
            }

            $today = now()->startOfDay();

            foreach ($period as $dateLoop) {
                $dateStr = $dateLoop->format('Y-m-d');
                
                // CEK STATUS LIBUR (Reguler / Shift)
                $shiftType = $shiftMap[$dateStr] ?? 'Reguler';
                $isHoliday = false;

                if (strtolower($shiftType) === 'libur') {
                    $isHoliday = true;
                } elseif ($shiftType === 'Reguler' && $dateLoop->isWeekend()) {
                    if (!$mahasiswa->weekend_aktif) {
                        $isHoliday = true;
                    }
                }

                // Tambah ke Target Total Keseluruhan (Jika Bukan Libur)
                if (!$isHoliday) {
                    $totalExpectedDays++;
                }

                $isDispen = isset($dispenIndexed[$dateStr]);
                $absen = $absenIndexed[$dateStr] ?? null;

                // Hitung performa AKTUAL HANYA untuk hari ini ke belakang
                if ($dateLoop->lte($today)) {
                    if ($absen) {
                        $totalActualDays++;
                    } elseif ($isHoliday) {
                        // Libur -> tidak masuk hitungan Alfa
                    } elseif ($isDispen) {
                        $totalIzin++;
                    } else {
                        $totalAlpaDays++;
                    }
                }
            }
        }
// ... (Kode sebelumnya) ...
        $instansiName = $mahasiswa->mou ? ($mahasiswa->mou->nama_instansi ?? $mahasiswa->mou->nama_universitas) : 'Umum';
        
        // 4. Persentase — SATU SUMBER dari model (bobot terlambat 90%, hari ini bukan alpha)
        $participationRate = round($mahasiswa->absensi_percentage);
        $participationRate = $participationRate > 100 ? 100 : $participationRate;

        // 5. Siapkan Data Nilai Ruangan
        $nilaiRuangan = is_string($mahasiswa->nilai_ruangan_json) 
            ? json_decode($mahasiswa->nilai_ruangan_json, true) 
            : ($mahasiswa->nilai_ruangan_json ?? []);

        return view('mahasiswa.sertifikat', compact(
            'mahasiswa',
            'totalExpectedDays',
            'totalActualDays',
            'totalIzin',
            'totalAlpaDays',
            'participationRate',
            'orientasi',
            'instansiName',
            'nilaiRuangan' // <-- Tambahkan variabel ini
        ));
    }
    public function updateNilaiRuangan(Request $request, $id)
    {
        $request->validate([
            'ruangan_id' => 'required',
            'nilai' => 'nullable|numeric|min:0|max:100',
        ]);

        $mahasiswa = Mahasiswa::findOrFail($id);
        
        // ruangan_id berisi kunci slot: "12" atau "12|KMB" (ruangan + stase)
        $kunci = (string) $request->ruangan_id;
        $slot = $mahasiswa->slotPenilaian()->firstWhere('kunci', $kunci);
        $kunciLama = $slot['kunci_baca'] ?? $kunci;
        $nilaiJson = $mahasiswa->petaNilaiRuangan();
        if ($kunciLama !== $kunci && array_key_exists($kunciLama, $nilaiJson)) {
            // Nilai lama tanpa stase dipindah ke kunci stase
            $nilaiJson[$kunci] = $nilaiJson[$kunciLama];
            unset($nilaiJson[$kunciLama]);
            $ev = $mahasiswa->petaNilaiEvaluasi();
            if (array_key_exists($kunciLama, $ev)) { $ev[$kunci] = $ev[$kunciLama]; unset($ev[$kunciLama]); $mahasiswa->nilai_evaluasi = $ev ?: null; }
        }

        // Cek apakah ini aksi RESET
        if ($request->has('reset_nilai') && $request->reset_nilai == '1') {
            unset($nilaiJson[$kunci]);
            $pesan = 'Nilai berhasil di-reset. Mahasiswa kini muncul kembali di dashboard ruangan.';
        } else {
            // Aksi SIMPAN / EDIT
            $nilaiJson[$kunci] = $request->nilai;
            $pesan = 'Nilai ruangan berhasil diperbarui.';
        }

        // Simpan kembali ke database
        $mahasiswa->nilai_ruangan_json = $nilaiJson;
        $mahasiswa->save();

        return back()->with('success', $pesan);
    }
/** Rekap rolling ruangan per mahasiswa: ringkas (1 baris, ruangan digabung) atau rinci (1 baris per rolling). */
public function rekapRolling(Request $request)
{
    $mode = $request->input('mode') === 'rinci' ? 'rinci' : 'ringkas';
    $status = $request->input('status', 'aktif');
    $q = trim((string) $request->input('q', ''));

    $mahasiswas = Mahasiswa::with(['user.mou', 'mou', 'ruangan', 'roomSequences' => function ($s) {
            $s->orderBy('start_date')->with('ruangan:id,nm_ruangan');
        }])
        ->when($status !== 'semua', fn ($w) => $w->where('status', $status))
        ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nm_mahasiswa', 'like', "%$q%")->orWhere('prodi', 'like', "%$q%")))
        ->when($request->filled('mou_id'), fn ($w) => $w->where('mou_id', $request->mou_id))
        ->when($request->filled('ruangan_id'), fn ($w) => $w->where(function ($x) use ($request) {
            $x->where('ruangan_id', $request->ruangan_id)
              ->orWhereHas('roomSequences', fn ($s) => $s->where('ruangan_id', $request->ruangan_id));
        }))
        // periode magang beririsan dengan rentang filter
        ->when($request->filled('dari'), fn ($w) => $w->whereDate('tanggal_berakhir', '>=', $request->dari))
        ->when($request->filled('sampai'), fn ($w) => $w->whereDate('tanggal_mulai', '<=', $request->sampai))
        ->orderBy('nm_mahasiswa')
        ->get();

    $data = $mahasiswas->map(function ($m) {
        $mou = optional($m->user)->mou ?? $m->mou;
        $rolling = $m->roomSequences->map(fn ($s) => [
            'ruangan' => optional($s->ruangan)->nm_ruangan ?? '-',
            'mulai'   => $s->start_date ? Carbon::parse($s->start_date) : null,
            'selesai' => $s->end_date ? Carbon::parse($s->end_date) : null,
        ])->values();
        // Belum ada rolling: pakai ruangan & periode di data mahasiswa
        if ($rolling->isEmpty() && $m->ruangan) {
            $rolling = collect([[
                'ruangan' => $m->ruangan->nm_ruangan,
                'mulai'   => $m->tanggal_mulai ? Carbon::parse($m->tanggal_mulai) : null,
                'selesai' => $m->tanggal_berakhir ? Carbon::parse($m->tanggal_berakhir) : null,
            ]]);
        }
        return [
            'nama'    => $m->nm_mahasiswa,
            'univ'    => $mou ? ($mou->nama_instansi ?: $mou->nama_universitas) : '-',
            'prodi'   => $m->prodi ?: '-',
            'mulai'   => $m->tanggal_mulai ? Carbon::parse($m->tanggal_mulai) : null,
            'selesai' => $m->tanggal_berakhir ? Carbon::parse($m->tanggal_berakhir) : null,
            'rolling' => $rolling,
        ];
    });

    $mous = Mou::select('id', 'nama_instansi', 'nama_universitas')->orderBy('nama_instansi')->get();
    $ruangans = Ruangan::select('id', 'nm_ruangan')->orderBy('nm_ruangan')->get();

    return view('mahasiswa.rekap_rolling', compact('data', 'mode', 'status', 'q', 'mous', 'ruangans'));
}

public function exportData(Request $request)
{
    // Gunakan query yang sama dengan index tapi tanpa paginate()
    $query = Mahasiswa::with(['user.mou', 'mou', 'ruangan']);

    // Terapkan Filter yang sama
    if ($request->search) {
        $query->where('nm_mahasiswa', 'like', '%' . $request->search . '%');
    }
    if ($request->univ_asal) {
        // univ_asal hanya accessor (dari MOU), bukan kolom
        $query->whereHas('mou', function ($m) use ($request) {
            $m->where('nama_universitas', $request->univ_asal)->orWhere('nama_instansi', $request->univ_asal);
        });
    }
    if ($request->ruangan_id) {
        $query->where('ruangan_id', $request->ruangan_id);
    }

    $mahasiswas = $query->get();

    // Transformasi data agar sesuai dengan tampilan kolom tabel
    $data = $mahasiswas->map(function ($m) {
        // Logika Universitas (Sesuai kolom tabel)
        $registeredMou = ($m->user && $m->user->mou) ? $m->user->mou : null;
        $mahasiswaMou = $m->mou ?? null;
        $displayMou = $registeredMou ?? $mahasiswaMou;
        $namaUniv = $displayMou ? ($displayMou->nama_instansi ?? $displayMou->nama_universitas ?? '-') : '-';

        return [
            'nama' => $m->nm_mahasiswa,
            'universitas' => $namaUniv,
            'prodi' => $m->prodi ?? '-',
            'ruangan' => $m->ruangan ? $m->ruangan->nm_ruangan : '-',
            'mulai' => $m->tanggal_mulai ?? '-',
            'berakhir' => $m->tanggal_berakhir ?? '-',
            'status' => $m->status,
        ];
    });

    return response()->json($data);
}
    private function calculateExpectedDays($mahasiswa)
    {
        $days = 0;
        if ($mahasiswa->tanggal_mulai && $mahasiswa->tanggal_berakhir) {
            $period = CarbonPeriod::create($mahasiswa->tanggal_mulai, $mahasiswa->tanggal_berakhir);
            foreach ($period as $date) {
                if ($mahasiswa->weekend_aktif || !$date->isWeekend()) {
                    $days++;
                }
            }
        }
        return $days;
    }


public function dashboard()
    {
        // 1. AMBIL DATA MAHASISWA & RELASI
      // Tambahkan latest() agar dashboard selalu menampilkan periode magang yang terbaru
        $mahasiswa = Mahasiswa::where('user_id', auth()->id())
            ->with(['mou', 'ruangan', 'absensis', 'roomSequences.ruangan', 'shiftSchedules'])
            ->latest()
            ->first();

        // Pengajuan magang sudah disetujui tapi data magang belum dibuat admin -> jangan 404 buta
        if (!$mahasiswa) {
            return redirect()->route('pengajuan.index')
                ->with('error', 'Data magang Anda belum dibuat oleh admin Diklat. Dashboard Magang akan tersedia setelah data magang diinput. Hubungi admin bila sudah lama.');
        }

        // 2. SETUP TANGGAL & JADWAL ROLLING
        $today = now()->toDateString();
        $tglMulai = $mahasiswa->tanggal_mulai;
        $tglAkhir = $mahasiswa->tanggal_berakhir;
        $jadwalRolling = null;

        // Cek Jadwal Rolling Aktif
        $jadwalAktif = $mahasiswa->roomSequences()
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();

        if ($jadwalAktif) {
            $tglMulai = $jadwalAktif->start_date;
            $tglAkhir = $jadwalAktif->end_date;
            $jadwalRolling = $jadwalAktif;
        }

        $startStr = \Carbon\Carbon::parse($tglMulai)->format('Y-m-d');
        $endStr   = \Carbon\Carbon::parse($tglAkhir)->format('Y-m-d');

        // 3. SIAPKAN DATA PENDUKUNG (SHIFT & IZIN)
        $shiftMap = $mahasiswa->shiftSchedules->pluck('shift_type', 'tanggal')->toArray();
        
        // Ambil Data Dispensasi (Approved) untuk perhitungan statistik
        $dispensasis = \App\Models\Dispensasi::where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'approved')->get();
            
        $izinDates = [];
        foreach ($dispensasis as $d) {
            $period = \Carbon\CarbonPeriod::create($d->tanggal_mulai, $d->tanggal_selesai);
            foreach ($period as $dt) {
                $izinDates[] = $dt->format('Y-m-d');
            }
        }

        // 4. HITUNG TARGET & REALISASI (LOOPING HARI)
        $targetTotal = 0;
        $targetBerjalan = 0;
        $calcEnd = ($today < $endStr) ? $today : $endStr;

        // A. Hitung Target Total
        $periodTotal = \Carbon\CarbonPeriod::create($startStr, $endStr);
        foreach ($periodTotal as $dt) {
            $dStr = $dt->format('Y-m-d');
            $shiftType = $shiftMap[$dStr] ?? null;
            if ($shiftType === 'Libur') continue;
            if (!$shiftType && !$mahasiswa->weekend_aktif && $dt->isWeekend()) continue;
            $targetTotal++;
        }

        // B. Hitung Target Berjalan (Sampai Hari Ini)
        if ($today >= $startStr) {
            $periodRunning = \Carbon\CarbonPeriod::create($startStr, $calcEnd);
            foreach ($periodRunning as $dt) {
                $dStr = $dt->format('Y-m-d');
                $shiftType = $shiftMap[$dStr] ?? null;
                if ($shiftType === 'Libur') continue;
                if (!$shiftType && !$mahasiswa->weekend_aktif && $dt->isWeekend()) continue;
                $targetBerjalan++;
            }
        }

        // C. Hitung Total Hadir (Fisik)
        $absensiMasuk = $mahasiswa->absensis->where('type', 'masuk');
        $totalHadirFisik = 0;
        $checkedDates = [];
        
        foreach ($absensiMasuk as $abs) {
            $tglAbsen = \Carbon\Carbon::parse($abs->created_at)->format('Y-m-d');
            if ($tglAbsen >= $startStr && $tglAbsen <= $endStr) {
                if (!in_array($tglAbsen, $checkedDates)) {
                    $totalHadirFisik++;
                    $checkedDates[] = $tglAbsen;
                }
            }
        }

        // D. Hitung Total Izin (Yang Valid di Hari Kerja)
        // Kita harus memastikan izinnya jatuh di hari kerja, bukan hari libur/minggu
        $totalIzinValid = 0;
        foreach (array_unique($izinDates) as $tglIzin) {
            if ($tglIzin >= $startStr && $tglIzin <= $calcEnd) {
                // Cek apakah ini hari libur?
                $shiftType = $shiftMap[$tglIzin] ?? null;
                $dtIzin = \Carbon\Carbon::parse($tglIzin);
                
                // Jika Libur Shift / Weekend Non-Shift, jangan dihitung sebagai kredit kehadiran
                if ($shiftType === 'Libur') continue;
                if (!$shiftType && !$mahasiswa->weekend_aktif && $dtIzin->isWeekend()) continue;
                
                // Jika sudah absen fisik, jangan double count
                if (in_array($tglIzin, $checkedDates)) continue;

                $totalIzinValid++;
            }
        }

        // 5. FINALISASI STATISTIK (LOGIC UTAMA)
        // Total Hadir (Chart) = Hadir Fisik + Izin Valid
        $totalHadirChart = $totalHadirFisik + $totalIzinValid; 
        
        // Alpha = Target Berjalan - (Hadir + Izin)
        $alpha = max(0, $targetBerjalan - $totalHadirChart);
        
        // Sisa Hari Magang
        $chartSisa = max(0, $targetTotal - $targetBerjalan);

        // Persentase
        $persentase = ($targetBerjalan > 0) ? round(($totalHadirChart / $targetBerjalan) * 100, 0) : 0;
        if ($today < $startStr && $totalHadirChart > 0) $persentase = 100;
        if ($persentase > 100) $persentase = 100;

        // ==========================================================
        // SATU SUMBER: timpa statistik dengan hasil model agar identik
        // di semua dashboard/sertifikat (bobot terlambat 90%, hari ini bukan alpha)
        // ==========================================================
        $stM = $mahasiswa->statistik;
        $targetTotal     = $stM->target_total;
        $targetBerjalan  = $stM->target_sekarang;
        $totalHadirFisik = $stM->hadir_fisik;
        $totalIzinValid  = $stM->dispensasi_biasa + $stM->dispensasi_terlambat;
        $totalHadirChart = $totalHadirFisik + $totalIzinValid;
        $alpha           = $stM->alpha;
        $lupaPulang      = $stM->lupa_pulang ?? 0;
        $chartSisa       = $stM->sisa_kerja;
        $persentase      = round($mahasiswa->absensi_percentage);

        // 6. DATA RIWAYAT
        $absensi = \App\Models\Absensi::where('mahasiswa_id', $mahasiswa->id)
            ->orderBy('created_at', 'desc')->limit(5)->get();

        $riwayatLengkap = \App\Models\Absensi::where('mahasiswa_id', $mahasiswa->id)
            ->where('type', 'keluar')
            ->orderBy('created_at', 'desc')->take(2)->get();

        // ==========================================================
        // 7. BUILD CALENDAR EVENTS
        // ==========================================================
      
// --- 1. INISIALISASI ---
// ==========================================================
// BUILD CALENDAR EVENTS (LOGIKA TERPADU: SHIFT & NON-SHIFT)
// ==========================================================
// $events = [];
// // Index shift manual berdasarkan tanggal agar pencarian cepat
// $manualShifts = $mahasiswa->shiftSchedules->keyBy('tanggal');

// // --- LOOP BERDASARKAN ROTASI RUANGAN (SEQUENCE) ---
// foreach ($mahasiswa->roomSequences as $seq) {
//     $period = \Carbon\CarbonPeriod::create($seq->start_date, $seq->end_date);
//     $kategoriRuangan = $seq->ruangan->kategori ?? 'non_shift';
//     $ruangName = $seq->ruangan->nm_ruangan;
    
//     // Flag Deteksi Ruangan Khusus
//     $isGizi = \Illuminate\Support\Str::contains(strtolower($ruangName), 'gizi');
//     $isMerak = \Illuminate\Support\Str::contains(strtolower($ruangName), 'merak');

//     foreach ($period as $dt) {
//         $dStr = $dt->format('Y-m-d');
        
//         // --- A. LOGIKA RUANGAN NON-SHIFT (Reguler & Jumat) ---
//         if ($kategoriRuangan === 'non_shift') {
            
//             // 1. Logika Weekend (Sabtu & Minggu) -> Tampilkan LIBUR
//             if ($dt->isWeekend()) {
//                 $events[] = [
//                     'title' => 'LIBUR',
//                     'start' => $dStr,
//                     'color' => '#6c757d', // Warna Abu-abu
//                     'extendedProps' => [
//                         'jam' => 'Sabtu/Minggu', 
//                         'ruang' => $ruangName, 
//                         'type' => 'jadwal'
//                     ]
//                 ];
//                 continue; // Lanjut ke hari berikutnya
//             }

//             // 2. Logika Hari Kerja (Senin - Jumat)
//             $isJumat = $dt->dayOfWeekIso == 5;
// // --- A. LOGIKA RUANGAN NON-SHIFT (Reguler & Jumat) ---
// if ($kategoriRuangan === 'non_shift') {
    
//     // 1. Logika Weekend (Sabtu & Minggu) tetap LIBUR
//     if ($dt->isWeekend()) {
//         $events[] = [
//             'title' => 'LIBUR',
//             'start' => $dStr,
//             'color' => '#6c757d',
//             'extendedProps' => [
//                 'jam' => 'Sabtu/Minggu', 
//                 'ruang' => $ruangName, 
//                 'type' => 'jadwal'
//             ]
//         ];
//         continue;
//     }

//     // 2. Logika Jam Kerja Berdasarkan Hari (Senin-Kamis vs Jumat)
//     $dayOfWeek = $dt->dayOfWeekIso; // 1 (Senin) s/d 7 (Minggu)

//     if ($dayOfWeek == 5) {
//         // HARI JUMAT
//         $jam = '07:00 - 11:30';
//         $title = 'Jumat';
//     } else {
//         // SENIN - KAMIS (Reguler)
//         $jam = '07:30 - 15:00'; // Sudah diubah ke 15:00 sesuai permintaan
//         $title = 'Reguler';
//     }
    
//     $events[] = [
//         'title' => $title,
//         'start' => $dStr,
//         'color' => '#7c1316',
//         'extendedProps' => [
//             'jam' => $jam, 
//             'ruang' => $ruangName, 
//             'type' => 'jadwal'
//         ]
//     ];
    
// }

//         } 
        
//         // --- B. LOGIKA RUANGAN SHIFT (Manual Input Admin) ---
//         else {
//             // Hanya tampil jika Admin sudah mengisi di tabel shift_schedules
//             if (isset($manualShifts[$dStr])) {
//                 $shift = $manualShifts[$dStr];
//                 $type = $shift->shift_type;
//                 $jamShift = '';

//                 // Logika Jam Berdasarkan Ruangan & Tipe Shift
//                 if ($isGizi) {
//                     // Jam Khusus Instalasi Gizi
//                     if ($type == 'Pagi') $jamShift = '04:30 - 12:40';
//                     elseif ($type == 'Siang') $jamShift = '11:20 - 19:30';
//                     elseif ($type == 'Reguler') $jamShift = '07:15 - 15:25';
//                     else $jamShift = 'Libur Shift';
//                 } else {
//                     // Jam Standar Ruangan Lain
//                     if ($type == 'Pagi') $jamShift = '07:00 - 14:00';
//                     elseif ($type == 'Siang') $jamShift = '14:00 - 21:00';
//                     elseif ($type == 'Malam') {
//                         $jamShift = $isMerak ? '20:00 - 07:00' : '21:00 - 07:00';
//                     } else $jamShift = 'Libur Shift';
//                 }

//                 $events[] = [
//                     'title' => ucfirst($type),
//                     'start' => $dStr,
//                     'color' => ($type == 'Libur' ? '#6c757d' : '#7c1316'), // Biru untuk Shift
//                     'extendedProps' => [
//                         'jam' => ($type == 'Libur' ? 'Istirahat' : $jamShift), 
//                         'ruang' => $ruangName, 
//                         'type' => 'jadwal'
//                     ]
//                 ];
//             }
//         }
//     }
// }
// ==========================================================
// BUILD CALENDAR EVENTS (LOGIKA DINAMIS DARI DATABASE)
// ==========================================================
        // Kalender: satu sumber dari model (identik dgn halaman admin)
        $events = $mahasiswa->kalenderEvents();

        // Kirim variable 'totalHadir' ke view menggunakan 'totalHadirChart' (Gabungan Fisik + Izin)
        // Agar di view sinkron dengan persentase.
        $totalHadir = $totalHadirChart; 

        // Riwayat semua periode magang user ini (untuk unduh sertifikat multiple)
        $riwayatSertifikat = \App\Models\Mahasiswa::with('roomSequences.ruangan')->where('user_id', $mahasiswa->user_id)
            ->orderBy('tanggal_mulai', 'desc')->get();

        // Riwayat sertifikat ORIENTASI user ini (bisa >1 gelombang)
        $riwayatOrientasi = \App\Models\OrientasiResult::where('user_id', $mahasiswa->user_id)
            ->orderBy('created_at', 'desc')->get();

        return view('mahasiswa.dashboard', compact(
            'mahasiswa', 'targetTotal', 'targetBerjalan', 'totalHadir', 'alpha', 'lupaPulang',
            'chartSisa', 'persentase', 'absensi', 'riwayatLengkap', 'startStr', 'endStr',
            'jadwalRolling', 'events', 'riwayatSertifikat', 'riwayatOrientasi'
        ));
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
    
    public function approveIdCard($id)
{
    abort_unless(auth()->user()?->role === 'admin', 403);
    $mahasiswa = Mahasiswa::findOrFail($id);
    
    // Set status menjadi true (disetujui)
    $mahasiswa->update([
        'is_id_card_approved' => true
    ]);

    return back()->with('success', 'ID Card mahasiswa ini telah disetujui.');
}
}
