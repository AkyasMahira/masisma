{{-- Lonceng notifikasi di pojok kanan atas konten (semua role). Diperbarui tiap ±60 detik saat tab terlihat. --}}
@auth
@php
    $nlBelum = 0;
    try { $nlBelum = \App\Models\Notifikasi::where('user_id', auth()->id())->whereNull('dibaca_at')->count(); } catch (\Throwable $e) {}
@endphp
<div class="nl-wrap" id="nlWrap">
    <button type="button" class="nl-tombol" id="nlTombol" aria-label="Notifikasi" aria-expanded="false" aria-controls="nlPanel">
        <i class="bi bi-bell"></i>
        <span class="nl-angka" id="nlAngka" @if(!$nlBelum) hidden @endif>{{ $nlBelum > 99 ? '99+' : $nlBelum }}</span>
    </button>
    <div class="nl-panel" id="nlPanel" hidden>
        <div class="nl-kepala">
            <b>Notifikasi</b>
            <button type="button" class="nl-semua" id="nlBacaSemua">Tandai semua dibaca</button>
        </div>
        <div class="nl-daftar" id="nlDaftar">
            <div class="nl-kosong"><span class="spinner-border spinner-border-sm"></span> Memuat...</div>
        </div>
        <a class="nl-kaki" href="{{ route('notifikasi.index') }}">Lihat semua notifikasi</a>
    </div>
</div>

