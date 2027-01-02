<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Mahasiswa;
use App\Models\RoomSequence;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Rekap Absensi Janggal (admin): mencari pola absen yang tidak wajar dari data GPS.
 *
 *  - Dugaan lokasi palsu : titik GPS persis sama dipakai berulang + akurasi <= AKURASI_CURIGA (ciri Fake GPS)
 *  - Titik berulang       : titik persis sama berulang dengan akurasi biasa (bisa lokasi Wi-Fi, perlu dicek bila sering)
 *  - Titik dipakai bersama: titik persis sama dipakai beberapa akun
 *  - Satu HP banyak akun  : device_id yang sama terdaftar di lebih dari satu akun
 *
 * Semua kueri sudah diukur di MySQL 5.7 produksi (~0,1-0,3 detik); hindari EXISTS berkorelasi (lihat AbsensiController).
 */
class AbsensiJanggalController extends Controller
{
    const RSUD_LAT = -7.82159559;
    const RSUD_LNG = 112.05786417;

    /** Jumlah pemakaian tiap titik per periode magang (dipakai untuk menandai titik kembar). */
    private const SUB_TITIK = '(select mahasiswa_id, latitude, longitude, count(*) c from absensis
        where latitude is not null and (keterangan is null or keterangan not like \'Dispen%\') group by mahasiswa_id, latitude, longitude) x';

    /** Masuk sementara dispen memakai GPS absen pulangnya (request yang sama), jadi tidak ikut dihitung kembar. */
    private const BUKAN_DISPEN = "(a.keterangan is null or a.keterangan not like 'Dispen%')";

    private function hanyaAdmin(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') abort(403);
    }

    private function rentang(Request $request, bool $bawaan90Hari): array
    {
        $dari = $sampai = null;
        try { if ($request->filled('dari')) $dari = Carbon::parse($request->dari)->startOfDay(); } catch (\Exception $e) {}
        try { if ($request->filled('sampai')) $sampai = Carbon::parse($request->sampai)->endOfDay(); } catch (\Exception $e) {}
        if ($bawaan90Hari && !$dari && !$sampai && !$request->boolean('semua')) $dari = now()->subDays(90)->startOfDay();
        return [$dari, $sampai];
    }

    public static function jarakDariRsud($lat, $lng): ?int
    {
        if ($lat === null || $lng === null) return null;
        $lat = (float) $lat; $lng = (float) $lng;
        $dLat = deg2rad(self::RSUD_LAT - $lat);
        $dLon = deg2rad(self::RSUD_LNG - $lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad(self::RSUD_LAT)) * sin($dLon / 2) ** 2;
        return (int) round(6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /** Tingkat kejanggalan per akun dari jumlah absen berciri lokasi palsu. */
    public static function tingkat(int $palsu, int $total, int $kembar): string
    {
        $persen = $total > 0 ? $palsu / $total * 100 : 0;
        if ($palsu >= 10 || ($palsu >= 5 && $persen >= 20)) return 'tinggi';
        if ($palsu >= 3) return 'sedang';
        return 'cek';
    }

    /** Ringkasan per akun. $userId diisi = hanya akun itu (tanpa batas minimal). */
    private function ringkasanPerAkun(?Carbon $dari, ?Carbon $sampai, ?int $userId = null)
    {
        $q = DB::table('absensis as a')
            ->join('mahasiswas as m', 'm.id', '=', 'a.mahasiswa_id')
            ->join(DB::raw(self::SUB_TITIK), function ($j) {
                $j->on('x.mahasiswa_id', '=', 'a.mahasiswa_id')->on('x.latitude', '=', 'a.latitude')->on('x.longitude', '=', 'a.longitude');
            })
            ->whereNotNull('a.latitude')->whereNotNull('m.user_id')->whereRaw(self::BUKAN_DISPEN);
        if ($dari) $q->where('a.created_at', '>=', $dari);
        if ($sampai) $q->where('a.created_at', '<=', $sampai);
        if ($userId) $q->where('m.user_id', $userId);
        $batas = (int) AbsensiController::AKURASI_CURIGA;
        $q->groupBy('m.user_id')->selectRaw("m.user_id, max(m.id) as mhs_id, count(*) as total,
            sum(x.c > 1) as kembar,
            sum(x.c > 1 and a.location_accuracy <= $batas) as palsu,
            sum(a.location_accuracy <= 1) as acc1,
            count(distinct case when x.c > 1 and a.location_accuracy <= $batas then concat(a.latitude, ',', a.longitude) end) as titik_palsu,
            min(case when x.c > 1 and a.location_accuracy <= $batas then a.created_at end) as palsu_awal,
            max(case when x.c > 1 and a.location_accuracy <= $batas then a.created_at end) as palsu_akhir");
        if (!$userId) $q->havingRaw('palsu >= 1 or kembar >= 8')->orderByDesc('palsu')->orderByDesc('kembar')->limit(150);
        return $q->get();
    }

    /**
     * Penempatan ruangan (rolling) per periode magang: [mahasiswa_id => [ {mulai, selesai, nama}, ... ]].
     * Ruangan TIDAK disimpan di tiap absen; yang tercatat adalah jadwal penempatan (room_sequences) per tanggal.
     */
    private function penempatan($idMhs): array
    {
        $hasil = [];
        foreach (RoomSequence::with('ruangan')->whereIn('mahasiswa_id', $idMhs)->orderBy('start_date')->get() as $s) {
            $hasil[$s->mahasiswa_id][] = (object) [
                'mulai' => substr((string) $s->start_date, 0, 10), 'selesai' => substr((string) $s->end_date, 0, 10),
                'nama' => optional($s->ruangan)->nm_ruangan,
            ];
        }
        return $hasil;
    }

    /** Nama ruangan tempat mahasiswa dijadwalkan pada tanggal itu (null bila tidak ada jadwal). */
    private function ruanganPada(array $penempatan, $mhsId, string $tgl): ?string
    {
        foreach ($penempatan[$mhsId] ?? [] as $s) {
            if ($s->mulai <= $tgl && $s->selesai >= $tgl && $s->nama) return $s->nama;
        }
        return null;
    }

    // =====================================================================
    // REKAP
    // =====================================================================
    public function rekap(Request $request)
    {
        $this->hanyaAdmin();
        [$dari, $sampai] = $this->rentang($request, true);

        $baris = $this->ringkasanPerAkun($dari, $sampai);
        $mhs = Mahasiswa::with(['mou', 'ruangan'])->whereIn('id', $baris->pluck('mhs_id'))->get()->keyBy('id');
        foreach ($baris as $b) {
            $b->mahasiswa = $mhs->get($b->mhs_id);
            $b->tingkat = self::tingkat((int) $b->palsu, (int) $b->total, (int) $b->kembar);
            $b->persen = $b->total > 0 ? round($b->palsu / $b->total * 100) : 0;
        }
        // Ruangan saat absen janggal terjadi (dari jadwal penempatan pada tanggal absen)
        if ($baris->isNotEmpty()) {
            $batas = (int) AbsensiController::AKURASI_CURIGA;
            $q = DB::table('absensis as a')->join('mahasiswas as m', 'm.id', '=', 'a.mahasiswa_id')
                ->join(DB::raw(self::SUB_TITIK), function ($j) {
                    $j->on('x.mahasiswa_id', '=', 'a.mahasiswa_id')->on('x.latitude', '=', 'a.latitude')->on('x.longitude', '=', 'a.longitude');
                })
                ->whereIn('m.user_id', $baris->pluck('user_id'))->whereNotNull('a.latitude')->where('x.c', '>', 1)->whereRaw(self::BUKAN_DISPEN);
            if ($dari) $q->where('a.created_at', '>=', $dari);
            if ($sampai) $q->where('a.created_at', '<=', $sampai);
            $janggal = $q->selectRaw("m.user_id, a.mahasiswa_id, date(coalesce(a.jam_masuk, a.created_at)) as tgl, (a.location_accuracy <= $batas) as palsu")->get();
            $penempatan = $this->penempatan($janggal->pluck('mahasiswa_id')->unique()->values());
            $perAkun = [];
            foreach ($janggal as $j) {
                $nama = $this->ruanganPada($penempatan, $j->mahasiswa_id, (string) $j->tgl) ?? 'Tanpa jadwal ruangan';
                $jenis = $j->palsu ? 'palsu' : 'berulang';
                $perAkun[$j->user_id][$jenis][$nama] = ($perAkun[$j->user_id][$jenis][$nama] ?? 0) + 1;
            }
            foreach ($baris as $b) {
                $r = $perAkun[$b->user_id][$b->palsu > 0 ? 'palsu' : 'berulang'] ?? [];
                arsort($r);
                $b->ruangan_janggal = $r;
            }
        }
        $palsu = $baris->filter(function ($b) { return $b->palsu > 0; })->values();
        $berulang = $baris->filter(function ($b) { return $b->palsu == 0; })->values();

        // Titik persis sama yang dipakai beberapa akun
        $q = DB::table('absensis as a')->join('mahasiswas as m', 'm.id', '=', 'a.mahasiswa_id')
            ->whereNotNull('a.latitude')->whereNotNull('m.user_id')->whereRaw(self::BUKAN_DISPEN);
        if ($dari) $q->where('a.created_at', '>=', $dari);
        if ($sampai) $q->where('a.created_at', '<=', $sampai);
        $bersama = $q->groupBy('a.latitude', 'a.longitude')
            ->selectRaw('a.latitude, a.longitude, count(*) as n, count(distinct m.user_id) as akun,
                min(a.location_accuracy) as acc_min, max(a.location_accuracy) as acc_max,
                min(a.created_at) as awal, max(a.created_at) as akhir, group_concat(distinct m.user_id) as daftar_akun')
            ->havingRaw('akun >= 2 and n >= 4')->orderByDesc('n')->limit(30)->get();
        $idAkun = $bersama->flatMap(function ($t) { return explode(',', (string) $t->daftar_akun); })->unique()->filter()->values();

        // Satu perangkat (HP) terdaftar di beberapa akun
        $perangkat = DB::table('users')->whereNotNull('device_id')->where('device_id', '!=', '')
            ->groupBy('device_id')->selectRaw('device_id, count(*) as n, group_concat(id) as daftar_akun')
            ->havingRaw('n > 1')->orderByDesc('n')->limit(50)->get();
        $idAkun = $idAkun->merge($perangkat->flatMap(function ($p) { return explode(',', (string) $p->daftar_akun); }))->unique()->values();
        $namaAkun = User::whereIn('id', $idAkun)->pluck('name', 'id');

        foreach ($bersama as $t) {
            $t->jarak = self::jarakDariRsud($t->latitude, $t->longitude);
            $t->ids = array_filter(explode(',', (string) $t->daftar_akun));
        }
        foreach ($perangkat as $p) $p->ids = array_filter(explode(',', (string) $p->daftar_akun));

        return view('absensi.janggal', compact('palsu', 'berulang', 'bersama', 'perangkat', 'namaAkun', 'dari', 'sampai'));
    }

    // =====================================================================
    // LAPORAN PER MAHASISWA (bisa dicetak)
    // =====================================================================
    public function laporan(Request $request, User $user)
    {
        $this->hanyaAdmin();
        [$dari, $sampai] = $this->rentang($request, false);

        $periode = Mahasiswa::with(['mou', 'ruangan'])->where('user_id', $user->id)->orderBy('tanggal_mulai')->get();
        if ($periode->isEmpty()) abort(404);
        $utama = $periode->last();

        // Hitungan titik memakai SEMUA absen akun ini (bukan hanya rentang) supaya titik lama tetap dikenali
        $seluruh = Absensi::whereIn('mahasiswa_id', $periode->pluck('id'))->whereNotNull('created_at')->orderBy('created_at')->get();
        \App\Support\InfoDispenAbsen::tandai($seluruh);
        $semua = $seluruh->whereNotNull('latitude')->reject(function ($a) { return str_starts_with((string) $a->keterangan, 'Dispen'); })->values();
        $hitung = []; $hari = [];
        foreach ($semua as $a) {
            $k = $a->latitude . ',' . $a->longitude;
            $hitung[$k] = ($hitung[$k] ?? 0) + 1;
            $hari[$k][$a->created_at->toDateString()] = true;
        }
        $batas = AbsensiController::AKURASI_CURIGA;
        $absen = $semua->filter(function ($a) use ($dari, $sampai) {
            return (!$dari || $a->created_at >= $dari) && (!$sampai || $a->created_at <= $sampai);
        })->values();

        $penempatan = $this->penempatan($periode->pluck('id'));
        $ruanganPeriode = $periode->mapWithKeys(function ($p) { return [$p->id => optional($p->ruangan)->nm_ruangan]; });
        $ruanganPalsu = []; $ruanganSemua = [];

        $titik = [];
        foreach ($absen as $a) {
            $k = $a->latitude . ',' . $a->longitude;
            // ruangan dijadwalkan pada tanggal masuk sesi itu (shift malam: absen pulang ikut tanggal masuk)
            $tglSesi = ($a->jam_masuk ?: $a->created_at)->toDateString();
            $a->ruangan_absen = $this->ruanganPada($penempatan, $a->mahasiswa_id, $tglSesi);
            $a->ruangan_dari_jadwal = $a->ruangan_absen !== null;
            if ($a->ruangan_absen === null) $a->ruangan_absen = $ruanganPeriode[$a->mahasiswa_id] ?? null;
            $a->jarak_rsud = self::jarakDariRsud($a->latitude, $a->longitude);
            $a->titik_kembar = $hitung[$k];
            $a->lokasi_status = ($hitung[$k] > 1 && $a->location_accuracy !== null && $a->location_accuracy <= $batas) ? 'palsu'
                : ($a->jarak_rsud > AbsensiController::RADIUS_ABSEN ? 'luar' : ($hitung[$k] > 1 ? 'berulang' : 'dalam'));
            if ($a->lokasi_status === 'palsu' || $a->lokasi_status === 'berulang') {
                if (!isset($titik[$k])) {
                    $titik[$k] = (object) ['latitude' => $a->latitude, 'longitude' => $a->longitude, 'jarak' => $a->jarak_rsud,
                        'n' => 0, 'hari' => count($hari[$k]), 'awal' => $a->created_at, 'akhir' => $a->created_at,
                        'acc_min' => $a->location_accuracy, 'acc_max' => $a->location_accuracy, 'status' => $a->lokasi_status];
                }
                $t = $titik[$k];
                $t->n++; $t->akhir = $a->created_at;
                $t->acc_min = min($t->acc_min, $a->location_accuracy); $t->acc_max = max($t->acc_max, $a->location_accuracy);
                if ($a->lokasi_status === 'palsu') $t->status = 'palsu';
            }
            $nmR = $a->ruangan_absen ?? 'Tanpa jadwal ruangan';
            $ruanganSemua[$nmR] = ($ruanganSemua[$nmR] ?? 0) + 1;
            if ($a->lokasi_status === 'palsu') $ruanganPalsu[$nmR] = ($ruanganPalsu[$nmR] ?? 0) + 1;
        }
        arsort($ruanganPalsu);
        // rekap per ruangan: [nama => [palsu, total]] urut dari palsu terbanyak
        $perRuangan = [];
        foreach ($ruanganSemua as $nm => $n) $perRuangan[$nm] = ['palsu' => $ruanganPalsu[$nm] ?? 0, 'total' => $n];
        uasort($perRuangan, function ($x, $y) { return [$y['palsu'], $y['total']] <=> [$x['palsu'], $x['total']]; });
        // riwayat penempatan ruangan (urut tanggal)
        $riwayatRuangan = collect($penempatan)->flatten(1)->sortBy('mulai')->values();
        $titik = collect($titik)->sortByDesc('n')->values();

        // Riwayat absen per hari sesi (termasuk absen tanpa GPS / dispensasi) untuk rincian saat baris diklik
        $harian = $seluruh->filter(function ($a) use ($dari, $sampai) {
            return (!$dari || $a->created_at >= $dari) && (!$sampai || $a->created_at <= $sampai);
        })->groupBy(function ($a) { return $a->mahasiswa_id . '|' . ($a->jam_masuk ?: $a->created_at)->toDateString(); });

        $nPalsu = $absen->where('lokasi_status', 'palsu')->count();
        $ringkas = [
            'total' => $absen->count(),
            'palsu' => $nPalsu,
            'berulang' => $absen->where('lokasi_status', 'berulang')->count(),
            'wajar' => $absen->where('lokasi_status', 'dalam')->count(),
            'luar' => $absen->where('lokasi_status', 'luar')->count(),
            'acc1' => $absen->filter(function ($a) { return $a->location_accuracy !== null && $a->location_accuracy <= 1; })->count(),
            'titik_palsu' => $titik->where('status', 'palsu')->count(),
            'hari_palsu' => $absen->where('lokasi_status', 'palsu')->map(function ($a) { return $a->created_at->toDateString(); })->unique()->count(),
            'palsu_awal' => optional($absen->where('lokasi_status', 'palsu')->first())->created_at,
            'palsu_akhir' => optional($absen->where('lokasi_status', 'palsu')->last())->created_at,
            'palsu_wajah_cocok' => $absen->where('lokasi_status', 'palsu')->where('status_wajah', 'cocok')->count(),
            'persen' => $absen->count() > 0 ? round($nPalsu / $absen->count() * 100) : 0,
        ];
        $ringkas['tingkat'] = self::tingkat($ringkas['palsu'], $ringkas['total'], $ringkas['palsu'] + $ringkas['berulang']);

        // Mode ringkas: potongan HTML untuk baris yang dibuka di halaman rekap (tanpa perbandingan antar-mahasiswa)
        if ($request->boolean('ringkas')) {
            $terakhir = $absen->whereIn('lokasi_status', ['palsu', 'berulang', 'luar'])->sortByDesc('created_at')->take(8)->values();
            return view('absensi._janggal_ringkas', compact('user', 'utama', 'ringkas', 'titik', 'perRuangan', 'terakhir', 'dari', 'sampai', 'batas'));
        }

        // --- Kemiripan dengan mahasiswa lain ---
        $lain = $this->ringkasanPerAkun($dari, $sampai)->filter(function ($b) { return $b->palsu > 0; })->values();
        $peringkat = null;
        foreach ($lain as $i => $b) if ((int) $b->user_id === (int) $user->id) $peringkat = $i + 1;
        $mhsLain = Mahasiswa::with('mou')->whereIn('id', $lain->pluck('mhs_id'))->get()->keyBy('id');
        foreach ($lain as $b) { $b->mahasiswa = $mhsLain->get($b->mhs_id); $b->persen = $b->total > 0 ? round($b->palsu / $b->total * 100) : 0; }

        // titik janggal milik akun ini yang juga dipakai akun lain
        $titikBersama = collect();
        if ($titik->isNotEmpty()) {
            $titikBersama = DB::table('absensis as a')->join('mahasiswas as m', 'm.id', '=', 'a.mahasiswa_id')
                ->join('users as u', 'u.id', '=', 'm.user_id')
                ->whereIn('a.latitude', $titik->pluck('latitude')->all())
                ->whereIn('a.longitude', $titik->pluck('longitude')->all())
                ->where('m.user_id', '!=', $user->id)
                ->groupBy('a.latitude', 'a.longitude', 'u.id', 'u.name')
                ->selectRaw('a.latitude, a.longitude, u.id as user_id, u.name, count(*) as n, min(a.created_at) as awal, max(a.created_at) as akhir')
                ->get()
                ->filter(function ($r) use ($titik) {
                    return $titik->contains(function ($t) use ($r) { return $t->latitude == $r->latitude && $t->longitude == $r->longitude; });
                })->values();
        }
        $perangkatBersama = $user->device_id
            ? User::where('device_id', $user->device_id)->where('id', '!=', $user->id)->get(['id', 'name'])
            : collect();

        return view('absensi.janggal_laporan', compact('user', 'periode', 'utama', 'absen', 'titik', 'ringkas',
            'lain', 'peringkat', 'titikBersama', 'perangkatBersama', 'dari', 'sampai', 'batas', 'perRuangan', 'riwayatRuangan', 'harian'));
    }
}
