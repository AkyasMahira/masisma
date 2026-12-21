@extends('layouts.app')
@section('title', 'Rekap Form TNA ' . $tahun)
@section('content')
@include('admin.tna._gaya')
<div class="tna-a">
    <div class="head d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-clipboard2-data me-2"></i>Rekap Form TNA Unit/Ruang</h4>
            <div class="small text-muted">Form Analisis Kebutuhan Pelatihan diisi Kepala Ruang lewat menu "Form TNA". Klik ruangan untuk melihat/mencetak isiannya.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <form method="GET" class="d-flex gap-2">
                <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
                    @foreach($tahunAda as $t)<option value="{{ $t }}" @selected($t == $tahun)>Tahun {{ $t }}</option>@endforeach
                </select>
            </form>
            <a href="{{ route('admin.tna.rekap', ['tahun' => $tahun]) }}" class="btn-m"><i class="bi bi-list-ol"></i> Rekap Usulan</a>
            <a href="{{ route('admin.tna.matriks') }}" class="btn-o"><i class="bi bi-grid-3x3"></i> Matriks Pelatihan Wajib</a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success border-0 shadow-sm rounded-3">{{ session('success') }}</div>@endif

    <div class="d-flex gap-2 flex-wrap mb-3">
        @foreach(['' => ['Semua', $jml['total']], 'dikirim' => ['Terkirim', $jml['dikirim']], 'draf' => ['Draf', $jml['draf']], 'belum' => ['Belum mengisi', $jml['belum']]] as $k => [$lbl, $n])
            <a href="{{ route('admin.tna.index', array_filter(['tahun' => $tahun, 'status' => $k])) }}" class="chip {{ (string) $status === (string) $k ? 'aktif' : '' }}">{{ $lbl }} <span>{{ $n }}</span></a>
        @endforeach
    </div>

    <div class="kartu">
        <div class="table-responsive">
            <table class="tbl">
                <thead><tr>
                    <th>No</th><th>Ruangan (akun Karu)</th><th>Unit</th><th>Kepala Ruang</th><th class="text-center">Tenaga</th>
                    <th class="text-center">Pelatihan wajib</th><th class="text-center">Perlu dilatih</th><th class="text-center">% Valid</th>
                    <th class="text-center">Usulan</th><th class="text-center">Prioritas T / S / R</th><th>Status</th><th></th>
                </tr></thead>
                <tbody>
                @forelse($ruangans as $i => $r)
                    @php $f = $r->tna; $s = $r->ringkas; @endphp
                    <tr>
                        <td class="text-muted fw-bold">{{ $i + 1 }}</td>
                        <td class="fw-semibold">{{ $r->nm_ruangan }}</td>
                        <td>{{ $f->unit ?? '-' }}</td>
                        <td>{{ $f->nama_kepala ?? '-' }}</td>
                        <td class="text-center">{{ $f->jumlah_tenaga ?? '-' }}</td>
                        <td class="text-center">{{ $s['jml_pelatihan'] ?? '-' }}@if(!empty($s['periksa'])) <span class="bdg Tinggi" title="Baris yang jumlahnya belum cocok">{{ $s['periksa'] }} periksa</span>@endif</td>
                        <td class="text-center fw-bold">{{ $s['perlu'] ?? '-' }}</td>
                        <td class="text-center">{{ isset($s['persen_valid']) ? $s['persen_valid'] . '%' : '-' }}</td>
                        <td class="text-center">{{ $s['jml_usulan'] ?? '-' }}</td>
                        <td class="text-center">@if($s)<span class="bdg Tinggi">{{ $s['tinggi'] }}</span> <span class="bdg Sedang">{{ $s['sedang'] }}</span> <span class="bdg Rendah">{{ $s['rendah'] }}</span>@else - @endif</td>
                        <td>
                            @if($r->status_tna === 'dikirim')<span class="bdg ok">Terkirim</span><div class="small text-muted">{{ $f->dikirim_at?->format('d/m/Y H:i') }}</div>
                            @elseif($r->status_tna === 'draf')<span class="bdg draf">Draf</span><div class="small text-muted">{{ $f->updated_at?->format('d/m/Y H:i') }}</div>
                            @else<span class="bdg belum">Belum mengisi</span>@endif
                        </td>
                        <td>@if($f)<a href="{{ route('admin.tna.show', $f->id) }}" class="btn-o btn-sm" target="_blank"><i class="bi bi-eye"></i> Lihat</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="text-center text-muted py-5">Tidak ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
