{{-- Isi modal riwayat absen wajah (dimuat lewat fetch dari admin/absen_wajah). --}}
<div class="awr-head">
    @if ($wajah->foto_path)
        <img src="{{ route('admin.absen_wajah.foto', $wajah) }}" alt="Wajah terdaftar" class="awr-ref">
    @else
        <div class="awr-ref aw-kosong"><i class="bi bi-person"></i></div>
    @endif
    <div class="min-w-0">
        <div class="fw-bold text-truncate">{{ optional($wajah->user)->name ?? '(akun terhapus)' }}</div>
        <div class="small text-muted text-truncate">{{ optional($wajah->user)->email }}</div>
        <div class="small text-muted">Wajah didaftarkan {{ $wajah->created_at->translatedFormat('d M Y H:i') }}
            @if ($wajah->skor_konsistensi) &middot; konsistensi {{ number_format((float) $wajah->skor_konsistensi, 2) }}@endif
        </div>
        @foreach ($mhs as $m)
            <div class="small text-muted">Magang {{ $m->tanggal_mulai ? \Carbon\Carbon::parse($m->tanggal_mulai)->translatedFormat('d M Y') : '?' }} – {{ $m->tanggal_berakhir ? \Carbon\Carbon::parse($m->tanggal_berakhir)->translatedFormat('d M Y') : '?' }} ({{ $m->status }})</div>
        @endforeach
    </div>
</div>

<div class="awr-ringkas">
    <span class="awr-chip ok"><i class="bi bi-person-check"></i> {{ $ringkas['cocok'] }} cocok</span>
    <span class="awr-chip warn"><i class="bi bi-exclamation-triangle"></i> {{ $ringkas['belum'] }} belum terverifikasi</span>
    <span class="awr-chip off"><i class="bi bi-camera-video-off"></i> {{ $ringkas['tanpa'] }} tanpa selfie</span>
</div>

@if ($absen->isEmpty())
    <p class="text-muted small text-center my-4">Belum ada absen memakai wajah.</p>
@else
    <div class="awr-list">
        @foreach ($absen as $a)
            @php $waktu = $a->type === 'keluar' ? ($a->jam_keluar ?? $a->created_at) : ($a->jam_masuk ?? $a->created_at); @endphp
            <div class="awr-row">
                @if ($a->foto_wajah)
                    <a href="{{ route('absensi.foto_wajah', $a) }}" target="_blank" rel="noopener">
                        <img src="{{ route('absensi.foto_wajah', $a) }}" alt="Selfie" loading="lazy" class="awr-foto {{ $a->status_wajah === 'cocok' ? 'ok' : 'warn' }}">
                    </a>
                @else
                    <div class="awr-foto off"><i class="bi bi-camera-video-off"></i></div>
                @endif
                <div class="min-w-0 flex-grow-1">
                    <div class="fw-semibold small">{{ $a->type === 'keluar' ? 'Pulang' : 'Masuk' }} &middot; {{ \Carbon\Carbon::parse($waktu)->translatedFormat('D, d M Y H:i') }}</div>
                    <div class="small text-muted text-truncate"><i class="bi bi-hospital me-1"></i>{{ $a->nama_ruangan ?? 'Ruangan tidak tercatat di jadwal rolling' }}</div>
                    <div class="small">
                        @if ($a->status_wajah === 'cocok')
                            <span class="text-success">Wajah cocok</span>@if ($a->skor_wajah !== null)<span class="text-muted"> &middot; skor {{ number_format((float) $a->skor_wajah, 2) }}</span>@endif
                        @elseif ($a->status_wajah === 'tidak_terverifikasi')
                            <span class="text-warning">Belum terverifikasi (layanan wajah mati)</span>
                        @elseif ($a->status_wajah === 'dikecualikan')
                            <span class="text-muted">Tanpa wajah (dikecualikan admin)</span>
                        @elseif ($a->status_wajah === 'tanpa_wajah')
                            <span class="text-muted">Absen tanpa selfie (masa transisi)</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @if ($absen->count() >= 60)<p class="small text-muted text-center mt-2 mb-0">Menampilkan 60 absen terakhir.</p>@endif
@endif

<form method="POST" action="{{ route('admin.absen_wajah.reset', $wajah) }}" class="mt-3"
      data-pesan="{{ 'Hapus pendaftaran wajah ' . optional($wajah->user)->name . '? Ia harus mendaftar ulang sebelum bisa absen.' }}" onsubmit="return confirm(this.dataset.pesan)">
    @csrf @method('DELETE')
    <button class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-arrow-counterclockwise"></i> Reset pendaftaran wajah</button>
</form>
