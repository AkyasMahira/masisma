{{-- Pilih ruangan per periode untuk peserta booking rotasi. Butuh: $periode, $pilih (array id rincian lama / old input), $idPrefix --}}
@php $pilihStr = array_map('strval', (array) $pilih); @endphp
@foreach($periode as $pi => $pr)
    <div class="mb-2">
        <label class="small fw-semibold d-block mb-1" for="{{ $idPrefix }}-rot-{{ $pi }}">Periode {{ $pi + 1 }} · {{ $pr['label'] }}</label>
        <select name="rotasi[{{ $pr['kunci'] }}]" class="form-select form-select-sm" id="{{ $idPrefix }}-rot-{{ $pi }}">
            <option value="">— tidak di RS —</option>
            @foreach($pr['pilihan'] as $o)
                @php $sisa = $o['kuota'] - $o['terisi']; $dipilih = in_array((string) $o['id'], $pilihStr, true) || (string) ($pilih[$pr['kunci']] ?? '') === (string) $o['id']; @endphp
                <option value="{{ $o['id'] }}" {{ $dipilih ? 'selected' : '' }}>{{ $o['ruangan'] }} — sisa {{ max(0, $sisa) }}/{{ $o['kuota'] }}{{ $o['status'] === 'pending' ? ' (menunggu ACC)' : '' }}</option>
            @endforeach
        </select>
    </div>
@endforeach
