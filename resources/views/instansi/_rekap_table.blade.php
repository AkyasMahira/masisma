@php
    $namaRuangan = $namaRuangan ?? \App\Models\Ruangan::pluck('nm_ruangan', 'id');
    $materials = $materials ?? collect();
    $mulai = $mulai ?? 1;
@endphp
<div class="table-responsive">
    <table class="table ins-table align-middle">
        <thead><tr>
            <th width="4%">No</th><th>Peserta</th><th>Periode</th>
            <th class="text-center">Status</th><th class="text-center">Nilai</th>
            <th class="text-center">Orientasi</th><th class="text-end" width="22%">Unduh / Detail</th>
        </tr></thead>
        <tbody>
            @forelse($list as $i => $m)
            @php
                $lulus = $m->orientasi && $m->orientasi->status === 'lulus_orientasi';
                $jmlMateri = $materials->count();
                $selesaiMateri = $lulus && $m->materi_selesai->isEmpty() ? $jmlMateri : $m->materi_selesai->intersect($materials->pluck('id'))->count();
                $inisial = collect(preg_split('/\s+/', trim($m->nm_mahasiswa)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
            @endphp
            <tr class="ins-row">
                <td class="text-muted small">{{ $mulai + $i }}</td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="ins-avatar">{{ mb_strtoupper($inisial) }}</div>
                        <div>
                            <div class="ins-name">{{ $m->nm_mahasiswa }}</div>
                            <div class="ins-meta">{{ $m->prodi ?: '-' }}@if($m->ruangan) · {{ $m->ruangan->nm_ruangan }}@endif</div>
                        </div>
                    </div>
                </td>
                <td class="small text-nowrap">
                    <i class="bi bi-calendar3 text-muted me-1"></i>{{ optional($m->tanggal_mulai)->format('d/m/y') }} – {{ optional($m->tanggal_berakhir)->format('d/m/y') }}
                </td>
                <td class="text-center"><span class="ins-pill {{ $m->is_selesai ? 'st-selesai' : 'st-jalan' }}">{{ $m->is_selesai ? 'Selesai' : 'Berjalan' }}</span></td>
                <td class="text-center"><span class="ins-nilai {{ $m->nilai_akhir ? '' : 'kosong' }}">{{ $m->nilai_akhir ?: '–' }}</span></td>
                <td class="text-center">
                    @if($lulus)
                        <span class="ins-pill st-selesai"><i class="bi bi-patch-check-fill"></i> Lulus</span>
                    @elseif($m->orientasi)
                        <span class="ins-pill st-jalan"><i class="bi bi-hourglass-split"></i> Proses</span>
                    @elseif($selesaiMateri > 0)
                        <span class="ins-pill st-jalan"><i class="bi bi-book"></i> Materi {{ $selesaiMateri }}/{{ $jmlMateri }}</span>
                    @else
                        <span class="ins-pill st-none">Belum</span>
                    @endif
                </td>
                <td class="text-end">
                    <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                        <a href="{{ route('sertifikat.download', $m->share_token) }}" target="_blank" class="ins-act a1"><i class="bi bi-award"></i> Magang</a>
                        @if($lulus)
                            <a href="{{ route('instansi.sertifikat.orientasi', $m->id) }}" target="_blank" class="ins-act a2"><i class="bi bi-patch-check"></i> Orientasi</a>
                        @endif
                        <div class="dropdown d-inline-block">
                            <button type="button" class="ins-act a3" data-bs-toggle="dropdown" aria-expanded="false" title="Unduh penilaian mahasiswa ini"><i class="bi bi-download"></i> Nilai</button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:12px;font-size:.82rem;">
                                <li><a class="dropdown-item" href="{{ route('instansi.rekap.unduh_penilaian', ['mahasiswa' => $m->id, 'format' => 'xlsx']) }}"><i class="bi bi-file-earmark-excel text-success me-2"></i>Excel (.xlsx)</a></li>
                                <li><a class="dropdown-item" href="{{ route('instansi.rekap.unduh_penilaian', ['mahasiswa' => $m->id, 'format' => 'csv']) }}"><i class="bi bi-filetype-csv text-primary me-2"></i>CSV (.csv)</a></li>
                            </ul>
                        </div>
                        <button type="button" class="ins-act a3" data-bs-toggle="collapse" data-bs-target="#det-{{ $m->id }}" aria-expanded="false"><i class="bi bi-chevron-down"></i> Detail</button>
                    </div>
                </td>
            </tr>
            <tr class="collapse ins-detail" id="det-{{ $m->id }}">
                <td colspan="7">
                    <div class="ins-detail-in">
                        {{-- Absensi --}}
                        @if(isset($m->stat))
                        <div class="ins-box">
                            <h6><i class="bi bi-calendar-check"></i> Absensi <span class="ins-pill ms-auto" style="background:#fcf0f1;color:#7c1316;">{{ $m->persen_hadir }}%</span></h6>
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="ins-chip" style="background:#dcfce7;color:#15803d;"><i class="bi bi-check-circle"></i>{{ $m->stat->hadir_fisik }} Hadir</span>
                                <span class="ins-chip" style="background:#e0f2fe;color:#0369a1;"><i class="bi bi-envelope-paper"></i>{{ $m->stat->dispensasi_biasa + $m->stat->dispensasi_terlambat }} Dispen</span>
                                <span class="ins-chip" style="background:#fee2e2;color:#b91c1c;"><i class="bi bi-x-circle"></i>{{ $m->stat->alpha }} Alpha</span>
                            </div>
                            @if(($m->stat->lupa_pulang ?? 0) > 0)<div class="small" style="color:#b45309;">{{ $m->stat->lupa_pulang }} kali lupa absen pulang</div>@endif
                            <div class="small text-muted">Target: {{ $m->stat->target_sekarang }}/{{ $m->stat->target_total }} hari</div>
                            <div class="mt-3 small fw-bold text-muted text-uppercase" style="font-size:.68rem;letter-spacing:.05em;">Dispensasi ({{ $m->dispensasiApproved->count() }})</div>
                            @forelse($m->dispensasiApproved->take(5) as $d)
                                <div class="ins-kv">
                                    <span>{{ \Carbon\Carbon::parse($d->tanggal_mulai)->format('d/m/y') }} – {{ \Carbon\Carbon::parse($d->tanggal_selesai)->format('d/m/y') }}</span>
                                    <b class="small">{{ ucwords(str_replace('_', ' ', $d->kategori)) }}</b>
                                </div>
                            @empty
                                <div class="small text-muted">Tidak ada dispensasi.</div>
                            @endforelse
                        </div>
                        @endif

                        {{-- Nilai per ruangan + rincian indikator --}}
                        <div class="ins-box">
                            <h6><i class="bi bi-door-open"></i> Nilai per Ruangan</h6>
                            @php
                                $nr = is_array($m->nilai_ruangan_json) ? $m->nilai_ruangan_json : [];
                                $ev = is_array($m->nilai_evaluasi) ? $m->nilai_evaluasi : (is_string($m->nilai_evaluasi) ? (json_decode($m->nilai_evaluasi, true) ?: []) : []);
                                $ridSemua = collect(array_keys($nr))->merge(array_keys($ev))->merge($m->roomSequences->pluck('ruangan_id'))->filter(fn ($r) => is_numeric($r))->unique();
                            @endphp
                            @forelse($ridSemua as $rid)
                                @php
                                    $er = is_array($ev[$rid] ?? null) ? $ev[$rid] : [];
                                    $rinci = collect($er)->except('catatan')->filter(fn ($v) => is_scalar($v) && $v !== '');
                                @endphp
                                <div class="mb-2 pb-2" style="border-bottom:1px dashed #eef2f6;">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold small">{{ $namaRuangan[$rid] ?? 'Ruangan #' . $rid }}</span>
                                        <span class="ins-nilai {{ isset($nr[$rid]) && is_numeric($nr[$rid]) ? '' : 'kosong' }}" style="height:26px;min-width:42px;font-size:.85rem;">{{ isset($nr[$rid]) && is_numeric($nr[$rid]) ? $nr[$rid] : '–' }}</span>
                                    </div>
                                    @foreach($rinci as $k => $v)
                                        <div class="ins-kv" style="padding:3px 0 3px 8px;font-size:.76rem;"><span>{{ $k }}</span><b>{{ $v }}</b></div>
                                    @endforeach
                                    @if(!empty($er['catatan']) && is_string($er['catatan']))
                                        <div class="small fst-italic text-muted mt-1"><i class="bi bi-chat-left-quote me-1"></i>{{ $er['catatan'] }}</div>
                                    @endif
                                </div>
                            @empty
                                <div class="small text-muted">Belum ada nilai ruangan.</div>
                            @endforelse
                        </div>

                        {{-- Orientasi & materi --}}
                        <div class="ins-box">
                            <h6><i class="bi bi-journal-bookmark"></i> Orientasi
                                <span class="ins-pill ms-auto {{ $lulus ? 'st-selesai' : ($m->orientasi || $selesaiMateri ? 'st-jalan' : 'st-none') }}">{{ $selesaiMateri }}/{{ $jmlMateri }} materi</span>
                            </h6>
                            @if($m->orientasi)
                                <div class="d-flex gap-2 mb-2">
                                    <span class="ins-chip" style="background:#f1f5f9;color:#334155;">Pre-test: <b>{{ $m->orientasi->pre_test_score ?? '–' }}</b></span>
                                    <span class="ins-chip" style="background:#f1f5f9;color:#334155;">Post-test: <b>{{ $m->orientasi->post_test_score ?? '–' }}</b></span>
                                </div>
                            @endif
                            @forelse($materials as $mt)
                                @php $done = $m->materi_selesai->contains($mt->id) || ($lulus && $m->materi_selesai->isEmpty()); @endphp
                                <div class="ins-materi">
                                    <i class="bi {{ $done ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>
                                    <span class="{{ $done ? '' : 'text-muted' }}">{{ $mt->title }}</span>
                                </div>
                            @empty
                                <div class="small text-muted">Belum ada materi orientasi.</div>
                            @endforelse
                            @if($lulus && $m->materi_selesai->isEmpty() && $jmlMateri)
                                <div class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>Rincian per materi tidak tercatat (data lama); peserta sudah lulus orientasi sehingga seluruh materi dianggap selesai.</div>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
