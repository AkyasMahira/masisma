@extends('layouts.app')

@section('title', 'Ajukan Perpanjangan MoU')

@section('content')
@php
    // Isian & gaya disamakan dengan form pengajuan MoU publik (mou/public_create), terisi dari data MoU saat ini
    $opsiJenis = ['Instansi Pemerintah', 'Instansi Swasta', 'Instansi Internasional', 'Lainnya'];
    $jenisLama = (string) $mou->jenis_instansi;
    $jenisCocok = collect($opsiJenis)->first(fn ($o) => strcasecmp($o, str_replace('_', ' ', $jenisLama)) === 0
        || strcasecmp('Instansi ' . str_replace('_', ' ', $jenisLama), $o) === 0);
    $jenisAwal = old('jenis_instansi', $jenisCocok ?: ($jenisLama !== '' ? 'Lainnya' : ''));
    $jenisLainnyaAwal = old('jenis_instansi_lainnya', $jenisCocok ? $mou->jenis_instansi_lainnya : ($jenisLama !== '' ? ($mou->jenis_instansi_lainnya ?: $jenisLama) : ''));
    $akhirLama = $mou->tanggal_keluar ? \Carbon\Carbon::parse($mou->tanggal_keluar) : null;
@endphp
<style>
    .pf-page { --custom-maroon:#7c1316; --custom-maroon-light:#a3191d; --custom-maroon-subtle:#fcf0f1; --text-dark:#1f2937; --card-radius:16px; --transition:.3s ease; }
    .pf-page .form-card { border:none; border-radius:var(--card-radius); box-shadow:0 10px 30px rgba(0,0,0,.08); background:#fff; overflow:hidden; height:100%; }
    .pf-page .pf-head { background:var(--custom-maroon) !important; padding:1.5rem; color:#fff; border-bottom:4px solid var(--custom-maroon-light); }

    .pf-page .alur-box { position:relative; overflow:hidden; background:linear-gradient(160deg,#ffffff 0%,#fff7f7 55%,#f5f7ff 100%); border-radius:20px; box-shadow:0 12px 30px rgba(124,19,22,.10); padding:1.4rem 1.3rem .6rem; margin-bottom:1.5rem; }
    .pf-page .alur-box::before, .pf-page .alur-box::after { content:""; position:absolute; border-radius:50%; filter:blur(2px); opacity:.5; pointer-events:none; animation:alurMelayang 9s ease-in-out infinite; }
    .pf-page .alur-box::before { width:140px; height:140px; right:-50px; top:-50px; background:radial-gradient(circle,#ffd6d8,transparent 70%); }
    .pf-page .alur-box::after { width:120px; height:120px; left:-40px; bottom:-40px; background:radial-gradient(circle,#d7e3ff,transparent 70%); animation-delay:-4s; }
    @keyframes alurMelayang { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-12px,14px); } }
    .pf-page .alur-judul { display:flex; align-items:center; gap:.8rem; margin-bottom:1rem; position:relative; z-index:1; }
    .pf-page .alur-judul-ikon { width:48px; height:48px; flex:0 0 48px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.4rem; color:#fff; background:linear-gradient(135deg,#7c1316,#e0484d); box-shadow:0 8px 18px rgba(124,19,22,.35); animation:alurDenyut 2.6s ease-in-out infinite; }
    @keyframes alurDenyut { 0%,100% { transform:scale(1) rotate(0); } 50% { transform:scale(1.07) rotate(-4deg); } }
    .pf-page .alur-judul-teks .t1 { font-weight:800; color:var(--custom-maroon); line-height:1.25; }
    .pf-page .alur-judul-teks .t2 { font-size:.8rem; color:#6b7280; letter-spacing:.3px; }
    .pf-page .alur-moa { position:relative; z-index:1; display:flex; gap:.75rem; align-items:flex-start; background:linear-gradient(135deg,#fff4e5,#ffe9ec); border:1px dashed #f3a6ad; border-radius:14px; padding:.85rem 1rem; font-size:.85rem; line-height:1.55; color:#5b1a1c; margin-bottom:1.2rem; }
    .pf-page .alur-moa-ikon { flex:0 0 34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#f59e0b,#f97316); color:#fff; font-size:1rem; box-shadow:0 4px 10px rgba(249,115,22,.35); }
    .pf-page .alur-langkah { list-style:none; padding:0; margin:0; position:relative; z-index:1; }
    .pf-page .alur-langkah li { --w1:#7c1316; --w2:#e0484d; display:flex; gap:.9rem; position:relative; padding-bottom:1rem; opacity:0; transform:translateX(-18px); }
    .pf-page .alur-langkah.tampil li { animation:alurMasuk .6s cubic-bezier(.2,.8,.2,1) forwards; animation-delay:calc(var(--i) * .15s); }
    @keyframes alurMasuk { to { opacity:1; transform:none; } }
    .pf-page .alur-langkah li:nth-child(1) { --w1:#2563eb; --w2:#38bdf8; }
    .pf-page .alur-langkah li:nth-child(2) { --w1:#16a34a; --w2:#4ade80; }
    .pf-page .alur-langkah li:nth-child(3) { --w1:#d97706; --w2:#fbbf24; }
    .pf-page .alur-langkah li:nth-child(4) { --w1:#7c3aed; --w2:#c084fc; }
    .pf-page .alur-langkah li:nth-child(5) { --w1:#be123c; --w2:#fb7185; }
    .pf-page .alur-langkah li:not(:last-child)::before { content:""; position:absolute; left:25px; top:54px; bottom:4px; width:3px; border-radius:3px; background:linear-gradient(var(--w2),#e5e7eb); transform-origin:top; transform:scaleY(0); }
    .pf-page .alur-langkah.tampil li:not(:last-child)::before { animation:alurGaris .5s ease forwards; animation-delay:calc(var(--i) * .15s + .35s); }
    @keyframes alurGaris { to { transform:scaleY(1); } }
    .pf-page .alur-ikon { position:relative; flex:0 0 52px; height:52px; border-radius:16px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.35rem; background:linear-gradient(135deg,var(--w1),var(--w2)); box-shadow:0 8px 16px -4px var(--w1); transition:transform .3s ease; }
    .pf-page .alur-ikon::after { content:""; position:absolute; inset:-5px; border-radius:20px; border:2px solid var(--w2); opacity:0; animation:alurRiak 2.8s ease-out infinite; animation-delay:calc(var(--i) * .5s); }
    @keyframes alurRiak { 0% { opacity:.7; transform:scale(.9); } 70%,100% { opacity:0; transform:scale(1.25); } }
    .pf-page .alur-no { position:absolute; top:-7px; right:-7px; width:22px; height:22px; border-radius:50%; background:#fff; color:var(--w1); font-size:.72rem; font-weight:800; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,.18); }
    .pf-page .alur-isi { flex:1; background:#fff; border-radius:14px; padding:.7rem .9rem; border:1px solid #f1f1f4; border-left:4px solid var(--w1); box-shadow:0 3px 10px rgba(17,24,39,.05); transition:transform .25s ease, box-shadow .25s ease; }
    .pf-page .alur-langkah li:hover .alur-isi { transform:translateX(4px); box-shadow:0 10px 22px -6px rgba(17,24,39,.18); }
    .pf-page .alur-langkah li:hover .alur-ikon { transform:translateY(-3px) rotate(-6deg) scale(1.05); }
    .pf-page .alur-label { font-size:.68rem; font-weight:800; letter-spacing:.8px; text-transform:uppercase; color:var(--w1); }
    .pf-page .alur-nama { font-weight:800; color:var(--text-dark); margin:.05rem 0 .2rem; }
    .pf-page .alur-teks { font-size:.86rem; color:#4b5563; line-height:1.5; }
    .pf-page .alur-teks b { color:var(--w1); }
    @media (prefers-reduced-motion: reduce) {
        .pf-page .alur-langkah li, .pf-page .alur-langkah li::before { opacity:1 !important; transform:none !important; animation:none !important; }
        .pf-page .alur-ikon::after, .pf-page .alur-judul-ikon, .pf-page .alur-box::before, .pf-page .alur-box::after { animation:none !important; }
    }

    .pf-page .contact-box { background:#fff; border-left:5px solid var(--custom-maroon); border-radius:10px; padding:1.5rem; box-shadow:0 4px 12px rgba(0,0,0,.05); display:flex; align-items:center; gap:1rem; position:relative; }
    .pf-page .contact-icon { width:50px; height:50px; background:var(--custom-maroon-subtle); color:var(--custom-maroon); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
    .pf-page .mou-lama { background:#fff; border-radius:14px; border:1px solid #eef2f6; padding:1rem 1.2rem; margin-bottom:1.5rem; box-shadow:0 4px 12px rgba(0,0,0,.04); }

    .pf-page .form-label { font-weight:600; color:var(--text-dark); font-size:.9rem; margin-bottom:.5rem; }
    .pf-page .input-group-text { background-color:#f8f9fa; border-right:none; color:var(--custom-maroon); border-top-left-radius:10px; border-bottom-left-radius:10px; }
    .pf-page .input-group .form-control, .pf-page .input-group .form-select { border-left:none; border-radius:0 10px 10px 0; padding:.7rem 1rem; border-color:#dee2e6; box-shadow:none !important; transition:border-color .2s; }
    .pf-page .form-select.solo { border-radius:10px; padding:.7rem 1rem; box-shadow:none !important; }
    .pf-page .form-control:focus, .pf-page .form-select:focus { border-color:var(--custom-maroon-light); }
    .pf-page .btn-maroon { background-color:var(--custom-maroon); color:#fff; border:none; padding:.8rem 2rem; border-radius:50px; font-weight:600; transition:var(--transition); }
    .pf-page .btn-maroon:hover { background-color:var(--custom-maroon-light); color:#fff; box-shadow:0 4px 12px rgba(124,19,22,.3); }
    .pf-page .pmou-chip { border:1px solid #e2e8f0; background:#fff; border-radius:20px; font-size:.72rem; font-weight:700; padding:3px 10px; color:#475569; }
    .pf-page .pmou-chip:hover { border-color:var(--custom-maroon); color:var(--custom-maroon); }
    .pf-page .berkas-lama { font-size:.75rem; }
</style>

<div class="container-fluid px-md-4 mt-3 mb-5 pf-page">
    <div class="row g-4">

        {{-- KOLOM KIRI: INFO & ALUR --}}
        <div class="col-lg-5">
            <div class="mb-4">
                <a href="{{ route('instansi.mou') }}" class="btn btn-light btn-sm rounded-pill fw-semibold mb-3"><i class="bi bi-arrow-left me-1"></i> Kembali ke MoU / PKS</a>
                <h2 class="fw-bold text-dark mb-3">Formulir Perpanjangan Nota Kesepahaman</h2>
                <h5 class="text-muted fw-normal mb-3">Tim Diklat RSUD SLG Kediri</h5>
                <p class="text-secondary" style="line-height:1.6;">
                    Yth. Bapak/Ibu Mitra Tim Diklat RSUD SLG Kediri. <br>
                    Isian di samping sudah terisi dari data MoU yang berlaku saat ini. Mohon periksa dan perbarui bila ada perubahan, isi usulan masa berlaku baru, lalu unggah surat permohonan perpanjangan.
                    <strong>Bagi Institusi di luar Kabupaten Kediri, harus memiliki MoU dengan Pemerintah Kabupaten Kediri.</strong>
                </p>
            </div>

            <div class="mou-lama">
                <div class="small text-muted fw-bold text-uppercase mb-1">MoU yang berlaku saat ini</div>
                <div class="fw-bold text-dark">{{ $mou->nama_instansi ?: $mou->nama_universitas }}</div>
                <div class="small text-muted">
                    {{ $mou->tanggal_masuk ? \Carbon\Carbon::parse($mou->tanggal_masuk)->translatedFormat('d M Y') : '-' }}
                    s/d {{ $akhirLama ? $akhirLama->translatedFormat('d M Y') : '-' }}
                    @if($mou->no_pks) · No. PKS {{ $mou->no_pks }} @endif
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label text-uppercase text-muted small fw-bold">Alur Perpanjangan</label>
                <div class="alur-box">
                    <div class="alur-judul">
                        <div class="alur-judul-ikon"><i class="bi bi-arrow-repeat"></i></div>
                        <div class="alur-judul-teks">
                            <div class="t1">Alur Perpanjangan Nota Kesepahaman (MoU)</div>
                            <div class="t2">Unit Diklat RSUD SLG Kediri &middot; 5 langkah</div>
                        </div>
                    </div>
                    <div class="alur-moa">
                        <div class="alur-moa-ikon"><i class="bi bi-lightbulb-fill"></i></div>
                        <div>Ajukan perpanjangan <strong>sebelum MoU berakhir</strong>. Setelah MoU berakhir, booking ruangan dan pendaftaran mahasiswa baru tidak dapat diproses sampai perpanjangan disetujui.</div>
                    </div>
                    @php
                        $alur = [
                            ['bi-ui-checks', 'Mengisi Formulir', 'Periksa data instansi, isi <b>usulan masa berlaku</b> baru dan unggah berkas melalui <b>SINDIKAT</b>.'],
                            ['bi-whatsapp', 'Konfirmasi WhatsApp', 'Setelah terkirim, tekan tombol <b>Konfirmasi via WhatsApp</b> untuk mengabari PIC MoU Diklat.'],
                            ['bi-search', 'Pemeriksaan Diklat', 'Tim Diklat memeriksa data dan berkas di SINDIKAT, bila perlu diteruskan ke <b>Bagian Legal</b>.'],
                            ['bi-patch-check-fill', 'ACC Perpanjangan', 'Setelah di-ACC, masa berlaku MoU di akun instansi <b>otomatis diperbarui</b>.'],
                            ['bi-chat-dots-fill', 'Kabar via WhatsApp', 'PIC MoU Diklat mengabari PIC instansi lewat <b>WhatsApp</b> untuk tindak lanjut penandatanganan.'],
                        ];
                    @endphp
                    <ol class="alur-langkah" id="alurLangkah">
                        @foreach ($alur as $i => [$ikon, $judul, $isi])
                            <li style="--i: {{ $i }}">
                                <div class="alur-ikon"><i class="bi {{ $ikon }}"></i><span class="alur-no">{{ $i + 1 }}</span></div>
                                <div class="alur-isi">
                                    <div class="alur-label">Langkah {{ $i + 1 }}</div>
                                    <div class="alur-nama">{{ $judul }}</div>
                                    <div class="alur-teks">{!! $isi !!}</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>

            <div class="contact-box">
                <div class="contact-icon"><i class="bi bi-whatsapp"></i></div>
                <div>
                    <p class="mb-1 text-muted small fw-bold text-uppercase">Butuh Bantuan Koordinasi?</p>
                    <h6 class="fw-bold mb-1">Contact Person – Diklat RSUD Simpang Lima Gumul</h6>
                    <a href="https://wa.me/{{ \App\Models\MouPerpanjangan::WA_DIKLAT }}" target="_blank" rel="noopener" class="text-decoration-none text-dark stretched-link">0822 4541 5977</a>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: FORMULIR --}}
        <div class="col-lg-7">
            <div class="form-card">
                <div class="pf-head">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-arrow-repeat me-2"></i> Form Isian Perpanjangan MoU</h5>
                    <p class="mb-0 small opacity-75">Mohon lengkapi data di bawah ini dengan benar.</p>
                </div>

                <div class="card-body p-4 p-md-5">
                    @if ($errors->any())
                        <div class="alert alert-danger rounded-3 shadow-sm mb-4">
                            <h6 class="alert-heading fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Perhatian</h6>
                            <ul class="mb-0 small ps-3">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('instansi.mou.perpanjangan.store') }}" method="POST" enctype="multipart/form-data" id="formPerpanjangan">
                        @csrf

                        {{-- SEKSI 1: INFORMASI INSTANSI --}}
                        <h6 class="text-muted text-uppercase fw-bold mb-3 border-bottom pb-2">Informasi Instansi</h6>

                        <div class="mb-3">
                            <label class="form-label">Nama Instansi <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control @error('nama_instansi') is-invalid @enderror" name="nama_instansi" maxlength="255" required
                                       value="{{ old('nama_instansi', $mou->nama_instansi ?: $mou->nama_universitas) }}" placeholder="Contoh: Universitas Teknologi...">
                            </div>
                            @error('nama_instansi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jenis Instansi <span class="text-danger">*</span></label>
                            <select name="jenis_instansi" id="jenis_instansi" class="form-select solo @error('jenis_instansi') is-invalid @enderror" required>
                                <option value="">-- Pilih Jenis Instansi --</option>
                                @foreach ($opsiJenis as $o)
                                    <option value="{{ $o }}" @selected($jenisAwal === $o)>{{ $o }}</option>
                                @endforeach
                            </select>
                            @error('jenis_instansi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div id="jenisInstansiLainnyaWrapper" class="mb-3" style="display:none;">
                            <label class="form-label">Sebutkan Jenis Instansi</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-buildings"></i></span>
                                <input type="text" class="form-control @error('jenis_instansi_lainnya') is-invalid @enderror" name="jenis_instansi_lainnya" maxlength="255" value="{{ $jenisLainnyaAwal }}">
                            </div>
                            @error('jenis_instansi_lainnya')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alamat Instansi</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" class="form-control @error('alamat_instansi') is-invalid @enderror" name="alamat_instansi" maxlength="1024"
                                       value="{{ old('alamat_instansi', $mou->alamat_instansi) }}" placeholder="Alamat lengkap instansi">
                            </div>
                            @error('alamat_instansi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nomor PKS (RSUD)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-hash"></i></span>
                                    <input type="text" class="form-control @error('no_pks') is-invalid @enderror" name="no_pks" maxlength="255"
                                           value="{{ old('no_pks') }}" placeholder="{{ $mou->no_pks ? 'Lama: ' . $mou->no_pks : 'Nomor PKS RSUD (bila ada)' }}">
                                </div>
                                @error('no_pks')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nomor PKS (Instansi)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                                    <input type="text" class="form-control @error('no_pks_instansi') is-invalid @enderror" name="no_pks_instansi" maxlength="255"
                                           value="{{ old('no_pks_instansi') }}" placeholder="{{ $mou->no_pks_instansi ? 'Lama: ' . $mou->no_pks_instansi : 'Nomor PKS Instansi' }}">
                                </div>
                                @error('no_pks_instansi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar-plus"></i></span>
                                    <input type="date" id="tglMasuk" class="form-control @error('tanggal_masuk') is-invalid @enderror" name="tanggal_masuk" required
                                           value="{{ old('tanggal_masuk', $mulaiDefault->format('Y-m-d')) }}">
                                </div>
                                <small class="text-muted d-block mt-1">Usulan mulai berlaku MoU baru{{ $akhirLama ? ' (MoU lama berakhir ' . $akhirLama->translatedFormat('d M Y') . ')' : '' }}.</small>
                                @error('tanggal_masuk')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Keluar <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
                                    <input type="date" id="tglKeluar" class="form-control @error('tanggal_keluar') is-invalid @enderror" name="tanggal_keluar" required
                                           value="{{ old('tanggal_keluar') }}">
                                </div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @foreach ([1, 3, 5] as $th)<button type="button" class="pmou-chip" data-tahun="{{ $th }}">{{ $th }} tahun</button>@endforeach
                                </div>
                                @error('tanggal_keluar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rencana Kerja Sama</label>
                            <div class="input-group">
                                <span class="input-group-text align-items-start pt-3"><i class="bi bi-clipboard-data"></i></span>
                                <textarea class="form-control @error('rencana_kerja_sama') is-invalid @enderror" name="rencana_kerja_sama" rows="3" maxlength="5000"
                                          placeholder="Deskripsi singkat rencana kerja sama">{{ old('rencana_kerja_sama', $mou->rencana_kerja_sama) }}</textarea>
                            </div>
                            @error('rencana_kerja_sama')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama PIC Instansi <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control @error('nama_pic_instansi') is-invalid @enderror" name="nama_pic_instansi" maxlength="255" required
                                           value="{{ old('nama_pic_instansi', $mou->nama_pic_instansi) }}">
                                </div>
                                @error('nama_pic_instansi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nomor Kontak PIC (WhatsApp) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-telephone-fill"></i></span>
                                    <input type="text" class="form-control @error('nomor_kontak_pic') is-invalid @enderror" name="nomor_kontak_pic" maxlength="50" required inputmode="tel"
                                           value="{{ old('nomor_kontak_pic', $mou->nomor_kontak_pic) }}" placeholder="08xxxxxxxxxx">
                                </div>
                                <small class="text-muted d-block mt-1">Hasil ACC dikabarkan ke nomor ini.</small>
                                @error('nomor_kontak_pic')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        {{-- SEKSI 2: DOWNLOAD CENTER --}}
                        <div class="mt-4 mb-3">
                            <h6 class="text-muted text-uppercase fw-bold mb-3 border-bottom pb-2">Dokumen Pendukung</h6>
                            <div class="alert alert-info shadow-sm border-0 d-flex align-items-start" role="alert" style="background-color:#f0f7ff;">
                                <i class="bi bi-info-circle-fill text-primary mt-1 me-3 fs-5"></i>
                                <div>
                                    <h6 class="fw-bold text-primary mb-1">Unduh Template</h6>
                                    <p class="small text-muted mb-2">Silakan unduh dokumen berikut sebagai referensi.</p>
                                    <div class="d-flex flex-column gap-2 mt-2">
                                        <a href="{{ asset('storage/mousmks.pdf') }}" target="_blank" class="small text-decoration-none fw-bold text-dark"><i class="bi bi-file-pdf text-danger me-1"></i> Contoh Draft MoU SMK</a>
                                        <a href="{{ asset('storage/moufakultas.pdf') }}" target="_blank" class="small text-decoration-none fw-bold text-dark"><i class="bi bi-file-pdf text-danger me-1"></i> Contoh Draft MoU Fakultas</a>
                                        <a href="{{ asset('storage/mouunivs.pdf') }}" target="_blank" class="small text-decoration-none fw-bold text-dark"><i class="bi bi-file-pdf text-danger me-1"></i> Contoh Draft MoU Universitas</a>
                                        <a href="{{ asset('storage/surat.pdf') }}" target="_blank" class="small text-decoration-none fw-bold text-dark"><i class="bi bi-file-pdf text-danger me-1"></i> Surat Edaran Keterangan Penelitian</a>
                                        <a href="{{ asset('storage/tatib.pdf') }}" target="_blank" class="small text-decoration-none fw-bold text-dark"><i class="bi bi-file-pdf text-danger me-1"></i> Tata Tertib Magang</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- SEKSI 3: UPLOAD BERKAS --}}
                        <h6 class="text-muted text-uppercase fw-bold mb-3 border-bottom pb-2">Upload Berkas</h6>

                        <div class="mb-3">
                            <label class="form-label">Surat Permohonan Perpanjangan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-file-earmark-text-fill"></i></span>
                                <input type="file" class="form-control @error('surat_permohonan') is-invalid @enderror" name="surat_permohonan" accept=".pdf,.doc,.docx" required>
                            </div>
                            <small class="text-muted d-block mt-1">Format: PDF/DOCX, maks 5 MB</small>
                            @error('surat_permohonan')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SK Pengangkatan Pimpinan</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-file-earmark-fill"></i></span>
                                    <input type="file" class="form-control @error('sk_pengangkatan_pimpinan') is-invalid @enderror" name="sk_pengangkatan_pimpinan" accept=".pdf,.doc,.docx">
                                </div>
                                @if($mou->sk_pengangkatan_pimpinan)<small class="text-muted d-block mt-1 berkas-lama">Kosongkan bila tidak berubah (berkas lama tetap dipakai).</small>@endif
                                @error('sk_pengangkatan_pimpinan')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sertifikat Akreditasi</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-award-fill"></i></span>
                                    <input type="file" class="form-control @error('sertifikat_akreditasi_prodi') is-invalid @enderror" name="sertifikat_akreditasi_prodi" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                                @if($mou->sertifikat_akreditasi_prodi)<small class="text-muted d-block mt-1 berkas-lama">Kosongkan bila tidak berubah (berkas lama tetap dipakai).</small>@endif
                                @error('sertifikat_akreditasi_prodi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Upload Draft MoU</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-file-earmark-pdf-fill"></i></span>
                                <input type="file" class="form-control @error('draft_mou') is-invalid @enderror" name="draft_mou" accept=".pdf,.doc,.docx">
                            </div>
                            @error('draft_mou')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        {{-- SEKSI 4: CATATAN --}}
                        <div class="mb-4">
                            <label class="form-label">Catatan Tambahan</label>
                            <div class="input-group">
                                <span class="input-group-text align-items-start pt-3"><i class="bi bi-pencil-square"></i></span>
                                <textarea class="form-control @error('keterangan') is-invalid @enderror" name="keterangan" rows="2" maxlength="2000" placeholder="Jika ada pesan tambahan">{{ old('keterangan') }}</textarea>
                            </div>
                            @error('keterangan')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-maroon btn-lg shadow"><i class="bi bi-send-fill me-2"></i> Kirim Pengajuan Perpanjangan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('alurLangkah');
    if (el) {
        if (!('IntersectionObserver' in window)) el.classList.add('tampil');
        else { var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { el.classList.add('tampil'); io.disconnect(); } }, { threshold: 0.15 }); io.observe(el); }
    }

    var jenis = document.getElementById('jenis_instansi'), wrap = document.getElementById('jenisInstansiLainnyaWrapper');
    function toggleLainnya() { wrap.style.display = jenis.value === 'Lainnya' ? 'block' : 'none'; }
    jenis.addEventListener('change', toggleLainnya); toggleLainnya();

    var masuk = document.getElementById('tglMasuk'), keluar = document.getElementById('tglKeluar');
    document.querySelectorAll('.pmou-chip[data-tahun]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!masuk.value) return;
            var d = new Date(masuk.value + 'T00:00:00');
            d.setFullYear(d.getFullYear() + parseInt(b.dataset.tahun, 10));
            d.setDate(d.getDate() - 1);
            var p = function (n) { return String(n).padStart(2, '0'); };
            keluar.value = d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
        });
    });

    document.getElementById('formPerpanjangan').addEventListener('submit', function (e) {
        var btn = this.querySelector('button[type=submit]');
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Mengirim...';
    });
});
</script>
@endsection
