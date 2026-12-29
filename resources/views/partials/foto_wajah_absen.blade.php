{{-- Thumbnail selfie absen; klik = foto besar di popup (tanpa pindah halaman). Variabel: $a (Absensi), $tanpaPopup (opsional: halaman sudah menyertakan partials.foto_popup_dialog) --}}
@if (!empty($a->foto_wajah))
    @php
        $fwJam = ($a->type === 'keluar' && $a->jam_keluar) ? $a->jam_keluar : ($a->jam_masuk ?: $a->created_at);
        $fwKet = ($a->type === 'keluar' ? 'Absen pulang' : 'Absen masuk') . ($fwJam ? ' · ' . \Carbon\Carbon::parse($fwJam)->translatedFormat('d M Y H:i') : '')
            . ' · ' . ($a->status_wajah === 'cocok' ? 'Wajah cocok (skor ' . number_format((float) $a->skor_wajah, 2) . ')' : 'Belum terverifikasi otomatis');
    @endphp
    <a href="{{ route('absensi.foto_wajah', $a) }}" target="_blank" rel="noopener" data-foto-popup data-ket="{{ $fwKet }}"
       class="d-inline-flex align-items-center gap-1 text-decoration-none" title="{{ $a->status_wajah === 'cocok' ? 'Wajah cocok (skor ' . number_format((float) $a->skor_wajah, 2) . ')' : 'Belum terverifikasi otomatis' }} — klik untuk memperbesar">
        <img src="{{ route('absensi.foto_wajah', $a) }}" alt="Selfie absen" loading="lazy" style="width:38px;height:38px;object-fit:cover;border-radius:8px;border:2px solid {{ $a->status_wajah === 'cocok' ? '#22c55e' : '#f59e0b' }};">
        @if ($a->status_wajah !== 'cocok')<i class="bi bi-exclamation-triangle-fill text-warning small"></i>@endif
    </a>
    @if (empty($tanpaPopup))
        @once
            @include('partials.foto_popup_dialog')
        @endonce
    @endif
@elseif ($a->status_wajah === 'cocok')
    <i class="bi bi-person-check text-success" title="Wajah cocok"></i>
@elseif ($a->status_wajah === 'dikecualikan')
    <i class="bi bi-shield-slash text-secondary" title="Dikecualikan dari absen wajah oleh admin"></i>
@elseif ($a->status_wajah === 'tanpa_wajah')
    <i class="bi bi-camera-video-off text-muted" title="Absen tanpa selfie (masa transisi)"></i>
@else
    <span class="text-muted small">-</span>
@endif
