@php
    use App\Support\Tna;
    $status = collect($form->status_pelatihan ?? [])->map(fn ($r) => Tna::hitungStatus($r));
    $masalah = collect($form->masalah_mutu ?? []);
    $usulan = collect($form->usulan ?? [])->map(fn ($r) => Tna::hitungUsulan($r));
    $ringkas = Tna::ringkas($form);
    $admin = $admin ?? false;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Form TNA {{ $form->tahun }} — {{ $form->nama_ruangan }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; background: #e5e7eb; }
        .kertas { background: #fff; width: 297mm; min-height: 210mm; margin: 14px auto; padding: 12mm 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        h1 { font-size: 15px; text-align: center; margin: 0 0 2px; letter-spacing: .3px; }
        .sub { text-align: center; font-size: 11px; margin-bottom: 10px; color: #333; }
        h2 { font-size: 12px; background: #7c1316; color: #fff; padding: 5px 8px; margin: 12px 0 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 4px 5px; vertical-align: top; }
        th { background: #f3e3e4; font-size: 10px; text-align: center; vertical-align: middle; }
        .c { text-align: center; } .b { font-weight: bold; }
        .id td { border: 1px solid #555; } .id td.l { background: #fafafa; width: 17%; font-weight: bold; }
        .Periksa { color: #b91c1c; font-weight: bold; } .OK { color: #15803d; font-weight: bold; }
        .Tinggi { color: #b91c1c; font-weight: bold; } .Sedang { color: #b45309; font-weight: bold; } .Rendah { color: #0369a1; font-weight: bold; }
        .ringkas { display: flex; gap: 14px; flex-wrap: wrap; margin: 6px 0 0; font-size: 10.5px; }
        .ttd { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 18px; text-align: center; page-break-inside: avoid; }
        .ttd .nm { margin-top: 58px; border-top: 1px solid #111; padding-top: 3px; font-weight: bold; }
        .catatan { font-size: 10px; color: #333; margin-top: 8px; }
        .alat { width: 297mm; margin: 14px auto 0; display: flex; gap: 8px; justify-content: flex-end; align-items: center; }
        .alat a, .alat button { font: 600 12px Arial; padding: 7px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #111; text-decoration: none; cursor: pointer; }
        .alat .utama { background: #7c1316; color: #fff; border-color: #7c1316; }
        .alat .st { margin-right: auto; font: 600 12px Arial; }
        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            body { background: #fff; }
            .kertas { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .alat { display: none; }
            h2, th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="alat">
    <span class="st">Status: {{ $form->sudahDikirim() ? 'Terkirim ' . $form->dikirim_at?->translatedFormat('d M Y H:i') : 'Draf (belum dikirim)' }}</span>
    @if($admin)
        <a href="{{ route('admin.tna.index', ['tahun' => $form->tahun]) }}">← Kembali ke rekap</a>
        @if($form->sudahDikirim())
            <form method="POST" action="{{ route('admin.tna.kembalikan', $form->id) }}" style="margin:0" onsubmit="return confirm('Kembalikan form ini ke draf agar dilengkapi Kepala Ruang?')">
                @csrf<button type="submit">Kembalikan ke draf</button>
            </form>
        @endif
    @else
        <a href="{{ route('kepala_ruangan.tna', ['tahun' => $form->tahun]) }}">← Kembali ke form</a>
    @endif
    <button class="utama" onclick="window.print()">Cetak / Simpan PDF</button>
</div>
<div class="kertas">
    <h1>FORM ANALISIS KEBUTUHAN PELATIHAN (TNA) KEPALA UNIT &amp; RUANG</h1>
    <div class="sub">RSUD Simpang Lima Gumul Kabupaten Kediri — Tahun {{ $form->tahun }}</div>

    <h2>I. IDENTITAS UNIT</h2>
    <table class="id">
        <tr><td class="l">Unit/Ruangan</td><td>{{ $form->unit }}</td><td class="l">Nama Ruangan</td><td>{{ $form->nama_ruangan }}</td></tr>
        <tr><td class="l">Nama Kepala Ruang</td><td>{{ $form->nama_kepala }}</td><td class="l">Periode TNA {{ $form->tahun }} (Tanggal Pengisian)</td><td>{{ $form->tanggal_pengisian?->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="l">Jumlah tenaga di unit</td><td>{{ $form->jumlah_tenaga }} orang</td><td class="l">Kapasitas (TT/kunjungan per hari)</td><td>{{ $form->kapasitas }}</td></tr>
    </table>

    <h2>II. STATUS PELATIHAN WAJIB UNIT</h2>
    <table>
        <thead><tr><th style="width:28px">No</th><th>Pelatihan wajib unit</th><th>Masa berlaku sertifikat</th><th>Jumlah staf wajib</th><th>Valid</th><th>Akan kadaluarsa (&lt; 6 bln)</th><th>Kadaluarsa / belum pernah</th><th>Perlu dilatih</th><th>% Valid</th><th>Cek</th></tr></thead>
        <tbody>
        @forelse($status as $i => $r)
            <tr>
                <td class="c">{{ $i + 1 }}</td><td>{{ $r['judul'] }}</td><td class="c">{{ $r['masa_berlaku'] ?? '' }}</td>
                <td class="c">{{ $r['wajib'] }}</td><td class="c">{{ $r['valid'] }}</td><td class="c">{{ $r['akan'] }}</td><td class="c">{{ $r['kadaluarsa'] }}</td>
                <td class="c b">{{ $r['perlu'] }}</td><td class="c">{{ $r['persen_valid'] !== null ? $r['persen_valid'] . '%' : '' }}</td><td class="c {{ $r['cek'] }}">{{ $r['cek'] }}</td>
            </tr>
        @empty
            <tr><td colspan="10" class="c">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="ringkas">
        <span>Total perlu dilatih: <b>{{ $ringkas['perlu'] }}</b></span>
        <span>% Valid keseluruhan: <b>{{ $ringkas['persen_valid'] !== null ? $ringkas['persen_valid'] . '%' : '-' }}</b></span>
        @if($ringkas['periksa'])<span class="Periksa">{{ $ringkas['periksa'] }} baris perlu diperiksa</span>@endif
    </div>

    <h2>III. MASALAH MUTU/KINERJA UNIT YANG BERKAITAN DENGAN KOMPETENSI STAF</h2>
    <table>
        <thead><tr><th style="width:28px">No</th><th>Indikator / masalah</th><th>Capaian saat ini</th><th>Target</th><th>Karena kurang kompetensi?</th><th>Pelatihan terkait</th></tr></thead>
        <tbody>
        @forelse($masalah as $i => $m)
            <tr><td class="c">{{ $i + 1 }}</td><td>{{ $m['indikator'] ?? '' }}</td><td class="c">{{ $m['capaian'] ?? '' }}</td><td class="c">{{ $m['target'] ?? '' }}</td><td class="c">{{ $m['penyebab'] ?? '' }}</td><td>{{ $m['pelatihan'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="6" class="c">Tidak ada.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>IV. USULAN PELATIHAN</h2>
    <table>
        <thead><tr>
            <th style="width:24px">No</th><th>Nama pelatihan</th><th>Dasar usulan</th><th>Jml peserta</th><th>Urgensi (1-5)</th><th>Dampak (1-5)</th><th>Skor</th><th>Prioritas</th>
            <th>Usulan waktu</th><th>Gap/alasan</th><th>Sumber data</th><th>Metode</th><th>Indikator keberhasilan</th><th>Catatan</th>
        </tr></thead>
        <tbody>
        @forelse($usulan as $i => $u)
            <tr>
                <td class="c">{{ $i + 1 }}</td><td class="b">{{ $u['nama'] ?? '' }}</td><td>{{ $u['dasar'] ?? '' }}</td><td class="c">{{ $u['peserta'] ?? '' }}</td>
                <td class="c">{{ $u['urgensi'] ?? '' }}</td><td class="c">{{ $u['dampak'] ?? '' }}</td><td class="c b">{{ $u['skor'] }}</td><td class="c {{ $u['prioritas'] }}">{{ $u['prioritas'] }}</td>
                <td class="c">{{ $u['waktu'] ?? '' }}</td><td>{!! nl2br(e($u['gap'] ?? '')) !!}</td><td>{{ $u['sumber'] ?? '' }}</td><td>{{ $u['metode'] ?? '' }}</td>
                <td>{!! nl2br(e($u['indikator'] ?? '')) !!}</td><td>{{ $u['catatan'] ?? '' }}</td>
            </tr>
        @empty
            <tr><td colspan="14" class="c">Belum ada usulan.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="catatan">Skor = Urgensi × Dampak; Prioritas Tinggi ≥ 15, Sedang 8–14, Rendah &lt; 8. Lampirkan daftar nama peserta dan fotokopi sertifikat pendukung.</div>

    <div class="ttd">
        <div>Kepala Ruang/Unit<div class="nm">{{ $form->nama_kepala }}</div></div>
        <div>Atasan Langsung (Kabid/Ka Instalasi)<div class="nm">&nbsp;</div></div>
        <div>Bagian Diklat<div class="nm">&nbsp;</div></div>
    </div>
</div>
</body>
</html>