<style>
    .nl-wrap { position: relative; margin-left: auto; }
    .nl-tombol { position: relative; width: 42px; height: 42px; border-radius: 12px; border: 1px solid #f1dede; background: #fff; color: #7c1316; font-size: 1.25rem; display: grid; place-items: center; box-shadow: 0 4px 14px rgba(124, 19, 22, .08); transition: transform .2s, background .2s; }
    .nl-tombol:hover { background: #fcf0f1; transform: translateY(-1px); }
    .nl-tombol.nl-goyang i { animation: nlGoyang .9s ease-in-out; transform-origin: top center; }
    @keyframes nlGoyang { 0%,100% { transform: rotate(0); } 20% { transform: rotate(16deg); } 40% { transform: rotate(-14deg); } 60% { transform: rotate(9deg); } 80% { transform: rotate(-5deg); } }
    .nl-angka { position: absolute; top: -6px; right: -6px; min-width: 20px; height: 20px; padding: 0 5px; border-radius: 999px; background: #dc2626; color: #fff; font-size: .68rem; font-weight: 800; line-height: 20px; text-align: center; box-shadow: 0 0 0 2px #fff; }
    .nl-panel { position: absolute; right: 0; top: calc(100% + 8px); width: 360px; max-width: calc(100vw - 30px); background: #fff; border-radius: 16px; box-shadow: 0 16px 48px rgba(40, 10, 12, .22); border: 1px solid #f1e4e4; z-index: 1060; overflow: hidden; }
    .nl-panel[hidden] { display: none; }
    .nl-kepala { display: flex; justify-content: space-between; align-items: center; padding: 12px 14px; border-bottom: 1px solid #f4eaea; }
    .nl-kepala b { color: #7c1316; }
    .nl-semua { border: 0; background: none; color: #a3191d; font-size: .75rem; font-weight: 600; padding: 2px 4px; }
    .nl-semua:hover { text-decoration: underline; }
    .nl-daftar { max-height: 380px; overflow-y: auto; }
    .nl-item { display: flex; gap: 10px; padding: 10px 14px; text-decoration: none; color: #3b1a1b; border-bottom: 1px solid #faf3f3; transition: background .15s; }
    .nl-item:hover { background: #fcf6f6; color: #3b1a1b; }
    .nl-item.nl-baru { background: #fff8f0; }
    .nl-item .nl-ikon { width: 34px; height: 34px; flex: 0 0 34px; border-radius: 10px; background: #fcf0f1; color: #7c1316; display: grid; place-items: center; font-size: 1rem; }
    .nl-item.nl-baru .nl-ikon { background: #7c1316; color: #fff; }
    .nl-item .nl-isi { min-width: 0; flex: 1; }
    .nl-item .nl-judul { font-size: .82rem; font-weight: 700; line-height: 1.3; }
    .nl-item .nl-pesan { font-size: .74rem; color: #7a6667; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .nl-item .nl-waktu { font-size: .68rem; color: #a99; margin-top: 2px; }
    .nl-item.nl-baru .nl-judul::after { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #dc2626; margin-left: 6px; vertical-align: middle; }
    .nl-kosong { padding: 28px 14px; text-align: center; color: #a08a8b; font-size: .82rem; }
    .nl-kaki { display: block; text-align: center; padding: 10px; font-size: .8rem; font-weight: 600; color: #7c1316; text-decoration: none; background: #fbf6f6; }
    .nl-kaki:hover { background: #f6eaea; color: #7c1316; }
    @media (max-width: 768px) {
        .nl-wrap { position: fixed; top: 15px; right: 15px; z-index: 1035; }
        .nl-panel { position: fixed; top: 66px; right: 12px; left: 12px; width: auto; max-width: none; }
    }
</style>

<script>
(function () {
    const tombol = document.getElementById('nlTombol'), panel = document.getElementById('nlPanel'),
          angka = document.getElementById('nlAngka'), daftar = document.getElementById('nlDaftar');
    const URL_RINGKAS = @json(route('notifikasi.ringkas')), URL_SEMUA = @json(route('notifikasi.baca_semua'));
    const judulAsli = document.title.replace(/^\(\d+\+?\)\s*/, '');
    let terakhir = {{ (int) $nlBelum }}, sedangMuat = false;

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const ikonAman = s => /^bi-[a-z0-9-]+$/.test(s || '') ? s : 'bi-bell';

    function setAngka(n) {
        angka.hidden = n <= 0;
        angka.textContent = n > 99 ? '99+' : n;
        document.title = (n > 0 ? '(' + (n > 99 ? '99+' : n) + ') ' : '') + judulAsli;
    }

    function render(d) {
        if (!d.daftar.length) { daftar.innerHTML = '<div class="nl-kosong"><i class="bi bi-bell-slash fs-4 d-block mb-1"></i>Belum ada notifikasi.</div>'; return; }
        daftar.innerHTML = d.daftar.map(n =>
            '<a class="nl-item' + (n.dibaca ? '' : ' nl-baru') + '" href="' + esc(n.buka) + '">' +
                '<span class="nl-ikon"><i class="bi ' + ikonAman(n.ikon) + '"></i></span>' +
                '<span class="nl-isi"><div class="nl-judul">' + esc(n.judul) + '</div>' +
                (n.pesan ? '<div class="nl-pesan">' + esc(n.pesan) + '</div>' : '') +
                '<div class="nl-waktu">' + esc(n.waktu) + '</div></span></a>').join('');
    }

    async function muat() {
        if (sedangMuat) return;
        sedangMuat = true;
        try {
            const r = await fetch(URL_RINGKAS, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) return;
            const d = await r.json();
            if (d.belum > terakhir) { tombol.classList.remove('nl-goyang'); void tombol.offsetWidth; tombol.classList.add('nl-goyang'); }
            terakhir = d.belum;
            setAngka(d.belum);
            render(d);
        } catch (e) { /* jaringan putus: coba lagi di putaran berikutnya */ }
        finally { sedangMuat = false; }
    }

    tombol.addEventListener('click', e => {
        e.stopPropagation();
        const buka = panel.hidden;
        panel.hidden = !buka;
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        if (buka) muat();
    });
    document.addEventListener('click', e => { if (!panel.hidden && !document.getElementById('nlWrap').contains(e.target)) { panel.hidden = true; tombol.setAttribute('aria-expanded', 'false'); } });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') panel.hidden = true; });

    document.getElementById('nlBacaSemua').addEventListener('click', async () => {
        try {
            await fetch(URL_SEMUA, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } });
        } catch (e) {}
        muat();
    });

    setAngka(terakhir);
    // Polling ringan: tiap 60 detik, hanya saat tab terlihat
    setInterval(() => { if (document.visibilityState === 'visible') muat(); }, 60000);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') muat(); });
})();
</script>
@endauth
