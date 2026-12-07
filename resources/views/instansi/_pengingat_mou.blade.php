{{-- Banner pengingat masa berlaku MoU (akun instansi). Butuh: $mou --}}
@php $pgMou = \App\Support\PengingatMou::untuk($mou ?? null); @endphp
@if($pgMou && $pgMou['level'] !== 'aman')
    @php
        $gaya = [
            'habis'  => ['#fef2f2', '#b91c1c', '#fecaca', 'bi-exclamation-octagon-fill', 'MoU sudah berakhir'],
            'segera' => ['#fff7ed', '#c2410c', '#fed7aa', 'bi-alarm-fill', 'MoU segera berakhir'],
            'dekat'  => ['#fefce8', '#a16207', '#fde68a', 'bi-bell-fill', 'Pengingat MoU'],
        ][$pgMou['level']];
    @endphp
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3 p-3" role="alert"
         style="background:{{ $gaya[0] }};border:1px solid {{ $gaya[2] }};border-left:5px solid {{ $gaya[1] }};border-radius:14px;">
        <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;border-radius:12px;background:#fff;color:{{ $gaya[1] }};font-size:1.25rem;">
            <i class="bi {{ $gaya[3] }}"></i>
        </div>
        <div class="flex-grow-1" style="min-width:220px;">
            <div class="fw-bold" style="color:{{ $gaya[1] }};">{{ $gaya[4] }}</div>
            <div class="small" style="color:#334155;">{{ $pgMou['pesan'] }}</div>
        </div>
        @unless(request()->routeIs('instansi.mou'))
            <a href="{{ route('instansi.mou') }}" class="btn btn-sm fw-semibold rounded-pill px-3" style="background:{{ $gaya[1] }};color:#fff;">
                <i class="bi bi-file-earmark-text me-1"></i> Lihat MoU
            </a>
        @endunless
    </div>
@endif
