{{-- Laci detail & aksi satu rincian booking (dipakai admin/booking/index). Butuh: $b, $mhs, $terisi, $m, $s, $ketBersih, $namaRuangan --}}
                <div class="collapse dw" id="dw-{{ $b->id }}">
                    <div class="dw-in">
                        <div class="dw-grid">
                            <div>
                                <div class="dw-lbl"><i class="bi bi-people-fill"></i>Mahasiswa di ruangan ini <span class="c">{{ count($mhs) }}</span></div>
                                @if(count($mhs))
                                    <div class="dw-box py-1">
                                        @foreach($mhs as $x)
                                        <div class="mh-row">
                                            <div class="mh-av">{{ strtoupper(collect(preg_split('/\s+/', trim((string)$x['nama'])))->take(2)->map(function ($w) { return mb_substr($w, 0, 1); })->implode('')) }}</div>
                                            <div class="mh-tx"><b>{{ $x['nama'] }}</b><small>{{ $x['prodi'] ?: '-' }}{{ $x['mulai'] ? ' · '.$x['mulai'].' – '.$x['selesai'] : '' }}</small></div>
                                            <span class="mh-st {{ $x['status'] }}">{{ ucfirst($x['status'] ?: '-') }}</span>
                                        </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="md-empty"><i class="bi bi-person-dash me-1"></i>Belum ada mahasiswa dari instansi ini yang tercatat di ruangan ini pada periode tersebut.</div>
                                @endif
                            </div>

                            <div>
                                <div class="dw-lbl"><i class="bi bi-info-circle"></i>Detail &amp; aksi</div>
                                <div class="dw-box mini-form">
                                    <div class="dw-ket mb-2">
                                        <div><i class="bi bi-calendar3 me-1 text-muted"></i>{{ $b->tanggal_mulai ? $m->format('d/m/Y') : '-' }} – {{ $b->tanggal_selesai ? $s->format('d/m/Y') : '-' }}</div>
                                        @if($b->stase)<div class="mt-1"><i class="bi bi-bookmark-fill me-1" style="color:#7c1316;"></i>Stase <b>{{ $b->stase }}</b></div>@endif
                                        @if($ketBersih)<div class="mt-1 text-muted" style="font-size:.78rem;"><i class="bi bi-chat-left-text me-1"></i>{{ $ketBersih }}</div>@endif
                                        @if($b->status==='rejected' && $b->catatan_admin)<div class="mt-1 text-danger" style="font-size:.78rem;"><i class="bi bi-x-circle me-1"></i>{{ $b->catatan_admin }}</div>@endif
                                    </div>

                                    @if($b->adaPerubahanMenunggu())
                                        @php $pj = $b->perubahan_json; $rBaru = \App\Models\Ruangan::find($pj['ruangan_id'] ?? 0); @endphp
                                        <div class="mb-2 p-2" style="background:#f0f9ff;border-radius:10px;font-size:.8rem;">
                                            <div class="fw-bold mb-1" style="color:#075985;"><i class="bi bi-pencil-square me-1"></i>Pengajuan perubahan dari kampus</div>
                                            <div>Sekarang: <b>{{ $b->jumlah_peserta }} org</b> · {{ $namaRuangan }} · {{ $m->format('d/m') }}–{{ $s->format('d/m/Y') }}</div>
                                            <div>Diajukan: @if(array_key_exists('prodi', $pj))<b>{{ trim(($pj['jenjang'] ?? '') . ' ' . ($pj['prodi'] ?? '')) ?: '-' }}</b>@if(!empty($pj['semester'])) smt {{ $pj['semester'] }}@endif · @endif<b>{{ $pj['jumlah_peserta'] }} org</b> · {{ optional($rBaru)->nm_ruangan }} · {{ \Carbon\Carbon::parse($pj['tanggal_mulai'])->format('d/m') }}–{{ \Carbon\Carbon::parse($pj['tanggal_selesai'])->format('d/m/Y') }}</div>
                                            @php
                                                $ubahLain = [];
                                                if (array_key_exists('kompetensi_dimiliki_json', $pj) && json_encode($pj['kompetensi_dimiliki_json'] ?: []) !== json_encode($b->kompetensi_dimiliki_json ?: [])) $ubahLain[] = 'kompetensi dimiliki';
                                                if (array_key_exists('poin_penilaian_json', $pj) && json_encode($pj['poin_penilaian_json'] ?: null) !== json_encode($b->poin_penilaian_json ?: null)) $ubahLain[] = 'poin penilaian';
                                                if (array_key_exists('stase', $pj) && (string) $pj['stase'] !== (string) $b->stase) $ubahLain[] = 'stase → ' . ($pj['stase'] ?: 'tanpa stase');
                                                if (array_key_exists('keterangan', $pj) && trim((string) $pj['keterangan']) !== trim((string) $b->keterangan)) $ubahLain[] = 'keterangan';
                                            @endphp
                                            @if($ubahLain)<div class="text-muted">Juga mengubah: {{ implode(', ', $ubahLain) }}.</div>@endif
                                            @if(!empty($pj['total_baru']))<div class="text-muted">Total booking ikut naik menjadi {{ $pj['total_baru'] }} orang.</div>@endif
                                            @if(!empty($pj['alasan']))<div class="text-muted">Alasan: {{ $pj['alasan'] }}</div>@endif
                                            <div class="text-muted">Saat disetujui, jatah lama rincian ini dilepas lalu kuota dicek ulang. Peserta terdaftar: {{ $terisi }}.</div>
                                            <div class="d-flex gap-2 mt-2 flex-wrap">
                                                <form action="{{ route('admin.booking.perubahan.setujui', $b->id) }}" method="POST">@csrf<button class="btn btn-sm btn-success fw-semibold"><i class="bi bi-check-lg me-1"></i>Setujui perubahan</button></form>
                                                <form action="{{ route('admin.booking.perubahan.tolak', $b->id) }}" method="POST" class="d-flex gap-1">@csrf
                                                    <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Alasan tolak..." required>
                                                    <button class="btn btn-sm btn-outline-danger">Tolak</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                    @if($b->status === 'pending')
                                        <form action="{{ route('admin.booking.approve', $b->id) }}" method="POST" class="mb-2">
                                            @csrf
                                            <label class="small fw-semibold mb-1">Setujui — batas pengisian peserta <span class="text-muted">(opsional)</span></label>
                                            <div class="input-group input-group-sm">
                                                <input type="date" name="batas_pengisian" class="form-control">
                                                <button class="btn btn-success fw-semibold"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                                            </div>
                                        </form>
                                        <form action="{{ route('admin.booking.reject', $b->id) }}" method="POST" class="mb-2">
                                            @csrf
                                            <label class="small fw-semibold mb-1">Tolak — alasan</label>
                                            <div class="input-group input-group-sm">
                                                <input type="text" name="catatan_admin" class="form-control" placeholder="Alasan penolakan..." required>
                                                <button class="btn btn-outline-danger fw-semibold">Tolak</button>
                                            </div>
                                        </form>
                                    @elseif($b->status === 'approved')
                                        <form action="{{ route('admin.booking.batas', $b->id) }}" method="POST" class="mb-2">
                                            @csrf
                                            <label class="small fw-semibold mb-1">Batas pengisian peserta <span class="text-muted">(saat ini: {{ optional($b->batas_pengisian)->format('d/m/Y') ?: 'tidak dibatasi' }})</span></label>
                                            <div class="input-group input-group-sm">
                                                <input type="date" name="batas_pengisian" class="form-control" value="{{ optional($b->batas_pengisian)->format('Y-m-d') }}">
                                                <button class="btn btn-outline-dark fw-semibold">Simpan</button>
                                            </div>
                                        </form>
                                    @endif

                                    <div class="d-flex gap-2 pt-1">
                                        <a href="{{ route('admin.booking.edit', $b->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Edit</a>
                                        <form action="{{ route('admin.booking.destroy', $b->id) }}" method="POST" onsubmit="return confirm('Hapus booking ini beserta daftar pesertanya?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($terisi)
                        <div class="mt-3">
                            <div class="dw-lbl"><i class="bi bi-person-lines-fill"></i>Peserta didaftarkan instansi <span class="c">{{ $terisi }}</span></div>
                            <div class="table-responsive dw-box p-0">
                                <table class="table table-sm ps-table align-middle mb-0">
                                    <thead><tr><th>No</th><th>Nama</th><th>NIM</th><th>Prodi</th><th>JK</th><th>No. HP</th><th class="text-center">Status</th><th class="text-center">Aksi (ACC → akun mahasiswa)</th></tr></thead>
                                    <tbody>
                                        @foreach(($b->isRotasi() ? $b->pesertaTerkait()->get() : $b->pesertas) as $i => $p)
                                        <tr>
                                            <td>{{ $i+1 }}</td><td>{{ $p->nama }}</td><td>{{ $p->nim ?: '-' }}</td><td>{{ $p->prodi ?: '-' }}</td><td>{{ $p->jenis_kelamin ?: '-' }}</td><td>{{ $p->no_hp ?: '-' }}</td>
                                            <td class="text-center"><span class="pill b-{{ $p->status ?? 'pending' }}">{{ ['pending'=>'Menunggu','approved'=>'Jadi Mahasiswa','rejected'=>'Ditolak'][$p->status ?? 'pending'] ?? $p->status }}</span></td>
                                            <td class="text-center">
                                                @if(($p->status ?? 'pending') === 'pending')
                                                    <form action="{{ route('admin.booking.peserta.approve', $p->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Setujui & buat akun mahasiswa untuk {{ $p->nama }}?');">
                                                        @csrf<button class="btn btn-sm btn-success"><i class="bi bi-person-check"></i> ACC</button>
                                                    </form>
                                                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#rejp-{{ $p->id }}"><i class="bi bi-x-lg"></i></button>
                                                    <div class="collapse mt-1 text-start" id="rejp-{{ $p->id }}">
                                                        <form action="{{ route('admin.booking.peserta.reject', $p->id) }}" method="POST">
                                                            @csrf
                                                            <textarea name="catatan_admin" class="form-control form-control-sm mb-1" rows="1" placeholder="Alasan..." required></textarea>
                                                            <button class="btn btn-sm btn-danger w-100">Tolak</button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="text-muted small">{{ $p->catatan_admin ?: '-' }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
