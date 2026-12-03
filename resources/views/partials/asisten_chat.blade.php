{{-- Asisten chat Sindi/Dika: muncul di semua halaman ber-layout app untuk user yang login. --}}
@auth
@php
    $asUser = auth()->user();
    $asJk = in_array($asUser->jenis_kelamin, ['L', 'P'], true);
    $asP = \App\Http\Controllers\AsistenChatController::persona($asUser);
    $asNamaDepan = \Illuminate\Support\Str::title(\Illuminate\Support\Str::before(trim($asUser->name) . ' ', ' '));
    $asSaran = [
        'admin' => ['Ringkasan data hari ini', 'Ada dispensasi yang menunggu?', 'MoU mana yang mau habis?'],
        'kasir' => ['Ringkasan invoice', 'Cara membuat invoice baru'],
        'ruangan' => ['Siapa saja mahasiswa di ruanganku hari ini?', 'Siapa yang belum absen?', 'Cara menyetujui dispensasi'],
        'kepala_ruangan' => ['Siapa saja mahasiswa di ruanganku hari ini?', 'Siapa yang belum absen?'],
        'user' => ['Aku sudah absen hari ini?', 'Jadwal rolling ruanganku', 'Cara mengajukan dispensasi'],
        'instansi' => ['Mahasiswa kami yang aktif', 'Status booking ruangan', 'Cara booking ruangan'],
    ][$asUser->role] ?? ['Apa yang bisa kamu bantu?'];
@endphp

@unless ($asJk)
    {{-- Peringatan: jenis kelamin belum diisi --}}
    <div class="as-jk-alert" id="asJkAlert" role="alert">
        <i class="bi bi-gender-ambiguous"></i>
        <div class="as-jk-teks"><b>Jenis kelamin belum diisi.</b> Pilih dulu supaya asisten chatmu menyesuaikan (laki-laki ditemani Dika, perempuan ditemani Sindi).</div>
        <div class="as-jk-btn">
            <button type="button" data-as-jk="L"><i class="bi bi-gender-male"></i> Laki-laki</button>
            <button type="button" data-as-jk="P"><i class="bi bi-gender-female"></i> Perempuan</button>
        </div>
    </div>
@endunless

<button type="button" class="as-fab" id="asFab" aria-label="Buka asisten chat" title="Tanya {{ $asJk ? $asP['nama'] : 'Sindi / Dika' }}">
    <img src="{{ $asP['foto'] }}" alt="" id="asFabFoto" width="64" height="64">
    @unless ($asJk)<span class="as-fab-dot">!</span>@endunless
</button>

<section class="as-panel" id="asPanel" aria-label="Asisten chat" hidden>
    <header class="as-head">
        <img src="{{ $asP['foto'] }}" alt="" id="asHeadFoto">
        <div class="as-head-teks">
            <b id="asNama">{{ $asJk ? $asP['nama'] : 'Sindi & Dika' }}</b>
            <small id="asJulukan">{{ $asJk ? $asP['julukan'] : 'Asisten Sindikat' }}</small>
        </div>
        <button type="button" class="as-ikon" id="asReset" title="Mulai obrolan baru"><i class="bi bi-arrow-counterclockwise"></i></button>
        <button type="button" class="as-ikon" id="asTutup" title="Tutup"><i class="bi bi-x-lg"></i></button>
    </header>

    <div class="as-body" id="asBody">
        @if ($asJk)
            <div class="as-msg as-bot">Halo {{ $asNamaDepan }}! Aku <b>{{ $asP['nama'] }}</b>, asistenmu di Sindikat. Mau tanya apa hari ini?</div>
        @else
            <div class="as-msg as-bot" id="asPilihJk">Halo {{ $asNamaDepan }}! Sebelum mulai, pilih jenis kelaminmu dulu ya, supaya asistenmu menyesuaikan.
                <div class="as-jk-pilih">
                    <button type="button" data-as-jk="L"><img src="{{ asset('images/chatbot/dika.png') }}" alt=""> Laki-laki<br><small>ditemani Dika</small></button>
                    <button type="button" data-as-jk="P"><img src="{{ asset('images/chatbot/sindi.png') }}" alt=""> Perempuan<br><small>ditemani Sindi</small></button>
                </div>
            </div>
        @endif
    </div>

    <div class="as-saran" id="asSaran" @unless ($asJk) hidden @endunless>
        @foreach ($asSaran as $s)<button type="button">{{ $s }}</button>@endforeach
    </div>

    <form class="as-form" id="asForm" autocomplete="off">
        <textarea id="asInput" rows="1" maxlength="1000" placeholder="{{ $asJk ? 'Tulis pesan untuk ' . $asP['nama'] . '...' : 'Pilih jenis kelamin dulu' }}" @unless ($asJk) disabled @endunless></textarea>
        <button type="submit" id="asKirim" title="Kirim" @unless ($asJk) disabled @endunless><i class="bi bi-send-fill"></i></button>
    </form>
