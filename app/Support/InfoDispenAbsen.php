<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\Dispensasi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menandai absen yang berasal dari dispensasi (apa pun jenisnya) supaya riwayat absensi bisa memberi keterangan.
 *
 * Setelah tandai($rows), tiap absen punya atribut `info_dispen` (null bila absen biasa):
 *   jenis      label jenis dispen, mis. "Dispen Terlambat"
 *   kategori   biasa | terlambat | lupa_pulang
 *   status     pending | approved | rejected | null (dispensasinya tidak ditemukan)
 *   status_label
 *   peran      'masuk' (absen ini dibuat oleh dispen) | 'keluar' (absen pulang otomatis dari dispen)
 *              | 'pasangan' (pulang asli yang jam masuknya dari dispen)
 *   jam_diajukan  jam masuk menurut dispen (jam_masuk absen)
 *   dicatat       waktu baris absen tercatat di sistem
 *   diajukan_at   waktu mahasiswa mengajukan dispensasi
 *   alasan        keterangan dari mahasiswa
 *
 * Satu kueri absen + satu kueri dispensasi per pemanggilan (tidak per baris).
 */
class InfoDispenAbsen
{
    public const LABEL = ['biasa' => 'Dispen Izin / Sakit', 'terlambat' => 'Dispen Terlambat', 'lupa_pulang' => 'Dispen Lupa Pulang'];
    public const STATUS = ['pending' => 'menunggu ACC', 'approved' => 'disetujui', 'rejected' => 'ditolak'];

    /** Kategori dispensasi dari teks keterangan absen yang ditulis sistem; null = bukan absen dispen. */
    public static function kategoriDariKeterangan(?string $ket): ?string
    {
        $ket = (string) $ket;
        if ($ket === '') return null;
        if (str_starts_with($ket, 'Dispen Terlambat') || str_starts_with($ket, 'Dispen Disetujui (Shift') || str_starts_with($ket, 'Dispen Pulang Disetujui')) return 'terlambat';
        if (str_starts_with($ket, 'Dispensasi Disetujui: Izin Biasa')) return 'biasa';
        if (str_starts_with($ket, 'Dispen Lupa Pulang')) return 'lupa_pulang';
        return null;
    }

    public static function tandai($rows): void
    {
        $rows = $rows instanceof Collection ? $rows : collect($rows);
        // baris lama tanpa created_at & jam_masuk tidak bisa dicocokkan tanggalnya
        $rows = $rows->filter(function ($a) { return $a->jam_masuk || $a->created_at; });
        if ($rows->isEmpty()) return;

        // 1. Absen pulang asli yang pasangannya absen masuk dari dispen (mis. masuk sementara dispen terlambat)
        $cariPasangan = $rows->filter(function ($a) { return $a->type === 'keluar' && $a->jam_masuk && !self::kategoriDariKeterangan($a->keterangan); });
        $masukDispen = collect();
        if ($cariPasangan->isNotEmpty()) {
            $masukDispen = Absensi::whereIn('mahasiswa_id', $cariPasangan->pluck('mahasiswa_id')->unique()->values())
                ->where('type', 'masuk')
                ->whereIn('jam_masuk', $cariPasangan->map(function ($a) { return $a->jam_masuk->format('Y-m-d H:i:s'); })->unique()->values())
                ->where(function ($q) { $q->where('keterangan', 'like', 'Dispen%')->orWhere('keterangan', 'like', 'Dispensasi%'); })
                ->get(['id', 'mahasiswa_id', 'jam_masuk', 'keterangan', 'created_at'])
                ->keyBy(function ($m) { return $m->mahasiswa_id . '|' . $m->jam_masuk->format('Y-m-d H:i:s'); });
        }

        $kandidat = [];   // [absen, kategori, peran, tanggal dispen, baris masuk dispen]
        foreach ($rows as $a) {
            $a->info_dispen = null;
            $kat = self::kategoriDariKeterangan($a->keterangan);
            if ($kat) {
                $peran = $a->type === 'masuk' ? 'masuk' : 'keluar';
                $tgl = ($a->jam_masuk ?: $a->created_at)->toDateString();
                $kandidat[] = [$a, $kat, $peran, $tgl, $a->type === 'masuk' ? $a : null];
                continue;
            }
            if ($a->type === 'keluar' && $a->jam_masuk) {
                $m = $masukDispen->get($a->mahasiswa_id . '|' . $a->jam_masuk->format('Y-m-d H:i:s'));
                if ($m) $kandidat[] = [$a, self::kategoriDariKeterangan($m->keterangan), 'pasangan', $a->jam_masuk->toDateString(), $m];
            }
        }
        if (!$kandidat) return;

        // 2. Dispensasi pemiliknya (status, waktu pengajuan, alasan)
        $tanggal = array_column($kandidat, 3);
        $dispen = Dispensasi::whereIn('mahasiswa_id', collect($kandidat)->map(function ($k) { return $k[0]->mahasiswa_id; })->unique()->values())
            ->whereIn('kategori', array_unique(array_column($kandidat, 1)))
            ->whereDate('tanggal_mulai', '<=', max($tanggal))
            ->where(function ($q) use ($tanggal) { $q->whereDate('tanggal_selesai', '>=', min($tanggal))->orWhereNull('tanggal_selesai'); })
            ->orderByDesc('id')
            ->get(['id', 'mahasiswa_id', 'kategori', 'status', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'created_at']);

        foreach ($kandidat as [$a, $kat, $peran, $tgl, $masuk]) {
            $d = $dispen->first(function ($d) use ($a, $kat, $tgl) {
                $mulai = Carbon::parse($d->tanggal_mulai)->toDateString();
                $selesai = $d->tanggal_selesai ? Carbon::parse($d->tanggal_selesai)->toDateString() : $mulai;
                return (int) $d->mahasiswa_id === (int) $a->mahasiswa_id && $d->kategori === $kat && $mulai <= $tgl && $selesai >= $tgl;
            });
            // baris yang masih bertuliskan "(Pending)" tanpa dispensasi yang cocok dianggap menunggu
            $status = $d ? $d->status : (str_contains((string) optional($masuk)->keterangan, 'Pending') ? 'pending' : null);
            $a->info_dispen = (object) [
                'jenis' => self::LABEL[$kat] ?? 'Dispen',
                'kategori' => $kat,
                'status' => $status,
                'status_label' => self::STATUS[$status] ?? null,
                'peran' => $peran,
                'jam_diajukan' => $a->jam_masuk,
                'dicatat' => $masuk ? $masuk->created_at : $a->created_at,
                'diajukan_at' => $d ? $d->created_at : null,
                'alasan' => $d ? $d->keterangan : null,
            ];
        }
    }
}
