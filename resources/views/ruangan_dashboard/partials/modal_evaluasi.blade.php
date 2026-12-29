{{-- Modal input/edit evaluasi nilai mahasiswa oleh Karu. Butuh: $mhs, $ruangan, $indikators, $slot, $iSlot (slot ruangan+stase). --}}
<div class="modal fade" id="evaluasiModal-{{ $mhs->id }}-{{ $iSlot }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            @php 
                // Data evaluasi slot ini (ruangan + stase); nilai akhir untuk sertifikat
                $evalRuanganIni = $slot['evaluasi'] ?? [];
                $nilaiRuanganIni = $slot['nilai'] ?? null;
            @endphp

            <div class="modal-header text-white" style="background-color: var(--primary-maroon);">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-clipboard-check me-2"></i> 
                    @if($nilaiRuanganIni !== null)
                        Ubah/Edit Evaluasi: {{ $mhs->nm_mahasiswa }}
                    @else
                        Form Evaluasi Baru: {{ $mhs->nm_mahasiswa }}
                    @endif
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            @if(!empty($slot['stase']))
            <div class="px-4 py-2 small fw-bold" style="background:#fcf0f1;color:#7c1316;">
                <i class="bi bi-bookmark-fill me-1"></i>Stase {{ $slot['stase'] }}
                @if($slot['mulai']) <span class="fw-normal text-muted">· {{ \Carbon\Carbon::parse($slot['mulai'])->isoFormat('D MMM Y') }} – {{ \Carbon\Carbon::parse($slot['selesai'])->isoFormat('D MMM Y') }}</span> @endif
            </div>
            @endif
            
            <form action="{{ route('kepala_ruangan.simpan_nilai', $mhs->id) }}" method="POST">
                @csrf
                <input type="hidden" name="slot" value="{{ $slot['kunci'] }}">
                <div class="modal-body p-4 bg-light" style="max-height:62vh; overflow-y:auto;">
                    <!-- 1. Nilai Akhir (Sertifikat) - OTOMATIS rata-rata indikator -->
                    <div class="card border-0 shadow-sm mb-4 border-start border-4 border-primary">
                        <div class="card-body">
                            <h6 class="fw-bold text-dark mb-2">Nilai Akhir Ruangan (Masuk ke Sertifikat)</h6>
                            <div class="row align-items-center">
                                <div class="col-md-8 text-muted small">
                                    Otomatis dihitung dari <b>rata-rata</b> semua indikator di bawah. Nilai ini digabung dengan presensi untuk sertifikat.
                                </div>
                                <div class="col-md-4">
                                    <input type="number" class="form-control form-control-lg text-center fw-bold text-primary input-nilai-akhir" value="{{ $nilaiRuanganIni }}" readonly placeholder="--" style="background-color:#f8f9fa;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Indikator dinamis per ruangan -->
                    @php
                        // Poin penilaian dari kampus (bila booking-nya mengisi) menggantikan indikator ruangan
                        $indMhs = collect($mhs->indikatorPenilaianUntuk($indikators ?? collect()));
                        $dariKampus = (bool) optional($indMhs->first())->dari_kampus;
                        $namaKampus = optional($mhs->mou)->nama_universitas ?? $mhs->univ_asal;
                    @endphp
                    @php $sumberRuangan = optional($indMhs->first())->sumber; @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 px-1">
                        <h6 class="fw-bold text-dark mb-0 d-flex flex-wrap align-items-center gap-2">
                            <span><i class="bi bi-bar-chart-steps me-2"></i>Indikator Evaluasi</span>
                            @if($dariKampus)
                                <span class="badge rounded-pill" style="background:#e0f2fe;color:#075985;font-size:.7rem;"><i class="bi bi-mortarboard-fill me-1"></i>Dari Kampus</span>
                                <span class="badge rounded-pill" style="background:#f1f5f9;color:#334155;font-size:.7rem;"><i class="bi bi-lock-fill me-1"></i>Indikator tidak dapat diubah</span>
                            @elseif($sumberRuangan === 'diklat')
                                <span class="badge rounded-pill" style="background:#ecfdf5;color:#047857;font-size:.7rem;"><i class="bi bi-patch-check-fill me-1"></i>Standar Tim Diklat</span>
                            @else
                                <span class="badge rounded-pill" style="background:#fcf0f1;color:#7c1316;font-size:.7rem;"><i class="bi bi-door-open-fill me-1"></i>Indikator Ruangan</span>
                            @endif
                        </h6>
                        @unless($dariKampus)
                        <a href="{{ route('kepala_ruangan.penilaian.setup') }}" class="small text-decoration-none"><i class="bi bi-sliders me-1"></i>Atur Indikator</a>
                        @endunless
                    </div>
                    @if($dariKampus)
                        <div class="small text-muted mb-2 px-1"><i class="bi bi-mortarboard me-1"></i>Poin penilaian ditetapkan kampus <b>{{ $namaKampus ?: '-' }}</b> saat booking. Ruangan cukup mengisi nilainya.</div>
                    @endif

                    @php $grup = $indMhs->groupBy(function($i){ return $i->kategori ?: 'Indikator'; }); @endphp
                    <div class="row g-3">
                        @forelse($grup as $kategori => $items)
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white fw-bold text-primary border-bottom-0 pt-3">{{ $kategori }}</div>
                                <div class="card-body pt-0">
                                    @foreach($items as $ind)
                                    <div class="mb-3">
                                        <label class="form-label small text-muted">{{ $ind->nama }} <span class="text-secondary">(0-100)</span></label>
                                        <input type="number" name="evaluasi[nilai][{{ $ind->nama }}]" class="form-control input-indikator"
                                               value="{{ $evalRuanganIni[$ind->nama] ?? '' }}" min="0" max="100" placeholder="0 - 100">
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-12">
                            <div class="alert alert-warning mb-0">Belum ada indikator untuk ruangan ini. <a href="{{ route('kepala_ruangan.penilaian.setup') }}" class="fw-bold">Setup indikator dulu</a>.</div>
                        </div>
                        @endforelse

                        <!-- Catatan Karu -->
                        <div class="col-12 mt-2">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">
                                    <label class="form-label small text-muted fw-bold">Catatan Khusus Kepala Ruangan</label>
                                    <textarea name="evaluasi[catatan]" class="form-control" rows="3" placeholder="Masukkan catatan evaluasi, teguran, atau apresiasi...">{{ is_array($evalRuanganIni) ? ($evalRuanganIni['catatan'] ?? '') : '' }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        @if($nilaiRuanganIni !== null) Simpan Perubahan @else Simpan Evaluasi @endif
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
