{{-- Satu ruangan di dalam satu periode rincian. $ri = indeks (atau __I__ untuk templat JS), $ro = nilai lama.
     Tanggal & prodi diambil dari kotak periode di atasnya (disalin ke input tersembunyi saat berubah),
     sehingga yang dikirim ke server tetap satu baris rincian = satu ruangan pada satu periode. --}}
<div class="rc-row" data-i="{{ $ri }}">
    <input type="hidden" name="rincian[{{ $ri }}][tanggal_mulai]" class="rc-mulai" value="{{ $ro['tanggal_mulai'] ?? '' }}">
    <input type="hidden" name="rincian[{{ $ri }}][tanggal_selesai]" class="rc-selesai" value="{{ $ro['tanggal_selesai'] ?? '' }}">
    <input type="hidden" name="rincian[{{ $ri }}][jenjang]" class="rc-jenjang" value="{{ $ro['jenjang'] ?? '' }}">
    <input type="hidden" name="rincian[{{ $ri }}][prodi]" class="rc-prodi" value="{{ $ro['prodi'] ?? '' }}">
    <input type="hidden" name="rincian[{{ $ri }}][semester]" class="rc-semester" value="{{ $ro['semester'] ?? '' }}">
    <span class="rc-no">#</span>
    <select name="rincian[{{ $ri }}][ruangan_id]" class="form-select rc-ruangan" required aria-label="Ruangan">
        <option value="">— Pilih ruangan —</option>
        @foreach($ruangans as $r)<option value="{{ $r->id }}" {{ (string) ($ro['ruangan_id'] ?? '') === (string) $r->id ? 'selected' : '' }}>{{ $r->nm_ruangan }} · kap. {{ (int) $r->kuota_ruangan }}</option>@endforeach
    </select>
    <input type="text" name="rincian[{{ $ri }}][stase]" class="form-control rc-stase" maxlength="100" list="daftarStaseBooking" value="{{ $ro['stase'] ?? '' }}" placeholder="Stase (opsional)" aria-label="Stase (opsional)" title="Stase, mis. KMB / Gadar / Manajemen. Kosongkan bila tanpa stase.">
    <div class="rc-jml">
        <input type="number" name="rincian[{{ $ri }}][jumlah_peserta]" class="form-control rc-jumlah" min="1" value="{{ $ro['jumlah_peserta'] ?? 1 }}" required aria-label="Jumlah orang">
        <span>orang</span>
    </div>
    <button type="button" class="rc-del" title="Hapus ruangan ini"><i class="bi bi-x-lg"></i></button>
    <span class="rc-badge"></span>
</div>
