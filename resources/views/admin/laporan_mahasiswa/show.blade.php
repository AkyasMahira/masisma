@extends('layouts.app')

@section('title', 'Laporan ' . $lap->kode)
@section('page-title', 'Detail Laporan Mahasiswa')

@section('content')
@php
    [$kLbl, $kIk, $kC] = \App\Models\LaporanMahasiswa::KATEGORI[$lap->kategori] ?? [$lap->kategori, 'bi-flag', '#64748b'];
    $mhs = $lap->mahasiswa;
@endphp
<style>
    .lps-card { background: #fff; border-radius: 18px; box-shadow: 0 4px 14px rgba(15, 23, 42, .06); padding: 20px; margin-bottom: 16px; }
    .lps-head { display: flex; gap: 14px; align-items: center; border-radius: 18px; padding: 18px 20px; color: #fff; background: linear-gradient(135deg, {{ $kC }}, #1f2937); margin-bottom: 16px; }
    .lps-head .ik { width: 54px; height: 54px; border-radius: 16px; background: rgba(255, 255, 255, .18); display: flex; align-items: center; justify-content: center; font-size: 1.6rem; }
    .lps-isi { white-space: pre-line; font-size: .95rem; color: #1f2937; line-height: 1.6; }
    .lps-kv { display: grid; grid-template-columns: 130px 1fr; gap: 6px 10px; font-size: .88rem; }
    .lps-kv div:nth-child(odd) { color: #64748b; }
    .lps-rahasia { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 12px; padding: 10px 12px; font-size: .8rem; margin-bottom: 12px; }
</style>

<div class="container-fluid px-0">
    <a href="{{ route('admin.laporan_mahasiswa.index') }}" class="btn btn-light border mb-3"><i class="bi bi-arrow-left me-1"></i> Kembali</a>

    <div class="lps-head">
        <div class="ik"><i class="bi {{ $kIk }}"></i></div>
        <div>
            <div class="small opacity-75">{{ $lap->kode }} · {{ $lap->created_at->translatedFormat('l, d F Y H:i') }}</div>
            <h4 class="fw-bold mb-0">{{ $kLbl }}</h4>
        </div>
        <span class="ms-auto badge bg-{{ \App\Models\LaporanMahasiswa::STATUS[$lap->status][1] ?? 'secondary' }} {{ $lap->status === 'diproses' ? 'text-dark' : '' }} fs-6">{{ $lap->status_label }}</span>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="lps-card">
                <h6 class="fw-bold mb-3"><i class="bi bi-chat-square-text me-1"></i> Isi Laporan</h6>
                <div class="lps-isi">{{ $lap->isi }}</div>
                <hr>
                <div class="lps-kv">
                    <div>Ruangan</div><div>{{ optional($lap->ruangan)->nm_ruangan ?: '-' }}</div>
                    <div>Lokasi lain</div><div>{{ $lap->lokasi ?: '-' }}</div>
                    <div>Tgl kejadian</div><div>{{ $lap->tanggal_kejadian ? $lap->tanggal_kejadian->translatedFormat('d F Y') : '-' }}</div>
                    <div>Lampiran</div><div>@if($lap->lampiran_path)<a href="{{ route('laporan.lampiran', $lap->id) }}" target="_blank"><i class="bi bi-paperclip"></i> Buka lampiran</a>@else - @endif</div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.laporan_mahasiswa.update', $lap->id) }}" class="lps-card">
                @csrf @method('PUT')
                <h6 class="fw-bold mb-3"><i class="bi bi-clipboard2-check me-1"></i> Tindak Lanjut</h6>
                <label class="form-label small fw-semibold">Status</label>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach(\App\Models\LaporanMahasiswa::STATUS as $k => [$lbl, $bs])
                        <input type="radio" class="btn-check" name="status" id="st_{{ $k }}" value="{{ $k }}" {{ $lap->status === $k ? 'checked' : '' }}>
                        <label class="btn btn-outline-{{ $bs }}" for="st_{{ $k }}">{{ $lbl }}</label>
                    @endforeach
                </div>
                <label class="form-label small fw-semibold">Tanggapan untuk pelapor <span class="text-muted fw-normal">(dibaca mahasiswa di halaman Lapor ke Diklat)</span></label>
                <textarea name="tanggapan" rows="4" class="form-control mb-3" placeholder="mis. Terima kasih, laporan sedang kami tindak lanjuti bersama…">{{ old('tanggapan', $lap->tanggapan) }}</textarea>
                <label class="form-label small fw-semibold">Catatan internal Diklat <span class="text-muted fw-normal">(tidak dibaca pelapor)</span></label>
                <textarea name="catatan_internal" rows="3" class="form-control mb-3" placeholder="Langkah yang diambil, pihak yang dihubungi, hasil klarifikasi…">{{ old('catatan_internal', $lap->catatan_internal) }}</textarea>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-danger"><i class="bi bi-save me-1"></i> Simpan</button>
                    @if($lap->ditanggapi_at)<span class="small text-muted">Terakhir oleh {{ optional($lap->penangan)->name ?: '-' }}, {{ $lap->ditanggapi_at->translatedFormat('d M Y H:i') }}</span>@endif
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="lps-card">
                <h6 class="fw-bold mb-2"><i class="bi bi-person-vcard me-1"></i> Identitas Pelapor</h6>
                <div class="lps-rahasia"><i class="bi bi-lock-fill me-1"></i> Rahasia. Di sisi mahasiswa laporan tampil sebagai <b>Anonim</b>. Jangan sebutkan identitas pelapor kepada terlapor, karu, atau kampus.</div>
                <div class="lps-kv">
                    <div>Nama</div><div class="fw-bold">{{ optional($mhs)->nm_mahasiswa ?: optional($lap->pelapor)->name ?: '-' }}</div>
                    <div>Akun</div><div>{{ optional($lap->pelapor)->email ?: '-' }}</div>
                    <div>No. HP</div><div>{{ optional($mhs)->no_hp ?: '-' }}</div>
                    <div>Kampus</div><div>{{ optional($lap->mou)->nama_instansi ?: (optional($lap->mou)->nama_universitas ?: '-') }}</div>
                    <div>Prodi</div><div>{{ optional($mhs)->prodi ?: '-' }}</div>
                    <div>Periode</div><div>{{ $mhs && $mhs->tanggal_mulai ? \Carbon\Carbon::parse($mhs->tanggal_mulai)->translatedFormat('d M Y') . ' – ' . ($mhs->tanggal_berakhir ? \Carbon\Carbon::parse($mhs->tanggal_berakhir)->translatedFormat('d M Y') : '…') : '-' }}</div>
                    <div>Ruangan</div><div>{{ $mhs ? ($mhs->roomSequences->sortBy('start_date')->map(fn ($s) => optional($s->ruangan)->nm_ruangan)->filter()->unique()->implode(', ') ?: '-') : '-' }}</div>
                </div>
                @if($mhs)
                    <a href="{{ route('mahasiswa.show', $mhs->id) }}" class="btn btn-sm btn-outline-secondary mt-3"><i class="bi bi-box-arrow-up-right me-1"></i> Data mahasiswa</a>
                @endif
            </div>

            @if($lainDariPelapor->isNotEmpty())
                <div class="lps-card">
                    <h6 class="fw-bold mb-2"><i class="bi bi-collection me-1"></i> Laporan lain dari pelapor ini</h6>
                    @foreach($lainDariPelapor as $o)
                        <a href="{{ route('admin.laporan_mahasiswa.show', $o->id) }}" class="d-flex justify-content-between small py-1 border-bottom text-decoration-none">
                            <span><code>{{ $o->kode }}</code> {{ $o->kategori_label }}</span><span class="text-muted">{{ $o->created_at->translatedFormat('d M Y') }} · {{ $o->status_label }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.laporan_mahasiswa.destroy', $lap->id) }}" data-pesan="Hapus laporan {{ $lap->kode }} beserta lampirannya? Tindakan ini tidak dapat dibatalkan." onsubmit="return confirm(this.dataset.pesan)">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Hapus laporan</button>
            </form>
        </div>
    </div>
</div>
@endsection
