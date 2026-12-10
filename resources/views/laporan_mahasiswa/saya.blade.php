@extends('layouts.app')

@section('title', 'Lapor ke Diklat')
@section('page-title', 'Lapor ke Diklat')

@section('content')
<style>
    .lpx-hero { position: relative; overflow: hidden; border-radius: 22px; padding: 28px; color: #fff; background: linear-gradient(135deg, #7c1316 0%, #be123c 55%, #f43f5e 100%); box-shadow: 0 18px 36px -14px rgba(190, 18, 60, .55); margin-bottom: 22px; }
    .lpx-hero::after { content: ""; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255, 255, 255, .08); }
    .lpx-hero h3 { font-weight: 800; margin-bottom: 6px; }
    .lpx-hero p { opacity: .9; max-width: 640px; margin-bottom: 18px; }
    .lpx-btn { background: #fff; color: #be123c; border: 0; border-radius: 14px; padding: 12px 22px; font-weight: 700; box-shadow: 0 10px 20px -8px rgba(0, 0, 0, .35); transition: transform .2s; }
    .lpx-btn:hover { transform: translateY(-2px); color: #9f1239; }
    .lpx-janji { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 24px; }
    .lpx-janji div { background: #fff; border-radius: 16px; padding: 16px; display: flex; gap: 12px; align-items: flex-start; box-shadow: 0 4px 14px rgba(15, 23, 42, .06); font-size: .85rem; color: #475569; }
    .lpx-janji i { width: 40px; height: 40px; flex: 0 0 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.1rem; }
    .lpx-janji b { display: block; color: #1f2937; font-size: .92rem; }
    .lpx-kartu { background: #fff; border-radius: 18px; padding: 18px 20px; margin-bottom: 14px; box-shadow: 0 4px 14px rgba(15, 23, 42, .06); border-left: 5px solid var(--c, #94a3b8); }
    .lpx-anon { display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; color: #475569; border-radius: 999px; padding: 3px 10px; font-size: .75rem; font-weight: 600; }
    .lpx-kat { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; color: var(--c); }
    .lpx-isi { white-space: pre-line; color: #334155; font-size: .92rem; margin: 10px 0; }
    .lpx-tanggapan { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 10px 14px; font-size: .88rem; color: #14532d; }
    .lpx-langkah { display: flex; gap: 6px; align-items: center; font-size: .75rem; color: #94a3b8; margin-top: 10px; flex-wrap: wrap; }
    .lpx-langkah span { display: inline-flex; align-items: center; gap: 4px; }
    .lpx-langkah span.on { color: #16a34a; font-weight: 700; }
    .lpx-kosong { text-align: center; padding: 40px 20px; color: #64748b; background: #fff; border-radius: 18px; }
</style>

<div class="container-fluid px-0">
    <div class="lpx-hero">
        <h3><i class="bi bi-shield-lock-fill me-2"></i>Lapor ke Tim Diklat</h3>
        <p>Mengalami atau melihat hal yang tidak sesuai selama praktik — pelecehan, perundungan, kekerasan, teman bolos/titip absen, pungutan, atau masalah keselamatan? Laporkan di sini. Jangan takut, laporan Anda dijaga kerahasiaannya.</p>
        <button type="button" class="lpx-btn" data-bs-toggle="modal" data-bs-target="#modalLaporDiklat"><i class="bi bi-plus-circle-fill me-1"></i> Buat Laporan</button>
    </div>

    <div class="lpx-janji">
        <div><i class="bi bi-incognito" style="background:#7c3aed"></i><span><b>Tanpa menulis nama</b>Laporan tampil sebagai Anonim.</span></div>
        <div><i class="bi bi-eye-slash-fill" style="background:#0891b2"></i><span><b>Tidak diteruskan</b>Karu, kampus, & teman tidak menerima laporan ini.</span></div>
        <div><i class="bi bi-person-badge-fill" style="background:#16a34a"></i><span><b>Dibaca Tim Diklat</b>Ditelusuri & ditindaklanjuti secara rahasia.</span></div>
        <div><i class="bi bi-chat-heart-fill" style="background:#ea580c"></i><span><b>Dapat balasan</b>Pantau status & tanggapan di halaman ini.</span></div>
    </div>

    <h5 class="fw-bold mb-3">Laporan Saya <span class="text-muted fw-normal fs-6">({{ $laporan->count() }})</span></h5>

    @forelse($laporan as $l)
        @php [$kLbl, $kIk, $kWarna] = \App\Models\LaporanMahasiswa::KATEGORI[$l->kategori] ?? [$l->kategori, 'bi-flag', '#64748b']; @endphp
        <div class="lpx-kartu" style="--c: {{ $kWarna }}">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="lpx-kat"><i class="bi {{ $kIk }}"></i> {{ $kLbl }}</span>
                <span class="lpx-anon"><i class="bi bi-incognito"></i> Anonim</span>
                <span class="badge bg-{{ \App\Models\LaporanMahasiswa::STATUS[$l->status][1] ?? 'secondary' }} {{ $l->status === 'diproses' ? 'text-dark' : '' }}">{{ $l->status_label }}</span>
                <span class="ms-auto small text-muted"><code>{{ $l->kode }}</code> · {{ $l->created_at->translatedFormat('d M Y H:i') }}</span>
            </div>
            <div class="lpx-isi">{{ $l->isi }}</div>
            <div class="small text-muted">
                @if($l->ruangan)<span class="me-3"><i class="bi bi-hospital me-1"></i>{{ $l->ruangan->nm_ruangan }}</span>@endif
                @if($l->lokasi)<span class="me-3"><i class="bi bi-geo-alt me-1"></i>{{ $l->lokasi }}</span>@endif
                @if($l->tanggal_kejadian)<span class="me-3"><i class="bi bi-calendar-event me-1"></i>{{ $l->tanggal_kejadian->translatedFormat('d M Y') }}</span>@endif
                @if($l->lampiran_path)<a href="{{ route('laporan.lampiran', $l->id) }}" target="_blank"><i class="bi bi-paperclip"></i> Lampiran</a>@endif
            </div>
            @if($l->tanggapan)
                <div class="lpx-tanggapan mt-2"><b><i class="bi bi-reply-fill me-1"></i>Tanggapan Tim Diklat</b> <span class="text-muted small">{{ optional($l->ditanggapi_at)->translatedFormat('d M Y H:i') }}</span><div style="white-space:pre-line">{{ $l->tanggapan }}</div></div>
            @endif
            <div class="lpx-langkah">
                <span class="on"><i class="bi bi-check-circle-fill"></i> Terkirim</span> <i class="bi bi-chevron-right"></i>
                <span class="{{ in_array($l->status, ['diproses', 'selesai']) ? 'on' : '' }}"><i class="bi bi-{{ in_array($l->status, ['diproses', 'selesai']) ? 'check-circle-fill' : 'circle' }}"></i> Ditindaklanjuti</span> <i class="bi bi-chevron-right"></i>
                <span class="{{ $l->status === 'selesai' ? 'on' : '' }}"><i class="bi bi-{{ $l->status === 'selesai' ? 'check-circle-fill' : 'circle' }}"></i> Selesai</span>
            </div>
        </div>
    @empty
        <div class="lpx-kosong">
            <i class="bi bi-shield-check" style="font-size:2.6rem;color:#16a34a"></i>
            <div class="fw-bold mt-2">Belum ada laporan</div>
            <div class="small">Semoga praktik Anda berjalan baik. Bila ada yang tidak sesuai, tekan tombol <b>Lapor</b> kapan saja.</div>
        </div>
    @endforelse
</div>
@endsection
