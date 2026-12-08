@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="nt-wrap">
    <div class="nt-head">
        <div class="nt-ikon"><i class="bi bi-bell"></i></div>
        <div class="flex-grow-1">
            <h1>Notifikasi</h1>
            <p>{{ $jumlahBelum > 0 ? $jumlahBelum . ' belum dibaca' : 'Semua sudah dibaca' }}</p>
        </div>
        @if ($jumlahBelum > 0)
            <form method="POST" action="{{ route('notifikasi.baca_semua') }}">
                @csrf
                <button class="btn btn-sm nt-btn"><i class="bi bi-check2-all me-1"></i> Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2 small"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</div>
    @endif

    <div class="nt-tab">
        <a href="{{ route('notifikasi.index') }}" class="{{ $filter === 'semua' ? 'aktif' : '' }}">Semua</a>
        <a href="{{ route('notifikasi.index', ['filter' => 'belum']) }}" class="{{ $filter === 'belum' ? 'aktif' : '' }}">Belum dibaca @if($jumlahBelum)<span>{{ $jumlahBelum }}</span>@endif</a>
    </div>

    <div class="nt-kartu">
        @forelse ($notif as $n)
            <a href="{{ route('notifikasi.buka', $n->id) }}" class="nt-item {{ $n->dibaca_at ? '' : 'baru' }}">
                <span class="nt-i"><i class="bi {{ preg_match('/^bi-[a-z0-9-]+$/', (string) $n->ikon) ? $n->ikon : 'bi-bell' }}"></i></span>
                <span class="nt-isi">
                    <b>{{ $n->judul }}</b>
                    @if ($n->pesan)<span class="nt-pesan">{{ $n->pesan }}</span>@endif
                    <small title="{{ $n->created_at->translatedFormat('d M Y H:i') }}">{{ $n->created_at->diffForHumans() }}</small>
                </span>
                <i class="bi bi-chevron-right nt-panah"></i>
            </a>
        @empty
            <div class="nt-kosong"><i class="bi bi-bell-slash"></i><div>{{ $filter === 'belum' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.' }}</div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $notif->links() }}</div>
</div>
@endsection

@push('styles')
<style>
    .nt-wrap { max-width: 820px; margin: 0 auto 24px; }
    .nt-head { display: flex; gap: 14px; align-items: center; margin-bottom: 16px; flex-wrap: wrap; }
    .nt-head h1 { font-size: 1.3rem; font-weight: 700; margin: 0; }
    .nt-head p { margin: 2px 0 0; color: #777; font-size: .88rem; }
    .nt-ikon { width: 48px; height: 48px; border-radius: 12px; background: #fcf0f1; color: #7c1316; display: grid; place-items: center; font-size: 1.4rem; }
    .nt-btn { background: #7c1316; color: #fff; border-radius: 10px; font-weight: 600; }
    .nt-btn:hover { background: #a3191d; color: #fff; }
    .nt-tab { display: flex; gap: 6px; margin-bottom: 12px; }
    .nt-tab a { padding: 6px 14px; border-radius: 999px; background: #fff; border: 1px solid #f1dede; color: #7a5556; text-decoration: none; font-size: .84rem; font-weight: 600; }
    .nt-tab a.aktif { background: #7c1316; border-color: #7c1316; color: #fff; }
    .nt-tab a span { background: #dc2626; color: #fff; border-radius: 999px; padding: 0 6px; font-size: .7rem; margin-left: 4px; }
    .nt-kartu { background: #fff; border: 1px solid #f1e4e4; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 24px rgba(124, 19, 22, .06); }
    .nt-item { display: flex; gap: 12px; align-items: center; padding: 14px 16px; border-bottom: 1px solid #f7efef; text-decoration: none; color: #3b1a1b; }
    .nt-item:last-child { border-bottom: 0; }
    .nt-item:hover { background: #fcf6f6; color: #3b1a1b; }
    .nt-item.baru { background: #fff8f0; }
    .nt-i { width: 40px; height: 40px; flex: 0 0 40px; border-radius: 12px; background: #fcf0f1; color: #7c1316; display: grid; place-items: center; font-size: 1.1rem; }
    .nt-item.baru .nt-i { background: #7c1316; color: #fff; }
    .nt-isi { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .nt-isi b { font-size: .9rem; }
    .nt-item.baru .nt-isi b::after { content: ''; display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #dc2626; margin-left: 6px; vertical-align: middle; }
    .nt-pesan { font-size: .82rem; color: #6f5a5b; }
    .nt-isi small { color: #a99; font-size: .72rem; margin-top: 2px; }
    .nt-panah { color: #d4c2c3; }
    .nt-kosong { padding: 48px 16px; text-align: center; color: #a08a8b; }
    .nt-kosong i { font-size: 2rem; }
</style>
@endpush
