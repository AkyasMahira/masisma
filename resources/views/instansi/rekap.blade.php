@extends('layouts.app')

@section('title', 'Rekap & Laporan Peserta')

@section('content')
@include('instansi._gaya')

<div class="container-fluid py-3 ins-page">
    <div class="ins-hero">
        <div>
            <div class="ins-eyebrow"><i class="bi bi-clipboard2-data me-1"></i> Laporan</div>
            <h4>Rekap & Laporan Peserta</h4>
            <div class="ins-sub">{{ $mou->nama_instansi ?: $mou->nama_universitas }}</div>
        </div>
        <a href="{{ route('instansi.dashboard') }}" class="btn btn-light fw-semibold rounded-pill"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
    </div>

    @include('instansi._pengingat_mou')
    @if(session('error'))<div class="alert alert-danger alert-dismissible fade show rounded-4">{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif

    {{-- Statistik --}}
    @php
        $kartu = [
            ['Total Peserta',   $stat['total'],           'bi-people-fill',        '#fcf0f1', '#7c1316'],
            ['Selesai',         $stat['selesai'],         'bi-check2-circle',      '#dcfce7', '#15803d'],
            ['Berjalan',        $stat['berjalan'],        'bi-hourglass-split',    '#fef3c7', '#b45309'],
            ['Lulus Orientasi', $stat['lulus_orientasi'], 'bi-patch-check-fill',   '#e0f2fe', '#0369a1'],
            ['Rata-rata Nilai', $stat['rata_nilai'],      'bi-graph-up-arrow',     '#ede9fe', '#6d28d9'],
        ];
    @endphp
    <div class="row g-3 mb-3">
        @foreach($kartu as [$l, $n, $ic, $bg, $fg])
            <div class="col-6 col-md-4 col-xl">
                <div class="ins-stat">
                    <div class="ins-stat-ic" style="background:{{ $bg }};color:{{ $fg }};"><i class="bi {{ $ic }}"></i></div>
                    <div><div class="n">{{ $n }}</div><div class="l">{{ $l }}</div></div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Toolbar --}}
    <div class="ins-card mb-3">
        <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="ins-tabs">
                <a href="{{ route('instansi.rekap', ['q'=>request('q')]) }}" class="{{ $view==='semua'?'active':'' }}"><i class="bi bi-list-ul me-1"></i>Semua</a>
                <a href="{{ route('instansi.rekap', ['view'=>'prodi','q'=>request('q')]) }}" class="{{ $view==='prodi'?'active':'' }}"><i class="bi bi-mortarboard me-1"></i>Per Prodi</a>
                <a href="{{ route('instansi.rekap', ['view'=>'ruangan','q'=>request('q')]) }}" class="{{ $view==='ruangan'?'active':'' }}"><i class="bi bi-door-open me-1"></i>Per Ruangan</a>
                <a href="{{ route('instansi.rekap', ['view'=>'periode','q'=>request('q')]) }}" class="{{ $view==='periode'?'active':'' }}"><i class="bi bi-calendar-range me-1"></i>Per Periode</a>
            </div>
            <form method="GET" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="view" value="{{ $view }}">
                <div class="ins-search"><i class="bi bi-search"></i><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau prodi..."></div>
                <button class="ins-btn">Cari</button>
                @if(request('q'))<a href="{{ route('instansi.rekap', ['view'=>$view]) }}" class="btn btn-light border rounded-3" style="height:38px;">Reset</a>@endif
            </form>
            <div class="dropdown">
                <button type="button" class="ins-btn dropdown-toggle" style="background:#15803d;" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download me-1"></i> Unduh Penilaian{{ request('q') ? ' (hasil cari)' : '' }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:12px;">
                    <li><a class="dropdown-item py-2" href="{{ route('instansi.rekap.unduh_penilaian', array_filter(['q' => request('q'), 'format' => 'xlsx'])) }}"><i class="bi bi-file-earmark-excel text-success me-2"></i>Excel (.xlsx)</a></li>
                    <li><a class="dropdown-item py-2" href="{{ route('instansi.rekap.unduh_penilaian', array_filter(['q' => request('q'), 'format' => 'csv'])) }}"><i class="bi bi-filetype-csv text-primary me-2"></i>CSV (.csv)</a></li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Konten --}}
    @if($view === 'semua')
        <div class="ins-card">
            @include('instansi._rekap_table', ['list' => $pg->getCollection(), 'mulai' => $pg->firstItem() ?: 1])
            @if($pg->hasPages())
                <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted">Menampilkan {{ $pg->firstItem() }}–{{ $pg->lastItem() }} dari {{ $pg->total() }} peserta</span>
                    {{ $pg->links() }}
                </div>
            @endif
        </div>
    @else
        @forelse($grouped as $judul => $list)
            <div class="ins-card mb-3">
                <div class="ins-grp">
                    <span>
                        @if($view==='prodi')<i class="bi bi-mortarboard me-1"></i>@elseif($view==='ruangan')<i class="bi bi-door-open me-1"></i>@else<i class="bi bi-calendar-range me-1"></i>@endif
                        {{ $judul }}
                    </span>
                    <span class="ins-pill" style="background:#fff;border:1px solid #f3c9cb;color:#7c1316;">{{ count($list) }} peserta</span>
                </div>
                @include('instansi._rekap_table', ['list' => $list->values(), 'mulai' => 1])
            </div>
        @empty
            <div class="ins-card p-5 text-center text-muted"><i class="bi bi-inbox fs-3 d-block mb-2"></i>Belum ada peserta.</div>
        @endforelse
    @endif
</div>
@endsection
