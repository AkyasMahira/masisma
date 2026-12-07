@extends('layouts.app')

@section('title', 'Setup Penilaian')
@section('page-title', 'Setup Indikator Penilaian')

@section('content')
<style>
    :root { --maroon:#7c1316; --maroon-light:#a3191d; }
    .sp-head { background:linear-gradient(135deg,var(--maroon),var(--maroon-light)); color:#fff; border-radius:16px; padding:18px 22px; box-shadow:0 8px 24px rgba(124,19,22,.18); position:relative; overflow:hidden; }
    .sp-head::after { content:''; position:absolute; right:-40px; top:-40px; width:160px; height:160px; background:rgba(255,255,255,.07); border-radius:50%; }
    .sp-card { background:#fff; border:1px solid #eef2f7; border-radius:16px; padding:18px; box-shadow:0 2px 12px rgba(0,0,0,.04); }
    .ind-row { display:flex; gap:10px; align-items:center; margin-bottom:10px; }
    .ind-row input, .ind-row select { border-radius:10px; border:1.5px solid #e2e8f0; }
    .ind-row input:focus, .ind-row select:focus { border-color:var(--maroon); box-shadow:0 0 0 .2rem rgba(124,19,22,.12); }
    .ind-handle { color:#cbd5e1; font-size:1.1rem; cursor:default; }
    .hir { display:flex; gap:10px; flex-wrap:wrap; }
    .hir-item { flex:1 1 220px; border:1.5px solid #eef2f7; border-radius:14px; padding:12px 14px; background:#fff; position:relative; }
    .hir-item.aktif { border-color:#7c1316; background:#fdf6f6; box-shadow:0 4px 14px rgba(124,19,22,.08); }
    .hir-no { width:26px; height:26px; border-radius:50%; background:#f1f5f9; color:#475569; font-weight:800; font-size:.8rem; display:inline-grid; place-items:center; margin-right:6px; }
    .hir-item.aktif .hir-no { background:#7c1316; color:#fff; }
    .hir-item .t { font-weight:700; font-size:.92rem; }
    .hir-item .d { font-size:.78rem; color:#64748b; margin-top:4px; }
    .bdg-sumber { font-size:.72rem; font-weight:700; padding:4px 10px; border-radius:999px; display:inline-flex; align-items:center; gap:5px; }
    .bdg-kampus { background:#e0f2fe; color:#075985; }
    .bdg-ruangan { background:#fcf0f1; color:#7c1316; }
    .bdg-diklat { background:#ecfdf5; color:#047857; }
    .bdg-kunci { background:#f1f5f9; color:#334155; }
    .kampus-poin { font-size:.78rem; color:#475569; }
</style>

<div class="container-fluid pb-4">

    <div class="sp-head d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-sliders me-2"></i>Setup Indikator Penilaian</h5>
            <div class="opacity-75 small">
                @if($ruangan)<i class="bi bi-door-open me-1"></i>{{ $ruangan->nm_ruangan }} — @endif
                nilai akhir sertifikat = <b>rata-rata</b> semua indikator
            </div>
        </div>
        <a href="{{ $backUrl ?? route('kepala_ruangan.dashboard') }}" class="btn btn-light btn-sm rounded-pill fw-semibold"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div>
    @endif

    {{-- ADMIN: pemilih ruangan --}}
    @if(!empty($ruanganSelector))
        <div class="sp-card mb-3">
            <form method="GET" action="{{ route('admin.setup_penilaian') }}" class="row g-2 align-items-end">
                <div class="col-md-8">
                    <label class="form-label small fw-semibold text-muted mb-1">Pilih Ruangan</label>
                    <select name="ruangan" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Pilih ruangan untuk diatur indikatornya --</option>
                        <option value="diklat" {{ (string)$ruanganId === 'diklat' ? 'selected' : '' }}>★ Standar Tim Diklat (dipakai {{ $jumlahIkutDiklat ?? 0 }} ruangan yang belum mengatur sendiri)</option>
                        @foreach($ruanganSelector as $rid => $rnama)
                            <option value="{{ $rid }}" {{ (string)$ruanganId === (string)$rid ? 'selected' : '' }}>{{ $rnama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-grid">
                    <button type="submit" class="btn btn-outline-dark fw-semibold"><i class="bi bi-arrow-repeat me-1"></i>Tampilkan</button>
                </div>
            </form>
        </div>
        @if(!$ruangan)
            <div class="empty-state" style="background:#fff;border:1.5px dashed #d8dee6;border-radius:16px;padding:40px 20px;text-align:center;color:#94a3b8;">
                <i class="bi bi-hand-index-thumb fs-1 d-block mb-2"></i>
                <div class="fw-semibold">Pilih ruangan di atas untuk mengatur indikator penilaiannya.</div>
            </div>
        @endif
    @endif

    @if($ruangan)
    @php $isTemplat = ($sumber ?? null) === 'templat'; @endphp
    <div class="sp-card mb-3">
        <div class="fw-bold text-dark mb-2"><i class="bi bi-diagram-3 me-2" style="color:var(--maroon);"></i>Urutan indikator yang dipakai untuk menilai mahasiswa</div>
        <div class="hir">
            <div class="hir-item {{ !$isTemplat && ($pemakaiKampus ?? collect())->isNotEmpty() ? 'aktif' : '' }}">
                <div class="t"><span class="hir-no">1</span>Kampus</div>
                <div class="d">Bila kampus mengisi poin penilaian saat booking, mahasiswanya dinilai dengan poin kampus. <b>Tidak bisa diubah</b> di Sindikat.</div>
            </div>
            <div class="hir-item {{ ($sumber ?? null) === 'ruangan' ? 'aktif' : '' }}">
                <div class="t"><span class="hir-no">2</span>Ruangan</div>
                <div class="d">Indikator yang diatur sendiri oleh ruangan ini. Dipakai untuk mahasiswa yang kampusnya tidak mengisi poin.</div>
            </div>
            <div class="hir-item {{ in_array($sumber ?? null, ['diklat', 'templat']) ? 'aktif' : '' }}">
                <div class="t"><span class="hir-no">3</span>Tim Diklat</div>
                <div class="d">Standar bawaan dari Tim Diklat, dipakai bila ruangan belum mengatur indikator sendiri.</div>
            </div>
        </div>
    </div>

    @if(!$isTemplat && ($pemakaiKampus ?? collect())->isNotEmpty())
    <div class="sp-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="fw-bold text-dark"><i class="bi bi-mortarboard me-2" style="color:#075985;"></i>Mahasiswa dengan indikator dari kampus</div>
            <span class="bdg-sumber bdg-kunci"><i class="bi bi-lock-fill"></i> Tidak dapat diubah</span>
        </div>
        <div class="small text-muted mb-2">Mahasiswa berikut dinilai memakai poin dari kampusnya, bukan indikator di bawah. Poin hanya bisa diubah oleh kampus lewat booking.</div>
        @foreach($pemakaiKampus as $kampus => $mhsList)
            @php $poin = collect($mhsList->first()->poin_penilaian_json)->map(fn($p) => is_array($p) ? ($p['nama'] ?? '') : $p)->filter(); @endphp
            <div class="border rounded-3 p-2 mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="bdg-sumber bdg-kampus"><i class="bi bi-mortarboard-fill"></i> Kampus</span>
                    <b class="small">{{ $kampus }}</b>
                    <span class="small text-muted">· {{ $mhsList->count() }} mahasiswa · {{ $poin->count() }} poin</span>
                </div>
                <div class="kampus-poin mt-1">{{ $poin->implode(' · ') }}</div>
                <div class="small text-muted mt-1">{{ $mhsList->pluck('nm_mahasiswa')->implode(', ') }}</div>
            </div>
        @endforeach
    </div>
    @endif

    <div class="sp-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="fw-bold text-dark d-flex flex-wrap align-items-center gap-2">
                <span><i class="bi bi-list-check me-2" style="color:var(--maroon);"></i>{{ $isTemplat ? 'Indikator Standar Tim Diklat' : 'Daftar Indikator Ruangan' }}</span>
                @if(($sumber ?? null) === 'ruangan')
                    <span class="bdg-sumber bdg-ruangan"><i class="bi bi-door-open-fill"></i> Diatur ruangan</span>
                @elseif(in_array($sumber ?? null, ['diklat', 'templat']))
                    <span class="bdg-sumber bdg-diklat"><i class="bi bi-patch-check-fill"></i> Standar Tim Diklat</span>
                @endif
            </div>
            <button type="button" id="btn-add" class="btn btn-sm btn-outline-dark fw-semibold"><i class="bi bi-plus-lg me-1"></i>Tambah Indikator</button>
        </div>

        @if(($sumber ?? null) === 'diklat')
            <div class="alert alert-light border small mb-3"><i class="bi bi-info-circle me-1"></i>Ruangan ini masih memakai <b>standar Tim Diklat</b>. Bila diubah lalu disimpan, ruangan akan memakai indikatornya sendiri.</div>
        @elseif($isTemplat)
            <div class="alert alert-light border small mb-3"><i class="bi bi-info-circle me-1"></i>Standar ini dipakai semua ruangan yang belum mengatur indikator sendiri. Bila nama indikator diganti, nilai yang sudah ada ikut dipindahkan.</div>
        @endif

        <form action="{{ $syncAction ?? route('kepala_ruangan.penilaian.sync') }}" method="POST" id="form-indikator"
              onsubmit="return confirm('Simpan perubahan indikator? Indikator yang dihapus akan hilang beserta nilainya di evaluasi berikutnya.');">
            @csrf
            <input type="hidden" name="ruangan_id" value="{{ $ruanganId }}">

            <div class="row fw-bold small text-muted px-1 mb-1 d-none d-md-flex">
                <div class="col-md-5">Nama Indikator</div>
                <div class="col-md-5">Kategori (grup)</div>
                <div class="col-md-2"></div>
            </div>

            <div id="rows">
                @foreach($indikators as $ind)
                <div class="ind-row">
                    <input type="hidden" name="indikator[{{ $loop->index }}][id]" value="{{ $ind->id }}">
                    <input type="hidden" name="indikator[{{ $loop->index }}][asal]" value="{{ $ind->nama }}">
                    <div class="row g-2 flex-grow-1">
                        <div class="col-md-5">
                            <input type="text" name="indikator[{{ $loop->index }}][nama]" class="form-control" value="{{ $ind->nama }}" placeholder="mis. Keahlian Lain" required>
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="indikator[{{ $loop->index }}][kategori]" class="form-control" value="{{ $ind->kategori }}" placeholder="mis. Keahlian & Kompetensi" list="kategori-list">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="button" class="btn btn-outline-danger btn-remove"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <datalist id="kategori-list">
                <option value="Sikap & Kedisiplinan">
                <option value="Keahlian & Kompetensi">
            </datalist>

            <div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
                @if(($sumber ?? null) === 'ruangan')
                    <button type="submit" form="form-standar" class="btn btn-outline-success rounded-pill px-3 me-auto"><i class="bi bi-arrow-counterclockwise me-1"></i>Kembalikan ke standar Tim Diklat</button>
                @endif
                <a href="{{ $backUrl ?? route('kepala_ruangan.dashboard') }}" class="btn btn-light border rounded-pill px-4">Batal</a>
                <button type="submit" class="btn text-white fw-bold rounded-pill px-4" style="background:var(--maroon);"><i class="bi bi-check-lg me-1"></i>Simpan Indikator</button>
            </div>
        </form>
        @if(($sumber ?? null) === 'ruangan')
            <form id="form-standar" method="POST" action="{{ $resetAction ?? route('kepala_ruangan.penilaian.standar') }}" class="d-none"
                  onsubmit="return confirm('Kembalikan indikator ruangan ke standar Tim Diklat? Nilai pada indikator yang namanya tidak ada di standar tetap tersimpan tapi tidak tampil di form.');">
                @csrf
                <input type="hidden" name="ruangan_id" value="{{ $ruanganId }}">
            </form>
        @endif
    </div>
    @endif
</div>

<script>
    (function () {
        var rows = document.getElementById('rows');
        var addBtn = document.getElementById('btn-add');
        if (!rows || !addBtn) return;
        var idx = {{ $ruangan ? count($indikators) : 0 }};
        function rowHtml(i) {
            return '<div class="ind-row">'
                + '<div class="row g-2 flex-grow-1">'
                + '  <div class="col-md-5"><input type="text" name="indikator[' + i + '][nama]" class="form-control" placeholder="mis. Keahlian Lain" required></div>'
                + '  <div class="col-md-5"><input type="text" name="indikator[' + i + '][kategori]" class="form-control" placeholder="mis. Keahlian & Kompetensi" list="kategori-list"></div>'
                + '  <div class="col-md-2 d-grid"><button type="button" class="btn btn-outline-danger btn-remove"><i class="bi bi-trash"></i></button></div>'
                + '</div></div>';
        }
        addBtn.addEventListener('click', function () {
            rows.insertAdjacentHTML('beforeend', rowHtml(idx++));
        });
        rows.addEventListener('click', function (e) {
            var btn = e.target.closest('.btn-remove');
            if (btn) { btn.closest('.ind-row').remove(); }
        });
    })();
</script>
@endsection
