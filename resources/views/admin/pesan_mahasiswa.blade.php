@extends('layouts.app')

@section('title', 'Pesan ke Mahasiswa')

@section('content')
<div class="pm-wrap">
    <div class="pm-head">
        <div class="pm-ikon"><i class="bi bi-megaphone"></i></div>
        <div>
            <h1>Pesan ke Mahasiswa</h1>
            <p>Pesan muncul sebagai pop-up wajib-baca saat mahasiswa membuka kartu absen atau dashboard. Tombol "Saya sudah membaca" baru aktif setelah 10 detik.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex gap-2"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger d-flex gap-2"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-xl-7">
            <form method="POST" action="{{ route('admin.pesan_mahasiswa.store') }}" class="pm-card h-100" id="formPesan">
                @csrf
                <h2><i class="bi bi-send me-1"></i> Tulis Pesan</h2>

                <div class="mb-3">
                    <label class="form-label" for="pilihMhs">Kepada</label>
                    <select id="pilihMhs" name="mahasiswa_ids[]" multiple placeholder="Ketik nama mahasiswa / kampus / ruangan...">
                        @foreach ($pilihan as $m)
                            <option value="{{ $m->id }}" @selected(in_array($m->id, (array) old('mahasiswa_ids', [])))>{{ $m->nm_mahasiswa }} — {{ $m->univ_asal ?? '-' }}{{ $m->ruangan ? ' · ' . $m->ruangan->nm_ruangan : '' }}</option>
                        @endforeach
                    </select>
                    <div class="form-check mt-2">
                        <input type="hidden" name="semua" value="0">
                        <input class="form-check-input" type="checkbox" id="semua" name="semua" value="1" @checked(old('semua'))>
                        <label class="form-check-label" for="semua">Semua mahasiswa aktif ({{ $pilihan->count() }} orang)</label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="judul">Judul</label>
                    <input type="text" class="form-control" id="judul" name="judul" maxlength="120" value="{{ old('judul', 'Pesan dari Admin Diklat') }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="isi">Isi pesan</label>
                    <textarea class="form-control" id="isi" name="isi" rows="9" maxlength="4000" required placeholder="Tulis pesan... Gunakan *teks* untuk huruf tebal.">{{ old('isi') }}</textarea>
                    <div class="form-text">Format: <code>*teks*</code> = <b>tebal</b>. Baris baru dipertahankan. Bila mahasiswa sudah punya pesan, pesan lama diganti dengan yang baru.</div>
                </div>

                <button class="btn pm-btn w-100" type="submit"><i class="bi bi-send-fill me-1"></i> Kirim Pesan</button>
            </form>
        </div>
        <div class="col-xl-5">
            <div class="pm-card h-100">
                <h2><i class="bi bi-phone me-1"></i> Pratinjau di HP</h2>
                <div class="pm-hp">
                    <div class="pm-pop">
                        <div class="pm-pop-ikon"><i class="bi bi-info-lg"></i></div>
                        <div class="pm-pop-judul" id="pvJudul"></div>
                        <div class="pm-pop-isi" id="pvIsi"></div>
                        <div class="pm-pop-btn">Saya sudah membaca (10)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="pm-card">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <h2 class="mb-0"><i class="bi bi-list-check me-1"></i> Pesan Terkirim
                <span class="pm-chip">{{ $ringkas['total'] }} pesan</span>
                <span class="pm-chip warn">{{ $ringkas['belum'] }} belum dibaca</span>
            </h2>
            <form method="GET" class="d-flex flex-wrap gap-2">
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="belum" @selected($status === 'belum')>Belum dibaca</option>
                    <option value="sudah" @selected($status === 'sudah')>Sudah dibaca</option>
                </select>
                <input type="search" name="cari" value="{{ $cari }}" class="form-control form-control-sm" style="width:auto" placeholder="Cari nama / kampus / judul">
                <button class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
        </div>

        @if ($daftar->isEmpty())
            <p class="text-muted small mb-0">Belum ada pesan.</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 pm-tabel">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Pesan</th>
                            <th class="d-none d-md-table-cell">Dikirim</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $b)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $b->nama }}</div>
                                    <div class="small text-muted">{{ $b->kampus ?? '-' }}</div>
                                </td>
                                <td style="max-width:420px;">
                                    <div class="fw-semibold small">{{ $b->judul }}</div>
                                    <div class="small text-muted text-truncate">{{ \Illuminate\Support\Str::limit(str_replace('*', '', $b->isi), 120) }}</div>
                                </td>
                                <td class="d-none d-md-table-cell small text-muted text-nowrap">{{ \Carbon\Carbon::parse($b->dibuat_at)->translatedFormat('d M Y H:i') }}</td>
                                <td class="text-nowrap">
                                    @if ($b->dibaca_at)
                                        <span class="pm-chip ok"><i class="bi bi-check2-all"></i> Dibaca</span>
                                        <div class="small text-muted">{{ \Carbon\Carbon::parse($b->dibaca_at)->translatedFormat('d M H:i') }}</div>
                                    @else
                                        <span class="pm-chip warn"><i class="bi bi-clock"></i> Belum dibaca</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($b->dibaca_at)
                                        <form method="POST" action="{{ route('admin.pesan_mahasiswa.ulang', $b->mahasiswa_id) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary" title="Tampilkan lagi ke mahasiswa"><i class="bi bi-arrow-repeat"></i></button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.pesan_mahasiswa.destroy', $b->mahasiswa_id) }}" class="d-inline" data-pesan="Tarik pesan untuk {{ $b->nama }}?" onsubmit="return confirm(this.dataset.pesan)">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Tarik pesan"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $daftar->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<link href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css') }}" rel="stylesheet">
