@extends('layouts.app')

@section('title', 'Laporan Penilaian')
@section('page-title', 'Laporan Penilaian Mahasiswa')

@section('content')
<style>
    :root { --maroon:#7c1316; --maroon-light:#a3191d; --primary-maroon:#7c1316; }
    .btn-edit-nilai { border-radius:8px; font-size:.78rem; font-weight:600; white-space:nowrap; }
    .lp-head { background:linear-gradient(135deg,var(--maroon),var(--maroon-light)); color:#fff; border-radius:16px; padding:18px 22px; box-shadow:0 8px 24px rgba(124,19,22,.18); position:relative; overflow:hidden; }
    .lp-head::after { content:''; position:absolute; right:-40px; top:-40px; width:160px; height:160px; background:rgba(255,255,255,.07); border-radius:50%; }
    .lp-card { background:#fff; border:1px solid #eef2f7; border-radius:16px; padding:16px; box-shadow:0 2px 12px rgba(0,0,0,.04); }
    .filter-input { border-radius:9px; border:1.5px solid #e2e8f0; font-size:.9rem; }
    .filter-input:focus { border-color:var(--maroon); box-shadow:0 0 0 .2rem rgba(124,19,22,.12); }
    .lp-table thead th { background:#fcf0f1; color:#7c1316; font-size:.74rem; text-transform:uppercase; letter-spacing:.4px; white-space:nowrap; position:sticky; top:0; }
    .lp-table td, .lp-table th { vertical-align:middle; }
    .nilai-badge { font-weight:800; }
    .empty-state { background:#fff; border:1.5px dashed #d8dee6; border-radius:16px; padding:40px 20px; text-align:center; color:#94a3b8; }
</style>

<div class="container-fluid pb-4">

    <div class="lp-head d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Penilaian</h5>
            <div class="opacity-75 small"><i class="bi bi-door-open me-1"></i>{{ $ruangan->nm_ruangan }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('kepala_ruangan.penilaian.laporan', array_merge(request()->query(), ['export' => 'xlsx'])) }}" class="btn btn-light btn-sm rounded-pill fw-semibold"><i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel</a>
            <a href="{{ route('kepala_ruangan.penilaian.laporan', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-light btn-sm rounded-pill fw-semibold"><i class="bi bi-download me-1"></i> Unduh CSV</a>
            <a href="{{ route('kepala_ruangan.dashboard') }}" class="btn btn-light btn-sm rounded-pill fw-semibold"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex gap-2"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger d-flex gap-2"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $errors->first() }}</div></div>
    @endif

    {{-- FILTER --}}
    <form method="GET" action="{{ route('kepala_ruangan.penilaian.laporan') }}" class="lp-card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Cari Mahasiswa</label>
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm filter-input" placeholder="Nama mahasiswa...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Program Studi</label>
                <select name="prodi" class="form-select form-select-sm filter-input">
                    <option value="">Semua Prodi</option>
                    @foreach($prodiOptions as $p)
                        <option value="{{ $p }}" {{ $prodi == $p ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Instansi / Universitas</label>
                <select name="instansi" class="form-select form-select-sm filter-input">
                    <option value="">Semua Instansi</option>
                    @foreach($instansiOptions as $i)
                        <option value="{{ $i }}" {{ $instansi == $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold text-muted mb-1">Dari</label>
                <input type="date" name="start" value="{{ $start }}" class="form-control form-control-sm filter-input">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold text-muted mb-1">Sampai</label>
                <input type="date" name="end" value="{{ $end }}" class="form-control form-control-sm filter-input">
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-sm text-white fw-semibold" style="background:var(--maroon);"><i class="bi bi-funnel"></i></button>
            </div>
        </div>
        @if($search || $prodi || $instansi || $start || $end)
            <div class="mt-2"><a href="{{ route('kepala_ruangan.penilaian.laporan') }}" class="small text-muted text-decoration-none"><i class="bi bi-x-circle me-1"></i>Reset filter</a></div>
        @endif
    </form>

    {{-- TABEL --}}
    @if(count($rows))
    <div class="lp-card p-0">
        <div class="table-responsive" style="max-height:70vh;">
            <table class="table table-hover lp-table mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">No</th>
                        <th>Nama</th>
                        <th>Prodi</th>
                        <th>Instansi</th>
                        <th>Periode</th>
                        @foreach($indikators as $ind)
                            <th class="text-center">{{ $ind->nama }}@if(!empty($ind->dari_kampus))<br><span class="badge rounded-pill mt-1" style="background:#e0f2fe;color:#075985;font-size:.62rem;text-transform:none;letter-spacing:0;" title="Poin dari kampus, tidak dapat diubah"><i class="bi bi-lock-fill me-1"></i>Kampus</span>@endif</th>
                        @endforeach
                        <th class="text-center">Nilai Akhir</th>
                        <th>Catatan</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $i => $r)
                    <tr>
                        <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                        <td class="fw-semibold">{{ $r['mhs']->nm_mahasiswa }}
                            @if(!empty($r['stase']))<br><span class="badge rounded-pill fw-semibold" style="background:#fcf0f1;color:#7c1316;font-size:.64rem;"><i class="bi bi-bookmark-fill me-1"></i>Stase {{ $r['stase'] }}</span>@endif
                            @if($r['mhs']->pakaiPoinKampus())<br><span class="badge rounded-pill fw-semibold" style="background:#e0f2fe;color:#075985;font-size:.64rem;" title="Dinilai dengan poin dari kampus (tidak dapat diubah)"><i class="bi bi-mortarboard-fill me-1"></i>Indikator kampus</span>@endif
                        </td>
                        <td class="small">{{ $r['mhs']->prodi ?: '-' }}</td>
                        <td class="small">{{ $r['instansi'] }}</td>
                        <td class="small text-nowrap">{{ $r['periode'] }}</td>
                        @php $tanpaRincian = $r['nilai'] !== null && count($indikators) && collect($r['indikator'])->every(fn($v) => $v === '' || $v === null); @endphp
                        @if($tanpaRincian)
                            <td colspan="{{ count($indikators) }}" class="text-center small text-muted fst-italic" title="Nilai akhir diinput sebelum ada penilaian per indikator (sistem lama/impor)"><i class="bi bi-clock-history me-1"></i>Nilai lama — tanpa rincian indikator</td>
                        @else
                            @foreach($indikators as $ind)
                                <td class="text-center">{{ $r['indikator'][$ind->nama] !== '' ? $r['indikator'][$ind->nama] : '-' }}</td>
                            @endforeach
                        @endif
                        <td class="text-center">
                            @if($r['nilai'] !== null)
                                <span class="nilai-badge" style="color:{{ $r['nilai'] >= 75 ? '#166534' : ($r['nilai'] >= 60 ? '#b45309' : '#a3191d') }};">{{ $r['nilai'] }}</span>
                            @else
                                <span class="badge bg-light text-secondary border">Belum</span>
                            @endif
                        </td>
                        <td class="small text-muted" style="max-width:220px;">{{ $r['catatan'] ?: '-' }}</td>
                        <td class="text-center pe-3">
                            <button type="button" class="btn btn-sm btn-edit-nilai {{ $r['nilai'] !== null ? 'btn-outline-success' : 'btn-outline-primary' }}" data-form="{{ route('kepala_ruangan.mahasiswa.form_nilai', ['id' => $r['mhs']->id, 'slot' => $r['slot'] ?? null]) }}">
                                <i class="bi {{ $r['nilai'] !== null ? 'bi-pencil-square' : 'bi-plus-circle' }} me-1"></i>{{ $r['nilai'] !== null ? 'Edit Nilai' : 'Beri Nilai' }}
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="small text-muted mt-2">{{ count($rows) }} baris penilaian (mahasiswa dengan stase berbeda di ruangan ini tampil per stase). Nilai Akhir = rata-rata indikator (yang masuk sertifikat).</div>
    @else
        <div class="empty-state">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            <div class="fw-semibold">Tidak ada data sesuai filter.</div>
            @if($search || $prodi || $instansi || $start || $end)
                <a href="{{ route('kepala_ruangan.penilaian.laporan') }}" class="small">Reset filter</a>
            @endif
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
// Form nilai dimuat saat tombol Edit/Beri Nilai diklik (halaman tetap ringan)
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-edit-nilai');
    if (!btn) return;
    const asli = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    fetch(btn.dataset.form, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
        .then(function (html) {
            const wadah = document.createElement('div');
            wadah.innerHTML = html;
            const modal = wadah.querySelector('.modal');
            document.body.appendChild(modal);
            modal.addEventListener('hidden.bs.modal', function () { modal.remove(); });
            new bootstrap.Modal(modal).show();
        })
        .catch(function () { alert('Form nilai gagal dimuat. Coba muat ulang halaman.'); })
        .finally(function () { btn.disabled = false; btn.innerHTML = asli; });
});

// Nilai akhir di form = rata-rata indikator yang terisi
document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('input-indikator')) return;
    const form = e.target.closest('form');
    const akhir = form && form.querySelector('.input-nilai-akhir');
    if (!akhir) return;
    let total = 0, n = 0;
    form.querySelectorAll('.input-indikator').forEach(function (i) { const v = parseFloat(i.value); if (!isNaN(v)) { total += v; n++; } });
    akhir.value = n ? Math.round(total / n * 10) / 10 : '';
});
</script>
@endpush
