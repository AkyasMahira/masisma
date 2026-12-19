{{-- Thumbnail selfie absen; klik = foto besar di popup (tanpa pindah halaman). Variabel: $a (Absensi) --}}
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
    @once
        <dialog id="fotoAbsenPopup" class="no-export" style="border:0;border-radius:16px;padding:0;max-width:min(92vw,560px);box-shadow:0 20px 60px rgba(0,0,0,.35);">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 14px;border-bottom:1px solid #eee;">
                <div id="fotoAbsenPopupKet" style="font-size:.85rem;font-weight:600;color:#333;text-align:left;"></div>
                <button type="button" data-tutup aria-label="Tutup" style="border:0;background:#f3f3f3;border-radius:8px;width:32px;height:32px;font-size:18px;line-height:1;cursor:pointer;">&times;</button>
            </div>
            <img id="fotoAbsenPopupImg" alt="Selfie absen" style="display:block;width:100%;max-height:78vh;object-fit:contain;background:#111;">
        </dialog>
        <style class="no-export">#fotoAbsenPopup::backdrop{background:rgba(0,0,0,.6)} @media print{#fotoAbsenPopup{display:none!important}}</style>
        <script class="no-export">
            (function () {
                var dlg = document.getElementById('fotoAbsenPopup');
                if (!dlg || typeof dlg.showModal !== 'function') return; // browser lama: tetap buka tab baru
                document.addEventListener('click', function (e) {
                    var a = e.target.closest && e.target.closest('a[data-foto-popup]');
                    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) return;
                    e.preventDefault();
                    document.getElementById('fotoAbsenPopupImg').src = a.href;
                    document.getElementById('fotoAbsenPopupKet').textContent = a.dataset.ket || '';
                    dlg.showModal();
                });
                dlg.addEventListener('click', function (e) {
                    if (e.target === dlg || e.target.closest('[data-tutup]')) dlg.close();
                });
                dlg.addEventListener('close', function () { document.getElementById('fotoAbsenPopupImg').removeAttribute('src'); });
            })();
        </script>
    @endonce
@elseif ($a->status_wajah === 'cocok')
    <i class="bi bi-person-check text-success" title="Wajah cocok"></i>
@elseif ($a->status_wajah === 'dikecualikan')
    <i class="bi bi-shield-slash text-secondary" title="Dikecualikan dari absen wajah oleh admin"></i>
@elseif ($a->status_wajah === 'tanpa_wajah')
    <i class="bi bi-camera-video-off text-muted" title="Absen tanpa selfie (masa transisi)"></i>
@else
    <span class="text-muted small">-</span>
@endif
