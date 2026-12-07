{{-- Satu baris rincian booking. $ri = indeks (atau __I__ untuk templat JS), $ro = nilai lama --}}
<div class="rc-row" data-i="{{ $ri }}">
    <div class="rc-top">
        <span class="rc-no">Rincian</span>
        <span class="rc-badge"></span>
        <button type="button" class="rc-del" title="Hapus rincian"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="row g-2">
        <div class="col-md-3">
            <label class="form-label">Jenjang</label>
            <select name="rincian[{{ $ri }}][jenjang]" class="form-select rc-jenjang">
                <option value="">—</option>
                @foreach($jenjangList as $j)<option value="{{ $j }}" {{ ($ro['jenjang'] ?? '') === $j ? 'selected' : '' }}>{{ $j }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Program Studi</label>
            <select name="rincian[{{ $ri }}][prodi]" class="form-select rc-prodi">
                <option value="">— Pilih prodi —</option>
                @foreach($listProdi as $gp => $items)
                    <optgroup label="{{ $gp }}">
                        @foreach($items as $p)<option value="{{ $p }}" {{ ($ro['prodi'] ?? '') === $p ? 'selected' : '' }}>{{ $p }}</option>@endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Semester</label>
            <input type="text" name="rincian[{{ $ri }}][semester]" class="form-control" value="{{ $ro['semester'] ?? '' }}" placeholder="mis. 5">
        </div>
        <div class="col-md-2">
            <label class="form-label">Jumlah <span class="text-danger">*</span></label>
            <input type="number" name="rincian[{{ $ri }}][jumlah_peserta]" class="form-control rc-jumlah" min="1" value="{{ $ro['jumlah_peserta'] ?? 1 }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Mulai <span class="text-danger">*</span></label>
            <input type="date" name="rincian[{{ $ri }}][tanggal_mulai]" class="form-control rc-mulai" value="{{ $ro['tanggal_mulai'] ?? '' }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Selesai <span class="text-danger">*</span></label>
            <input type="date" name="rincian[{{ $ri }}][tanggal_selesai]" class="form-control rc-selesai" value="{{ $ro['tanggal_selesai'] ?? '' }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Ruangan minggu pertama <span class="text-danger">*</span></label>
            <select name="rincian[{{ $ri }}][ruangan_id]" class="form-select rc-ruangan" required>
                <option value="">— Pilih ruangan —</option>
                @foreach($ruangans as $r)<option value="{{ $r->id }}" {{ (string) ($ro['ruangan_id'] ?? '') === (string) $r->id ? 'selected' : '' }}>{{ $r->nm_ruangan }} · kap. {{ (int) $r->kuota_ruangan }}</option>@endforeach
            </select>
        </div>
    </div>
</div>
