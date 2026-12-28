@extends('layouts.app')

@section('title', 'Absen Wajah')

@section('content')
<div class="pe-wrap">
    <div class="pe-head">
        <div class="pe-ikon"><i class="bi bi-person-bounding-box"></i></div>
        <div>
            <h1>Absen Wajah</h1>
            <p>Selfie saat absen dicocokkan otomatis dengan wajah terdaftar, ditambah gerakan menoleh agar tidak bisa memakai foto. Lokasi &amp; HP terdaftar tetap dicek.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex gap-2"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div></div>
    @endif
    @error('aktif')
        <div class="alert alert-danger d-flex gap-2"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $message }}</div></div>
    @enderror

    <div class="pe-status">
        <div><span>Status</span>
            @if (!$aktif)
                <b class="text-secondary">Nonaktif</b>
            @elseif ($wajib)
                <b class="text-success">Aktif &middot; wajib selfie</b>
            @else
                <b class="text-warning">Masa transisi</b>
                <small class="text-muted">Wajib daftar wajah; selfie wajib mulai {{ \Carbon\Carbon::parse($wajibMulai)->translatedFormat('d M Y') }}</small>
            @endif
        </div>
        <div><span>Layanan pencocok wajah</span><b class="{{ $layananHidup ? 'text-success' : 'text-danger' }}">{{ $layananHidup ? 'Berjalan' : 'Tidak terhubung' }}</b>
            @unless ($adaToken)<small class="text-danger">FACE_SERVICE_TOKEN belum diisi di .env</small>@endunless
        </div>
        <div><span>Mahasiswa aktif sudah daftar wajah</span><b>{{ $jumlahSudah }} / {{ $jumlahAktif }}</b></div>
        <div><span>Absen wajah hari ini</span><b>{{ (int) ($statHariIni['cocok'] ?? 0) }} cocok</b>
            @if (($statHariIni['tidak_terverifikasi'] ?? 0) > 0)<small class="text-warning">{{ $statHariIni['tidak_terverifikasi'] }} belum terverifikasi (layanan mati)</small>@endif
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('admin.absen_wajah.update') }}" class="pe-card h-100">
                @csrf @method('PUT')
                <h2><i class="bi bi-sliders me-1"></i> Pengaturan</h2>
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="aktif" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1" {{ $aktif ? 'checked' : '' }}>
                    <label class="form-check-label" for="aktif">Aktifkan absen wajah untuk semua mahasiswa magang</label>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="wajib_mulai">Selfie wajib mulai tanggal</label>
                    <input type="date" class="form-control @error('wajib_mulai') is-invalid @enderror" id="wajib_mulai" name="wajib_mulai" value="{{ old('wajib_mulai', $wajibMulai) }}">
                    @error('wajib_mulai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Sebelum tanggal ini: mahasiswa <b>wajib daftar wajah</b>, tapi boleh memilih absen dengan atau tanpa selfie. Kosongkan bila langsung wajib.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="ambang">Ambang kecocokan: <b id="ambangNilai">{{ number_format($ambang, 2) }}</b></label>
                    <input type="range" class="form-range" id="ambang" name="ambang" min="0.30" max="0.60" step="0.01" value="{{ $ambang }}">
                    <div class="form-text">Makin tinggi makin ketat (lebih sulit ditipu, tapi lebih sering gagal di cahaya buruk). Disarankan 0,38–0,45. Default {{ \App\Support\AbsenWajah::AMBANG_DEFAULT }}.</div>
                </div>
                <button class="btn pe-btn w-100" type="submit"><i class="bi bi-check2-circle me-1"></i> Simpan</button>
                @if ($diubahAt)<div class="form-text text-center mt-2">Terakhir diubah {{ \Carbon\Carbon::parse($diubahAt)->translatedFormat('d M Y H:i') }}</div>@endif
            </form>
        </div>
        <div class="col-lg-6">
            <div class="pe-card pe-panduan h-100">
                <h2><i class="bi bi-info-circle me-1"></i> Cara kerja</h2>
                <ol>
                    <li>Mahasiswa membuka kartu absen dari HP yang sudah dikunci, menyetujui penggunaan data wajah, lalu mendaftarkan wajah (sekali).</li>
                    <li>Saat absen: GPS dicek, lalu kamera mengambil selfie lurus + selfie menoleh ke arah acak. Selama masa transisi mahasiswa boleh mematikan pilihan <i>Pakai verifikasi wajah</i>.</li>
                    <li>Server mencocokkan selfie dengan wajah terdaftar. Bila tidak cocok, absen ditolak.</li>
                    <li>Bila layanan wajah mati, absen tetap diterima dan ditandai <i>belum terverifikasi</i>.</li>
                </ol>
                <p class="mb-0 small text-muted">Foto disimpan di folder privat server, hanya bisa dilihat admin, pemilik, karu ruangan terkait, dan kampus asal.</p>
            </div>
        </div>
    </div>

    <div class="pe-card mb-3">
        <h2><i class="bi bi-shield-slash me-1"></i> Pengecualian Absen Wajah <span class="awr-chip off">{{ $pengecualian->count() }}</span></h2>
        <p class="small text-muted mb-3">Untuk mahasiswa yang kamera HP-nya tidak bisa dipakai browser. Mereka absen tanpa selfie dan tanpa daftar wajah; lokasi &amp; HP terdaftar tetap dicek. Absennya ditandai <i>dikecualikan admin</i>.</p>
        <form method="POST" action="{{ route('admin.absen_wajah.kecualikan') }}" class="row g-2 align-items-end mb-3">
            @csrf
            <div class="col-md-5">
                <label class="form-label small mb-1" for="kecualiMhs">Mahasiswa</label>
                <select id="kecualiMhs" name="user_id" class="form-select" required>
                    <option value="">Pilih mahasiswa aktif...</option>
                    @php $sudahKecuali = $pengecualian->pluck('user_id')->all(); @endphp
                    @foreach ($pilihanMhs as $m)
                        @unless (in_array($m->user_id, $sudahKecuali))
                            <option value="{{ $m->user_id }}">{{ $m->nm_mahasiswa }}</option>
                        @endunless
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small mb-1" for="kecualiAlasan">Alasan</label>
                <input id="kecualiAlasan" name="alasan" class="form-control" maxlength="200" required placeholder="mis. kamera iPhone tidak bisa dibuka di browser">
            </div>
            <div class="col-md-2"><button class="btn pe-btn w-100" type="submit">Kecualikan</button></div>
        </form>
        @if ($pengecualian->isNotEmpty())
            <div class="awr-list">
                @foreach ($pengecualian as $k)
                    <div class="awr-row justify-content-between">
                        <div class="min-w-0">
                            <div class="fw-semibold small">{{ $k->nama }}</div>
                            <div class="small text-muted">{{ $k->alasan }} &middot; sejak {{ \Carbon\Carbon::parse($k->at)->translatedFormat('d M Y H:i') }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.absen_wajah.hapus_kecuali', $k->user_id) }}" data-pesan="Cabut pengecualian {{ $k->nama }}? Ia kembali wajib absen wajah." onsubmit="return confirm(this.dataset.pesan)">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger text-nowrap"><i class="bi bi-x-lg"></i> Cabut</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="pe-card">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <h2 class="mb-0"><i class="bi bi-people me-1"></i> Wajah Terdaftar</h2>
            <form method="GET" class="d-flex gap-2">
                <input type="search" name="cari" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Cari nama / email">
                <button class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
        </div>
        @if ($wajah->isEmpty())
            <p class="text-muted small mb-0">Belum ada wajah terdaftar.</p>
        @else
            <div class="aw-grid">
                @foreach ($wajah as $w)
                    <button type="button" class="aw-item" data-riwayat="{{ route('admin.absen_wajah.riwayat', $w) }}" title="{{ optional($w->user)->email }} — klik untuk lihat riwayat">
                        @if ($w->foto_path)
                            <img src="{{ route('admin.absen_wajah.foto', $w) }}" alt="" loading="lazy">
                        @else
                            <div class="aw-kosong"><i class="bi bi-person"></i></div>
                        @endif
                        <div class="aw-nama">{{ optional($w->user)->name ?? '(akun terhapus)' }}</div>
                        <small>{{ $w->created_at->translatedFormat('d M Y H:i') }}</small>
                    </button>
                @endforeach
            </div>
            <div class="mt-3">{{ $wajah->links() }}</div>
        @endif
    </div>
</div>

<div class="modal fade" id="modalRiwayatWajah" tabindex="-1" aria-labelledby="judulRiwayatWajah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px;">
            <div class="modal-header py-2">
                <h5 class="modal-title fs-6 fw-bold" id="judulRiwayatWajah" style="color:#7c1316;"><i class="bi bi-clock-history me-1"></i> Riwayat Absen Wajah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="isiRiwayatWajah"></div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css') }}" rel="stylesheet">
<style>
    .pe-wrap { width: 100%; margin: 8px 0 24px; }
    .pe-head { display: flex; gap: 14px; align-items: center; margin-bottom: 18px; }
    .pe-head h1 { font-size: 1.3rem; font-weight: 700; margin: 0; }
    .pe-head p { margin: 2px 0 0; color: #777; font-size: .9rem; }
    .pe-ikon { width: 48px; height: 48px; flex: 0 0 48px; border-radius: 12px; background: #fcf0f1; color: #7c1316; display: grid; place-items: center; font-size: 1.4rem; }
    .pe-status { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 16px; }
    .pe-status > div { background: #fff; border: 1px solid #f1e4e4; border-radius: 12px; padding: 10px 14px; min-width: 0; }
    .pe-status span { display: block; font-size: .75rem; color: #888; }
    .pe-status b { display: block; font-size: .95rem; }
    .pe-status small { display: block; font-size: .72rem; }
    .pe-card { background: #fff; border: 1px solid #f1e4e4; border-radius: 16px; padding: 20px; box-shadow: 0 6px 24px rgba(124, 19, 22, .06); }
    .pe-card h2 { font-size: 1rem; font-weight: 700; margin-bottom: 14px; color: #7c1316; }
    .pe-card .form-label { font-weight: 600; font-size: .88rem; }
    .pe-btn { background: #7c1316; color: #fff; font-weight: 600; padding: 10px; border-radius: 10px; }
    .pe-btn:hover { background: #a3191d; color: #fff; }
    .pe-panduan ol { padding-left: 18px; font-size: .86rem; margin-bottom: 10px; }
    .pe-panduan li { margin-bottom: 4px; }
    .form-check-input:checked { background-color: #7c1316; border-color: #7c1316; }
    .form-range::-webkit-slider-thumb { background: #7c1316; }
    /* 24 per halaman: kolom 8/6/4/3 selalu membagi habis 24 -> tidak ada baris bolong */
    .aw-grid { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 1599.98px) { .aw-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
    @media (max-width: 1099.98px) { .aw-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .pe-card { min-width: 0; }
    .aw-item { display: block; width: 100%; background: #fff; border: 1px solid #f1e4e4; border-radius: 14px; padding: 14px 8px 10px; text-align: center; min-width: 0; cursor: pointer; transition: border-color .15s, box-shadow .15s, transform .15s; }
    .aw-item:hover, .aw-item:focus-visible { border-color: #d9a5a7; box-shadow: 0 6px 18px rgba(124, 19, 22, .10); transform: translateY(-2px); outline: none; }
    .aw-item img, .aw-kosong { display: block; width: 104px; height: 104px; margin: 0 auto; object-fit: cover; border-radius: 50%; background: #f6f0f0; border: 3px solid #fcf0f1; }
    .aw-kosong { display: grid; place-items: center; font-size: 1.8rem; color: #c9b5b5; }
    .aw-nama { font-weight: 600; font-size: .82rem; margin-top: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #1f2937; }
    .aw-item small { color: #999; font-size: .72rem; }
    @media (max-width: 575.98px) {
        .aw-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .aw-item { padding: 10px 4px 8px; }
        .aw-item img, .aw-kosong { width: 72px; height: 72px; }
    }
    /* modal riwayat */
    .awr-head { display: flex; gap: 12px; align-items: center; margin-bottom: 12px; }
    .awr-ref { width: 72px; height: 72px; flex: 0 0 72px; border-radius: 50%; object-fit: cover; border: 3px solid #fcf0f1; }
    .awr-ringkas { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .awr-chip { font-size: .72rem; font-weight: 600; padding: 3px 10px; border-radius: 999px; }
    .awr-chip.ok { background: #dcfce7; color: #15803d; }
    .awr-chip.warn { background: #fef3c7; color: #b45309; }
    .awr-chip.off { background: #f3f4f6; color: #6b7280; }
    .awr-list { display: flex; flex-direction: column; gap: 6px; }
    .awr-row { display: flex; gap: 10px; align-items: center; padding: 6px; border: 1px solid #f3eaea; border-radius: 10px; }
    .awr-foto { width: 46px; height: 46px; flex: 0 0 46px; border-radius: 10px; object-fit: cover; border: 2px solid #e5e7eb; display: grid; place-items: center; color: #9ca3af; background: #f9fafb; }
    .awr-foto.ok { border-color: #22c55e; } .awr-foto.warn { border-color: #f59e0b; }
    .min-w-0 { min-width: 0; }
    .awr-row:has(a[href]) { cursor: pointer; } .awr-row:has(a[href]):hover { background: #fdf4f4; }
    .aw-lb { position: fixed; inset: 0; z-index: 2000; background: rgba(17,17,17,.82); display: flex; align-items: center; justify-content: center; padding: 20px; cursor: zoom-out; }
    .aw-lb[hidden] { display: none; }
    .aw-lb-box { background: #fff; border-radius: 18px; overflow: hidden; max-width: 380px; width: 100%; }
    .aw-lb-box img { width: 100%; display: block; background: #f3f4f6; }
    .aw-lb-cap { padding: 10px 14px; font-weight: 600; font-size: .88rem; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js') }}"></script>
<script>
    new TomSelect('#kecualiMhs', { maxOptions: 400 });
    document.getElementById('ambang').addEventListener('input', function () {
        document.getElementById('ambangNilai').textContent = parseFloat(this.value).toFixed(2);
    });
    (function () {
        var el = document.getElementById('modalRiwayatWajah'), isi = document.getElementById('isiRiwayatWajah'), modal = null;
        document.querySelectorAll('.aw-item[data-riwayat]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                modal = modal || new bootstrap.Modal(el);
                isi.innerHTML = '<div class="text-center text-muted py-5"><div class="spinner-border spinner-border-sm me-2"></div>Memuat riwayat…</div>';
                modal.show();
                fetch(btn.dataset.riwayat, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
                    .then(function (h) { isi.innerHTML = h; })
                    .catch(function () { isi.innerHTML = '<div class="alert alert-danger small mb-0">Gagal memuat riwayat. Muat ulang halaman lalu coba lagi.</div>'; });
            });
        });
        // Klik selfie di riwayat -> tampil besar di atas modal
        var lb = document.createElement('div');
        lb.className = 'aw-lb'; lb.hidden = true;
        lb.innerHTML = '<div class="aw-lb-box"><img alt="Selfie absen"><div class="aw-lb-cap"></div></div>';
        document.body.appendChild(lb);
        lb.addEventListener('click', function () { lb.hidden = true; });
        isi.addEventListener('click', function (e) {
            var a = e.target.closest('.awr-row');
            if (!a || !a.querySelector('a[href]')) return;
            e.preventDefault();
            lb.querySelector('img').src = a.querySelector('a[href]').href;
            lb.querySelector('.aw-lb-cap').textContent = a.querySelector('.fw-semibold').textContent;
            lb.hidden = false;
        });
    })();
</script>
@endpush
