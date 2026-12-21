<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use App\Models\TnaForm;
use App\Models\TnaPelatihan;
use App\Support\Tna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Form TNA (Analisis Kebutuhan Pelatihan) Unit/Ruang — diisi Kepala Ruang, direkap Diklat.
 * Struktur & rumus mengikuti "Form TNA Kepala Unit & Ruang RSUD SLG Tahun 2027.xlsx".
 */
class TnaController extends Controller
{
    // ===================================================================
    // KEPALA RUANG
    // ===================================================================

    private function ruanganKaru(): Ruangan
    {
        abort_unless(in_array(Auth::user()->role, ['ruangan', 'kepala_ruangan']), 403);
        $r = Ruangan::where('user_id', Auth::id())->first();
        abort_unless($r, 404, 'Akun Ruangan belum disetting.');
        return $r;
    }

    private function tahun(Request $request): int
    {
        $t = (int) $request->query('tahun', Tna::TAHUN_DEFAULT);
        return ($t >= 2024 && $t <= 2100) ? $t : Tna::TAHUN_DEFAULT;
    }

    public function karuForm(Request $request)
    {
        $ruangan = $this->ruanganKaru();
        $tahun = $this->tahun($request);
        $form = TnaForm::firstOrNew(['tahun' => $tahun, 'ruangan_id' => $ruangan->id], [
            'nama_ruangan' => $ruangan->nm_ruangan,
            'nama_kepala' => Auth::user()->name,
            'tanggal_pengisian' => now(),
            'status_pelatihan' => [], 'masalah_mutu' => [], 'usulan' => [],
        ]);
        return view('tna.form', $this->dataForm($form) + ['ruangan' => $ruangan, 'tahun' => $tahun]);
    }

    public function karuSimpan(Request $request)
    {
        $ruangan = $this->ruanganKaru();
        $tahun = $this->tahun($request);
        $kirim = $request->input('aksi') === 'kirim';

        $angka = 'nullable|integer|min:0|max:100000';
        $data = $request->validate([
            'unit' => ['required', Rule::in(Tna::UNIT)],
            'nama_ruangan' => 'required|string|max:150',
            'nama_kepala' => 'required|string|max:150',
            'tanggal_pengisian' => 'required|date',
            'jumlah_tenaga' => ($kirim ? 'required' : 'nullable') . '|integer|min:0|max:100000',
            'kapasitas' => 'nullable|string|max:150',
            'status' => 'nullable|array',
            'status.*.wajib' => $angka, 'status.*.valid' => $angka, 'status.*.akan' => $angka, 'status.*.kadaluarsa' => $angka,
            'masalah' => 'nullable|array|max:30',
            'masalah.*.indikator' => 'nullable|string|max:300',
            'masalah.*.capaian' => 'nullable|string|max:50',
            'masalah.*.target' => 'nullable|string|max:50',
            'masalah.*.penyebab' => ['nullable', Rule::in(Tna::PENYEBAB)],
            'masalah.*.pelatihan' => 'nullable|string|max:300',
            'usulan' => 'nullable|array|max:50',
            'usulan.*.nama' => 'nullable|string|max:300',
            'usulan.*.dasar' => ['nullable', Rule::in(Tna::DASAR_USULAN)],
            'usulan.*.peserta' => $angka,
            'usulan.*.urgensi' => 'nullable|integer|between:1,5',
            'usulan.*.dampak' => 'nullable|integer|between:1,5',
            'usulan.*.waktu' => ['nullable', Rule::in(Tna::WAKTU)],
            'usulan.*.gap' => 'nullable|string|max:2000',
            'usulan.*.sumber' => ['nullable', Rule::in(Tna::SUMBER_DATA)],
            'usulan.*.metode' => ['nullable', Rule::in(Tna::METODE)],
            'usulan.*.indikator' => 'nullable|string|max:2000',
            'usulan.*.catatan' => 'nullable|string|max:1000',
        ], [
            'unit.required' => 'Pilih Unit/Ruangan pada Bagian I.',
            'jumlah_tenaga.required' => 'Jumlah tenaga di unit wajib diisi sebelum dikirim.',
        ]);

        // Bagian II: hanya pelatihan wajib unit terpilih; judul & masa berlaku disalin (snapshot).
        $jmlTenaga = Tna::angka($data['jumlah_tenaga'] ?? null);
        $status = [];
        foreach (TnaPelatihan::wajibUntuk($data['unit']) as $p) {
            $in = $data['status'][$p->id] ?? [];
            $wajib = Tna::angka($in['wajib'] ?? null) ?? $jmlTenaga;
            $status[] = Tna::hitungStatus([
                'pelatihan_id' => $p->id, 'judul' => $p->judul, 'masa_berlaku' => $p->masa_berlaku,
                'wajib' => $wajib, 'valid' => Tna::angka($in['valid'] ?? null),
                'akan' => Tna::angka($in['akan'] ?? null), 'kadaluarsa' => Tna::angka($in['kadaluarsa'] ?? null),
            ]);
        }

        $masalah = collect($data['masalah'] ?? [])->map(fn ($r) => array_map(fn ($v) => is_string($v) ? trim($v) : $v, $r))
            ->filter(fn ($r) => ($r['indikator'] ?? '') !== '')->values()->all();

        $usulan = collect($data['usulan'] ?? [])->map(fn ($r) => array_map(fn ($v) => is_string($v) ? trim($v) : $v, $r))
            ->filter(fn ($r) => ($r['nama'] ?? '') !== '')
            ->map(fn ($r) => Tna::hitungUsulan(array_merge($r, [
                'peserta' => Tna::angka($r['peserta'] ?? null),
                'urgensi' => Tna::angka($r['urgensi'] ?? null),
                'dampak' => Tna::angka($r['dampak'] ?? null),
            ])))->values()->all();

        if ($kirim) {
            $kurang = collect($status)->where('cek', 'Periksa')->pluck('judul');
            if ($kurang->isNotEmpty()) {
                return back()->withInput()->with('error', 'Belum bisa dikirim: jumlah Valid + Akan kadaluarsa + Kadaluarsa/belum harus sama dengan Jumlah staf wajib pada ' . $kurang->count() . ' pelatihan (kolom Cek = "Periksa"), mis. ' . $kurang->first() . '.');
            }
            if (!$usulan) {
                return back()->withInput()->with('error', 'Belum bisa dikirim: isi minimal satu usulan pelatihan pada Bagian IV.');
            }
            $tanpaSkor = collect($usulan)->whereNull('skor')->pluck('nama');
            if ($tanpaSkor->isNotEmpty()) {
                return back()->withInput()->with('error', 'Belum bisa dikirim: isi Urgensi dan Dampak untuk usulan "' . $tanpaSkor->first() . '".');
            }
        }

        $form = TnaForm::firstOrNew(['tahun' => $tahun, 'ruangan_id' => $ruangan->id]);
        $form->fill([
            'user_id' => Auth::id(),
            'unit' => $data['unit'], 'nama_ruangan' => $data['nama_ruangan'], 'nama_kepala' => $data['nama_kepala'],
            'tanggal_pengisian' => $data['tanggal_pengisian'], 'jumlah_tenaga' => $jmlTenaga, 'kapasitas' => $data['kapasitas'] ?? null,
            'status_pelatihan' => $status, 'masalah_mutu' => $masalah, 'usulan' => $usulan,
        ]);
        if ($kirim) { $form->status = 'dikirim'; $form->dikirim_at = now(); }
        elseif (!$form->exists) { $form->status = 'draf'; }
        $form->save();

        return redirect()->route('kepala_ruangan.tna', ['tahun' => $tahun])->with('success', $kirim
            ? 'Form TNA ' . $tahun . ' terkirim ke Bagian Diklat. Masih bisa diperbarui bila ada perubahan.'
            : 'Draf TNA tersimpan.' . ($form->sudahDikirim() ? ' (Perubahan langsung terlihat oleh Diklat karena form sudah pernah dikirim.)' : ''));
    }

