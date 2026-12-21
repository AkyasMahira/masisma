@extends('layouts.app')
@section('title', 'Matriks Pelatihan Wajib TNA')
@section('content')
@include('admin.tna._gaya')
<style>
    .mtx th.u { writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; font-size: .68rem; padding: 8px 4px; min-width: 30px; }
    .mtx td { padding: 4px 6px !important; }
    .mtx td.cb { text-align: center; } .mtx td.cb input { width: 17px; height: 17px; accent-color: #7c1316; cursor: pointer; }
    .mtx input.form-control, .mtx select.form-select { font-size: .8rem; padding: 4px 6px; min-width: 120px; }
    .mtx input.judul { min-width: 260px; }
    .mtx tr.nonaktif td { opacity: .45; }
    .mtx .sticky1 { position: sticky; left: 0; background: #fff; z-index: 1; }
    .mtx thead .sticky1 { background: #7c1316; z-index: 2; }
    .mtx tfoot td { background: #fcf0f1; font-weight: 800; font-size: .78rem; text-align: center; }
</style>
<div class="tna-a">
    <div class="head d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-grid-3x3 me-2"></i>Matriks Pelatihan Wajib per Unit</h4>
            <div class="small text-muted">Centang = pelatihan wajib untuk unit tersebut. Daftar ini otomatis muncul di Bagian II Form TNA Kepala Ruang sesuai unit yang dipilih. Form yang sudah disimpan tidak berubah sampai Kepala Ruang menyimpan ulang.</div>
        </div>
        <a href="{{ route('admin.tna.index') }}" class="btn-o">← Rekap Form</a>
    </div>
    @if(session('success'))<div class="alert alert-success border-0 shadow-sm rounded-3">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger border-0 shadow-sm rounded-3">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('admin.tna.matriks.simpan') }}" id="fMatriks">
        @csrf
        <input type="hidden" name="data" id="dataMatriks">
        <div class="kartu">
            <div class="table-responsive" style="max-height:72vh">
                <table class="tbl mtx">
                    <thead style="position:sticky;top:0;z-index:3"><tr>
                        <th>No</th><th class="sticky1">Judul pelatihan</th><th>Kelompok</th><th>Frekuensi</th><th>Masa berlaku</th><th>Dasar regulasi / STARKES</th>
                        @foreach($unit as $u)<th class="u" title="{{ $u }}">{{ $u }}</th>@endforeach
                        <th>Aktif</th><th></th>
                    </tr></thead>
                    <tbody id="bodyMtx">
                    @foreach($pelatihan as $i => $p)
                        <tr data-key="{{ $p->id }}" class="{{ $p->aktif ? '' : 'nonaktif' }}">
                            <td class="text-muted fw-bold no"></td>
                            <td class="sticky1"><input class="form-control judul" data-f="judul" value="{{ $p->judul }}" maxlength="500"></td>
                            <td><select class="form-select" data-f="kelompok"><option @selected($p->kelompok === 'Umum')>Umum</option><option @selected($p->kelompok === 'Khusus')>Khusus</option></select></td>
                            <td><input class="form-control" data-f="frekuensi" value="{{ $p->frekuensi }}" maxlength="255"></td>
                            <td><input class="form-control" data-f="masa_berlaku" value="{{ $p->masa_berlaku }}" maxlength="100" style="min-width:100px"></td>
                            <td><input class="form-control" data-f="dasar_regulasi" value="{{ $p->dasar_regulasi }}" maxlength="500"></td>
                            @foreach($unit as $u)<td class="cb"><input type="checkbox" data-u="{{ $u }}" title="{{ $u }}" @checked(in_array($u, (array) $p->unit_wajib, true))></td>@endforeach
                            <td class="cb"><input type="checkbox" data-f="aktif" @checked($p->aktif) title="Nonaktif = tidak muncul di form"></td>
                            <td></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td></td><td class="sticky1" style="text-align:left">Jumlah pelatihan wajib (aktif)</td><td colspan="4"></td>@foreach($unit as $u)<td data-jml="{{ $u }}"></td>@endforeach<td colspan="2"></td></tr></tfoot>
                </table>
            </div>
        </div>
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <button type="button" class="btn-o" onclick="tambahBaris()"><i class="bi bi-plus-lg"></i> Tambah pelatihan</button>
            <button type="submit" class="btn-m"><i class="bi bi-save"></i> Simpan Matriks</button>
        </div>
    </form>
</div>
@endsection
@section('scripts')
<script>
(function () {
    const UNIT = @json($unit);
    const body = document.getElementById('bodyMtx');
    let nBaru = 0;
    function nomori() {
        body.querySelectorAll('tr').forEach((tr, i) => tr.querySelector('.no').textContent = i + 1);
        UNIT.forEach(u => {
            const n = [...body.querySelectorAll('tr')].filter(tr => tr.querySelector('[data-f=aktif]').checked && tr.querySelector(`[data-u="${CSS.escape(u)}"]`).checked).length;
            document.querySelector(`[data-jml="${CSS.escape(u)}"]`).textContent = n;
        });
    }
    window.tambahBaris = function () {
        const tr = body.rows[0].cloneNode(true);
        tr.dataset.key = 'baru' + (nBaru++);
        tr.className = '';
        tr.querySelectorAll('input.form-control').forEach(i => i.value = '');
        tr.querySelectorAll('[data-u]').forEach(i => i.checked = false);
        tr.querySelector('[data-f=aktif]').checked = true;
        tr.querySelector('[data-f=kelompok]').value = 'Khusus';
        tr.lastElementChild.innerHTML = '<button type="button" class="btn btn-sm text-danger" onclick="this.closest(\'tr\').remove()"><i class="bi bi-x-lg"></i></button>';
        body.appendChild(tr); nomori(); tr.querySelector('.judul').focus();
    };
    body.addEventListener('change', e => {
        if (e.target.dataset.f === 'aktif') e.target.closest('tr').classList.toggle('nonaktif', !e.target.checked);
        nomori();
    });
    document.getElementById('fMatriks').addEventListener('submit', () => {
        const data = {};
        body.querySelectorAll('tr').forEach(tr => {
            const g = f => tr.querySelector(`[data-f=${f}]`);
            data[tr.dataset.key] = { judul: g('judul').value, kelompok: g('kelompok').value, frekuensi: g('frekuensi').value,
                masa_berlaku: g('masa_berlaku').value, dasar_regulasi: g('dasar_regulasi').value, aktif: g('aktif').checked ? 1 : 0,
                unit: [...tr.querySelectorAll('[data-u]:checked')].map(c => c.dataset.u) };
        });
        document.getElementById('dataMatriks').value = JSON.stringify(data);
    });
    nomori();
})();
</script>
@endsection
