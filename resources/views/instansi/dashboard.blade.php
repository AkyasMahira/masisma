@extends('layouts.app')

@section('title', 'Portal Instansi Mitra')

@section('content')
<style>
    :root { --maroon:#7c1316; --maroon-light:#a3191d; --maroon-subtle:#fcf0f1; --radius:14px; --shadow:0 4px 20px rgba(0,0,0,.05); }
    .hero { background: linear-gradient(135deg,#7c1316,#5f0f12); color:#fff; border-radius:20px; padding:26px 30px; margin-bottom:1.5rem; box-shadow:0 14px 34px rgba(124,19,22,.28); position:relative; overflow:hidden; }
    .hero::after { content:''; position:absolute; right:-40px; top:-40px; width:180px; height:180px; background:rgba(255,255,255,.06); border-radius:50%; pointer-events:none; }
    .hero h4 { font-weight:800; margin:0 0 6px; }
    .hero p { opacity:.9; margin:0; font-size:.9rem; }
    .stat { background:#fff; border-radius:var(--radius); box-shadow:var(--shadow); padding:18px; text-align:center; }
    .stat .n { font-size:1.8rem; font-weight:800; }
    .stat .l { color:#64748b; font-size:.78rem; font-weight:600; text-transform:uppercase; }
    .card-soft { background:#fff; border-radius:var(--radius); box-shadow:var(--shadow); }
    .btn-maroon { background:var(--maroon); color:#fff; border:none; border-radius:10px; padding:10px 18px; font-weight:700; }
    .btn-maroon:hover { background:var(--maroon-light); color:#fff; }
    .table thead th { background:var(--maroon-subtle); color:var(--maroon); font-size:.78rem; text-transform:uppercase; }
    .b-pending { background:#fef3c7; color:#b45309; } .b-approved { background:#dcfce7; color:#15803d; } .b-rejected { background:#fee2e2; color:#b91c1c; }
    .pill { padding:3px 10px; border-radius:20px; font-size:.72rem; font-weight:700; }
</style>

<div class="container-fluid py-3">
    <div class="hero d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4><i class="bi bi-buildings me-2"></i>{{ $mou->nama_instansi ?: $mou->nama_universitas }}</h4>
            <p><i class="bi bi-file-earmark-text me-1"></i> Portal Mitra RSUD Simpang Lima Gumul · MOU {{ optional($mou->tanggal_masuk)->format('d/m/Y') }} - {{ optional($mou->tanggal_keluar)->format('d/m/Y') }}</p>
        </div>
        <a href="{{ route('instansi.booking.create') }}" class="btn btn-light fw-bold rounded-pill px-4"><i class="bi bi-plus-circle me-1"></i> Booking Ruangan</a>
    </div>

    @include('instansi._pengingat_mou')
    @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if(session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="stat"><div class="l">Menunggu</div><div class="n text-warning">{{ $stat['pending'] }}</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat"><div class="l">Disetujui</div><div class="n text-success">{{ $stat['approved'] }}</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat"><div class="l">Ditolak</div><div class="n text-danger">{{ $stat['rejected'] }}</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat"><div class="l">Total Peserta ACC</div><div class="n" style="color:var(--maroon);">{{ $stat['peserta'] }}</div></div></div>
    </div>

    <div class="card-soft">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-calendar-check me-1"></i> Riwayat Booking Ruangan</h6>
            <a href="{{ route('instansi.booking.create') }}" class="btn-maroon btn-sm"><i class="bi bi-plus-lg"></i> Ajukan Baru</a>
        </div>
        <div class="p-3">
            @forelse($kelompok as $k)
                @php
                    $g = $k['grup'];
                    $dirinci = ($g && $g->rotasi) ? $g->jumlahDirinci() : $k['items']->where('status', '!=', 'rejected')->sum('jumlah_peserta');
                    $belum = $g ? max(0, (int) $g->total_peserta - $dirinci) : 0;
                @endphp
                <div class="bk-grup mb-3">
                    <div class="bk-grup-h">
                        <div>
                            @if($g)
                                <b><i class="bi bi-collection me-1"></i>Booking {{ $g->tanggal_mulai->format('d/m/Y') }} – {{ $g->tanggal_selesai->format('d/m/Y') }}</b>
                                <span class="small text-muted ms-1">· total {{ $g->total_peserta }} orang · {{ $k['items']->count() }} rincian</span>
                                @if($g->rotasi)<span class="pill ms-1" style="background:#fcf0f1;color:#7c1316;"><i class="bi bi-arrow-repeat me-1"></i>Rotasi</span>@endif
                                @if($belum)<span class="pill ms-1" style="background:#eef2f7;color:#475569;">{{ $belum }} belum dirinci</span>@endif
                            @else
                                <b><i class="bi bi-calendar-check me-1"></i>Booking {{ optional($k['items']->first()->tanggal_mulai)->format('d/m/Y') }} – {{ optional($k['items']->first()->tanggal_selesai)->format('d/m/Y') }}</b>
                            @endif
                        </div>
                        @if($g && $belum)
                            <a href="{{ route('instansi.booking.create', ['grup' => $g->id]) }}" class="btn btn-sm btn-outline-dark rounded-pill"><i class="bi bi-plus-lg me-1"></i>Tambah rincian</a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Prodi</th><th>Ruangan minggu pertama</th><th class="text-center">Jumlah</th><th>Tanggal</th><th class="text-center">Status</th><th class="text-center">Anak Magang</th><th>Catatan</th><th></th></tr></thead>
                            <tbody>
                                @foreach($k['items'] as $b)
                                <tr>
                                    <td class="fw-semibold small">{{ trim(($b->jenjang ? $b->jenjang . ' ' : '') . ($b->prodi ?: '')) ?: '-' }}</td>
                                    <td class="small">{{ optional($b->ruangan)->nm_ruangan ?? '-' }}</td>
                                    <td class="text-center">{{ $b->jumlah_peserta }}</td>
                                    <td class="small text-nowrap">{{ optional($b->tanggal_mulai)->format('d/m/Y') }} - {{ optional($b->tanggal_selesai)->format('d/m/Y') }}</td>
                                    <td class="text-center">
                                        <span class="pill b-{{ $b->status }}">{{ ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'][$b->status] ?? $b->status }}</span>
                                        @if($b->adaPerubahanMenunggu())<div><span class="pill mt-1" style="background:#e0f2fe;color:#075985;">Perubahan diajukan</span></div>@endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('instansi.booking.peserta.index', $b->id) }}" class="btn btn-sm btn-outline-dark rounded-pill">
                                            <i class="bi bi-people me-1"></i>@if($b->isRotasi()){{ $b->jumlahTerisi() }}/{{ $b->jumlah_peserta }} · Kelola rotasi @else{{ $b->pesertas->count() }}/{{ $b->jumlah_peserta }} · Kelola @endif
                                        </a>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $b->catatan_admin ?: '-' }}
                                        @if($b->adaPerubahanMenunggu())
                                            @php $pj = $b->perubahan_json; @endphp
                                            <div class="mt-1" style="color:#075985;">Diajukan: {{ $pj['jumlah_peserta'] }} org · {{ \Carbon\Carbon::parse($pj['tanggal_mulai'])->format('d/m') }}–{{ \Carbon\Carbon::parse($pj['tanggal_selesai'])->format('d/m/Y') }} · {{ optional($ruangans->firstWhere('id', $pj['ruangan_id']))->nm_ruangan }}</div>
                                        @elseif($b->perubahan_status === 'ditolak')
                                            <div class="mt-1 text-danger">Perubahan ditolak: {{ $b->perubahan_catatan }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($b->status !== 'rejected')
                                            @if($b->adaPerubahanMenunggu())
                                                <form action="{{ route('instansi.booking.ubah.batal', $b->id) }}" method="POST" onsubmit="return confirm('Batalkan pengajuan perubahan?');">@csrf<button class="btn btn-sm btn-light border">Batal ubah</button></form>
                                            @else
                                                <button type="button" class="btn btn-sm btn-light border btn-ubah"
                                                    data-url="{{ route('instansi.booking.ubah', $b->id) }}"
                                                    data-status="{{ $b->status }}"
                                                    data-ruangan="{{ $b->ruangan_id }}" data-jumlah="{{ $b->jumlah_peserta }}"
                                                    data-mulai="{{ optional($b->tanggal_mulai)->format('Y-m-d') }}" data-selesai="{{ optional($b->tanggal_selesai)->format('Y-m-d') }}"
                                                    data-terisi="{{ $b->jumlahTerisi() }}"
                                                    data-gmulai="{{ $g ? $g->tanggal_mulai->format('Y-m-d') : '' }}" data-gselesai="{{ $g ? $g->tanggal_selesai->format('Y-m-d') : '' }}"
                                                    data-label="{{ trim(($b->prodi ?: 'Rincian') . ' · ' . (optional($b->ruangan)->nm_ruangan ?? '')) }}"><i class="bi bi-pencil"></i> Ubah</button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>Belum ada booking. Klik "Booking Ruangan" untuk mengajukan.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- MODAL UBAH RINCIAN --}}
<div class="modal fade" id="modalUbah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0" style="border-radius:16px;overflow:hidden;" id="formUbah">
            @csrf
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#7c1316,#5f0f12);">
                <div><h6 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square me-1"></i>Ubah Rincian Booking</h6><div class="small opacity-75" id="ub-label"></div></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert py-2 small" id="ub-info" style="background:#f0f9ff;color:#075985;border:none;"></div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Ruangan minggu pertama</label>
                    <select name="ruangan_id" id="ub-ruangan" class="form-select" required>
                        @foreach($ruangans as $r)<option value="{{ $r->id }}">{{ $r->nm_ruangan }} · kapasitas {{ (int) $r->kuota_ruangan }}</option>@endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><label class="form-label small fw-semibold">Jumlah</label><input type="number" name="jumlah_peserta" id="ub-jumlah" class="form-control" min="1" required></div>
                    <div class="col-4"><label class="form-label small fw-semibold">Mulai</label><input type="date" name="tanggal_mulai" id="ub-mulai" class="form-control" required></div>
                    <div class="col-4"><label class="form-label small fw-semibold">Selesai</label><input type="date" name="tanggal_selesai" id="ub-selesai" class="form-control" required></div>
                </div>
                <div class="small text-muted mb-2" id="ub-min"></div>
                <label class="form-label small fw-semibold">Alasan perubahan</label>
                <textarea name="alasan" class="form-control" rows="2" placeholder="mis. rolling kampus berubah, tambah 2 mahasiswa"></textarea>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button class="btn-maroon" id="ub-kirim">Kirim</button>
            </div>
        </form>
    </div>
</div>
<style>
    .bk-grup { border:1px solid #eef2f7; border-radius:14px; overflow:hidden; }
    .bk-grup-h { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; padding:10px 14px; background:#fcf7f7; border-bottom:1px solid #f3e6e7; }
    .bk-grup-h b { color:#7c1316; }
</style>
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('.btn-ubah'); if (!b) return;
    var d = b.dataset, $ = function (id) { return document.getElementById(id); };
    $('formUbah').action = d.url;
    $('ub-label').textContent = d.label;
    $('ub-ruangan').value = d.ruangan; $('ub-jumlah').value = d.jumlah; $('ub-jumlah').min = Math.max(1, +d.terisi || 0);
    $('ub-mulai').value = d.mulai; $('ub-selesai').value = d.selesai;
    if (d.gmulai) { $('ub-mulai').min = $('ub-selesai').min = d.gmulai; $('ub-mulai').max = $('ub-selesai').max = d.gselesai; }
    $('ub-min').textContent = (+d.terisi ? 'Sudah ' + d.terisi + ' peserta terdaftar — jumlah minimal ' + d.terisi + '. ' : '')
        + (d.gmulai ? 'Tanggal di dalam periode booking.' : '');
    $('ub-info').innerHTML = d.status === 'approved'
        ? '<i class="bi bi-info-circle me-1"></i>Rincian ini sudah <b>disetujui</b>. Perubahan dikirim sebagai <b>pengajuan</b> ke admin; selama menunggu, rincian lama tetap berlaku. Saat dicek, jatah lama rincian ini dilepas dulu lalu kuota ruangan dihitung ulang.'
        : '<i class="bi bi-info-circle me-1"></i>Rincian ini masih <b>menunggu</b> persetujuan, jadi perubahan langsung disimpan.';
    $('ub-kirim').innerHTML = d.status === 'approved' ? '<i class="bi bi-send me-1"></i>Ajukan Perubahan' : '<i class="bi bi-save me-1"></i>Simpan';
    bootstrap.Modal.getOrCreateInstance($('modalUbah')).show();
});
</script>
@php $pgPop = \App\Support\PengingatMou::untuk($mou); @endphp
@if($pgPop && in_array($pgPop['level'], ['habis', 'segera', 'dekat']))
<div class="modal fade" id="modalPengingatMou" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:20px;overflow:hidden;">
            <div class="p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:18px;background:{{ $pgPop['level'] === 'habis' ? '#fef2f2' : '#fff7ed' }};color:{{ $pgPop['level'] === 'habis' ? '#b91c1c' : '#c2410c' }};font-size:1.9rem;">
                    <i class="bi {{ $pgPop['level'] === 'habis' ? 'bi-exclamation-octagon-fill' : 'bi-bell-fill' }}"></i>
                </div>
                <h5 class="fw-bold mb-2">{{ $pgPop['level'] === 'habis' ? 'MoU Sudah Berakhir' : 'Pengingat Masa Berlaku MoU' }}</h5>
                <p class="text-muted mb-4">{{ $pgPop['pesan'] }}</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Nanti</button>
                    <a href="{{ route('instansi.mou') }}" class="btn rounded-pill px-4 fw-semibold" style="background:#7c1316;color:#fff;"><i class="bi bi-file-earmark-text me-1"></i> Lihat MoU</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    try {
        var kunci = 'pengingatMou-{{ $mou->id }}-{{ $pgPop['level'] }}-' + new Date().toISOString().slice(0, 10);
        if (localStorage.getItem(kunci)) return;
        localStorage.setItem(kunci, '1');
    } catch (e) {}
    if (window.bootstrap) new bootstrap.Modal(document.getElementById('modalPengingatMou')).show();
});
</script>
@endif
@endsection