</section>

<style>
    .as-fab { position: fixed; right: 16px; bottom: 16px; z-index: 1060; width: 84px; height: 84px; border: 0; padding: 0; background: transparent; cursor: pointer; transition: transform .2s; }
    .as-fab:hover { transform: translateY(-3px) scale(1.05); }
    .as-fab img { width: 100%; height: 100%; object-fit: contain; filter: drop-shadow(0 6px 10px rgba(124, 19, 22, .35)); animation: asMelayang 3s ease-in-out infinite; }
    @keyframes asMelayang { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
    @media (prefers-reduced-motion: reduce) { .as-fab img { animation: none; } }
    .as-fab-dot { position: absolute; top: 0; right: 2px; width: 22px; height: 22px; border-radius: 50%; background: #d4a017; color: #fff; font-weight: 700; font-size: .8rem; display: grid; place-items: center; border: 2px solid #fff; }
    .as-fab.as-buka { display: none; }

    .as-panel { position: fixed; right: 20px; bottom: 20px; z-index: 1061; width: 370px; max-width: calc(100vw - 24px); height: 560px; max-height: calc(100vh - 40px); background: #fff; border-radius: 18px; box-shadow: 0 18px 50px rgba(0, 0, 0, .22); display: flex; flex-direction: column; overflow: hidden; }
    .as-panel[hidden] { display: none; }
    .as-head { display: flex; align-items: center; gap: 10px; padding: 12px 12px 12px 14px; background: linear-gradient(135deg, #7c1316, #5c0f11); color: #fff; }
    .as-head img { width: 46px; height: 46px; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0, 0, 0, .25)); }
    .as-head-teks { flex: 1; min-width: 0; line-height: 1.2; }
    .as-head-teks b { display: block; font-size: 1rem; }
    .as-head-teks small { opacity: .85; font-size: .75rem; }
    .as-ikon { background: rgba(255, 255, 255, .12); color: #fff; border: 0; width: 32px; height: 32px; border-radius: 8px; }
    .as-ikon:hover { background: rgba(255, 255, 255, .25); }

    .as-body { flex: 1; overflow-y: auto; padding: 14px; background: #faf7f7; display: flex; flex-direction: column; gap: 8px; }
    .as-msg { max-width: 86%; padding: 9px 12px; border-radius: 14px; font-size: .88rem; line-height: 1.45; word-wrap: break-word; }
    .as-bot { background: #fff; border: 1px solid #f1e4e4; align-self: flex-start; border-bottom-left-radius: 4px; color: #2b2b2b; }
    .as-bot a { color: #7c1316; font-weight: 600; }
    .as-me { background: #7c1316; color: #fff; align-self: flex-end; border-bottom-right-radius: 4px; white-space: pre-wrap; }
    .as-err { background: #fff6e5; border-color: #f0d9a8; }
    .as-ketik span { display: inline-block; width: 6px; height: 6px; margin: 0 1px; border-radius: 50%; background: #b9a4a4; animation: asKetik 1s infinite; }
    .as-ketik span:nth-child(2) { animation-delay: .15s; } .as-ketik span:nth-child(3) { animation-delay: .3s; }
    @keyframes asKetik { 0%, 60%, 100% { opacity: .3; transform: translateY(0); } 30% { opacity: 1; transform: translateY(-3px); } }

    .as-jk-pilih { display: flex; gap: 8px; margin-top: 10px; }
    .as-jk-pilih button { flex: 1; border: 1px solid #ecd6d6; background: #fff; border-radius: 12px; padding: 8px 4px; font-size: .82rem; font-weight: 600; color: #5c0f11; line-height: 1.2; }
    .as-jk-pilih button:hover { border-color: #7c1316; background: #fcf0f1; }
    .as-jk-pilih img { width: 48px; height: 48px; display: block; margin: 0 auto 4px; }
    .as-jk-pilih small { font-weight: 400; color: #888; }

    .as-saran { display: flex; gap: 6px; overflow-x: auto; padding: 8px 12px 0; background: #fff; scrollbar-width: none; }
    .as-saran[hidden] { display: none; }
    .as-saran button { flex: 0 0 auto; border: 1px solid #ecd6d6; background: #fff; color: #7c1316; border-radius: 999px; padding: 4px 10px; font-size: .76rem; white-space: nowrap; }
    .as-saran button:hover { background: #fcf0f1; }

    .as-form { display: flex; gap: 8px; padding: 10px 12px 12px; background: #fff; border-top: 1px solid #f3eaea; }
    .as-form textarea { flex: 1; resize: none; border: 1px solid #e6d9d9; border-radius: 12px; padding: 8px 10px; font-size: .88rem; max-height: 110px; outline: none; }
    .as-form textarea:focus { border-color: #7c1316; }
    .as-form button { width: 40px; border: 0; border-radius: 12px; background: #7c1316; color: #fff; }
    .as-form button:disabled, .as-form textarea:disabled { opacity: .55; }

    .as-jk-alert { position: fixed; left: 16px; right: 110px; margin: 0 auto; max-width: 640px; bottom: 20px; z-index: 1055; display: flex; align-items: center; gap: 12px; background: #fff8e6; border: 1px solid #f0d9a8; color: #5a4300; border-radius: 14px; padding: 10px 14px; box-shadow: 0 8px 24px rgba(0, 0, 0, .12); font-size: .86rem; }
    .as-jk-alert > i { font-size: 1.4rem; color: #b8860b; }
    .as-jk-teks { flex: 1; }
    .as-jk-btn { display: flex; gap: 6px; flex-wrap: wrap; }
    .as-jk-btn button { border: 1px solid #7c1316; background: #fff; color: #7c1316; border-radius: 999px; padding: 4px 12px; font-size: .8rem; font-weight: 600; white-space: nowrap; }
    .as-jk-btn button:hover { background: #7c1316; color: #fff; }

    @media (max-width: 576px) {
        .as-panel { right: 0; bottom: 0; width: 100vw; max-width: 100vw; height: 100dvh; max-height: 100dvh; border-radius: 0; }
        .as-fab { width: 70px; height: 70px; right: 10px; bottom: 10px; }
        .as-jk-alert { left: 10px; right: 80px; flex-wrap: wrap; bottom: 14px; }
    }
    @media print { .as-fab, .as-panel, .as-jk-alert { display: none !important; } }
</style>

<script>
(function () {
    var URL_KIRIM = @json(route('asisten.kirim')), URL_RESET = @json(route('asisten.reset')), URL_JK = @json(route('akun.jenis_kelamin'));
    var TOKEN = document.querySelector('meta[name="csrf-token"]').content;
    var KUNCI = 'asisten_chat_{{ $asUser->id }}';
    var fab = document.getElementById('asFab'), panel = document.getElementById('asPanel'), body = document.getElementById('asBody'),
        form = document.getElementById('asForm'), input = document.getElementById('asInput'), kirimBtn = document.getElementById('asKirim'),
        saran = document.getElementById('asSaran'), sibuk = false, adaJk = {{ $asJk ? 'true' : 'false' }}, namaBot = @json($asJk ? $asP['nama'] : 'Asisten');
    var sapaanAwal = body.innerHTML;

    // Simpan isi obrolan per tab (hilang saat tab ditutup / logout)
    function simpan() { try { sessionStorage.setItem(KUNCI, body.innerHTML); } catch (e) {} }
    try { var lama = sessionStorage.getItem(KUNCI); if (lama && adaJk) body.innerHTML = lama; } catch (e) {}

    function buka() { panel.hidden = false; fab.classList.add('as-buka'); scrollBawah(); if (adaJk) input.focus(); try { sessionStorage.setItem(KUNCI + '_buka', '1'); } catch (e) {} }
    function tutup() { panel.hidden = true; fab.classList.remove('as-buka'); try { sessionStorage.removeItem(KUNCI + '_buka'); } catch (e) {} }
    function scrollBawah() { body.scrollTop = body.scrollHeight; }
    fab.addEventListener('click', buka);
    document.getElementById('asTutup').addEventListener('click', tutup);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) tutup(); });
    try { if (sessionStorage.getItem(KUNCI + '_buka')) buka(); } catch (e) {}

    function tambah(kelas, html, teks) {
        var d = document.createElement('div');
        d.className = 'as-msg ' + kelas;
        if (teks !== undefined) d.textContent = teks; else d.innerHTML = html;
        body.appendChild(d); scrollBawah(); return d;
    }

    function kirim(pesan) {
        pesan = (pesan || '').trim();
        if (!pesan || sibuk || !adaJk) return;
        sibuk = true; kirimBtn.disabled = true;
        tambah('as-me', null, pesan);
        input.value = ''; input.style.height = '';
        var ketik = tambah('as-bot as-ketik', '<span></span><span></span><span></span>');
        fetch(URL_KIRIM, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ pesan: pesan })
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) { return { status: r.status, j: j }; });
        }).then(function (res) {
            ketik.remove();
            if (res.status === 429) return tambah('as-bot as-err', null, 'Pelan-pelan ya, terlalu banyak pesan. Coba lagi sebentar lagi.');
            if (res.status === 419) return tambah('as-bot as-err', null, 'Sesi login habis. Muat ulang halaman lalu coba lagi.');
            if (res.status === 401) return tambah('as-bot as-err', null, 'Silakan login ulang.');
            tambah('as-bot' + (res.status >= 400 ? ' as-err' : ''), res.j.balasan || 'Maaf, terjadi kesalahan. Coba lagi ya.');
        }).catch(function () {
            ketik.remove();
            tambah('as-bot as-err', null, 'Koneksi terputus. Cek jaringan lalu coba lagi.');
        }).finally(function () { sibuk = false; kirimBtn.disabled = false; simpan(); if (!panel.hidden) input.focus(); });
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); kirim(input.value); });
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); kirim(input.value); } });
    input.addEventListener('input', function () { this.style.height = 'auto'; this.style.height = Math.min(this.scrollHeight, 110) + 'px'; });
    saran.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON') kirim(e.target.textContent); });

    document.getElementById('asReset').addEventListener('click', function () {
        fetch(URL_RESET, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN } });
        body.innerHTML = sapaanAwal;
        try { sessionStorage.removeItem(KUNCI); } catch (e) {}
    });

    // Pilih jenis kelamin (dari banner atau dari dalam panel chat)
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-as-jk]');
        if (!b) return;
        var jk = b.getAttribute('data-as-jk');
        document.querySelectorAll('[data-as-jk]').forEach(function (x) { x.disabled = true; });
        fetch(URL_JK, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN },
            body: JSON.stringify({ jenis_kelamin: jk })
        }).then(function (r) { if (!r.ok) throw r; return r.json(); }).then(function (j) {
            var p = j.persona; adaJk = true; namaBot = p.nama;
            var al = document.getElementById('asJkAlert'); if (al) al.remove();
            var dot = fab.querySelector('.as-fab-dot'); if (dot) dot.remove();
            ['asFabFoto', 'asHeadFoto'].forEach(function (id) { document.getElementById(id).src = p.foto; });
            document.getElementById('asNama').textContent = p.nama;
            document.getElementById('asJulukan').textContent = p.julukan;
            fab.title = 'Tanya ' + p.nama;
            input.disabled = false; kirimBtn.disabled = false; input.placeholder = 'Tulis pesan untuk ' + p.nama + '...';
            saran.hidden = false;
            var pil = document.getElementById('asPilihJk'); if (pil) pil.remove();
            var halo = document.createElement('div');
            halo.className = 'as-msg as-bot';
            halo.innerHTML = 'Siap! Aku <b></b>, asistenmu di Sindikat. Mau tanya apa hari ini?';
            halo.querySelector('b').textContent = p.nama;
            body.appendChild(halo);
            sapaanAwal = halo.outerHTML;
            buka();
        }).catch(function () {
            document.querySelectorAll('[data-as-jk]').forEach(function (x) { x.disabled = false; });
            alert('Gagal menyimpan jenis kelamin. Coba lagi.');
        });
    });
})();
</script>
@endauth
