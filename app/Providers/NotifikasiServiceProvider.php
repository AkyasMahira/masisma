<?php

namespace App\Providers;

use App\Models\BookingRuangan;
use App\Models\Dispensasi;
use App\Models\Invoice;
use App\Models\Mahasiswa;
use App\Models\Mou;
use App\Models\Pengajuan;
use App\Models\Presentasi;
use App\Models\RoomSequence;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Support\Notif;
use Illuminate\Support\ServiceProvider;

/**
 * Pemicu notifikasi lonceng dari perubahan data (event Eloquent), sehingga semua jalur
 * (controller, impor, artisan) ikut terkirim tanpa menyentuh tiap controller.
 * Semua pemicu dibungkus try/catch di Notif::kirim -> tidak pernah menggagalkan simpan data.
 */
class NotifikasiServiceProvider extends ServiceProvider
{
    private const LABEL_PENGAJUAN = ['magang' => 'magang', 'pra_penelitian' => 'penelitian'];

    public function boot(): void
    {
        $this->pengajuan();
        $this->dispensasi();
        $this->booking();
        $this->invoice();
        $this->akunDanMou();
        $this->presentasi();
    }

    private static function jenisPengajuan($p): string
    {
        return self::LABEL_PENGAJUAN[$p->jenis] ?? str_replace('_', ' ', (string) $p->jenis);
    }

    private function pengajuan(): void
    {
        Pengajuan::created(function (Pengajuan $p) {
            $nama = optional($p->user)->name ?? 'Pengguna';
            Notif::keAdmin('pengajuan', 'Pengajuan ' . self::jenisPengajuan($p) . ' baru', $nama . ' mengirim pengajuan baru.', route('admin.pengajuan.index'), 'bi-hourglass-split');
        });

        Pengajuan::updated(function (Pengajuan $p) {
            $jenis = self::jenisPengajuan($p);
            $urlMhs = route('pengajuan.index');

            if ($p->wasChanged('status') && in_array($p->status, ['approved', 'rejected'], true)) {
                $ok = $p->status === 'approved';
                Notif::kirim($p->user_id, 'pengajuan', 'Pengajuan ' . $jenis . ($ok ? ' disetujui' : ' ditolak'),
                    $ok ? 'Silakan lanjutkan langkah berikutnya di menu Pengajuan.' : 'Buka menu Pengajuan untuk melihat keterangan.',
                    $urlMhs, $ok ? 'bi-check-circle' : 'bi-x-circle');
            }
            if ($p->wasChanged('status_galasan') && $p->status_galasan === 'sent') {
                Notif::kirim($p->user_id, 'pengajuan', 'Surat balasan ' . $jenis . ' sudah dikirim', 'Unduh surat balasan di menu Pengajuan.', $urlMhs, 'bi-envelope-check');
            }
            if ($p->wasChanged('invoice') && $p->invoice) {
                Notif::kirim($p->user_id, 'pembayaran', 'Tagihan ' . $jenis . ' terbit', 'Silakan lakukan pembayaran lalu unggah bukti di menu Pengajuan.', $urlMhs, 'bi-receipt');
            }
            if ($p->wasChanged('status_pembayaran')) {
                if ($p->status_pembayaran === 'uploaded') {
                    $nama = optional($p->user)->name ?? 'Pengguna';
                    Notif::keAdmin('pembayaran', 'Bukti bayar diunggah', $nama . ' mengunggah bukti pembayaran ' . $jenis . '.', route('admin.pengajuan.index'), 'bi-cash-coin', true);
                } elseif ($p->status_pembayaran === 'verified') {
                    Notif::kirim($p->user_id, 'pembayaran', 'Pembayaran ' . $jenis . ' terverifikasi', null, $urlMhs, 'bi-patch-check');
                }
            }
        });
    }

    /** Ruangan tempat mahasiswa bertugas pada rentang tanggal dispensasi (sama dengan Dispensasi::untukRuangan). */
    private static function ruanganDispensasi(Dispensasi $d): array
    {
        $ids = RoomSequence::where('mahasiswa_id', $d->mahasiswa_id)
            ->whereDate('start_date', '<=', $d->tanggal_selesai)->whereDate('end_date', '>=', $d->tanggal_mulai)
            ->pluck('ruangan_id')
            ->merge(ShiftSchedule::where('mahasiswa_id', $d->mahasiswa_id)
                ->whereDate('tanggal', '>=', $d->tanggal_mulai)->whereDate('tanggal', '<=', $d->tanggal_selesai)
                ->pluck('ruangan_id'));
        if ($ids->isEmpty() && !RoomSequence::where('mahasiswa_id', $d->mahasiswa_id)->exists()) {
            $ids = collect([Mahasiswa::whereKey($d->mahasiswa_id)->value('ruangan_id')]);
        }
        return $ids->filter()->unique()->values()->all();
    }

