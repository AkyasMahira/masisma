{{-- Daftar ruangan saat absen janggal terjadi. Variabel: $r = [nama ruangan => jumlah absen] --}}
@forelse ($r as $nm => $n)
    <span class="jg-lencana jg-abu mb-1"><i class="bi bi-geo-alt"></i> {{ $nm }} <b>{{ $n }}&times;</b></span>
@empty
    <span class="text-muted">-</span>
@endforelse
