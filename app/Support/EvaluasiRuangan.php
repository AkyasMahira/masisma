<?php

namespace App\Support;

use App\Models\IndikatorPenilaian;
use App\Models\Mahasiswa;

/**
 * Menjaga nilai evaluasi ruangan (mahasiswas.nilai_evaluasi[ruangan_id][nama indikator]) tetap
 * cocok dengan nama indikator ruangan. Nilai disimpan per NAMA indikator, jadi bila Karu mengganti
 * nama indikator, nilai lama harus ikut dipindah ke nama baru agar laporan tidak kosong.
 */
class EvaluasiRuangan
{
    /** Kata kunci format lama {sikap:{kedisiplinan,komunikasi,kepatuhan}, keahlian:{pemahaman,keterampilan}}. */
    private const KUNCI_LAMA = [
        'sikap.kedisiplinan'    => ['disiplin'],
        'sikap.komunikasi'      => ['komunikasi'],
        'sikap.kepatuhan'       => ['kepatuhan', 'sop'],
        'keahlian.pemahaman'    => ['pemahaman', 'teori'],
        'keahlian.keterampilan' => ['keterampilan', 'skill'],
    ];

    /** Ambil evaluasi mahasiswa sebagai array. */
    public static function evaluasi(Mahasiswa $m): array
    {
        $e = $m->nilai_evaluasi;
        if (is_string($e)) $e = json_decode($e, true);
        return is_array($e) ? $e : [];
    }

    /**
     * Pindahkan nilai indikator $lama -> $baru untuk semua mahasiswa yang punya evaluasi di ruangan itu.
     * Nilai di nama baru yang sudah ada tidak ditimpa. Mengembalikan jumlah mahasiswa yang diubah.
     */
    public static function gantiNama(int $ruanganId, string $lama, string $baru): int
    {
        if ($lama === $baru || $lama === '' || $baru === '' || $lama === 'catatan') return 0;
        $n = 0;
        Mahasiswa::whereNotNull('nilai_evaluasi')->select(['id', 'nilai_evaluasi'])->chunkById(200, function ($list) use ($ruanganId, $lama, $baru, &$n) {
            foreach ($list as $m) {
                $e = self::evaluasi($m);
                $berubah = false;
                // Kunci "12" atau "12|STASE": semua slot milik ruangan ini
                foreach ($e as $kunci => $r) {
                    if (Mahasiswa::ruanganDariKunci($kunci) !== $ruanganId) continue;
                    if (!is_array($r) || !array_key_exists($lama, $r)) continue;
                    // Nama baru sudah bernilai (mis. dua indikator bertukar nama): jangan buang nilai lama
                    if (array_key_exists($baru, $r) && $r[$baru] !== null && $r[$baru] !== '') continue;
                    $r[$baru] = $r[$lama];
                    unset($r[$lama]);
                    $e[$kunci] = $r;
                    $berubah = true;
                }
                if (!$berubah) continue;
                $m->nilai_evaluasi = $e;
                $m->saveQuietly();
                $n++;
            }
        });
        return $n;
    }

    /**
     * Selaraskan evaluasi satu ruangan dengan nama indikator ruangan sekarang:
     * - format lama bertingkat (sikap/keahlian) -> nama indikator yang cocok kata kuncinya;
     * - nama indikator lama yang sudah diganti (nama baru diawali nama lama) -> nama baru.
     * Hanya mengisi nama yang belum bernilai; format lama bertingkat dibiarkan (dibaca dasbor lama).
     */
    public static function selaraskan(array $eval, $indikators): array
    {
        $nama = collect($indikators)->map(fn ($i) => (string) $i->nama)->filter()->values();
        $kosong = fn ($k) => !array_key_exists($k, $eval) || $eval[$k] === null || $eval[$k] === '';
        $unik = function (array $kata) use ($nama) {
            $cocok = $nama->filter(function ($n) use ($kata) {
                $l = mb_strtolower($n);
                foreach ($kata as $k) if (str_contains($l, $k)) return true;
                return false;
            });
            return $cocok->count() === 1 ? $cocok->first() : null;
        };

        // 1) Format lama bertingkat
        foreach (self::KUNCI_LAMA as $jalur => $kata) {
            [$grup, $sub] = explode('.', $jalur);
            $v = $eval[$grup][$sub] ?? null;
            if (!is_numeric($v)) continue;
            $tujuan = $unik($kata);
            if ($tujuan !== null && $kosong($tujuan)) $eval[$tujuan] = $v + 0;
        }

        // 2) Nama indikator lama (flat) yang sudah diganti namanya
        $sekarang = $nama->flip();
        foreach ($eval as $k => $v) {
            $k = (string) $k;
            if ($k === 'catatan' || isset($sekarang[$k]) || !is_scalar($v) || mb_strlen($k) < 4) continue;
            $lk = mb_strtolower($k);
            $cocok = $nama->filter(fn ($n) => str_starts_with(mb_strtolower($n), $lk));
            if ($cocok->count() !== 1) continue;
            $tujuan = $cocok->first();
            if ($kosong($tujuan)) $eval[$tujuan] = $v;
            unset($eval[$k]);
        }

        return $eval;
    }

    /** Selaraskan & simpan seluruh data (semua ruangan). Mengembalikan [jumlah mahasiswa diubah, rincian]. */
    public static function selaraskanSemua(bool $simpan = true): array
    {
        $indPerRuangan = \App\Models\Ruangan::pluck('id')->mapWithKeys(fn ($rid) => [$rid => IndikatorRuangan::untuk((int) $rid, false)]);
        $diubah = 0;
        $rincian = [];
        Mahasiswa::whereNotNull('nilai_evaluasi')->chunkById(200, function ($list) use ($indPerRuangan, $simpan, &$diubah, &$rincian) {
            foreach ($list as $m) {
                if ($m->pakaiPoinKampus()) continue; // format penilaian kampus: jangan dicampur indikator ruangan
                $e = self::evaluasi($m);
                $berubah = false;
                foreach ($e as $kunci => $r) {
                    $rid = Mahasiswa::ruanganDariKunci($kunci);
                    if (!is_array($r) || !isset($indPerRuangan[$rid])) continue;
                    $baru = self::selaraskan($r, $indPerRuangan[$rid]);
                    if ($baru !== $r) {
                        $e[$kunci] = $baru;
                        $berubah = true;
                        $rincian[$rid] = ($rincian[$rid] ?? 0) + 1;
                    }
                }
                if ($berubah) {
                    $diubah++;
                    if ($simpan) { $m->nilai_evaluasi = $e; $m->saveQuietly(); }
                }
            }
        });
        return [$diubah, $rincian];
    }
}
