@extends('layouts.app')

@section('title', $isAdmin ? 'Tambah Booking Ruangan' : 'Booking Ruangan')

@section('content')
@php
    $oldKomp = array_values(array_filter((array) old('kompetensi_dimiliki', [])));
    if (!count($oldKomp)) $oldKomp = [''];
    $oldPoin = [];
    foreach ((array) old('poin_nama', []) as $i => $pn) {
        $oldPoin[] = ['nama' => (string) $pn, 'kategori' => (string) (old('poin_kategori.' . $i) ?? '')];
    }
    $oldPoin = array_values(array_filter($oldPoin, function ($p) { return trim($p['nama']) !== '' || trim($p['kategori']) !== ''; }));
    if (!count($oldPoin)) $oldPoin = [['nama' => '', 'kategori' => '']];
    $ruangJs = $ruangans->mapWithKeys(function ($r) { return [$r->id => ['nama' => $r->nm_ruangan, 'kuota' => (int) $r->kuota_ruangan]]; });
    $palette = ['#7c1316','#a3191d','#b45309','#92400e','#c2410c','#a16207','#475569','#374151','#be123c','#78350f'];
@endphp
<style>
    :root { --maroon:#7c1316; --maroon-light:#a3191d; --maroon-subtle:#fcf0f1; }
    .bk-head { background:linear-gradient(135deg,#7c1316,#5f0f12); color:#fff; border-radius:18px; padding:20px 24px; box-shadow:0 12px 30px rgba(124,19,22,.26); position:relative; overflow:hidden; }
    .bk-head::after { content:''; position:absolute; right:-40px; top:-40px; width:170px; height:170px; background:rgba(255,255,255,.07); border-radius:50%; pointer-events:none; }
    .bk-head h4 { font-weight:800; margin:0 0 3px; font-size:1.3rem; }
    .bk-head p { opacity:.88; margin:0; font-size:.84rem; }
    .btn-light-h { background:#fff; color:var(--maroon); border:none; border-radius:50px; font-weight:700; padding:7px 16px; text-decoration:none; display:inline-flex; align-items:center; box-shadow:0 4px 12px rgba(0,0,0,.14); position:relative; z-index:1; }
    .btn-light-h:hover { color:var(--maroon); text-decoration:none; }

    .card-x { background:#fff; border:1px solid #eef2f7; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,.05); }
    .step { padding:20px 22px; }
    .step + .step { border-top:1px solid #f1f3f5; }
    .step-h { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
    .step-n { width:28px; height:28px; border-radius:50%; background:var(--maroon); color:#fff; font-weight:800; font-size:.8rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .step-h b { color:#1f2937; font-size:.95rem; }
    .step-h small { display:block; color:#94a3b8; font-size:.74rem; font-weight:500; }
    .form-label { font-weight:700; font-size:.8rem; color:#475569; margin-bottom:5px; }
    .req { color:#dc2626; }
    .form-control, .form-select { border-radius:10px; border:1.5px solid #e2e8f0; padding:.55rem .8rem; font-size:.88rem; }
    .form-control:focus, .form-select:focus { border-color:var(--maroon); box-shadow:0 0 0 .2rem rgba(124,19,22,.1); }
    .hint { font-size:.74rem; color:#94a3b8; margin-top:5px; }
    .dur-chip { display:inline-flex; align-items:center; gap:5px; background:var(--maroon-subtle); color:var(--maroon); font-weight:700; font-size:.74rem; border-radius:20px; padding:3px 10px; margin-top:8px; }
    .komp-row { display:flex; gap:6px; margin-bottom:6px; }
    .komp-row .btn-x { border:1px solid #e5e7eb; background:#fff; color:#94a3b8; border-radius:10px; width:40px; flex-shrink:0; }
    .komp-row .btn-x:hover { color:#dc2626; border-color:#fca5a5; }
    .btn-add { border:1.5px dashed #d6dbe1; background:#fff; color:#64748b; border-radius:10px; font-weight:700; font-size:.8rem; padding:6px 12px; }
    .btn-add:hover { border-color:var(--maroon); color:var(--maroon); }
    .rot-switch { display:flex; gap:12px; align-items:flex-start; border:1.5px solid #e2e8f0; border-radius:14px; padding:12px 14px; cursor:pointer; background:#fff; transition:.12s; }
    .rot-switch:has(input:checked) { border-color:#7c1316; background:#fcf0f1; }
    .rot-switch input[type=checkbox] { width:19px; height:19px; margin-top:2px; accent-color:#7c1316; flex-shrink:0; cursor:pointer; }
    .rot-switch b { color:#1f2937; font-size:.9rem; } .rot-switch small { display:block; color:#64748b; font-size:.78rem; margin-top:3px; line-height:1.45; }
    .rot-note { background:#fcf0f1; color:#7c1316; border-radius:10px; padding:8px 12px; font-size:.82rem; }
    .seg { display:flex; gap:8px; flex-wrap:wrap; }
    .seg input { display:none; }
    .seg label { flex:1; min-width:150px; border:1.5px solid #e2e8f0; border-radius:12px; padding:10px 12px; cursor:pointer; transition:.12s; }
    .seg label b { display:block; font-size:.86rem; color:#1f2937; }
    .seg label small { color:#94a3b8; font-size:.72rem; }
    .seg input:checked + label { border-color:var(--maroon); background:var(--maroon-subtle); }
    .seg input:checked + label b { color:var(--maroon); }
    .form-foot { display:flex; justify-content:flex-end; gap:8px; padding:16px 22px; border-top:1px solid #f1f3f5; background:#fcfcfd; border-radius:0 0 16px 16px; }
    .btn-maroon { background:var(--maroon); color:#fff; border:none; border-radius:10px; padding:10px 20px; font-weight:700; }
    .btn-maroon:hover { background:var(--maroon-light); color:#fff; }
    .btn-soft { background:#f1f5f9; color:#475569; border:none; border-radius:10px; padding:10px 20px; font-weight:700; text-decoration:none; }
    .btn-soft:hover { background:#e2e8f0; color:#334155; }

    /* cek kuota */
    .side-sticky { position:sticky; top:16px; }
    .quota { padding:16px 18px; }
    .quota-h { font-weight:800; color:#1f2937; font-size:.9rem; display:flex; align-items:center; gap:8px; margin-bottom:10px; }
    .quota-empty { background:#f8fafc; border:1px dashed #e2e8f0; border-radius:12px; padding:16px; text-align:center; color:#94a3b8; font-size:.8rem; }
    .q-room { font-weight:800; color:#1f2937; }
    .q-per { font-size:.76rem; color:#64748b; }
    .q-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin:12px 0 10px; }
    .q-box { background:#f8fafc; border:1px solid #eef2f7; border-radius:11px; padding:8px 10px; text-align:center; }
    .q-box .v { font-size:1.15rem; font-weight:800; color:#1f2937; line-height:1.1; }
    .q-box .l { font-size:.62rem; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:.3px; }
    .q-bar { height:8px; background:#eef2f7; border-radius:10px; overflow:hidden; display:flex; }
    .q-bar span { display:block; height:100%; }
    .q-msg { margin-top:10px; border-radius:10px; padding:8px 11px; font-size:.8rem; font-weight:600; display:flex; gap:8px; align-items:flex-start; }
    .q-ok { background:#dcfce7; color:#15803d; } .q-warn { background:#fef3c7; color:#b45309; } .q-bad { background:#fee2e2; color:#b91c1c; }

    /* kalender */
    .cal-wrap { padding:16px; }
    #calOccup { --fc-border-color:#eef1f5; --fc-today-bg-color:#fff7f7; font-size:.76rem; }
    #calOccup a { text-decoration:none !important; }
    #calOccup .fc-toolbar-title { font-size:.98rem; font-weight:800; color:var(--maroon); }
    #calOccup .fc-button-primary { background:#fff; border-color:#e5e7eb; color:#475569; font-weight:700; font-size:.72rem; padding:3px 9px; box-shadow:none !important; }
    #calOccup .fc-button-primary:hover { background:#f8fafc; color:var(--maroon); }
    #calOccup .fc-button-primary:disabled { background:#fff; color:#cbd5e1; }
    #calOccup .fc-col-header-cell-cushion { color:#64748b; font-weight:700; font-size:.66rem; text-transform:uppercase; }
    #calOccup .fc-daygrid-day-number { color:#475569; font-weight:600; font-size:.72rem; }
    #calOccup .fc-daygrid-event { border:none; border-radius:5px; padding:1px 5px; font-size:.64rem; font-weight:600; cursor:pointer; }
    #calOccup .fc-daygrid-day-frame { min-height:64px; }
    #calOccup .fc-day-other .day-badge { opacity:.4; }
    .day-badge { margin:2px 4px 4px; border-radius:7px; padding:4px 6px; cursor:pointer; line-height:1.15; font-size:.62rem; font-weight:700; transition:transform .1s, box-shadow .1s; }
    .day-badge:hover { transform:translateY(-1px); box-shadow:0 3px 10px rgba(124,19,22,.16); }
    .day-badge b { font-size:.86rem; font-weight:800; }
    .day-badge .sub { display:block; font-weight:600; opacity:.85; }
    .h1 { background:#fdf5f5; color:#a3191d; } .h2 { background:#fbe4e6; color:#7c1316; } .h3 { background:#f6cdd0; color:#7c1316; }
    .h4 { background:#eda9ae; color:#5f0f12; } .h5 { background:#d65c66; color:#fff; }
    .s-ok { background:#dcfce7; color:#15803d; } .s-warn { background:#fef3c7; color:#b45309; } .s-full { background:#fee2e2; color:#b91c1c; }
    @media (max-width:576px) { .day-badge .sub { display:none; } .day-badge { margin:2px; padding:3px 2px; text-align:center; } }
    #calOccup .fc-daygrid-more-link { font-size:.64rem; font-weight:700; color:var(--maroon); }
    .cal-note { font-size:.74rem; color:#64748b; margin-bottom:8px; display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
    .cal-chip { display:inline-flex; align-items:center; gap:6px; background:var(--maroon-subtle); color:var(--maroon); font-weight:700; border-radius:20px; padding:2px 10px; }
    .legend { display:flex; gap:12px; flex-wrap:wrap; font-size:.7rem; color:#64748b; margin-top:10px; }
    .legend .dot { width:11px; height:11px; border-radius:3px; display:inline-block; margin-right:4px; vertical-align:middle; }
    @media (max-width: 1199px) { .side-sticky { position:static; } }
</style>

<div class="container-fluid py-3">
    <div class="bk-head d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h4><i class="bi bi-calendar-plus me-2"></i>{{ $isAdmin ? 'Tambah Booking Ruangan' : 'Pengajuan Booking Ruangan' }}</h4>
            <p>{{ $isAdmin ? 'Buat booking atas nama instansi mitra — bisa langsung disetujui.' : 'Ajukan kuota ruangan untuk anak magang instansi Anda.' }}</p>
        </div>
        <a href="{{ $cancelUrl }}" class="btn-light-h"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    @if(!$isAdmin && auth()->user()->mou)@include('instansi._pengingat_mou', ['mou' => auth()->user()->mou])@endif
    @if(session('error'))<div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;"><i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="row g-3">
        <div class="col-xl-7">
            <form action="{{ $action }}" method="POST" class="card-x" id="bkForm">
                @csrf
                @php $n = 0; @endphp

                @if($isAdmin)
                <div class="step">
                    <div class="step-h"><span class="step-n">{{ ++$n }}</span><div><b>Instansi</b><small>Booking dibuat atas nama instansi ini</small></div></div>
                    <label class="form-label">Instansi Mitra <span class="text-danger">*</span></label>
                    <select name="mou_id" class="form-select" required>
                        <option value="">— Pilih instansi —</option>
                        @foreach($mouOptions as $id => $nm)
                            <option value="{{ $id }}" {{ (string) old('mou_id') === (string) $id ? 'selected' : '' }}>{{ $nm }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                @php
                    $rowsOld = array_values((array) old('rincian', []));
                    if (!count($rowsOld)) $rowsOld = [[]];
                    $gTotal = $grup ? (int) $grup->total_peserta : null;
                    $gSudah = $grup ? $grup->jumlahDirinci() : 0;
                    $gRotasi = $grup ? (bool) $grup->rotasi : (bool) old('rotasi');
                    $gRentang = $grup ? $grup->rincians()->where('status', '!=', 'rejected')->get()
                        ->map(fn ($r) => [$r->tanggal_mulai->format('Y-m-d'), $r->tanggal_selesai->format('Y-m-d'), (int) $r->jumlah_peserta])->values() : collect();
                @endphp
                <div class="step">
                    <div class="step-h"><span class="step-n">{{ ++$n }}</span><div><b>Periode &amp; Total Mahasiswa</b><small>Booking besar kampus — nanti dirinci per prodi / tanggal</small></div></div>
                    @if($grup)
                        <input type="hidden" name="grup_id" value="{{ $grup->id }}">
                        <input type="hidden" id="g-mulai" value="{{ $grup->tanggal_mulai->format('Y-m-d') }}">
                        <input type="hidden" id="g-selesai" value="{{ $grup->tanggal_selesai->format('Y-m-d') }}">
                        <input type="hidden" id="g-total" value="{{ $gTotal }}">
                        <input type="checkbox" id="g-rotasi" class="d-none" {{ $gRotasi ? 'checked' : '' }} disabled>
                        @if($gRotasi)<div class="rot-note mb-2"><i class="bi bi-arrow-repeat me-1"></i><b>Booking rotasi</b> — mahasiswa yang sama berpindah ruangan; rincian di bawah adalah jadwal ruangan per periode.</div>@endif
                        <div class="rc-induk">
                            <div><span class="text-muted small d-block">Periode booking</span><b>{{ $grup->tanggal_mulai->format('d/m/Y') }} – {{ $grup->tanggal_selesai->format('d/m/Y') }}</b></div>
                            <div><span class="text-muted small d-block">Total</span><b>{{ $gTotal }} orang</b></div>
                            <div><span class="text-muted small d-block">Sudah dirinci</span><b>{{ $gSudah }} orang</b></div>
                        </div>
                        <div class="hint"><i class="bi bi-info-circle me-1"></i>Menambah rincian ke booking yang sudah ada. Sisa yang bisa dirinci: <b>{{ max(0, $gTotal - $gSudah) }} orang</b>.</div>
                    @else
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Total Mahasiswa <span class="text-danger">*</span></label>
                                <input type="number" name="total_peserta" id="g-total" class="form-control" min="1" value="{{ old('total_peserta', 1) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Periode Mulai <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_mulai" id="g-mulai" class="form-control" value="{{ old('tanggal_mulai') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Periode Selesai <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_selesai" id="g-selesai" class="form-control" value="{{ old('tanggal_selesai') }}" required>
                            </div>
                        </div>
                        <span class="dur-chip" id="durChip" style="display:none;"><i class="bi bi-hourglass-split"></i><span></span></span>
                        <label class="rot-switch mt-3" for="g-rotasi">
                            <input type="hidden" name="rotasi" value="0">
                            <input type="checkbox" name="rotasi" value="1" id="g-rotasi" {{ $gRotasi ? 'checked' : '' }}>
                            <div>
                                <b><i class="bi bi-arrow-repeat me-1"></i>Jadwal rotasi — mahasiswa yang sama berpindah ruangan</b>
                                <small>Centang bila kampus sudah punya jadwal rotasi (mis. 7 mahasiswa, minggu I Poli Obgyn &amp; Ponek, minggu II Merak, dst). Isi <b>Total Mahasiswa = jumlah orang</b> (7, bukan 21), lalu di bawah buat periode tanggal &amp; ruangannya. Nama peserta cukup diisi <b>sekali</b>, lalu dipilihkan ruangannya tiap periode.</small>
                            </div>
                        </label>
                        <div class="hint mt-2"><i class="bi bi-info-circle me-1"></i>Contoh: kampus magang 1–30 Jan, 20 mahasiswa. Di bawah dirinci per tanggal: 1–10 Jan → Ruang A 3 orang, Ruang B 4 orang; 11–17 Jan → Ruang C 3 orang, Ruang D 4 orang, dst. Total rincian boleh kurang dulu, sisanya bisa dirinci belakangan.</div>
                    @endif
                </div>

                @php
                    // Kelompokkan baris rincian lama per periode (tanggal + prodi sama) agar tampil seperti saat diisi
                    $periodeOld = [];
                    foreach ($rowsOld as $ri => $ro) {
                        $ro = (array) $ro; $ro['__i'] = $ri;
                        $kunci = implode('|', [$ro['tanggal_mulai'] ?? '', $ro['tanggal_selesai'] ?? '', $ro['jenjang'] ?? '', $ro['prodi'] ?? '', $ro['semester'] ?? '']);
                        $periodeOld[$kunci][] = $ro;
                    }
                @endphp
                <div class="step">
                    <div class="step-h"><span class="step-n">{{ ++$n }}</span><div><b>Rincian per Tanggal</b><small>Tiap periode tanggal: ruangan apa saja &amp; berapa orang</small></div></div>
                    <div id="rcWrap">
                        @foreach($periodeOld as $rowsP)
                            @include('instansi._rincian_periode', ['rows' => $rowsP])
                        @endforeach
                    </div>
                    <button type="button" class="btn-add" id="rcAdd"><i class="bi bi-calendar-plus me-1"></i>Tambah periode tanggal</button>
                    @unless($grup)<button type="button" class="btn-add ms-1" id="rcMinggu" title="Bagi periode booking menjadi satu periode per minggu"><i class="bi bi-calendar-week me-1"></i>Bagi ulang per minggu</button>@endunless
                    <div class="hint mt-1"><i class="bi bi-calendar-week me-1"></i>Setelah Periode Mulai &amp; Selesai diisi, rincian otomatis dibagi <b>per minggu</b>. Tanggal tiap periode tetap bisa diubah, dihapus, atau ditambah.</div>
                    <div class="rc-sum mt-2" id="rcSum" data-sudah="{{ $gSudah }}" data-rentang='@json($gRentang)'></div>
                    <div class="hint mt-2 rot-on"><i class="bi bi-arrow-repeat me-1"></i><b>Rotasi:</b> tiap periode berisi ruangan &amp; jumlah orangnya (mis. 04–09 Jan → Poli Obgyn 1 orang, Ponek 6 orang; 10–16 Jan → Merak 3 orang, …). Jumlah orang dalam satu periode tidak boleh melebihi total; ruangan dipesan sepanjang periodenya.</div>
                    @unless($isAdmin)
                        <div class="hint mt-2 rot-off"><i class="bi bi-info-circle me-1"></i>Ruangan tiap rincian dipesan untuk <b>seluruh tanggal rincian</b> (semua minggu). Bila ruangan berganti tiap minggu, buat satu periode per minggu atau pakai <b>Jadwal rotasi</b>.</div>
                    @endunless
                </div>

                <div class="step">
                    <div class="step-h"><span class="step-n">{{ ++$n }}</span><div><b>Kompetensi &amp; Catatan</b><small>Target yang ingin dikuasai peserta (opsional)</small></div></div>
                    <label class="form-label">Kompetensi yang Ingin Dikuasai</label>
                    <div id="kdWrap">
                        @foreach($oldKomp as $k)
                            <div class="komp-row">
                                <input type="text" name="kompetensi_dimiliki[]" class="form-control" value="{{ $k }}" placeholder="mis. Pemasangan infus">
                                <button type="button" class="btn-x" title="Hapus" onclick="hapusKD(this)"><i class="bi bi-x-lg"></i></button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn-add" onclick="tambahKD()"><i class="bi bi-plus-lg me-1"></i>Tambah kompetensi</button>
                    <div class="hint">Otomatis terisi ke semua mahasiswa dari booking ini.</div>

                    <label class="form-label mt-3">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="3" placeholder="mis. Program magang D3 Keperawatan, kebutuhan khusus...">{{ old('keterangan') }}</textarea>
                </div>

                <div class="step">
                    <div class="step-h"><span class="step-n">{{ ++$n }}</span><div><b>Poin Penilaian dari Kampus (opsional)</b><small>Format penilaian milik kampus</small></div></div>
                    <div class="hint mt-0 mb-2"><i class="bi bi-info-circle me-1"></i>Isi bila kampus punya format penilaian sendiri. Kepala ruangan akan menilai mahasiswa dari booking ini memakai poin di bawah. Kosongkan untuk memakai indikator penilaian ruangan RS.</div>
                    <div id="poinWrap">
                        @foreach($oldPoin as $p)
                            <div class="komp-row">
                                <input type="text" name="poin_nama[]" class="form-control" value="{{ $p['nama'] }}" maxlength="150" placeholder="mis. Asuhan Keperawatan">
                                <input type="text" name="poin_kategori[]" class="form-control" value="{{ $p['kategori'] }}" maxlength="80" placeholder="Kelompok (opsional), mis. Keterampilan" style="max-width:42%;">
                                <button type="button" class="btn-x" title="Hapus" onclick="hapusPoin(this)"><i class="bi bi-x-lg"></i></button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn-add" onclick="tambahPoin()"><i class="bi bi-plus-lg me-1"></i>Tambah Poin</button>
                </div>

                @if($isAdmin)
                <div class="step">
                    <div class="step-h"><span class="step-n">{{ ++$n }}</span><div><b>Status &amp; Batas Pengisian</b><small>Khusus admin</small></div></div>
                    <div class="seg mb-3">
                        <input type="radio" name="status" id="st-approved" value="approved" {{ old('status', 'approved') === 'approved' ? 'checked' : '' }}>
                        <label for="st-approved"><b><i class="bi bi-check-circle me-1"></i>Langsung disetujui</b><small>Kuota dicek; instansi bisa langsung isi peserta</small></label>
                        <input type="radio" name="status" id="st-pending" value="pending" {{ old('status') === 'pending' ? 'checked' : '' }}>
                        <label for="st-pending"><b><i class="bi bi-hourglass-split me-1"></i>Menunggu</b><small>Disimpan dulu, ACC belakangan</small></label>
                    </div>
                    <label class="form-label">Batas Pengisian Peserta <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="date" name="batas_pengisian" class="form-control" value="{{ old('batas_pengisian') }}" style="max-width:240px;">
                    <div class="hint">Kosongkan bila tidak dibatasi.</div>
                </div>
                @endif

                <div class="form-foot">
                    <a href="{{ $cancelUrl }}" class="btn-soft">Batal</a>
                    <button type="submit" class="btn-maroon"><i class="bi {{ $isAdmin ? 'bi-save' : 'bi-send' }} me-1"></i>{{ $isAdmin ? 'Simpan Data' : 'Kirim Permintaan' }}</button>
                </div>
            </form>
        </div>

        <div class="col-xl-5">
            <div class="side-sticky">
                <div class="card-x quota mb-3">
                    <div class="quota-h"><i class="bi bi-speedometer2" style="color:var(--maroon);"></i>Cek Kuota</div>
                    <div id="quotaBody"><div class="quota-empty"><i class="bi bi-door-open d-block fs-4 mb-1"></i>Pilih ruangan dan tanggal untuk melihat sisa kuota.</div></div>
                </div>

                <div class="card-x cal-wrap">
                    <div class="fw-bold mb-1" style="color:var(--maroon);"><i class="bi bi-calendar3-week me-1"></i>Kalender Ketersediaan</div>
                    <div class="cal-note" id="calNote">Menampilkan semua ruangan. Klik tanggal atau seret rentang untuk cek ketersediaan.</div>
                    <div id="calOccup"></div>
                    <div class="legend">
                        @if($isAdmin)
                            <span><span class="dot" style="background:#7c1316;"></span>Disetujui (warna per ruangan)</span>
                        @else
                            <span><span class="dot" style="background:#7c1316;"></span>Booking Anda</span>
                            <span><span class="dot" style="background:#cbd5e1;"></span>Terisi instansi lain</span>
                        @endif
                        <span><span class="dot" style="background:#94a3b8;"></span>Menunggu ACC</span>
                        <span><span class="dot" style="background:#fbe4e6;border:1px solid #e8b4b9;"></span>Periode dipilih</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<datalist id="daftarStaseBooking">@foreach(\App\Models\Mahasiswa::daftarStase() as $st)<option value="{{ $st }}">@endforeach</datalist>
<template id="rcTpl">@include('instansi._rincian_row', ['ri' => '__I__', 'ro' => []])</template>
<template id="prTpl">@include('instansi._rincian_periode', ['rows' => []])</template>
<style>
    .rc-induk { display:flex; gap:24px; flex-wrap:wrap; background:#fcf7f7; border:1px solid #f3e6e7; border-radius:12px; padding:10px 14px; }
    .rc-induk b { color:#1f2937; }
    /* satu periode tanggal -> beberapa ruangan */
    .pr-blok { border:1.5px solid #eef2f7; border-radius:14px; padding:12px; margin-bottom:12px; background:#fff; }
    .pr-blok:has(.rc-row.aktif) { border-color:#e3b3b8; }
    .pr-head { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
    .pr-no { font-weight:800; color:var(--maroon); font-size:.85rem; min-width:72px; }
    .pr-tgl { display:flex; align-items:center; gap:6px; flex:1; min-width:250px; }
    .pr-tgl .form-control { max-width:170px; }
    .pr-sd { color:#94a3b8; font-size:.78rem; font-weight:700; }
    .pr-del { margin-left:auto; border:1px solid #e5e7eb; background:#fff; color:#94a3b8; border-radius:9px; width:32px; height:32px; }
    .pr-del:hover { color:#dc2626; border-color:#fca5a5; }
    .pr-prodi { margin:8px 0 0; font-size:.8rem; }
    .pr-prodi summary { cursor:pointer; color:#64748b; font-weight:700; font-size:.76rem; }
    .pr-rooms { margin:10px 0 8px; border-left:3px solid #fbe4e6; padding-left:12px; }
    .rc-row { display:grid; grid-template-columns:28px minmax(0,1fr) 130px 120px 32px; gap:8px; align-items:center; padding:5px 6px; border-radius:10px; transition:.12s; }
    .rc-row + .rc-row { margin-top:4px; }
    .rc-row.aktif { background:#fdf5f5; }
    .rc-no { font-weight:800; color:#94a3b8; font-size:.74rem; text-align:right; }
    .rc-stase { font-size:.8rem; }
    .rc-jml { display:flex; align-items:center; gap:5px; }
    .rc-jml span { font-size:.74rem; color:#64748b; }
    .rc-badge { grid-column:2 / -1; justify-self:start; font-size:.68rem; font-weight:700; border-radius:20px; padding:2px 9px; }
    .rc-badge:empty { display:none; }
    .rc-badge.ok { background:#dcfce7; color:#15803d; } .rc-badge.warn { background:#fef3c7; color:#b45309; } .rc-badge.bad { background:#fee2e2; color:#b91c1c; }
    .rc-del { border:1px solid #e5e7eb; background:#fff; color:#94a3b8; border-radius:9px; width:30px; height:30px; }
    .rc-del:hover { color:#dc2626; border-color:#fca5a5; }
    .pr-addroom { padding:4px 10px; font-size:.75rem; }
    @media (max-width:576px) { .rc-row { grid-template-columns:22px minmax(0,1fr) 96px 30px; } .rc-stase { grid-column:2 / 4; grid-row:2; } .pr-tgl .form-control { max-width:none; } }
    .rc-sum { font-size:.8rem; font-weight:600; }
    .rc-sum .ok { color:#15803d; } .rc-sum .warn { color:#b45309; } .rc-sum .bad { color:#b91c1c; }
</style>

<div class="modal fade" id="modalOccup" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="border-radius:14px;overflow:hidden;border:none;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#7c1316,#5f0f12);">
                <h6 class="modal-title fw-bold"><i class="bi bi-door-open me-1"></i>Detail Booking</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2"><div class="text-muted small">Ruangan</div><div class="fw-bold" id="co-ruangan">-</div></div>
                <div class="mb-2" id="co-ins-wrap"><div class="text-muted small">Instansi</div><div class="fw-semibold" id="co-instansi">-</div></div>
                <div class="mb-2"><div class="text-muted small">Periode</div><div class="fw-semibold" id="co-periode">-</div></div>
                <div class="row">
                    <div class="col-6 mb-2"><div class="text-muted small">Jumlah</div><div class="fw-bold" id="co-jumlah">-</div></div>
                    <div class="col-6 mb-2"><div class="text-muted small">Sisa kuota</div><div class="fw-bold text-success" id="co-sisa">-</div></div>
                </div>
                <div><div class="text-muted small">Status</div><div id="co-status">-</div></div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL KETERSEDIAAN (klik tanggal / pilih rentang di kalender) --}}
<div class="modal fade" id="modalAvail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content" style="border-radius:16px;overflow:hidden;border:none;">
            <div class="modal-header text-white align-items-start" style="background:linear-gradient(135deg,#7c1316,#5f0f12);">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-calendar-range me-1"></i>Ketersediaan Ruangan</h6>
                    <div class="small opacity-75" id="av-range"></div>
                </div>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                    <div class="nv-sum" id="av-sum"></div>
                    <input type="search" id="av-q" class="form-control form-control-sm ms-auto" style="max-width:230px;" placeholder="Cari ruangan / kampus...">
                </div>
                <div id="av-list"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <span class="text-muted small me-auto"><i class="bi bi-info-circle me-1"></i>Terisi = jumlah booking disetujui yang beririsan dengan rentang ini.</span>
                <button type="button" class="btn-maroon" id="av-use"><i class="bi bi-check2-square me-1"></i>Pakai tanggal ini</button>
            </div>
        </div>
    </div>
</div>
<style>
    .av-room { border:1px solid #eef2f7; border-radius:12px; margin-bottom:8px; overflow:hidden; }
    .av-top { display:grid; grid-template-columns:minmax(0,1fr) 70px 70px 84px 92px; gap:10px; align-items:center; padding:10px 12px; }
    .av-name { font-weight:800; color:#1f2937; font-size:.86rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .av-name small { display:block; font-weight:600; color:#94a3b8; font-size:.7rem; }
    .av-num { text-align:center; line-height:1.1; }
    .av-num b { display:block; font-size:1rem; font-weight:800; color:#1f2937; }
    .av-num span { font-size:.58rem; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:.3px; }
    .av-pick { border:1.5px solid #e2e8f0; background:#fff; border-radius:9px; font-size:.72rem; font-weight:700; color:#475569; padding:5px 8px; }
    .av-pick:hover, .av-pick.on { border-color:var(--maroon); color:var(--maroon); background:var(--maroon-subtle); }
    .av-bar { height:5px; background:#eef2f7; }
    .av-bar span { display:block; height:100%; }
    .av-kampus { padding:6px 12px 10px; background:#fcfcfd; border-top:1px solid #f4f6f8; }
    .av-k { display:flex; justify-content:space-between; gap:10px; font-size:.76rem; padding:3px 0; color:#475569; }
    .av-k b { color:#1f2937; font-weight:700; }
    .av-k .n { color:var(--maroon); font-weight:800; white-space:nowrap; }
    .av-none { font-size:.74rem; color:#94a3b8; }
    .nv-sum { font-size:.8rem; color:#475569; font-weight:600; }
    @media (max-width: 576px) { .av-top { grid-template-columns:minmax(0,1fr) 54px 54px 62px; } .av-top .av-act { grid-column:1 / -1; } }
</style>

<script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js') }}"></script>
<script>
    function tambahKD() {
        var w = document.getElementById('kdWrap');
        var d = document.createElement('div');
        d.className = 'komp-row';
        d.innerHTML = '<input type="text" name="kompetensi_dimiliki[]" class="form-control" placeholder="Kompetensi lain">'
            + '<button type="button" class="btn-x" title="Hapus" onclick="hapusKD(this)"><i class="bi bi-x-lg"></i></button>';
        w.appendChild(d);
        d.querySelector('input').focus();
    }
    function hapusKD(btn) {
        var w = document.getElementById('kdWrap');
        if (w.children.length > 1) btn.parentNode.remove(); else btn.parentNode.querySelector('input').value = '';
    }

    function tambahPoin() {
        var w = document.getElementById('poinWrap');
        if (w.children.length >= 40) { alert('Maksimal 40 poin penilaian.'); return; }
        var d = document.createElement('div');
        d.className = 'komp-row';
        d.innerHTML = '<input type="text" name="poin_nama[]" class="form-control" maxlength="150" placeholder="mis. Asuhan Keperawatan">'
            + '<input type="text" name="poin_kategori[]" class="form-control" maxlength="80" placeholder="Kelompok (opsional), mis. Keterampilan" style="max-width:42%;">'
            + '<button type="button" class="btn-x" title="Hapus" onclick="hapusPoin(this)"><i class="bi bi-x-lg"></i></button>';
        w.appendChild(d);
        d.querySelector('input').focus();
    }
    function hapusPoin(btn) {
        var w = document.getElementById('poinWrap');
        if (w.children.length > 1) btn.parentNode.remove();
        else btn.parentNode.querySelectorAll('input').forEach(function (i) { i.value = ''; });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var IS_ADMIN = @json((bool) $isAdmin);
        var ROOMS = @json($ruangJs);
        var OCC = @json($occ);
        var EVENTS = @json($events);
        var $ = function (id) { return document.getElementById(id); };
        // Rincian aktif (yang sedang diedit) -> panel Cek Kuota & kalender mengikuti baris ini
        var rcWrap = $('rcWrap'), aktif = rcWrap.querySelector('.rc-row');
        var fR, fJ, fM, fS;
        function pasang(row) {
            aktif = row;
            fR = row.querySelector('.rc-ruangan'); fJ = row.querySelector('.rc-jumlah');
            fM = row.querySelector('.rc-mulai');   fS = row.querySelector('.rc-selesai');
            rcWrap.querySelectorAll('.rc-row').forEach(function (r) { r.classList.toggle('aktif', r === row); });
        }
        pasang(aktif);

        function esc(s) { var d = document.createElement('div'); d.innerText = s == null ? '' : String(s); return d.innerHTML; }
        function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
        function fmt(s) { return parse(s).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }); }
        function addDay(s) { var d = parse(s); d.setDate(d.getDate() + 1); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }

        // Ruangan dipesan sepanjang rincian (semua minggu)
        function akhirRuangan(s, e) { return e; }

        // Aturan sama dengan server: kapasitas - jumlah booking approved yang periodenya beririsan
        function hitung(rid, s, e) {
            var kap = ROOMS[rid] ? ROOMS[rid].kuota : 0, used = 0;
            OCC.forEach(function (o) { if (o.r === +rid && o.s <= e && o.e >= s) used += o.n; });
            return { kap: kap, used: used, sisa: Math.max(0, kap - used) };
        }

        function statusDipilih() { var r = document.querySelector('input[name="status"]:checked'); return r ? r.value : 'pending'; }

        // Rincian sebelumnya di form ini (ruangan sama & tanggal beririsan) ikut mengurangi kuota — sama dengan server
        function pakaiForm(row, rid, s, e) {
            var n = 0;
            var semuaR = rcWrap.querySelectorAll('.rc-row');
            for (var x = 0; x < semuaR.length && semuaR[x] !== row; x++) {
                var r = semuaR[x];
                var rr = r.querySelector('.rc-ruangan').value, rs = r.querySelector('.rc-mulai').value, re = r.querySelector('.rc-selesai').value;
                if (!rr || !rs || !re || +rr !== +rid) continue;
                var rE = akhirRuangan(rs, re);
                if (rs <= e && rE >= s) n += +r.querySelector('.rc-jumlah').value || 0;
            }
            return n;
        }
        function hitungBaris(row) {
            var rid = row.querySelector('.rc-ruangan').value, s = row.querySelector('.rc-mulai').value, e = row.querySelector('.rc-selesai').value;
            if (!rid || !s || !e || e < s) return null;
            var eR = akhirRuangan(s, e), h = hitung(rid, s, eR), f = pakaiForm(row, rid, s, eR);
            h.used += f; h.form = f; h.sisa = Math.max(0, h.kap - h.used); h.eR = eR;
            return h;
        }

        function isRotasi() { var c = $('g-rotasi'); return !!(c && c.checked); }
        // Jumlah orang terbanyak yang bertugas bersamaan pada satu hari (aturan sama dengan server)
        function maksBersamaan(rentang) {
            var t = [];
            rentang.forEach(function (r) {
                if (!r[0] || !r[1] || !(+r[2])) return;
                var k = parse(r[1]); k.setDate(k.getDate() + 1);
                var ks = k.getFullYear() + '-' + ('0' + (k.getMonth() + 1)).slice(-2) + '-' + ('0' + k.getDate()).slice(-2);
                t.push([r[0], 0, +r[2]]); t.push([ks, -1, -r[2]]);
            });
            t.sort(function (a, b) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : a[1] - b[1]; });
            var jalan = 0, maks = 0; t.forEach(function (x) { jalan += x[2]; if (jalan > maks) maks = jalan; });
            return maks;
        }
        // Ringkasan total & lencana per rincian
        function ringkas() {
            document.querySelectorAll('.rot-on').forEach(function (el) { el.style.display = isRotasi() ? '' : 'none'; });
            document.querySelectorAll('.rot-off').forEach(function (el) { el.style.display = isRotasi() ? 'none' : ''; });
            var gM = $('g-mulai').value, gS = $('g-selesai').value, total = +$('g-total').value || 0;
            var sudah = +$('rcSum').dataset.sudah || 0, jml = 0, no = 0;
            var chip = $('durChip');
            if (chip) {
                if (gM && gS && gS >= gM) {
                    var hari = Math.round((parse(gS) - parse(gM)) / 864e5) + 1;
                    chip.style.display = ''; chip.querySelector('span').innerText = hari + ' hari · ' + Math.ceil(hari / 7) + ' minggu';
                } else { chip.style.display = 'none'; }
            }
            var bloks = rcWrap.querySelectorAll('.pr-blok');
            bloks.forEach(function (bk, bi) {
                bk.querySelector('.pr-no').textContent = 'Periode ' + (bi + 1);
                ['.pr-mulai', '.pr-selesai'].forEach(function (c) { var i = bk.querySelector(c); i.min = gM || ''; i.max = gS || ''; });
                var m = bk.querySelector('.pr-mulai').value; if (m) bk.querySelector('.pr-selesai').min = m;
                bk.querySelector('.pr-del').style.visibility = bloks.length > 1 ? '' : 'hidden';
                var rr = bk.querySelectorAll('.rc-del');
                rr.forEach(function (d) { d.style.visibility = rr.length > 1 ? '' : 'hidden'; });
            });
            rcWrap.querySelectorAll('.rc-row').forEach(function (row) {
                no++;
                row.querySelector('.rc-no').textContent = '#' + no;
                var j = +row.querySelector('.rc-jumlah').value || 0; jml += j;
                var s = row.querySelector('.rc-mulai').value, e = row.querySelector('.rc-selesai').value;
                var b = row.querySelector('.rc-badge'), h = hitungBaris(row);
                if (s && e && gM && gS && (s < gM || e > gS)) { b.className = 'rc-badge bad'; b.textContent = 'di luar periode booking'; }
                else if (s && e && e < s) { b.className = 'rc-badge bad'; b.textContent = 'tanggal terbalik'; }
                else if (!h) { b.className = 'rc-badge'; b.textContent = ''; }
                else if (h.kap <= 0) { b.className = 'rc-badge warn'; b.textContent = 'kapasitas ruangan belum diatur'; }
                else if (j > h.sisa) { b.className = 'rc-badge bad'; b.textContent = 'sisa kuota ' + h.sisa + ' — kurang'; }
                else { b.className = 'rc-badge ok'; b.textContent = 'kuota cukup (sisa ' + h.sisa + ')'; }
            });
            var semua = sudah + jml, box = $('rcSum');
            if (isRotasi()) {
                var rentang = JSON.parse(box.dataset.rentang || '[]');
                rcWrap.querySelectorAll('.rc-row').forEach(function (row) {
                    rentang.push([row.querySelector('.rc-mulai').value, row.querySelector('.rc-selesai').value, +row.querySelector('.rc-jumlah').value || 0]);
                });
                var bs = maksBersamaan(rentang), tr = '<b>' + bs + '</b> orang bertugas bersamaan di hari tersibuk · total mahasiswa <b>' + total + '</b> orang (jadwal rotasi, tidak dijumlahkan)';
                if (total && bs > total) box.innerHTML = '<span class="bad"><i class="bi bi-exclamation-octagon me-1"></i>' + tr + ' — melebihi total.</span>';
                else if (total && bs < total) box.innerHTML = '<span class="warn"><i class="bi bi-info-circle me-1"></i>' + tr + ' · ' + (total - bs) + ' orang belum terjadwal di hari tersibuk.</span>';
                else box.innerHTML = '<span class="ok"><i class="bi bi-check-circle me-1"></i>' + tr + '.</span>';
                return;
            }
            var txt = '<b>' + semua + '</b> dari <b>' + total + '</b> orang sudah dirinci' + (sudah ? ' (' + sudah + ' di rincian sebelumnya)' : '');
            if (total && semua > total) box.innerHTML = '<span class="bad"><i class="bi bi-exclamation-octagon me-1"></i>' + txt + ' — melebihi total booking.</span>';
            else if (total && semua < total) box.innerHTML = '<span class="warn"><i class="bi bi-info-circle me-1"></i>' + txt + ' · <b>' + (total - semua) + ' belum dirinci</b> (boleh dirinci belakangan).</span>';
            else box.innerHTML = '<span class="ok"><i class="bi bi-check-circle me-1"></i>' + txt + '.</span>';
        }

        function updateQuota() {
            ringkas();
            var rid = fR.value, s = fM.value, e = fS.value, j = +fJ.value || 0, box = $('quotaBody');

            if (!rid || !s || !e) {
                box.innerHTML = '<div class="quota-empty"><i class="bi bi-door-open d-block fs-4 mb-1"></i>Isi tanggal periode dan pilih ruangan untuk melihat sisa kuota.</div>';
                return;
            }
            if (e < s) {
                box.innerHTML = '<div class="q-msg q-bad"><i class="bi bi-x-circle"></i>Tanggal selesai harus setelah tanggal mulai.</div>';
                return;
            }
            var h = hitungBaris(aktif), eR = h.eR, kap = h.kap || 0;
            var pUsed = kap ? Math.min(100, h.used / kap * 100) : 100;
            var pNew = kap ? Math.min(100 - pUsed, j / kap * 100) : 0;
            var over = j > h.sisa;
            var msg;
            if (kap <= 0) msg = '<div class="q-msg q-warn"><i class="bi bi-exclamation-triangle"></i>Kapasitas ruangan belum diatur di master ruangan.</div>';
            else if (h.sisa <= 0) msg = '<div class="q-msg q-bad"><i class="bi bi-x-octagon"></i>Ruangan PENUH pada periode ini. Pilih ruangan atau periode lain.</div>';
            else if (over) msg = '<div class="q-msg q-bad"><i class="bi bi-exclamation-octagon"></i>Jumlah ' + j + ' orang melebihi sisa kuota (' + h.sisa + ').</div>';
            else msg = '<div class="q-msg q-ok"><i class="bi bi-check-circle"></i>Kuota cukup. Setelah booking ini sisa ' + (h.sisa - j) + ' orang.</div>';
            if (IS_ADMIN && statusDipilih() === 'pending' && (over || h.sisa <= 0)) {
                msg += '<div class="q-msg q-warn"><i class="bi bi-info-circle"></i>Status Menunggu tetap bisa disimpan; kuota dicek lagi saat di-ACC.</div>';
            }
            if (!IS_ADMIN && (over || h.sisa <= 0)) {
                msg += '<div class="q-msg q-warn"><i class="bi bi-info-circle"></i>Permintaan yang melebihi sisa kuota akan ditolak sistem.</div>';
            }
            box.innerHTML = '<div class="small fw-bold" style="color:var(--maroon)">' + esc(aktif.querySelector('.rc-no').textContent) + '</div>'
                + '<div class="q-room">' + esc(ROOMS[rid] ? ROOMS[rid].nama : '-') + '</div>'
                + '<div class="q-per">Ruangan dipakai ' + fmt(s) + ' – ' + fmt(eR) + (h.form ? ' · termasuk ' + h.form + ' org dari rincian lain di form ini' : '') + '</div>'
                + '<div class="q-grid">'
                + '<div class="q-box"><div class="v">' + kap + '</div><div class="l">Kapasitas</div></div>'
                + '<div class="q-box"><div class="v">' + h.used + '</div><div class="l">Terpakai</div></div>'
                + '<div class="q-box"><div class="v" style="color:' + (h.sisa > 0 ? '#15803d' : '#b91c1c') + '">' + h.sisa + '</div><div class="l">Sisa</div></div>'
                + '</div>'
                + '<div class="q-bar"><span style="width:' + pUsed + '%;background:#94a3b8"></span><span style="width:' + pNew + '%;background:' + (over ? '#dc2626' : '#16a34a') + '"></span></div>'
                + '<div class="d-flex justify-content-between mt-1" style="font-size:.66rem;color:#94a3b8;font-weight:700;"><span>terpakai</span><span>+ booking ini (' + j + ')</span></div>'
                + msg;
        }

        // ===== Ringkasan per hari (sama seperti kalender booking admin) =====
        var PER = {}, MAXB = 1, MINB = Infinity;
        OCC.forEach(function (o) {
            var d = parse(o.s), e = parse(o.e), g = 0;
            while (d <= e && g++ < 800) {
                var k = ymd(d);
                if (!PER[k]) PER[k] = { b: 0, o: 0, r: {} };
                PER[k].b++; PER[k].o += o.n; PER[k].r[o.r] = (PER[k].r[o.r] || 0) + o.n;
                d.setDate(d.getDate() + 1);
            }
        });
        Object.keys(PER).forEach(function (k) { if (PER[k].b > MAXB) MAXB = PER[k].b; if (PER[k].b < MINB) MINB = PER[k].b; });
        function level(b) { if (MAXB <= MINB) return 3; return Math.max(1, Math.min(5, 1 + Math.floor((b - MINB) / (MAXB - MINB + 1) * 5))); }

        function paintCell(b) {
            var d = b.getAttribute('data-d'), info = PER[d], rid = fR.value;
            if (rid) {
                var kap = ROOMS[rid] ? ROOMS[rid].kuota : 0;
                var used = info && info.r[+rid] ? info.r[+rid] : 0, sisa = Math.max(0, kap - used);
                b.className = 'day-badge ' + (sisa <= 0 ? 's-full' : (sisa <= Math.max(1, kap * 0.25) ? 's-warn' : 's-ok'));
                b.title = (ROOMS[rid] ? ROOMS[rid].nama : '') + ': terisi ' + used + ' dari ' + kap + ' — klik untuk rincian';
                b.innerHTML = sisa <= 0 ? '<b>Penuh</b><span class="sub">' + used + '/' + kap + '</span>'
                                        : '<b>' + sisa + '</b> sisa<span class="sub">terisi ' + used + '/' + kap + '</span>';
            } else if (info) {
                b.className = 'day-badge h' + level(info.b);
                b.title = info.b + ' booking aktif · ' + info.o + ' orang — klik untuk rincian per ruangan';
                b.innerHTML = '<b>' + info.b + '</b> booking<span class="sub">' + info.o + ' orang</span>';
            } else {
                b.className = 'day-badge s-ok';
                b.title = 'Belum ada booking — klik untuk rincian';
                b.innerHTML = '<span class="sub">kosong</span>';
            }
        }
        function paintAll() { document.querySelectorAll('#calOccup .day-badge').forEach(paintCell); }

        // ===== Kalender =====
        var cal = null;
        var el = $('calOccup');
        if (el && window.FullCalendar) {
            cal = new FullCalendar.Calendar(el, {
                initialView: 'dayGridMonth',
                locale: 'id',
                height: 'auto',
                headerToolbar: { left: 'prev,next', center: 'title', right: 'today' },
                buttonText: { today: 'Hari ini' },
                dayMaxEvents: 2,
                displayEventTime: false,
                selectable: true,
                dayCellDidMount: function (arg) {
                    var frame = arg.el.querySelector('.fc-daygrid-day-frame') || arg.el;
                    var b = document.createElement('div');
                    b.className = 'day-badge';
                    var top = frame.querySelector('.fc-daygrid-day-top');
                    if (top && top.nextSibling) frame.insertBefore(b, top.nextSibling); else frame.appendChild(b);
                    var d = ymd(arg.date);
                    b.setAttribute('data-d', d);
                    b.addEventListener('mousedown', function (ev) { ev.stopPropagation(); });
                    b.addEventListener('click', function (ev) { ev.stopPropagation(); openAvail(d, d); });
                    paintCell(b);
                },
                select: function (info) {
                    var en = new Date(info.end.getTime() - 864e5);
                    openAvail(info.startStr, ymd(en));
                    cal.unselect();
                },
                events: function (info, ok) {
                    var rid = fR.value;
                    var list = rid ? EVENTS.filter(function (e) { return e.extendedProps.rid === +rid; })
                                   : EVENTS.filter(function (e) { return e.extendedProps.mine; });
                    if (fM.value && fS.value && fS.value >= fM.value) {
                        list.push({ start: fM.value, end: addDay(fS.value), display: 'background', color: '#e8a3a9' });
                    }
                    ok(list);
                },
                eventClick: function (info) {
                    info.jsEvent.preventDefault();
                    var p = info.event.extendedProps;
                    if (!p || !p.ruangan) return;
                    var st = info.event.startStr, en = info.event.end ? new Date(info.event.end.getTime() - 864e5) : info.event.start;
                    var enStr = en.getFullYear() + '-' + ('0' + (en.getMonth() + 1)).slice(-2) + '-' + ('0' + en.getDate()).slice(-2);
                    var h = hitung(p.rid, st, enStr);
                    $('co-ruangan').textContent = p.ruangan || '-';
                    $('co-ins-wrap').style.display = p.instansi ? '' : 'none';
                    $('co-instansi').textContent = p.instansi || '-';
                    $('co-periode').textContent = p.periode || '-';
                    $('co-jumlah').textContent = (p.jumlah || 0) + ' orang';
                    $('co-sisa').textContent = h.sisa + ' / ' + h.kap + ' orang';
                    $('co-status').textContent = (p.mine ? 'Booking Anda · ' : '') + (p.status === 'pending' ? 'Menunggu ACC' : 'Disetujui');
                    bootstrap.Modal.getOrCreateInstance($('modalOccup')).show();
                }
            });
            cal.render();
        }

        // ===== Ketersediaan per ruangan untuk tanggal/rentang yang diklik =====
        function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
        var av = { s: null, e: null, pick: null };

        function availData(s, e) {
            return Object.keys(ROOMS).map(function (rid) {
                var kampus = {}, used = 0;
                OCC.forEach(function (o) {
                    if (o.r !== +rid || o.s > e || o.e < s) return;
                    used += o.n;
                    var k = o.i || 'Instansi';
                    if (!kampus[k]) kampus[k] = { n: 0, per: [] };
                    kampus[k].n += o.n;
                    kampus[k].per.push(fmt(o.s) + ' – ' + fmt(o.e));
                });
                var kap = ROOMS[rid].kuota || 0;
                return { rid: +rid, nama: ROOMS[rid].nama, kap: kap, used: used, sisa: Math.max(0, kap - used), kampus: kampus };
            });
        }

        function renderAvail() {
            var q = ($('av-q').value || '').toLowerCase().trim();
            var data = availData(av.s, av.e);
            var sel = +fR.value || null;
            data.sort(function (a, b) {
                if (a.rid === sel) return -1; if (b.rid === sel) return 1;
                return b.sisa - a.sisa || a.nama.localeCompare(b.nama);
            });
            var adaSisa = data.filter(function (d) { return d.sisa > 0; }).length;
            $('av-sum').innerHTML = '<span style="color:#15803d">' + adaSisa + ' ruangan masih ada sisa</span> · <span style="color:#b91c1c">' + (data.length - adaSisa) + ' penuh</span>';
            if (q) data = data.filter(function (d) {
                return d.nama.toLowerCase().indexOf(q) >= 0 || Object.keys(d.kampus).some(function (k) { return k.toLowerCase().indexOf(q) >= 0; });
            });
            var html = '';
            data.forEach(function (d) {
                var pUsed = d.kap ? Math.min(100, d.used / d.kap * 100) : 100;
                var warna = d.sisa <= 0 ? '#dc2626' : (d.sisa <= Math.max(1, d.kap * 0.25) ? '#f59e0b' : '#16a34a');
                var ks = Object.keys(d.kampus).sort(function (a, b) { return d.kampus[b].n - d.kampus[a].n; });
                var kampusHtml = ks.length ? ks.map(function (k) {
                    return '<div class="av-k"><span><b>' + esc(k) + '</b> <span class="text-muted">· ' + esc(d.kampus[k].per.join(', ')) + '</span></span><span class="n">' + d.kampus[k].n + ' org</span></div>';
                }).join('') : '<div class="av-none">Belum ada kampus yang mengisi pada rentang ini.</div>';
                html += '<div class="av-room"' + (d.rid === sel ? ' style="border-color:#e3b3b8;box-shadow:0 0 0 2px #fbe4e6"' : '') + '>'
                    + '<div class="av-top"><div class="av-name">' + esc(d.nama) + (d.rid === sel ? ' <span class="badge" style="background:#fcf0f1;color:#7c1316;font-size:.6rem;">dipilih di form</span>' : '') + '<small>' + ks.length + ' kampus mengisi</small></div>'
                    + '<div class="av-num"><b>' + d.kap + '</b><span>Kuota</span></div>'
                    + '<div class="av-num"><b>' + d.used + '</b><span>Terisi</span></div>'
                    + '<div class="av-num"><b style="color:' + warna + '">' + (d.sisa > 0 ? d.sisa : 'Penuh') + '</b><span>' + (d.sisa > 0 ? 'Kurang/sisa' : '') + '</span></div>'
                    + '<div class="av-act text-end"><button type="button" class="av-pick' + (av.pick === d.rid ? ' on' : '') + '" data-rid="' + d.rid + '">' + (av.pick === d.rid ? '<i class="bi bi-check-lg"></i> Dipilih' : 'Pilih') + '</button></div></div>'
                    + '<div class="av-bar"><span style="width:' + pUsed + '%;background:' + warna + '"></span></div>'
                    + '<div class="av-kampus">' + kampusHtml + '</div></div>';
            });
            $('av-list').innerHTML = html || '<div class="quota-empty">Tidak ada ruangan yang cocok.</div>';
        }

        function openAvail(s, e) {
            av.s = s; av.e = e; av.pick = +fR.value || null;
            var hari = Math.round((parse(e) - parse(s)) / 864e5) + 1;
            $('av-range').innerText = (s === e ? fmt(s) : fmt(s) + ' – ' + fmt(e)) + ' · ' + hari + ' hari';
            $('av-q').value = '';
            renderAvail();
            bootstrap.Modal.getOrCreateInstance($('modalAvail')).show();
        }

        $('av-list').addEventListener('click', function (ev) {
            var b = ev.target.closest('.av-pick'); if (!b) return;
            var rid = +b.getAttribute('data-rid');
            av.pick = av.pick === rid ? null : rid;
            renderAvail();
        });
        $('av-q').addEventListener('input', renderAvail);
        $('av-use').addEventListener('click', function () {
            var bk = blokDari(aktif);
            bk.querySelector('.pr-mulai').value = av.s; bk.querySelector('.pr-selesai').value = av.e;
            sinkron(bk);
            if (av.pick) fR.value = String(av.pick);
            bootstrap.Modal.getOrCreateInstance($('modalAvail')).hide();
            updateQuota(); refreshCal(true);
            fJ.focus();
        });

        function refreshCal(jump) {
            if (!cal) return;
            var rid = fR.value;
            $('calNote').innerHTML = rid
                ? 'Jadwal ruangan: <span class="cal-chip"><i class="bi bi-door-open"></i>' + esc(ROOMS[rid] ? ROOMS[rid].nama : '') + '</span>'
                : 'Kotak = jumlah booking per hari (makin gelap makin padat). Pilih ruangan untuk melihat sisa kuotanya. Klik tanggal / seret rentang untuk rincian.';
            cal.refetchEvents();
            paintAll();
            if (jump && fM.value) cal.gotoDate(fM.value);
        }

        if ($('g-rotasi') && !$('g-rotasi').disabled) $('g-rotasi').addEventListener('change', function () { updateQuota(); ringkas(); });
        // ===== Rincian per tanggal: kotak periode (tanggal + prodi) berisi beberapa ruangan =====
        var MAKS = {{ \App\Models\BookingGrup::MAKS_RINCIAN }};
        var nextI = rcWrap.querySelectorAll('.rc-row').length;
        function blokDari(el) { return el.closest('.pr-blok'); }
        // Salin tanggal & prodi periode ke semua baris ruangannya (yang dikirim ke server)
        function sinkron(bk) {
            var v = {
                '.rc-mulai': bk.querySelector('.pr-mulai').value, '.rc-selesai': bk.querySelector('.pr-selesai').value,
                '.rc-jenjang': bk.querySelector('.pr-jenjang').value, '.rc-prodi': bk.querySelector('.pr-prodiv').value,
                '.rc-semester': bk.querySelector('.pr-semester').value
            };
            bk.querySelectorAll('.rc-row').forEach(function (row) { Object.keys(v).forEach(function (c) { row.querySelector(c).value = v[c]; }); });
        }
        function jumlahBaris() { return rcWrap.querySelectorAll('.rc-row').length; }
        function tambahRuangan(bk) {
            if (jumlahBaris() >= MAKS) { alert('Maksimal ' + MAKS + ' ruangan dalam satu booking.'); return null; }
            var w = document.createElement('div');
            w.innerHTML = $('rcTpl').innerHTML.replace(/__I__/g, String(nextI++)).trim();
            var row = w.firstElementChild;
            bk.querySelector('.pr-rooms').appendChild(row);
            // Jumlah bawaan = sisa yang belum dibagi (rotasi: sisa di periode ini saja)
            var total = +$('g-total').value || 0, pakai = isRotasi() ? 0 : (+$('rcSum').dataset.sudah || 0);
            (isRotasi() ? bk : rcWrap).querySelectorAll('.rc-jumlah').forEach(function (x) { if (x !== row.querySelector('.rc-jumlah')) pakai += +x.value || 0; });
            row.querySelector('.rc-jumlah').value = Math.max(1, total - pakai);
            sinkron(bk);
            return row;
        }
        // Akhir minggu: 7 hari dari mulai, tidak melewati periode booking
        function akhirMinggu(mulai) {
            var gS = $('g-selesai').value, d = parse(mulai); d.setDate(d.getDate() + 6);
            var e = ymd(d); return gS && e > gS ? gS : e;
        }
        // Buat satu kotak periode (+1 baris ruangan); prodi ikut contoh (periode sebelumnya)
        function buatPeriode(mulai, selesai, contoh) {
            var w = document.createElement('div');
            w.innerHTML = $('prTpl').innerHTML.trim();
            var bk = w.firstElementChild;
            rcWrap.appendChild(bk);
            bk.querySelector('.pr-mulai').value = mulai || '';
            bk.querySelector('.pr-selesai').value = selesai || '';
            if (contoh) {
                ['.pr-jenjang', '.pr-prodiv', '.pr-semester'].forEach(function (c) { bk.querySelector(c).value = contoh[c] || ''; });
                if (contoh.open) bk.querySelector('.pr-prodi').open = true;
            }
            return tambahRuangan(bk);
        }
        function prodiDari(bk) {
            if (!bk) return null;
            var c = { open: bk.querySelector('.pr-prodi').open };
            ['.pr-jenjang', '.pr-prodiv', '.pr-semester'].forEach(function (k) { c[k] = bk.querySelector(k).value; });
            return c;
        }
        function tambahPeriode() {
            if (jumlahBaris() >= MAKS) { alert('Maksimal ' + MAKS + ' ruangan dalam satu booking.'); return; }
            var bks = rcWrap.querySelectorAll('.pr-blok'), prev = bks.length ? bks[bks.length - 1] : null;
            var akhir = prev ? prev.querySelector('.pr-selesai').value : '', gS = $('g-selesai').value;
            // Lanjut sehari setelah periode sebelumnya, satu minggu
            var mulai = akhir ? addDay(akhir) : $('g-mulai').value;
            if (gS && mulai && mulai > gS) mulai = '';
            var row = buatPeriode(mulai, mulai ? akhirMinggu(mulai) : '', prodiDari(prev));
            if (!row) return;
            pasang(row); updateQuota(); refreshCal(true);
            (mulai ? row.querySelector('.rc-ruangan') : blokDari(row).querySelector('.pr-mulai')).focus();
        }
        // Bawaan: rincian dipetakan per minggu sepanjang periode booking
        function belumDiisi() { return ![].some.call(rcWrap.querySelectorAll('.rc-ruangan'), function (x) { return !!x.value; }); }
        function petakanMingguan() {
            var gM = $('g-mulai').value, gS = $('g-selesai').value;
            if (!gM || !gS || gS < gM) return false;
            var contoh = prodiDari(rcWrap.querySelector('.pr-blok'));
            rcWrap.innerHTML = '';
            var m = gM, n = 0;
            while (m <= gS && n < MAKS) { var e = akhirMinggu(m); buatPeriode(m, e, contoh); m = addDay(e); n++; }
            pasang(rcWrap.querySelector('.rc-row')); updateQuota(); refreshCal(true);
            return true;
        }
        rcWrap.querySelectorAll('.pr-blok').forEach(sinkron);

        rcWrap.addEventListener('focusin', function (ev) {
            var row = ev.target.closest('.rc-row');
            if (!row) { var bk = blokDari(ev.target); if (bk && !bk.contains(aktif)) row = bk.querySelector('.rc-row'); }
            if (row && row !== aktif) { pasang(row); updateQuota(); refreshCal(!!fM.value); }
        });
        rcWrap.addEventListener('input', function (ev) {
            if (ev.target.classList.contains('pr-semester')) sinkron(blokDari(ev.target));
            if (ev.target.classList.contains('rc-jumlah')) updateQuota();
        });
        rcWrap.addEventListener('change', function (ev) {
            var bk = blokDari(ev.target); if (!bk) return;
            var t = ev.target.classList;
            if (t.contains('pr-mulai') || t.contains('pr-selesai') || t.contains('pr-jenjang') || t.contains('pr-prodiv') || t.contains('pr-semester')) {
                if (t.contains('pr-mulai')) {
                    var sl = bk.querySelector('.pr-selesai');
                    if (sl.value && sl.value < ev.target.value) sl.value = '';
                }
                sinkron(bk);
                if (!bk.contains(aktif)) pasang(bk.querySelector('.rc-row'));
                updateQuota(); refreshCal(t.contains('pr-mulai')); return;
            }
            var row = ev.target.closest('.rc-row'); if (!row) return;
            if (row !== aktif) pasang(row);
            updateQuota(); refreshCal(false);
        });
        rcWrap.addEventListener('click', function (ev) {
            var bk = blokDari(ev.target); if (!bk) return;
            if (ev.target.closest('.pr-addroom')) {
                var row = tambahRuangan(bk);
                if (row) { pasang(row); updateQuota(); refreshCal(false); row.querySelector('.rc-ruangan').focus(); }
                return;
            }
            if (ev.target.closest('.pr-del')) {
                var semua = rcWrap.querySelectorAll('.pr-blok');
                if (semua.length <= 1) return;
                var lain = bk.previousElementSibling || bk.nextElementSibling;
                var adaAktif = bk.contains(aktif);
                bk.remove();
                if (adaAktif) pasang(lain.querySelector('.rc-row'));
                updateQuota(); refreshCal(false); return;
            }
            var d = ev.target.closest('.rc-del'); if (!d) return;
            var row2 = d.closest('.rc-row');
            if (bk.querySelectorAll('.rc-row').length <= 1) return;
            var lain2 = row2.previousElementSibling || row2.nextElementSibling;
            row2.remove();
            if (row2 === aktif) pasang(lain2);
            updateQuota(); refreshCal(false);
        });
        $('rcAdd').addEventListener('click', tambahPeriode);
        if ($('rcMinggu')) $('rcMinggu').addEventListener('click', function () {
            if (!$('g-mulai').value || !$('g-selesai').value) { alert('Isi Periode Mulai dan Periode Selesai dulu.'); return; }
            if (!belumDiisi() && !confirm('Rincian yang sudah diisi akan diganti dengan periode per minggu (ruangan dikosongkan). Lanjutkan?')) return;
            petakanMingguan();
        });
        ['g-mulai', 'g-selesai', 'g-total'].forEach(function (id) {
            var el = $(id); if (!el || el.type === 'hidden') return;
            el.addEventListener(id === 'g-total' ? 'input' : 'change', function () {
                if (id !== 'g-total' && belumDiisi() && petakanMingguan()) return;
                // Rincian pertama yang tanggalnya masih kosong ikut periode booking
                if (id !== 'g-total') rcWrap.querySelectorAll('.pr-blok').forEach(function (bk) {
                    var m = bk.querySelector('.pr-mulai'), sl = bk.querySelector('.pr-selesai');
                    if (id === 'g-mulai' && !m.value) m.value = el.value;
                    if (id === 'g-selesai' && !sl.value) sl.value = el.value;
                    sinkron(bk);
                });
                updateQuota(); refreshCal(id === 'g-mulai');
            });
        });
        document.querySelectorAll('input[name="status"]').forEach(function (r) { r.addEventListener('change', updateQuota); });

        updateQuota(); refreshCal(true);
    });
</script>
@endsection
