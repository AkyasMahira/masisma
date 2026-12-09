{{-- ID card peserta magang. Butuh: $mahasiswa, $instansiName. Gaya: mahasiswa._id_card_style --}}
<div id="captureArea" class="d-inline-block">
@php
    // Bersihkan nama prodi dan jadikan huruf kapital semua agar mudah dicek
    $prodiMhs = strtoupper(trim($mahasiswa->prodi));
    $instansi = $instansiName ?? $mahasiswa->univ_asal ?? 'Instansi Tidak Diketahui';

    // 1. KATA KUNCI PENENTU KATEGORI
    // Tambahkan kata kunci jurusan kesehatan di sini jika ada yang kurang
    $kesehatanKeywords = ['KEPERAWATAN', 'FARMASI', 'KEBIDANAN', 'GIZI', 'KESEHATAN', 'MEDIK', 'RADIOLOGI', 'FISIOTERAPI', 'ANALIS', 'TLM', 'ARS', 'ELEKTROMEDIK', 'DOKTER', 'KEDOKTERAN', 'PSIKOLOGI'];
    $profesiKeywords = ['PROFESI', 'PPDS', 'KOAS', 'NERS', 'APOTEKER'];

    // 2. DETEKSI STATUS
    $isProfesi = \Illuminate\Support\Str::contains($prodiMhs, $profesiKeywords);
    $isKesehatan = \Illuminate\Support\Str::contains($prodiMhs, $kesehatanKeywords);
    // Cek apakah ada kata "SMK" di nama prodinya
    $isSMK = \Illuminate\Support\Str::startsWith($prodiMhs, 'SMK') || \Illuminate\Support\Str::contains($prodiMhs, 'SMK ');

    // 3. TERAPKAN ATURAN SESUAI KETENTUAN RSUD SLG
    $themeClass = '';
    $tingkatSupervisi = '';

    if ($isProfesi) {
        // ATURAN 1: Semua Profesi -> Merah (Bawaan), Moderat Tinggi
        $themeClass = ''; 
        $tingkatSupervisi = 'Moderat Tinggi';
    } elseif ($isKesehatan) {
        // ATURAN 2: Semua Kesehatan (termasuk SMK) KECUALI Profesi -> Hitam, Tinggi
        $themeClass = 'theme-black';
        $tingkatSupervisi = 'Tinggi';
    } else {
        // JIKA BUKAN KESEHATAN SAMA SEKALI
        if ($isSMK) {
            // ATURAN 3: SMK Non-Kesehatan -> Kuning, Moderat
            $themeClass = 'theme-yellow'; 
            $tingkatSupervisi = 'Moderat';
        } else {
            // ATURAN 4: S2, S1, D4, D3 Non-Kesehatan -> Hijau, Rendah
            $themeClass = 'theme-green';
            $tingkatSupervisi = 'Rendah';
        }
    }
@endphp
    <div class="id-card-wrapper {{ $themeClass }}">
        
        {{-- Pattern --}}
        <div class="card-bg-decoration"></div>

        {{-- BACKGROUND LOGOS (KIRI & KANAN) --}}
        <img src="{{ asset('icon.png') }}" class="card-big-bg-logo bg-left" alt="bg-icon">
        <img src="{{ asset('logors.png') }}" class="card-big-bg-logo bg-right" alt="bg-rs">

        {{-- Header --}}
        <div class="card-header-shape">
            <div class="card-title-text">
                <h6>Kartu Tanda</h6>
                <h4>Peserta Magang Rsud Simpang Lima Gumul</h4>
            </div>
        </div>

        {{-- Photo --}}
        <div class="card-photo-container">
            @if($mahasiswa->foto_path)
                <img src="{{ asset($mahasiswa->foto_path) }}" class="card-photo" alt="Foto">
            @else
                <div class="card-photo d-flex align-items-center justify-content-center text-secondary">
                    <i class="bi bi-person-fill display-4"></i>
                </div>
            @endif
        </div>

        {{-- Content --}}
        <div class="card-content">
            <div class="card-name">{{ $mahasiswa->nm_mahasiswa }}</div>
            <div class="card-role">MAGANG / INTERNSHIP</div>

            <div class="detail-box">
                <div class="detail-row">
                    <span class="detail-label">INSTANSI</span>
                    <span class="detail-val">{{ Str::limit($instansiName, 20) }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">PRODI</span>
                <span class="detail-val">{{ Str::words($mahasiswa->prodi, 3, '...') }}</span>
                </div>
                
                {{-- LOGIKA SUPERVISI --}}
                                                   {{-- LOGIKA SUPERVISI (Hilang jika Non-Kesehatan) --}}
                                   <div class="detail-row">
    <span class="detail-label">SUPERVISI</span>
    <span class="detail-val text-primary">{{ $tingkatSupervisi }}</span>
</div>

                
                <div class="detail-row">
                    <span class="detail-label">BERLAKU S/D</span>
                    <span class="detail-val text-danger">{{ \Carbon\Carbon::parse($mahasiswa->tanggal_berakhir)->format('d/m/Y') }}</span>
                </div>
            </div>
        </div>

        {{-- QR Code --}}
        <div class="card-qr-section text-center">
            <div class="card-qr">
                <img src="https://quickchart.io/qr?text={{ urlencode(route('absensi.card', $mahasiswa->share_token)) }}&size=150" alt="QR" crossorigin="anonymous">
            </div>
            <span class="qr-text">SCAN ME</span>
        </div>

        {{-- Footer --}}
        <div class="card-footer-shape"></div>
    </div>
</div>
