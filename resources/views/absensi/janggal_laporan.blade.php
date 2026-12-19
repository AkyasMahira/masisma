@extends('layouts.app')

@section('content')
@php
    $namaTingkat = ['tinggi' => 'TINGGI', 'sedang' => 'SEDANG', 'cek' => 'PERLU DICEK'];
    $adaJanggal = $ringkas['palsu'] > 0 || $ringkas['berulang'] > 0;
    $tampilSemua = request()->boolean('lengkap');
    $daftar = $tampilSemua ? $absen : $absen->whereIn('lokasi_status', ['palsu', 'berulang', 'luar'])->values();
    $qs = array_filter(['dari' => $dari ? $dari->toDateString() : null, 'sampai' => $sampai ? $sampai->toDateString() : null]);
@endphp
<style>
    .lp-kartu { background:#fff; border:1px solid #eef0f3; border-radius:14px; box-shadow:0 2px 10px rgba(0,0,0,.04); }
    .lp-judul { font-weight:700; color:#1f2937; margin-bottom:.5rem; }
    .lp-lencana { border-radius:50px; padding:3px 10px; font-weight:600; font-size:.7rem; display:inline-block; white-space:nowrap; }
    .lp-tinggi, .lp-palsu, .lp-luar { background:#fee2e2; color:#991b1b; }
    .lp-sedang { background:#ffedd5; color:#9a3412; }
    .lp-cek, .lp-berulang { background:#fef3c7; color:#92400e; }
    .lp-dalam { background:#dcfce7; color:#166534; }
    .lp-tabel th { font-size:.7rem; text-transform:uppercase; color:#6b7280; background:#fafafa; white-space:nowrap; }
    .lp-tabel td { vertical-align:middle; font-size:.82rem; }
    .lp-angka { font-size:1.5rem; font-weight:800; line-height:1; }
    .lp-data td { padding:2px 10px 2px 0; font-size:.88rem; vertical-align:top; }
    .btn-maroon { background:#7c1316; color:#fff; border:none; border-radius:8px; }
    .btn-maroon:hover { background:#a3191d; color:#fff; }
    @media print {
        body * { visibility: hidden !important; }
        #laporanCetak, #laporanCetak * { visibility: visible !important; }
        #laporanCetak { position: absolute; left: 0; top: 0; width: 100%; padding: 0 !important; }
        .no-print { display: none !important; }
        .lp-kartu { box-shadow: none; border-color: #ccc; break-inside: avoid; }
        .lp-kartu.boleh-pecah { break-inside: auto; }
        tr { break-inside: avoid; }
        @page { size: A4; margin: 12mm; }
    }
</style>

<div class="container-fluid py-4" id="laporanCetak">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="{{ route('absensi.janggal', $qs) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Rekap Absensi Janggal</a>
        <div class="d-flex gap-2">
            <a href="{{ route('absensi.index', ['search' => $utama->nm_mahasiswa]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i>Riwayat absennya</a>
            <button onclick="window.print()" class="btn btn-maroon btn-sm px-3"><i class="bi bi-printer me-1"></i>Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="lp-kartu p-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <div class="text-muted small text-uppercase fw-bold">Laporan Pemeriksaan Lokasi Absensi &middot; RSUD Simpang Lima Gumul</div>
                <h4 class="fw-bold mb-1 text-dark">{{ $utama->nm_mahasiswa }}</h4>
            </div>
            <div class="text-end">
                @if ($ringkas['palsu'] > 0)<span class="lp-lencana lp-{{ $ringkas['tingkat'] }}" style="font-size:.8rem;">TINGKAT KEJANGGALAN: {{ $namaTingkat[$ringkas['tingkat']] }}</span>@endif
                <div class="small text-muted mt-1">Dibuat {{ now()->translatedFormat('d F Y H:i') }} WIB</div>
            </div>
        </div>
        <table class="lp-data mt-2">
            <tr><td class="text-muted">Asal instansi</td><td>: {{ $utama->univ_asal ?? optional($utama->mou)->nama_instansi ?? '-' }}{{ $utama->prodi ? ' · ' . $utama->prodi : '' }}</td></tr>
            <tr><td class="text-muted">Periode magang</td><td>:
                @foreach ($periode as $p){{ \Carbon\Carbon::parse($p->tanggal_mulai)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($p->tanggal_berakhir)->translatedFormat('d M Y') }}{{ optional($p->ruangan)->nm_ruangan ? ' (' . $p->ruangan->nm_ruangan . ')' : '' }}{{ !$loop->last ? '; ' : '' }}@endforeach</td></tr>
            <tr><td class="text-muted">Penempatan ruangan</td><td>:
                @forelse ($riwayatRuangan as $r){{ $r->nama ?? '-' }} ({{ \Carbon\Carbon::parse($r->mulai)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($r->selesai)->translatedFormat('d M Y') }}){{ !$loop->last ? '; ' : '' }}@empty<span class="text-muted">belum ada jadwal penempatan</span>@endforelse</td></tr>
            <tr><td class="text-muted">Rentang diperiksa</td><td>: {{ $dari ? $dari->translatedFormat('d M Y') : 'awal magang' }} s/d {{ $sampai ? $sampai->translatedFormat('d M Y') : 'hari ini' }}</td></tr>
        </table>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="lp-kartu p-3"><div class="lp-angka">{{ $ringkas['total'] }}</div><div class="small text-muted mt-1">absen memakai GPS</div></div></div>
        <div class="col-6 col-md-3"><div class="lp-kartu p-3"><div class="lp-angka text-danger">{{ $ringkas['palsu'] }} <small style="font-size:.9rem">({{ $ringkas['persen'] }}%)</small></div><div class="small text-muted mt-1">berciri lokasi palsu</div></div></div>
        <div class="col-6 col-md-3"><div class="lp-kartu p-3"><div class="lp-angka" style="color:#b45309">{{ $ringkas['berulang'] }}</div><div class="small text-muted mt-1">titik berulang (akurasi biasa)</div></div></div>
        <div class="col-6 col-md-3"><div class="lp-kartu p-3"><div class="lp-angka text-success">{{ $ringkas['wajar'] }}</div><div class="small text-muted mt-1">absen dengan GPS wajar</div></div></div>
    </div>

    <div class="lp-kartu p-4 mb-3">
        <div class="lp-judul">Kesimpulan</div>
        @if ($ringkas['palsu'] > 0)
            <ul class="mb-2" style="font-size:.9rem;">
                <li><b>{{ $ringkas['palsu'] }} dari {{ $ringkas['total'] }} absen ({{ $ringkas['persen'] }}%)</b> memakai titik GPS yang <b>persis sama</b> dengan absen lain miliknya, dengan akurasi &le; {{ $batas }} m. Kejadian pada <b>{{ $ringkas['hari_palsu'] }} hari</b>, dari {{ $ringkas['palsu_awal']->translatedFormat('d M Y') }} sampai {{ $ringkas['palsu_akhir']->translatedFormat('d M Y') }}, memakai <b>{{ $ringkas['titik_palsu'] }} titik</b> berbeda.</li>
                <li>GPS asli selalu bergeser beberapa meter setiap kali dibaca, sehingga titik yang persis sama sampai 7–8 angka desimal dengan akurasi {{ $ringkas['acc1'] > 0 ? '1 meter' : 'sangat kecil' }} adalah ciri aplikasi pengubah lokasi (Fake GPS / mock location).@if ($ringkas['acc1'] > 0) Sebanyak {{ $ringkas['acc1'] }} absennya berakurasi 1 m.@endif</li>
                <li>Semua titik tersebut berada <b>di dalam area RSUD</b> (lihat jarak pada tabel), sehingga lolos pemeriksaan radius.</li>
                @if ($ringkas['palsu_wajah_cocok'] > 0)<li>{{ $ringkas['palsu_wajah_cocok'] }} absen berciri lokasi palsu disertai <b>selfie yang cocok</b>. Selfie memastikan orangnya, dan latar foto dapat dipakai menilai tempatnya.</li>@endif
            </ul>
            <div class="small text-muted"><b>Catatan:</b> data ini menunjukkan bahwa lokasi yang dikirim HP <u>bukan berasal dari GPS asli</u>. Data ini <u>tidak</u> membuktikan di mana mahasiswa berada saat absen. Cocokkan dengan foto selfie, jadwal, dan keterangan kepala ruangan / CI sebelum mengambil keputusan.</div>
        @elseif ($ringkas['berulang'] > 0)
            <div style="font-size:.9rem;">Tidak ada absen berciri lokasi palsu. Ada {{ $ringkas['berulang'] }} absen dengan titik berulang berakurasi biasa, yang umumnya berasal dari lokasi Wi-Fi/jaringan.</div>
        @else
            <div style="font-size:.9rem;">Tidak ditemukan kejanggalan lokasi pada rentang ini.</div>
        @endif
    </div>

    @if (!empty($perRuangan))
    <div class="lp-kartu p-4 mb-3">
        <div class="lp-judul">Ruangan saat absen</div>
        <div class="small text-muted mb-2">Ruangan diambil dari jadwal penempatan pada tanggal absen (sistem tidak menyimpan ruangan di tiap absen).</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0 lp-tabel">
                <thead><tr><th>Ruangan</th><th class="text-center">Absen ber-GPS</th><th class="text-center">Berciri lokasi palsu</th><th class="text-center">Persen</th></tr></thead>
                <tbody>
                @foreach ($perRuangan as $nm => $r)
                    <tr>
                        <td class="fw-bold">{{ $nm }}</td>
                        <td class="text-center">{{ $r['total'] }}</td>
                        <td class="text-center {{ $r['palsu'] > 0 ? 'text-danger fw-bold' : '' }}">{{ $r['palsu'] }}</td>
                        <td class="text-center">{{ $r['total'] > 0 ? round($r['palsu'] / $r['total'] * 100) : 0 }}%</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="lp-kartu p-4 mb-3">
        <div class="lp-judul">Kemiripan dengan mahasiswa lain</div>
        <ul class="mb-2" style="font-size:.9rem;">
            @if ($peringkat)<li>Dari <b>{{ $lain->count() }}</b> mahasiswa yang punya absen berciri lokasi palsu pada rentang ini, mahasiswa ini berada di <b>urutan ke-{{ $peringkat }}</b> terbanyak.</li>
            @else<li>Mahasiswa ini tidak termasuk daftar berciri lokasi palsu pada rentang ini ({{ $lain->count() }} mahasiswa lain termasuk).</li>@endif
            <li>Titik janggal miliknya @if ($titikBersama->isEmpty())<b>tidak dipakai</b> akun lain.@else<b>juga dipakai</b> akun lain: @foreach ($titikBersama as $tb){{ $tb->name }} ({{ $tb->n }}×){{ !$loop->last ? ', ' : '' }}@endforeach.@endif</li>
            <li>HP yang terdaftar @if ($perangkatBersama->isEmpty())<b>tidak dipakai</b> akun lain.@else<b>juga terdaftar</b> di akun: {{ $perangkatBersama->pluck('name')->implode(', ') }}.@endif</li>
        </ul>
        @if ($lain->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm mb-0 lp-tabel">
                    <thead><tr><th>No</th><th>Mahasiswa</th><th class="text-center">Absen ber-GPS</th><th class="text-center">Berciri palsu</th><th class="text-center">Titik palsu</th><th class="text-center">Akurasi 1 m</th></tr></thead>
                    <tbody>
                    @foreach ($lain->take(10) as $i => $b)
                        <tr @if ((int) $b->user_id === (int) $user->id) style="background:#fff5f5;font-weight:700;" @endif>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $b->mahasiswa->nm_mahasiswa ?? '-' }} <small class="text-muted fw-normal">{{ $b->mahasiswa->univ_asal ?? optional(optional($b->mahasiswa)->mou)->nama_instansi ?? '' }}</small></td>
                            <td class="text-center">{{ $b->total }}</td>
                            <td class="text-center">{{ $b->palsu }} ({{ $b->persen }}%)</td>
                            <td class="text-center">{{ $b->titik_palsu }}</td>
                            <td class="text-center">{{ $b->acc1 }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($titik->isNotEmpty())
    <div class="lp-kartu p-4 mb-3 boleh-pecah">
        <div class="lp-judul">Titik GPS yang dipakai berulang</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0 lp-tabel">
                <thead><tr><th>No</th><th>Titik (lintang, bujur)</th><th class="text-center">Jenis</th><th class="text-center">Dipakai</th><th class="text-center">Hari</th><th class="text-center">Akurasi</th><th class="text-center">Jarak dari RSUD</th><th>Pertama – terakhir</th></tr></thead>
                <tbody>
                @foreach ($titik as $i => $t)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><a href="https://www.google.com/maps?q={{ $t->latitude }},{{ $t->longitude }}" target="_blank" rel="noopener" class="text-decoration-none">{{ $t->latitude }}, {{ $t->longitude }}</a></td>
                        <td class="text-center"><span class="lp-lencana lp-{{ $t->status }}">{{ $t->status === 'palsu' ? 'Dugaan palsu' : 'Berulang' }}</span></td>
                        <td class="text-center fw-bold">{{ $t->n }}×</td>
                        <td class="text-center">{{ $t->hari }}</td>
                        <td class="text-center">&plusmn;{{ $t->acc_min }}{{ $t->acc_max != $t->acc_min ? '–' . $t->acc_max : '' }} m</td>
                        <td class="text-center">{{ $t->jarak }} m</td>
                        <td>{{ $t->awal->translatedFormat('d M Y') }} – {{ $t->akhir->translatedFormat('d M Y') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="lp-kartu p-4 mb-3 boleh-pecah">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="lp-judul mb-0">{{ $tampilSemua ? 'Seluruh absen ber-GPS' : 'Daftar absen janggal' }} ({{ $daftar->count() }})</div>
            <a class="btn btn-sm btn-outline-secondary no-print" href="{{ route('absensi.janggal.laporan', ['user' => $user->id] + $qs + ($tampilSemua ? [] : ['lengkap' => 1])) }}">{{ $tampilSemua ? 'Hanya yang janggal' : 'Tampilkan seluruh absen' }}</a>
        </div>
        <div class="table-responsive mt-2">
            <table class="table table-sm mb-0 lp-tabel">
                <thead><tr><th>No</th><th>Tanggal</th><th>Jam</th><th>Jenis</th><th>Shift</th><th>Ruangan</th><th>Lokasi</th><th>Titik</th><th class="text-center">Akurasi</th><th class="text-center">Jarak</th><th class="text-center">Titik dipakai</th><th class="text-center">Selfie</th></tr></thead>
                <tbody>
                @forelse ($daftar as $i => $a)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $a->created_at->translatedFormat('D, d M Y') }}</td>
                        <td>{{ $a->created_at->format('H:i') }}</td>
                        <td>{{ $a->type === 'masuk' ? 'Masuk' : 'Pulang' }}</td>
                        <td>{{ $a->keterangan }}</td>
                        <td>{{ $a->ruangan_absen ?? '-' }}@if ($a->ruangan_absen && !$a->ruangan_dari_jadwal)<span class="text-muted" title="Tidak ada jadwal penempatan pada tanggal ini; memakai ruangan utama periode magang">*</span>@endif</td>
                        <td><span class="lp-lencana lp-{{ $a->lokasi_status }}">{{ ['palsu' => 'Dugaan palsu', 'berulang' => 'Berulang', 'luar' => 'Di luar area', 'dalam' => 'Wajar'][$a->lokasi_status] }}</span></td>
                        <td style="font-size:.74rem;">{{ $a->latitude }}, {{ $a->longitude }}</td>
                        <td class="text-center">&plusmn;{{ $a->location_accuracy }} m</td>
                        <td class="text-center">{{ $a->jarak_rsud }} m</td>
                        <td class="text-center">{{ $a->titik_kembar }}×</td>
                        <td class="text-center">@include('partials.foto_wajah_absen', ['a' => $a])</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="text-center text-muted py-3">Tidak ada.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
