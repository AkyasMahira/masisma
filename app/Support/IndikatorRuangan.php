<?php

namespace App\Support;

use App\Models\IndikatorPenilaian;
use App\Models\Ruangan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Hierarki indikator penilaian mahasiswa:
 *   1. Kampus     — poin penilaian dari booking instansi (Mahasiswa::poin_penilaian_json). Tidak bisa diubah di Sindikat.
 *   2. Ruangan    — indikator yang diatur Karu/admin untuk ruangan itu (tabel indikator_penilaians).
 *   3. Tim Diklat — standar bawaan untuk ruangan yang belum mengatur sendiri (storage/app/indikator_diklat.json).
 * Kelas ini menangani tingkat 2 & 3; tingkat 1 dipilih per mahasiswa di Mahasiswa::indikatorPenilaianUntuk().
 */
class IndikatorRuangan
{
    const FILE = 'indikator_diklat.json';

    const BAWAAN = [
        ['nama' => 'Kedisiplinan Waktu',    'kategori' => 'Sikap & Kedisiplinan'],
        ['nama' => 'Komunikasi & Etika',    'kategori' => 'Sikap & Kedisiplinan'],
        ['nama' => 'Kepatuhan SOP/PPI',     'kategori' => 'Sikap & Kedisiplinan'],
        ['nama' => 'Pemahaman Teoritis',    'kategori' => 'Keahlian & Kompetensi'],
        ['nama' => 'Keterampilan Tindakan', 'kategori' => 'Keahlian & Kompetensi'],
    ];

    const SUMBER_RUANGAN = 'ruangan';
    const SUMBER_DIKLAT = 'diklat';

    /** Template standar Tim Diklat: list ['id','nama','kategori']. */
    public static function templat(): array
    {
        $disk = Storage::disk('local');
        $data = $disk->exists(self::FILE) ? json_decode((string) $disk->get(self::FILE), true) : null;
        if (!is_array($data) || empty($data)) {
            $data = array_map(fn ($r, $i) => $r + ['id' => 'b' . $i], self::BAWAAN, array_keys(self::BAWAAN));
        }
        return array_values(array_filter($data, fn ($r) => is_array($r) && trim((string) ($r['nama'] ?? '')) !== ''));
    }

