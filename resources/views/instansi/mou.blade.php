@extends('layouts.app')

@section('title', 'MoU / PKS Instansi')

@section('content')
@include('instansi._gaya')
@php
    $pg = \App\Support\PengingatMou::untuk($mou);
    $warnaLevel = ['habis' => '#b91c1c', 'segera' => '#c2410c', 'dekat' => '#a16207', 'aman' => '#15803d'];
    $labelLevel = ['habis' => 'Sudah Berakhir', 'segera' => 'Segera Berakhir', 'dekat' => 'Mendekati Akhir', 'aman' => 'Aktif'];
    $warna = $pg ? $warnaLevel[$pg['level']] : '#64748b';
@endphp

<div class="container-fluid py-3 ins-page">
    <div class="ins-hero">
        <div>
            <div class="ins-eyebrow"><i class="bi bi-file-earmark-text me-1"></i> Kerja Sama</div>
            <h4>MoU / PKS Instansi</h4>
            <div class="ins-sub">{{ $mou->nama_instansi ?: $mou->nama_universitas }}</div>
        </div>
        <a href="{{ route('instansi.dashboard') }}" class="btn btn-light fw-semibold rounded-pill"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
    </div>

    @include('instansi._pengingat_mou')
    @include('instansi._perpanjangan_mou')

    <div class="row g-3">
        {{-- Masa berlaku --}}
        <div class="col-lg-5">
            <div class="ins-card h-100 p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="ins-card-title mb-0"><i class="bi bi-hourglass-split"></i> Masa Berlaku</div>
                    @if($pg)
                        <span class="ins-pill" style="background:{{ $warna }}1a;color:{{ $warna }};">{{ $labelLevel[$pg['level']] }}</span>
                    @endif
                </div>
                @if($pg)
                    <div class="text-center my-3">
                        @if($pg['level'] === 'habis')
                            <div class="display-6 fw-bold" style="color:{{ $warna }};">{{ $pg['lewat'] }}</div>
                            <div class="text-muted small text-uppercase fw-semibold">hari lewat masa berlaku</div>
                        @else
                            <div class="display-6 fw-bold" style="color:{{ $warna }};">{{ $pg['sisa'] }}</div>
                            <div class="text-muted small text-uppercase fw-semibold">hari tersisa</div>
                        @endif
                    </div>
                    @if($pg['persen'] !== null)
                        <div class="progress mb-2" style="height:10px;border-radius:10px;background:#f1f5f9;">
                            <div class="progress-bar" style="width:{{ $pg['persen'] }}%;background:{{ $warna }};"></div>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between small text-muted">
                        <span><i class="bi bi-play-circle me-1"></i>{{ optional($pg['mulai'])->translatedFormat('d M Y') ?? '-' }}</span>
                        <span><i class="bi bi-stop-circle me-1"></i>{{ $pg['akhir']->translatedFormat('d M Y') }}</span>
                    </div>
                @else
                    <div class="text-muted small">Tanggal berlaku MoU belum diisi. Hubungi Tim Diklat RSUD.</div>
                @endif

                <hr class="my-4">
                <div class="ins-card-title"><i class="bi bi-bell"></i> Pengingat</div>
                <ul class="small text-muted ps-3 mb-0">
                    <li>Peringatan muncul otomatis <b>90 hari</b> sebelum MoU berakhir, dan menjadi mendesak <b>30 hari</b> sebelumnya.</li>
                    <li>Setelah MoU berakhir, booking ruangan dan pendaftaran mahasiswa baru tidak dapat diproses.</li>
                    <li>Perpanjangan diajukan lewat tombol <b>Ajukan Perpanjangan</b> di halaman ini, lalu dikonfirmasi ke Tim Diklat lewat WhatsApp.</li>
                </ul>
            </div>
        </div>

        {{-- Rincian --}}
        <div class="col-lg-7">
            <div class="ins-card p-4 mb-3">
                <div class="ins-card-title"><i class="bi bi-info-circle"></i> Rincian Kerja Sama</div>
                <div class="row g-3 small">
                    <div class="col-sm-6"><div class="ins-field"><span>No. PKS RSUD</span><b>{{ $mou->no_pks ?: '-' }}</b></div></div>
                    <div class="col-sm-6"><div class="ins-field"><span>No. PKS Instansi</span><b>{{ $mou->no_pks_instansi ?: '-' }}</b></div></div>
                    <div class="col-sm-6"><div class="ins-field"><span>Jenis Instansi</span><b>{{ $mou->jenis_instansi === 'lainnya' ? ($mou->jenis_instansi_lainnya ?: 'Lainnya') : ($mou->jenis_instansi ? ucwords(str_replace('_', ' ', $mou->jenis_instansi)) : '-') }}</b></div></div>
                    <div class="col-sm-6"><div class="ins-field"><span>PIC Instansi</span><b>{{ $mou->nama_pic_instansi ?: '-' }}</b>@if($mou->nomor_kontak_pic)<small class="text-muted">{{ $mou->nomor_kontak_pic }}</small>@endif</div></div>
                    <div class="col-12"><div class="ins-field"><span>Alamat</span><b>{{ $mou->alamat_instansi ?: '-' }}</b></div></div>
                    @if($mou->rencana_kerja_sama)
                        <div class="col-12"><div class="ins-field"><span>Ruang Lingkup Kerja Sama</span><b style="font-weight:500;white-space:pre-line;">{{ $mou->rencana_kerja_sama }}</b></div></div>
                    @endif
                    @if($mou->keterangan)
                        <div class="col-12"><div class="ins-field"><span>Keterangan</span><b style="font-weight:500;white-space:pre-line;">{{ $mou->keterangan }}</b></div></div>
                    @endif
                </div>
            </div>

            <div class="ins-card p-4">
                <div class="ins-card-title"><i class="bi bi-folder2-open"></i> Dokumen MoU</div>
                @forelse($dokumen as $d)
                    <a href="{{ $d['url'] }}" target="_blank" rel="noopener" class="ins-doc">
                        <span class="ins-doc-ic"><i class="bi {{ $d['ikon'] }}"></i></span>
                        <span class="flex-grow-1">
                            <span class="d-block fw-semibold text-dark">{{ $d['label'] }}</span>
                            <span class="small text-muted text-uppercase">{{ $d['ext'] }}</span>
                        </span>
                        <i class="bi bi-box-arrow-up-right text-muted"></i>
                    </a>
                @empty
                    <div class="text-center text-muted py-4 small"><i class="bi bi-folder-x fs-3 d-block mb-2"></i>Belum ada dokumen MoU yang diunggah. Hubungi Tim Diklat RSUD untuk salinan dokumen.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
