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
    :root { --maroon:#7c1316; --maroon-light:#a3191d; --radius:16px; }
    .form-card { background:#fff; border-radius:var(--radius); box-shadow:0 10px 30px rgba(0,0,0,.08); max-width:760px; margin:0 auto; overflow:hidden; }
    .card-head { background:var(--maroon); color:#fff; padding:1.2rem 1.5rem; border-bottom:4px solid var(--maroon-light); }
    .form-label { font-weight:600; font-size:.88rem; color:#1f2937; }
    .form-control, .form-select { border-radius:10px; padding:.6rem .8rem; }
    .form-control:focus, .form-select:focus { border-color:var(--maroon); box-shadow:0 0 0 .2rem rgba(124,19,22,.12); }
    .btn-maroon { background:var(--maroon); color:#fff; border:none; border-radius:10px; padding:10px 20px; font-weight:700; }
    .btn-maroon:hover { background:var(--maroon-light); color:#fff; }
    .komp-row { display:flex; gap:6px; margin-bottom:6px; }
    .komp-row .btn-x { border:1px solid #e5e7eb; background:#fff; color:#94a3b8; border-radius:10px; width:40px; flex-shrink:0; }
    .komp-row .btn-x:hover { color:#dc2626; border-color:#fca5a5; }
    .btn-add { border:1.5px dashed #d6dbe1; background:#fff; color:#64748b; border-radius:10px; font-weight:700; font-size:.8rem; padding:6px 12px; }
    .btn-add:hover { border-color:var(--maroon); color:var(--maroon); }
    .hint { font-size:.76rem; color:#94a3b8; }
    .btn-light-c { background:#f1f5f9; color:#475569; border:none; border-radius:10px; padding:10px 20px; font-weight:600; text-decoration:none; }
</style>

<div class="container-fluid py-4">
    <div class="form-card">
        <div class="card-head"><h5 class="mb-0 fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Booking — {{ optional($booking->mou)->nama_instansi ?? optional($booking->mou)->nama_universitas }}</h5></div>

        @if(session('error'))<div class="alert alert-danger m-3 mb-0">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger m-3 mb-0"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

        <form action="{{ route('admin.booking.update', $booking->id) }}" method="POST" class="p-4">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label">Ruangan <span class="text-danger">*</span></label>
                <select name="ruangan_id" class="form-select" required>
                    @foreach($ruangans as $r)
                        <option value="{{ $r->id }}" {{ (string)old('ruangan_id', $booking->ruangan_id)===(string)$r->id ? 'selected':'' }}>{{ $r->nm_ruangan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Jumlah Peserta <span class="text-danger">*</span></label>
                    <input type="number" name="jumlah_peserta" class="form-control" min="1" value="{{ old('jumlah_peserta', $booking->jumlah_peserta) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai', optional($booking->tanggal_mulai)->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_selesai" class="form-control" value="{{ old('tanggal_selesai', optional($booking->tanggal_selesai)->format('Y-m-d')) }}" required>
                </div>
            </div>
            <div class="row g-3 mt-0">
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
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label">Keterangan Instansi</label>
                <textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan', $booking->keterangan) }}</textarea>
            </div>
            <div class="mt-3">
                <label class="form-label mb-1">Poin Penilaian dari Kampus (opsional)</label>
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
            <div class="mt-3">
                <label class="form-label">Catatan Admin</label>
                <textarea name="catatan_admin" class="form-control" rows="2">{{ old('catatan_admin', $booking->catatan_admin) }}</textarea>
            </div>

            <div class="mt-3 p-2 px-3" style="background:#fff7ed;border-radius:10px;font-size:.84rem;">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="abaikan_kuota" value="1" id="abaikanKuota" @checked(old('abaikan_kuota'))>
                    <label class="form-check-label" for="abaikanKuota"><b>Tetap simpan meski kuota penuh</b> — kuota hanya dicek bila perubahan menambah beban ruangan (rentang melebar, jumlah naik, pindah ruangan, atau baru disetujui). Mempersempit rentang selalu boleh.</label>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('admin.booking.index') }}" class="btn-light-c">Batal</a>
                <button type="submit" class="btn-maroon"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<script>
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
