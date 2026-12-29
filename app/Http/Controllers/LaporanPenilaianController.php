<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Ruangan;
use App\Models\IndikatorPenilaian;
use Illuminate\Http\Request;

class LaporanPenilaianController extends Controller
{
    /**
     * Laporan penilaian ADMIN lintas ruangan.
     * Satu baris per (mahasiswa x ruangan yang sudah dinilai).
     * Filter: ruangan / prodi / instansi / rentang / nama. Unduh CSV.
     */
    public function laporan(Request $request)
    {
        $ruanganMap = Ruangan::pluck('nm_ruangan', 'id')->toArray();

        // Opsi dropdown
        $semuaMhs = Mahasiswa::with('mou')->get();
        $prodiOptions = $semuaMhs->pluck('prodi')->filter()->unique()->sort()->values();
        $instansiOptions = $semuaMhs->map(function ($m) { return $m->mou->nama_universitas ?? $m->univ_asal; })->filter()->unique()->sort()->values();
        $ruanganOptions = $ruanganMap;

        // Filter
        $search    = trim((string) $request->get('q', ''));
        $prodi     = $request->get('prodi');
        $instansi  = $request->get('instansi');
        $ruanganId = $request->get('ruangan');
        $start     = $request->get('start');
        $end       = $request->get('end');

        $q = Mahasiswa::with('mou', 'roomSequences');
        if ($search !== '') $q->where('nm_mahasiswa', 'like', "%{$search}%");
        if ($prodi) $q->where('prodi', $prodi);
        if ($instansi) {
            $q->where(function ($w) use ($instansi) {
                // univ_asal hanya accessor (dari MOU), bukan kolom -> filter langsung ke tabel MOU
                $w->whereHas('mou', function ($m) use ($instansi) {
                    $m->where('nama_universitas', $instansi)->orWhere('nama_instansi', $instansi);
                });
            });
        }
        if ($start) $q->whereDate('tanggal_berakhir', '>=', $start);
        if ($end)   $q->whereDate('tanggal_mulai', '<=', $end);

        $list = $q->orderBy('nm_mahasiswa')->get();

        // Jika difilter 1 ruangan -> tampilkan kolom indikator ruangan itu
        $indikators = collect();
        $namaIndRuangan = [];
        if ($ruanganId) {
            $indikators = \App\Support\IndikatorRuangan::untuk((int) $ruanganId);
            $namaIndRuangan = \App\Support\IndikatorRuangan::untuk((int) $ruanganId, false)->pluck('nama')
                ->map(function ($n) { return (string) $n; })->flip()->all();
        }

        $rows = [];
        foreach ($list as $m) {
            $nilaiJson = is_string($m->nilai_ruangan_json) ? json_decode($m->nilai_ruangan_json, true) : ($m->nilai_ruangan_json ?? []);
            $evalJson  = is_string($m->nilai_evaluasi) ? json_decode($m->nilai_evaluasi, true) : ($m->nilai_evaluasi ?? []);
            if (!is_array($nilaiJson)) $nilaiJson = [];
            if (!is_array($evalJson)) $evalJson = [];

            // Tulisan stase asli dari jadwal (kunci menyimpan huruf kapital)
            $staseAsli = $m->roomSequences->filter(fn ($sq) => $sq->stase)->mapWithKeys(fn ($sq) => [$sq->kunci_nilai => $sq->stase])->all();
            foreach ($nilaiJson as $kunci => $nilaiAkhir) {
                // Kunci "12" (tanpa stase) atau "12|KMB" (ruangan + stase)
                $rid = Mahasiswa::ruanganDariKunci($kunci);
                $stase = Mahasiswa::staseDariKunci($kunci);
                if ($ruanganId && $rid !== (int) $ruanganId) continue;

                $eval = $evalJson[$kunci] ?? [];
                if (!is_array($eval)) $eval = [];

                $perInd = [];
                foreach ($indikators as $ind) $perInd[$ind->nama] = $eval[$ind->nama] ?? '';

                // 1 ruangan dipilih: bawa juga nilai indikator lain (poin penilaian kampus)
                if ($ruanganId) {
                    $kampus = $m->pakaiPoinKampus();
                    foreach ($eval as $nama => $v) {
                        $nama = (string) $nama;
                        if ($nama === 'catatan' || array_key_exists($nama, $perInd)) continue;
                        if (!is_scalar($v) && $v !== null) continue; // format lama (sikap/keahlian bertingkat) bukan kolom
                        if (!$kampus && isset($namaIndRuangan[$nama])) continue;   // indikator ruangan nonaktif
                        $perInd[$nama] = $v;
                    }
                }

                $rows[] = [
                    'mhs'        => $m,
                    'instansi'   => $m->mou->nama_universitas ?? ($m->univ_asal ?: '-'),
                    'periode'    => optional($m->tanggal_mulai)->format('d/m/Y') . ' - ' . optional($m->tanggal_berakhir)->format('d/m/Y'),
                    'ruangan'    => Mahasiswa::labelSlot($ruanganMap[$rid] ?? ('Ruang #' . $rid), $staseAsli[$kunci] ?? $stase),
                    'nilai'      => $nilaiAkhir,
                    'indikator'  => $perInd,
                    'catatan'    => $eval['catatan'] ?? '',
                ];
            }
        }

        // Urutkan: nama lalu ruangan
        usort($rows, function ($a, $b) {
            $c = strcmp($a['mhs']->nm_mahasiswa, $b['mhs']->nm_mahasiswa);
            return $c !== 0 ? $c : strcmp($a['ruangan'], $b['ruangan']);
        });

        // Kolom tambahan untuk poin penilaian kampus (kolom indikator hanya tampil bila 1 ruangan dipilih)
        if ($ruanganId) {
            [$indikators, $rows] = \App\Http\Controllers\KepalaRuanganController::tambahKolomIndikatorLain($indikators, $rows);
        }

        // Unduh Excel
        if ($request->get('export') === 'xlsx') {
            $head = array_merge(['No', 'Nama', 'Prodi', 'Instansi', 'Periode', 'Ruangan'], collect($indikators)->pluck('nama')->all(), ['Nilai Akhir', 'Catatan']);
            $isi = [];
            foreach (array_values($rows) as $i => $r) {
                $line = [$i + 1, $r['mhs']->nm_mahasiswa, $r['mhs']->prodi, $r['instansi'], $r['periode'], $r['ruangan']];
                foreach ($indikators as $ind) $line[] = $r['indikator'][$ind->nama];
                $line[] = $r['nilai'];
                $line[] = $r['catatan'];
                $isi[] = $line;
            }
            return \App\Support\XlsxSederhana::unduh($head, $isi, 'Laporan_Penilaian_Admin_' . date('Ymd_His') . '.xlsx', 'Penilaian');
        }

        // Unduh CSV
        if ($request->get('export') === 'csv') {
            $filename = 'Laporan_Penilaian_Admin_' . date('Ymd_His') . '.csv';
            return response()->stream(function () use ($rows, $indikators) {
                $out = fopen('php://output', 'w');
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
                $head = ['No', 'Nama', 'Prodi', 'Instansi', 'Periode', 'Ruangan'];
                foreach ($indikators as $ind) $head[] = $ind->nama;
                $head[] = 'Nilai Akhir';
                $head[] = 'Catatan';
                fputcsv($out, $head);
                $no = 1;
                foreach ($rows as $r) {
                    $m = $r['mhs'];
                    $line = [$no++, $m->nm_mahasiswa, $m->prodi, $r['instansi'], $r['periode'], $r['ruangan']];
                    foreach ($indikators as $ind) $line[] = $r['indikator'][$ind->nama];
                    $line[] = $r['nilai'];
                    $line[] = $r['catatan'];
                    fputcsv($out, $line);
                }
                fclose($out);
            }, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        return view('admin.laporan_penilaian', compact(
            'rows', 'indikators', 'prodiOptions', 'instansiOptions', 'ruanganOptions',
            'search', 'prodi', 'instansi', 'ruanganId', 'start', 'end'
        ));
    }

    /** ADMIN: setup indikator penilaian untuk ruangan yang dipilih, atau standar Tim Diklat (ruangan=diklat). */
    public function setupPenilaian(Request $request)
    {
        $ruanganSelector = Ruangan::orderBy('nm_ruangan')->pluck('nm_ruangan', 'id');
        $ruanganId = $request->get('ruangan');

        $ruangan = null;
        $indikators = collect();
        $sumber = null;
        $pemakaiKampus = collect();
        $resetAction = route('admin.setup_penilaian.standar');
        if ($ruanganId === 'diklat') {
            // Objek tiruan agar tampilan setup bisa dipakai untuk template Tim Diklat
            $ruangan = (object) ['id' => 'diklat', 'nm_ruangan' => 'Standar Tim Diklat (semua ruangan yang belum mengatur sendiri)'];
            $indikators = collect(\App\Support\IndikatorRuangan::templat())->map(fn ($r) => (object) $r);
            $sumber = 'templat';
        } elseif ($ruanganId) {
            $ruangan = Ruangan::find($ruanganId);
            if ($ruangan) {
                $indikators = \App\Support\IndikatorRuangan::untuk($ruangan->id, false);
                $sumber = \App\Support\IndikatorRuangan::sumber($ruangan->id);
                $pemakaiKampus = \App\Support\IndikatorRuangan::pemakaiKampus($ruangan->id);
            }
        }

        $syncAction = route('admin.setup_penilaian.sync');
        $backUrl    = route('admin.laporan_penilaian');
        $jumlahIkutDiklat = \App\Support\IndikatorRuangan::ruanganIkutDiklat()->count();

        return view('ruangan_dashboard.setup_penilaian', compact('ruangan', 'indikators', 'syncAction', 'backUrl', 'ruanganSelector', 'ruanganId', 'sumber', 'pemakaiKampus', 'resetAction', 'jumlahIkutDiklat'));
    }

    /** ADMIN: simpan indikator untuk ruangan tertentu, atau standar Tim Diklat (ruangan_id=diklat). */
    public function syncPenilaian(Request $request)
    {
        if ($request->input('ruangan_id') === 'diklat') {
            \App\Support\IndikatorRuangan::simpanTemplat((array) $request->input('indikator', []));
            return redirect()->route('admin.setup_penilaian', ['ruangan' => 'diklat'])->with('success', 'Standar indikator Tim Diklat disimpan.');
        }
        $request->validate(['ruangan_id' => 'required|exists:ruangans,id']);
        $ruanganId = (int) $request->ruangan_id;
        \App\Support\IndikatorRuangan::simpanRuangan($ruanganId, (array) $request->input('indikator', []));

        return redirect()->route('admin.setup_penilaian', ['ruangan' => $ruanganId])->with('success', 'Indikator penilaian ruangan berhasil disimpan.');
    }

    /** ADMIN: kembalikan indikator ruangan ke standar Tim Diklat. */
    public function standarPenilaian(Request $request)
    {
        $request->validate(['ruangan_id' => 'required|exists:ruangans,id']);
        IndikatorPenilaian::where('ruangan_id', (int) $request->ruangan_id)->delete();
        return redirect()->route('admin.setup_penilaian', ['ruangan' => (int) $request->ruangan_id])->with('success', 'Indikator ruangan dikembalikan ke standar Tim Diklat.');
    }
}
