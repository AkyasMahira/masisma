<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Mahasiswa;
use App\Models\WajahTerdaftar;
use App\Support\AbsenWajah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** Admin: pengaturan absen wajah, daftar wajah terdaftar, reset pendaftaran. */
class AbsenWajahAdminController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        $wajah = WajahTerdaftar::with('user:id,name,email')
            ->when($cari !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%")))
            ->latest()->paginate(24)->withQueryString();

        $aktifIds = Mahasiswa::where('status', Mahasiswa::STATUS_ACTIVE)->pluck('user_id')->filter()->unique();
        $sudah = WajahTerdaftar::whereIn('user_id', $aktifIds)->count();

        $hariIni = now()->toDateString();
        $statHariIni = Absensi::whereDate('created_at', $hariIni)->whereNotNull('status_wajah')
            ->selectRaw('status_wajah, count(*) t')->groupBy('status_wajah')->pluck('t', 'status_wajah');

        $d = AbsenWajah::baca();
        return view('admin.absen_wajah', [
            'aktif' => AbsenWajah::aktif(),
            'ambang' => AbsenWajah::ambang(),
            'wajib' => AbsenWajah::wajib(),
            'wajibMulai' => AbsenWajah::wajibMulai() ?? (AbsenWajah::aktif() ? null : now()->addWeek()->toDateString()),
            'layananHidup' => AbsenWajah::sehat(),
            'adaToken' => (bool) config('services.wajah.token'),
            'wajah' => $wajah,
            'cari' => $cari,
            'jumlahAktif' => $aktifIds->count(),
            'jumlahSudah' => $sudah,
            'statHariIni' => $statHariIni,
            'diubahAt' => $d['diubah_at'] ?? null,
            'pengecualian' => $this->daftarPengecualian(),
            'pilihanMhs' => Mahasiswa::where('status', Mahasiswa::STATUS_ACTIVE)->whereNotNull('user_id')->orderBy('nm_mahasiswa')->get(['id', 'user_id', 'nm_mahasiswa']),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'aktif' => 'nullable|boolean',
            'ambang' => 'required|numeric|min:0.25|max:0.8',
            'wajib_mulai' => 'nullable|date_format:Y-m-d',
        ], ['wajib_mulai.date_format' => 'Format tanggal wajib tidak valid.']);
        $aktif = $request->boolean('aktif');
        if ($aktif && !AbsenWajah::sehat()) {
            return back()->withErrors(['aktif' => 'Layanan wajah tidak berjalan / tidak bisa dihubungi. Jalankan face-service dulu sebelum mengaktifkan.']);
        }
        $wajibMulai = $request->filled('wajib_mulai') ? $request->wajib_mulai : null;
        AbsenWajah::simpan($aktif, (float) $request->ambang, auth()->id(), $wajibMulai);
        Log::info('Pengaturan absen wajah diubah oleh user #' . auth()->id() . ': aktif=' . ($aktif ? 1 : 0) . ' ambang=' . $request->ambang . ' wajib_mulai=' . ($wajibMulai ?? '-'));

        if (!$aktif) return back()->with('success', 'Absen wajah dinonaktifkan. Absen kembali hanya dengan lokasi + HP terdaftar.');
        if ($wajibMulai && $wajibMulai > now()->toDateString()) {
            return back()->with('success', 'Absen wajah AKTIF (masa transisi). Mahasiswa wajib daftar wajah; absen dengan selfie boleh dipilih sampai wajib mulai ' . \Carbon\Carbon::parse($wajibMulai)->translatedFormat('d F Y') . '.');
        }
        return back()->with('success', 'Absen wajah AKTIF dan WAJIB. Mahasiswa harus daftar wajah dan absen dengan selfie.');
    }

    private function daftarPengecualian()
    {
        $p = AbsenWajah::pengecualian();
        $mhs = Mahasiswa::whereIn('user_id', array_map('intval', array_keys($p)))->latest('id')->get(['user_id', 'nm_mahasiswa'])->keyBy('user_id');
        return collect($p)->map(fn ($v, $uid) => (object) ($v + ['user_id' => (int) $uid, 'nama' => optional($mhs->get((int) $uid))->nm_mahasiswa ?? 'User #' . $uid]))
            ->sortByDesc('at')->values();
    }

    /** Kecualikan mahasiswa dari absen wajah (kamera HP tidak bisa dipakai browser, dll). */
    public function kecualikan(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'alasan' => 'required|string|max:200',
        ], ['user_id.required' => 'Pilih mahasiswa.', 'alasan.required' => 'Isi alasan pengecualian.']);
        AbsenWajah::kecualikan((int) $data['user_id'], trim($data['alasan']), auth()->id());
        Log::warning('Absen wajah: user #' . $data['user_id'] . ' DIKECUALIKAN oleh admin #' . auth()->id() . ': ' . $data['alasan']);
        return back()->with('success', 'Mahasiswa dikecualikan dari absen wajah. Ia bisa absen tanpa selfie (lokasi & HP terdaftar tetap dicek).');
    }

    public function hapusKecuali(int $user)
    {
        AbsenWajah::hapusPengecualian($user);
        Log::info('Absen wajah: pengecualian user #' . $user . ' dicabut oleh admin #' . auth()->id());
        return back()->with('success', 'Pengecualian dicabut. Mahasiswa kembali wajib absen wajah.');
    }

    /** Hapus pendaftaran wajah (mis. salah orang / wajah berubah) -> mahasiswa daftar ulang dari kartu absen. */
    public function reset(WajahTerdaftar $wajah)
    {
        if ($wajah->foto_path) Storage::disk('local')->delete($wajah->foto_path);
        $nama = optional($wajah->user)->name;
        $wajah->delete();
        Log::info('Pendaftaran wajah user #' . $wajah->user_id . ' direset oleh admin #' . auth()->id());

        return back()->with('success', 'Pendaftaran wajah ' . $nama . ' dihapus. Ia bisa mendaftar ulang dari kartu absen.');
    }

    /** Riwayat absen wajah seorang mahasiswa (dimuat ke modal saat kartu wajah diklik). */
    public function riwayat(WajahTerdaftar $wajah)
    {
        $wajah->load('user:id,name,email');
        $mhs = Mahasiswa::where('user_id', $wajah->user_id)->get(['id', 'nm_mahasiswa', 'status', 'tanggal_mulai', 'tanggal_berakhir']);
        $absen = Absensi::whereIn('mahasiswa_id', $mhs->pluck('id'))
            ->where(fn ($q) => $q->whereNotNull('status_wajah')->orWhereNotNull('foto_wajah'))
            ->latest()->limit(60)
            ->get(['id', 'mahasiswa_id', 'type', 'jam_masuk', 'jam_keluar', 'foto_wajah', 'skor_wajah', 'status_wajah', 'created_at']);

        // Ruangan tiap absen: dari jadwal rolling (room_sequences) yang mencakup tanggal shift (tanggal jam masuk)
        $rolling = \App\Models\RoomSequence::with('ruangan:id,nm_ruangan')->whereIn('mahasiswa_id', $mhs->pluck('id'))->get();
        foreach ($absen as $a) {
            $tgl = \Carbon\Carbon::parse($a->jam_masuk ?? $a->created_at)->toDateString();
            $seq = $rolling->first(fn ($r) => $r->mahasiswa_id == $a->mahasiswa_id
                && \Carbon\Carbon::parse($r->start_date)->toDateString() <= $tgl && \Carbon\Carbon::parse($r->end_date)->toDateString() >= $tgl);
            $a->nama_ruangan = optional(optional($seq)->ruangan)->nm_ruangan;
        }

        $ringkas = [
            'cocok' => $absen->where('status_wajah', 'cocok')->count(),
            'belum' => $absen->where('status_wajah', 'tidak_terverifikasi')->count(),
            'tanpa' => $absen->where('status_wajah', 'tanpa_wajah')->count(),
        ];

        return view('admin.absen_wajah_riwayat', compact('wajah', 'mhs', 'absen', 'ringkas'));
    }

    public function foto(WajahTerdaftar $wajah)
    {
        abort_unless($wajah->foto_path && Storage::disk('local')->exists($wajah->foto_path), 404);
        return Storage::disk('local')->response($wajah->foto_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }
}
