<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Support\PesanMahasiswa;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/** Admin: kirim pesan pop-up wajib-baca ke mahasiswa (tampil di kartu absen & dashboard mahasiswa). */
class PesanMahasiswaAdminController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $status = $request->query('status', '');

        $pesan = collect(PesanMahasiswa::semua());
        $mhs = Mahasiswa::with('mou')->whereIn('id', $pesan->keys()->map(fn ($k) => (int) $k))->get(['id', 'nm_mahasiswa', 'mou_id', 'status'])->keyBy('id');

        $baris = $pesan->map(function ($p, $id) use ($mhs) {
            $m = $mhs->get((int) $id);
            return (object) ($p + [
                'mahasiswa_id' => (int) $id,
                'nama' => $m->nm_mahasiswa ?? '(mahasiswa terhapus)',
                'kampus' => $m ? $m->univ_asal : null,
            ]);
        })
            ->when($cari !== '', fn ($c) => $c->filter(fn ($b) => stripos($b->nama . ' ' . $b->kampus . ' ' . $b->judul, $cari) !== false))
            ->when($status === 'belum', fn ($c) => $c->filter(fn ($b) => empty($b->dibaca_at)))
            ->when($status === 'sudah', fn ($c) => $c->filter(fn ($b) => !empty($b->dibaca_at)))
            ->sortByDesc('dibuat_at')->values();

        $hal = LengthAwarePaginator::resolveCurrentPage();
        $daftar = new LengthAwarePaginator($baris->forPage($hal, 25), $baris->count(), 25, $hal, ['path' => $request->url(), 'query' => $request->query()]);

        $semuaPesan = $pesan->values();
        $ringkas = [
            'total' => $semuaPesan->count(),
            'belum' => $semuaPesan->filter(fn ($p) => empty($p['dibaca_at']))->count(),
        ];

        $pilihan = Mahasiswa::with('mou', 'ruangan')->where('status', Mahasiswa::STATUS_ACTIVE)
            ->orderBy('nm_mahasiswa')->get(['id', 'nm_mahasiswa', 'mou_id', 'ruangan_id']);

        return view('admin.pesan_mahasiswa', compact('daftar', 'ringkas', 'pilihan', 'cari', 'status'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:120',
            'isi' => 'required|string|max:4000',
            'semua' => 'nullable|boolean',
            'mahasiswa_ids' => 'required_unless:semua,1|array',
            'mahasiswa_ids.*' => 'integer|exists:mahasiswas,id',
        ], [
            'mahasiswa_ids.required_unless' => 'Pilih minimal satu mahasiswa, atau centang "Semua mahasiswa aktif".',
        ]);

        $ids = $request->boolean('semua')
            ? Mahasiswa::where('status', Mahasiswa::STATUS_ACTIVE)->pluck('id')->all()
            : $data['mahasiswa_ids'];
        $n = PesanMahasiswa::kirimBanyak($ids, trim($data['judul']), trim($data['isi']), auth()->id());
        Log::info('Pesan ke mahasiswa dikirim oleh admin #' . auth()->id() . ' ke ' . $n . ' mahasiswa: ' . $data['judul']);

        return redirect()->route('admin.pesan_mahasiswa.index')
            ->with('success', "Pesan dikirim ke {$n} mahasiswa. Akan muncul sebagai pop-up saat mereka membuka kartu absen atau dashboard.");
    }

    public function tampilkanLagi(int $mahasiswa)
    {
        PesanMahasiswa::tampilkanLagi($mahasiswa);
        return back()->with('success', 'Pesan akan muncul lagi saat mahasiswa membuka Sindikat.');
    }

    public function destroy(int $mahasiswa)
    {
        PesanMahasiswa::hapus($mahasiswa);
        return back()->with('success', 'Pesan ditarik.');
    }
}
