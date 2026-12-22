{{-- Isi modal "Preview data yang dikirim" untuk satu baris booking (satu pengajuan kampus = induk + semua rinciannya). --}}
@php
    $g = $b->grup;
    $rincians = $g ? $g->rincians->sortBy(fn ($r) => [optional($r->tanggal_mulai)->format('Ymd'), $r->id])->values() : collect([$b]);
    $stLbl = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
    $kompetensi = array_values(array_filter((array) ($b->kompetensi_dimiliki_json ?: [])));
    $poin = (array) ($b->poin_penilaian_json ?: []);
    $ket = trim(str_replace('[IMPOR-MAPPING]', '', (string) ($g->keterangan ?? $b->keterangan)));
    $diajukan = $g->created_at ?? $b->created_at;
    $jmlRincian = $rincians->sum('jumlah_peserta');
    $ruanganBeda = $rincians->pluck('ruangan_id')->filter()->unique()->count();
@endphp
<template id="pv-{{ $b->id }}" data-judul="{{ $namaInstansi }}{{ $g ? ' · Booking #' . $g->id : '' }}">
    <div class="pv-head">
        <div><i class="bi bi-building me-1"></i>Instansi: <b>{{ $namaInstansi }}</b></div>
        <div><i class="bi bi-person me-1"></i>Diajukan oleh: <b>{{ optional($g && $g->user_id ? \App\Models\User::find($g->user_id) : $b->user)->name ?? '-' }}</b></div>
        <div><i class="bi bi-send me-1"></i>Tanggal diajukan: <b>{{ $diajukan ? $diajukan->translatedFormat('l, d M Y H:i') : '-' }}</b></div>
        @if($g)
            <div><i class="bi bi-calendar-range me-1"></i>Periode booking: <b>{{ $g->tanggal_mulai->format('d/m/Y') }} – {{ $g->tanggal_selesai->format('d/m/Y') }}</b></div>
            <div><i class="bi bi-people me-1"></i>Total mahasiswa: <b>{{ $g->total_peserta }} org</b>
                <span class="text-muted">({{ $jmlRincian }} sudah dirinci{{ $g->total_peserta > $jmlRincian ? ', ' . ($g->total_peserta - $jmlRincian) . ' belum dirinci' : '' }})</span></div>
        @endif
    </div>

    <div class="pv-sec">Rincian ruangan &amp; periode <span class="text-muted">· {{ $rincians->count() }} rincian, {{ $ruanganBeda }} ruangan</span></div>
    <div class="table-responsive">
        <table class="table table-sm pv-tbl mb-0">
            <thead><tr><th>#</th><th>Prodi / Jenjang</th><th>Ruangan</th><th>Ruangan dipakai</th><th>Periode magang</th><th class="text-end">Jumlah</th><th class="text-center">Status</th></tr></thead>
            <tbody>
            @foreach($rincians as $i => $r)
                <tr class="{{ $r->id === $b->id && $rincians->count() > 1 ? 'ini' : '' }}">
                    <td>{{ $i + 1 }}</td>
                    <td>{{ \App\Http\Controllers\InstansiController::prodiLabel($r) ?: '-' }}@if($r->jenjang && trim((string) $r->prodi) !== '')<div class="text-muted small">{{ $r->jenjang }}</div>@endif</td>
                    <td class="fw-semibold">{{ optional($r->ruangan)->nm_ruangan ?? '-' }}</td>
                    <td class="text-muted">{{ optional($r->tanggal_mulai)->format('d/m/Y') }} – {{ optional($r->ruangan_selesai ?? $r->tanggal_selesai)->format('d/m/Y') }}@if($r->ruangan_selesai)<div class="small">minggu pertama</div>@endif</td>
                    <td>{{ optional($r->tanggal_mulai)->format('d/m/Y') }} – {{ optional($r->tanggal_selesai)->format('d/m/Y') }}</td>
                    <td class="text-end fw-bold">{{ $r->jumlah_peserta }} org</td>
                    <td class="text-center"><span class="pill b-{{ $r->status }}">{{ $stLbl[$r->status] ?? $r->status }}</span>
                        @if($r->perubahan_status === 'menunggu')<div class="small" style="color:#075985;">perubahan diajukan</div>@endif</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><td colspan="5" class="text-end text-muted">Jumlah</td><td class="text-end fw-bold">{{ $jmlRincian }} org</td><td></td></tr></tfoot>
        </table>
    </div>

    @if($ket !== '')
        <div class="pv-sec">Keterangan dari kampus</div>
        <div class="pv-box">{!! nl2br(e($ket)) !!}</div>
    @endif

    @if(count($kompetensi))
        <div class="pv-sec">Kompetensi yang sudah dimiliki</div>
        <div>@foreach($kompetensi as $k)<span class="pv-chip">{{ is_array($k) ? implode(' ', $k) : $k }}</span>@endforeach</div>
    @endif

    @if(count($poin))
        <div class="pv-sec">Poin penilaian dari kampus <span class="text-muted">· {{ count($poin) }}</span></div>
        <div>@foreach($poin as $p)<span class="pv-chip">{{ is_array($p) ? ($p['nama'] ?? '') : $p }}@if(is_array($p) && !empty($p['kategori']))<span class="text-muted"> · {{ $p['kategori'] }}</span>@endif</span>@endforeach</div>
    @endif

    @php $pvPeserta = $b->isRotasi() ? $b->pesertaTerkait()->get() : $b->pesertas; @endphp
    @if($pvPeserta->count())
        <div class="pv-sec">Peserta yang didaftarkan di rincian ini <span class="text-muted">· {{ $pvPeserta->count() }}</span></div>
        <div>@foreach($pvPeserta as $p)<span class="pv-chip">{{ $p->nama }}{{ $p->nim ? ' · ' . $p->nim : '' }}</span>@endforeach</div>
    @endif
</template>
