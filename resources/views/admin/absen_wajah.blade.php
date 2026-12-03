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
                    <div class="aw-item">
                        @if ($w->foto_path)
                            <img src="{{ route('admin.absen_wajah.foto', $w) }}" alt="" loading="lazy">
                        @else
                            <div class="aw-kosong"><i class="bi bi-person"></i></div>
                        @endif
                        <div class="aw-nama" title="{{ optional($w->user)->email }}">{{ optional($w->user)->name ?? '(akun terhapus)' }}</div>
                        <small>{{ $w->created_at->translatedFormat('d M Y H:i') }}</small>
                        <form method="POST" action="{{ route('admin.absen_wajah.reset', $w) }}" onsubmit="return confirm('Hapus pendaftaran wajah {{ e(optional($w->user)->name) }}? Ia harus mendaftar ulang sebelum bisa absen.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger w-100 mt-1"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                        </form>
                    </div>
                @endforeach
            </div>
            <div class="mt-3">{{ $wajah->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .pe-wrap { max-width: 1100px; margin: 8px auto 24px; }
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
    .aw-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; }
    .aw-item { border: 1px solid #f1e4e4; border-radius: 12px; padding: 8px; text-align: center; min-width: 0; }
    .aw-item img, .aw-kosong { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 8px; background: #f6f0f0; }
    .aw-kosong { display: grid; place-items: center; font-size: 2rem; color: #c9b5b5; }
    .aw-nama { font-weight: 600; font-size: .8rem; margin-top: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .aw-item small { color: #999; font-size: .7rem; }
</style>
@endpush

@push('scripts')
<script>
    document.getElementById('ambang').addEventListener('input', function () {
        document.getElementById('ambangNilai').textContent = parseFloat(this.value).toFixed(2);
    });
</script>
@endpush
