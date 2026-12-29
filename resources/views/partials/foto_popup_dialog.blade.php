{{-- Popup foto selfie absen. Dipakai oleh semua link a[data-foto-popup data-ket] di halaman. Sertakan sekali per halaman. --}}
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
        if (window.__fotoAbsenPopup) return; window.__fotoAbsenPopup = true;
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
