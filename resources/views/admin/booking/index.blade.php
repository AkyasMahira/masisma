@extends('layouts.app')

@section('title', 'Booking Ruangan Instansi')

@section('content')
<style>
    :root { --maroon:#7c1316; --maroon-light:#a3191d; --maroon-subtle:#fcf0f1; }
    .hero { background:linear-gradient(135deg,#7c1316,#5f0f12); color:#fff; border-radius:18px; padding:20px 24px; margin-bottom:1rem; box-shadow:0 12px 30px rgba(124,19,22,.26); position:relative; overflow:hidden; }
    .hero::after { content:''; position:absolute; right:-40px; top:-40px; width:170px; height:170px; background:rgba(255,255,255,.07); border-radius:50%; pointer-events:none; }
    .hero h4 { font-weight:800; margin:0 0 3px; font-size:1.3rem; }
    .hero p { opacity:.88; margin:0; font-size:.84rem; }
    .btn-light-h { background:#fff; color:var(--maroon); border:none; border-radius:50px; font-weight:700; padding:7px 16px; text-decoration:none; display:inline-flex; align-items:center; box-shadow:0 4px 12px rgba(0,0,0,.14); transition:.18s; }
    .btn-light-h:hover { color:var(--maroon); text-decoration:none; transform:translateY(-1px); }
    .wait-pill { background:rgba(255,255,255,.18); color:#fff; border-radius:50px; padding:7px 15px; font-weight:700; font-size:.8rem; }

    .panel { background:#fff; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,.05); border:1px solid #eef2f7; }
    .filter-sel { border-radius:10px; border:1.5px solid #e2e8f0; font-weight:600; color:#475569; font-size:.84rem; }
    .filter-sel:focus { border-color:var(--maroon); box-shadow:0 0 0 .2rem rgba(124,19,22,.12); }
    .toolbar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; padding:12px 16px; }
    .sort-mini { display:flex; align-items:center; gap:6px; margin-left:auto; }
    .sort-mini select { border-radius:8px; border:1.5px solid #e2e8f0; font-size:.8rem; font-weight:600; color:#475569; padding:4px 8px; }
    .ic-btn { width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center; border-radius:9px; border:1px solid #e5e7eb; background:#fff; color:#64748b; transition:.12s; text-decoration:none; }
    .ic-btn:hover { background:var(--maroon-subtle); color:var(--maroon); border-color:#ecd3d5; }
    .chev { transition:transform .18s; }
    .ic-btn[aria-expanded="true"] .chev { transform:rotate(180deg); }
    .ic-btn[aria-expanded="true"] { background:var(--maroon-subtle); color:var(--maroon); }

    /* ===== Baris booking (gaya sama dgn kalender > Daftar) ===== */
    .bl-list { padding:0 16px 8px; }
    .bl-item { border:1px solid #eef2f7; border-radius:12px; margin-bottom:8px; background:#fff; overflow:hidden; transition:border-color .12s, box-shadow .12s; }
    .bl-item:hover { border-color:#e3c3c6; box-shadow:0 4px 14px rgba(124,19,22,.07); }
    .bl-row { display:grid; grid-template-columns: 4px minmax(0,1fr) 170px 130px 104px 110px 116px; gap:12px; align-items:center; padding:11px 12px 11px 0; }
    .bl-bar { align-self:stretch; margin:-11px 0; }
    .bl-ins { font-weight:700; color:#1f2937; font-size:.9rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .bl-sub { font-size:.76rem; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px; }
    .bl-room { display:inline-flex; align-items:center; gap:6px; font-weight:700; color:#334155; font-size:.78rem; background:#f8fafc; border:1px solid #eef0f3; border-radius:20px; padding:3px 10px; max-width:100%; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
    .bl-room i { width:8px; height:8px; border-radius:2px; flex-shrink:0; }
    .bl-per { font-size:.76rem; color:#475569; white-space:nowrap; }
    .fase { display:inline-block; font-size:.6rem; font-weight:800; padding:1px 8px; border-radius:20px; letter-spacing:.3px; margin-top:3px; }
    .fase-berjalan { background:#dcfce7; color:#15803d; } .fase-selesai { background:#eef2f7; color:#64748b; } .fase-akan { background:#fcf0f1; color:#7c1316; }
    .bl-ppl { text-align:right; white-space:nowrap; }
    .bl-ppl b { font-size:1rem; color:var(--maroon); font-weight:800; }
    .bl-ppl small { display:block; font-size:.66rem; color:#94a3b8; font-weight:600; }
    .bl-ppl small.ok { color:#15803d; }
    .pill { padding:3px 11px; border-radius:20px; font-size:.7rem; font-weight:700; display:inline-block; white-space:nowrap; }
    .b-pending { background:#fef3c7; color:#b45309; } .b-approved { background:#dcfce7; color:#15803d; } .b-rejected { background:#fee2e2; color:#b91c1c; }
    .gr-tag { color:#7c1316; font-weight:700; }
    .imp { display:inline-block; background:#fcf0f1; color:#7c1316; font-size:.56rem; font-weight:800; padding:1px 5px; border-radius:4px; vertical-align:middle; margin-left:5px; }
    .bl-aksi { display:flex; gap:5px; justify-content:flex-end; align-items:center; }
    .btn-acc { background:#16a34a; color:#fff; border:none; border-radius:9px; font-weight:700; font-size:.78rem; width:32px; height:32px; }
    .btn-acc:hover { background:#15803d; color:#fff; }

    .bl-tgl { display:block; font-size:.62rem; color:#94a3b8; font-weight:600; margin-top:3px; white-space:nowrap; }
    .btn-pv { background:#fff; color:#0f766e; border:1px solid #cdeae6; }
    .btn-pv:hover { background:#f0fdfa; color:#0f766e; border-color:#99d6cd; }
    /* preview pengajuan */
    .pv-head { display:flex; flex-wrap:wrap; gap:8px 22px; font-size:.8rem; color:#475569; margin-bottom:12px; }
    .pv-head b { color:#1f2937; }
    .pv-sec { font-size:.66rem; font-weight:800; letter-spacing:.4px; color:var(--maroon); text-transform:uppercase; margin:14px 0 6px; }
    .pv-tbl { font-size:.8rem; }
    .pv-tbl th { background:#f1f3f5; color:#475569; font-size:.66rem; text-transform:uppercase; letter-spacing:.3px; border:none; padding:7px 8px; white-space:nowrap; }
    .pv-tbl td { padding:7px 8px; vertical-align:middle; }
    .pv-tbl tr.ini td { background:#fff8e6; }
    .pv-chip { display:inline-block; background:#f8fafc; border:1px solid #eef0f3; border-radius:20px; padding:2px 10px; font-size:.74rem; margin:0 4px 4px 0; color:#334155; }
    .pv-box { background:#f8fafc; border:1px solid #eef2f7; border-radius:10px; padding:10px 12px; font-size:.8rem; color:#475569; }

    /* drawer */
    .dw { border-top:1px solid #f1f3f5; background:#fafbfc; }
    .dw-in { padding:14px 18px 16px 20px; }
    .dw-grid { display:grid; grid-template-columns: 1fr 1fr; gap:18px; }
    .dw-lbl { font-size:.66rem; font-weight:800; letter-spacing:.4px; color:var(--maroon); text-transform:uppercase; margin-bottom:8px; display:flex; align-items:center; gap:6px; }
    .dw-lbl .c { background:var(--maroon-subtle); border-radius:20px; padding:1px 8px; }
    .dw-ket { font-size:.82rem; color:#475569; }
    .dw-box { background:#fff; border:1px solid #eef2f7; border-radius:11px; padding:12px; }
    .mini-form .form-control { font-size:.82rem; }
    .mh-row { display:flex; align-items:center; gap:10px; padding:7px 2px; border-bottom:1px solid #f1f5f9; }
    .mh-row:last-child { border-bottom:none; }
    .mh-av { width:30px; height:30px; border-radius:50%; background:var(--maroon-subtle); color:var(--maroon); font-weight:800; font-size:.68rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .mh-tx { flex:1; min-width:0; }
    .mh-tx b { display:block; font-size:.82rem; color:#1f2937; }
    .mh-tx small { color:#94a3b8; font-size:.7rem; }
    .mh-st { font-size:.6rem; font-weight:800; padding:2px 8px; border-radius:20px; white-space:nowrap; }
    .mh-st.aktif, .mh-st.approved { background:#dcfce7; color:#15803d; }
    .mh-st.nonaktif, .mh-st.pending { background:#eef2f7; color:#64748b; }
    .mh-st.rejected { background:#fee2e2; color:#b91c1c; }
    .md-empty { background:#fff; border:1px dashed #e2e8f0; border-radius:11px; padding:12px; text-align:center; color:#94a3b8; font-size:.78rem; }
    .ps-table { font-size:.8rem; }
    .ps-table th { background:#f1f3f5; color:#475569; font-size:.68rem; text-transform:uppercase; letter-spacing:.3px; border:none; padding:7px 10px; }
    .ps-table td { padding:7px 10px; vertical-align:middle; }

    /* ===== Kelompok per kampus ===== */
    .btn-mini { border:1px solid #e5e7eb; background:#fff; color:#64748b; border-radius:8px; font-size:.74rem; font-weight:700; padding:4px 10px; display:inline-flex; align-items:center; gap:5px; }
    .btn-mini:hover { background:var(--maroon-subtle); color:var(--maroon); }
    .kp-list { padding:0 16px 8px; }
    .kp-card { border:1px solid #eef2f7; border-radius:14px; margin-bottom:12px; background:#fff; overflow:hidden; box-shadow:0 2px 10px rgba(15,23,42,.03); }
    .kp-card.kp-tunggu { border-color:#fde68a; box-shadow:0 4px 16px rgba(245,158,11,.10); }
    .kp-head { width:100%; display:flex; align-items:center; gap:12px; padding:13px 16px; background:#fff; border:none; text-align:left; }
    .kp-card.kp-tunggu .kp-head { background:linear-gradient(90deg,#fffbeb,#fff 70%); }
    .kp-ic { width:40px; height:40px; border-radius:12px; background:var(--maroon-subtle); color:var(--maroon); display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
    .kp-tunggu .kp-ic { background:#fef3c7; color:#b45309; }
    .kp-nm { flex:1; min-width:0; }
    .kp-nm b { display:block; font-size:.98rem; color:#1f2937; font-weight:800; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .kp-nm small { color:#64748b; font-size:.76rem; font-weight:600; }
    .kp-st { display:flex; gap:6px; flex-wrap:wrap; justify-content:flex-end; }
    .kp-chev { color:#94a3b8; font-size:1rem; }
    .kp-head[aria-expanded="true"] .kp-chev { transform:rotate(180deg); }
    .kp-body { border-top:1px solid #f1f3f5; background:#fafbfc; }
    .kp-body > .bgk:first-child { margin-top:12px; }
    .bgk { margin:0 12px 12px; background:#fff; border:1px solid #eef2f7; border-left:4px solid #cbd5e1; border-radius:12px; overflow:hidden; }
    .bgk-pending { border-left-color:#f59e0b; } .bgk-approved { border-left-color:#16a34a; } .bgk-rejected { border-left-color:#dc2626; }
    .bgk-head { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; padding:10px 12px; border-bottom:1px solid #f1f5f9; }
    .bgk-tt { min-width:0; flex:1; }
    .bgk-no { font-weight:800; color:#1f2937; font-size:.88rem; display:flex; align-items:center; gap:7px; flex-wrap:wrap; }
    .bgk-no > i { color:var(--maroon); }
    .bgk-meta { display:flex; flex-wrap:wrap; gap:4px 14px; font-size:.75rem; color:#64748b; margin-top:3px; }
    .bgk-meta i { margin-right:4px; color:#94a3b8; }
    .bgk-aksi { display:flex; gap:6px; align-items:center; flex-wrap:wrap; }
    .btn-ok, .btn-pv2 { display:inline-flex; align-items:center; gap:6px; white-space:nowrap; border-radius:9px; font-weight:700; font-size:.78rem; padding:6px 12px; line-height:1.2; }
    .btn-ok { background:#16a34a; color:#fff; border:none; box-shadow:0 3px 10px rgba(22,163,74,.25); }
    .btn-ok:hover { background:#15803d; }
    .btn-pv2 { background:#fff; color:#0f766e; border:1px solid #cdeae6; }
    .btn-pv2:hover { background:#f0fdfa; }
    .rc { border-bottom:1px solid #f1f5f9; }
    .rc:last-child { border-bottom:none; }
    .rc-row { display:grid; grid-template-columns:10px minmax(110px,170px) minmax(0,1fr) 150px 92px 92px 74px; gap:10px; align-items:center; padding:8px 12px; }
    .rc-dot { width:9px; height:9px; border-radius:50%; background:#cbd5e1; }
    .rc-dot.st-pending { background:#f59e0b; } .rc-dot.st-approved { background:#16a34a; } .rc-dot.st-rejected { background:#dc2626; }
    .rc-pr { font-size:.78rem; color:#475569; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .rc-per { font-size:.76rem; color:#475569; white-space:nowrap; }
    .rc-per .fase { display:table; margin:2px 0 0; }
    .rc-org { font-size:.76rem; color:#64748b; white-space:nowrap; }
    .rc-org b { color:var(--maroon); font-size:.9rem; }
    .rc-org small { display:block; font-size:.64rem; color:#94a3b8; font-weight:600; }
    .rc-org small.ok { color:#15803d; }
    .rc-aksi { display:flex; gap:5px; justify-content:flex-end; }
    .ic-ok { color:#16a34a; border-color:#bbf7d0; background:#f0fdf4; }
    .ic-ok:hover { background:#16a34a; color:#fff; border-color:#16a34a; }
    @media (max-width: 1280px) {
        .rc-row { grid-template-columns:10px minmax(0,1fr) auto auto; row-gap:3px; column-gap:12px; }
        .rc-dot { grid-row:1 / span 3; align-self:start; margin-top:8px; }
        .rc-row > .bl-room { grid-column:2; grid-row:1; justify-self:start; }
        .rc-pr { grid-column:2; grid-row:2; }
        .rc-per { grid-column:2; grid-row:3; }
        .rc-per .fase { display:inline-block; margin:0 0 0 6px; }
        .rc-org { grid-column:3; grid-row:1 / span 2; text-align:right; }
        .rc-st { grid-column:3; grid-row:3; text-align:right; }
        .rc-aksi { grid-column:4; grid-row:1 / span 3; align-self:center; }
    }
    @media (max-width: 992px) {
        .kp-head { flex-wrap:wrap; }
        .kp-st { width:100%; justify-content:flex-start; order:3; }
    }

    @media (max-width: 992px) {
        .bl-row { grid-template-columns: 4px minmax(0,1fr) auto; row-gap:6px; }
        .bl-bar { grid-row:1 / span 4; }
        .bl-c-room, .bl-c-per, .bl-c-st { grid-column:2; }
        .bl-ppl { grid-column:3; grid-row:1; }
        .bl-aksi { grid-column:3; grid-row:2 / span 2; align-self:end; }
        .dw-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="container-fluid py-3">
    <div class="hero d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4><i class="bi bi-calendar-check me-2"></i>Booking Ruangan Instansi</h4>
            <p>Permintaan kuota ruangan dari instansi mitra · {{ $kampus->total() }} kampus</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="wait-pill"><i class="bi bi-hourglass-split me-1"></i>{{ $jmlPending }} menunggu</span>
            @if($jmlPerubahan)<a href="{{ route('admin.booking.index', ['perubahan' => 1]) }}" class="wait-pill text-decoration-none" style="background:#e0f2fe;color:#075985;"><i class="bi bi-pencil-square me-1"></i>{{ $jmlPerubahan }} pengajuan perubahan</a>@endif
            <a href="{{ route('admin.booking.kalender') }}" class="btn-light-h" style="background:rgba(255,255,255,.16);color:#fff;box-shadow:none;"><i class="bi bi-calendar3-week me-1"></i> Kalender</a>
            <a href="{{ route('admin.booking.create') }}" class="btn-light-h"><i class="bi bi-plus-lg me-1"></i> Tambah Booking</a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if(session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if(session('akun_mahasiswa'))
        @php $am = session('akun_mahasiswa'); @endphp
        <div class="alert alert-success border-0 shadow-sm" style="border-left:5px solid #15803d !important; border-radius:10px;">
            <h6 class="fw-bold mb-2"><i class="bi bi-person-badge me-1"></i> Akun Mahasiswa Dibuat — {{ $am['nama'] }}</h6>
            <div class="small mb-2 text-muted">Serahkan kredensial ini ke anak magang. <strong>Password hanya ditampilkan sekali.</strong></div>
            <div class="d-flex flex-wrap gap-4">
                <div><span class="text-muted small d-block">Username (login)</span><code style="font-size:.95rem;">{{ $am['username'] }}</code></div>
                <div><span class="text-muted small d-block">Password</span>
                    @if(!empty($am['password']))<code style="font-size:.95rem;">{{ $am['password'] }}</code>
                    @else<span class="small text-muted">akun lama — password tetap seperti sebelumnya</span>@endif
                </div>
            </div>
        </div>
    @endif

    {{-- FILTER --}}
    <div class="panel p-3 mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir" value="{{ $dir }}">
            <div class="col-md-4">
                <label class="small fw-semibold text-muted mb-1">Cari (instansi/prodi)</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm filter-sel" placeholder="Nama instansi / prodi...">
            </div>
            <div class="col-md-4">
                <label class="small fw-semibold text-muted mb-1">Ruangan</label>
                <select name="ruangan" class="form-select form-select-sm filter-sel">
                    <option value="">Semua Ruangan</option>
                    @foreach($ruanganOptions as $id => $nm)
                        <option value="{{ $id }}" {{ (string)request('ruangan')===(string)$id?'selected':'' }}>{{ $nm }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="small fw-semibold text-muted mb-1">Jenjang</label>
                <select name="jenjang" class="form-select form-select-sm filter-sel">
                    <option value="">Semua</option>
                    @foreach($jenjangOptions as $j)
                        <option value="{{ $j }}" {{ request('jenjang')===$j?'selected':'' }}>{{ $j }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="small fw-semibold text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm filter-sel">
                    <option value="">Semua</option>
                    <option value="pending" {{ request('status')==='pending'?'selected':'' }}>Menunggu</option>
                    <option value="approved" {{ request('status')==='approved'?'selected':'' }}>Disetujui</option>
                    <option value="rejected" {{ request('status')==='rejected'?'selected':'' }}>Ditolak</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="small fw-semibold text-muted mb-1">Dari</label>
                <input type="date" name="start" value="{{ request('start') }}" class="form-control form-control-sm filter-sel">
            </div>
            <div class="col-6 col-md-2">
                <label class="small fw-semibold text-muted mb-1">Sampai</label>
                <input type="date" name="end" value="{{ request('end') }}" class="form-control form-control-sm filter-sel">
            </div>
            <div class="col-md-8 d-flex gap-2 align-items-end">
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background:#7c1316;"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                @if(request('q')||request('ruangan')||request('jenjang')||request('status')||request('start')||request('end'))
                    <a href="{{ route('admin.booking.index') }}" class="btn btn-sm btn-light border">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="panel">
        {{-- TOOLBAR --}}
        @php $sortOpts = ['prioritas'=>'Menunggu dulu','created'=>'Terakhir diajukan','instansi'=>'Nama kampus','periode'=>'Periode mulai']; @endphp
        <div class="toolbar">
            <span class="text-muted small fw-semibold"><i class="bi bi-buildings me-1"></i>{{ $kampus->total() }} kampus · {{ $bookings->count() }} rincian di halaman ini</span>
            <span class="d-inline-flex gap-1">
                <button type="button" class="btn-mini" data-kp-semua="buka"><i class="bi bi-arrows-expand"></i> Buka semua</button>
                <button type="button" class="btn-mini" data-kp-semua="tutup"><i class="bi bi-arrows-collapse"></i> Tutup semua</button>
            </span>
            <div class="sort-mini">
                <span class="text-muted small fw-semibold">Urutkan</span>
                <select onchange="location.href=this.value">
                    @foreach($sortOpts as $k => $lbl)
                        <option value="{{ request()->fullUrlWithQuery(['sort'=>$k,'dir'=>$dir,'page'=>null]) }}" {{ $sort===$k?'selected':'' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
                <a href="{{ request()->fullUrlWithQuery(['sort'=>$sort,'dir'=>$dir==='asc'?'desc':'asc','page'=>null]) }}" class="ic-btn" title="Balik urutan">
                    <i class="bi {{ $dir==='asc' ? 'bi-sort-down-alt' : 'bi-sort-up-alt' }}"></i>
                </a>
            </div>
        </div>

        <div class="kp-list">
            @php
                $palette = ['#7c1316','#a3191d','#b45309','#92400e','#c2410c','#a16207','#475569','#374151','#be123c','#78350f'];
                $stLbl = ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'];
                $bukaSemua = $kampus->total() <= 3 || request()->filled('q');
            @endphp
            @forelse($kampus as $kp)
            @php
                $grups = $perKampus[(int) $kp->mou_id] ?? collect();
                $semua = $grups->flatten(1);
                if ($semua->isEmpty()) continue;
                $mou0 = optional($semua->first()->mou);
                $namaInstansi = $mou0->nama_instansi ?: ($mou0->nama_universitas ?: '-');
                $kTunggu = $semua->where('status', 'pending')->count();
                $kUbah = $semua->filter(fn ($x) => $x->adaPerubahanMenunggu())->count();
                $kBkTunggu = $grups->filter(fn ($rs) => $rs->contains('status', 'pending'))->count();
                $kOrg = $semua->where('status', '!=', 'rejected')->sum('jumlah_peserta');
                $kRuang = $semua->pluck('ruangan_id')->filter()->unique()->count();
                $buka = $bukaSemua || $kTunggu || $kUbah;
                $kid = 'kp-' . (int) $kp->mou_id;
            @endphp
            <div class="kp-card {{ $kTunggu || $kUbah ? 'kp-tunggu' : '' }}">
                <button type="button" class="kp-head" data-bs-toggle="collapse" data-bs-target="#{{ $kid }}" aria-expanded="{{ $buka ? 'true' : 'false' }}">
                    <span class="kp-ic"><i class="bi bi-building"></i></span>
                    <span class="kp-nm">
                        <b>{{ $namaInstansi }}</b>
                        <small>{{ $grups->count() }} booking · {{ $semua->count() }} rincian · {{ $kRuang }} ruangan · {{ $kOrg }} org</small>
                    </span>
                    <span class="kp-st">
                        @if($kTunggu)<span class="pill b-pending"><i class="bi bi-hourglass-split me-1"></i>{{ $kBkTunggu }} booking menunggu</span>@endif
                        @if($kUbah)<span class="pill" style="background:#e0f2fe;color:#075985;"><i class="bi bi-pencil-square me-1"></i>{{ $kUbah }} perubahan</span>@endif
                        @if(!$kTunggu && !$kUbah)<span class="pill b-approved"><i class="bi bi-check2-circle me-1"></i>Tidak ada yang menunggu</span>@endif
                    </span>
                    <i class="bi bi-chevron-down chev kp-chev"></i>
                </button>

                <div class="collapse kp-body {{ $buka ? 'show' : '' }}" id="{{ $kid }}">
                    @foreach($grups as $rs)
                    @php
                        $b0 = $rs->first(); $g = $b0->grup;
                        $ig = $g ? ($infoGrup[$g->id] ?? null) : null;
                        $gPending = $g ? (int) ($ig->pending ?? 0) : ($b0->status === 'pending' ? 1 : 0);
                        $gMulai = $g ? $g->tanggal_mulai : $b0->tanggal_mulai;
                        $gSelesai = $g ? $g->tanggal_selesai : $b0->tanggal_selesai;
                        $gDiajukan = $g->created_at ?? $b0->created_at;
                        $gIsImpor = $rs->contains(fn ($x) => \Illuminate\Support\Str::contains((string) $x->keterangan, '[IMPOR-MAPPING]'));
                        $gSt = $gPending ? 'pending' : ($rs->every(fn ($x) => $x->status === 'rejected') ? 'rejected' : 'approved');
                        $gProdi = $rs->map(fn ($x) => trim((string) $x->prodi))->filter()->unique()->implode(', ');
                    @endphp
                    <div class="bgk bgk-{{ $gSt }}">
                        <div class="bgk-head">
                            <div class="bgk-tt">
                                <div class="bgk-no">
                                    <i class="bi bi-journal-bookmark-fill"></i>{{ $g ? 'Booking #' . $g->id : 'Booking tunggal' }}
                                    <span class="pill b-{{ $gSt }}">{{ $gPending ? $gPending . ' rincian menunggu' : $stLbl[$gSt] }}</span>
                                    @if($gIsImpor)<span class="imp" title="Dari impor mapping manual">IMPOR</span>@endif
                                    @if($g && $g->rotasi)<span class="pill" style="background:#fcf0f1;color:#7c1316;" title="Mahasiswa yang sama berpindah ruangan per periode"><i class="bi bi-arrow-repeat"></i> Rotasi</span>@endif
                                </div>
                                <div class="bgk-meta">
                                    <span><i class="bi bi-mortarboard"></i>{{ $gProdi ?: '-' }}</span>
                                    <span><i class="bi bi-calendar-range"></i>{{ $gMulai ? $gMulai->format('d M') : '-' }} – {{ $gSelesai ? $gSelesai->format('d M Y') : '-' }}</span>
                                    <span><i class="bi bi-people"></i>@if($g){{ $g->rotasi ? $g->jumlahDirinci() : (int) ($ig->dirinci ?? 0) }}/{{ $g->total_peserta }}@else{{ $b0->jumlah_peserta }}@endif org</span>
                                    <span><i class="bi bi-list-check"></i>{{ $g ? (int) ($ig->n ?? $rs->count()) : 1 }} rincian</span>
                                    @if($gDiajukan)<span><i class="bi bi-send"></i>{{ $gDiajukan->translatedFormat('d M y, H:i') }}</span>@endif
                                </div>
                            </div>
                            <div class="bgk-aksi">
                                <button type="button" class="btn-pv2" data-pv="{{ $b0->id }}"><i class="bi bi-eye"></i><span>Lihat pengajuan</span></button>
                                @if($gPending)
                                    @if($g)
                                        <form action="{{ route('admin.booking.grup.approve', $g->id) }}" method="POST" data-pesan="Setujui Booking #{{ $g->id }} ({{ $gPending }} rincian menunggu)? Kuota tiap rincian dicek." onsubmit="return confirm(this.dataset.pesan)">
                                            @csrf<button class="btn-ok"><i class="bi bi-check2-all"></i><span>Setujui booking ini</span></button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.booking.approve', $b0->id) }}" method="POST" data-pesan="Setujui booking ini?" onsubmit="return confirm(this.dataset.pesan)">
                                            @csrf<button class="btn-ok"><i class="bi bi-check2-all"></i><span>Setujui booking ini</span></button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </div>

                        @include('admin.booking._preview', ['b' => $b0, 'namaInstansi' => $namaInstansi, 'ig' => $ig])

                        <div class="rc-list">
                            @foreach($rs as $b)
                            @php
                                $ketBersih = trim(str_replace('[IMPOR-MAPPING]', '', (string)$b->keterangan));
                                $pr = \App\Http\Controllers\InstansiController::prodiLabel($b);
                                $m = optional($b->tanggal_mulai); $s = optional($b->tanggal_selesai); $tdy = now()->startOfDay();
                                $fase = (!$b->tanggal_mulai || !$b->tanggal_selesai) ? null : ($s->lt($tdy) ? ['Selesai','selesai'] : ($m->gt($tdy) ? ['Akan Datang','akan'] : ['Berjalan','berjalan']));
                                $mhs = $mhsMap[$b->id] ?? [];
                                $terisi = $b->isRotasi() ? $b->jumlahTerisi() : $b->pesertas->count();
                                $namaRuangan = optional($b->ruangan)->nm_ruangan ?? '-';
                            @endphp
                            <div class="rc">
                                <div class="rc-row">
                                    <span class="rc-dot st-{{ $b->status }}" title="{{ $stLbl[$b->status] ?? $b->status }}"></span>
                                    <span class="bl-room"><i style="background:{{ $palette[($b->ruangan_id ?? 0) % count($palette)] }};"></i>{{ $namaRuangan }}</span>
                                    <span class="rc-pr" title="{{ $pr }}">{{ $pr ?: '-' }}
                                        @if($b->adaPerubahanMenunggu())<span class="pill ms-1" style="background:#e0f2fe;color:#075985;"><i class="bi bi-pencil-square me-1"></i>Perubahan</span>@endif
                                    </span>
                                    <span class="rc-per">{{ $b->tanggal_mulai ? $m->format('d M') : '-' }} – {{ $b->tanggal_selesai ? $s->format('d M y') : '-' }}
                                        @if($fase)<span class="fase fase-{{ $fase[1] }}">{{ $fase[0] }}</span>@endif
                                    </span>
                                    <span class="rc-org"><b>{{ $b->jumlah_peserta }}</b> org
                                        <small class="{{ count($mhs) ? 'ok' : '' }}">{{ count($mhs) ? count($mhs) . ' tercatat' : 'belum tercatat' }}</small>
                                    </span>
                                    <span class="rc-st"><span class="pill b-{{ $b->status }}">{{ $stLbl[$b->status] ?? $b->status }}</span></span>
                                    <span class="rc-aksi">
                                        @if($b->status === 'pending' && $rs->count() > 1)
                                            <form action="{{ route('admin.booking.approve', $b->id) }}" method="POST" data-pesan="Setujui rincian {{ $namaRuangan }} ini saja?" onsubmit="return confirm(this.dataset.pesan)">
                                                @csrf<button class="ic-btn ic-ok" title="Setujui rincian ini saja"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                        @endif
                                        <button type="button" class="ic-btn" data-bs-toggle="collapse" data-bs-target="#dw-{{ $b->id }}" aria-expanded="false" title="Detail, tolak, edit & peserta"><i class="bi bi-chevron-down chev"></i></button>
                                    </span>
                                </div>
                                @include('admin.booking._drawer')
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @empty
            <div class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>Belum ada booking.</div>
            @endforelse
        </div>
        <div class="px-3 pb-3">{{ $kampus->appends(request()->except('page'))->links() }}</div>
    </div>
</div>

{{-- Modal preview pengajuan (isi diambil dari <template> tiap baris) --}}
<div class="modal fade" id="modalPreview" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px;">
            <div class="modal-header" style="background:#7c1316;color:#fff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-bold"><i class="bi bi-eye me-2"></i><span id="pvJudul">Preview pengajuan</span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="pvIsi"></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-pv]');
    if (!t) return;
    var tpl = document.getElementById('pv-' + t.dataset.pv);
    if (!tpl) return;
    document.getElementById('pvIsi').innerHTML = tpl.innerHTML;
    document.getElementById('pvJudul').textContent = tpl.dataset.judul || 'Preview pengajuan';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPreview')).show();
});
document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-kp-semua]');
    if (!t) return;
    var buka = t.dataset.kpSemua === 'buka';
    document.querySelectorAll('.kp-body').forEach(function (el) {
        bootstrap.Collapse.getOrCreateInstance(el, { toggle: false })[buka ? 'show' : 'hide']();
    });
});
</script>
@endsection
