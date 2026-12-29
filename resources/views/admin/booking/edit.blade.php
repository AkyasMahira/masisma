@extends('layouts.app')

@section('title', 'Edit Booking Ruangan')

@section('content')
@php
    if (old('poin_nama') !== null) {
        $poinList = [];
        foreach ((array) old('poin_nama', []) as $i => $pn) {
            $poinList[] = ['nama' => (string) $pn, 'kategori' => (string) (old('poin_kategori.' . $i) ?? '')];
        }
    } else {
        $poinList = collect((array) ($booking->poin_penilaian_json ?? []))->map(function ($p) {
            return ['nama' => (string) ($p['nama'] ?? ''), 'kategori' => (string) ($p['kategori'] ?? '')];
        })->all();
    }
    $poinList = array_values(array_filter($poinList, function ($p) { return trim($p['nama']) !== '' || trim($p['kategori']) !== ''; }));
    if (!count($poinList)) $poinList = [['nama' => '', 'kategori' => '']];
@endphp
<style>
    .eb { --m:#7c1316; --ml:#a3191d; --ms:#fcf0f1; width:100%; }
    .eb-grid { display:grid; grid-template-columns:1fr; gap:0 18px; }
    @media (min-width:1200px) { .eb-grid { grid-template-columns:1fr 1fr; } .eb-grid > .eb-card { display:flex; flex-direction:column; } .eb-grid > .eb-card > .bd { flex:1; } }
    .eb-head { background:linear-gradient(135deg,#7c1316,#5e0e10); color:#fff; border-radius:18px; padding:22px 26px; box-shadow:0 10px 28px rgba(124,19,22,.22); margin-bottom:18px; }
    .eb-head .kecil { font-size:.74rem; letter-spacing:.6px; text-transform:uppercase; opacity:.75; font-weight:700; }
    .eb-head h4 { font-weight:800; margin:2px 0 12px; }
    .eb-chips { display:flex; flex-wrap:wrap; gap:8px; }
    .eb-chip { background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.22); border-radius:20px; padding:5px 12px; font-size:.8rem; font-weight:600; display:inline-flex; gap:6px; align-items:center; }
    .eb-chip.st-approved { background:#dcfce7; color:#166534; border-color:#dcfce7; }
    .eb-chip.st-pending { background:#fef3c7; color:#92400e; border-color:#fef3c7; }
    .eb-chip.st-rejected { background:#fee2e2; color:#991b1b; border-color:#fee2e2; }
    .eb-card { background:#fff; border-radius:16px; box-shadow:0 4px 18px rgba(0,0,0,.06); margin-bottom:16px; overflow:hidden; }
    .eb-card > .hd { display:flex; align-items:center; gap:10px; padding:14px 20px; border-bottom:1px solid #f1f5f9; }
    .eb-card > .hd .no { width:28px; height:28px; border-radius:8px; background:var(--ms); color:var(--m); font-weight:800; display:grid; place-items:center; font-size:.85rem; flex-shrink:0; }
    .eb-card > .hd b { color:#1f2937; } .eb-card > .hd small { color:#94a3b8; margin-left:auto; font-size:.76rem; text-align:right; }
    .eb-card > .bd { padding:18px 20px; }
    .eb .form-label { font-weight:700; font-size:.8rem; color:#475569; margin-bottom:5px; }
    .eb .form-control, .eb .form-select { border-radius:10px; padding:.6rem .8rem; border-color:#e2e8f0; font-size:.92rem; }
    .eb .form-control:focus, .eb .form-select:focus { border-color:var(--m); box-shadow:0 0 0 .2rem rgba(124,19,22,.12); }
    .eb-info { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
    .eb-info span { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:6px 11px; font-size:.8rem; color:#334155; }
    .eb-info span b { color:var(--m); }
    .eb-info span.warn { background:#fff7ed; border-color:#fed7aa; color:#9a3412; }
    .komp-row { display:flex; gap:6px; margin-bottom:6px; }
    .komp-row .btn-x { border:1px solid #e5e7eb; background:#fff; color:#94a3b8; border-radius:10px; width:40px; flex-shrink:0; }
    .komp-row .btn-x:hover { color:#dc2626; border-color:#fca5a5; }
    .btn-add { border:1.5px dashed #d6dbe1; background:#fff; color:#64748b; border-radius:10px; font-weight:700; font-size:.8rem; padding:6px 12px; }
    .btn-add:hover { border-color:var(--m); color:var(--m); }
    .hint { font-size:.76rem; color:#94a3b8; }
    .eb-kuota { display:flex; gap:12px; align-items:flex-start; background:#fff7ed; border:1px solid #fed7aa; border-radius:14px; padding:14px 16px; cursor:pointer; margin-bottom:16px; }
    .eb-kuota input { width:19px; height:19px; margin-top:2px; accent-color:var(--m); flex-shrink:0; cursor:pointer; }
    .eb-kuota b { color:#9a3412; } .eb-kuota div { font-size:.82rem; color:#7c2d12; }
    .eb-bar { position:sticky; bottom:0; z-index:5; background:rgba(255,255,255,.96); backdrop-filter:blur(4px); border-radius:16px 16px 0 0; box-shadow:0 -6px 18px rgba(0,0,0,.06); padding:12px 20px; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
    .eb-bar .ring { font-size:.8rem; color:#64748b; }
    .btn-maroon { background:var(--m); color:#fff; border:none; border-radius:10px; padding:10px 22px; font-weight:700; }
    .btn-maroon:hover { background:var(--ml); color:#fff; }
    .btn-light-c { background:#f1f5f9; color:#475569; border:none; border-radius:10px; padding:10px 20px; font-weight:600; text-decoration:none; }
    .btn-light-c:hover { background:#e2e8f0; color:#1f2937; }
</style>

@php
    $namaInstansi = optional($booking->mou)->nama_instansi ?? optional($booking->mou)->nama_universitas;
    $stLabel = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$booking->status] ?? $booking->status;
    $ruanganNow = $ruangans->firstWhere('id', $booking->ruangan_id);
@endphp
<div class="container-fluid py-4">
<div class="eb">
    <div class="eb-head">
        <div class="kecil"><i class="bi bi-pencil-square me-1"></i>Edit Booking #{{ $booking->id }}</div>
        <h4>{{ $namaInstansi }}</h4>
        <div class="eb-chips">
            <span class="eb-chip st-{{ $booking->status }}"><i class="bi bi-circle-fill" style="font-size:.5rem"></i>{{ $stLabel }}</span>
            <span class="eb-chip"><i class="bi bi-door-open"></i>{{ optional($ruanganNow)->nm_ruangan ?? '-' }}</span>
            <span class="eb-chip"><i class="bi bi-calendar3"></i>{{ optional($booking->tanggal_mulai)->translatedFormat('d M Y') }} – {{ optional($booking->tanggal_selesai)->translatedFormat('d M Y') }}</span>
            <span class="eb-chip"><i class="bi bi-people"></i>{{ $terisi }} / {{ $booking->jumlah_peserta }} peserta terdaftar</span>
        </div>
    </div>

    @if(session('error'))<div class="alert alert-danger border-0 shadow-sm rounded-4"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger border-0 shadow-sm rounded-4"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <form action="{{ route('admin.booking.update', $booking->id) }}" method="POST" id="fEdit">
        @csrf @method('PUT')

        <div class="eb-grid">
        <div class="eb-card">
            <div class="hd"><span class="no">1</span><b>Ruangan &amp; Rentang</b><small>Mempersempit rentang selalu boleh</small></div>
            <div class="bd">
                <div class="mb-3">
                    <label class="form-label">Ruangan <span class="text-danger">*</span></label>
                    <select name="ruangan_id" id="ebRuangan" class="form-select" required>
                        @foreach($ruangans as $r)
                            <option value="{{ $r->id }}" data-kuota="{{ (int) $r->kuota_ruangan }}" {{ (string)old('ruangan_id', $booking->ruangan_id)===(string)$r->id ? 'selected':'' }}>{{ $r->nm_ruangan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Stase <span class="text-muted fw-normal small">(opsional — mis. KMB, Gadar, Manajemen)</span></label>
                    <input type="text" name="stase" class="form-control" maxlength="100" list="daftarStaseAdm" value="{{ old('stase', $booking->stase) }}" placeholder="Kosongkan bila tanpa stase">
                    <datalist id="daftarStaseAdm">@foreach(\App\Models\Mahasiswa::daftarStase() as $st)<option value="{{ $st }}">@endforeach</datalist>
                    <div class="form-text">Ikut ke jadwal ruangan mahasiswa dari rincian ini. Ruangan sama dengan stase berbeda dinilai terpisah oleh kepala ruangan.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_mulai" id="ebMulai" class="form-control" value="{{ old('tanggal_mulai', optional($booking->tanggal_mulai)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_selesai" id="ebSelesai" class="form-control" value="{{ old('tanggal_selesai', optional($booking->tanggal_selesai)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jumlah Peserta <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_peserta" id="ebJumlah" class="form-control" min="{{ max(1, $terisi) }}" value="{{ old('jumlah_peserta', $booking->jumlah_peserta) }}" required>
                    </div>
                </div>
                <div class="eb-info" id="ebInfo"></div>
            </div>
        </div>

        <div class="eb-card">
            <div class="hd"><span class="no">2</span><b>Status &amp; Pengisian Peserta</b></div>
            <div class="bd row g-3">
                <div class="col-md-6">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="pending" {{ old('status',$booking->status)==='pending'?'selected':'' }}>Menunggu</option>
                        <option value="approved" {{ old('status',$booking->status)==='approved'?'selected':'' }}>Disetujui</option>
                        <option value="rejected" {{ old('status',$booking->status)==='rejected'?'selected':'' }}>Ditolak</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Batas Pengisian Peserta</label>
                    <input type="date" name="batas_pengisian" class="form-control" value="{{ old('batas_pengisian', optional($booking->batas_pengisian)->format('Y-m-d')) }}">
                    <div class="hint mt-1">Kosongkan bila tidak dibatasi.</div>
                </div>
            </div>
        </div>

        <div class="eb-card">
            <div class="hd"><span class="no">3</span><b>Poin Penilaian dari Kampus</b><small>opsional</small></div>
            <div class="bd">
                <div class="hint mb-2"><i class="bi bi-info-circle me-1"></i>Isi bila kampus punya format penilaian sendiri. Kepala ruangan akan menilai mahasiswa dari booking ini memakai poin di bawah. Kosongkan untuk memakai indikator penilaian ruangan RS.</div>
                <div id="poinWrap">
                    @foreach($poinList as $p)
                        <div class="komp-row">
                            <input type="text" name="poin_nama[]" class="form-control" value="{{ $p['nama'] }}" maxlength="150" placeholder="mis. Asuhan Keperawatan">
                            <input type="text" name="poin_kategori[]" class="form-control" value="{{ $p['kategori'] }}" maxlength="80" placeholder="Kelompok (opsional), mis. Keterampilan" style="max-width:42%;">
                            <button type="button" class="btn-x" title="Hapus" onclick="hapusPoin(this)"><i class="bi bi-x-lg"></i></button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn-add" onclick="tambahPoin()"><i class="bi bi-plus-lg me-1"></i>Tambah Poin</button>
                <div class="hint mt-1">Perubahan poin ikut diterapkan ke mahasiswa yang sudah disetujui dari booking ini.</div>
            </div>
        </div>

        <div class="eb-card">
            <div class="hd"><span class="no">4</span><b>Keterangan &amp; Catatan</b></div>
            <div class="bd row g-3">
                <div class="col-md-6">
                    <label class="form-label">Keterangan Instansi</label>
                    <textarea name="keterangan" class="form-control" rows="3">{{ old('keterangan', $booking->keterangan) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Catatan Admin</label>
                    <textarea name="catatan_admin" class="form-control" rows="3">{{ old('catatan_admin', $booking->catatan_admin) }}</textarea>
                </div>
            </div>
        </div>

        </div>

        <label class="eb-kuota" for="abaikanKuota">
            <input type="checkbox" name="abaikan_kuota" value="1" id="abaikanKuota" @checked(old('abaikan_kuota'))>
            <div><b>Tetap simpan meski kuota penuh</b><br>Kuota hanya dicek bila perubahan menambah beban ruangan (rentang melebar, jumlah naik, pindah ruangan, atau baru disetujui). Mempersempit rentang selalu boleh tanpa centang ini.</div>
        </label>

        <div class="eb-bar">
            <span class="ring" id="ebRingkas"></span>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.booking.index') }}" class="btn-light-c">Batal</a>
                <button type="submit" class="btn-maroon"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
            </div>
        </div>
    </form>
</div>
</div>
<script>
    (function () {
        var LAMA = { mulai: @json(optional($booking->tanggal_mulai)->format('Y-m-d')), selesai: @json(optional($booking->tanggal_selesai)->format('Y-m-d')), jumlah: {{ (int) $booking->jumlah_peserta }}, ruangan: {{ (int) $booking->ruangan_id }} };
        var TERISI = {{ (int) $terisi }};
        var el = function (id) { return document.getElementById(id); };
        var fmt = function (s) { if (!s) return '-'; var d = new Date(s + 'T00:00:00'); return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }); };
        function perbarui() {
            var m = el('ebMulai').value, s = el('ebSelesai').value, j = parseInt(el('ebJumlah').value || '0', 10);
            var opt = el('ebRuangan').selectedOptions[0], kuota = opt ? opt.dataset.kuota : '-';
            var h = [];
            if (m && s) {
                var hari = Math.round((new Date(s) - new Date(m)) / 864e5) + 1;
                h.push(hari > 0 ? '<span>Durasi <b>' + hari + ' hari</b> (± ' + Math.round(hari / 7 * 10) / 10 + ' minggu)</span>' : '<span class="warn">Tanggal selesai sebelum tanggal mulai</span>');
            }
            h.push('<span>Kuota ruangan <b>' + kuota + ' orang</b></span>');
            h.push('<span>Peserta terdaftar <b>' + TERISI + '</b></span>');
            if (j && j < TERISI) h.push('<span class="warn">Jumlah tidak boleh di bawah peserta terdaftar (' + TERISI + ')</span>');
            var melebar = (m && LAMA.mulai && m < LAMA.mulai) || (s && LAMA.selesai && s > LAMA.selesai) || j > LAMA.jumlah || parseInt(opt ? opt.value : 0, 10) !== LAMA.ruangan;
            if (melebar) h.push('<span class="warn"><i class="bi bi-exclamation-circle me-1"></i>Perubahan menambah beban — kuota akan dicek</span>');
            el('ebInfo').innerHTML = h.join('');
            var beda = m !== LAMA.mulai || s !== LAMA.selesai;
            el('ebRingkas').innerHTML = beda ? 'Rentang: ' + fmt(LAMA.mulai) + ' – ' + fmt(LAMA.selesai) + ' → <b style="color:#7c1316">' + fmt(m) + ' – ' + fmt(s) + '</b>' : 'Rentang tidak berubah';
        }
        ['ebMulai', 'ebSelesai', 'ebJumlah', 'ebRuangan'].forEach(function (id) { el(id).addEventListener('input', perbarui); el(id).addEventListener('change', perbarui); });
        perbarui();
    })();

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
</script>
@endsection
