@extends('layouts.app')

@section('title', 'Form TNA ' . $tahun)

@section('content')
@php
    use App\Support\Tna;
    $statusLama = collect(old('status') ? [] : ($form->status_pelatihan ?? []))->keyBy('pelatihan_id')->map(fn ($r) => [
        'wajib' => $r['wajib'] ?? null, 'valid' => $r['valid'] ?? null, 'akan' => $r['akan'] ?? null, 'kadaluarsa' => $r['kadaluarsa'] ?? null]);
    $statusAwal = old('status') ?: $statusLama;
    $masalahAwal = array_values(old('masalah', $form->masalah_mutu ?? []));
    $usulanAwal = array_values(old('usulan', $form->usulan ?? []));
    $opsi = ['metode' => Tna::METODE, 'sumber' => Tna::SUMBER_DATA, 'dasar' => Tna::DASAR_USULAN, 'waktu' => Tna::WAKTU,
        'penyebab' => Tna::PENYEBAB, 'urgensi' => Tna::URGENSI, 'dampak' => Tna::DAMPAK];
@endphp
<style>
    .tna-wrap { --m: #7c1316; --ms: #fcf0f1; }
    .tna-head { background: #fff; border-radius: 14px; border-left: 5px solid var(--m); padding: 18px 22px; box-shadow: 0 2px 10px rgba(0,0,0,.05); margin-bottom: 18px; }
    .tna-card { background: #fff; border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,.05); margin-bottom: 18px; overflow: hidden; }
    .tna-card > .hd { background: var(--ms); color: var(--m); font-weight: 800; padding: 12px 18px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
    .tna-card > .hd small { font-weight: 500; color: #64748b; }
    .tna-card > .bd { padding: 18px; }
    .tna-lbl { font-size: .74rem; font-weight: 700; color: #64748b; letter-spacing: .3px; margin-bottom: 4px; display: block; }
    .tna-wrap .form-control, .tna-wrap .form-select { border-radius: 8px; font-size: .9rem; }
    .tna-wrap .isi { background: #fffbea; }
    .tna-tbl { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .85rem; }
    .tna-tbl th { background: var(--m); color: #fff; font-weight: 700; padding: 9px 8px; font-size: .72rem; text-transform: uppercase; letter-spacing: .3px; vertical-align: middle; }
    .tna-tbl td { padding: 6px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .tna-tbl input.form-control { min-width: 64px; text-align: center; padding: 5px 6px; }
    .tna-tbl td.jdl { min-width: 240px; }
    #bodyIII input[name$="[indikator]"] { min-width: 240px; text-align: left; }
    #bodyIII input[name$="[pelatihan]"] { min-width: 200px; text-align: left; }
    .tna-tbl .hitung { font-weight: 800; text-align: center; color: #1f2937; }
    .bdg { display: inline-block; border-radius: 20px; padding: 2px 10px; font-size: .72rem; font-weight: 800; }
    .bdg.ok { background: #dcfce7; color: #15803d; } .bdg.cek { background: #fee2e2; color: #b91c1c; }
    .bdg.Tinggi { background: #fee2e2; color: #b91c1c; } .bdg.Sedang { background: #fef3c7; color: #b45309; } .bdg.Rendah { background: #e0f2fe; color: #0369a1; }
    .bdg.abu { background: #f1f5f9; color: #64748b; }
    .us-card { border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 12px; position: relative; background: #fcfcfd; }
    .us-card .no { position: absolute; top: -10px; left: 12px; background: var(--m); color: #fff; border-radius: 20px; padding: 1px 10px; font-size: .72rem; font-weight: 800; }
    .btn-hapus { position: absolute; top: 8px; right: 8px; border: none; background: #fef2f2; color: #dc2626; width: 30px; height: 30px; border-radius: 8px; }
    .skor-box { background: #fff; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 6px 10px; text-align: center; }
    .skor-box b { font-size: 1.2rem; color: var(--m); }
    .btn-m { background: var(--m); color: #fff; border: none; border-radius: 8px; padding: .55rem 1.1rem; font-weight: 700; }
    .btn-m:hover { background: #a3191d; color: #fff; }
    .btn-o { background: #fff; border: 1px solid #dee2e6; border-radius: 8px; padding: .5rem 1rem; font-weight: 700; color: #1f2937; }
    .btn-o:hover { color: var(--m); background: #f8fafc; }
    .legenda { font-size: .78rem; color: #475569; background: #f8fafc; border-radius: 10px; padding: 10px 14px; }
    .bar-aksi { position: sticky; bottom: 0; background: rgba(255,255,255,.96); backdrop-filter: blur(4px); border-top: 1px solid #e2e8f0; padding: 12px 18px; display: flex; justify-content: flex-end; gap: 10px; z-index: 5; border-radius: 14px 14px 0 0; box-shadow: 0 -4px 14px rgba(0,0,0,.04); }
    .ringkas-ii { display: flex; gap: 8px; flex-wrap: wrap; }
</style>

<div class="tna-wrap">
    <div class="tna-head d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-clipboard2-data me-2"></i>Form Analisis Kebutuhan Pelatihan (TNA) {{ $tahun }}</h4>
            <div class="small text-muted">Unit/Ruang {{ $ruangan->nm_ruangan }} · isi kolom berwarna kuning; perhitungan otomatis seperti form Excel Diklat.</div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if($form->exists && $form->sudahDikirim())
                <span class="bdg ok"><i class="bi bi-send-check"></i> Terkirim {{ $form->dikirim_at?->translatedFormat('d M Y H:i') }}</span>
            @elseif($form->exists)
                <span class="bdg Sedang"><i class="bi bi-pencil"></i> Draf</span>
            @else
                <span class="bdg abu">Belum diisi</span>
            @endif
            @if($form->exists)
                <a href="{{ route('kepala_ruangan.tna.cetak', ['tahun' => $tahun]) }}" target="_blank" class="btn-o"><i class="bi bi-printer"></i> Cetak</a>
            @endif
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success border-0 shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger border-0 shadow-sm rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3"><b>Periksa isian:</b><ul class="mb-0 small">@foreach(collect($errors->all())->unique()->take(8) as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('kepala_ruangan.tna.simpan', ['tahun' => $tahun]) }}" id="formTna">
        @csrf

        {{-- I. IDENTITAS UNIT --}}
        <div class="tna-card">
            <div class="hd">I. Identitas Unit</div>
            <div class="bd row g-3">
                <div class="col-md-4">
                    <label class="tna-lbl">Unit/Ruangan *</label>
                    <select name="unit" id="unit" class="form-select isi" required>
                        <option value="">— Pilih unit —</option>
                        @foreach(Tna::UNIT as $u)<option value="{{ $u }}" @selected(old('unit', $form->unit) === $u)>{{ $u }}</option>@endforeach
                    </select>
                    <div class="small text-muted mt-1">Menentukan daftar pelatihan wajib di Bagian II.</div>
                </div>
                <div class="col-md-4">
                    <label class="tna-lbl">Nama Ruangan *</label>
                    <input name="nama_ruangan" class="form-control isi" value="{{ old('nama_ruangan', $form->nama_ruangan) }}" required maxlength="150">
                </div>
                <div class="col-md-4">
                    <label class="tna-lbl">Nama Kepala Ruang *</label>
                    <input name="nama_kepala" class="form-control isi" value="{{ old('nama_kepala', $form->nama_kepala) }}" required maxlength="150">
                </div>
                <div class="col-md-4">
                    <label class="tna-lbl">Periode TNA {{ $tahun }} (Tanggal Pengisian) *</label>
                    <input type="date" name="tanggal_pengisian" class="form-control isi" value="{{ old('tanggal_pengisian', optional($form->tanggal_pengisian)->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="tna-lbl">Jumlah tenaga di unit (orang) *</label>
                    <input type="number" min="0" name="jumlah_tenaga" id="jmlTenaga" class="form-control isi" value="{{ old('jumlah_tenaga', $form->jumlah_tenaga) }}">
                </div>
                <div class="col-md-4">
                    <label class="tna-lbl">Kapasitas (jumlah TT atau kunjungan/hari)</label>
                    <input name="kapasitas" class="form-control isi" value="{{ old('kapasitas', $form->kapasitas) }}" maxlength="150">
                </div>
            </div>
        </div>

        {{-- II. STATUS PELATIHAN WAJIB --}}
        <div class="tna-card">
            <div class="hd">
                <span>II. Status Pelatihan Wajib Unit</span>
                <small>Isi jumlah staf per status: Valid + Akan kadaluarsa + Kadaluarsa/belum = Jumlah staf wajib</small>
            </div>
            <div class="bd">
                <div id="infoII" class="small text-muted mb-2"></div>
                <div class="table-responsive">
                    <table class="tna-tbl">
                        <thead><tr>
                            <th style="width:36px">No</th><th>Pelatihan wajib unit</th><th>Masa berlaku</th>
                            <th class="text-center">Jumlah staf wajib</th><th class="text-center">Valid</th>
                            <th class="text-center">Akan kadaluarsa (&lt; 6 bln)</th><th class="text-center">Kadaluarsa / belum pernah</th>
                            <th class="text-center">Perlu dilatih</th><th class="text-center">% Valid</th><th class="text-center">Cek</th>
                        </tr></thead>
                        <tbody id="bodyII"></tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <div class="ringkas-ii" id="ringkasII"></div>
                    <button type="button" class="btn-o btn-sm" onclick="usulanDariII()"><i class="bi bi-magic"></i> Jadikan usulan (yang perlu dilatih &gt; 0)</button>
                </div>
            </div>
        </div>

        {{-- III. MASALAH MUTU --}}
        <div class="tna-card">
            <div class="hd"><span>III. Masalah Mutu/Kinerja Unit yang Berkaitan dengan Kompetensi Staf</span><small>jika ada</small></div>
            <div class="bd">
                <div class="table-responsive">
                    <table class="tna-tbl">
                        <thead><tr><th>Indikator / masalah</th><th style="width:110px">Capaian saat ini</th><th style="width:100px">Target</th><th style="width:170px">Karena kurang kompetensi?</th><th>Pelatihan terkait</th><th style="width:40px"></th></tr></thead>
                        <tbody id="bodyIII"></tbody>
                    </table>
                </div>
                <button type="button" class="btn-o btn-sm mt-2" onclick="tambahMasalah()"><i class="bi bi-plus-lg"></i> Tambah masalah</button>
                <div class="small text-muted mt-2">Contoh: kepatuhan kebersihan tangan (%) — capaian 78, target 85, karena kurang kompetensi: Ya — pelatihan terkait PPI.</div>
            </div>
        </div>

        {{-- IV. USULAN PELATIHAN --}}
        <div class="tna-card">
            <div class="hd"><span>IV. Usulan Pelatihan</span><small>prioritaskan baris Bagian II dengan "Perlu dilatih" &gt; 0 dan masalah Bagian III</small></div>
            <div class="bd">
                <div id="bodyIV"></div>
                <button type="button" class="btn-o btn-sm" onclick="tambahUsulan()"><i class="bi bi-plus-lg"></i> Tambah usulan</button>
                <div class="legenda mt-3">
                    <b>Skor = Urgensi × Dampak</b>; Prioritas <span class="bdg Tinggi">Tinggi</span> bila 15 atau lebih, <span class="bdg Sedang">Sedang</span> 8–14, <span class="bdg Rendah">Rendah</span> di bawah 8.
                    <div class="row mt-2 g-2">
                        <div class="col-md-6"><b>Urgensi:</b>@foreach(Tna::URGENSI as $k => $v)<div>{{ $k }} = {{ $v }}</div>@endforeach</div>
                        <div class="col-md-6"><b>Dampak ke keselamatan pasien:</b>@foreach(Tna::DAMPAK as $k => $v)<div>{{ $k }} = {{ $v }}</div>@endforeach</div>
                    </div>
                    <div class="mt-2">Indikator keberhasilan harus terukur (angka/persentase, batas waktu). Lampirkan daftar nama peserta dan fotokopi sertifikat pendukung ke Bagian Diklat.</div>
                </div>
            </div>
        </div>

        <div class="bar-aksi">
            <button type="submit" name="aksi" value="draf" class="btn-o"><i class="bi bi-save"></i> Simpan Draf</button>
            <button type="submit" name="aksi" value="kirim" class="btn-m"><i class="bi bi-send"></i> {{ $form->exists && $form->sudahDikirim() ? 'Simpan & Kirim Ulang' : 'Kirim ke Diklat' }}</button>
        </div>
    </form>
</div>

<datalist id="dlPelatihan">@foreach($matriks as $p)<option value="{{ $p['judul'] }}">@endforeach</datalist>
@endsection

@section('scripts')
<script>
(function () {
    const MATRIKS = @json($matriks);
    const STATUS_AWAL = @json((object) $statusAwal);
    const MASALAH_AWAL = @json($masalahAwal);
    const USULAN_AWAL = @json($usulanAwal);
    const OPSI = @json($opsi);
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const num = v => (v === '' || v === null || v === undefined || isNaN(parseInt(v, 10))) ? null : Math.max(0, parseInt(v, 10));
    const opt = (list, val, kosong = '— pilih —') => `<option value="">${kosong}</option>` + list.map(o => `<option value="${esc(o)}" ${String(o) === String(val ?? '') ? 'selected' : ''}>${esc(o)}</option>`).join('');
    const unitEl = document.getElementById('unit'), tenagaEl = document.getElementById('jmlTenaga');
    const nilaiII = Object.assign({}, STATUS_AWAL);

    // ---------- Bagian II ----------
    function wajibUnit() { return MATRIKS.filter(p => unitEl.value && p.unit.includes(unitEl.value)); }
    function renderII() {
        document.querySelectorAll('#bodyII tr[data-id]').forEach(tr => {
            nilaiII[tr.dataset.id] = { wajib: tr.querySelector('[data-f=wajib]').value, valid: tr.querySelector('[data-f=valid]').value, akan: tr.querySelector('[data-f=akan]').value, kadaluarsa: tr.querySelector('[data-f=kadaluarsa]').value };
        });
        const list = wajibUnit(), body = document.getElementById('bodyII');
        document.getElementById('infoII').textContent = unitEl.value
            ? `Pelatihan wajib untuk unit ${unitEl.value}: ${list.length}. Jumlah staf wajib otomatis = jumlah tenaga (boleh diubah per pelatihan).`
            : 'Pilih Unit pada Bagian I agar daftar pelatihan wajib tampil.';
        body.innerHTML = list.map((p, i) => {
            const v = nilaiII[p.id] || {};
            const inp = f => `<input type="number" min="0" class="form-control form-control-sm isi" data-f="${f}" name="status[${p.id}][${f}]" value="${esc(v[f] ?? '')}">`;
            return `<tr data-id="${p.id}"><td class="text-center text-muted fw-bold">${i + 1}</td><td class="fw-semibold jdl">${esc(p.judul)}</td><td class="text-muted small">${esc(p.masa_berlaku || '')}</td>
                <td>${inp('wajib').replace('class="form-control', 'placeholder="' + esc(tenagaEl.value) + '" class="form-control')}</td><td>${inp('valid')}</td><td>${inp('akan')}</td><td>${inp('kadaluarsa')}</td>
                <td class="hitung" data-o="perlu"></td><td class="hitung" data-o="persen"></td><td class="text-center" data-o="cek"></td></tr>`;
        }).join('') || `<tr><td colspan="10" class="text-center text-muted py-4">${unitEl.value ? 'Tidak ada pelatihan wajib untuk unit ini.' : 'Belum memilih unit.'}</td></tr>`;
        hitungII();
    }
    function hitungII() {
        let tPerlu = 0, tWajib = 0, tValid = 0, nPeriksa = 0;
        document.querySelectorAll('#bodyII tr[data-id]').forEach(tr => {
            const g = f => tr.querySelector(`[data-f=${f}]`);
            g('wajib').placeholder = tenagaEl.value;
            const wajib = num(g('wajib').value) ?? num(tenagaEl.value), valid = num(g('valid').value), akan = num(g('akan').value), kad = num(g('kadaluarsa').value);
            const o = k => tr.querySelector(`[data-o=${k}]`);
            if (wajib === null) { o('perlu').textContent = ''; o('persen').textContent = ''; o('cek').innerHTML = ''; return; }
            const perlu = (akan || 0) + (kad || 0);
            o('perlu').textContent = perlu;
            o('perlu').style.color = perlu > 0 ? '#b91c1c' : '#15803d';
            o('persen').textContent = wajib === 0 ? '' : (Math.round((valid || 0) / wajib * 1000) / 10) + '%';
            const ok = wajib === (valid || 0) + (akan || 0) + (kad || 0);
            o('cek').innerHTML = ok ? '<span class="bdg ok">OK</span>' : '<span class="bdg cek">Periksa</span>';
            tPerlu += perlu; tWajib += wajib; tValid += (valid || 0); if (!ok) nPeriksa++;
        });
        document.getElementById('ringkasII').innerHTML = tWajib ? `<span class="bdg abu">Total perlu dilatih: ${tPerlu} orang-pelatihan</span><span class="bdg ${tValid / tWajib >= .8 ? 'ok' : 'Sedang'}">% Valid keseluruhan: ${Math.round(tValid / tWajib * 1000) / 10}%</span>` + (nPeriksa ? `<span class="bdg cek">${nPeriksa} baris perlu diperiksa</span>` : '<span class="bdg ok">Semua baris cocok</span>') : '';
    }
    unitEl.addEventListener('change', renderII);
    tenagaEl.addEventListener('input', hitungII);
    document.getElementById('bodyII').addEventListener('input', hitungII);

    // ---------- Bagian III ----------
    let nM = 0;
    window.tambahMasalah = function (d = {}) {
        const i = nM++;
        document.getElementById('bodyIII').insertAdjacentHTML('beforeend', `<tr>
            <td><input class="form-control form-control-sm isi" name="masalah[${i}][indikator]" value="${esc(d.indikator)}" maxlength="300" placeholder="mis. kepatuhan kebersihan tangan (%)"></td>
            <td><input class="form-control form-control-sm isi" name="masalah[${i}][capaian]" value="${esc(d.capaian)}" maxlength="50"></td>
            <td><input class="form-control form-control-sm isi" name="masalah[${i}][target]" value="${esc(d.target)}" maxlength="50"></td>
            <td><select class="form-select form-select-sm isi" name="masalah[${i}][penyebab]">${opt(OPSI.penyebab, d.penyebab)}</select></td>
            <td><input class="form-control form-control-sm isi" list="dlPelatihan" name="masalah[${i}][pelatihan]" value="${esc(d.pelatihan)}" maxlength="300"></td>
            <td><button type="button" class="btn btn-sm text-danger" onclick="this.closest('tr').remove()" title="Hapus"><i class="bi bi-trash"></i></button></td></tr>`);
    };

    // ---------- Bagian IV ----------
    let nU = 0;
    const optSkala = (obj, val) => '<option value="">— pilih —</option>' + Object.entries(obj).map(([k, v]) => `<option value="${k}" ${String(k) === String(val ?? '') ? 'selected' : ''}>${k} — ${esc(v)}</option>`).join('');
    window.tambahUsulan = function (d = {}) {
        const i = nU++;
        document.getElementById('bodyIV').insertAdjacentHTML('beforeend', `<div class="us-card" data-u>
            <span class="no"></span>
            <button type="button" class="btn-hapus" onclick="this.closest('[data-u]').remove(); nomoriUsulan()" title="Hapus usulan"><i class="bi bi-trash"></i></button>
            <div class="row g-2 mt-1">
                <div class="col-md-6"><label class="tna-lbl">Nama pelatihan *</label><input class="form-control isi" list="dlPelatihan" name="usulan[${i}][nama]" value="${esc(d.nama)}" maxlength="300"></div>
                <div class="col-md-4"><label class="tna-lbl">Dasar usulan</label><select class="form-select isi" name="usulan[${i}][dasar]">${opt(OPSI.dasar, d.dasar)}</select></div>
                <div class="col-md-2"><label class="tna-lbl">Jumlah peserta</label><input type="number" min="0" class="form-control isi" name="usulan[${i}][peserta]" value="${esc(d.peserta)}"></div>
                <div class="col-md-4"><label class="tna-lbl">Urgensi (1-5)</label><select class="form-select isi" data-s="u" name="usulan[${i}][urgensi]">${optSkala(OPSI.urgensi, d.urgensi)}</select></div>
                <div class="col-md-4"><label class="tna-lbl">Dampak ke keselamatan pasien (1-5)</label><select class="form-select isi" data-s="d" name="usulan[${i}][dampak]">${optSkala(OPSI.dampak, d.dampak)}</select></div>
                <div class="col-md-4"><label class="tna-lbl">Skor &amp; prioritas (otomatis)</label><div class="skor-box"><b data-o="skor">–</b> <span data-o="prio"></span></div></div>
                <div class="col-md-4"><label class="tna-lbl">Usulan waktu</label><select class="form-select isi" name="usulan[${i}][waktu]">${opt(OPSI.waktu, d.waktu)}</select></div>
                <div class="col-md-4"><label class="tna-lbl">Sumber data</label><select class="form-select isi" name="usulan[${i}][sumber]">${opt(OPSI.sumber, d.sumber)}</select></div>
                <div class="col-md-4"><label class="tna-lbl">Metode</label><select class="form-select isi" name="usulan[${i}][metode]">${opt(OPSI.metode, d.metode)}</select></div>
                <div class="col-md-6"><label class="tna-lbl">Gap/alasan: apa masalahnya (sertakan data pendukung)</label><textarea rows="2" class="form-control isi" name="usulan[${i}][gap]" maxlength="2000">${esc(d.gap)}</textarea></div>
                <div class="col-md-6"><label class="tna-lbl">Indikator keberhasilan setelah pelatihan</label><textarea rows="2" class="form-control isi" name="usulan[${i}][indikator]" maxlength="2000">${esc(d.indikator)}</textarea></div>
                <div class="col-12"><label class="tna-lbl">Catatan lainnya (jika ada)</label><input class="form-control isi" name="usulan[${i}][catatan]" value="${esc(d.catatan)}" maxlength="1000"></div>
            </div></div>`);
        nomoriUsulan(); hitungSkor();
    };
    window.nomoriUsulan = () => document.querySelectorAll('#bodyIV [data-u] .no').forEach((el, i) => el.textContent = 'Usulan ' + (i + 1));
    function hitungSkor() {
        document.querySelectorAll('#bodyIV [data-u]').forEach(c => {
            const u = num(c.querySelector('[data-s=u]').value), d = num(c.querySelector('[data-s=d]').value);
            const s = (u && d) ? u * d : null, p = s === null ? '' : (s >= 15 ? 'Tinggi' : (s >= 8 ? 'Sedang' : 'Rendah'));
            c.querySelector('[data-o=skor]').textContent = s ?? '–';
            c.querySelector('[data-o=prio]').innerHTML = p ? `<span class="bdg ${p}">${p}</span>` : '<span class="small text-muted">isi urgensi &amp; dampak</span>';
        });
    }
    document.getElementById('bodyIV').addEventListener('change', hitungSkor);

    window.usulanDariII = function () {
        const ada = new Set([...document.querySelectorAll('#bodyIV [name$="[nama]"]')].map(e => e.value.trim().toLowerCase()));
        let n = 0;
        document.querySelectorAll('#bodyII tr[data-id]').forEach(tr => {
            const perlu = parseInt(tr.querySelector('[data-o=perlu]').textContent, 10);
            const p = MATRIKS.find(x => String(x.id) === tr.dataset.id);
            if (perlu > 0 && p && !ada.has(p.judul.toLowerCase())) {
                tambahUsulan({ nama: p.judul, peserta: perlu, dasar: 'Gap kompetensi staf', sumber: 'Rekap sertifikat' }); n++;
            }
        });
        const pesan = n ? `${n} usulan ditambahkan dari Bagian II. Lengkapi urgensi, dampak dan indikator keberhasilannya.` : 'Tidak ada pelatihan dengan "Perlu dilatih" > 0 yang belum diusulkan.';
        window.Swal ? Swal.fire({ icon: n ? 'success' : 'info', text: pesan }) : alert(pesan);
    };

    // ---------- Awal ----------
    renderII();
    (MASALAH_AWAL.length ? MASALAH_AWAL : [{}]).forEach(d => tambahMasalah(d));
    (USULAN_AWAL.length ? USULAN_AWAL : [{}]).forEach(d => tambahUsulan(d));
})();
</script>
@endsection
