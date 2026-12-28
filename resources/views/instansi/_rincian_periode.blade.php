{{-- Satu periode rincian: tanggal (dan prodi, opsional) sekali, lalu daftar ruangan + jumlah orang.
     $rows = baris rincian lama milik periode ini (array of array) — kosong untuk templat JS. --}}
@php
    $p0 = $rows[0] ?? [];
    $mulai0 = $p0['tanggal_mulai'] ?? ''; $selesai0 = $p0['tanggal_selesai'] ?? '';
    $jenjang0 = $p0['jenjang'] ?? ''; $prodi0 = $p0['prodi'] ?? ''; $semester0 = $p0['semester'] ?? '';
@endphp
<div class="pr-blok">
    <div class="pr-head">
        <span class="pr-no">Periode</span>
        <div class="pr-tgl">
            <input type="date" class="form-control pr-mulai" value="{{ $mulai0 }}" aria-label="Tanggal mulai periode">
            <span class="pr-sd">s/d</span>
            <input type="date" class="form-control pr-selesai" value="{{ $selesai0 }}" aria-label="Tanggal selesai periode">
        </div>
        <button type="button" class="pr-del" title="Hapus periode ini"><i class="bi bi-trash3"></i></button>
    </div>
    <details class="pr-prodi" {{ ($jenjang0 || $prodi0 || $semester0) ? 'open' : '' }}>
        <summary><i class="bi bi-mortarboard me-1"></i>Prodi / semester <span class="text-muted fw-normal">(opsional)</span></summary>
        <div class="row g-2 mt-1">
            <div class="col-md-3">
                <select class="form-select pr-jenjang" aria-label="Jenjang">
                    <option value="">Jenjang —</option>
                    @foreach($jenjangList as $j)<option value="{{ $j }}" {{ $jenjang0 === $j ? 'selected' : '' }}>{{ $j }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6">
                <select class="form-select pr-prodiv" aria-label="Program studi">
                    <option value="">— Pilih prodi —</option>
                    @foreach($listProdi as $gp => $items)
                        <optgroup label="{{ $gp }}">
                            @foreach($items as $p)<option value="{{ $p }}" {{ $prodi0 === $p ? 'selected' : '' }}>{{ $p }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" class="form-control pr-semester" value="{{ $semester0 }}" placeholder="Semester, mis. 5" aria-label="Semester">
            </div>
        </div>
    </details>
    <div class="pr-rooms">
        @foreach($rows as $ro)
            @include('instansi._rincian_row', ['ri' => $ro['__i'], 'ro' => $ro])
        @endforeach
    </div>
    <button type="button" class="btn-add btn-sm pr-addroom"><i class="bi bi-plus-lg me-1"></i>Tambah ruangan</button>
</div>
