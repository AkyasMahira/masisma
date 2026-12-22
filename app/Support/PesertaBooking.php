<?php

namespace App\Support;

use App\Models\BookingPeserta;
use App\Models\BookingRuangan;
use App\Models\Mahasiswa;
use App\Models\RoomSequence;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menautkan data mahasiswa ke kuota booking ruangan instansi (booking_pesertas).
 * Kuota booking = jumlah_peserta; peserta yang tertaut tampil di "Kelola" anak magang portal instansi.
 */
class PesertaBooking
{
    /** Booking disetujui milik instansi yang masih berjalan / akan datang dan kuotanya masih ada. */
    public static function tersediaUntukMou(int $mouId): Collection
    {
        return BookingRuangan::with('ruangan')->withCount('pesertas')
            ->where('mou_id', $mouId)->where('status', 'approved')
            ->whereDate('tanggal_selesai', '>=', now()->toDateString())
            ->orderBy('tanggal_mulai')->get()
            ->filter(fn ($b) => $b->pesertas_count < (int) $b->jumlah_peserta && !$b->lanjutanRotasi())
            ->values();
    }

    /** Ruangan mahasiswa pada tanggal tertentu (rotasi yang mencakup tanggal itu, atau ruangan utama). */
    public static function ruanganPada(Mahasiswa $m, string $tanggal): ?int
    {
        $seq = RoomSequence::where('mahasiswa_id', $m->id)
            ->whereDate('start_date', '<=', $tanggal)->whereDate('end_date', '>=', $tanggal)
            ->orderByDesc('start_date')->first();
        return $seq ? (int) $seq->ruangan_id : ($m->ruangan_id ? (int) $m->ruangan_id : null);
    }

    /**
     * Pilih booking berjalan yang paling cocok untuk mahasiswa aktif: instansi sama, periode bersinggungan,
     * kuota masih ada, dan ruangan sama (atau — bila tidak ada booking di ruangan itu — prodi sama).
     * Mengembalikan [booking|null, alasan].
     */
    public static function cocokkan(Mahasiswa $m, Collection $bookings, array &$terpakai): array
    {
        $hari = now()->toDateString();
        $mulai = $m->tanggal_mulai ? Carbon::parse($m->tanggal_mulai)->toDateString() : $hari;
        $akhir = $m->tanggal_berakhir ? Carbon::parse($m->tanggal_berakhir)->toDateString() : $hari;
        $kandidat = $bookings->filter(fn ($b) => (int) $b->mou_id === (int) $m->mou_id
            && $b->tanggal_mulai && $b->tanggal_selesai
            && $b->tanggal_mulai->toDateString() <= $akhir && $b->tanggal_selesai->toDateString() >= $mulai);
        if ($kandidat->isEmpty()) return [null, 'tidak ada booking instansi di periode ini'];

        $ruang = self::ruanganPada($m, max($mulai, min($hari, $akhir)));
        $prodi = mb_strtolower(trim((string) $m->prodi));
        $sisa = fn ($b) => (int) $b->jumlah_peserta - (int) $b->pesertas_count - ($terpakai[$b->id] ?? 0);

        $diRuang = $kandidat->filter(fn ($b) => $ruang && (int) $b->ruangan_id === $ruang);
        $pool = $diRuang->isNotEmpty() ? $diRuang
            : $kandidat->filter(fn ($b) => $prodi !== '' && mb_strtolower(trim((string) $b->prodi)) === $prodi);
        if ($pool->isEmpty()) return [null, 'booking instansi ada, tapi ruangan & prodi tidak cocok'];

        $pool = $pool->filter(fn ($b) => $sisa($b) > 0);
        if ($pool->isEmpty()) return [null, 'kuota booking yang cocok sudah penuh'];

        $pilih = $pool->sortBy(fn ($b) => [
            $prodi !== '' && mb_strtolower(trim((string) $b->prodi)) === $prodi ? 0 : 1,
            ($b->tanggal_mulai->toDateString() <= $hari && $b->tanggal_selesai->toDateString() >= $hari) ? 0 : 1,
            $b->tanggal_mulai->toDateString(),
        ])->first();
        $terpakai[$pilih->id] = ($terpakai[$pilih->id] ?? 0) + 1;
        return [$pilih, 'cocok'];
    }

    /** Buat baris peserta (status disetujui) yang menautkan mahasiswa ke booking. */
    public static function tautkan(Mahasiswa $m, BookingRuangan $b, string $catatan): BookingPeserta
    {
        $user = $m->user;
        return BookingPeserta::create([
            'booking_ruangan_id' => $b->id,
            'nama'           => $m->nm_mahasiswa,
            'email'          => optional($user)->email,
            'prodi'          => $m->prodi,
            'tipe_mahasiswa' => in_array($m->tipe_mahasiswa, ['magang', 'pkl']) ? $m->tipe_mahasiswa : 'pkl',
            'weekend_aktif'  => (bool) $m->weekend_aktif,
            'jenis_kelamin'  => in_array(optional($user)->jenis_kelamin, ['L', 'P']) ? $user->jenis_kelamin : null,
            'no_hp'          => $m->no_hp,
            'foto_path'      => $m->foto_path,
            'status'         => 'approved',
            'catatan_admin'  => $catatan,
            'user_id'        => $m->user_id,
            'mahasiswa_id'   => $m->id,
        ]);
    }

    /**
     * Tautkan semua mahasiswa aktif (sedang berjalan) yang belum masuk kuota booking mana pun.
     * Mengembalikan ['ditautkan' => [...], 'dilewati' => [alasan => jumlah]].
     */
    public static function tautkanAktif(bool $simpan = true): array
    {
        $hari = now()->toDateString();
        $sudah = BookingPeserta::whereNotNull('mahasiswa_id')->pluck('mahasiswa_id')->flip();
        $aktif = Mahasiswa::with('user')->whereNotNull('mou_id')->where('status', 'aktif')
            ->whereDate('tanggal_mulai', '<=', $hari)->whereDate('tanggal_berakhir', '>=', $hari)
            ->orderBy('tanggal_mulai')->orderBy('id')->get()
            ->reject(fn ($m) => isset($sudah[$m->id]));
        $bookings = BookingRuangan::withCount('pesertas')->where('status', 'approved')
            ->whereIn('mou_id', $aktif->pluck('mou_id')->unique())
            ->whereDate('tanggal_selesai', '>=', $hari)->get()
            ->reject(fn ($b) => $b->lanjutanRotasi())->values();

        $terpakai = [];
        $hasil = ['ditautkan' => [], 'dilewati' => []];
        foreach ($aktif as $m) {
            [$b, $alasan] = self::cocokkan($m, $bookings, $terpakai);
            if (!$b) { $hasil['dilewati'][$alasan] = ($hasil['dilewati'][$alasan] ?? 0) + 1; continue; }
            if ($simpan) self::tautkan($m, $b, 'Ditautkan otomatis: mahasiswa sudah aktif.');
            $hasil['ditautkan'][] = ['mahasiswa' => $m->id, 'booking' => $b->id];
        }
        return $hasil;
    }
}
