@extends('layouts.app')

@section('title', 'Perpanjangan MoU')

@section('content')
@php
    $tab = ['menunggu' => 'Menunggu ACC', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan', 'semua' => 'Semua'];
    $berkas = fn ($path) => $path ? asset('storage/' . ltrim($path, '/')) : null;
@endphp
<style>
    .pm-wrap { --mr:#7c1316; --mr2:#a3191d; --mr-s:#fcf0f1; --line:#eef2f6; }
    .pm-head { background:#fff; border-radius:14px; padding:1.25rem 1.5rem; border-left:5px solid var(--mr); box-shadow:0 4px 20px rgba(0,0,0,.03); margin-bottom:1.25rem; }
    .pm-tabs { display:inline-flex; flex-wrap:wrap; gap:4px; background:#f1f5f9; padding:4px; border-radius:12px; }
    .pm-tabs a { padding:7px 14px; border-radius:9px; font-weight:700; font-size:.8rem; color:#64748b; text-decoration:none; }
    .pm-tabs a.active { background:#fff; color:var(--mr); box-shadow:0 2px 8px rgba(15,23,42,.08); }
    .pm-tabs .c { background:#e2e8f0; color:#334155; border-radius:20px; padding:0 7px; font-size:.7rem; margin-left:4px; }
    .pm-tabs a.active .c { background:var(--mr); color:#fff; }
    .pm-card { background:#fff; border:1px solid var(--line); border-radius:16px; box-shadow:0 6px 20px -14px rgba(15,23,42,.18); padding:18px 20px; margin-bottom:14px; }
    .pm-card.menunggu { border-left:5px solid #eab308; }
    .pm-pill { display:inline-flex; align-items:center; gap:4px; padding:4px 11px; border-radius:30px; font-size:.72rem; font-weight:700; white-space:nowrap; }
    .pm-box { background:#f8fafc; border:1px solid var(--line); border-radius:12px; padding:10px 14px; height:100%; }
    .pm-box .k { font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:800; }
    .pm-box .v { font-weight:700; color:#0f172a; font-size:.88rem; }
    .pm-arrow { color:#94a3b8; }
    .pm-doc { display:inline-flex; align-items:center; gap:6px; border:1px solid var(--line); border-radius:10px; padding:6px 10px; font-size:.78rem; font-weight:700; color:#334155; text-decoration:none; background:#fff; }
    .pm-doc:hover { border-color:var(--mr); color:var(--mr); }
    .pm-btn { border:none; border-radius:10px; font-weight:700; font-size:.82rem; padding:8px 14px; display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
    .pm-acc { background:#15803d; color:#fff; } .pm-acc:hover { background:#166534; color:#fff; }
    .pm-tolak { background:#fff; color:#b91c1c; border:1px solid #fecaca; } .pm-tolak:hover { background:#fef2f2; }
    .pm-wa { background:#16a34a; color:#fff; } .pm-wa:hover { background:#15803d; color:#fff; }
    .pm-wa.outline { background:#fff; color:#15803d; border:1px solid #bbf7d0; } .pm-wa.outline:hover { background:#f0fdf4; }
</style>

<div class="container-fluid py-3 pm-wrap">
    <div class="pm-head d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-arrow-repeat me-2"></i>Pengajuan Perpanjangan MoU</h4>
            <div class="small text-muted">Diajukan instansi dari akun Sindikat. Cek data & berkas, ACC, lalu kabari PIC instansi lewat WhatsApp.</div>
        </div>
        <a href="{{ route('mou.index') }}" class="btn btn-light fw-semibold rounded-pill"><i class="bi bi-arrow-left me-1"></i> Data MOU</a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="pm-tabs">
            @foreach($tab as $k => $l)
                <a href="{{ route('mou.perpanjangan.index', array_filter(['status' => $k, 'search' => request('search')])) }}" class="{{ $status === $k ? 'active' : '' }}">
                    {{ $l }}@if($k !== 'semua')<span class="c">{{ $jumlah[$k] ?? 0 }}</span>@endif
                </a>
            @endforeach
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="min-width:220px;border-radius:10px;" placeholder="Cari nama instansi...">
            <button class="btn btn-sm fw-bold text-white" style="background:#7c1316;border-radius:10px;">Cari</button>
        </form>
    </div>

    @forelse($daftar as $p)
        @php [$lbl, $fg, $bg] = $p->labelStatus(); $waPic = $p->linkWaKePic(); @endphp
        <div class="pm-card {{ $p->menunggu() ? 'menunggu' : '' }}" id="pmou-{{ $p->id }}">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div>
                    <div class="fw-bold text-dark" style="font-size:1.02rem;">{{ $p->namaInstansi() }}</div>
                    <div class="small text-muted">{{ $p->kode() }} · diajukan {{ $p->created_at->translatedFormat('d M Y H:i') }}@if($p->pengaju) oleh {{ $p->pengaju->email }}@endif</div>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-start">
                    @if($p->menunggu())
                        @if($p->wa_dikonfirmasi_at)
                            <span class="pm-pill" style="background:#dcfce7;color:#15803d;"><i class="bi bi-whatsapp"></i> Instansi sudah WA {{ $p->wa_dikonfirmasi_at->translatedFormat('d M H:i') }}</span>
                        @else
                            <span class="pm-pill" style="background:#fee2e2;color:#b91c1c;"><i class="bi bi-whatsapp"></i> Belum konfirmasi WA</span>
                        @endif
                    @endif
                    <span class="pm-pill" style="background:{{ $bg }};color:{{ $fg }};">{{ $lbl }}</span>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <div class="pm-box"><div class="k">Masa berlaku lama</div>
                        <div class="v">{{ optional($p->tanggal_masuk_lama)->format('d/m/Y') ?? '-' }} – {{ optional($p->tanggal_keluar_lama)->format('d/m/Y') ?? '-' }}</div></div>
                </div>
                <div class="col-md-4">
                    <div class="pm-box" style="background:#fffbeb;border-color:#fde68a;"><div class="k">Usulan instansi</div>
                        <div class="v">{{ $p->tanggal_mulai_usul->format('d/m/Y') }} – {{ $p->tanggal_berakhir_usul->format('d/m/Y') }}</div>
                        <div class="small text-muted">{{ round($p->tanggal_mulai_usul->diffInMonths($p->tanggal_berakhir_usul->copy()->addDay()) / 12, 1) }} tahun</div></div>
                </div>
                <div class="col-md-4">
                    <div class="pm-box"><div class="k">PIC instansi</div>
                        <div class="v">{{ $p->nama_pic ?: '-' }}</div>
                        <div class="small text-muted">{{ $p->kontak_pic ?: '-' }}</div></div>
                </div>
            </div>

            @php
                $m = $p->mou;
                $isian = [
                    ['Nama Instansi', $p->nama_instansi, $m ? ($m->nama_instansi ?: $m->nama_universitas) : null, 'bi-building'],
                    ['Jenis Instansi', $p->labelJenis(), $m ? ($m->jenis_instansi === 'Lainnya' ? ($m->jenis_instansi_lainnya ?: 'Lainnya') : $m->jenis_instansi) : null, 'bi-buildings'],
                    ['Alamat Instansi', $p->alamat_instansi, optional($m)->alamat_instansi, 'bi-geo-alt'],
                    ['Nomor PKS (RSUD)', $p->no_pks_usul, optional($m)->no_pks, 'bi-hash'],
                    ['Nomor PKS (Instansi)', $p->no_pks_instansi, optional($m)->no_pks_instansi, 'bi-card-text'],
                    ['Rencana Kerja Sama', $p->rencana_kerja_sama, optional($m)->rencana_kerja_sama, 'bi-clipboard-data'],
                    ['Catatan Tambahan', $p->catatan, null, 'bi-pencil-square'],
                ];
            @endphp
            <div class="row g-2 mb-3">
                @foreach($isian as [$label, $nilai, $lama, $ikon])
                    @php $berubah = $p->menunggu() && filled($nilai) && $lama !== null && trim((string) $nilai) !== trim((string) $lama); @endphp
                    <div class="{{ in_array($label, ['Rencana Kerja Sama', 'Catatan Tambahan', 'Alamat Instansi']) ? 'col-12' : 'col-md-6' }}">
                        <div class="pm-box">
                            <div class="k"><i class="bi {{ $ikon }} me-1"></i>{{ $label }}
                                @if($berubah)<span class="pm-pill ms-1" style="background:#e0f2fe;color:#0369a1;padding:1px 8px;font-size:.62rem;">berubah</span>@endif
                            </div>
                            <div class="v" style="font-weight:600;white-space:pre-line;">{{ filled($nilai) ? $nilai : '-' }}</div>
                            @if($berubah && filled($lama))<div class="small text-muted">Sebelumnya: {{ \Illuminate\Support\Str::limit($lama, 120) }}</div>@endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($p->berkas() as [$label, $path, $ikon])
                    <a class="pm-doc" href="{{ $berkas($path) }}" target="_blank" rel="noopener"><i class="bi {{ $ikon }} text-danger"></i> {{ $label }}</a>
                @endforeach
                @if($p->mou)<a class="pm-doc" href="{{ route('mou.edit', $p->mou_id) }}"><i class="bi bi-pencil-square"></i> Data MoU</a>@endif
            </div>

            @if($p->status === \App\Models\MouPerpanjangan::DISETUJUI || $p->status === \App\Models\MouPerpanjangan::DITOLAK)
                <div class="small p-2 px-3 mb-3" style="background:{{ $bg }};border-radius:10px;color:#0f172a;">
                    <b>{{ $lbl }}</b> oleh {{ optional($p->pemroses)->name ?? '-' }} · {{ optional($p->diproses_at)->translatedFormat('d M Y H:i') }}
                    @if($p->status === \App\Models\MouPerpanjangan::DISETUJUI)
                        <br>Masa berlaku baru: <b>{{ $p->tanggal_mulai_disetujui->format('d/m/Y') }} – {{ $p->tanggal_berakhir_disetujui->format('d/m/Y') }}</b>@if($p->no_pks) · No. PKS: {{ $p->no_pks }}@endif
                    @endif
                    @if($p->catatan_diklat)<div style="white-space:pre-line;">Catatan: {{ $p->catatan_diklat }}</div>@endif
                </div>
            @endif

            <div class="d-flex flex-wrap gap-2">
                @if($p->menunggu())
                    <button class="pm-btn pm-acc" data-bs-toggle="modal" data-bs-target="#accModal{{ $p->id }}"><i class="bi bi-check2-circle"></i> ACC Perpanjangan</button>
                    <button class="pm-btn pm-tolak" data-bs-toggle="modal" data-bs-target="#tolakModal{{ $p->id }}"><i class="bi bi-x-circle"></i> Tolak</button>
                @endif
                @if($waPic)
                    <a href="{{ $waPic }}" target="_blank" rel="noopener" class="pm-btn pm-wa {{ $p->menunggu() ? 'outline' : '' }}"><i class="bi bi-whatsapp"></i> {{ $p->menunggu() ? 'Hubungi PIC' : 'Kabari PIC via WA' }}</a>
                @endif
            </div>
        </div>

        @if($p->menunggu())
            <div class="modal fade" id="accModal{{ $p->id }}" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" action="{{ route('mou.perpanjangan.setujui', $p) }}" class="modal-content" style="border-radius:16px;"
                          data-pesan="{{ $p->wa_dikonfirmasi_at ? 'Setujui perpanjangan MoU ' . $p->namaInstansi() . '? Masa berlaku MoU akan diperbarui.' : 'Instansi BELUM konfirmasi lewat WhatsApp. Tetap setujui perpanjangan MoU ' . $p->namaInstansi() . '?' }}"
                          onsubmit="return confirm(this.dataset.pesan)">
                        @csrf
                        <div class="modal-header"><h6 class="modal-title fw-bold"><i class="bi bi-check2-circle text-success me-1"></i> ACC Perpanjangan · {{ $p->namaInstansi() }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            @unless($p->wa_dikonfirmasi_at)
                                <div class="alert alert-warning small py-2"><i class="bi bi-whatsapp me-1"></i> Instansi belum menekan tombol konfirmasi WhatsApp. Pastikan sudah ada konfirmasi sebelum ACC.</div>
                            @endunless
                            <div class="small text-muted mb-2">Tanggal terisi dari usulan instansi, boleh disesuaikan. Saat disimpan, masa berlaku dan isian lain (nama, jenis, alamat, rencana kerja sama, PIC, berkas) di data MoU langsung diperbarui.</div>
                            <div class="row g-2">
                                <div class="col-6"><label class="form-label small fw-bold">Mulai berlaku</label>
                                    <input type="date" name="tanggal_mulai" class="form-control" required value="{{ $p->tanggal_mulai_usul->format('Y-m-d') }}"></div>
                                <div class="col-6"><label class="form-label small fw-bold">Berakhir</label>
                                    <input type="date" name="tanggal_berakhir" class="form-control" required value="{{ $p->tanggal_berakhir_usul->format('Y-m-d') }}"></div>
                                <div class="col-12"><label class="form-label small fw-bold">No. PKS RSUD (baru, opsional)</label>
                                    <input type="text" name="no_pks" class="form-control" maxlength="255" value="{{ $p->no_pks_usul }}" placeholder="{{ optional($p->mou)->no_pks ? 'Saat ini: ' . $p->mou->no_pks : '' }}"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Catatan untuk instansi (opsional)</label>
                                    <textarea name="catatan_diklat" class="form-control" rows="2" maxlength="2000"></textarea></div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="pm-btn pm-acc"><i class="bi bi-check2-circle"></i> Setujui</button></div>
                    </form>
                </div>
            </div>
            <div class="modal fade" id="tolakModal{{ $p->id }}" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" action="{{ route('mou.perpanjangan.tolak', $p) }}" class="modal-content" style="border-radius:16px;">
                        @csrf
                        <div class="modal-header"><h6 class="modal-title fw-bold"><i class="bi bi-x-circle text-danger me-1"></i> Tolak Pengajuan · {{ $p->namaInstansi() }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <label class="form-label small fw-bold">Alasan penolakan <span class="text-danger">*</span></label>
                            <textarea name="catatan_diklat" class="form-control" rows="3" required maxlength="2000" placeholder="Mis. surat permohonan belum ditandatangani pimpinan."></textarea>
                            <div class="form-text">Alasan ini terlihat oleh instansi dan ikut dalam pesan WhatsApp ke PIC.</div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="pm-btn" style="background:#b91c1c;color:#fff;"><i class="bi bi-x-circle"></i> Tolak</button></div>
                    </form>
                </div>
            </div>
        @endif
    @empty
        <div class="pm-card text-center text-muted py-5">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            Tidak ada pengajuan perpanjangan {{ $status !== 'semua' ? 'berstatus "' . strtolower($tab[$status]) . '"' : '' }}.
        </div>
    @endforelse

    {{ $daftar->links() }}
</div>

@if(session('wa_pic') && ($pw = \App\Models\MouPerpanjangan::find(session('wa_pic'))) && ($linkWa = $pw->linkWaKePic()))
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Swal) return;
    setTimeout(function () {
        Swal.fire({
            icon: 'success',
            title: @json($pw->status === \App\Models\MouPerpanjangan::DISETUJUI ? 'Perpanjangan disetujui' : 'Pengajuan ditolak'),
            html: 'Kabari PIC <b>' + @json($pw->nama_pic ?: $pw->namaInstansi()) + '</b> lewat WhatsApp sekarang?',
            showCancelButton: true,
            confirmButtonText: '<i class="bi bi-whatsapp"></i> Kirim WhatsApp',
            cancelButtonText: 'Nanti',
            confirmButtonColor: '#16a34a',
        }).then(function (r) { if (r.isConfirmed) window.open(@json($linkWa), '_blank', 'noopener'); });
    }, 900);
});
</script>
@endif
@endsection
