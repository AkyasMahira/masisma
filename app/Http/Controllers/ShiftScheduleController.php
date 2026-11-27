<?php

namespace App\Http\Controllers;

use App\Models\RoomSequence;
use App\Models\ShiftSchedule;
use Illuminate\Http\Request;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class ShiftScheduleController extends Controller
{
    // =========================================================================
    // 1. TAMPILKAN FORM INPUT (LIST TANGGAL)
    // =========================================================================
    /**
     * Mengembalikan jenis akses atas sebuah sequence: 'admin' | 'owner' | 'ruangan' | false.
     * - admin: bebas
     * - owner: mahasiswa pemilik sequence
     * - ruangan: kepala ruangan yang membawahi ruangan sequence tsb
     */
    private function cekAkses(RoomSequence $sequence, $user)
    {
        if (!$user) return false;
        if ($user->role === 'admin') return 'admin';
        if ($sequence->mahasiswa && (int) $sequence->mahasiswa->user_id === (int) $user->id) return 'owner';
        if ($user->role === 'ruangan') {
            $ruangan = \App\Models\Ruangan::where('user_id', $user->id)->first();
            if ($ruangan && (int) $sequence->ruangan_id === (int) $ruangan->id) return 'ruangan';
        }
        return false;
    }

    /** Jadwal shift sequence sudah terisi penuh -> terkunci untuk mahasiswa (logika sama dengan manage()). */
    private function isShiftLocked(RoomSequence $sequence)
    {
        $start = \Carbon\Carbon::parse($sequence->start_date)->startOfDay();
        $end   = \Carbon\Carbon::parse($sequence->end_date)->startOfDay();
        $totalDaysNeeded = (int) $start->diffInDays($end, true) + 1;

        $filledCount = ShiftSchedule::where('mahasiswa_id', $sequence->mahasiswa_id)
                        ->whereBetween('tanggal', [$sequence->start_date, $sequence->end_date])
                        ->whereNotNull('shift_type')
                        ->count();

        return $filledCount >= $totalDaysNeeded;
    }

    /** Pilihan shift yang tersedia untuk ruangan sequence (sama dengan dropdown di manage_shift). */
    private function availableShiftsFor(RoomSequence $sequence)
    {
        $ruangan = $sequence->ruangan;
        $customShifts = $ruangan ? $ruangan->roomShifts->pluck('nama_shift')->toArray() : [];

        // Jika ruangan belum punya custom shift, berikan opsi default lama.
        // Opsi 'Libur' selalu ditambahkan agar mahasiswa tetap bisa libur.
        if (empty($customShifts)) {
            if ($ruangan && $ruangan->kategori === 'shift') {
                return ['Pagi', 'Siang', 'Malam', 'Libur'];
            }
            return ['Reguler', 'Jumat', 'Libur'];
        }
        return array_merge($customShifts, ['Libur']);
    }

    public function manage($sequence_id)
    {
        // Tarik data sequence beserta relasi ruangan dan shift custom-nya
        $sequence = RoomSequence::with(['mahasiswa', 'ruangan.roomShifts'])->findOrFail($sequence_id);
        $user = auth()->user();

        // 1. Validasi Akses (admin / pemilik / kepala ruangan)
        $akses = $this->cekAkses($sequence, $user);
        if (!$akses) {
            abort(403, 'Akses Ditolak.');
        }
        $isKaru = ($akses === 'ruangan');

        // 2. Cek Lock / Kunci Jadwal (hanya untuk mahasiswa; admin & kepala ruangan bebas edit)
        $isLocked = false;
        if ($user->role !== 'admin' && !$isKaru) {
            $start = \Carbon\Carbon::parse($sequence->start_date)->startOfDay();
            $end   = \Carbon\Carbon::parse($sequence->end_date)->startOfDay();
            $totalDaysNeeded = (int) $start->diffInDays($end, true) + 1;

            $filledCount = ShiftSchedule::where('mahasiswa_id', $sequence->mahasiswa_id)
                            ->whereBetween('tanggal', [$sequence->start_date, $sequence->end_date])
                            ->whereNotNull('shift_type') 
                            ->count();

            if ($filledCount >= $totalDaysNeeded) {
                $isLocked = true;
            }
        }

        $period = CarbonPeriod::create($sequence->start_date, $sequence->end_date);
        
        $existingShifts = ShiftSchedule::where('mahasiswa_id', $sequence->mahasiswa_id)
                            ->whereBetween('tanggal', [$sequence->start_date, $sequence->end_date])
                            ->pluck('shift_type', 'tanggal')
                            ->toArray(); 

        // --- FITUR BARU: PILIHAN SHIFT DINAMIS ---
        // Ambil nama-nama shift dari database untuk ruangan ini
        $availableShifts = $this->availableShiftsFor($sequence);

        $backUrl    = $isKaru ? route('kepala_ruangan.dashboard') : route('room_sequences.index');
        $canRentang = ($user->role === 'admin' || $isKaru); // hanya admin/karu boleh ubah rentang

        // Semua rotasi mahasiswa ini (untuk "jadwal sebelumnya" + deteksi bentrok rentang)
        $curStart = \Carbon\Carbon::parse($sequence->start_date);
        $curEnd   = \Carbon\Carbon::parse($sequence->end_date);
        $semuaSequences = RoomSequence::with('ruangan')
            ->where('mahasiswa_id', $sequence->mahasiswa_id)
            ->orderBy('start_date')
            ->get()
            ->map(function ($s) use ($sequence, $curStart, $curEnd) {
                $s->is_current = ((int) $s->id === (int) $sequence->id);
                // Bentrok bila rentang beririsan dengan sequence yang sedang dibuka (dan bukan dirinya)
                $s->is_bentrok = !$s->is_current
                    && \Carbon\Carbon::parse($s->start_date)->lte($curEnd)
                    && \Carbon\Carbon::parse($s->end_date)->gte($curStart);
                return $s;
            });

        return view('room_sequences.manage_shift', compact('sequence', 'period', 'existingShifts', 'isLocked', 'availableShifts', 'backUrl', 'canRentang', 'semuaSequences'));
    }

    // =========================================================================
    // 2. SIMPAN DATA KE DATABASE 
    // =========================================================================
    public function store(Request $request, $sequence_id)
    {
        $sequence = RoomSequence::with(['mahasiswa', 'ruangan.roomShifts'])->findOrFail($sequence_id);
        $akses = $this->cekAkses($sequence, auth()->user());
        if (!$akses) abort(403, 'Akses Ditolak.');

        // Kunci jadwal berlaku juga di server untuk mahasiswa pemilik (admin & karu bebas)
        if ($akses === 'owner' && $this->isShiftLocked($sequence)) {
            return redirect()->route('shift_schedule.manage', $sequence->id)
                ->with('error', 'Jadwal shift sudah lengkap dan TERKUNCI. Hubungi admin / kepala ruangan untuk perubahan.');
        }

        // Nilai shift harus salah satu pilihan shift ruangan ini (termasuk 'Libur')
        $request->validate([
            'shifts' => 'required|array',
            'shifts.*' => ['required', 'string', \Illuminate\Validation\Rule::in($this->availableShiftsFor($sequence))],
        ], [
            'shifts.*.in' => 'Pilihan shift tidak tersedia untuk ruangan ini.',
        ]);

        // Hanya tanggal di dalam rentang sequence yang diproses
        $seqStart = \Carbon\Carbon::parse($sequence->start_date)->toDateString();
        $seqEnd   = \Carbon\Carbon::parse($sequence->end_date)->toDateString();
        $shifts = [];
        foreach ($request->shifts as $date => $shiftValue) {
            $d = \DateTime::createFromFormat('!Y-m-d', (string) $date);
            if (!$d || $d->format('Y-m-d') !== (string) $date) continue;   // format tanggal tidak valid
            if ($date < $seqStart || $date > $seqEnd) continue;            // di luar rentang sequence
            $shifts[$date] = $shiftValue;
        }
        if (empty($shifts)) {
            return back()->with('error', 'Tidak ada tanggal yang valid dalam rentang jadwal ruangan ini.');
        }

        DB::transaction(function() use ($shifts, $sequence) {
            foreach ($shifts as $date => $shiftValue) {
                ShiftSchedule::updateOrCreate(
                    [
                        'mahasiswa_id' => $sequence->mahasiswa_id,
                        'tanggal'      => $date
                    ],
                    [
                        'room_sequence_id' => $sequence->id,
                        'ruangan_id'       => $sequence->ruangan_id,
                        'shift_type'       => $shiftValue
                    ]
                );
            }
        });

        if ($akses === 'ruangan') {
            return redirect()->route('kepala_ruangan.dashboard')
                ->with('success', 'Jadwal shift mahasiswa berhasil diperbarui.');
        }

        return redirect()->route('room_sequences.index')
            ->with('success', 'Jadwal Shift berhasil disimpan! Silakan absen sesuai jadwal.');
    }

    // =========================================================================
    // 3. UBAH RENTANG (PERIODE) SEQUENCE — admin & kepala ruangan
    // =========================================================================
    public function updateRentang(Request $request, $sequence_id)
    {
        $sequence = RoomSequence::with('mahasiswa')->findOrFail($sequence_id);
        $akses = $this->cekAkses($sequence, auth()->user());
        if (!$akses || $akses === 'owner') {
            abort(403, 'Hanya admin / kepala ruangan yang dapat mengubah rentang.');
        }

        $data = $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ]);

        // Rentang wajib di dalam periode magang mahasiswa
        $mhs = $sequence->mahasiswa;
        if ($mhs && $mhs->tanggal_mulai && $mhs->tanggal_berakhir) {
            $globalStart = \Carbon\Carbon::parse($mhs->tanggal_mulai)->startOfDay();
            $globalEnd   = \Carbon\Carbon::parse($mhs->tanggal_berakhir)->startOfDay();
            if (\Carbon\Carbon::parse($data['start_date'])->lt($globalStart) || \Carbon\Carbon::parse($data['end_date'])->gt($globalEnd)) {
                return back()->withErrors(['start_date' =>
                    'Rentang harus dalam periode magang: ' . $globalStart->format('d/m/Y') . ' - ' . $globalEnd->format('d/m/Y') . '.'
                ])->withInput();
            }
        }

        // Tidak boleh bentrok dengan rotasi lain milik mahasiswa yang sama
        $bentrok = RoomSequence::with('ruangan')
            ->where('mahasiswa_id', $sequence->mahasiswa_id)
            ->where('id', '!=', $sequence->id)
            ->where('start_date', '<=', $data['end_date'])
            ->where('end_date', '>=', $data['start_date'])
            ->first();
        if ($bentrok) {
            return back()->withErrors(['start_date' =>
                'Rentang bentrok dengan jadwal ruangan ' . ($bentrok->ruangan->nm_ruangan ?? '-') . ' ('
                . \Carbon\Carbon::parse($bentrok->start_date)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($bentrok->end_date)->format('d/m/Y') . ').'
            ])->withInput();
        }

        $lama = $sequence->replicate();
        $sequence->update([
            'start_date' => $data['start_date'],
            'end_date'   => $data['end_date'],
        ]);
        ShiftSchedule::bersihkanSetelahUbahPeriode($lama, $sequence);

        return redirect()->route('shift_schedule.manage', $sequence->id)
            ->with('success', 'Rentang tanggal berhasil diperbarui. Silakan atur shift untuk tanggal baru bila ada.');
    }
}