<?php

namespace App\Http\Controllers;

use App\Models\MasterKompetensi;
use Illuminate\Http\Request;

class MasterKompetensiController extends Controller
{
    public function index()
    {
        $kompetensi = MasterKompetensi::orderBy('id', 'desc')->get();
        return view('admin.master_kompetensi.index', compact('kompetensi'));
    }

    public function create()
    {
        return view('admin.master_kompetensi.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kompetensi' => 'required|string|max:255',
            'deskripsi_default' => 'nullable|string',
            'indikator_keberhasilan' => 'nullable|string|max:5000',
        ], [
            'nama_kompetensi.required' => 'Nama kompetensi tidak boleh kosong.',
        ]);

        MasterKompetensi::create([
            'nama_kompetensi' => $request->nama_kompetensi,
            'deskripsi_default' => $request->deskripsi_default,
            'indikator_keberhasilan' => $this->rapikanIndikator($request->indikator_keberhasilan),
        ]);

        return redirect()->route('admin.master_kompetensi.index')->with('success', 'Data Kompetensi berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $kompetensi = MasterKompetensi::findOrFail($id);
        return view('admin.master_kompetensi.edit', compact('kompetensi'));
    }

    public function update(Request $request, $id)
    {
        $kompetensi = MasterKompetensi::findOrFail($id);

        $request->validate([
            'nama_kompetensi' => 'required|string|max:255',
            'deskripsi_default' => 'nullable|string',
            'indikator_keberhasilan' => 'nullable|string|max:5000',
        ]);

        $kompetensi->update([
            'nama_kompetensi' => $request->nama_kompetensi,
            'deskripsi_default' => $request->deskripsi_default,
            'indikator_keberhasilan' => $this->rapikanIndikator($request->indikator_keberhasilan),
        ]);

        return redirect()->route('admin.master_kompetensi.index')->with('success', 'Data Kompetensi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $kompetensi = MasterKompetensi::findOrFail($id);
        $n = \Illuminate\Support\Facades\DB::table('kegiatan_kompetensi')->where('kompetensi_id', $id)->count();
        if ($n) {
            return redirect()->route('admin.master_kompetensi.index')->with('error',
                'Kompetensi dipakai di ' . $n . ' kegiatan (juga di sertifikatnya) sehingga tidak bisa dihapus.');
        }
        $kompetensi->delete();
        return redirect()->route('admin.master_kompetensi.index')->with('success', 'Data Kompetensi berhasil dihapus.');
    }

    /**
     * Import dari Excel (dibaca di browser, dikirim sebagai JSON).
     * Baris dengan ID yang ada -> diperbarui; tanpa ID -> dicocokkan dengan nama (tanpa beda huruf besar/kecil):
     * ada -> deskripsi diperbarui, tidak ada -> dibuat baru. Baris kosong dilewati, bukan menggagalkan semuanya.
     */
    public function import(Request $request)
    {
        $rows = $request->input('data');
        if (!is_array($rows) || !$rows) {
            return response()->json(['success' => false, 'message' => 'File tidak berisi data.'], 422);
        }
        if (count($rows) > 3000) {
            return response()->json(['success' => false, 'message' => 'Maksimal 3.000 baris sekali import.'], 422);
        }

        $baru = 0; $ubah = 0; $tetap = 0; $lewati = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($rows, &$baru, &$ubah, &$tetap, &$lewati) {
            $semua = MasterKompetensi::all();
            $perId = $semua->keyBy('id');
            $perNama = $semua->keyBy(fn ($k) => mb_strtolower(trim($k->nama_kompetensi)));

            foreach (array_values($rows) as $i => $row) {
                $no = (int) ($row['baris'] ?? ($i + 2));
                $nama = trim(preg_replace('/\s+/u', ' ', (string) ($row['nama_kompetensi'] ?? '')));
                $desk = trim((string) ($row['deskripsi_default'] ?? ''));
                $ind = (string) $this->rapikanIndikator($row['indikator_keberhasilan'] ?? '');
                $id = (int) ($row['id'] ?? 0);

                if ($nama === '') { if ($desk !== '' || $id) $lewati[] = "Baris {$no}: nama kompetensi kosong"; continue; }
                if (mb_strlen($nama) > 255) { $lewati[] = "Baris {$no}: nama lebih dari 255 karakter"; continue; }

                $kunci = mb_strtolower($nama);
                $pakaiId = $id && $perId->has($id);
                $k = $pakaiId ? $perId[$id] : ($perNama[$kunci] ?? null);

                if (!$k) {
                    $k = MasterKompetensi::create(['nama_kompetensi' => $nama, 'deskripsi_default' => $desk !== '' ? $desk : null, 'indikator_keberhasilan' => $ind !== '' ? $ind : null]);
                    $perId[$k->id] = $k; $perNama[$kunci] = $k; $baru++;
                    continue;
                }

                $lain = $perNama[$kunci] ?? null;
                if ($lain && $lain->id !== $k->id) { $lewati[] = "Baris {$no}: nama \"{$nama}\" sudah dipakai kompetensi lain"; continue; }

                $data = [];
                if ($pakaiId && $k->nama_kompetensi !== $nama) $data['nama_kompetensi'] = $nama; // ganti nama hanya lewat ID
                if ($desk !== '' && trim((string) $k->deskripsi_default) !== $desk) $data['deskripsi_default'] = $desk;
                if ($ind !== '' && (string) $this->rapikanIndikator($k->indikator_keberhasilan) !== $ind) $data['indikator_keberhasilan'] = $ind;
                if (!$data) { $tetap++; continue; }

                $perNama->forget(mb_strtolower(trim($k->nama_kompetensi)));
                $k->update($data);
                $perNama[$kunci] = $k; $ubah++;
            }
        });

        $pesan = "{$baru} kompetensi baru, {$ubah} diperbarui, {$tetap} tidak berubah.";
        if ($lewati) $pesan .= ' ' . count($lewati) . ' baris dilewati.';
        \Illuminate\Support\Facades\Cache::forget('chatbot_publik:data');

        return response()->json(['success' => true, 'message' => $pesan, 'dilewati' => array_slice($lewati, 0, 30)]);
    }

    /** Satu indikator per baris; baris kosong & tanda bullet/nomor di depan dibuang. */
    private function rapikanIndikator($teks): ?string
    {
        $baris = collect(preg_split('/\r\n|\r|\n/', (string) $teks))
            ->map(fn ($s) => trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', $s)))
            ->filter()->values();
        return $baris->isEmpty() ? null : $baris->implode("\n");
    }
}
