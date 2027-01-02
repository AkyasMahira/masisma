{{-- Keterangan absen yang berasal dari dispensasi. Variabel: $a (Absensi yang sudah lewat InfoDispenAbsen::tandai), $ringkas (opsional: hanya lencana) --}}
@php
    // Halaman yang belum memanggil InfoDispenAbsen::tandai: cukup jenisnya dari teks keterangan (tanpa status)
    if ($a && !isset($a->info_dispen) && ($katDispen = \App\Support\InfoDispenAbsen::kategoriDariKeterangan($a->keterangan))) {
        $a->info_dispen = (object) ['jenis' => \App\Support\InfoDispenAbsen::LABEL[$katDispen], 'kategori' => $katDispen,
            'status' => str_contains((string) $a->keterangan, 'Pending') ? 'pending' : (str_contains((string) $a->keterangan, 'Disetujui') ? 'approved' : null),
            'status_label' => null, 'peran' => $a->type === 'masuk' ? 'masuk' : 'keluar', 'jam_diajukan' => $a->jam_masuk, 'dicatat' => $a->created_at, 'diajukan_at' => null, 'alasan' => null];
        $a->info_dispen->status_label = \App\Support\InfoDispenAbsen::STATUS[$a->info_dispen->status] ?? null;
    }
@endphp
@if ($a && !empty($a->info_dispen))
    @php
        $di = $a->info_dispen;
        $warna = ['pending' => ['#fef3c7', '#92400e'], 'approved' => ['#dbeafe', '#1e40af'], 'rejected' => ['#fee2e2', '#991b1b']][$di->status] ?? ['#f1f5f9', '#475569'];
        $jamAju = $di->jam_diajukan ? \Carbon\Carbon::parse($di->jam_diajukan) : null;
        $jamCatat = $di->dicatat ? \Carbon\Carbon::parse($di->dicatat) : null;
        $beda = $jamAju && $jamCatat && abs($jamAju->diffInMinutes($jamCatat, true)) >= 1;
    @endphp
    <div class="label-dispen" style="margin-top:4px;line-height:1.35;">
        <span style="display:inline-flex;align-items:center;gap:4px;border-radius:50px;padding:2px 9px;font-size:.7rem;font-weight:700;background:{{ $warna[0] }};color:{{ $warna[1] }};white-space:nowrap;">
            <i class="bi bi-file-earmark-medical"></i>
            {{ $di->peran === 'pasangan' ? 'Jam masuk dari ' . $di->jenis : ($di->peran === 'keluar' ? $di->jenis . ' (pulang otomatis)' : $di->jenis) }}{{ $di->status_label ? ' · ' . $di->status_label : '' }}
        </span>
        @if (empty($ringkas))
            <div style="font-size:.7rem;color:#6b7280;">
                @if ($di->peran === 'masuk')
                    Absen masuk dibuat dari dispensasi{{ $jamAju ? ', jam masuk ' . $jamAju->format('H:i') : '' }}@if ($beda), dicatat {{ $jamCatat->translatedFormat('d M H:i') }}@endif.
                @elseif ($di->peran === 'keluar')
                    Absen pulang diisi sistem saat dispensasi disetujui.
                @else
                    Jam masuk sesi ini{{ $jamAju ? ' (' . $jamAju->format('H:i') . ')' : '' }} berasal dari dispensasi, bukan absen masuk asli.
                @endif
                @if ($di->diajukan_at) Diajukan {{ \Carbon\Carbon::parse($di->diajukan_at)->translatedFormat('d M H:i') }}.@endif
            </div>
        @endif
    </div>
@endif
