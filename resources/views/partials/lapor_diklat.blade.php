{{-- "Lapor ke Diklat": tombol mengambang + modal laporan rahasia (khusus akun mahasiswa) --}}
@php
    $lpRuangan = \App\Http\Controllers\LaporanMahasiswaController::ruanganSaya();
    $lpBukaLagi = old('_lapor') || $errors->hasAny(['kategori', 'isi', 'lampiran', 'ruangan_id', 'lokasi', 'tanggal_kejadian']);
@endphp

<button type="button" class="lp-fab" data-bs-toggle="modal" data-bs-target="#modalLaporDiklat" title="Lapor ke Tim Diklat (rahasia)">
    <span class="lp-fab-ikon"><i class="bi bi-shield-fill-exclamation"></i></span>
    <span class="lp-fab-teks">Lapor</span>
</button>

<div class="modal fade" id="modalLaporDiklat" tabindex="-1" aria-labelledby="lpJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form class="modal-content lp-modal" method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_lapor" value="1">
            <div class="lp-head">
                <div class="lp-head-ikon"><i class="bi bi-shield-lock-fill"></i></div>
                <div>
                    <h5 class="mb-0 fw-bold" id="lpJudul">Lapor ke Tim Diklat</h5>
                    <div class="small opacity-75">Ada yang tidak sesuai selama praktik? Ceritakan, kami tindak lanjuti.</div>
                </div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <div class="lp-aman">
                    <div class="lp-aman-item"><i class="bi bi-incognito"></i><span><b>Tanpa nama</b><br>Tidak perlu menulis nama Anda</span></div>
                    <div class="lp-aman-item"><i class="bi bi-eye-slash-fill"></i><span><b>Rahasia</b><br>Tidak dikirim ke karu, kampus, atau teman</span></div>
                    <div class="lp-aman-item"><i class="bi bi-person-check-fill"></i><span><b>Hanya Tim Diklat</b><br>Yang membaca & menindaklanjuti</span></div>
                </div>

                @if($lpBukaLagi && $errors->any())
                    <div class="alert alert-danger py-2 small mb-3">
                        @foreach(['kategori', 'isi', 'lampiran', 'ruangan_id', 'lokasi', 'tanggal_kejadian'] as $f)
                            @foreach($errors->get($f) as $e)<div>{{ $e }}</div>@endforeach
                        @endforeach
                    </div>
                @endif

                <label class="lp-label">1. Apa yang ingin dilaporkan? <span class="text-danger">*</span></label>
                <div class="lp-kategori">
                    @foreach(\App\Models\LaporanMahasiswa::KATEGORI as $k => [$lbl, $ik, $warna])
                        <input type="radio" class="btn-check" name="kategori" id="lpk_{{ $k }}" value="{{ $k }}" {{ old('kategori') === $k ? 'checked' : '' }} required>
                        <label for="lpk_{{ $k }}" style="--c: {{ $warna }}"><i class="bi {{ $ik }}"></i><span>{{ $lbl }}</span></label>
                    @endforeach
                </div>

                <label class="lp-label" for="lpIsi">2. Ceritakan kejadiannya <span class="text-danger">*</span></label>
                <textarea name="isi" id="lpIsi" rows="5" class="form-control lp-input" maxlength="5000" required
                    placeholder="Apa yang terjadi, siapa yang terlibat (bila tahu), kapan & di mana. Tidak perlu menulis nama Anda.">{{ old('isi') }}</textarea>
                <div class="text-end small text-muted mt-1"><span id="lpHitung">0</span>/5000</div>

                <label class="lp-label">3. Keterangan tambahan <span class="text-muted fw-normal">(opsional)</span></label>
                <div class="row g-2">
                    <div class="col-md-4">
                        <select name="ruangan_id" class="form-select lp-input">
                            <option value="">Ruangan kejadian…</option>
                            @foreach($lpRuangan as $id => $nm)
                                <option value="{{ $id }}" {{ (string) old('ruangan_id') === (string) $id ? 'selected' : '' }}>{{ $nm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="lokasi" class="form-control lp-input" maxlength="150" value="{{ old('lokasi') }}" placeholder="Lokasi lain (mis. parkir, kantin)">
                    </div>
                    <div class="col-md-4">
                        <input type="date" name="tanggal_kejadian" class="form-control lp-input" max="{{ now()->toDateString() }}" value="{{ old('tanggal_kejadian') }}" title="Tanggal kejadian">
                    </div>
                    <div class="col-12">
                        <label class="lp-file">
                            <i class="bi bi-paperclip"></i>
                            <span id="lpFileNama">Lampirkan bukti (foto / PDF, maks. 5 MB)</span>
                            <input type="file" name="lampiran" accept="image/jpeg,image/png,image/webp,application/pdf" hidden>
                        </label>
                    </div>
                </div>
            </div>

            <div class="modal-footer lp-foot">
                <div class="small text-muted me-auto"><i class="bi bi-telephone-fill me-1"></i>Darurat? Segera hubungi petugas / Tim Diklat secara langsung.</div>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn lp-kirim"><i class="bi bi-send-fill me-1"></i> Kirim Laporan</button>
            </div>
        </form>
    </div>
</div>

<style>
    .lp-fab { position: fixed; right: 20px; bottom: 112px; z-index: 1059; display: flex; align-items: center; gap: 8px; border: 0; border-radius: 999px; padding: 6px 16px 6px 6px; color: #fff; font-weight: 700; font-size: .9rem; background: linear-gradient(135deg, #dc2626, #9f1239); box-shadow: 0 10px 22px -6px rgba(220, 38, 38, .6); transition: transform .2s, box-shadow .2s; }
    .lp-fab:hover { transform: translateY(-3px); box-shadow: 0 14px 28px -6px rgba(220, 38, 38, .7); }
    .lp-fab-ikon { width: 38px; height: 38px; border-radius: 50%; background: rgba(255, 255, 255, .2); display: flex; align-items: center; justify-content: center; font-size: 1.15rem; position: relative; }
    .lp-fab-ikon::after { content: ""; position: absolute; inset: -3px; border-radius: 50%; border: 2px solid rgba(255, 255, 255, .7); animation: lpRiak 2.4s ease-out infinite; }
    @keyframes lpRiak { 0% { opacity: .9; transform: scale(.85); } 80%, 100% { opacity: 0; transform: scale(1.45); } }
    @media (max-width: 576px) { .lp-fab { bottom: 106px; right: 14px; padding: 6px; } .lp-fab-teks { display: none; } }
    @media (prefers-reduced-motion: reduce) { .lp-fab-ikon::after { animation: none; } }

    /* Di atas widget asisten (1060-1061) & pengingat jenis kelamin (1055) agar tombol Kirim tidak tertutup */
    #modalLaporDiklat { z-index: 1070; }
    body:has(#modalLaporDiklat.show) .modal-backdrop { z-index: 1065; }
    .lp-modal { border: 0; border-radius: 20px; overflow: hidden; }
    .lp-head { display: flex; align-items: center; gap: 14px; padding: 18px 20px; color: #fff; background: linear-gradient(135deg, #7c1316, #be123c 60%, #e11d48); }
    .lp-head-ikon { width: 48px; height: 48px; flex: 0 0 48px; border-radius: 14px; background: rgba(255, 255, 255, .18); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
    .lp-aman { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 18px; }
    .lp-aman-item { display: flex; gap: 10px; align-items: flex-start; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 10px 12px; font-size: .78rem; color: #166534; line-height: 1.35; }
    .lp-aman-item i { font-size: 1.25rem; color: #16a34a; }
    @media (max-width: 576px) { .lp-aman { grid-template-columns: 1fr; } }
    .lp-label { display: block; font-weight: 700; font-size: .9rem; margin: 6px 0 8px; color: #1f2937; }
    .lp-kategori { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 14px; }
    @media (max-width: 768px) { .lp-kategori { grid-template-columns: repeat(2, 1fr); } }
    .lp-kategori label { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-align: center; min-height: 84px; padding: 10px 6px; border: 1.5px solid #e5e7eb; border-radius: 14px; cursor: pointer; font-size: .76rem; font-weight: 600; color: #374151; background: #fff; transition: .2s; }
    .lp-kategori label i { font-size: 1.4rem; color: var(--c); transition: .2s; }
    .lp-kategori label:hover { border-color: var(--c); transform: translateY(-2px); }
    .lp-kategori .btn-check:checked + label { background: var(--c); border-color: var(--c); color: #fff; box-shadow: 0 8px 16px -6px var(--c); }
    .lp-kategori .btn-check:checked + label i { color: #fff; }
    .lp-kategori .btn-check:focus-visible + label { outline: 3px solid rgba(124, 19, 22, .3); }
    .lp-input { border-radius: 12px; }
    .lp-file { display: flex; align-items: center; gap: 8px; border: 1.5px dashed #cbd5e1; border-radius: 12px; padding: 10px 14px; cursor: pointer; font-size: .85rem; color: #475569; margin: 0; }
    .lp-file:hover { border-color: #be123c; color: #be123c; }
    .lp-foot { background: #f8fafc; }
    .lp-kirim { background: linear-gradient(135deg, #dc2626, #9f1239); color: #fff; border: 0; border-radius: 10px; font-weight: 600; padding: 8px 18px; }
    .lp-kirim:hover { color: #fff; filter: brightness(1.08); }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var m = document.getElementById('modalLaporDiklat');
        if (!m) return;
        var isi = m.querySelector('#lpIsi'), hit = m.querySelector('#lpHitung');
        var segar = function () { hit.textContent = isi.value.length; };
        isi.addEventListener('input', segar); segar();
        var f = m.querySelector('input[type=file][name=lampiran]'), nm = m.querySelector('#lpFileNama');
        f.addEventListener('change', function () { nm.textContent = f.files.length ? f.files[0].name : 'Lampirkan bukti (foto / PDF, maks. 5 MB)'; });
        m.querySelector('form').addEventListener('submit', function (e) {
            var b = this.querySelector('.lp-kirim');
            if (b.disabled) { e.preventDefault(); return; }
            b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengirim…';
        });
        @if($lpBukaLagi)
            if (window.bootstrap) bootstrap.Modal.getOrCreateInstance(m).show();
        @endif
    });
</script>