<style>
    .pm-wrap { width: 100%; margin: 8px 0 24px; }
    .pm-head { display: flex; gap: 14px; align-items: center; margin-bottom: 18px; }
    .pm-head h1 { font-size: 1.3rem; font-weight: 700; margin: 0; }
    .pm-head p { margin: 2px 0 0; color: #777; font-size: .9rem; }
    .pm-ikon { width: 48px; height: 48px; flex: 0 0 48px; border-radius: 12px; background: #fcf0f1; color: #7c1316; display: grid; place-items: center; font-size: 1.4rem; }
    .pm-card { background: #fff; border: 1px solid #f1e4e4; border-radius: 16px; padding: 20px; box-shadow: 0 6px 24px rgba(124, 19, 22, .06); min-width: 0; }
    .pm-card h2 { font-size: 1rem; font-weight: 700; margin-bottom: 14px; color: #7c1316; }
    .pm-card .form-label { font-weight: 600; font-size: .88rem; }
    .pm-btn { background: #7c1316; color: #fff; font-weight: 600; padding: 10px; border-radius: 10px; }
    .pm-btn:hover { background: #a3191d; color: #fff; }
    .pm-chip { display: inline-block; font-size: .72rem; font-weight: 700; padding: 3px 10px; border-radius: 999px; background: #f3f4f6; color: #4b5563; vertical-align: middle; }
    .pm-chip.ok { background: #dcfce7; color: #15803d; }
    .pm-chip.warn { background: #fef3c7; color: #b45309; }
    .pm-tabel thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .5px; color: #6b7280; background: #f9fafb; }
    .form-check-input:checked { background-color: #7c1316; border-color: #7c1316; }
    /* pratinjau HP */
    .pm-hp { background: #9ca3af; border-radius: 28px; padding: 18px 14px; max-width: 340px; margin: 0 auto; border: 8px solid #111; }
    .pm-pop { background: #fff; border-radius: 16px; padding: 18px 16px; text-align: center; }
    .pm-pop-ikon { width: 48px; height: 48px; margin: 0 auto 8px; border-radius: 50%; border: 3px solid #3fc3ee; color: #3fc3ee; display: grid; place-items: center; font-size: 1.5rem; }
    .pm-pop-judul { font-weight: 700; font-size: 1.1rem; color: #4b5563; margin-bottom: 8px; word-break: break-word; }
    .pm-pop-isi { text-align: left; font-size: .8rem; line-height: 1.5; max-height: 300px; overflow-y: auto; color: #1f2937; word-break: break-word; }
    .pm-pop-isi b { color: #7c1316; }
    .pm-pop-btn { display: inline-block; margin-top: 12px; background: #7c1316; opacity: .5; color: #fff; font-weight: 600; font-size: .82rem; padding: 7px 14px; border-radius: 6px; }
    .ts-wrapper.multi .ts-control > .item { background: #fcf0f1; color: #7c1316; border-radius: 6px; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js') }}"></script>
<script>
(function () {
    const ts = new TomSelect('#pilihMhs', { plugins: ['remove_button'], maxOptions: 400, hidePlaceholder: true });
    const semua = document.getElementById('semua');
    function aturSemua() { semua.checked ? ts.disable() : ts.enable(); }
    semua.addEventListener('change', aturSemua); aturSemua();

    const judul = document.getElementById('judul'), isi = document.getElementById('isi');
    const esc = t => t.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    function pratinjau() {
        document.getElementById('pvJudul').textContent = judul.value || 'Judul pesan';
        document.getElementById('pvIsi').innerHTML = esc(isi.value || 'Isi pesan akan tampil di sini.').replace(/\*([^*\n]+)\*/g, '<b>$1</b>').replace(/\n/g, '<br>');
    }
    judul.addEventListener('input', pratinjau); isi.addEventListener('input', pratinjau); pratinjau();

    document.getElementById('formPesan').addEventListener('submit', function (e) {
        const n = semua.checked ? {{ $pilihan->count() }} : ts.items.length;
        if (!n) { e.preventDefault(); alert('Pilih minimal satu mahasiswa, atau centang "Semua mahasiswa aktif".'); return; }
        if (!confirm('Kirim pesan ke ' + n + ' mahasiswa?')) e.preventDefault();
    });
})();
</script>
@endpush
