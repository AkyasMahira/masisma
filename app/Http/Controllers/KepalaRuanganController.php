<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ruangan;
use App\Models\Mahasiswa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class KepalaRuanganController extends Controller
{
   public function dashboard(Request $request)
    {
        // 1. Validasi & Identifikasi Ruangan
        if (Auth::user()->role !== 'ruangan') {
            abort(403, 'Akses Ditolak.');
        }

        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) {
            return abort(404, 'Akun Ruangan belum disetting.');
        }

        // 2. Parameter Filter & Tanggal
        $filter = $request->query('filter', 'bulan_ini');
        $search = $request->query('search', '');
        $page = $request->query('page', 1);
        $perPage = 10;

        // Tentukan Range Waktu Berdasarkan Filter
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        if (!$startDate || !$endDate) {
            if ($filter == 'minggu_ini') {
                $startDate = now()->startOfWeek()->format('Y-m-d');
                $endDate = now()->endOfWeek()->format('Y-m-d');
            } elseif ($filter == 'tahun_ini') {
                $startDate = now()->startOfYear()->format('Y-m-d');
                $endDate = now()->endOfYear()->format('Y-m-d');
            } else { // default bulan_ini
                $startDate = now()->startOfMonth()->format('Y-m-d');
                $endDate = now()->endOfMonth()->format('Y-m-d');
            }
        }

        // 3. AMBIL SEMUA DATA (TANPA FILTER NILAI_KARU LAMA)
        $query = Mahasiswa::with(['roomSequences.ruangan', 'shiftSchedules', 'absensis', 'dispensasis', 'mou'])
            ->where(function ($q) use ($ruangan) {
                // Pokoknya, kalau dia pernah/sedang di ruangan ini, TAMPILKAN!
                $q->where('ruangan_id', $ruangan->id)
                  ->orWhereHas('roomSequences', function ($sq) use ($ruangan) {
                      $sq->where('ruangan_id', $ruangan->id);
                  })
                  ->orWhereHas('shiftSchedules', function ($sq) use ($ruangan) {
                      $sq->where('ruangan_id', $ruangan->id);
                  });
            });

        // Filter Pencarian Nama
        if (!empty($search)) {
            $query->where('nm_mahasiswa', 'like', "%{$search}%");
        }

        $allMahasiswas = $query->get();
        $processedData = collect();
        $globalHadir = 0;

        $jamShiftCache = []; // jam shift per nama shift (ruangan sama)
     foreach ($allMahasiswas as $mhs) {
            $logs = [];
            $countHadir = 0; 
            $countAlfa = 0; 
            $countDispen = 0; 
            $countTarget = 0;
            
            // 1. Kumpulkan Tanggal Jadwal Ruangan Ini Saja
            $assignedDates = [];
            foreach ($mhs->roomSequences->where('ruangan_id', $ruangan->id) as $seq) {
                $period = CarbonPeriod::create($seq->start_date, $seq->end_date);
                foreach ($period as $d) { 
                    $assignedDates[$d->format('Y-m-d')] = true; 
                }
            }
            
            // 2. Kumpulkan Peta Shift Khusus Ruangan Ini
            $shiftMap = [];
            foreach ($mhs->shiftSchedules->where('ruangan_id', $ruangan->id) as $shift) {
                $dateStr = Carbon::parse($shift->tanggal)->format('Y-m-d');
                $assignedDates[$dateStr] = true;
                $shiftMap[$dateStr] = $shift->shift_type;
            }

            // Penentuan Range Loop
            $loopRange = ($filter == 'semua') ? array_keys($assignedDates) : CarbonPeriod::create($startDate, $endDate);

            // --- Indexing Absen ---
            $absenIndexed = [];
            foreach($mhs->absensis as $a) {
                if ($a->created_at) {
                    $absenIndexed[\Carbon\Carbon::parse($a->created_at)->format('Y-m-d')] = $a; 
                }
            }

            // --- Indexing Dispen ---
            $dispenIndexed = [];
            if ($mhs->dispensasis) {
                foreach($mhs->dispensasis->where('status', 'approved') as $d) {
                    if ($d->tanggal_mulai && $d->tanggal_selesai) {
                        $period = \Carbon\CarbonPeriod::create($d->tanggal_mulai, $d->tanggal_selesai);
                        foreach($period as $dt) {
                            $dispenIndexed[$dt->format('Y-m-d')] = true;
                        }
                    }
                }
            }

            foreach ($loopRange as $dateItem) {
                $dateLoop = ($dateItem instanceof Carbon) ? $dateItem : Carbon::parse($dateItem);
                $dateStr = $dateLoop->format('Y-m-d');
                
                // KUNCI FIX: Jika hari ini tidak ada jadwal di ruangan ini, ABAIKAN TOTAL!
                if (!isset($assignedDates[$dateStr])) {
                    continue; 
                }

                // =============================================================
                // CEK STATUS LIBUR (Akhir Pekan Reguler atau Shift Libur)
                // =============================================================
                $shiftType = $shiftMap[$dateStr] ?? 'Reguler';
                $isHoliday = false;

                if (strtolower($shiftType) === 'libur') {
                    $isHoliday = true; // Jika di tabel shift diset "Libur"
                } elseif ($shiftType === 'Reguler' && $dateLoop->isWeekend()) {
                    // Cek master mahasiswa, jika tidak ada izin weekend_aktif, berarti libur
                    if (!$mhs->weekend_aktif) {
                        $isHoliday = true;
                    }
                }

                $isDispen = isset($dispenIndexed[$dateStr]);
                $absen = $absenIndexed[$dateStr] ?? null;
// Hitung performa hanya untuk hari ini ke belakang
                if ($dateLoop->lte(now())) {
                    
                    // 1. Cek Kehadiran Aktual
                    if ($absen) {
                        $status = 'HADIR'; 
                        $countHadir++;
                        if (!$isHoliday) $countTarget++; // Kalau lembur di hari libur, target nggak nambah
                        $info = Carbon::parse($absen->jam_masuk)->format('H:i') . " - " . ($absen->jam_keluar ? Carbon::parse($absen->jam_keluar)->format('H:i') : 'Belum');
                    
                    // 2. CEK LIBUR DULU! (Ini yang memblokir dispen di hari libur)
                    } elseif ($isHoliday) {
                        $status = 'LIBUR';
                        $info = 'Hari Libur / Akhir Pekan'; // Alfa, Dispen, dan Target TIDAK bertambah
                    
                    // 3. Baru Cek Dispensasi
                    } elseif ($isDispen) {
                        $status = 'DISPEN'; 
                        $countDispen++;
                        $countTarget++; // Pasti nambah target karena ini bukan hari libur
                        $info = 'Izin / Dispensasi';
                    
                    // 4. Kalau gak ada absen, gak libur, gak izin = ALFA
                    //    KECUALI hari ini: hari berjalan belum berakhir, jangan langsung dihitung Alfa
                    //    (mahasiswa masih punya kesempatan tap sampai jam pulang).
                    } elseif ($dateLoop->isToday()) {
                        $status = 'BELUM';
                        $info = 'Belum absen (hari ini)';
                    } else {
                        $status = 'ALFA';
                        $countAlfa++;
                        $countTarget++;
                        $info = '-';
                    }

                } else {
                    $status = 'FUTURE';
                    $info = '-';
                }

                $logs[] = [
                    'date_obj' => $dateLoop,
                    'date_display' => $dateLoop->isoFormat('D MMM YYYY'),
                    'status' => $status,
                    'info' => $info
                ];
            }

            // Statistik SATU SUMBER dari model (scoped ke ruangan ini) agar
            // angka & bobot (terlambat 90%, hari ini belum=bukan alpha) konsisten
            // dengan dashboard mahasiswa & sertifikat.
            $scopeDates = array_keys($assignedDates);
            if ($filter != 'semua') {
                $scopeDates = array_values(array_filter($scopeDates, function ($d) use ($startDate, $endDate) {
                    return $d >= $startDate && $d <= $endDate;
                }));
            }
            $resModel = $mhs->hitungKehadiran($scopeDates);
            $sm = $resModel['stat'];
            $mhs->stat_hadir  = $sm['hadir_fisik'];
            $mhs->stat_alfa   = $sm['alpha'];
            $mhs->stat_dispen = $sm['dispensasi_biasa'] + $sm['dispensasi_terlambat'];
            $mhs->stat_lupa   = $sm['lupa_pulang'] ?? 0;
            $mhs->stat_target = $sm['target_sekarang'];
            $mhs->stat_persen = $sm['target_sekarang'] > 0 ? round(min($sm['hadir'] / $sm['target_sekarang'] * 100, 100), 1) : 0;
            
            $mhs->timeline_logs = collect($logs)->filter(function($l) {
                return in_array($l['status'], ['HADIR', 'ALFA', 'DISPEN']);
            })->sortByDesc('date_obj')->values();
            
            if($countHadir > 0) $globalHadir++;

            // Status Badge Operasional Hari Ini
            $todayStr = now()->format('Y-m-d');
            $todayLog = collect($logs)->first(function($l) use ($todayStr) {
                return $l['date_obj']->format('Y-m-d') === $todayStr;
            });
            
            if ($todayLog) {
                if ($todayLog['status'] == 'HADIR') {
                    $mhs->status_badge = (strpos($todayLog['info'], 'Belum') !== false ? 'Masuk' : 'Selesai');
                } elseif ($todayLog['status'] == 'DISPEN') {
                    $mhs->status_badge = 'Izin/Dispensasi';
                } elseif ($todayLog['status'] == 'LIBUR') {
                    $mhs->status_badge = 'Libur';
                } else {
                    $mhs->status_badge = 'Belum Hadir';
                }
            } else {
                $mhs->status_badge = 'Bukan Jadwal';
            }

            // Shift hari ini + jamnya, agar karu tahu kapan mahasiswa seharusnya datang.
            // Belum absen tetapi jam shift belum mulai = "Menunggu Shift" (bukan alpha).
            $mhs->shift_hari_ini = null;
            if ($todayLog && isset($assignedDates[$todayStr])) {
                $shiftHariIni = $shiftMap[$todayStr] ?? 'Reguler';
                $jam = $jamShiftCache[$shiftHariIni] ??= app(\App\Http\Controllers\AbsensiController::class)->getShiftTimes($shiftHariIni, now(), $ruangan->id);
                $mhs->shift_hari_ini = [
                    'nama'    => $shiftHariIni,
                    'mulai'   => $jam['start'] ? $jam['start']->format('H:i') : null,
                    'selesai' => $jam['end'] ? $jam['end']->format('H:i') : null,
                ];
                if ($mhs->status_badge === 'Belum Hadir' && $jam['start'] && now()->lt($jam['start'])) {
                    $mhs->status_badge = 'Menunggu Shift';
                }
            }

            // Selfie absen wajah hari ini (masuk/pulang) untuk dicek karu — hanya bila HARI INI
            // mahasiswa bertugas di ruangan ini (yang sudah pindah ruangan tidak boleh dilihat karu lama)
            $mhs->foto_hari_ini = !isset($assignedDates[$todayStr]) ? collect() : $mhs->absensis->filter(function ($a) use ($todayStr) {
                return $a->foto_wajah && $a->created_at && $a->created_at->format('Y-m-d') === $todayStr;
            })->sortBy('id')->values();

            // Status rolling terhadap ruangan ini
            $seqSini = $mhs->roomSequences->where('ruangan_id', $ruangan->id);
            $mhs->rolling = null;
            if ($seqSini->count()) {
                $kini = $seqSini->first(function ($s) use ($todayStr) { return $s->start_date <= $todayStr && $s->end_date >= $todayStr; });
                $nanti = $seqSini->filter(function ($s) use ($todayStr) { return $s->start_date > $todayStr; })->sortBy('start_date')->first();
                if ($kini) {
                    $mhs->rolling = ['tipe' => 'sini', 'teks' => 'Di ruangan ini s/d ' . Carbon::parse($kini->end_date)->isoFormat('D MMM')];
                } elseif ($nanti) {
                    $mhs->rolling = ['tipe' => 'akan', 'teks' => 'Masuk ruangan ini ' . Carbon::parse($nanti->start_date)->isoFormat('D MMM')];
                } else {
                    $seqKini = $mhs->roomSequences->first(function ($s) use ($todayStr) { return $s->start_date <= $todayStr && $s->end_date >= $todayStr; });
                    $akhirSini = $seqSini->sortByDesc('end_date')->first();
                    $mhs->rolling = ($seqKini && $seqKini->ruangan)
                        ? ['tipe' => 'pindah', 'teks' => 'Sudah pindah ke ' . $seqKini->ruangan->nm_ruangan]
                        : ['tipe' => 'selesai', 'teks' => 'Selesai di sini ' . Carbon::parse($akhirSini->end_date)->isoFormat('D MMM')];
                }
            }

            $processedData->push($mhs);
        }
        // =================================================================
        // FILTERING & SORTING MAHASISWA YANG LEBIH AKURAT
        // =================================================================
        
        // 1. Analisis & Tempelkan Status Prioritas ke Tiap Mahasiswa
        $processedData->transform(function($mhs) use ($ruangan) {
            // A. Cek Status Penilaian di Ruangan Ini
            // Slot = ruangan ini (+ stase). Dianggap sudah dinilai bila semua slot yang sudah dimulai bernilai.
            $mhs->slot_nilai = $mhs->slotPenilaian($ruangan->id);
            $hariIni = now()->toDateString();
            $slotJalan = $mhs->slot_nilai->filter(fn ($s) => !$s['mulai'] || substr((string) $s['mulai'], 0, 10) <= $hariIni);
            if ($slotJalan->isEmpty()) $slotJalan = $mhs->slot_nilai;
            $mhs->is_graded_here = $slotJalan->every(fn ($s) => $s['nilai'] !== null);

            // B. Cek Status Aktif Magang
            $endDate = $mhs->tanggal_berakhir ? \Carbon\Carbon::parse($mhs->tanggal_berakhir)->startOfDay() : now()->startOfDay();
            $today = now()->startOfDay();
            
            // True jika hari ini masih kurang dari atau sama dengan tanggal berakhir
            $mhs->is_active_now = $today->lte($endDate);

            // C. Tentukan Skala Prioritas (Tinggi ke Rendah)
            if ($mhs->is_active_now && !$mhs->is_graded_here) {
                $mhs->sort_priority = 4; // PALING ATAS: Sedang magang & Belum ada nilai (URGENT)
            } elseif ($mhs->is_active_now && $mhs->is_graded_here) {
                $mhs->sort_priority = 3; // URUTAN 2: Sedang magang & Sudah ada nilai
            } elseif (!$mhs->is_active_now && !$mhs->is_graded_here) {
                $mhs->sort_priority = 2; // URUTAN 3: Selesai magang & Belum ada nilai (HARUS DINILAI)
            } else {
                $mhs->sort_priority = 1; // PALING BAWAH: Selesai magang & Sudah dinilai
            }

            return $mhs;
        });

        // 2. Filter: Sembunyikan LANGSUNG semua mahasiswa yang SUDAH DINILAI
        // $filteredData = $processedData->filter(function($mhs) {
        //     // Jika sudah dinilai di ruangan ini, sembunyikan!
        //     if ($mhs->is_graded_here) {
        //         return false; 
        //     }
        //     return true; // Tampilkan sisanya (yang BELUM dinilai, baik aktif maupun non-aktif)
        // });

        // 3. Urutkan Mutlak Berdasarkan Atribut Prioritas 
        // (Urutannya nanti otomatis: Aktif & Belum Dinilai di atas, Non-Aktif & Belum Dinilai di bawahnya)
        // $sortedData = $filteredData->sortByDesc('sort_priority')->values();// // // // // // // // 
// 2. (Dihapus) Agar mahasiswa yang sudah selesai magang & sudah dinilai tetap tampil
// 2. Filter: Sembunyikan LANGSUNG jika sudah selesai magang DAN sudah dinilai
        $filteredData = $processedData->filter(function($mhs) {
            // Sembunyikan prioritas 1 seketika
            if ($mhs->sort_priority === 1) {
                return false; 
            }
            return true; // Tampilkan sisanya
        });

        // 3. Urutkan Mutlak Berdasarkan Atribut Prioritas (4, 3, 2, lalu 1)
        // Yang SEDANG bertugas di ruangan ini selalu paling atas, lalu yang akan masuk,
        // baru yang sudah pindah/selesai (yang belum dinilai di atas yang sudah).
        $rankRolling = ['sini' => 0, 'akan' => 1];
        $sortedData = $filteredData->sortBy([
            fn ($a, $b) => ($rankRolling[$a->rolling['tipe'] ?? ''] ?? 2) <=> ($rankRolling[$b->rolling['tipe'] ?? ''] ?? 2),
            fn ($a, $b) => $b->sort_priority <=> $a->sort_priority,
            fn ($a, $b) => strcasecmp($a->nm_mahasiswa ?? '', $b->nm_mahasiswa ?? ''),
        ])->values();
        // 3. Urutkan Mutlak Berdasarkan Atribut Prioritas (4, 3, 2, lalu 1)
        // $sortedData = $processedData->sortByDesc('sort_priority')->values();
        // Target Global Stat
        $targetGlobal = ($filter != 'semua') ? collect(CarbonPeriod::create($startDate, $endDate))->filter(function($d) {
            return !$d->isWeekend();
        })->count() : '-';

        // 4. Manual Pagination
        $total = $sortedData->count();
        $currentItems = $sortedData->forPage($page, $perPage);

        $paginatedMahasiswas = new LengthAwarePaginator(
            $currentItems, $total, $perPage, $page, 
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Dispensasi menunggu persetujuan untuk periode mahasiswa berada di ruangan ini
        // (mahasiswa yang sudah rolling ke ruangan lain: dispensasi di sana tidak ikut)
        $pendingDispensasi = \App\Models\Dispensasi::with('mahasiswa')
            ->untukRuangan($ruangan->id)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('ruangan_dashboard.index', [
            'ruangan' => $ruangan,
            'mahasiswas' => $paginatedMahasiswas,
            'pendingDispensasi' => $pendingDispensasi,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'filter' => $filter,
            'totalMahasiswa' => $total,
            'hadirCountGlobal' => $globalHadir,
            'targetGlobalFull' => $targetGlobal,
            'indikators' => $this->indikatorRuangan($ruangan->id), // indikator aktif untuk form evaluasi
            'exportData' => []
        ]);
    }

    /**
     * Tambahkan kolom untuk nama indikator di $rows[*]['indikator'] yang tidak ada di $indikators
     * (urutan pertama kali muncul, setelah indikator ruangan), lalu pastikan tiap baris punya semua kolom.
     * Dipakai laporan penilaian karu & admin. Return [$indikators, $rows].
     */
    public static function tambahKolomIndikatorLain($indikators, array $rows): array
    {
        $kolom = collect($indikators)->values();
        $ada = $kolom->mapWithKeys(function ($i) { return [(string) $i->nama => true]; })->all();
        foreach ($rows as $r) {
            foreach (array_keys($r['indikator'] ?? []) as $nama) {
                $nama = (string) $nama;
                if ($nama === 'catatan' || isset($ada[$nama])) continue;
                $ada[$nama] = true;
                $kolom->push((object) ['nama' => $nama, 'kategori' => null, 'dari_kampus' => true]);
            }
        }
        foreach ($rows as $k => $r) {
            $isi = $r['indikator'] ?? [];
            $baru = [];
            foreach ($kolom as $ind) $baru[$ind->nama] = $isi[$ind->nama] ?? '';
            $rows[$k]['indikator'] = $baru;
        }
        return [$kolom, $rows];
    }

    /**
     * Indikator ruangan (milik ruangan, atau standar Tim Diklat bila Karu belum mengatur). */
    private function indikatorRuangan($ruanganId, $aktifSaja = true)
    {
        return \App\Support\IndikatorRuangan::untuk((int) $ruanganId, $aktifSaja);
    }

    /** Halaman setup indikator penilaian ruangan. */
    public function setupPenilaian()
    {
        if (Auth::user()->role !== 'ruangan') abort(403, 'Akses Ditolak.');
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) return abort(404, 'Akun Ruangan belum disetting.');

        $indikators    = $this->indikatorRuangan($ruangan->id, false);
        $sumber        = \App\Support\IndikatorRuangan::sumber($ruangan->id);
        $pemakaiKampus = \App\Support\IndikatorRuangan::pemakaiKampus($ruangan->id);
        $resetAction   = route('kepala_ruangan.penilaian.standar');

        $syncAction      = route('kepala_ruangan.penilaian.sync');
        $backUrl         = route('kepala_ruangan.dashboard');
        $ruanganSelector = null;            // Karu tidak perlu memilih ruangan
        $ruanganId       = $ruangan->id;

        return view('ruangan_dashboard.setup_penilaian', compact('ruangan', 'indikators', 'syncAction', 'backUrl', 'ruanganSelector', 'ruanganId', 'sumber', 'pemakaiKampus', 'resetAction'));
    }

    /** Form edit/beri nilai satu mahasiswa (dimuat saat tombol di Laporan Penilaian diklik). */
    public function formNilai($id)
    {
        if (Auth::user()->role !== 'ruangan') abort(403, 'Akses Ditolak.');
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) abort(404);
        $mhs = Mahasiswa::with('mou')->findOrFail($id);
        $boleh = ($mhs->ruangan_id === $ruangan->id)
            || $mhs->roomSequences()->where('ruangan_id', $ruangan->id)->exists()
            || $mhs->shiftSchedules()->where('ruangan_id', $ruangan->id)->exists();
        abort_unless($boleh, 403, 'Mahasiswa ini tidak memiliki riwayat magang di ruangan Anda.');
        $indikators = $this->indikatorRuangan($ruangan->id);
        $slots = $mhs->slotPenilaian($ruangan->id);
        $iSlot = $slots->search(fn ($s) => $s['kunci'] === (string) request('slot', ''));
        $iSlot = $iSlot === false ? 0 : (int) $iSlot;
        $slot = $slots[$iSlot] ?? $slots->first();
        return view('ruangan_dashboard.partials.modal_evaluasi', compact('mhs', 'ruangan', 'indikators', 'slot', 'iSlot'));
    }

    /** Kembalikan indikator ruangan ke standar Tim Diklat. */
    public function standarPenilaian()
    {
        if (Auth::user()->role !== 'ruangan') abort(403, 'Akses Ditolak.');
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) return abort(404);
        \App\Models\IndikatorPenilaian::where('ruangan_id', $ruangan->id)->delete();
        return redirect()->route('kepala_ruangan.penilaian.setup')->with('success', 'Indikator ruangan dikembalikan ke standar Tim Diklat.');
    }

    /** Simpan (sinkron) daftar indikator penilaian ruangan. */
    public function syncPenilaian(Request $request)
    {
        if (Auth::user()->role !== 'ruangan') abort(403, 'Akses Ditolak.');
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) return abort(404);

        \App\Support\IndikatorRuangan::simpanRuangan((int) $ruangan->id, (array) $request->input('indikator', []));

        return redirect()->route('kepala_ruangan.penilaian.setup')->with('success', 'Indikator penilaian berhasil disimpan.');
    }

    /**
     * Laporan penilaian: tabel detail per mahasiswa dengan filter
     * (rentang periode / nama / instansi / prodi) + unduh CSV.
     */
    public function laporanPenilaian(Request $request)
    {
        if (Auth::user()->role !== 'ruangan') abort(403, 'Akses Ditolak.');
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) return abort(404, 'Akun Ruangan belum disetting.');

        $indikators = $this->indikatorRuangan($ruangan->id);
        // Semua nama indikator ruangan (termasuk nonaktif) untuk memilah kolom tambahan
        $namaIndRuangan = $this->indikatorRuangan($ruangan->id, false)->pluck('nama')->map(function ($n) { return (string) $n; })->flip()->all();

        $mahasiswaIds = Mahasiswa::where(function ($qq) use ($ruangan) {
            $qq->where('ruangan_id', $ruangan->id)
               ->orWhereHas('roomSequences', function ($s) use ($ruangan) { $s->where('ruangan_id', $ruangan->id); })
               ->orWhereHas('shiftSchedules', function ($s) use ($ruangan) { $s->where('ruangan_id', $ruangan->id); });
        })->pluck('id');

        // Opsi dropdown (dari semua mahasiswa di ruangan ini)
        $allInRuangan   = Mahasiswa::with('mou')->whereIn('id', $mahasiswaIds)->get();
        $prodiOptions   = $allInRuangan->pluck('prodi')->filter()->unique()->sort()->values();
        $instansiOptions = $allInRuangan->map(function ($m) { return $m->mou->nama_universitas ?? $m->univ_asal; })->filter()->unique()->sort()->values();

        // Filter
        $search   = trim((string) $request->get('q', ''));
        $prodi    = $request->get('prodi');
        $instansi = $request->get('instansi');
        $start    = $request->get('start');
        $end      = $request->get('end');

        $q = Mahasiswa::with('mou')->whereIn('id', $mahasiswaIds);
        if ($search !== '') $q->where('nm_mahasiswa', 'like', "%{$search}%");
        if ($prodi) $q->where('prodi', $prodi);
        if ($instansi) {
            $q->where(function ($w) use ($instansi) {
                // univ_asal hanya accessor (dari MOU), bukan kolom -> filter langsung ke tabel MOU
                $w->whereHas('mou', function ($m) use ($instansi) {
                    $m->where('nama_universitas', $instansi)->orWhere('nama_instansi', $instansi);
                });
            });
        }
        // Rentang: periode magang bersinggungan dengan [start, end]
        if ($start) $q->whereDate('tanggal_berakhir', '>=', $start);
        if ($end)   $q->whereDate('tanggal_mulai', '<=', $end);

        $list = $q->orderBy('nm_mahasiswa')->get();

        $rows = [];
        foreach ($list as $m) {
          // Satu baris per slot penilaian ruangan ini (ruangan + stase bila ada)
          foreach ($m->slotPenilaian($ruangan->id) as $slot) {
            $eval = $slot['evaluasi'];

            $perInd = [];
            foreach ($indikators as $ind) $perInd[$ind->nama] = $eval[$ind->nama] ?? '';

            // Nilai indikator lain (mis. poin dari kampus) tetap dibawa; kolomnya ditambahkan di bawah.
            // Indikator ruangan yang sudah dinonaktifkan tetap disembunyikan seperti sebelumnya.
            $kampus = $m->pakaiPoinKampus();
            foreach ($eval as $nama => $v) {
                $nama = (string) $nama;
                if ($nama === 'catatan' || array_key_exists($nama, $perInd)) continue;
                if (!is_scalar($v) && $v !== null) continue; // format lama (sikap/keahlian bertingkat) bukan kolom
                if (!$kampus && isset($namaIndRuangan[$nama])) continue;
                $perInd[$nama] = $v;
            }

            $rows[] = [
                'mhs'       => $m,
                'instansi'  => $m->mou->nama_universitas ?? ($m->univ_asal ?: '-'),
                'periode'   => $slot['stase'] && $slot['mulai']
                    ? Carbon::parse($slot['mulai'])->format('d/m/Y') . ' - ' . Carbon::parse($slot['selesai'])->format('d/m/Y') . ' (Stase ' . $slot['stase'] . ')'
                    : optional($m->tanggal_mulai)->format('d/m/Y') . ' - ' . optional($m->tanggal_berakhir)->format('d/m/Y') . ($slot['stase'] ? ' (Stase ' . $slot['stase'] . ')' : ''),
                'nilai'     => $slot['nilai'],
                'indikator' => $perInd,
                'catatan'   => $eval['catatan'] ?? '',
                'slot'      => $slot['kunci'],
                'stase'     => $slot['stase'],
            ];
          }
        }

        // Kolom tambahan: indikator di data evaluasi yang bukan indikator ruangan (poin penilaian kampus)
        [$indikators, $rows] = self::tambahKolomIndikatorLain($indikators, $rows);

        // Unduh Excel
        if ($request->get('export') === 'xlsx') {
            $head = array_merge(['No', 'Nama', 'Prodi', 'Instansi', 'Periode'], collect($indikators)->pluck('nama')->all(), ['Nilai Akhir', 'Catatan']);
            $isi = [];
            foreach (array_values($rows) as $i => $r) {
                $line = [$i + 1, $r['mhs']->nm_mahasiswa, $r['mhs']->prodi, $r['instansi'], $r['periode']];
                foreach ($indikators as $ind) $line[] = $r['indikator'][$ind->nama];
                $line[] = $r['nilai'];
                $line[] = $r['catatan'];
                $isi[] = $line;
            }
            return \App\Support\XlsxSederhana::unduh($head, $isi, 'Laporan_Penilaian_' . preg_replace('/\s+/', '_', $ruangan->nm_ruangan) . '_' . date('Ymd_His') . '.xlsx', 'Penilaian');
        }

        // Unduh CSV
        if ($request->get('export') === 'csv') {
            $filename = 'Laporan_Penilaian_' . preg_replace('/\s+/', '_', $ruangan->nm_ruangan) . '_' . date('Ymd_His') . '.csv';
            return response()->stream(function () use ($rows, $indikators) {
                $out = fopen('php://output', 'w');
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM agar Excel kenal UTF-8
                $head = ['No', 'Nama', 'Prodi', 'Instansi', 'Periode'];
                foreach ($indikators as $ind) $head[] = $ind->nama;
                $head[] = 'Nilai Akhir';
                $head[] = 'Catatan';
                fputcsv($out, $head);
                $no = 1;
                foreach ($rows as $r) {
                    $m = $r['mhs'];
                    $line = [$no++, $m->nm_mahasiswa, $m->prodi, $r['instansi'], $r['periode']];
                    foreach ($indikators as $ind) $line[] = $r['indikator'][$ind->nama];
                    $line[] = $r['nilai'];
                    $line[] = $r['catatan'];
                    fputcsv($out, $line);
                }
                fclose($out);
            }, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        return view('ruangan_dashboard.laporan_penilaian', compact(
            'ruangan', 'rows', 'indikators', 'prodiOptions', 'instansiOptions',
            'search', 'prodi', 'instansi', 'start', 'end'
        ));
    }

    /**
     * Halaman khusus kelola dispensasi untuk kepala ruangan:
     * tab status + pencarian nama + filter rentang tanggal + pagination.
     */
    public function dispensasiIndex(Request $request)
    {
        if (Auth::user()->role !== 'ruangan') {
            abort(403, 'Akses Ditolak.');
        }
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) {
            return abort(404, 'Akun Ruangan belum disetting.');
        }

        $status = $request->query('status', 'pending'); // pending | approved | rejected | all
        $q      = trim((string) $request->query('q', ''));
        $start  = $request->query('start');
        $end    = $request->query('end');

        $mahasiswaIds = Mahasiswa::where(function ($qq) use ($ruangan) {
            $qq->where('ruangan_id', $ruangan->id)
               ->orWhereHas('roomSequences', function ($s) use ($ruangan) { $s->where('ruangan_id', $ruangan->id); })
               ->orWhereHas('shiftSchedules', function ($s) use ($ruangan) { $s->where('ruangan_id', $ruangan->id); });
        })->pluck('id');

        // Rolling: hanya dispensasi yang tanggalnya jatuh di periode mahasiswa berada di ruangan ini
        $scope = function ($qq) use ($ruangan, $mahasiswaIds) {
            $qq->whereIn('mahasiswa_id', $mahasiswaIds)->untukRuangan($ruangan->id);
        };

        $query = \App\Models\Dispensasi::with('mahasiswa')->where($scope);

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $query->whereHas('mahasiswa', function ($m) use ($q) { $m->where('nm_mahasiswa', 'like', "%{$q}%"); });
        }
        // Rentang: dispensasi yang bersinggungan dengan [start, end]
        if ($start) $query->whereDate('tanggal_selesai', '>=', $start);
        if ($end)   $query->whereDate('tanggal_mulai', '<=', $end);

        $dispensasis = $query->orderByRaw("FIELD(status,'pending','approved','rejected')")
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->appends($request->query());

        $base = \App\Models\Dispensasi::where($scope);
        $counts = [
            'pending'  => (clone $base)->where('status', 'pending')->count(),
            'approved' => (clone $base)->where('status', 'approved')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
        ];

        return view('ruangan_dashboard.dispensasi', compact('ruangan', 'dispensasis', 'status', 'q', 'start', 'end', 'counts'));
    }

    /**
     * Kalender roster ruangan: tiap tanggal menampilkan mahasiswa + shift-nya.
     * Klik event -> biodata mahasiswa (TANPA nomor HP/WA).
     */
    public function kalender(Request $request)
    {
        if (Auth::user()->role !== 'ruangan') {
            abort(403, 'Akses Ditolak.');
        }
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) {
            return abort(404, 'Akun Ruangan belum disetting.');
        }

        $mahasiswaIds = Mahasiswa::where(function ($qq) use ($ruangan) {
            $qq->where('ruangan_id', $ruangan->id)
               ->orWhereHas('roomSequences', function ($s) use ($ruangan) { $s->where('ruangan_id', $ruangan->id); })
               ->orWhereHas('shiftSchedules', function ($s) use ($ruangan) { $s->where('ruangan_id', $ruangan->id); });
        })->pluck('id');

        // Biodata (TANPA no_hp/WA)
        $bio = [];
        foreach (Mahasiswa::with(['mou', 'roomSequences'])->whereIn('id', $mahasiswaIds)->get() as $m) {
            $seqIni = $m->roomSequences->where('ruangan_id', $ruangan->id)->sortByDesc('start_date')->first();
            $keahlian = is_array($m->kompetensi_json) ? array_values(array_filter($m->kompetensi_json)) : [];
            $bio[$m->id] = [
                'nama'     => $m->nm_mahasiswa,
                'prodi'    => $m->prodi ?: '-',
                'instansi' => $m->mou->nama_universitas ?? ($m->univ_asal ?: '-'),
                'tipe'     => strtoupper($m->tipe_mahasiswa ?? 'MAGANG'),
                'status'   => ucfirst($m->status ?? '-'),
                'periode'  => optional($m->tanggal_mulai)->format('d/m/Y') . ' - ' . optional($m->tanggal_berakhir)->format('d/m/Y'),
                'foto'     => $m->foto_path ? asset($m->foto_path) : null,
                'keahlian' => $keahlian,
                'seq_id'   => $seqIni ? $seqIni->id : null,
                'kompetensi_url' => route('kepala_ruangan.mahasiswa.kompetensi', $m->id),
            ];
        }

        $warna = ['pagi' => '#7c1316', 'siang' => '#d97706', 'malam' => '#374151', 'reguler' => '#7c1316', 'jumat' => '#b45309'];
        $events = [];

        // Dari jadwal shift (ruangan shift)
        $liburDates = []; // [mahasiswa_id][tanggal] = true
        foreach (\App\Models\ShiftSchedule::where('ruangan_id', $ruangan->id)->whereIn('mahasiswa_id', $mahasiswaIds)->get() as $s) {
            if (strtolower($s->shift_type) === 'libur') { $liburDates[$s->mahasiswa_id][$s->tanggal] = true; continue; }
            $nama = $bio[$s->mahasiswa_id]['nama'] ?? 'Mahasiswa';
            $events[] = [
                'title' => $nama . ' • ' . $s->shift_type,
                'start' => $s->tanggal,
                'color' => $warna[strtolower($s->shift_type)] ?? '#7c1316',
                'extendedProps' => ['mid' => $s->mahasiswa_id, 'shift' => $s->shift_type],
            ];
        }

        // Ruangan non-shift: hasilkan dari rentang roomSequences (hari kerja)
        if (($ruangan->kategori ?? 'non_shift') === 'non_shift') {
            $seqs = \App\Models\RoomSequence::where('ruangan_id', $ruangan->id)->whereIn('mahasiswa_id', $mahasiswaIds)->get();
            foreach ($seqs as $seq) {
                if (!$seq->start_date || !$seq->end_date) continue;
                foreach (\Carbon\CarbonPeriod::create($seq->start_date, $seq->end_date) as $d) {
                    if ($d->isWeekend()) continue;
                    $tgl = $d->format('Y-m-d');
                    if (isset($liburDates[$seq->mahasiswa_id][$tgl])) continue;
                    $nama = $bio[$seq->mahasiswa_id]['nama'] ?? 'Mahasiswa';
                    $events[] = [
                        'title' => $nama . ' • ' . ($d->dayOfWeekIso == 5 ? 'Jumat' : 'Reguler'),
                        'start' => $tgl,
                        'color' => $d->dayOfWeekIso == 5 ? '#b45309' : '#7c1316',
                        'extendedProps' => ['mid' => $seq->mahasiswa_id, 'shift' => $d->dayOfWeekIso == 5 ? 'Jumat' : 'Reguler'],
                    ];
                }
            }
        }

        return view('ruangan_dashboard.kalender', compact('ruangan', 'events', 'bio'));
    }

    /** Apakah mahasiswa ini berada di bawah ruangan Karu ini. */
    private function karuBoleh($ruangan, $mahasiswa)
    {
        if (!$ruangan || !$mahasiswa) return false;
        if ((int) $mahasiswa->ruangan_id === (int) $ruangan->id) return true;
        if ($mahasiswa->roomSequences()->where('ruangan_id', $ruangan->id)->exists()) return true;
        if ($mahasiswa->shiftSchedules()->where('ruangan_id', $ruangan->id)->exists()) return true;
        return false;
    }

    /** Karu HANYA boleh kelola kompetensi/keahlian mahasiswa (bukan biodata). */
    public function editKompetensi($id)
    {
        if (Auth::user()->role !== 'ruangan') abort(403, 'Akses Ditolak.');
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        $mahasiswa = Mahasiswa::findOrFail($id);
        if (!$this->karuBoleh($ruangan, $mahasiswa)) abort(403, 'Mahasiswa ini bukan di ruangan Anda.');

        $kompetensi = is_array($mahasiswa->kompetensi_json) ? array_values(array_filter($mahasiswa->kompetensi_json)) : [];

        return view('ruangan_dashboard.kelola_kompetensi', compact('mahasiswa', 'ruangan', 'kompetensi'));
    }

    /** Simpan daftar kompetensi mahasiswa (kompetensi_json). */
    public function updateKompetensi(Request $request, $id)
    {
        if (Auth::user()->role !== 'ruangan') abort(403, 'Akses Ditolak.');
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        $mahasiswa = Mahasiswa::findOrFail($id);
        if (!$this->karuBoleh($ruangan, $mahasiswa)) abort(403, 'Mahasiswa ini bukan di ruangan Anda.');

        $request->validate([
            'kompetensi'   => 'nullable|array',
            'kompetensi.*' => 'nullable|string|max:255',
        ]);

        $list = collect($request->input('kompetensi', []))
            ->map(function ($k) { return trim((string) $k); })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $mahasiswa->kompetensi_json = empty($list) ? null : $list;
        $mahasiswa->save();

        return redirect()->route('kepala_ruangan.dashboard')->with('success', 'Kompetensi mahasiswa berhasil diperbarui.');
    }

 public function simpanNilai(Request $request, $id)
    {
        // 1. Validasi Input (indikator dinamis per ruangan)
        $request->validate([
            'evaluasi' => 'nullable|array',
            'evaluasi.nilai.*' => 'nullable|numeric|min:0|max:100',
            'evaluasi.catatan' => 'nullable|string',
        ]);

        // 2. Cek Akses Ruangan
        $ruangan = Ruangan::where('user_id', Auth::id())->first();
        if (!$ruangan) {
            return abort(403, 'Anda tidak memiliki akses ruangan.');
        }

        $mahasiswa = Mahasiswa::findOrFail($id);

        // 3. Cek Otorisasi Mahasiswa
        $isAuthorized = ($mahasiswa->ruangan_id === $ruangan->id) ||
            $mahasiswa->roomSequences()->where('ruangan_id', $ruangan->id)->exists() ||
            $mahasiswa->shiftSchedules()->where('ruangan_id', $ruangan->id)->exists();

        if (!$isAuthorized) {
            return abort(403, 'Akses Ditolak. Mahasiswa ini tidak memiliki riwayat magang di ruangan Anda.');
        }

        // 4. Slot penilaian: ruangan ini (+ stase bila jadwalnya ber-stase). Default slot pertama.
        $slots = $mahasiswa->slotPenilaian($ruangan->id);
        $minta = (string) $request->input('slot', '');
        $slot = $minta !== '' ? $slots->firstWhere('kunci', $minta) : $slots->first();
        if (!$slot) {
            // Slot bukan milik ruangan ini / jadwal berubah: jangan sampai menimpa nilai stase lain
            return back()->with('error', 'Stase yang dinilai tidak ditemukan di jadwal ruangan ini. Muat ulang halaman lalu coba lagi.');
        }
        $kunci = $slot['kunci'];
        $kunciLama = $slot['kunci_baca'];   // nilai lama tanpa stase dipindah ke kunci stase saat disimpan

        $nilaiJson = $mahasiswa->petaNilaiRuangan();     // nilai akhir (untuk sertifikat)
        $evaluasiJson = $mahasiswa->petaNilaiEvaluasi(); // nilai detail per indikator
        if ($kunciLama !== $kunci) { unset($nilaiJson[$kunciLama], $evaluasiJson[$kunciLama]); }

        // 5. Hitung nilai akhir = RATA-RATA semua indikator yang diisi
        $evalInput  = $request->input('evaluasi', []);
        $nilaiItems = $evalInput['nilai'] ?? [];   // { "<nama indikator>": nilai }
        $catatan    = $evalInput['catatan'] ?? null;

        // Hanya terima indikator milik mahasiswa ini: poin dari kampus bila ada, selain itu indikator ruangan
        $boleh = collect($mahasiswa->indikatorPenilaianUntuk($this->indikatorRuangan($ruangan->id)))
            ->map(function ($i) { return (string) $i->nama; })->flip();

        $numeric = [];
        foreach ((is_array($nilaiItems) ? $nilaiItems : []) as $nama => $v) {
            if (!$boleh->has((string) $nama)) continue;
            if ($v !== null && $v !== '' && is_numeric($v)) {
                $numeric[$nama] = (float) $v;
            }
        }

        if (empty($numeric)) {
            // Tidak ada nilai terisi -> hapus evaluasi ruangan ini
            unset($nilaiJson[$kunci]);
            unset($evaluasiJson[$kunci]);
            $pesan = 'Evaluasi ' . ($slot['stase'] ? 'stase ' . $slot['stase'] : 'ruangan ini') . ' dihapus (tidak ada nilai terisi).';
        } else {
            $rata = round(array_sum($numeric) / count($numeric), 1);
            $nilaiJson[$kunci] = $rata; // nilai akhir untuk sertifikat (rata-rata)

            $simpanEval = $numeric; // { nama: nilai }
            if ($catatan !== null && $catatan !== '') $simpanEval['catatan'] = $catatan;
            $evaluasiJson[$kunci] = $simpanEval;

            $pesan = 'Evaluasi' . ($slot['stase'] ? ' stase ' . $slot['stase'] : '') . ' disimpan. Nilai akhir (rata-rata) = ' . $rata . '.';
        }

        // 6. Simpan Kembali ke Database
        $mahasiswa->nilai_ruangan_json = empty($nilaiJson) ? null : $nilaiJson;
        $mahasiswa->nilai_evaluasi = empty($evaluasiJson) ? null : $evaluasiJson;
        $mahasiswa->save();
        
        return back()->with('success', $pesan);
    }
}