<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\Absensi;
use App\Models\Ruangan;
use App\Models\RoomSequence;
use App\Models\ShiftSchedule;
use App\Models\Mou;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswas';

    // 1. FILLABLE (PASTIKAN 'is_edited' ADA)
    protected $fillable = [
        'user_id',
        'nm_mahasiswa',
        'mou_id',
        'prodi',
        'no_hp',
        'nm_ruangan',     // Field legacy (opsional jika sudah pakai roomSequences)
        'ruangan_id',     // Ruangan Master
        'status',
        'share_token',
        'tanggal_mulai',
        'tipe_mahasiswa',
        'tanggal_berakhir',
        'weekend_aktif',
        'foto_path',
        'is_edited',          
        'is_id_card_approved',
        'nilai_karu',
        'nilai_ruangan_json',
        'nilai_evaluasi',
        'kompetensi_json',
        'kompetensi_dimiliki_json',
        'poin_penilaian_json',
        'evaluasi_at',
    ];

    protected $appends = ['sisa_hari', 'absensi_percentage', 'statistik'];

    protected $casts = [
        'weekend_aktif' => 'boolean',
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
        'is_edited' => 'boolean',
        'nilai_evaluasi' => 'array',
        'nilai_ruangan_json' => 'array',
        'kompetensi_json' => 'array',
        'kompetensi_dimiliki_json' => 'array',
        'poin_penilaian_json' => 'array',
    ];

    public const STATUS_ACTIVE = 'aktif';
    public const STATUS_INACTIVE = 'nonaktif';

    // 2. BOOT (UUID TOKEN)
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->share_token)) {
                $model->share_token = (string) Str::uuid();
            }
        });
    }

    // --- SCOPES ---
    /**
     * Indikator penilaian untuk mahasiswa ini: poin dari kampus (poin_penilaian_json) bila ada,
     * selain itu indikator ruangan apa adanya.
     */
    public function indikatorPenilaianUntuk($indikatorRuangan)
    {
        $poin = $this->poin_penilaian_json;
        if (!is_array($poin) || empty($poin)) return $indikatorRuangan;

        $list = collect($poin)->map(function ($p) {
            $nama = trim((string) (is_array($p) ? ($p['nama'] ?? '') : $p));
            if ($nama === '') return null;
            $kat = is_array($p) ? trim((string) ($p['kategori'] ?? '')) : '';
            return (object) ['nama' => $nama, 'kategori' => $kat !== '' ? $kat : 'Penilaian Kampus', 'dari_kampus' => true];
        })->filter()->values();

        return $list->isNotEmpty() ? $list : $indikatorRuangan;
    }

    /** Apakah penilaian mahasiswa ini memakai poin dari kampus. */
    public function pakaiPoinKampus(): bool
    {
        return $this->indikatorPenilaianUntuk(null) !== null;
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    // =========================================================================
    // 3. DEFINISI RELASI (RELATIONSHIPS)
    // =========================================================================
    
    public function user() 
    { 
        return $this->belongsTo(\App\Models\User::class); 
    }

    public function absensis() 
    { 
        return $this->hasMany(Absensi::class, 'mahasiswa_id'); 
    }

    public function mou() 
    { 
        return $this->belongsTo(Mou::class, 'mou_id'); 
    }

    public function ruangan() 
    { 
        return $this->belongsTo(Ruangan::class, 'ruangan_id'); 
    }
    
    public function roomSequences()
    {
        return $this->hasMany(RoomSequence::class, 'mahasiswa_id');
    }

    public function shiftSchedules()
    {
        return $this->hasMany(ShiftSchedule::class, 'mahasiswa_id');
    }
// Tambahkan di dalam class Mahasiswa
public function dispensasis()
{
    return $this->hasMany(Dispensasi::class, 'mahasiswa_id');
}
    // =========================================================================
    // 4. ACCESSORS (LOGIKA HITUNGAN PINTAR)
    // =========================================================================

    /**
     * Menghitung Statistik Lengkap (Hadir, Alpha, Target, Sisa)
     * Mengabaikan hari dengan Shift = 'Libur'
     */
   /**
     * Menghitung Statistik Lengkap (Hadir, Alpha, Target, Sisa)
     * Sistem Poin: Hadir=1, Dispensasi Biasa=1, Terlambat=0.9, Dispensasi Lupa Pulang (ACC)=0.9,
     * Lupa absen pulang yang BELUM di-ACC=0 (masuk Alfa, berketerangan), Alfa=0.
     */
    public function getStatistikAttribute()
    {
        return (object) $this->hitungKehadiran()['stat'];
    }

    /**
     * Kalender kehadiran harian (SATU SUMBER untuk semua dashboard).
     * [ 'YYYY-MM-DD' => ['status' => hadir|terlambat|izin|alpha|belum|libur, 'label' => ...] ]
     */
    public function getKalenderKehadiranAttribute()
    {
        return $this->hitungKehadiran()['kalender'];
    }

    /**
     * SATU-SATUNYA logika perhitungan kehadiran (statistik + kalender).
     * Dipakai oleh getStatistikAttribute, getKalenderKehadiranAttribute,
     * getAbsensiPercentageAttribute, dan semua dashboard/sertifikat.
     *
     * Bobot: hadir normal / dispensasi biasa = 1 (100%), dispensasi terlambat = 0.9 (90%).
     * Hari ini TIDAK dihitung alpha sampai hari berakhir (status 'belum').
     */
    public function hitungKehadiran($scopeDates = null)
    {
        // $scopeDates: null = seluruh periode magang (overall); array 'Y-m-d' = batasi ke tanggal itu
        // (dipakai dashboard kepala ruangan untuk performa per-ruangan, formula tetap sama).
        $scope = is_array($scopeDates) ? array_flip($scopeDates) : null;

        $default = [
            'hadir' => 0, 'hadir_fisik' => 0, 'dispensasi_biasa' => 0, 'dispensasi_terlambat' => 0,
            'lupa_pulang' => 0, 'alpha' => 0, 'target_sekarang' => 0, 'target_total' => 0, 'sisa_kerja' => 0,
        ];

        if (!$this->tanggal_mulai || !$this->tanggal_berakhir) {
            return ['stat' => $default, 'kalender' => []];
        }

        try {
            $startStr = optional($this->tanggal_mulai)->format('Y-m-d');
            $endStr   = optional($this->tanggal_berakhir)->format('Y-m-d');
            $todayStr = now()->format('Y-m-d');

            // Pakai relasi yang sudah di-eager-load bila ada (hindari N+1 di dashboard ruangan)
            $shiftMap = ($this->relationLoaded('shiftSchedules') ? $this->shiftSchedules : $this->shiftSchedules()->get())
                        ->pluck('shift_type', 'tanggal')->toArray();

            // Peta kategori ruangan per tanggal (dari roomSequences) -> menentukan rezim hari kerja.
            // Rezim shift: hari kerja HANYA bila ada shift nyata yang di-roster (selaras dgn kalender).
            // Rezim non_shift (reguler): hari kerja = hari biasa, weekend libur (kecuali weekend_aktif).
            $kategoriByDate = [];
            foreach ($this->roomSequences as $seq) {
                if (!$seq->ruangan || !$seq->start_date || !$seq->end_date) continue;
                $kat = $seq->ruangan->kategori ?? 'non_shift';
                foreach (\Carbon\CarbonPeriod::create($seq->start_date, $seq->end_date) as $d) {
                    $kategoriByDate[$d->format('Y-m-d')] = $kat;
                }
            }
            $pakaiRoomSeq = !empty($kategoriByDate);

            // Peta dispensasi approved (biasa / terlambat / lupa_pulang) per tanggal
            $dispBiasa = [];
            $dispTerlambat = [];
            $dispLupaPulang = []; // dispensasi lupa pulang yang di-ACC (bobot 90%, sama seperti terlambat)
            $dispApproved = $this->relationLoaded('dispensasis')
                ? $this->dispensasis->where('status', 'approved')
                : $this->dispensasis()->where('status', 'approved')->get();
            foreach ($dispApproved as $disp) {
                foreach (\Carbon\CarbonPeriod::create(\Carbon\Carbon::parse($disp->tanggal_mulai), \Carbon\Carbon::parse($disp->tanggal_selesai)) as $dt) {
                    $tgl = $dt->format('Y-m-d');
                    $kat = strtolower($disp->kategori);
                    if ($kat === 'terlambat') $dispTerlambat[$tgl] = true;
                    elseif ($kat === 'lupa_pulang') $dispLupaPulang[$tgl] = true;
                    else $dispBiasa[$tgl] = true;
                }
            }

            // Tanggal tap masuk aktual, dan tanggal sesi yang SUDAH checkout (keluar)
            $tappedIn = [];
            $keluarDates = [];
            foreach ($this->absensis as $absen) {
                if ($absen->type === 'masuk' && $absen->created_at) {
                    $tappedIn[$absen->created_at->format('Y-m-d')] = true;
                } elseif ($absen->type === 'keluar' && $absen->jam_masuk) {
                    // Sesi dianggap lengkap berdasarkan TANGGAL MASUK sesi tsb (aman untuk backdate)
                    $keluarDates[\Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d')] = true;
                }
            }

            $targetTotal = 0; $targetSekarang = 0;
            $poinHadir = 0; $hadirFisik = 0; $totalBiasa = 0; $totalTerlambat = 0; $alpha = 0; $lupaPulang = 0;
            $kalender = [];

            foreach (\Carbon\CarbonPeriod::create($startStr, $endStr) as $dt) {
                $tgl = $dt->format('Y-m-d');

                // Scope per-ruangan: lewati tanggal di luar penugasan ruangan tsb
                if ($scope !== null && !isset($scope[$tgl])) continue;

                $shiftType = $shiftMap[$tgl] ?? null;

                // Hari libur / akhir pekan (tidak wajib) — ikut rezim ruangan hari itu
                if ($pakaiRoomSeq) {
                    $katHari = $kategoriByDate[$tgl] ?? null;
                    if ($katHari === null) {
                        // Tidak ditugaskan ke ruangan mana pun pada tanggal ini -> libur
                        $isLibur = true;
                    } elseif ($katHari === 'non_shift') {
                        $isLibur = ($shiftType === 'Libur') || (!$shiftType && !$this->weekend_aktif && $dt->isWeekend());
                    } else {
                        // Rezim shift: hanya hari dgn shift nyata yang dihitung kerja
                        $isLibur = ($shiftType === null || $shiftType === 'Libur');
                    }
                } else {
                    // Fallback lama (mahasiswa tanpa roomSequences)
                    $isLibur = ($shiftType === 'Libur') || (!$shiftType && !$this->weekend_aktif && $dt->isWeekend());
                }
                if ($isLibur) {
                    $kalender[$tgl] = ['status' => 'libur', 'label' => 'Libur'];
                    continue;
                }

                $targetTotal++;

                // Masa depan (belum sampai hari ini)
                if ($tgl > $todayStr) {
                    $kalender[$tgl] = ['status' => 'future', 'label' => '-'];
                    continue;
                }

                $targetSekarang++;

                if (isset($dispBiasa[$tgl])) {
                    $poinHadir += 1; $totalBiasa++;
                    $kalender[$tgl] = ['status' => 'izin', 'label' => 'Izin/Dispensasi'];
                } elseif (isset($dispTerlambat[$tgl])) {
                    $poinHadir += 0.9; $totalTerlambat++;
                    $kalender[$tgl] = ['status' => 'terlambat', 'label' => 'Dispensasi Terlambat (90%)'];
                } elseif (isset($dispLupaPulang[$tgl])) {
                    // Dispensasi lupa pulang di-ACC: bobot 90% (digabung ke bucket terlambat untuk agregat)
                    $poinHadir += 0.9; $totalTerlambat++;
                    $kalender[$tgl] = ['status' => 'terlambat', 'label' => 'Dispensasi Lupa Pulang (90%)'];
                } elseif (isset($tappedIn[$tgl])) {
                    if (isset($keluarDates[$tgl]) || $tgl === $todayStr) {
                        // Lengkap (ada checkout), atau hari ini (masih bisa checkout) -> hadir penuh
                        $poinHadir += 1; $hadirFisik++;
                        $kalender[$tgl] = ['status' => 'hadir', 'label' => 'Hadir'];
                    } else {
                        // Tap masuk tapi tidak pernah checkout (hari lampau) & belum ada dispensasi lupa pulang
                        // -> MASUK ALFA (0 poin), tetapi diberi keterangan "Lupa Absen Pulang".
                        $alpha++; $lupaPulang++;
                        $kalender[$tgl] = ['status' => 'alpha', 'label' => 'Alpha (Lupa Absen Pulang)'];
                    }
                } elseif ($tgl === $todayStr) {
                    // Hari ini belum berakhir -> jangan hitung alpha
                    $targetSekarang--;
                    $kalender[$tgl] = ['status' => 'belum', 'label' => 'Belum absen (hari ini)'];
                } else {
                    $alpha++;
                    $kalender[$tgl] = ['status' => 'alpha', 'label' => 'Alpha'];
                }
            }

            return [
                'stat' => [
                    'hadir' => $poinHadir,
                    'hadir_fisik' => $hadirFisik,
                    'dispensasi_biasa' => $totalBiasa,
                    'dispensasi_terlambat' => $totalTerlambat,
                    'lupa_pulang' => $lupaPulang,
                    'alpha' => $alpha,
                    'target_sekarang' => $targetSekarang,
                    'target_total' => $targetTotal,
                    'sisa_kerja' => max(0, $targetTotal - $targetSekarang),
                ],
                'kalender' => $kalender,
            ];
        } catch (\Exception $e) {
            return ['stat' => $default, 'kalender' => []];
        }
    }

    /**
     * Menghitung Persentase Kehadiran
     */
    /**
     * Menghitung Persentase Kehadiran
     */
    /**
     * SATU SUMBER kalender (jadwal shift/ruangan + realisasi absensi + dispensasi).
     * Dipakai dashboard mahasiswa & halaman detail admin agar kalendernya identik.
     */
    public function kalenderEvents()
    {
        $events = [];
        $today = now()->format('Y-m-d');
        $manualShifts = $this->shiftSchedules->keyBy('tanggal');
        $liburDates = [];

        // A/B. JADWAL (ruangan non-shift & shift)
        foreach ($this->roomSequences as $seq) {
            if (!$seq->ruangan) continue;
            $kategoriRuangan = $seq->ruangan->kategori ?? 'non_shift';
            $ruangName = $seq->ruangan->nm_ruangan;
            $customShifts = $seq->ruangan->roomShifts->keyBy('nama_shift');

            foreach (\Carbon\CarbonPeriod::create($seq->start_date, $seq->end_date) as $dt) {
                $dStr = $dt->format('Y-m-d');
                $dayOfWeek = $dt->dayOfWeekIso;

                if ($kategoriRuangan === 'non_shift') {
                    if ($dt->isWeekend() && !$this->weekend_aktif) {
                        $liburDates[$dStr] = true;
                        $events[] = ['title' => 'LIBUR', 'start' => $dStr, 'color' => '#6c757d', 'extendedProps' => ['jam' => 'Sabtu/Minggu', 'ruang' => $ruangName, 'type' => 'jadwal']];
                        continue;
                    }
                    $shiftName = ($dayOfWeek == 5) ? 'Jumat' : 'Reguler';
                    $jam = ($dayOfWeek == 5) ? '07:00 - 11:30' : '07:15 - 15:30';
                    if (isset($customShifts[$shiftName])) {
                        $jam = \Carbon\Carbon::parse($customShifts[$shiftName]->jam_masuk)->format('H:i') . ' - ' .
                               \Carbon\Carbon::parse($customShifts[$shiftName]->jam_keluar)->format('H:i');
                    }
                    $events[] = ['title' => $shiftName, 'start' => $dStr, 'color' => '#7c1316', 'extendedProps' => ['jam' => $jam, 'ruang' => $ruangName, 'type' => 'jadwal']];
                } else {
                    if (isset($manualShifts[$dStr])) {
                        $type = $manualShifts[$dStr]->shift_type;
                        if ($type === 'Libur') {
                            $liburDates[$dStr] = true;
                            $jamShift = 'Istirahat'; $color = '#6c757d';
                        } else {
                            $color = '#7c1316'; $jamShift = 'Jam Default';
                            if (isset($customShifts[$type])) {
                                $jamShift = \Carbon\Carbon::parse($customShifts[$type]->jam_masuk)->format('H:i') . ' - ' .
                                            \Carbon\Carbon::parse($customShifts[$type]->jam_keluar)->format('H:i');
                            } elseif ($type == 'Pagi') $jamShift = '07:00 - 14:00';
                            elseif ($type == 'Siang') $jamShift = '14:00 - 21:00';
                            elseif ($type == 'Malam') $jamShift = '21:00 - 07:00';
                        }
                        $events[] = ['title' => ucfirst($type), 'start' => $dStr, 'color' => $color, 'extendedProps' => ['jam' => $jamShift, 'ruang' => $ruangName, 'type' => 'jadwal']];
                    }
                }
            }
        }

        // C. REALISASI ABSENSI
        // Satu sumber dengan hitungKehadiran(): masuk dipetakan ke tanggal tap (created_at),
        // keluar dipetakan ke tanggal SESI (jam_masuk) agar shift malam yang checkout
        // lewat tengah malam tetap berpasangan di tanggal yang sama (bukan dianggap LUPA).
        $masukByDate = [];
        $keluarBySession = [];
        foreach ($this->absensis as $absen) {
            if ($absen->type === 'masuk' && $absen->created_at) {
                $masukByDate[$absen->created_at->format('Y-m-d')] = $absen;
            } elseif ($absen->type === 'keluar' && $absen->jam_masuk) {
                $keluarBySession[\Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d')] = $absen;
            }
        }
        // Tanggal yang punya dispensasi "lupa pulang" di-ACC: jangan dicat merah LUPA lagi (sudah diurus)
        $lupaPulangDispDates = [];
        foreach ($this->dispensasis()->where('status', 'approved')->where('kategori', 'lupa_pulang')->get() as $d) {
            foreach (\Carbon\CarbonPeriod::create($d->tanggal_mulai, $d->tanggal_selesai) as $dt) {
                $lupaPulangDispDates[$dt->format('Y-m-d')] = true;
            }
        }
        foreach ($masukByDate as $date => $masuk) {
            $hasKeluar = $keluarBySession[$date] ?? null;
            if ($hasKeluar) {
                $cM = \Carbon\Carbon::parse($masuk->jam_masuk);
                $cK = \Carbon\Carbon::parse($hasKeluar->jam_keluar);
                $jamM = $cM->format('H:i');
                $jamK = $cK->format('H:i');
                // Checkout lewat tengah malam (shift malam): tandai +N hari biar jelas
                $lintasHari = $cK->toDateString() > $cM->toDateString();
                if ($lintasHari) {
                    $selisihHari = (int) \Carbon\Carbon::parse($cM->toDateString())
                        ->diffInDays(\Carbon\Carbon::parse($cK->toDateString()), true);
                    $jamK .= ' (+' . $selisihHari . ' hari)';
                }
                $events[] = ['title' => 'HADIR', 'start' => $date, 'color' => '#198754', 'extendedProps' => ['jam' => "$jamM - $jamK", 'ruang' => $lintasHari ? 'Hadir • Shift Malam' : 'Absen', 'type' => 'absen']];
            } elseif (isset($lupaPulangDispDates[$date])) {
                // Lupa pulang sudah diajukan & di-ACC -> tampil sebagai dispensasi (bukan LUPA merah)
                $events[] = ['title' => 'DISPEN', 'start' => $date, 'color' => '#d97706', 'extendedProps' => ['jam' => \Carbon\Carbon::parse($masuk->jam_masuk)->format('H:i') . ' - (ACC)', 'ruang' => 'Dispen Lupa Pulang', 'type' => 'izin']];
            } else {
                $isToday = $date == $today;
                $events[] = ['title' => $isToday ? 'KERJA' : 'LUPA', 'start' => $date, 'color' => $isToday ? '#ffc107' : '#dc3545', 'extendedProps' => ['jam' => \Carbon\Carbon::parse($masuk->jam_masuk)->format('H:i') . ' - ?', 'ruang' => $isToday ? 'Belum checkout' : 'Lupa Pulang', 'type' => 'absen']];
            }
        }

        // D. DISPENSASI (lupa_pulang sudah dirender di bagian C, jadi dilewati di sini)
        $katLabel = ['biasa' => 'Izin / Sakit', 'terlambat' => 'Dispen Terlambat'];
        foreach ($this->dispensasis()->where('status', 'approved')->get() as $dispen) {
            if (strtolower($dispen->kategori) === 'lupa_pulang') continue;
            $events[] = [
                'title' => 'IZIN', 'start' => $dispen->tanggal_mulai,
                'end'   => \Carbon\Carbon::parse($dispen->tanggal_selesai)->addDay()->format('Y-m-d'),
                'color' => '#d97706',
                'extendedProps' => ['jam' => $katLabel[strtolower($dispen->kategori)] ?? 'Dispensasi', 'ruang' => 'Dispensasi', 'type' => 'izin'],
            ];
        }

        return $events;
    }

    public function getAbsensiPercentageAttribute()
    {
        $stat = $this->statistik; 
        
        if ($stat->target_sekarang == 0) return 0; // Hindari division by zero

        // Rumus: (Total Poin / Target Hari) * 100
        $percentage = ($stat->hadir / $stat->target_sekarang) * 100;
        
        // Dibulatkan 1 angka di belakang koma (misal: 88.5%)
        return round(min($percentage, 100), 1); 
    }

    /**
     * Ruangan rolling periode ini yang belum diinput nilainya oleh karu (nama ruangan, + stase bila ada).
     * Data lama tanpa nilai per ruangan tetapi punya nilai_karu dianggap sudah lengkap.
     */
    public function ruanganBelumDinilai()
    {
        $nilai = $this->petaNilaiRuangan();
        if (empty($nilai) && $this->nilai_karu !== null && $this->nilai_karu !== '') return collect();

        return $this->slotPenilaian()->filter(fn ($s) => $s['dari_jadwal'] && $s['nilai'] === null)
            ->pluck('label')->values();
    }

    // --- STASE & SLOT PENILAIAN ---
    // Nilai karu disimpan per "slot": ruangan tanpa stase -> kunci "12" (format lama),
    // ruangan dengan stase -> kunci "12|KMB". Ruangan sama bisa dinilai lagi di stase berbeda.

    /** Rapikan teks stase; kosong = null. */
    public static function rapikanStase($v): ?string
    {
        $v = trim(preg_replace('/\s+/u', ' ', (string) $v));
        return $v === '' ? null : mb_substr($v, 0, 100);
    }

    /** Kunci nilai untuk ruangan (+ stase). Tanpa stase = id ruangan saja (kompatibel data lama). */
    public static function kunciNilai($ruanganId, $stase = null): string
    {
        $s = self::rapikanStase($stase);
        return $s === null ? (string) (int) $ruanganId : (int) $ruanganId . '|' . mb_strtoupper($s);
    }

    /** Saran isian stase (datalist): contoh umum + yang pernah dipakai. */
    public static function daftarStase(): array
    {
        $umum = ['KMB', 'Gadar', 'Manajemen', 'Maternitas', 'Anak', 'Jiwa', 'Komunitas', 'Gerontik', 'Keluarga'];
        try {
            $pakai = RoomSequence::whereNotNull('stase')->distinct()->pluck('stase')
                ->merge(BookingRuangan::whereNotNull('stase')->distinct()->pluck('stase'))->all();
        } catch (\Throwable $e) { $pakai = []; }
        $hasil = [];
        foreach (array_merge($umum, $pakai) as $v) {
            $v = self::rapikanStase($v);
            if ($v !== null) $hasil[mb_strtoupper($v)] ??= $v;
        }
        return array_values($hasil);
    }

    /** Id ruangan dari kunci nilai ("12" atau "12|KMB"). */
    public static function ruanganDariKunci($kunci): int
    {
        return (int) explode('|', (string) $kunci, 2)[0];
    }

    /** Stase dari kunci nilai (null bila tanpa stase). */
    public static function staseDariKunci($kunci): ?string
    {
        $p = explode('|', (string) $kunci, 2);
        return isset($p[1]) && $p[1] !== '' ? $p[1] : null;
    }

    /** Label tampilan: "PICU · Stase KMB". */
    public static function labelSlot(?string $namaRuangan, ?string $stase): string
    {
        $n = $namaRuangan ?: 'Ruangan';
        return $stase ? $n . ' · Stase ' . $stase : $n;
    }

    public function petaNilaiRuangan(): array
    {
        $n = is_string($this->nilai_ruangan_json) ? json_decode($this->nilai_ruangan_json, true) : ($this->nilai_ruangan_json ?? []);
        return is_array($n) ? $n : [];
    }

    public function petaNilaiEvaluasi(): array
    {
        $e = is_string($this->nilai_evaluasi) ? json_decode($this->nilai_evaluasi, true) : ($this->nilai_evaluasi ?? []);
        return is_array($e) ? $e : [];
    }

    /**
     * Daftar slot penilaian mahasiswa, urut tanggal: satu per (ruangan, stase) dari jadwal ruangan,
     * ditambah kunci nilai yang tidak ada di jadwal (data lama). Tiap slot:
     *   kunci, kunci_baca (kunci tempat nilai tersimpan; nilai lama tanpa stase dibaca untuk stase pertama
     *   ruangan itu), ruangan_id, nama_ruangan, stase, label, mulai, selesai, nilai, evaluasi, dari_jadwal.
     * $ruanganId: hanya slot ruangan itu (tanpa jadwal -> satu slot tanpa stase).
     */
    public function slotPenilaian(?int $ruanganId = null)
    {
        $nilai = $this->petaNilaiRuangan();
        $eval  = $this->petaNilaiEvaluasi();
        $ada   = fn ($k) => array_key_exists($k, $nilai) || array_key_exists($k, $eval);

        $slots = [];
        foreach ($this->roomSequences->sortBy('start_date') as $seq) {
            if (!$seq->ruangan_id) continue;
            $k = self::kunciNilai($seq->ruangan_id, $seq->stase);
            if (!isset($slots[$k])) {
                $slots[$k] = [
                    'kunci' => $k, 'kunci_baca' => $k, 'ruangan_id' => (int) $seq->ruangan_id,
                    'nama_ruangan' => optional($seq->ruangan)->nm_ruangan, 'stase' => self::rapikanStase($seq->stase),
                    'mulai' => $seq->start_date, 'selesai' => $seq->end_date, 'dari_jadwal' => true,
                ];
            } else {
                if ($seq->end_date > $slots[$k]['selesai']) $slots[$k]['selesai'] = $seq->end_date;
            }
        }

        // Kunci tersimpan yang bukan slot jadwal
        $namaRuangan = null;
        $kunciSimpan = array_unique(array_map('strval', array_merge(array_keys($nilai), array_keys($eval))));
        foreach ($kunciSimpan as $k) {
            if (isset($slots[$k]) || self::ruanganDariKunci($k) <= 0) continue;
            $rid = self::ruanganDariKunci($k);
            if (self::staseDariKunci($k) === null) {
                // Nilai lama tanpa stase: pakai untuk slot stase pertama ruangan itu yang belum bernilai sendiri
                $calon = collect($slots)->first(fn ($s) => $s['ruangan_id'] === $rid && $s['kunci_baca'] === $s['kunci'] && !$ada($s['kunci']));
                if ($calon) { $slots[$calon['kunci']]['kunci_baca'] = $k; continue; }
            }
            $namaRuangan ??= \App\Models\Ruangan::pluck('nm_ruangan', 'id');
            $slots[$k] = [
                'kunci' => $k, 'kunci_baca' => $k, 'ruangan_id' => $rid,
                'nama_ruangan' => $namaRuangan[$rid] ?? null, 'stase' => self::staseDariKunci($k),
                'mulai' => null, 'selesai' => null, 'dari_jadwal' => false,
            ];
        }

        $hasil = collect($slots)->map(function ($s) use ($nilai, $eval) {
            $v = $nilai[$s['kunci_baca']] ?? null;
            $e = $eval[$s['kunci_baca']] ?? [];
            $s['nilai'] = ($v === '' ? null : $v);
            $s['evaluasi'] = is_array($e) ? $e : [];
            $s['label'] = self::labelSlot($s['nama_ruangan'] ?: ('Ruangan #' . $s['ruangan_id']), $s['stase']);
            return $s;
        })->values();

        if ($ruanganId !== null) {
            $hasil = $hasil->where('ruangan_id', (int) $ruanganId)->values();
            if ($hasil->isEmpty()) {
                $k = (string) (int) $ruanganId;
                $v = $nilai[$k] ?? null;
                $hasil = collect([[
                    'kunci' => $k, 'kunci_baca' => $k, 'ruangan_id' => (int) $ruanganId,
                    'nama_ruangan' => null, 'stase' => null, 'mulai' => null, 'selesai' => null, 'dari_jadwal' => false,
                    'nilai' => ($v === '' ? null : $v), 'evaluasi' => is_array($eval[$k] ?? null) ? $eval[$k] : [],
                    'label' => 'Ruangan ini',
                ]]);
            }
        }
        return $hasil;
    }

    // --- HELPER ATTRIBUTES ---

    public function getUnivAsalAttribute()
    {
        return $this->mou ? ($this->mou->nama_instansi ?? $this->mou->nama_universitas) : null;
    }

    public function getJadwalAktifAttribute()
    {
        $today = \Carbon\Carbon::now()->toDateString();
        return $this->roomSequences()
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date', 'desc')
            ->first();
    }

    public function getSisaHariAttribute()
    {
        if (empty($this->tanggal_berakhir)) return '-';

        try {
            $today = \Carbon\Carbon::now()->startOfDay();
            $endDate = \Carbon\Carbon::parse($this->tanggal_berakhir)->startOfDay();

            if ($today->gt($endDate)) return 'Selesai';

            $diff = (int) $today->diffInDays($endDate, true);
            return ($diff === 0) ? 'Hari Terakhir' : $diff . ' Hari';
        } catch (\Exception $e) {
            return '-';
        }
    }
/**
     * Mendapatkan Nilai Karu Final 
     * Aturan: Total Nilai dibagi dengan TOTAL RUANGAN UNIK yang dijadwalkan.
     */
    public function getNilaiKaruFinalAttribute()
    {
        // Pembagi = jumlah slot penilaian di jadwal (ruangan unik; ruangan dengan stase berbeda dihitung per stase)
        $nilai = $this->petaNilaiRuangan();
        if (!empty($nilai)) {
            $totalNilai = array_sum(array_filter($nilai, 'is_numeric'));
            $totalSlot = $this->slotPenilaian()->where('dari_jadwal', true)->count();
            $pembagi = $totalSlot > 0 ? $totalSlot : count($nilai);
            return $pembagi > 0 ? round($totalNilai / $pembagi, 1) : 0;
        }

        // Fallback: Jika JSON kosong, gunakan nilai_karu lama yang murni angka
        $rawNilaiKaru = $this->nilai_karu ?? 0;
        return is_numeric($rawNilaiKaru) ? (float) $rawNilaiKaru : 0;
    }
    // Mendapatkan Nama Ruangan Saat Ini (Cek Rolling dulu, baru Master)
    public function getNamaRuanganSaatIniAttribute()
    {
        $jadwal = $this->jadwal_aktif;
        if($jadwal && $jadwal->ruangan) {
            return $jadwal->ruangan->nm_ruangan;
        }
        
        if ($this->ruangan) {
            return $this->ruangan->nm_ruangan ?? $this->ruangan->nama_ruangan;
        }

        return $this->nm_ruangan ?? '-';
    }
    
    // Mendapatkan Object Ruangan Aktif
    public function getRuanganAktifAttribute()
    {
        $jadwal = $this->jadwal_aktif;
        if ($jadwal) {
            return $jadwal->ruangan;
        }
        return $this->ruangan; 
    }
}