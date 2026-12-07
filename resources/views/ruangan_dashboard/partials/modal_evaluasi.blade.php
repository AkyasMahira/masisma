{{-- Modal input/edit evaluasi nilai mahasiswa oleh Karu. Butuh: $mhs, $ruangan, $indikators. --}}
<div class="modal fade" id="evaluasiModal-{{ $mhs->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            @php 
                // Ambil data evaluasi JSON yang sudah ada (jika sedang mode edit)
                $evalJson = is_string($mhs->nilai_evaluasi) ? json_decode($mhs->nilai_evaluasi, true) : ($mhs->nilai_evaluasi ?? []);
                $evalRuanganIni = $evalJson[$ruangan->id] ?? [];
                if (!is_array($evalRuanganIni)) $evalRuanganIni = [];
                
                // Ambil nilai utama untuk sertifikat
                $nilaiJson = is_string($mhs->nilai_ruangan_json) ? json_decode($mhs->nilai_ruangan_json, true) : ($mhs->nilai_ruangan_json ?? []);
                $nilaiRuanganIni = $nilaiJson[$ruangan->id] ?? null;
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
            
            <form action="{{ route('kepala_ruangan.simpan_nilai', $mhs->id) }}" method="POST">
                @csrf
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
                    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-bar-chart-steps me-2"></i>Indikator Evaluasi</h6>
                        @unless($dariKampus)
                        <a href="{{ route('kepala_ruangan.penilaian.setup') }}" class="small text-decoration-none"><i class="bi bi-sliders me-1"></i>Atur Indikator</a>
                        @endunless
                    </div>
                    @if($dariKampus)
                        <div class="small text-muted mb-2 px-1"><i class="bi bi-mortarboard me-1"></i>Format penilaian dari kampus: <b>{{ $namaKampus ?: '-' }}</b></div>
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