    private function dispensasi(): void
    {
        Dispensasi::created(function (Dispensasi $d) {
            $nama = Mahasiswa::whereKey($d->mahasiswa_id)->value('nm_mahasiswa') ?? 'Mahasiswa';
            $judul = 'Dispensasi baru: ' . $nama;
            $pesan = trim(($d->kategori ? ucfirst(str_replace('_', ' ', $d->kategori)) . ' — ' : '') . \Illuminate\Support\Str::limit((string) $d->keterangan, 120));
            Notif::kirim(Notif::idKaru(self::ruanganDispensasi($d)), 'dispensasi', $judul, $pesan, route('kepala_ruangan.dispensasi.index'), 'bi-envelope-paper-heart');
            Notif::keAdmin('dispensasi', $judul, $pesan, route('admin.dispensasi.index'), 'bi-envelope-paper-heart');
        });

        Dispensasi::updated(function (Dispensasi $d) {
            if (!$d->wasChanged('status') || !in_array($d->status, ['approved', 'rejected'], true)) return;
            $userId = Mahasiswa::whereKey($d->mahasiswa_id)->value('user_id');
            $ok = $d->status === 'approved';
            Notif::kirim($userId, 'dispensasi', 'Dispensasi ' . ($ok ? 'disetujui' : 'ditolak'),
                $d->catatan_admin ? \Illuminate\Support\Str::limit((string) $d->catatan_admin, 200) : null,
                route('mahasiswa.dashboard'), $ok ? 'bi-check-circle' : 'bi-x-circle');
        });
    }

    private function booking(): void
    {
        BookingRuangan::created(function (BookingRuangan $b) {
            // Satu booking multi-prodi membuat beberapa rincian sekaligus: cukup satu notifikasi per grup
            if ($b->grup_id && BookingRuangan::where('grup_id', $b->grup_id)->where('id', '<', $b->id)->exists()) return;
            $instansi = optional($b->mou)->nama_instansi ?: optional($b->mou)->nama_universitas ?: 'Instansi';
            Notif::keAdmin('booking', 'Booking ruangan baru', $instansi . ' mengajukan booking praktik.', route('admin.booking.index'), 'bi-calendar-plus');
        });

        BookingRuangan::updated(function (BookingRuangan $b) {
            $instansi = optional($b->mou)->nama_instansi ?: optional($b->mou)->nama_universitas ?: 'Instansi';
            $ruang = optional($b->ruangan)->nm_ruangan;
            $label = trim(($b->prodi ?: 'Booking') . ($ruang ? ' — ' . $ruang : ''));
            $penerima = array_merge(Notif::idInstansi($b->mou_id), [$b->user_id]);
            $url = route('instansi.booking.create');

            if ($b->wasChanged('status') && in_array($b->status, ['approved', 'rejected'], true)) {
                $ok = $b->status === 'approved';
                Notif::kirim($penerima, 'booking', 'Booking ' . ($ok ? 'disetujui' : 'ditolak'), $label . ($b->catatan_admin ? ': ' . $b->catatan_admin : ''), $url, $ok ? 'bi-check-circle' : 'bi-x-circle');
            }
            if ($b->wasChanged('perubahan_status')) {
                if ($b->perubahan_status === 'menunggu') {
                    Notif::keAdmin('booking', 'Permintaan perubahan booking', $instansi . ' — ' . $label, route('admin.booking.index'), 'bi-pencil-square');
                } elseif (in_array($b->perubahan_status, ['disetujui', 'ditolak'], true)) {
                    Notif::kirim($penerima, 'booking', 'Perubahan booking ' . $b->perubahan_status, $label, $url, $b->perubahan_status === 'disetujui' ? 'bi-check-circle' : 'bi-x-circle');
                }
            }
        });
    }

    private function invoice(): void
    {
        Invoice::updated(function (Invoice $i) {
            if ($i->wasChanged('bukti_bayar') && $i->bukti_bayar) {
                Notif::keAdmin('pembayaran', 'Bukti bayar invoice ' . $i->no_invoice, ($i->instansi ?: 'Pembayar') . ' mengunggah bukti pembayaran.', route('admin.invoices.index'), 'bi-cash-coin', true);
            }
        });
    }

    private function akunDanMou(): void
    {
        User::created(function (User $u) {
            if (!in_array($u->role, ['user', 'instansi'], true)) return;
            Notif::keAdmin('akun', 'Pendaftar baru', $u->name . ($u->role === 'instansi' ? ' (instansi)' : ' (mahasiswa)') . ' mendaftar akun.', route('users.index'), 'bi-person-plus');
        });

        Mou::created(function (Mou $m) {
            Notif::keAdmin('mou', 'Pengajuan MoU baru', ($m->nama_instansi ?: $m->nama_universitas) . ' mengajukan kerja sama.', route('mou.index'), 'bi-file-earmark-text');
        });
    }

    private function presentasi(): void
    {
        Presentasi::saved(function (Presentasi $p) {
            $url = route('pengajuan.detail', ['jenis' => 'pra_penelitian']);
            if ($p->tanggal_presentasi && ($p->wasRecentlyCreated || $p->wasChanged(['tanggal_presentasi', 'waktu_mulai', 'tempat']))) {
                $tgl = \Carbon\Carbon::parse($p->tanggal_presentasi)->translatedFormat('d M Y');
                Notif::kirim($p->user_id, 'penelitian', 'Jadwal presentasi penelitian', $tgl . ($p->waktu_mulai ? ' pukul ' . substr($p->waktu_mulai, 0, 5) : '') . ($p->tempat ? ' di ' . $p->tempat : ''), $url, 'bi-easel');
            }
            if (!$p->wasRecentlyCreated && $p->wasChanged('status_penilaian') && $p->status_penilaian) {
                Notif::kirim($p->user_id, 'penelitian', 'Penilaian presentasi diperbarui', null, $url, 'bi-clipboard-check');
            }
        });
    }
}
