{{-- Pengajuan perpanjangan MoU/PKS (akun instansi). Butuh: $mou, $riwayatPerpanjangan, $perpanjanganAktif --}}
@php
    $pa = $perpanjanganAktif ?? null;
@endphp
<style>
    .pmou-step { display:flex; gap:10px; align-items:flex-start; font-size:.8rem; color:#475569; }
    .pmou-step b.n { width:22px; height:22px; border-radius:50%; background:var(--mr-s); color:var(--mr); display:inline-flex; align-items:center; justify-content:center; font-size:.72rem; flex-shrink:0; }
    .pmou-step.ok b.n { background:#dcfce7; color:#15803d; }
    .pmou-wa { background:#16a34a; color:#fff; border:none; border-radius:12px; font-weight:700; padding:9px 16px; font-size:.85rem; display:inline-flex; align-items:center; gap:7px; }
    .pmou-wa:hover { background:#15803d; color:#fff; }
</style>

<div class="ins-card p-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div class="ins-card-title mb-0"><i class="bi bi-arrow-repeat"></i> Perpanjangan MoU / PKS</div>
        @if(!$pa)
            <a class="ins-btn d-inline-flex align-items-center text-decoration-none" href="{{ route('instansi.mou.perpanjangan.create') }}"><i class="bi bi-plus-lg me-1"></i> Ajukan Perpanjangan</a>
        @endif
    </div>

    @if($pa)
        @php [$lbl, $fg, $bg] = $pa->labelStatus(); @endphp
        <div class="p-3 mt-2" style="background:#fffbeb;border:1px solid #fde68a;border-radius:14px;">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <div>
                    <div class="fw-bold text-dark">{{ $pa->kode() }} · diajukan {{ $pa->created_at->translatedFormat('d M Y H:i') }}</div>
                    <div class="small text-muted">Usulan masa berlaku: <b>{{ $pa->tanggal_mulai_usul->translatedFormat('d M Y') }}</b> s/d <b>{{ $pa->tanggal_berakhir_usul->translatedFormat('d M Y') }}</b></div>
                </div>
                <span class="ins-pill" style="background:{{ $bg }};color:{{ $fg }};align-self:flex-start;">{{ $lbl }}</span>
            </div>
            <div class="d-grid gap-2 mb-3">
                <div class="pmou-step ok"><b class="n"><i class="bi bi-check"></i></b><span>Data & berkas pengajuan terkirim ke Sindikat.</span></div>
                <div class="pmou-step {{ $pa->wa_dikonfirmasi_at ? 'ok' : '' }}"><b class="n">@if($pa->wa_dikonfirmasi_at)<i class="bi bi-check"></i>@else 2 @endif</b>
                    <span>Konfirmasi ke Tim Diklat lewat WhatsApp
                        @if($pa->wa_dikonfirmasi_at)<span class="text-success">(dibuka {{ $pa->wa_dikonfirmasi_at->translatedFormat('d M Y H:i') }})</span>@else <b class="text-danger">belum dilakukan</b>@endif
                    </span></div>
                <div class="pmou-step"><b class="n">3</b><span>Tim Diklat memeriksa data, lalu ACC. Masa berlaku MoU otomatis diperbarui dan Anda dikabari lewat WhatsApp.</span></div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('instansi.mou.perpanjangan.wa', $pa) }}" target="_blank" class="js-form-wa">
                    @csrf
                    <button type="submit" class="pmou-wa"><i class="bi bi-whatsapp"></i> {{ $pa->wa_dikonfirmasi_at ? 'Kirim Ulang WhatsApp' : 'Konfirmasi via WhatsApp' }}</button>
                </form>
                <form method="POST" action="{{ route('instansi.mou.perpanjangan.batal', $pa) }}"
                      data-pesan="Batalkan pengajuan perpanjangan {{ $pa->kode() }}?" onsubmit="return confirm(this.dataset.pesan)">
                    @csrf
                    <button type="submit" class="ins-act a3" style="height:40px;"><i class="bi bi-x-circle"></i> Batalkan Pengajuan</button>
                </form>
            </div>
        </div>
    @else
        <div class="small text-muted">Ajukan perpanjangan sebelum MoU berakhir. Setelah mengirim, konfirmasikan ke Tim Diklat lewat WhatsApp agar segera diperiksa.</div>
    @endif

    @php $riwayatLain = ($riwayatPerpanjangan ?? collect())->reject(fn ($r) => $pa && $r->id === $pa->id); @endphp
    @if($riwayatLain->count())
        <div class="mt-4">
            <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing:.05em;">Riwayat Pengajuan</div>
            <div class="table-responsive">
                <table class="table ins-table small">
                    <thead><tr><th>Kode</th><th>Diajukan</th><th>Usulan</th><th>Hasil</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($riwayatLain as $r)
                        @php [$lbl, $fg, $bg] = $r->labelStatus(); @endphp
                        <tr>
                            <td class="fw-bold">{{ $r->kode() }}</td>
                            <td>{{ $r->created_at->translatedFormat('d M Y') }}</td>
                            <td>{{ $r->tanggal_mulai_usul->format('d/m/Y') }} – {{ $r->tanggal_berakhir_usul->format('d/m/Y') }}</td>
                            <td>
                                @if($r->status === \App\Models\MouPerpanjangan::DISETUJUI)
                                    {{ $r->tanggal_mulai_disetujui->format('d/m/Y') }} – {{ $r->tanggal_berakhir_disetujui->format('d/m/Y') }}
                                @endif
                                @if($r->catatan_diklat)<div class="text-muted" style="white-space:pre-line;">{{ $r->catatan_diklat }}</div>@endif
                                @if($r->status !== \App\Models\MouPerpanjangan::DISETUJUI && !$r->catatan_diklat) - @endif
                            </td>
                            <td><span class="ins-pill" style="background:{{ $bg }};color:{{ $fg }};">{{ $lbl }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Setelah tombol WA ditekan (tab baru), segarkan halaman agar status konfirmasi ter-update
    document.querySelectorAll('.js-form-wa').forEach(function (f) {
        f.addEventListener('submit', function () { setTimeout(function () { location.reload(); }, 1500); });
    });

    @if(session('perpanjangan_wa') && $pa && $pa->id == session('perpanjangan_wa'))
    if (window.Swal) {
        setTimeout(function () {
            Swal.fire({
                icon: 'success',
                title: 'Pengajuan terkirim',
                html: 'Langkah terakhir: <b>konfirmasi ke Tim Diklat lewat WhatsApp</b> agar pengajuan {{ $pa->kode() }} segera diperiksa.',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-whatsapp"></i> Konfirmasi via WhatsApp',
                cancelButtonText: 'Nanti',
                confirmButtonColor: '#16a34a',
            }).then(function (r) {
                if (r.isConfirmed) { var f = document.querySelector('.js-form-wa'); if (f) f.requestSubmit ? f.requestSubmit() : f.submit(); }
            });
        }, 900);
    }
    @endif
});
</script>
