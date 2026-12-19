@extends('layouts.app')

@section('content')
<style>
    .jg-kartu { background:#fff; border:1px solid #eef0f3; border-radius:14px; box-shadow:0 2px 10px rgba(0,0,0,.04); }
    .jg-judul { font-weight:700; color:#1f2937; }
    .jg-lencana { border-radius:50px; padding:4px 11px; font-weight:600; font-size:.7rem; display:inline-block; }
    .jg-tinggi { background:#fee2e2; color:#991b1b; }
    .jg-sedang { background:#ffedd5; color:#9a3412; }
    .jg-cek { background:#fef3c7; color:#92400e; }
    .jg-abu { background:#f1f5f9; color:#475569; }
    .jg-tabel th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; color:#6b7280; background:#fafafa; white-space:nowrap; }
    .jg-tabel td { vertical-align:middle; font-size:.86rem; }
    .jg-angka { font-size:1.6rem; font-weight:800; line-height:1; }
    .btn-maroon { background:#7c1316; color:#fff; border:none; border-radius:8px; }
    .btn-maroon:hover { background:#a3191d; color:#fff; }
</style>

<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-exclamation me-2"></i>Rekap Absensi Janggal</h4>
            <small class="text-muted">Pola absen yang tidak wajar dari data GPS
                @if ($dari || $sampai)
                    &middot; {{ $dari ? $dari->translatedFormat('d M Y') : 'awal' }} s/d {{ $sampai ? $sampai->translatedFormat('d M Y') : 'hari ini' }}
                @else &middot; semua waktu @endif
            </small>
        </div>
        <a href="{{ route('absensi.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Riwayat Absensi</a>
    </div>

    <div class="jg-kartu p-3 mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-6 col-md-3"><label class="form-label small mb-1">Dari tanggal</label><input type="date" name="dari" class="form-control" value="{{ $dari ? $dari->toDateString() : '' }}"></div>
            <div class="col-6 col-md-3"><label class="form-label small mb-1">Sampai tanggal</label><input type="date" name="sampai" class="form-control" value="{{ $sampai ? $sampai->toDateString() : '' }}"></div>
            <div class="col-md-6 d-flex gap-2">
                <button class="btn btn-maroon px-4">Tampilkan</button>
                <a href="{{ route('absensi.janggal') }}" class="btn btn-outline-secondary">90 hari terakhir</a>
                <a href="{{ route('absensi.janggal', ['semua' => 1]) }}" class="btn btn-outline-secondary">Semua waktu</a>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="jg-kartu p-3"><div class="jg-angka text-danger">{{ $palsu->count() }}</div><div class="small text-muted mt-1">mahasiswa berciri lokasi palsu</div></div></div>
        <div class="col-6 col-lg-3"><div class="jg-kartu p-3"><div class="jg-angka text-danger">{{ $palsu->sum('palsu') }}</div><div class="small text-muted mt-1">absen berciri lokasi palsu</div></div></div>
        <div class="col-6 col-lg-3"><div class="jg-kartu p-3"><div class="jg-angka" style="color:#b45309">{{ $bersama->count() }}</div><div class="small text-muted mt-1">titik GPS dipakai beberapa akun</div></div></div>
        <div class="col-6 col-lg-3"><div class="jg-kartu p-3"><div class="jg-angka" style="color:#b45309">{{ $perangkat->count() }}</div><div class="small text-muted mt-1">HP terdaftar di lebih dari 1 akun</div></div></div>
    </div>

    {{-- 1. DUGAAN LOKASI PALSU --}}
    <div class="jg-kartu mb-3">
        <div class="p-3 border-bottom">
            <div class="jg-judul"><i class="bi bi-exclamation-octagon-fill text-danger me-1"></i>1. Dugaan lokasi palsu (Fake GPS)</div>
            <div class="small text-muted">Titik GPS <b>persis sama</b> dipakai berulang dengan akurasi &le; {{ \App\Http\Controllers\AbsensiController::AKURASI_CURIGA }} m. GPS asli selalu bergeser beberapa meter tiap dibaca, jadi pola ini hampir pasti berasal dari aplikasi pengubah lokasi. Ini petunjuk dari data, bukan bukti keberadaan orangnya: cocokkan dengan foto selfie dan keterangan kepala ruangan. Kolom <b>Ruangan saat kejadian</b> diambil dari jadwal penempatan ruangan pada tanggal absen.</div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 jg-tabel">
                <thead><tr><th>No</th><th>Mahasiswa</th><th>Ruangan saat kejadian</th><th class="text-center">Tingkat</th><th class="text-center">Absen ber-GPS</th><th class="text-center">Berciri palsu</th><th class="text-center">Titik palsu</th><th class="text-center">Akurasi 1 m</th><th>Kejadian</th><th></th></tr></thead>
                <tbody>
                @forelse ($palsu as $i => $b)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td><div class="fw-bold text-dark">{{ $b->mahasiswa->nm_mahasiswa ?? '-' }}</div>
                            <small class="text-muted">{{ $b->mahasiswa->univ_asal ?? optional(optional($b->mahasiswa)->mou)->nama_instansi ?? '-' }}{{ optional($b->mahasiswa)->prodi ? ' · ' . $b->mahasiswa->prodi : '' }}</small></td>
                        <td class="small">@include('absensi._janggal_ruangan', ['r' => $b->ruangan_janggal ?? []])</td>
                        <td class="text-center"><span class="jg-lencana jg-{{ $b->tingkat }}">{{ ['tinggi' => 'TINGGI', 'sedang' => 'SEDANG', 'cek' => 'PERLU DICEK'][$b->tingkat] }}</span></td>
                        <td class="text-center">{{ $b->total }}</td>
                        <td class="text-center"><b class="text-danger">{{ $b->palsu }}</b> <small class="text-muted">({{ $b->persen }}%)</small></td>
                        <td class="text-center">{{ $b->titik_palsu }}</td>
                        <td class="text-center">{{ $b->acc1 }}</td>
                        <td class="small">{{ \Carbon\Carbon::parse($b->palsu_awal)->translatedFormat('d M Y') }}<br>s/d {{ \Carbon\Carbon::parse($b->palsu_akhir)->translatedFormat('d M Y') }}</td>
                        <td class="text-end"><a href="{{ route('absensi.janggal.laporan', ['user' => $b->user_id] + array_filter(['dari' => $dari ? $dari->toDateString() : null, 'sampai' => $sampai ? $sampai->toDateString() : null])) }}" class="btn btn-sm btn-maroon"><i class="bi bi-file-earmark-text me-1"></i>Laporan</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada absen berciri lokasi palsu pada rentang ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2. TITIK BERULANG --}}
    <div class="jg-kartu mb-3">
        <div class="p-3 border-bottom">
            <div class="jg-judul"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>2. Titik GPS sering berulang (akurasi biasa)</div>
            <div class="small text-muted">Titik persis sama dipakai 8 kali atau lebih, tetapi akurasinya wajar (&gt; {{ \App\Http\Controllers\AbsensiController::AKURASI_CURIGA }} m). Sering kali ini lokasi dari Wi-Fi/menara seluler, bukan kecurangan. Cukup dipantau.</div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 jg-tabel">
                <thead><tr><th>No</th><th>Mahasiswa</th><th>Ruangan saat kejadian</th><th class="text-center">Absen ber-GPS</th><th class="text-center">Titik berulang</th><th></th></tr></thead>
                <tbody>
                @forelse ($berulang as $i => $b)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td><div class="fw-bold text-dark">{{ $b->mahasiswa->nm_mahasiswa ?? '-' }}</div><small class="text-muted">{{ $b->mahasiswa->univ_asal ?? optional(optional($b->mahasiswa)->mou)->nama_instansi ?? '-' }}</small></td>
                        <td class="small">@include('absensi._janggal_ruangan', ['r' => $b->ruangan_janggal ?? []])</td>
                        <td class="text-center">{{ $b->total }}</td>
                        <td class="text-center"><b>{{ $b->kembar }}</b> <small class="text-muted">({{ $b->total > 0 ? round($b->kembar / $b->total * 100) : 0 }}%)</small></td>
                        <td class="text-end"><a href="{{ route('absensi.janggal.laporan', ['user' => $b->user_id] + array_filter(['dari' => $dari ? $dari->toDateString() : null, 'sampai' => $sampai ? $sampai->toDateString() : null])) }}" class="btn btn-sm btn-outline-secondary">Laporan</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 3. TITIK DIPAKAI BERSAMA --}}
    <div class="jg-kartu mb-3">
        <div class="p-3 border-bottom">
            <div class="jg-judul"><i class="bi bi-people-fill me-1" style="color:#b45309"></i>3. Titik GPS persis sama dipakai beberapa akun</div>
            <div class="small text-muted">Bila akurasinya kecil (&le; 20 m) dan dipakai banyak kali, bisa berarti beberapa mahasiswa memakai titik palsu yang sama atau saling menitip absen. Bila akurasinya besar (100 m ke atas) biasanya hanya lokasi perkiraan dari jaringan.</div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 jg-tabel">
                <thead><tr><th>Titik</th><th class="text-center">Jumlah absen</th><th class="text-center">Jumlah akun</th><th class="text-center">Akurasi</th><th>Rentang</th><th>Akun</th></tr></thead>
                <tbody>
                @forelse ($bersama as $t)
                    <tr>
                        <td class="small"><a href="https://www.google.com/maps?q={{ $t->latitude }},{{ $t->longitude }}" target="_blank" rel="noopener" class="text-decoration-none"><i class="bi bi-map"></i> {{ $t->latitude }}, {{ $t->longitude }}</a><br><span class="text-muted">{{ $t->jarak }} m dari titik RSUD</span></td>
                        <td class="text-center fw-bold">{{ $t->n }}</td>
                        <td class="text-center">{{ $t->akun }}</td>
                        <td class="text-center"><span class="jg-lencana {{ $t->acc_max <= 20 ? 'jg-sedang' : 'jg-abu' }}">&plusmn;{{ $t->acc_min }}{{ $t->acc_max != $t->acc_min ? '–' . $t->acc_max : '' }} m</span></td>
                        <td class="small">{{ \Carbon\Carbon::parse($t->awal)->translatedFormat('d M Y') }}<br>s/d {{ \Carbon\Carbon::parse($t->akhir)->translatedFormat('d M Y') }}</td>
                        <td class="small">
                            @foreach (array_slice($t->ids, 0, 6) as $id)<a href="{{ route('absensi.janggal.laporan', ['user' => $id, 'semua' => 1]) }}" class="text-decoration-none">{{ $namaAkun[$id] ?? ('Akun #' . $id) }}</a>{{ !$loop->last ? ', ' : '' }}@endforeach
                            @if (count($t->ids) > 6)<span class="text-muted"> dan {{ count($t->ids) - 6 }} lainnya</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. SATU HP BANYAK AKUN --}}
    <div class="jg-kartu mb-3">
        <div class="p-3 border-bottom">
            <div class="jg-judul"><i class="bi bi-phone-fill me-1" style="color:#b45309"></i>4. Satu HP terdaftar di lebih dari satu akun</div>
            <div class="small text-muted">Bisa orang yang sama dengan dua akun (daftar ulang), bisa juga satu HP dipakai mengabsenkan orang lain. Tidak tergantung rentang tanggal.</div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 jg-tabel">
                <thead><tr><th>No</th><th>Kode perangkat</th><th class="text-center">Jumlah akun</th><th>Akun</th></tr></thead>
                <tbody>
                @forelse ($perangkat as $i => $p)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($p->device_id, 12, '…') }}</td>
                        <td class="text-center fw-bold">{{ $p->n }}</td>
                        <td class="small">@foreach ($p->ids as $id)<a href="{{ route('absensi.janggal.laporan', ['user' => $id, 'semua' => 1]) }}" class="text-decoration-none">{{ $namaAkun[$id] ?? ('Akun #' . $id) }}</a>{{ !$loop->last ? ', ' : '' }}@endforeach</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
