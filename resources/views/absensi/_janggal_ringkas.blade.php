{{-- Rincian singkat satu akun, dimuat saat baris di Rekap Absensi Janggal diklik (tingkat 2).
     Klik ruangan / titik / tanggal di sini membuka Laporan dengan filter itu (tingkat 3). --}}
@php
    $qs = array_filter(['dari' => $dari ? $dari->toDateString() : null, 'sampai' => $sampai ? $sampai->toDateString() : null]);
    $keLaporan = function (array $extra = []) use ($user, $qs) { return route('absensi.janggal.laporan', ['user' => $user->id] + $qs + $extra); };
    $namaStatus = ['palsu' => 'Dugaan palsu', 'berulang' => 'Berulang', 'luar' => 'Di luar area', 'dalam' => 'Wajar'];
@endphp
<div class="jr-wrap">
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="jr-sub">Ringkasan</div>
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="jg-lencana jg-abu">{{ $ringkas['total'] }} absen ber-GPS</span>
                @if ($ringkas['palsu'])<span class="jg-lencana jg-tinggi">{{ $ringkas['palsu'] }} dugaan palsu ({{ $ringkas['persen'] }}%)</span>@endif
                @if ($ringkas['berulang'])<span class="jg-lencana jg-cek">{{ $ringkas['berulang'] }} berulang</span>@endif
                @if ($ringkas['luar'])<span class="jg-lencana jg-tinggi">{{ $ringkas['luar'] }} di luar area</span>@endif
                <span class="jg-lencana" style="background:#dcfce7;color:#166534">{{ $ringkas['wajar'] }} wajar</span>
            </div>
            @if ($ringkas['palsu'])
                <div class="small text-muted mb-2">{{ $ringkas['hari_palsu'] }} hari, {{ $ringkas['palsu_awal']->translatedFormat('d M') }} – {{ $ringkas['palsu_akhir']->translatedFormat('d M Y') }}@if ($ringkas['palsu_wajah_cocok']) · {{ $ringkas['palsu_wajah_cocok'] }} dengan selfie cocok @endif</div>
            @endif
            @if (!empty($perRuangan))
                <div class="jr-sub mt-2">Per ruangan <span class="fw-normal text-muted">(klik untuk melihat absennya)</span></div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach ($perRuangan as $nm => $r)
                        <a href="{{ $keLaporan(['ruangan' => $nm, 'lengkap' => 1]) }}" class="jr-pill {{ $r['palsu'] ? 'merah' : '' }}"><i class="bi bi-geo-alt"></i> {{ $nm }} <b>{{ $r['palsu'] }}/{{ $r['total'] }}</b></a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="jr-sub">Titik dipakai berulang <span class="fw-normal text-muted">(klik untuk melihat absen di titik itu)</span></div>
            @forelse ($titik->take(5) as $t)
                <a href="{{ $keLaporan(['titik' => $t->latitude . ',' . $t->longitude]) }}" class="jr-baris">
                    <span class="jg-lencana {{ $t->status === 'palsu' ? 'jg-tinggi' : 'jg-cek' }}">{{ $t->status === 'palsu' ? 'Palsu' : 'Berulang' }}</span>
                    <span class="flex-grow-1"><b>{{ $t->n }}×</b> dalam {{ $t->hari }} hari · ±{{ $t->acc_min }}{{ $t->acc_max != $t->acc_min ? '–' . $t->acc_max : '' }} m · {{ $t->jarak }} m dari RSUD</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            @empty
                <div class="small text-muted">Tidak ada.</div>
            @endforelse
            @if ($titik->count() > 5)<div class="small text-muted mt-1">dan {{ $titik->count() - 5 }} titik lain di laporan.</div>@endif
        </div>

        <div class="col-lg-4">
            <div class="jr-sub">Absen janggal terakhir <span class="fw-normal text-muted">(klik tanggal untuk riwayat hari itu)</span></div>
            @forelse ($terakhir as $a)
                @php $tglSesi = ($a->jam_masuk ?: $a->created_at)->toDateString(); @endphp
                <div class="jr-baris">
                    <span style="min-width:40px">@include('partials.foto_wajah_absen', ['a' => $a, 'tanpaPopup' => true])</span>
                    <a href="{{ $keLaporan(['tgl' => $tglSesi, 'lengkap' => 1]) }}" class="flex-grow-1 text-decoration-none text-dark">
                        <b>{{ $a->created_at->translatedFormat('D, d M') }}</b> {{ $a->created_at->format('H:i') }} · {{ $a->type === 'masuk' ? 'Masuk' : 'Pulang' }}
                        <div class="small text-muted">{{ $a->ruangan_absen ?? 'Tanpa jadwal ruangan' }} · ±{{ $a->location_accuracy }} m</div>
                        @include('partials.label_dispen', ['a' => $a, 'ringkas' => true])
                    </a>
                    <span class="jg-lencana {{ $a->lokasi_status === 'berulang' ? 'jg-cek' : 'jg-tinggi' }}">{{ $namaStatus[$a->lokasi_status] }}</span>
                </div>
            @empty
                <div class="small text-muted">Tidak ada.</div>
            @endforelse
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <a href="{{ $keLaporan() }}" class="btn btn-sm btn-maroon"><i class="bi bi-file-earmark-text me-1"></i>Laporan lengkap</a>
        <a href="{{ $keLaporan(['lengkap' => 1]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-list-ul me-1"></i>Seluruh absen + foto</a>
        <a href="{{ route('absensi.index', ['search' => $utama->nm_mahasiswa]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clock-history me-1"></i>Riwayat absensi</a>
    </div>
</div>
