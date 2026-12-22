@extends('layouts.app')

@section('title', 'Daftar Anak Magang')

@section('content')
@php
    $rotasi = $rotasi ?? null;
    $daftar = $rotasi ? $rotasi['pesertas'] : $booking->pesertas;
    $kapasitas = $rotasi ? (int) $rotasi['grup']->total_peserta : (int) $booking->jumlah_peserta;
    $terisiCap = $rotasi ? $rotasi['terisiGrup'] : $booking->pesertas->count();
    $nmRuang = $rotasi['namaRincian'] ?? [];
@endphp
<style>
    .rot-box { background:#fcf0f1; border-radius:12px; padding:10px 12px; margin-bottom:10px; }
    .rot-box .lbl { font-size:.72rem; font-weight:800; color:#7c1316; text-transform:uppercase; letter-spacing:.3px; }
    .rot-chip { display:inline-block; background:#f1f5f9; border-radius:8px; padding:2px 8px; font-size:.72rem; margin:1px 2px 1px 0; white-space:nowrap; }
    .rot-chip b { color:#7c1316; }
    :root { --maroon:#7c1316; --maroon-light:#a3191d; --maroon-subtle:#fcf0f1; --radius:14px; --shadow:0 4px 20px rgba(0,0,0,.05); }
    .card-soft { background:#fff; border-radius:var(--radius); box-shadow:var(--shadow); }
    .btn-maroon { background:var(--maroon); color:#fff; border:none; border-radius:10px; font-weight:700; }
    .btn-maroon:hover { background:var(--maroon-light); color:#fff; }
    .form-control, .form-select { border-radius:9px; }
    .form-control:focus, .form-select:focus { border-color:var(--maroon); box-shadow:0 0 0 .2rem rgba(124,19,22,.12); }
    .table thead th { background:var(--maroon-subtle); color:var(--maroon); font-size:.76rem; text-transform:uppercase; }
    .info-head { background: linear-gradient(135deg,#7c1316,#5f0f12); color:#fff; border-radius:var(--radius); padding:20px 24px; margin-bottom:1.25rem; }
    .info-head .meta { opacity:.9; font-size:.85rem; }
    .cap-pill { background:rgba(255,255,255,.18); border-radius:20px; padding:4px 14px; font-weight:700; font-size:.85rem; }
    .pill { padding:3px 10px; border-radius:20px; font-size:.72rem; font-weight:700; }
    .b-pending { background:#fef3c7; color:#b45309; } .b-approved { background:#dcfce7; color:#15803d; } .b-rejected { background:#fee2e2; color:#b91c1c; }
</style>

<div class="container-fluid py-3">
    <a href="{{ route('instansi.dashboard') }}" class="btn btn-light border mb-3"><i class="bi bi-arrow-left me-1"></i> Kembali</a>

    <div class="info-head d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-people-fill me-2"></i>Daftar Anak Magang</h5>
            <div class="meta">
                @if($rotasi)
                <i class="bi bi-arrow-repeat me-1"></i>Booking rotasi · {{ count($rotasi['periode']) }} periode
                &nbsp;·&nbsp; <i class="bi bi-calendar-range me-1"></i>{{ $rotasi['grup']->tanggal_mulai->format('d/m/Y') }} - {{ $rotasi['grup']->tanggal_selesai->format('d/m/Y') }}
                @else
                <i class="bi bi-door-open me-1"></i>{{ optional($booking->ruangan)->nm_ruangan }}
                &nbsp;·&nbsp; <i class="bi bi-calendar-range me-1"></i>{{ optional($booking->tanggal_mulai)->format('d/m/Y') }} - {{ optional($booking->tanggal_selesai)->format('d/m/Y') }}
                @endif
                &nbsp;·&nbsp; Status: {{ ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'][$booking->status] ?? $booking->status }}
            </div>
        </div>
        <span class="cap-pill">{{ $terisiCap }} / {{ $kapasitas }} peserta</span>
    </div>

    @include('instansi._pengingat_mou', ['mou' => $booking->mou])
    @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if(session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    @if($rotasi)
        <div class="alert alert-light border small"><i class="bi bi-arrow-repeat me-1"></i>Mahasiswa yang sama berpindah ruangan tiap periode. Cukup isi <b>{{ $kapasitas }} nama sekali</b>, lalu pilih ruangan setiap periode sesuai jadwal kampus. Jadwal masih bisa diubah lewat tombol <i class="bi bi-pencil"></i> selama peserta belum di-ACC.</div>
    @endif
    <div class="row g-3">
        {{-- Form tambah --}}
        <div class="col-lg-4">
            <div class="card-soft p-3">
                <h6 class="fw-bold mb-3" style="color:var(--maroon);"><i class="bi bi-person-plus me-1"></i> Tambah Peserta</h6>
                @if($booking->batas_pengisian)
                    <div class="alert {{ $booking->pengisianDibuka() ? 'alert-info' : 'alert-secondary' }} small py-2">
                        <i class="bi bi-clock me-1"></i>Batas pengisian: <strong>{{ $booking->batas_pengisian->format('d/m/Y') }}</strong>
                        {{ $booking->pengisianDibuka() ? '' : '(sudah ditutup)' }}
                    </div>
                @endif
                @if(!$booking->pengisianDibuka())
                    <div class="alert alert-secondary small mb-0">Pengisian peserta sudah <strong>ditutup</strong> (melewati batas dari admin). Hubungi admin diklat bila perlu menambah.</div>
                @elseif($terisiCap >= $kapasitas)
                    <div class="alert alert-warning small mb-0">Kuota peserta booking ini sudah penuh ({{ $kapasitas }} orang).</div>
                @else
                <form action="{{ route('instansi.booking.peserta.store', $booking->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2"><label class="form-label small fw-semibold">Nama <span class="text-danger">*</span></label><input type="text" name="nama" class="form-control form-control-sm" value="{{ old('nama') }}" required></div>
                    @if($rotasi)
                        <div class="rot-box">
                            <div class="lbl mb-1"><i class="bi bi-arrow-repeat me-1"></i>Jadwal ruangan <span class="text-danger">*</span></div>
                            @include('instansi._rotasi_pilih', ['periode' => $rotasi['periode'], 'pilih' => (array) old('rotasi', []), 'idPrefix' => 'n'])
                        </div>
                    @endif
                    <div class="row g-2">
                        <div class="col-6 mb-2"><label class="form-label small fw-semibold">NIM</label><input type="text" name="nim" class="form-control form-control-sm" value="{{ old('nim') }}"></div>
                        <div class="col-6 mb-2"><label class="form-label small fw-semibold">JK</label>
                            <select name="jenis_kelamin" class="form-select form-select-sm">
                                <option value="">-</option>
                                <option value="L" {{ old('jenis_kelamin')==='L'?'selected':'' }}>Laki-laki</option>
                                <option value="P" {{ old('jenis_kelamin')==='P'?'selected':'' }}>Perempuan</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Email <span class="text-muted">(untuk akun login)</span></label><input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}" placeholder="opsional"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Program Studi</label><input type="text" name="prodi" class="form-control form-control-sm" value="{{ old('prodi') }}"></div>
                    <div class="row g-2">
                        <div class="col-6 mb-2"><label class="form-label small fw-semibold">Tipe <span class="text-danger">*</span></label>
                            <select name="tipe_mahasiswa" class="form-select form-select-sm" required>
                                <option value="magang" {{ old('tipe_mahasiswa','magang')==='magang'?'selected':'' }}>Magang</option>
                                <option value="pkl" {{ old('tipe_mahasiswa')==='pkl'?'selected':'' }}>PKL</option>
                            </select>
                        </div>
                        <div class="col-6 mb-2"><label class="form-label small fw-semibold">No. HP</label><input type="text" name="no_hp" class="form-control form-control-sm" value="{{ old('no_hp') }}"></div>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="weekend_aktif" value="0">
                        <input class="form-check-input" type="checkbox" name="weekend_aktif" value="1" id="wk" {{ old('weekend_aktif') ? 'checked' : '' }}>
                        <label class="form-check-label small" for="wk">Aktif di akhir pekan (Sabtu/Minggu)</label>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Pas Foto <span class="text-muted">(untuk ID card)</span></label><input type="file" name="foto" class="form-control form-control-sm" accept="image/*"></div>
                    <div class="alert alert-light border small py-2 mb-2"><i class="bi bi-info-circle me-1"></i>Kompetensi yang <strong>dimiliki</strong> diisi sekali di form booking (berlaku untuk semua peserta).</div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Keterangan</label><textarea name="keterangan" class="form-control form-control-sm" rows="2">{{ old('keterangan') }}</textarea></div>
                    <button type="submit" class="btn-maroon btn-sm w-100"><i class="bi bi-plus-lg me-1"></i> Tambah</button>
                </form>
                @endif
            </div>
        </div>

        {{-- Daftar --}}
        <div class="col-lg-8">
            <div class="card-soft">
                <div class="p-3 border-bottom"><h6 class="mb-0 fw-bold"><i class="bi bi-list-ul me-1"></i> Peserta Terdaftar</h6></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th width="5%">No</th><th>Nama</th>@if($rotasi)<th>Jadwal ruangan</th>@endif<th>NIM</th><th>Prodi</th><th>JK</th><th>No. HP</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody>
                            @php $stMap = ['pending'=>['b-pending','Menunggu ACC'],'approved'=>['b-approved','Jadi Mahasiswa'],'rejected'=>['b-rejected','Ditolak']]; @endphp
                            @forelse($daftar as $i => $p)
                            @php $stt = $p->status ?? 'pending'; $sm = $stMap[$stt] ?? ['b-pending', $stt]; @endphp
                            <tr>
                                <td class="text-muted">{{ $i+1 }}</td>
                                <td class="fw-semibold">{{ $p->nama }}
                                    @if($p->mahasiswa_id)<div class="text-muted fw-normal" style="font-size:.68rem;"><i class="bi bi-person-check me-1"></i>{{ \Illuminate\Support\Str::contains((string) $p->catatan_admin, 'Mendaftar sendiri') ? 'Mendaftar sendiri' : 'Akun mahasiswa' }} · {{ optional($p->created_at)->format('d/m/Y H:i') }}</div>@endif
                                </td>
                                @if($rotasi)
                                    <td>
                                        @php $jd = collect((array) ($p->rotasi_json ?: [$p->booking_ruangan_id])); @endphp
                                        @foreach($rotasi['rincian']->whereIn('id', $jd->all()) as $r)
                                            <span class="rot-chip">{{ $r->tanggal_mulai->format('d/m') }}–{{ $r->tanggal_selesai->format('d/m') }} <b>{{ $nmRuang[$r->id] ?? '' }}</b></span>
                                        @endforeach
                                    </td>
                                @endif
                                <td>{{ $p->nim ?: '-' }}</td>
                                <td>{{ $p->prodi ?: '-' }}</td>
                                <td>{{ $p->jenis_kelamin ?: '-' }}</td>
                                <td>{{ $p->no_hp ?: '-' }}</td>
                                <td class="text-center"><span class="pill {{ $sm[0] }}">{{ $sm[1] }}</span>
                                    @if($stt==='rejected' && $p->catatan_admin)<div class="text-muted" style="font-size:.65rem;">{{ $p->catatan_admin }}</div>@endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-ubah" title="Ubah data"
                                        data-url="{{ route('instansi.booking.peserta.update', [$p->booking_ruangan_id, $p->id]) }}"
                                        data-nama="{{ $p->nama }}" data-nim="{{ $p->nim }}" data-jk="{{ $p->jenis_kelamin }}" data-hp="{{ $p->no_hp }}"
                                        data-rotasi='@json(array_values((array) ($p->rotasi_json ?: [])))' data-terkunci="{{ $p->mahasiswa_id ? 1 : 0 }}"><i class="bi bi-pencil"></i></button>
                                    @if($p->mahasiswa_id)
                                        <a href="{{ route('instansi.mahasiswa.id_card', $p->mahasiswa_id) }}" class="btn btn-sm btn-outline-primary" title="Lihat & unduh ID card"><i class="bi bi-person-badge"></i></a>
                                    @endif
                                    <form action="{{ route('instansi.booking.peserta.destroy', [$p->booking_ruangan_id, $p->id]) }}" method="POST" class="d-inline" data-no-confirm="1"
                                        data-pesan="{{ $p->mahasiswa_id ? 'Hapus pendaftaran ' . $p->nama . '? Data mahasiswanya ikut dihapus dan kuota kembali bertambah. Tidak bisa bila sudah pernah absen.' : 'Hapus peserta ' . $p->nama . '?' }}" onsubmit="return confirm(this.dataset.pesan)">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="{{ $rotasi ? 9 : 8 }}" class="text-center text-muted py-5"><i class="bi bi-people fs-3 d-block mb-2"></i>Belum ada peserta. Tambahkan lewat form di samping.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal ubah data peserta --}}
<div class="modal fade" id="modalUbahPeserta" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" enctype="multipart/form-data" class="modal-content" style="border-radius:16px;" id="formUbahPeserta">
            @csrf @method('PUT')
            <div class="modal-header" style="background:#7c1316;color:#fff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Ubah Data Peserta</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Nama <span class="text-danger">*</span></label><input type="text" name="nama" id="u-nama" class="form-control form-control-sm" required></div>
                <div class="row g-2">
                    <div class="col-6 mb-2"><label class="form-label small fw-semibold">NIM</label><input type="text" name="nim" id="u-nim" class="form-control form-control-sm"></div>
                    <div class="col-6 mb-2"><label class="form-label small fw-semibold">JK</label>
                        <select name="jenis_kelamin" id="u-jk" class="form-select form-select-sm"><option value="">-</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>
                    </div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">No. HP</label><input type="text" name="no_hp" id="u-hp" class="form-control form-control-sm"></div>
                @if($rotasi)
                    <div class="rot-box" id="u-rotasi">
                        <div class="lbl mb-1"><i class="bi bi-arrow-repeat me-1"></i>Jadwal ruangan</div>
                        @include('instansi._rotasi_pilih', ['periode' => $rotasi['periode'], 'pilih' => [], 'idPrefix' => 'u'])
                    </div>
                    <div class="small text-muted mb-2" id="u-rotasi-kunci" style="display:none;"><i class="bi bi-lock me-1"></i>Peserta sudah jadi mahasiswa — jadwal ruangan diatur admin lewat rolling.</div>
                @endif
                <div class="mb-1"><label class="form-label small fw-semibold">Ganti pas foto <span class="text-muted">(opsional, untuk ID card)</span></label><input type="file" name="foto" class="form-control form-control-sm" accept="image/*"></div>
                <div class="small text-muted"><i class="bi bi-info-circle me-1"></i>Bila peserta sudah jadi mahasiswa, nama, no. HP & foto ikut diperbarui di data mahasiswanya.</div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button class="btn-maroon btn px-4">Simpan</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('.btn-ubah'); if (!b) return;
    var f = document.getElementById('formUbahPeserta');
    f.action = b.dataset.url;
    document.getElementById('u-nama').value = b.dataset.nama || '';
    document.getElementById('u-nim').value = b.dataset.nim || '';
    document.getElementById('u-jk').value = b.dataset.jk || '';
    document.getElementById('u-hp').value = b.dataset.hp || '';
    var ur = document.getElementById('u-rotasi');
    if (ur) {
        var kunci = b.dataset.terkunci === '1', pilih = JSON.parse(b.dataset.rotasi || '[]').map(String);
        ur.style.display = kunci ? 'none' : '';
        document.getElementById('u-rotasi-kunci').style.display = kunci ? '' : 'none';
        ur.querySelectorAll('select').forEach(function (s) {
            s.disabled = kunci;
            var cocok = [].slice.call(s.options).find(function (o) { return o.value && pilih.indexOf(o.value) >= 0; });
            s.value = cocok ? cocok.value : '';
        });
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUbahPeserta')).show();
});
</script>
@endsection
