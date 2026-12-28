@extends('layouts.app')
@section('title', 'Rekap Usulan Pelatihan TNA ' . $tahun)
@section('content')
@include('admin.tna._gaya')
<div class="tna-a">
    <div class="head d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-list-ol me-2"></i>Rekap Usulan Pelatihan TNA {{ $tahun }}</h4>
            <div class="small text-muted">Dari {{ $jmlForm }} form {{ $draf ? '(termasuk draf)' : 'terkirim' }} · urut skor tertinggi (Urgensi × Dampak). Prioritas Tinggi ≥ 15, Sedang 8–14, Rendah &lt; 8.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <a href="{{ route('admin.tna.rekap', array_filter(['tahun' => $tahun, 'draf' => $draf ? null : 1])) }}" class="btn-o">{{ $draf ? 'Hanya yang terkirim' : 'Ikutkan draf' }}</a>
            <button class="btn-m" onclick="unduhExcel()"><i class="bi bi-file-earmark-excel"></i> Unduh Excel</button>
            <a href="{{ route('admin.tna.index', ['tahun' => $tahun]) }}" class="btn-o">← Rekap Form</a>
        </div>
    </div>

    <div class="kartu">
        <div class="px-3 pt-3 fw-bold" style="color:#7c1316">A. Gabungan per pelatihan</div>
        <div class="table-responsive p-2">
            <table class="tbl" id="tblGabung">
                <thead><tr><th>No</th><th>Nama pelatihan</th><th class="text-center">Jml ruangan</th><th>Ruangan pengusul</th><th class="text-center">Total peserta</th><th class="text-center">Skor maks</th><th class="text-center">Skor rata-rata</th><th>Prioritas</th><th>Usulan waktu</th><th>Metode</th></tr></thead>
                <tbody>
                @forelse($gabung as $i => $g)
                    <tr><td class="text-muted fw-bold">{{ $i + 1 }}</td><td class="fw-semibold">{{ $g['nama'] }}</td><td class="text-center">{{ $g['jml_ruangan'] }}</td><td class="small">{{ $g['ruangan'] }}</td>
                        <td class="text-center fw-bold">{{ $g['peserta'] }}</td><td class="text-center fw-bold">{{ $g['skor_maks'] ?: '-' }}</td><td class="text-center">{{ $g['skor_rata'] }}</td>
                        <td>@if($g['prioritas'])<span class="bdg {{ $g['prioritas'] }}">{{ $g['prioritas'] }}</span>@endif</td><td class="small">{{ $g['waktu'] }}</td><td class="small">{{ $g['metode'] }}</td></tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-5">Belum ada usulan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="kartu">
        <div class="px-3 pt-3 fw-bold" style="color:#7c1316">B. Rincian usulan per ruangan</div>
        <div class="table-responsive p-2">
            <table class="tbl" id="tblRinci">
                <thead><tr><th>No</th><th>Ruangan</th><th>Unit</th><th>Nama pelatihan</th><th>Dasar usulan</th><th class="text-center">Peserta</th><th class="text-center">Urgensi</th><th class="text-center">Dampak</th><th class="text-center">Skor</th><th>Prioritas</th><th>Waktu</th><th>Sumber data</th><th>Metode</th><th>Gap/alasan</th><th>Indikator keberhasilan</th><th>Catatan</th></tr></thead>
                <tbody>
                @forelse($baris as $i => $u)
                    <tr><td class="text-muted fw-bold">{{ $i + 1 }}</td><td><a href="{{ route('admin.tna.show', $u['form_id']) }}" target="_blank" class="fw-semibold text-decoration-none" style="color:#7c1316">{{ $u['ruangan'] }}</a>@if($u['status_form'] !== 'dikirim') <span class="bdg draf">draf</span>@endif</td>
                        <td class="small">{{ $u['unit'] }}</td><td class="fw-semibold">{{ $u['nama'] }}</td><td class="small">{{ $u['dasar'] ?? '' }}</td><td class="text-center">{{ $u['peserta'] ?? '' }}</td>
                        <td class="text-center">{{ $u['urgensi'] ?? '' }}</td><td class="text-center">{{ $u['dampak'] ?? '' }}</td><td class="text-center fw-bold">{{ $u['skor'] }}</td>
                        <td>@if($u['prioritas'])<span class="bdg {{ $u['prioritas'] }}">{{ $u['prioritas'] }}</span>@endif</td><td class="small">{{ $u['waktu'] ?? '' }}</td><td class="small">{{ $u['sumber'] ?? '' }}</td><td class="small">{{ $u['metode'] ?? '' }}</td>
                        <td class="small">{{ $u['gap'] ?? '' }}</td><td class="small">{{ $u['indikator'] ?? '' }}</td><td class="small">{{ $u['catatan'] ?? '' }}</td></tr>
                @empty
                    <tr><td colspan="16" class="text-center text-muted py-5">Belum ada usulan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js') }}"></script>
<script>
function unduhExcel() {
    if (!window.XLSX) { alert('Pustaka Excel belum termuat, coba lagi.'); return; }
    const wb = XLSX.utils.book_new();
    const tepi = { style: 'thin', color: { rgb: 'BBBBBB' } };
    [['tblGabung', 'Gabungan'], ['tblRinci', 'Rincian']].forEach(([id, nama]) => {
        const rows = [...document.querySelectorAll('#' + id + ' tr')].map(tr => [...tr.children].map(td => td.innerText.trim()))
            .filter(r => r.length > 1);
        const ws = XLSX.utils.aoa_to_sheet(rows);
        const rg = XLSX.utils.decode_range(ws['!ref']);
        for (let R = rg.s.r; R <= rg.e.r; R++) for (let C = rg.s.c; C <= rg.e.c; C++) {
            const c = ws[XLSX.utils.encode_cell({ r: R, c: C })]; if (!c) continue;
            if (/^\d+(\.\d+)?$/.test(c.v)) { c.t = 'n'; c.v = parseFloat(c.v); }
            c.s = R === 0 ? { font: { bold: true, color: { rgb: 'FFFFFF' } }, fill: { fgColor: { rgb: '7C1316' } }, alignment: { wrapText: true, vertical: 'center', horizontal: 'center' }, border: { top: tepi, bottom: tepi, left: tepi, right: tepi } }
                : { alignment: { wrapText: true, vertical: 'top' }, border: { top: tepi, bottom: tepi, left: tepi, right: tepi } };
        }
        ws['!cols'] = rows[0].map((h, i) => ({ wch: i === 0 ? 5 : Math.min(45, Math.max(10, ...rows.map(r => String(r[i] ?? '').length * 0.8))) }));
        XLSX.utils.book_append_sheet(wb, ws, nama);
    });
    XLSX.writeFile(wb, 'Rekap Usulan TNA {{ $tahun }}.xlsx');
}
</script>
@endsection