    public function karuCetak(Request $request)
    {
        $ruangan = $this->ruanganKaru();
        $form = TnaForm::where('tahun', $this->tahun($request))->where('ruangan_id', $ruangan->id)->firstOrFail();
        return view('tna.cetak', ['form' => $form]);
    }

    private function dataForm(TnaForm $form): array
    {
        $matriks = TnaPelatihan::where('aktif', true)->urut()->get(['id', 'judul', 'masa_berlaku', 'unit_wajib'])
            ->map(fn ($p) => ['id' => $p->id, 'judul' => $p->judul, 'masa_berlaku' => $p->masa_berlaku, 'unit' => array_values((array) $p->unit_wajib)]);
        return ['form' => $form, 'matriks' => $matriks];
    }

    // ===================================================================
    // ADMIN DIKLAT
    // ===================================================================

    private function admin(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403);
    }

    public function adminIndex(Request $request)
    {
        $this->admin();
        $tahun = $this->tahun($request);
        $forms = TnaForm::where('tahun', $tahun)->get()->keyBy('ruangan_id');
        $ruangans = Ruangan::whereNotNull('user_id')->orderBy('nm_ruangan')->get(['id', 'nm_ruangan', 'user_id'])
            ->map(function ($r) use ($forms) {
                $f = $forms[$r->id] ?? null;
                $r->tna = $f;
                $r->ringkas = $f ? Tna::ringkas($f) : null;
                $r->status_tna = $f ? $f->status : 'belum';
                return $r;
            });
        $status = $request->query('status');
        $tampil = $status ? $ruangans->where('status_tna', $status)->values() : $ruangans;
        $tahunAda = TnaForm::distinct()->orderByDesc('tahun')->pluck('tahun')->push($tahun)->push(Tna::TAHUN_DEFAULT)->unique()->sortDesc()->values();

        return view('admin.tna.index', [
            'tahun' => $tahun, 'tahunAda' => $tahunAda, 'ruangans' => $tampil, 'status' => $status,
            'jml' => ['total' => $ruangans->count(), 'dikirim' => $ruangans->where('status_tna', 'dikirim')->count(),
                'draf' => $ruangans->where('status_tna', 'draf')->count(), 'belum' => $ruangans->where('status_tna', 'belum')->count()],
        ]);
    }

    public function adminShow($id)
    {
        $this->admin();
        return view('tna.cetak', ['form' => TnaForm::with('ruangan')->findOrFail($id), 'admin' => true]);
    }

    public function adminKembalikan($id)
    {
        $this->admin();
        $f = TnaForm::findOrFail($id);
        $f->update(['status' => 'draf', 'dikirim_at' => null]);
        return back()->with('success', 'Form TNA ' . $f->nama_ruangan . ' dikembalikan ke draf agar dilengkapi Kepala Ruang.');
    }

    public function adminRekapUsulan(Request $request)
    {
        $this->admin();
        $tahun = $this->tahun($request);
        $draf = $request->boolean('draf');
        $forms = TnaForm::where('tahun', $tahun)->when(!$draf, fn ($q) => $q->where('status', 'dikirim'))->get();

        $baris = collect();
        foreach ($forms as $f) {
            foreach ((array) $f->usulan as $u) {
                $u = Tna::hitungUsulan($u);
                $baris->push($u + ['ruangan' => $f->nama_ruangan, 'unit' => $f->unit, 'form_id' => $f->id, 'status_form' => $f->status]);
            }
        }
        $baris = $baris->sortByDesc(fn ($u) => [(int) ($u['skor'] ?? 0), (int) ($u['peserta'] ?? 0)])->values();

        // Gabungan per nama pelatihan (huruf besar/kecil & spasi diabaikan)
        $gabung = $baris->groupBy(fn ($u) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($u['nama']))))
            ->map(function ($g) {
                $skorMaks = $g->max(fn ($u) => (int) ($u['skor'] ?? 0));
                return [
                    'nama' => $g->first()['nama'],
                    'jml_ruangan' => $g->pluck('ruangan')->unique()->count(),
                    'ruangan' => $g->pluck('ruangan')->unique()->implode(', '),
                    'peserta' => $g->sum(fn ($u) => (int) ($u['peserta'] ?? 0)),
                    'skor_maks' => $skorMaks,
                    'skor_rata' => round($g->avg(fn ($u) => (int) ($u['skor'] ?? 0)), 1),
                    'prioritas' => Tna::prioritas($skorMaks ?: null),
                    'waktu' => $g->pluck('waktu')->filter()->unique()->implode(', '),
                    'metode' => $g->pluck('metode')->filter()->unique()->implode(', '),
                ];
            })->sortByDesc(fn ($x) => [$x['skor_maks'], $x['peserta']])->values();

        return view('admin.tna.rekap', compact('tahun', 'baris', 'gabung', 'draf') + ['jmlForm' => $forms->count()]);
    }

    // ---------- Matriks pelatihan wajib ----------

    public function adminMatriks()
    {
        $this->admin();
        return view('admin.tna.matriks', ['pelatihan' => TnaPelatihan::urut()->get(), 'unit' => Tna::UNIT]);
    }

    public function adminMatriksSimpan(Request $request)
    {
        $this->admin();
        // Dikirim sebagai satu JSON (53 pelatihan x 20 unit melebihi max_input_vars bila per-isian).
        $request->merge(['p' => json_decode((string) $request->input('data'), true)]);
        $data = $request->validate([
            'p' => 'required|array|max:500',
            'p.*.judul' => 'nullable|string|max:500',
            'p.*.kelompok' => 'nullable|in:Umum,Khusus',
            'p.*.frekuensi' => 'nullable|string|max:255',
            'p.*.masa_berlaku' => 'nullable|string|max:100',
            'p.*.dasar_regulasi' => 'nullable|string|max:500',
            'p.*.unit' => 'nullable|array',
            'p.*.unit.*' => [Rule::in(Tna::UNIT)],
            'p.*.aktif' => 'nullable',
        ]);
        $urut = 0; $baru = 0; $ubah = 0;
        foreach ($data['p'] as $key => $r) {
            $judul = trim(preg_replace('/\s+/u', ' ', (string) ($r['judul'] ?? '')));
            $isi = [
                'urutan' => ++$urut, 'judul' => $judul, 'kelompok' => $r['kelompok'] ?? 'Umum',
                'frekuensi' => $r['frekuensi'] ?? null, 'masa_berlaku' => $r['masa_berlaku'] ?? null,
                'dasar_regulasi' => $r['dasar_regulasi'] ?? null,
                'unit_wajib' => array_values(array_intersect(Tna::UNIT, (array) ($r['unit'] ?? []))),
                'aktif' => !empty($r['aktif']),
            ];
            if (str_starts_with((string) $key, 'baru')) {
                if ($judul === '') { $urut--; continue; }
                TnaPelatihan::create($isi); $baru++;
            } elseif ($p = TnaPelatihan::find((int) $key)) {
                if ($judul === '') { $isi['judul'] = $p->judul; }
                $p->fill($isi);
                if ($p->isDirty()) { $p->save(); $ubah++; }
            }
        }
        return back()->with('success', "Matriks tersimpan: {$baru} pelatihan baru, {$ubah} diperbarui.");
    }
}
