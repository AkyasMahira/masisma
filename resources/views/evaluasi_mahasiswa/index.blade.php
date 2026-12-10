@extends('layouts.app')

@section('title', 'Evaluasi Saya')
@section('page-title', 'Evaluasi Saya')

@section('content')
<style>
    .evx-hero { border-radius: 22px; padding: 26px 28px; color: #fff; background: linear-gradient(135deg, #1d4ed8, #7c3aed 60%, #db2777); box-shadow: 0 18px 36px -16px rgba(124, 58, 237, .6); margin-bottom: 22px; position: relative; overflow: hidden; }
    .evx-hero::after { content: ""; position: absolute; right: -50px; bottom: -70px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255, 255, 255, .1); }
    .evx-hero h3 { font-weight: 800; margin-bottom: 4px; }
    .evx-hero p { opacity: .9; margin: 0; max-width: 680px; }
    .evx-judul { font-weight: 800; font-size: 1.05rem; margin: 6px 0 12px; display: flex; align-items: center; gap: 8px; }
    .evx-judul i { width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: 1rem; }
    .evx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; margin-bottom: 26px; }
    .evx-kartu { background: #fff; border-radius: 18px; padding: 18px; box-shadow: 0 4px 14px rgba(15, 23, 42, .06); display: flex; flex-direction: column; gap: 8px; border-top: 4px solid var(--c, #7c3aed); transition: transform .2s, box-shadow .2s; }
    .evx-kartu:hover { transform: translateY(-3px); box-shadow: 0 12px 24px -10px rgba(15, 23, 42, .22); }
    .evx-nama { font-weight: 800; font-size: 1.02rem; color: #1f2937; }
    .evx-sub { font-size: .8rem; color: #64748b; }
    .evx-status { display: inline-flex; align-items: center; gap: 6px; font-size: .78rem; font-weight: 700; border-radius: 999px; padding: 3px 10px; width: fit-content; }
    .evx-status.ok { background: #dcfce7; color: #15803d; }
    .evx-status.belum { background: #fef3c7; color: #b45309; }
    .evx-status.nanti { background: #f1f5f9; color: #64748b; }
    .evx-btn { margin-top: auto; border-radius: 12px; font-weight: 600; border: 0; padding: 9px 14px; color: #fff; background: linear-gradient(135deg, var(--c), var(--c2)); text-align: center; text-decoration: none; }
    .evx-btn:hover { color: #fff; filter: brightness(1.07); }
    .evx-kosong { background: #fff; border-radius: 18px; padding: 26px; text-align: center; color: #64748b; margin-bottom: 26px; }
</style>

<div class="container-fluid px-0">
    <div class="evx-hero">
        <h3><i class="bi bi-star-half me-2"></i>Evaluasi Saya</h3>
        <p>Bantu RSUD menjadi tempat praktik yang lebih baik. Nilai layanan RSUD dan setiap ruangan tempat Anda praktik — cukup pilih jawaban, tidak lama. Penilaian ruangan hanya dibaca Tim Diklat, tidak ditampilkan ke kepala ruangan.</p>
    </div>

    {{-- 1. Ruangan / Karu --}}
    <div class="evx-judul"><i class="bi bi-hospital" style="background:#7c3aed"></i> Evaluasi Ruangan & Kepala Ruangan</div>
    @if($ruangan->isEmpty())
        <div class="evx-kosong"><i class="bi bi-door-closed fs-2"></i><div class="mt-1">Belum ada ruangan praktik. Evaluasi ruangan bisa diisi setelah Anda mulai praktik di ruangan.</div></div>
    @else
        <div class="evx-grid">
            @foreach($ruangan as $i => $r)
                @php $warna = [['#7c3aed', '#a855f7'], ['#2563eb', '#38bdf8'], ['#059669', '#34d399'], ['#d97706', '#fbbf24'], ['#db2777', '#f472b6']][$i % 5]; @endphp
                <div class="evx-kartu" style="--c: {{ $warna[0] }}; --c2: {{ $warna[1] }}">
                    <div class="evx-nama"><i class="bi bi-door-open me-1" style="color:{{ $warna[0] }}"></i>{{ $r->nama }}</div>
                    <div class="evx-sub"><i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::parse($r->mulai)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($r->selesai)->translatedFormat('d M Y') }}</div>
                    @if($r->evaluasi)
                        <span class="evx-status ok"><i class="bi bi-check-circle-fill"></i> Sudah dinilai {{ $r->evaluasi->created_at->translatedFormat('d M Y') }}</span>
                    @else
                        <span class="evx-status belum"><i class="bi bi-hourglass-split"></i> Belum dinilai</span>
                        <a href="{{ route('evaluasi.karu.form', [$r->mahasiswa_id, $r->ruangan_id]) }}" class="evx-btn"><i class="bi bi-pencil-square me-1"></i> Nilai Ruangan Ini</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- 2. Layanan RSUD (IKM pendidikan) --}}
    <div class="evx-judul"><i class="bi bi-building-fill-check" style="background:#2563eb"></i> Evaluasi Layanan RSUD (Diklat)</div>
    @if($periode->isEmpty())
        <div class="evx-kosong">Belum ada data magang.</div>
    @else
        <div class="evx-grid">
            @foreach($periode as $p)
                @php $selesai = $p->tanggal_berakhir && \Carbon\Carbon::parse($p->tanggal_berakhir)->lte(now()); @endphp
                <div class="evx-kartu" style="--c:#2563eb; --c2:#38bdf8">
                    <div class="evx-nama">{{ optional($p->mou)->nama_instansi ?: 'Magang / PKL' }}</div>
                    <div class="evx-sub">
                        <i class="bi bi-calendar3 me-1"></i>{{ $p->tanggal_mulai ? \Carbon\Carbon::parse($p->tanggal_mulai)->translatedFormat('d M Y') : '-' }} – {{ $p->tanggal_berakhir ? \Carbon\Carbon::parse($p->tanggal_berakhir)->translatedFormat('d M Y') : '-' }}
                    </div>
                    @if($p->evaluasi_at)
                        <span class="evx-status ok"><i class="bi bi-check-circle-fill"></i> Sudah diisi {{ \Carbon\Carbon::parse($p->evaluasi_at)->translatedFormat('d M Y') }}</span>
                    @elseif($selesai)
                        <span class="evx-status belum"><i class="bi bi-hourglass-split"></i> Belum diisi — syarat unduh sertifikat</span>
                        <a href="{{ route('evaluasi.magang.form', ['m' => $p->id]) }}" class="evx-btn"><i class="bi bi-pencil-square me-1"></i> Isi Evaluasi RSUD</a>
                    @else
                        <span class="evx-status nanti"><i class="bi bi-clock"></i> Dibuka saat magang selesai</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