    /**
     * Simpan template Tim Diklat dari baris form [{id?, nama, kategori}]. Nama yang diganti ikut
     * dipindahkan di nilai mahasiswa pada ruangan yang memakai standar Tim Diklat.
     */
    public static function simpanTemplat(array $baris): void
    {
        $lama = collect(self::templat())->keyBy('id');
        $baru = [];
        foreach ($baris as $r) {
            $nama = trim((string) ($r['nama'] ?? ''));
            if ($nama === '') continue;
            $id = (string) ($r['id'] ?? '');
            if ($id === '' || !$lama->has($id)) $id = 't' . Str::random(8);
            $baru[] = ['id' => $id, 'nama' => mb_substr($nama, 0, 150), 'kategori' => trim((string) ($r['kategori'] ?? '')) ?: null];
        }
        if (empty($baru)) return;
        Storage::disk('local')->put(self::FILE, json_encode($baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $ikut = self::ruanganIkutDiklat();
        foreach ($baru as $b) {
            $asal = $lama->get($b['id']);
            if ($asal && $asal['nama'] !== $b['nama']) {
                foreach ($ikut as $rid) EvaluasiRuangan::gantiNama((int) $rid, $asal['nama'], $b['nama']);
            }
        }
    }

    /** ID ruangan yang belum mengatur indikator sendiri (memakai standar Tim Diklat). */
    public static function ruanganIkutDiklat(): Collection
    {
        return Ruangan::whereNotIn('id', IndikatorPenilaian::select('ruangan_id')->whereNotNull('ruangan_id'))->pluck('id');
    }

    public static function sumber(int $ruanganId): string
    {
        return IndikatorPenilaian::where('ruangan_id', $ruanganId)->exists() ? self::SUMBER_RUANGAN : self::SUMBER_DIKLAT;
    }

    /**
     * Indikator yang berlaku di ruangan: milik ruangan bila ada, selain itu standar Tim Diklat
     * (model tidak tersimpan, id null). Tiap item diberi atribut ->sumber.
     */
    public static function untuk(int $ruanganId, bool $aktifSaja = true): Collection
    {
        $items = IndikatorPenilaian::where('ruangan_id', $ruanganId)->orderBy('urutan')->orderBy('id')->get();
        if ($items->isNotEmpty()) {
            $items->each(fn ($i) => $i->sumber = self::SUMBER_RUANGAN);
            return $aktifSaja ? $items->where('aktif', true)->values() : $items;
        }
        return collect(self::templat())->values()->map(function ($r, $u) use ($ruanganId) {
            $m = new IndikatorPenilaian(['ruangan_id' => $ruanganId, 'nama' => $r['nama'], 'kategori' => $r['kategori'] ?? null, 'urutan' => $u, 'aktif' => true]);
            $m->sumber = self::SUMBER_DIKLAT;
            return $m;
        });
    }

    /** Apakah daftar [nama,kategori] sama persis (urutan juga) dengan template Tim Diklat. */
    public static function samaDenganTemplat(array $baris): bool
    {
        $a = array_map(fn ($r) => [trim((string) ($r['nama'] ?? '')), trim((string) ($r['kategori'] ?? '')) ?: null], $baris);
        $a = array_values(array_filter($a, fn ($r) => $r[0] !== ''));
        $b = array_map(fn ($r) => [$r['nama'], $r['kategori'] ?? null], self::templat());
        return $a === $b;
    }

    /**
     * Simpan indikator ruangan dari form (dipakai Karu & admin). Bila isinya sama dengan standar
     * Tim Diklat, baris ruangan dihapus sehingga ruangan kembali mengikuti standar.
     * Baris baru yang membawa 'asal' (nama sebelumnya) dianggap ganti nama: nilai lama ikut dipindah.
     */
    public static function simpanRuangan(int $ruanganId, array $baris): void
    {
        if (self::samaDenganTemplat($baris)) {
            IndikatorPenilaian::where('ruangan_id', $ruanganId)->delete();
            return;
        }
        $keepIds = [];
        $u = 0;
        foreach ($baris as $row) {
            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nama === '') continue;
            $kategori = trim((string) ($row['kategori'] ?? '')) ?: null;
            $ind = !empty($row['id']) ? IndikatorPenilaian::where('ruangan_id', $ruanganId)->find($row['id']) : null;
            if ($ind) {
                $ind->update(['nama' => $nama, 'kategori' => $kategori, 'urutan' => $u++, 'aktif' => true]);
            } else {
                $ind = IndikatorPenilaian::create(['ruangan_id' => $ruanganId, 'nama' => $nama, 'kategori' => $kategori, 'urutan' => $u++, 'aktif' => true]);
                $asal = trim((string) ($row['asal'] ?? ''));
                if ($asal !== '' && $asal !== $nama) EvaluasiRuangan::gantiNama($ruanganId, $asal, $nama);
            }
            $keepIds[] = $ind->id;
        }
        IndikatorPenilaian::where('ruangan_id', $ruanganId)->whereNotIn('id', $keepIds)->delete();
    }

    /** Mahasiswa aktif/berjalan di ruangan yang memakai poin penilaian kampus, dikelompokkan per instansi. */
    public static function pemakaiKampus(int $ruanganId): Collection
    {
        return \App\Models\Mahasiswa::with('mou')
            ->whereNotNull('poin_penilaian_json')
            ->whereDate('tanggal_berakhir', '>=', now()->subDays(30)->toDateString())
            ->where(function ($q) use ($ruanganId) {
                $q->where('ruangan_id', $ruanganId)
                  ->orWhereHas('roomSequences', fn ($s) => $s->where('ruangan_id', $ruanganId))
                  ->orWhereHas('shiftSchedules', fn ($s) => $s->where('ruangan_id', $ruanganId));
            })
            ->orderBy('nm_mahasiswa')->get()
            ->filter(fn ($m) => $m->pakaiPoinKampus())
            ->groupBy(fn ($m) => optional($m->mou)->nama_instansi ?: (optional($m->mou)->nama_universitas ?: ($m->univ_asal ?: 'Kampus')));
    }
}
