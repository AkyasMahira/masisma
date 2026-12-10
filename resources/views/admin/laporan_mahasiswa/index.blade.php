@extends('layouts.app')

@section('title', 'Laporan Mahasiswa')
@section('page-title', 'Laporan Mahasiswa')

@section('content')
@php
    $K = \App\Models\LaporanMahasiswa::KATEGORI;
    $S = \App\Models\LaporanMahasiswa::STATUS;
@endphp
<style>
    .lpa-head { border-radius: 20px; padding: 22px 24px; color: #fff; background: linear-gradient(135deg, #7c1316, #be123c); margin-bottom: 18px; display: flex; flex-wrap: wrap; align-items: center; gap: 14px; }
    .lpa-head h4 { font-weight: 800; margin: 0; }
    .lpa-stat { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 18px; }
    .lpa-stat a { background: #fff; border-radius: 16px; padding: 14px 16px; text-decoration: none; color: #1f2937; box-shadow: 0 4px 14px rgba(15, 23, 42, .06); border-left: 5px solid var(--c); display: flex; align-items: center; gap: 12px; transition: transform .2s; }
    .lpa-stat a:hover { transform: translateY(-2px); }
    .lpa-stat a.on { outline: 2px solid var(--c); }
    .lpa-stat i { font-size: 1.5rem; color: var(--c); }
    .lpa-stat b { font-size: 1.5rem; display: block; line-height: 1; }
    .lpa-kat { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .lpa-kat a { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 5px 12px; font-size: .8rem; font-weight: 600; text-decoration: none; border: 1.5px solid var(--c); color: var(--c); background: #fff; }
    .lpa-kat a.on, .lpa-kat a:hover { background: var(--c); color: #fff; }
    .lpa-row { background: #fff; border-radius: 16px; padding: 14px 16px; margin-bottom: 10px; box-shadow: 0 3px 10px rgba(15, 23, 42, .05); border-left: 5px solid var(--c); display: flex; gap: 14px; align-items: flex-start; text-decoration: none; color: inherit; transition: box-shadow .2s, transform .2s; }
    .lpa-row:hover { box-shadow: 0 10px 22px -10px rgba(15, 23, 42, .25); transform: translateX(3px); color: inherit; }
    .lpa-ikon { width: 44px; height: 44px; flex: 0 0 44px; border-radius: 12px; background: var(--c); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .lpa-isi { color: #475569; font-size: .86rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .lpa-baru { animation: lpaKedip 1.6s ease-in-out infinite; }
    @keyframes lpaKedip { 50% { box-shadow: 0 0 0 4px rgba(220, 38, 38, .15); } }
</style>

<div class="container-fluid px-0">
    <div class="lpa-head">
        <div style="font-size:2rem"><i class="bi bi-shield-lock-fill"></i></div>
        <div>
            <h4>Laporan Mahasiswa (Rahasia)</h4>
            <div class="small opacity-75">Laporan dari tombol <b>Lapor</b> mahasiswa. Identitas pelapor hanya terlihat di halaman ini — jangan diteruskan ke pihak lain tanpa persetujuan.</div>
        </div>
    </div>

    <div class="lpa-stat">
        <a href="{{ route('admin.laporan_mahasiswa.index', request()->except('status', 'page')) }}" class="{{ !request('status') ? 'on' : '' }}" style="--c:#475569"><i class="bi bi-inbox-fill"></i><span><b>{{ $hitung->sum() }}</b>Semua</span></a>
        @foreach($S as $k => [$lbl, $bs])
            @php $c = ['danger' => '#dc2626', 'warning' => '#d97706', 'success' => '#16a34a'][$bs]; @endphp
            <a href="{{ route('admin.laporan_mahasiswa.index', array_merge(request()->except('page'), ['status' => $k])) }}" class="{{ request('status') === $k ? 'on' : '' }}" style="--c:{{ $c }}">
                <i class="bi {{ ['baru' => 'bi-bell-fill', 'diproses' => 'bi-arrow-repeat', 'selesai' => 'bi-check-circle-fill'][$k] }}"></i><span><b>{{ $hitung[$k] ?? 0 }}</b>{{ $lbl }}</span>
            </a>
        @endforeach
    </div>

    <div class="lpa-kat">
        <a href="{{ route('admin.laporan_mahasiswa.index', request()->except('kategori', 'page')) }}" class="{{ !request('kategori') ? 'on' : '' }}" style="--c:#475569">Semua kategori</a>
        @foreach($K as $k => [$lbl, $ik, $c])
            <a href="{{ route('admin.laporan_mahasiswa.index', array_merge(request()->except('page'), ['kategori' => $k])) }}" class="{{ request('kategori') === $k ? 'on' : '' }}" style="--c:{{ $c }}"><i class="bi {{ $ik }}"></i> {{ $lbl }} <span class="opacity-75">({{ $perKategori[$k] ?? 0 }})</span></a>
        @endforeach
    </div>

    <form method="GET" class="mb-3 d-flex gap-2">
        @foreach(request()->only('status', 'kategori') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode, isi laporan, nama pelapor…">
        <button class="btn btn-dark px-3"><i class="bi bi-search"></i></button>
    </form>

    @forelse($laporan as $l)
        @php [$kLbl, $kIk, $kC] = $K[$l->kategori] ?? [$l->kategori, 'bi-flag', '#64748b']; @endphp
        <a href="{{ route('admin.laporan_mahasiswa.show', $l->id) }}" class="lpa-row {{ $l->status === 'baru' ? 'lpa-baru' : '' }}" style="--c:{{ $kC }}">
            <div class="lpa-ikon"><i class="bi {{ $kIk }}"></i></div>
            <div class="flex-grow-1" style="min-width:0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="fw-bold" style="color:{{ $kC }}">{{ $kLbl }}</span>
                    <span class="badge bg-{{ $S[$l->status][1] ?? 'secondary' }} {{ $l->status === 'diproses' ? 'text-dark' : '' }}">{{ $l->status_label }}</span>
                    <code class="small">{{ $l->kode }}</code>
                    <span class="ms-auto small text-muted">{{ $l->created_at->translatedFormat('d M Y H:i') }}</span>
                </div>
                <div class="lpa-isi">{{ $l->isi }}</div>
                <div class="small text-muted mt-1">
                    <i class="bi bi-person-fill me-1"></i><b>{{ optional($l->mahasiswa)->nm_mahasiswa ?: optional($l->pelapor)->name }}</b>
                    @if($l->mou) · {{ $l->mou->nama_instansi ?: $l->mou->nama_universitas }} @endif
                    @if($l->ruangan) · <i class="bi bi-hospital"></i> {{ $l->ruangan->nm_ruangan }} @endif
                    @if($l->lampiran_path) · <i class="bi bi-paperclip"></i> lampiran @endif
                </div>
            </div>
        </a>
    @empty
        <div class="text-center text-muted bg-white rounded-4 p-5"><i class="bi bi-shield-check fs-1 text-success"></i><div class="mt-2">Tidak ada laporan.</div></div>
    @endforelse

    <div class="mt-3">{{ $laporan->links() }}</div>
</div>
@endsection
