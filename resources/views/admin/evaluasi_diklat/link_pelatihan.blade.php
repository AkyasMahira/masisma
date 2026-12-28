@extends('layouts.app')

@section('title', 'Link Evaluasi Pelatihan')

@section('content')
<style>
    .elp-hero { background:#fff; border-radius:18px; border-left:5px solid #7c1316; box-shadow:0 6px 24px rgba(15,23,42,.06); padding:20px 24px; margin-bottom:1rem; display:flex; flex-wrap:wrap; gap:14px; align-items:center; justify-content:space-between; }
    .elp-hero h4 { font-weight:800; margin:0 0 3px; color:#1f2937; font-size:1.25rem; }
    .elp-hero p { margin:0; color:#64748b; font-size:.84rem; max-width:640px; }
    .elp-cari { position:relative; margin-bottom:14px; }
    .elp-cari i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94a3b8; }
    .elp-cari input { width:100%; border:1.5px solid #e2e8f0; border-radius:12px; padding:10px 14px 10px 40px; font-size:.88rem; background:#fff; }
    .elp-cari input:focus { outline:none; border-color:#7c1316; box-shadow:0 0 0 .2rem rgba(124,19,22,.10); }
    .elp-item { background:#fff; border:1px solid #eef2f7; border-radius:14px; padding:13px 16px; margin-bottom:10px; display:flex; flex-wrap:wrap; gap:12px; align-items:center; transition:.15s; }
    .elp-item:hover { border-color:#e8c2c4; box-shadow:0 6px 16px rgba(124,19,22,.07); }
    .elp-ic { width:42px; height:42px; border-radius:12px; background:#fcf0f1; color:#7c1316; display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
    .elp-tx { flex:1; min-width:220px; }
    .elp-tx b { display:block; font-size:.9rem; color:#1f2937; font-weight:700; }
    .elp-tx small { color:#64748b; font-size:.76rem; }
    .elp-chip { display:inline-flex; align-items:center; gap:4px; font-size:.7rem; font-weight:700; border-radius:20px; padding:2px 9px; margin-left:6px; text-decoration:none; }
    .elp-chip.ada { background:#dcfce7; color:#15803d; } .elp-chip.nol { background:#f1f5f9; color:#64748b; }
    .elp-aksi { display:flex; flex-wrap:wrap; gap:6px; }
    .elp-btn { display:inline-flex; align-items:center; gap:6px; white-space:nowrap; border-radius:9px; font-size:.76rem; font-weight:700; padding:6px 11px; border:1px solid #e5e7eb; background:#fff; color:#475569; text-decoration:none; line-height:1.2; }
    .elp-btn:hover { background:#fcf0f1; color:#7c1316; border-color:#ecd3d5; }
    .elp-btn.utama { background:#7c1316; color:#fff; border-color:#7c1316; }
    .elp-btn.utama:hover { background:#5f0f12; color:#fff; }
    .elp-btn.wa { color:#15803d; border-color:#bbf7d0; background:#f0fdf4; }
    .elp-btn.wa:hover { background:#16a34a; color:#fff; }
    .elp-qr { text-align:center; }
    .elp-qr img { width:240px; height:240px; }
</style>

<div class="container-fluid py-3">
    <div class="elp-hero">
        <div>
            <h4><i class="bi bi-link-45deg me-1" style="color:#7c1316;"></i>Link Evaluasi Pelatihan</h4>
            <p>Bagikan link form evaluasi ke peserta tiap pelatihan (grup WhatsApp, email, atau tampilkan QR saat penutupan). Peserta tidak melihat daftar ini — mereka hanya membuka link yang dikirim.</p>
        </div>
        <a href="{{ route('admin.evaluasi.index', ['jenis' => 'pelatihan']) }}" class="elp-btn"><i class="bi bi-bar-chart-line"></i>Hasil Evaluasi (IKM)</a>
    </div>

    <form method="GET" class="elp-cari">
        <i class="bi bi-search"></i>
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama pelatihan...">
    </form>

    @forelse($kegiatan as $k)
        @php
            $tgl = $k->tanggal_mulai ? \Carbon\Carbon::parse($k->tanggal_mulai)->isoFormat('D MMM YYYY') : '-';
            if ($k->tanggal_selesai && $k->tanggal_selesai != $k->tanggal_mulai) $tgl .= ' – ' . \Carbon\Carbon::parse($k->tanggal_selesai)->isoFormat('D MMM YYYY');
            $teksWa = "Yth. Peserta {$k->nama_kegiatan},\nmohon kesediaannya mengisi evaluasi pelatihan melalui link berikut:\n{$k->link_eval}\nTerima kasih.";
        @endphp
        <div class="elp-item">
            <div class="elp-ic"><i class="bi bi-easel2"></i></div>
            <div class="elp-tx">
                <b>{{ $k->nama_kegiatan }}</b>
                <small><i class="bi bi-calendar3 me-1"></i>{{ $tgl }}</small>
                <a href="{{ route('admin.evaluasi.index', ['jenis' => 'pelatihan', 'kegiatan_id' => $k->id]) }}" class="elp-chip {{ $k->jml_tanggapan ? 'ada' : 'nol' }}" title="Lihat hasil evaluasi pelatihan ini"><i class="bi bi-people"></i>{{ $k->jml_tanggapan }} tanggapan</a>
            </div>
            <div class="elp-aksi">
                <button type="button" class="elp-btn utama" data-salin="{{ $k->link_eval }}"><i class="bi bi-clipboard"></i><span>Salin link</span></button>
                <a href="https://wa.me/?text={{ rawurlencode($teksWa) }}" target="_blank" rel="noopener" class="elp-btn wa"><i class="bi bi-whatsapp"></i>Kirim WA</a>
                <button type="button" class="elp-btn" data-qr="{{ $k->link_eval }}" data-nama="{{ $k->nama_kegiatan }}"><i class="bi bi-qr-code"></i>QR</button>
                <a href="{{ $k->link_eval }}" target="_blank" rel="noopener" class="elp-btn"><i class="bi bi-box-arrow-up-right"></i>Buka form</a>
                @if($k->link_narasumber)
                    <button type="button" class="elp-btn" data-salin="{{ $k->link_narasumber }}" title="Link evaluasi narasumber (juga otomatis muncul setelah peserta mengisi evaluasi pelatihan)"><i class="bi bi-person-video3"></i><span>Link narasumber</span></button>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-5 bg-white rounded-4"><i class="bi bi-inbox fs-3 d-block mb-2"></i>{{ $q !== '' ? 'Pelatihan tidak ditemukan.' : 'Belum ada pelatihan.' }}</div>
    @endforelse

    <div class="mt-2">{{ $kegiatan->links() }}</div>
</div>

<div class="modal fade" id="modalQrEval" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" id="qrNama">QR Evaluasi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body elp-qr">
                <div id="qrBox" class="d-inline-block p-2 bg-white"></div>
                <div class="small text-muted mt-2">Pindai untuk membuka form evaluasi</div>
                <button type="button" class="elp-btn mt-3" id="qrUnduh"><i class="bi bi-download"></i>Unduh QR</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/cdn/cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js') }}"></script>
<script>
document.addEventListener('click', function (e) {
    var s = e.target.closest('[data-salin]');
    if (s) {
        var url = s.dataset.salin, sp = s.querySelector('span'), awal = sp ? sp.textContent : '';
        var ok = function () { if (sp) { sp.textContent = 'Tersalin!'; setTimeout(function () { sp.textContent = awal; }, 1500); } };
        if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(url).then(ok, function () { prompt('Salin link:', url); });
        else prompt('Salin link:', url);
        return;
    }
    var q = e.target.closest('[data-qr]');
    if (q) {
        var box = document.getElementById('qrBox');
        box.innerHTML = '';
        document.getElementById('qrNama').textContent = q.dataset.nama;
        if (window.QRCode) new QRCode(box, { text: q.dataset.qr, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M });
        else box.textContent = q.dataset.qr;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQrEval')).show();
    }
});
document.getElementById('qrUnduh').addEventListener('click', function () {
    var c = document.querySelector('#qrBox canvas'), img = document.querySelector('#qrBox img');
    var src = c ? c.toDataURL('image/png') : (img ? img.src : null);
    if (!src) return;
    var a = document.createElement('a');
    a.href = src; a.download = 'qr-evaluasi-' + document.getElementById('qrNama').textContent.toLowerCase().replace(/[^a-z0-9]+/g, '-').slice(0, 60) + '.png';
    a.click();
});
</script>
@endsection
