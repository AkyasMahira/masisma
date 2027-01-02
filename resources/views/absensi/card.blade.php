<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sindikat - {{ $mahasiswa->nm_mahasiswa }}</title>
    
    {{-- Fonts & Libraries --}}
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/cdn/unpkg.com/leaflet@1.9.4/dist/leaflet.css') }}"/>
    <script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/sweetalert2@11/index.js') }}"></script>

    <style>
        :root {
            --primary: #7c1316;
            --bg-body: #F3F4F6;
            --surface: #FFFFFF;
            --text-main: #1F2937;
            --text-sub: #6B7280;
            --success: #10B981;
            --danger: #EF4444;
            --shadow-card: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        
        body {
            font-family: 'DM Sans', sans-serif;
            background-color: #e5e5e5;
            margin: 0; padding: 0;
            display: flex; justify-content: center;
            height: 100vh;
            overflow: hidden;
        }

        .mobile-frame {
            width: 100%; max-width: 480px;
            background: var(--bg-body);
            height: 100%;
            display: flex; flex-direction: column;
            position: relative;
            box-shadow: 0 0 50px rgba(0,0,0,0.1);
        }

        /* ========================================= */
        /* 1. BAGIAN ATAS (STICKY / DIAM)            */
        /* ========================================= */
        .pinned-section {
            flex-shrink: 0;
            background: var(--bg-body);
            z-index: 20;
            max-height: 75vh; 
            overflow-y: auto;
            scrollbar-width: none;
        }
        .pinned-section::-webkit-scrollbar { display: none; }

        .top-bar {
            padding: 15px 20px;
            display: flex; justify-content: space-between; align-items: center;
            background: var(--bg-body);
        }
        .btn-icon {
            width: 38px; height: 38px; border-radius: 12px;
            background: white; border: 1px solid #e5e7eb;
            color: var(--text-main); font-size: 1.1rem;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none; box-shadow: 0 2px 5px rgba(0,0,0,0.03);
        }

        /* --- Sapaan & Animasi Awan --- */
        .greeting-wrapper {
            padding: 5px 20px 15px;
            position: relative;
            overflow: hidden;
        }
        .greeting-text {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
            position: relative;
            z-index: 2;
        }
        .greeting-sub {
            font-size: 0.85rem;
            color: var(--text-sub);
            position: relative;
            z-index: 2;
        }
        
        .cloud-anim {
            position: absolute;
            color: rgba(142, 22, 22, 0.08); /* Awan sewarna merah primary, tapi sangat transparan */
            z-index: 1;
            animation: floatCloud linear infinite;
        }
        .c1 { font-size: 2.5rem; top: -5px; left: -50px; animation-duration: 22s; animation-delay: 0s; }
        .c2 { font-size: 1.8rem; top: 15px; left: -100px; animation-duration: 28s; animation-delay: 5s; }
        .c3 { font-size: 3rem; top: -10px; left: -80px; animation-duration: 25s; animation-delay: 12s; }

        @keyframes floatCloud {
            0% { transform: translateX(0); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateX(500px); opacity: 0; }
        }

        /* ID Card */
        .card-container { padding: 5px 20px 20px; }
        .digital-id {
            background: linear-gradient(135deg, var(--primary), #5a0b0e);
            border-radius: 24px; padding: 20px; color: white;
            position: relative; overflow: hidden; box-shadow: var(--shadow-card);
        }
        .digital-id::before {
            content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
            pointer-events: none;
        }
        .id-header { display: flex; justify-content: space-between; margin-bottom: 15px; position: relative; z-index: 2; }
        .chip {
            background: rgba(255,255,255,0.2); backdrop-filter: blur(4px);
            padding: 5px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 500;
            display: flex; align-items: center; gap: 5px;
        }
        .id-body { display: flex; gap: 12px; align-items: center; position: relative; z-index: 2; }
        .avatar {
            width: 56px; height: 56px; border-radius: 16px;
            background: white; border: 2px solid rgba(255,255,255,0.3); object-fit: cover;
        }
        .info h2 { font-size: 1.1rem; font-weight: 700; margin: 0 0 2px; }
        .info p { font-size: 0.8rem; margin: 0; opacity: 0.9; }
        
        .id-footer {
            margin-top: 15px; padding-top: 12px; border-top: 1px solid rgba(255,255,255,0.15);
            display: flex; justify-content: space-between; position: relative; z-index: 2;
        }
        .stat-item label { display: block; font-size: 0.65rem; text-transform: uppercase; opacity: 0.7; margin-bottom: 2px; }
        .stat-item span { font-weight: 700; font-size: 0.9rem; }

        /* Action Area (Map & Button) */
        .action-area { padding: 0 20px 20px; }
        .map-card {
            height: 140px; border-radius: 18px; overflow: hidden;
            position: relative; margin-bottom: 12px;
            border: 2px solid #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .gps-status {
            position: absolute; bottom: 10px; left: 10px; z-index: 400;
            background: rgba(255,255,255,0.95); padding: 5px 10px;
            border-radius: 10px; font-size: 0.7rem; font-weight: 700;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 5px;
        }
        .gps-help {
            display: none; background: #FFFBEB; border: 1px solid #FDE68A; color: #78350F;
            border-radius: 14px; padding: 12px 14px; font-size: .78rem; line-height: 1.45; margin-bottom: 12px;
        }
        .gps-help.show { display: block; }
        .gps-help b.judul { display: block; font-size: .85rem; margin-bottom: 4px; color: #92400E; }
        .gps-help ol { margin: 4px 0 8px; padding-left: 18px; }
        .gps-help .btn-coba {
            width: 100%; border: none; border-radius: 10px; padding: 8px; font-weight: 700; font-size: .8rem;
            background: #F59E0B; color: #fff;
        }
        .btn-swipe {
            width: 100%; border: none; padding: 16px; border-radius: 18px;
            font-size: 1rem; font-weight: 700; color: white; cursor: pointer;
            display: flex; justify-content: center; align-items: center; gap: 8px;
            box-shadow: 0 8px 20px -5px rgba(0,0,0,0.2); transition: 0.2s;
        }
        .btn-swipe:active { transform: scale(0.97); }
        .btn-swipe:disabled { opacity: 0.6; filter: grayscale(1); cursor: not-allowed; }
        .grad-green { background: linear-gradient(135deg, #059669, #10B981); }
        .grad-red { background: linear-gradient(135deg, #B91C1C, #EF4444); }

        /* Alert Box */
        .alert-box {
            margin: 0 20px 15px; padding: 12px; border-radius: 12px; font-size: 0.8rem;
            display: flex; align-items: center; gap: 10px;
        }
        .alert-red { background: #FEF2F2; border: 1px solid #FECACA; color: #a3191d; }
        .alert-yellow { background: #FFFBEB; border: 1px solid #FCD34D; color: #92400E; }

        /* ========================================= */
        /* 2. BAGIAN BAWAH (SCROLLABLE)              */
        /* ========================================= */
        .scrollable-section {
            flex-grow: 1;
            overflow-y: auto;
            background: white;
            border-top-left-radius: 28px;
            border-top-right-radius: 28px;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.03);
            padding: 25px 20px 100px;
            position: relative;
            margin-top: -10px; 
            z-index: 10;
        }

        .section-title { font-size: 0.9rem; font-weight: 700; color: var(--text-main); margin-bottom: 15px; }
        
        .h-item {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 0; border-bottom: 1px solid #F3F4F6;
        }
        .h-item:last-child { border-bottom: none; }
        .h-icon {
            width: 38px; height: 38px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;
        }
        .bg-in { background: #DCFCE7; color: #166534; }
        .bg-out { background: #FEE2E2; color: #a3191d; }
        .h-title { font-weight: 700; font-size: 0.9rem; }
        .h-sub { font-size: 0.75rem; color: var(--text-sub); }
        .h-time { font-weight: 700; font-size: 0.85rem; color: var(--text-main); }
        .h-info { flex: 1; min-width: 0; }
        .pp-info { background: #fff; border: 1px solid #f3e1e2; border-radius: 14px; padding: 12px 14px; font-size: .8rem; color: #374151; }
        .pp-info ul { padding-left: 18px; margin: 6px 0; }
        .pp-info li { margin-bottom: 3px; }
        .pp-salin { display: block; width: 100%; margin-top: 8px; border: 1px dashed #c9a2a4; background: #fff7f7; color: #7c1316; border-radius: 10px; padding: 8px; font-weight: 600; font-size: .8rem; }
        .pp-catatan { font-size: .72rem; color: var(--text-sub); text-align: center; }
        .h-klik { cursor: pointer; border-radius: 12px; transition: background .15s; }
        .h-klik:active, .h-klik:hover { background: #fdf4f4; }
        .h-klik .h-time::after { content: "\F285"; font-family: bootstrap-icons; font-weight: 400; color: #c9b5b5; margin-left: 6px; font-size: .75rem; }
        .sf-overlay { position: fixed; inset: 0; z-index: 3000; background: rgba(17,17,17,.82); display: flex; align-items: center; justify-content: center; padding: 20px; }
        .sf-overlay[hidden] { display: none; }
        .sf-box { background: #fff; border-radius: 20px; overflow: hidden; width: 100%; max-width: 360px; box-shadow: 0 20px 50px rgba(0,0,0,.4); }
        .sf-box img { width: 100%; aspect-ratio: 3/4; object-fit: cover; display: block; background: #f3f4f6; }
        .sf-cap { padding: 12px 16px 14px; }
        .sf-cap b { display: block; font-size: .95rem; }
        .sf-cap small { color: var(--text-sub); font-size: .78rem; }
        .sf-st { display: inline-block; margin-top: 6px; font-size: .72rem; font-weight: 700; padding: 3px 10px; border-radius: 999px; }
        .sf-st.ok { background: #dcfce7; color: #15803d; } .sf-st.warn { background: #fef3c7; color: #b45309; }
        .sf-tutup { position: absolute; top: 16px; right: 16px; width: 40px; height: 40px; border-radius: 50%; border: 0; background: rgba(255,255,255,.9); font-size: 1.2rem; }
        .h-selfie { width: 38px; height: 38px; flex-shrink: 0; border-radius: 12px; overflow: hidden; border: 2px solid #22c55e; display: block; }
        .h-selfie.warn { border-color: #f59e0b; }
        .h-selfie img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .h-wajah { font-size: .7rem; font-weight: 600; margin-top: 2px; }
        .h-wajah.ok { color: #15803d; } .h-wajah.warn { color: #b45309; } .h-wajah.off { color: #9ca3af; }
        .wj-saya { display: flex; gap: 12px; align-items: center; background: #fff7f7; border: 1px solid #f6e3e4; border-radius: 16px; padding: 12px; margin-bottom: 16px; }
        .wj-ref { width: 58px; height: 58px; border-radius: 50%; object-fit: cover; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(124,19,22,.15); flex-shrink: 0; }
        .wj-info { min-width: 0; }
        .wj-judul { font-weight: 700; font-size: .88rem; color: #7c1316; }
        .wj-sub { font-size: .72rem; color: var(--text-sub); }
        .wj-chip { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
        .wj-chip span { font-size: .66rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
        .wj-chip .ok { background: #dcfce7; color: #15803d; } .wj-chip .warn { background: #fef3c7; color: #b45309; } .wj-chip .off { background: #f3f4f6; color: #6b7280; }
        .wj-jml { font-size: .7rem; font-weight: 600; color: var(--text-sub); margin-left: 6px; }

        /* Bottom Nav */
        .bottom-nav {
            position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%);
            background: rgba(255,255,255,0.9); backdrop-filter: blur(10px);
            padding: 12px 25px; border-radius: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            display: flex; gap: 35px; align-items: center; z-index: 100;
            border: 1px solid rgba(0,0,0,0.05);
        }
        .nav-item { font-size: 1.4rem; color: #9CA3AF; transition: 0.2s; }
        .nav-item.active { color: var(--primary); transform: translateY(-2px); }

        /* Loading Overlay */
        .loader {
            position: absolute; inset: 0; background: var(--bg-body); z-index: 200;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/sindikat.css') }}?v={{ @filemtime(public_path('css/sindikat.css')) }}">
</head>
<body>

<div class="mobile-frame">
    
    {{-- A. BAGIAN STICKY (HEADER + ID + ABSEN) --}}
    <div class="pinned-section">
        
        {{-- Header --}}
        <div class="top-bar">
            <a href="#" onclick="history.back()" class="btn-icon">
                <i class="bi bi-chevron-left"></i>
            </a>
            <div style="font-weight: 700; color: var(--primary);">Absensi {{ ucfirst($mahasiswa->status) }}</div>
            <a href="#" onclick="location.reload()" class="btn-icon">
                <i class="bi bi-arrow-clockwise"></i>
            </a>
        </div>

        {{-- Sapaan Dinamis & Awan Animasi --}}
        <div class="greeting-wrapper">
            <i class="bi bi-cloud-fill cloud-anim c1"></i>
            <i class="bi bi-clouds-fill cloud-anim c2"></i>
            <i class="bi bi-cloud-fill cloud-anim c3"></i>
            
            <h1 class="greeting-text" id="greeting-msg">Halo,</h1>
            <div class="greeting-sub">Sudah siap bertugas hari ini?</div>
        </div>

        {{-- ID Card --}}
        <div class="card-container">
            <div class="digital-id">
                <div class="id-header">
                    <div class="chip">
                        <i class="bi bi-activity"></i> {{ ucfirst($mahasiswa->status) }}
                    </div>
                    <div class="chip">
                        <i class="bi bi-building"></i> {{ $ruangan ? $ruangan->nm_ruangan : '-' }}
                    </div>
                </div>
                <div class="id-body">
                    <img src="{{ $mahasiswa->foto_path ? asset($mahasiswa->foto_path) : 'https://ui-avatars.com/api/?name='.urlencode($mahasiswa->nm_mahasiswa).'&background=fff&color=7c1316' }}" class="avatar">
                    <div class="info">
                        <h2>{{ \Illuminate\Support\Str::limit($mahasiswa->nm_mahasiswa, 18) }}</h2>
                        <p>{{ $mahasiswa->univ_asal }}</p>
                    </div>
                </div>
                <div class="id-footer">
                    <div class="stat-item">
                        <label>Jadwal</label>
                        <span>{{ $scheduleInfo }}</span>
                    </div>
                    <div class="stat-item" style="text-align: right;">
                        <label>Status</label>
                        <span>{{ $absenHariIni && $absenHariIni->type == 'masuk' ? 'Sedang Kerja' : 'Belum Masuk' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Error / Info Device --}}
        @if($error_state)
            <div class="alert-box alert-red">
                <i class="bi bi-shield-exclamation fs-5"></i>
                <div><strong>Akses Dibatasi</strong><br>{{ $error_state }}</div>
            </div>
        @endif

        {{-- Action UI (Dynamic) --}}
        <div class="action-area">
            
            {{-- 1. Register Device --}}
            <div id="device-register-ui" class="alert-box alert-yellow" style="display: none; flex-direction:column; text-align:center;">
                <i class="bi bi-phone-vibrate fs-1 text-warning"></i>
                <div>
                    <strong>Device Belum Terdaftar</strong><br>
                    Kunci akun Anda di perangkat ini agar aman.
                </div>
                <button onclick="registerCurrentDevice()" style="background:#F59E0B; border:none; color:white; padding:8px 20px; border-radius:8px; width:100%; font-weight:700;">Kunci Perangkat</button>
            </div>

            {{-- 2. Device Mismatch --}}
            <div id="device-mismatch-ui" style="display: none; flex-direction: column; gap: 10px;">
                <div class="alert-box alert-red" style="margin:0;">
                    <i class="bi bi-shield-x fs-1"></i>
                    <div><strong>Perangkat / Browser Berbeda</strong><br>Akun ini terkunci di HP atau browser lain.</div>
                </div>
                <div class="pp-info">
                    <b>Penyebab paling sering:</b>
                    <ul>
                        <li>Link dibuka dari aplikasi lain (WhatsApp, Google, Instagram) — browser di dalam aplikasi dianggap HP lain.</li>
                        <li>Memakai browser berbeda dari saat pertama daftar (mis. dulu Chrome, sekarang Safari).</li>
                        <li>Mode penyamaran/incognito, atau data browser dihapus.</li>
                    </ul>
                    Coba buka link ini di browser yang dulu dipakai.
                    <button type="button" class="pp-salin" onclick="navigator.clipboard && navigator.clipboard.writeText(location.href).then(() => Swal.fire({icon:'success', title:'Link disalin', text:'Tempel di address bar Chrome/Safari.', confirmButtonColor:'#7c1316'}))"><i class="bi bi-link-45deg"></i> Salin link kartu absen</button>
                </div>
                @if($wajahAktif && $wajahTerdaftar)
                    <button type="button" id="btn-pindah-perangkat" class="wd-btn"><i class="bi bi-person-bounding-box"></i> Pakai browser ini (verifikasi wajah)</button>
                    <div class="pp-catatan">Wajahmu dicocokkan dengan wajah terdaftar, lalu kunci akun dipindah ke browser ini. Maksimal 1 kali per 24 jam.</div>
                @else
                    <div class="pp-catatan">Bila HP memang ganti, hubungi admin Diklat untuk reset perangkat.</div>
                @endif
            </div>

            {{-- 2b. Daftar Wajah (absen wajah aktif & belum punya template) --}}
            @if($wajahAktif && !$wajahTerdaftar)
            <div id="wajah-daftar-ui" class="wd-card" style="display:none;">
                <div class="wd-head">
                    <div class="wd-ikon"><i class="bi bi-person-bounding-box"></i></div>
                    <div>
                        <div class="wd-judul">Daftarkan Wajah Dulu</div>
                        <div class="wd-sub">Wajib sekali sebelum bisa absen (±10 detik). Ganti wajah lewat admin Diklat.</div>
                    </div>
                </div>
                @if(!$wajahWajib && $wajahWajibMulai)
                    <div class="wd-info"><i class="bi bi-calendar-check"></i> Mulai <b>{{ \Carbon\Carbon::parse($wajahWajibMulai)->translatedFormat('d F Y') }}</b> absen wajib memakai selfie.</div>
                @endif
                <div class="wd-langkah">
                    <div><span>1</span><i class="bi bi-brightness-high"></i>Tempat terang, tanpa masker</div>
                    <div><span>2</span><i class="bi bi-person"></i>Lihat lurus ke kamera</div>
                    <div><span>3</span><i class="bi bi-arrow-left-right"></i>Toleh sesuai petunjuk</div>
                </div>
                <label class="wd-setuju">
                    <input type="checkbox" id="wajah-setuju">
                    <span>Saya setuju foto wajah saya disimpan dan diproses oleh RSUD SLG hanya untuk verifikasi absensi selama masa magang, dan dihapus setelah tidak diperlukan.</span>
                </label>
                <button type="button" id="btn-daftar-wajah" class="wd-btn" disabled>
                    <i class="bi bi-camera-fill"></i> Daftarkan Wajah
                </button>
            </div>
            @endif

            {{-- 3. Attendance Ready --}}
            <div id="attendance-ui" style="display: none;">
                @if(!$dispensasiAktif) 
                    
                    {{-- Map --}}
                    <div class="map-card">
                        <div id="location-map" style="width: 100%; height: 100%;"></div>
                        <div class="gps-status" id="gps-status-text">
                            <span class="spinner-border spinner-border-sm text-secondary" style="width:10px;height:10px;"></span>
                            <span style="margin-left:5px;">Cari GPS...</span>
                        </div>
                    </div>

                    {{-- Panduan bila GPS tidak akurat (mis. "Lokasi presisi" mati -> akurasi ±2 km) --}}
                    <div class="gps-help" id="gps-help">
                        <b class="judul"><i class="bi bi-exclamation-triangle-fill me-1"></i><span id="gps-help-judul">Lokasi HP belum akurat</span></b>
                        <span id="gps-help-acc"></span> Absen butuh akurasi di bawah 200 m.
                        <ol id="gps-help-android">
                            <li>Nyalakan <b>Lokasi/GPS</b> HP (tarik panel atas, ikon Lokasi).</li>
                            <li>Buka <b>Setelan → Lokasi</b>, aktifkan <b>Akurasi Lokasi Google / Lokasi presisi</b>.</li>
                            <li>Di browser: ketuk ikon gembok di samping alamat web → <b>Izin → Lokasi</b> → aktifkan <b>Gunakan lokasi presisi</b>.</li>
                            <li>Matikan mode hemat baterai, lalu keluar ke area terbuka/dekat jendela.</li>
                        </ol>
                        <ol id="gps-help-ios" style="display:none">
                            <li>Buka <b>Pengaturan → Privasi &amp; Keamanan → Layanan Lokasi</b>, pastikan <b>aktif</b>.</li>
                            <li>Pilih <b>Safari</b> (atau Chrome) → <b>Saat Menggunakan App</b>, lalu nyalakan <b>Lokasi Akurat</b>.</li>
                            <li>Matikan Mode Daya Rendah, lalu keluar ke area terbuka/dekat jendela.</li>
                        </ol>
                        <button type="button" class="btn-coba" id="gps-coba-lagi"><i class="bi bi-arrow-clockwise me-1"></i>Coba Lagi</button>
                    </div>

                    {{-- Form Absen --}}
                    <form id="absen-form" action="{{ route('absensi.toggle', $mahasiswa->share_token) }}" method="POST">
                        @csrf
                        <input type="hidden" name="lat" id="geo-lat">
                        <input type="hidden" name="lng" id="geo-lng">
                        <input type="hidden" name="acc" id="geo-acc">
                        <input type="hidden" name="device_id" id="input-device-id">
                        @if($wajahAktif)
                            <input type="hidden" name="wajah_depan" id="wajah-depan">
                            <input type="hidden" name="wajah_toleh" id="wajah-toleh">
                            @if($wajahWajib)
                                <div class="wd-pilih wd-pilih-wajib"><i class="bi bi-shield-check"></i><div><b>Absen dengan verifikasi wajah</b><small>Siapkan wajah: selfie lurus lalu menoleh.</small></div></div>
                            @else
                                <label class="wd-pilih" for="pakai-wajah">
                                    <i class="bi bi-person-bounding-box"></i>
                                    <div>
                                        <b>Pakai verifikasi wajah</b>
                                        <small>Boleh dimatikan sampai {{ \Carbon\Carbon::parse($wajahWajibMulai)->subDay()->translatedFormat('d M') }}. Mulai {{ \Carbon\Carbon::parse($wajahWajibMulai)->translatedFormat('d M') }} wajib.</small>
                                    </div>
                                    <span class="wd-saklar"><input type="checkbox" id="pakai-wajah" checked><span></span></span>
                                </label>
                            @endif
                        @endif

                        @php 
                            $btnState = ($absenHariIni && $absenHariIni->type === 'masuk') ? 'keluar' : 'masuk'; 
                        @endphp

                        @if($btnState == 'masuk' && !empty($dispenPending))
                            <div style="background:#FFFBEB; border:1px solid #FDE68A; color:#92400E; border-radius:12px; padding:10px 12px; font-size:.8rem; margin-bottom:10px;">
                                @if(!empty($dispenDisetujui))
                                    <i class="bi bi-check2-circle"></i> Dispensasi terlambat hari ini <b>sudah disetujui</b>. Tekan tombol untuk mencatat absen masuk; absen pulang setelah jam shift selesai.
                                @else
                                    <i class="bi bi-hourglass-split"></i> Dispensasi terlambat hari ini <b>menunggu ACC</b>. Anda tetap bisa absen pulang setelah jam shift selesai.
                                @endif
                            </div>
                            <button type="submit" class="btn-swipe grad-red" id="btn-submit" disabled>
                                <i class="bi bi-box-arrow-right fs-4"></i> Checkout Pulang
                            </button>
                        @elseif($btnState == 'keluar')
                            <button type="submit" class="btn-swipe grad-red" id="btn-submit" disabled>
                                <i class="bi bi-box-arrow-right fs-4"></i> Checkout Pulang
                            </button>
                        @else
                            <button type="submit" class="btn-swipe grad-green" id="btn-submit" disabled>
                                <i class="bi bi-fingerprint fs-4"></i> Absen Masuk
                            </button>
                        @endif
                    </form>

                    {{-- Lupa absen pulang kini lewat: Dashboard Magang > Izin Baru > Dispensasi Lupa Pulang (perlu ACC Karu) --}}

                @else
                    {{-- Tampilan Jika Sedang Izin (Dispensasi) --}}
                    <div style="background: #FFF1F2; border:1px solid #FECACA; border-radius:16px; padding:20px; text-align:center;">
                        <i class="bi bi-calendar2-check fs-1 text-danger"></i>
                        <h4 style="margin:10px 0 5px; color:#a3191d;">Sedang Izin</h4>
                        <p style="margin:0; font-size:0.85rem; color:#7F1D1D;">{{ $dispensasiAktif->keterangan }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- B. BAGIAN BAWAH (SCROLLABLE HISTORY) --}}
    <div class="scrollable-section">
        @php
            $bolehFoto = $bolehLihatFoto ?? false;
            $riwayatWajah = collect($riwayat)->filter(fn ($l) => $l->status_wajah !== null);
        @endphp
        @if($bolehFoto && !empty($wajahSaya))
            <div class="wj-saya">
                @if($wajahSaya->foto_path)
                    <img src="{{ route('absensi.foto_wajah_terdaftar', $wajahSaya) }}" alt="Wajah terdaftar" class="wj-ref">
                @endif
                <div class="wj-info">
                    <div class="wj-judul"><i class="bi bi-person-bounding-box"></i> Wajah terdaftar</div>
                    <div class="wj-sub">Didaftarkan {{ $wajahSaya->created_at->translatedFormat('d M Y H:i') }}</div>
                    <div class="wj-chip">
                        <span class="ok">{{ $riwayatWajah->where('status_wajah', 'cocok')->count() }} cocok</span>
                        @if($riwayatWajah->where('status_wajah', 'tidak_terverifikasi')->count())<span class="warn">{{ $riwayatWajah->where('status_wajah', 'tidak_terverifikasi')->count() }} belum terverifikasi</span>@endif
                        @if($riwayatWajah->where('status_wajah', 'tanpa_wajah')->count())<span class="off">{{ $riwayatWajah->where('status_wajah', 'tanpa_wajah')->count() }} tanpa selfie</span>@endif
                    </div>
                </div>
            </div>
        @endif

        <div class="section-title">Riwayat Aktivitas @if(count($riwayat))<span class="wj-jml">{{ count($riwayat) }} absen sejak awal</span>@endif</div>

        @forelse($riwayat as $log)
            @php
                $adaFoto = $bolehFoto && $log->foto_wajah;
                $jamLog = $log->type == 'masuk' ? ($log->jam_masuk ? \Carbon\Carbon::parse($log->jam_masuk)->format('H:i') : '-') : ($log->jam_keluar ? \Carbon\Carbon::parse($log->jam_keluar)->format('H:i') : '-');
            @endphp
            <div class="h-item {{ $adaFoto ? 'h-klik' : '' }}" @if($adaFoto) role="button" tabindex="0"
                 data-foto="{{ route('absensi.foto_wajah', $log) }}"
                 data-judul="{{ $log->type == 'masuk' ? 'Absen Masuk' : 'Absen Pulang' }} · {{ $jamLog }}"
                 data-tgl="{{ \Carbon\Carbon::parse($log->created_at)->translatedFormat('l, d F Y') }}"
                 data-status="{{ $log->status_wajah === 'cocok' ? 'ok' : 'warn' }}" @endif>
                @if($adaFoto)
                    <span class="h-selfie {{ $log->status_wajah === 'cocok' ? 'ok' : 'warn' }}">
                        <img src="{{ route('absensi.foto_wajah', $log) }}" alt="Selfie" loading="lazy">
                    </span>
                @else
                <div class="h-icon {{ $log->type == 'masuk' ? 'bg-in' : 'bg-out' }}">
                    <i class="bi {{ $log->type == 'masuk' ? 'bi-arrow-down-right' : 'bi-arrow-up-right' }}"></i>
                </div>
                @endif
                <div class="h-info">
                    <div class="h-title">{{ $log->type == 'masuk' ? 'Absen Masuk' : 'Absen Pulang' }}</div>
                    <div class="h-sub">{{ \Carbon\Carbon::parse($log->created_at)->translatedFormat('l, d F Y') }}</div>
                    @include('partials.label_dispen', ['a' => $log])
                    @if($log->status_wajah === 'cocok')
                        <div class="h-wajah ok"><i class="bi bi-person-check"></i> Wajah cocok</div>
                    @elseif($log->status_wajah === 'tidak_terverifikasi')
                        <div class="h-wajah warn"><i class="bi bi-exclamation-triangle"></i> Wajah belum terverifikasi</div>
                    @elseif($log->status_wajah === 'dikecualikan')
                        <div class="h-wajah off"><i class="bi bi-shield-slash"></i> Tanpa wajah (dikecualikan admin)</div>
                    @elseif($log->status_wajah === 'tanpa_wajah')
                        <div class="h-wajah off"><i class="bi bi-camera-video-off"></i> Tanpa selfie</div>
                    @endif
                </div>
                <div class="h-time">
                    {{ $log->type == 'masuk' ? 
                        ($log->jam_masuk ? \Carbon\Carbon::parse($log->jam_masuk)->format('H:i') : '-') : 
                        ($log->jam_keluar ? \Carbon\Carbon::parse($log->jam_keluar)->format('H:i') : '-') 
                    }}
                </div>
            </div>
        @empty
            <div style="text-align: center; padding: 30px; color: var(--text-sub); font-size: 0.85rem;">
                <i class="bi bi-clock-history fs-1"></i><br>Belum ada riwayat.
            </div>
        @endforelse
    </div>

    {{-- Pop-up selfie absen (klik baris riwayat) --}}
    <div id="sf-overlay" class="sf-overlay" hidden>
        <button type="button" class="sf-tutup" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        <div class="sf-box">
            <img id="sf-img" alt="Selfie absen">
            <div class="sf-cap"><b id="sf-judul"></b><small id="sf-tgl"></small><br><span id="sf-st" class="sf-st"></span></div>
        </div>
    </div>
    <script>
    (function () {
        var ov = document.getElementById('sf-overlay');
        if (!ov) return;
        function buka(el) {
            document.getElementById('sf-img').src = el.dataset.foto;
            document.getElementById('sf-judul').textContent = el.dataset.judul;
            document.getElementById('sf-tgl').textContent = el.dataset.tgl;
            var st = document.getElementById('sf-st');
            st.className = 'sf-st ' + el.dataset.status;
            st.textContent = el.dataset.status === 'ok' ? 'Wajah cocok' : 'Wajah belum terverifikasi';
            ov.hidden = false;
        }
        document.querySelectorAll('.h-klik').forEach(function (el) {
            el.addEventListener('click', function () { buka(el); });
            el.addEventListener('keydown', function (e) { if (e.key === 'Enter') buka(el); });
        });
        ov.addEventListener('click', function (e) { if (e.target === ov || e.target.closest('.sf-tutup')) ov.hidden = true; });
    })();
    </script>

    {{-- BOTTOM NAV --}}
    <div class="bottom-nav">
        <a href="#" onclick="history.back()" class="nav-item">
            <i class="bi bi-grid-fill"></i>
        </a>
        <a href="#" class="nav-item active">
            <i class="bi bi-qr-code-scan"></i>
        </a>
        <a href="#" onclick="location.reload()" class="nav-item">
            <i class="bi bi-arrow-repeat"></i>
        </a>
    </div>

    @if($wajahAktif)
    {{-- OVERLAY KAMERA WAJAH --}}
    <div id="kamera-wajah" class="kw-overlay" hidden>
        <div class="kw-box">
            <div class="kw-judul"><i class="bi bi-shield-lock"></i> <span id="kw-judul">Verifikasi Wajah</span></div>
            <div class="kw-bingkai-wrap">
                <div class="kw-panah kw-panah-kiri" id="kw-panah-kiri"><i class="bi bi-chevron-double-left"></i></div>
                <div class="kw-bingkai" id="kw-bingkai">
                    <video id="kw-video" playsinline muted autoplay></video>
                    <div class="kw-hitung" id="kw-hitung"></div>
                </div>
                <div class="kw-panah kw-panah-kanan" id="kw-panah-kanan"><i class="bi bi-chevron-double-right"></i></div>
            </div>
            <div class="kw-petunjuk" id="kw-petunjuk">Menyiapkan kamera...</div>
            <div class="kw-langkah"><span id="kw-l1"></span><span id="kw-l2"></span><span id="kw-l3"></span></div>
            <button type="button" class="kw-batal" id="kw-batal">Batal</button>
        </div>
        <canvas id="kw-kanvas" hidden></canvas>
    </div>
    <style>
        .kw-overlay { position: fixed; inset: 0; z-index: 3000; background: radial-gradient(circle at 50% 35%, #3a0b0d 0%, #14060a 70%); display: flex; align-items: center; justify-content: center; padding: 16px; }
        .kw-overlay[hidden] { display: none; }
        .kw-box { width: 100%; max-width: 380px; text-align: center; color: #fff; }
        .kw-judul { font-weight: 700; font-size: 1rem; margin-bottom: 18px; display: inline-flex; gap: 8px; align-items: center; background: rgba(255,255,255,.08); padding: 6px 16px; border-radius: 999px; }
        .kw-bingkai-wrap { display: flex; align-items: center; justify-content: center; gap: 6px; }
        .kw-bingkai { position: relative; width: 240px; height: 300px; flex: 0 0 240px; border-radius: 50% / 45%; overflow: hidden; border: 4px solid rgba(255,255,255,.85); transition: border-color .3s, box-shadow .3s; background: #000; box-shadow: 0 0 0 8px rgba(255,255,255,.06); }
        .kw-bingkai.kw-ok { border-color: #22c55e; box-shadow: 0 0 0 8px rgba(34,197,94,.18); }
        .kw-bingkai.kw-gerak { border-color: #f59e0b; box-shadow: 0 0 0 8px rgba(245,158,11,.2); }
        .kw-panah { width: 34px; font-size: 1.8rem; color: #fbbf24; opacity: 0; transition: opacity .3s; }
        .kw-panah.on { opacity: 1; }
        .kw-panah-kiri.on { animation: kwGeserKiri .8s ease-in-out infinite; }
        .kw-panah-kanan.on { animation: kwGeserKanan .8s ease-in-out infinite; }
        @keyframes kwGeserKiri { 50% { transform: translateX(-6px); } }
        @keyframes kwGeserKanan { 50% { transform: translateX(6px); } }
        .wd-card { display: flex; flex-direction: column; gap: 12px; background: #fff; border: 1px solid #f1dede; border-radius: 18px; padding: 18px; box-shadow: 0 8px 24px rgba(124,19,22,.08); color: #3b1a1b; }
        .wd-head { display: flex; gap: 12px; align-items: center; }
        .wd-ikon { width: 48px; height: 48px; flex: 0 0 48px; border-radius: 14px; background: linear-gradient(135deg, #7c1316, #b3262b); color: #fff; display: grid; place-items: center; font-size: 1.5rem; }
        .wd-judul { font-weight: 800; font-size: 1rem; color: #7c1316; }
        .wd-sub { font-size: .78rem; color: #8a6b6c; }
        .wd-info { font-size: .78rem; background: #FFF8EB; border: 1px solid #FCE3B0; color: #8a5a00; border-radius: 10px; padding: 8px 10px; }
        .wd-langkah { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
        .wd-langkah div { position: relative; background: #fbf5f5; border-radius: 12px; padding: 14px 6px 10px; font-size: .7rem; line-height: 1.25; text-align: center; color: #5c3a3b; }
        .wd-langkah i { display: block; font-size: 1.3rem; color: #7c1316; margin-bottom: 4px; }
        .wd-langkah span { position: absolute; top: -7px; left: 50%; transform: translateX(-50%); width: 18px; height: 18px; border-radius: 50%; background: #7c1316; color: #fff; font-size: .65rem; font-weight: 700; display: grid; place-items: center; }
        .wd-setuju { display: flex; gap: 8px; font-size: .72rem; align-items: flex-start; color: #6b5354; margin: 0; cursor: pointer; }
        .wd-setuju input { margin-top: 2px; accent-color: #7c1316; width: 16px; height: 16px; flex: 0 0 16px; }
        .wd-btn { background: linear-gradient(135deg, #7c1316, #a3191d); border: none; color: #fff; padding: 12px 20px; border-radius: 12px; width: 100%; font-weight: 700; display: flex; gap: 8px; align-items: center; justify-content: center; transition: opacity .2s; }
        .wd-btn:disabled { opacity: .45; }
        .wd-catatan { font-size: .68rem; color: #a08a8b; text-align: center; margin-top: -4px; }
        .wd-pilih { display: flex; gap: 10px; align-items: center; background: #fff; border: 1px solid #f1dede; border-radius: 14px; padding: 10px 12px; margin-bottom: 10px; cursor: pointer; text-align: left; }
        .wd-pilih > i { font-size: 1.4rem; color: #7c1316; }
        .wd-pilih div { flex: 1; min-width: 0; }
        .wd-pilih b { display: block; font-size: .82rem; color: #3b1a1b; }
        .wd-pilih small { display: block; font-size: .68rem; color: #8a6b6c; line-height: 1.3; }
        .wd-pilih-wajib { cursor: default; background: #f0fdf4; border-color: #bbf7d0; }
        .wd-pilih-wajib > i { color: #16a34a; }
        .wd-saklar { position: relative; width: 44px; height: 24px; flex: 0 0 44px; }
        .wd-saklar input { opacity: 0; width: 0; height: 0; position: absolute; }
        .wd-saklar span { position: absolute; inset: 0; background: #d6c9ca; border-radius: 999px; transition: background .2s; }
        .wd-saklar span::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: transform .2s; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
        .wd-saklar input:checked + span { background: #16a34a; }
        .wd-saklar input:checked + span::after { transform: translateX(20px); }
        .kw-bingkai video { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
        .kw-hitung { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 4rem; font-weight: 800; color: rgba(255, 255, 255, .85); text-shadow: 0 2px 12px rgba(0, 0, 0, .6); pointer-events: none; }
        .kw-petunjuk { margin: 16px 0 10px; font-size: 1rem; font-weight: 600; min-height: 48px; }
        .kw-petunjuk b { color: #fbbf24; font-size: 1.15rem; }
        .kw-langkah { display: flex; gap: 6px; justify-content: center; margin-bottom: 18px; }
        .kw-langkah span { width: 34px; height: 5px; border-radius: 3px; background: rgba(255, 255, 255, .25); }
        .kw-langkah span.on { background: #22c55e; }
        .kw-batal { background: transparent; color: #fff; border: 1px solid rgba(255, 255, 255, .5); padding: 8px 26px; border-radius: 999px; }
    </style>
    @endif

    {{-- LOADER OVERLAY --}}
    <div id="loader" class="loader">
        <div class="spinner-border text-danger" role="status"></div>
        <p style="margin-top: 15px; font-size: 0.85rem; color: #666;">Memuat...</p>
    </div>

</div>

{{-- SCRIPT --}}
<script src="{{ asset('vendor/cdn/unpkg.com/leaflet@1.9.4/dist/leaflet.js') }}"></script>
<script>

// --- Set Sapaan Dinamis Berdasarkan Jam (Lokal User) ---
function setGreeting() {
    const hour = new Date().getHours();
    let greeting = 'Selamat Malam';
    
    if (hour >= 4 && hour < 11) {
        greeting = 'Selamat Pagi';
    } else if (hour >= 11 && hour < 15) {
        greeting = 'Selamat Siang';
    } else if (hour >= 15 && hour < 18) {
        greeting = 'Selamat Sore';
    }
    
    document.getElementById('greeting-msg').innerText = greeting + ',';
}

// --- Device ID ---
function isInAppBrowser() {
    const ua = navigator.userAgent || navigator.vendor || window.opera;
    // Browser di dalam aplikasi (WhatsApp, Instagram, Facebook, Line, Telegram, TikTok, aplikasi Google, WebView Android)
    return /WhatsApp|Line\/|Instagram|FBAN|FBAV|FB_IAB|Telegram|TikTok|musical_ly|Snapchat|GSA\/|; wv\)/i.test(ua);
}

function setCookie(name, value, days) {
    let expires = "";
    if (days) {
        const date = new Date();
        date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
        expires = "; expires=" + date.toUTCString();
    }
    document.cookie = name + "=" + (value || "")  + expires + "; path=/; secure; samesite=strict";
}

function getCookie(name) {
    const nameEQ = name + "=";
    const ca = document.cookie.split(';');
    for(let i=0;i < ca.length;i++) {
        let c = ca[i];
        while (c.charAt(0) == ' ') c = c.substring(1,c.length);
        if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
    }
    return null;
}

function getDeviceId() {
    const deviceKey = 'sindikat_device_id';
    let id = localStorage.getItem(deviceKey);

    if (!id) {
        id = getCookie(deviceKey);
        if (id) localStorage.setItem(deviceKey, id);
    }

    if (!id) {
        id = 'dev-' + Math.random().toString(36).substr(2, 9) + Date.now().toString(36);
        localStorage.setItem(deviceKey, id);
        setCookie(deviceKey, id, 365);
    }

    return id;
}

document.addEventListener("DOMContentLoaded", function() {
    
    setGreeting(); // Panggil fungsi greeting saat load

    if (isInAppBrowser()) {
        Swal.fire({
            title: 'Buka di Browser Asli!',
            text: 'Link ini terbuka di dalam aplikasi (WhatsApp/Google/Instagram/dll). Supaya tidak muncul "Perangkat Salah", ketuk ikon ⋮ / ••• lalu pilih "Buka di Chrome" (Android) atau "Buka di Safari" (iPhone).',
            icon: 'warning',
            confirmButtonColor: '#7c1316', 
            confirmButtonText: 'Mengerti'
        });
    }
});

    const clientDeviceId = getDeviceId();
    const serverDeviceStatus = @json($deviceStatus); 
    const dbDeviceId = @json($user->device_id ?? '');

    // --- Init ---
    document.addEventListener("DOMContentLoaded", function() {
        const loader = document.getElementById('loader');
        const regUI = document.getElementById('device-register-ui');
        const mismatchUI = document.getElementById('device-mismatch-ui');
        const attendanceUI = document.getElementById('attendance-ui');
        const inputDeviceId = document.getElementById('input-device-id');

        setTimeout(() => {
            loader.style.display = 'none';
            
            if (serverDeviceStatus === 'need_register') {
                regUI.style.display = 'flex';
            } else {
                if (dbDeviceId === clientDeviceId) {
                    const daftarWajahUI = document.getElementById('wajah-daftar-ui');
                    if (daftarWajahUI) {
                        daftarWajahUI.style.display = 'flex';
                    } else {
                        attendanceUI.style.display = 'block';
                        if(inputDeviceId) inputDeviceId.value = clientDeviceId;
                        initMap();
                    }
                } else {
                    mismatchUI.style.display = 'flex';
                }
            }
        }, 600);
    });

    // --- Register ---
    function registerCurrentDevice() {
        Swal.fire({
            title: 'Kunci Perangkat?',
            text: "Akun ini akan terkunci di perangkat ini selamanya.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#F59E0B',
            confirmButtonText: 'Ya, Kunci!',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                // MODIFIKASI TERAPLIKASI DI SINI: Menyertakan param $mahasiswa->share_token ke url route
                return fetch("{{ route('absensi.register_device', $mahasiswa->share_token) }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ device_id: clientDeviceId })
                }).then(async res => {
                    const data = await res.json().catch(() => ({}));
                    // Jangan tampilkan "Berhasil" bila server menolak (mis. akun sudah terkunci di HP lain)
                    if (!res.ok || data.status !== 'success') {
                        const pesan = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Perangkat gagal didaftarkan.');
                        Swal.showValidationMessage(pesan + ' Hubungi admin Diklat bila perlu reset perangkat.');
                        return false;
                    }
                    return data;
                }).catch(err => Swal.showValidationMessage(`Gagal: ${err}`));
            }
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire('Berhasil', 'Perangkat berhasil didaftarkan.', 'success').then(() => location.reload());
            }
        });
    }

    // --- Helper: Hitung Jarak (Haversine Formula) ---
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3; 
        const p1 = lat1 * Math.PI/180;
        const p2 = lat2 * Math.PI/180;
        const dp = (lat2-lat1) * Math.PI/180;
        const dl = (lon2-lon1) * Math.PI/180;

        const a = Math.sin(dp/2) * Math.sin(dp/2) +
                  Math.cos(p1) * Math.cos(p2) *
                  Math.sin(dl/2) * Math.sin(dl/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c; 
    }

function initMap() {
    if(!document.getElementById('location-map')) return;

    const RSUD_LAT = -7.82159559;
    const RSUD_LNG = 112.05786417;
    // Mode uji (APP_ENV=lokal, hanya di komputer developer): GPS tidak dibatasi
    const MODE_UJI = @json(app()->environment('lokal'));
    const MAX_RADIUS = MODE_UJI ? 1e9 : {{ \App\Http\Controllers\AbsensiController::RADIUS_ABSEN }};   // sama dengan validasi server
    const AKURASI_MAKS = MODE_UJI ? 1e9 : 200;

    const map = L.map('location-map', { zoomControl: false, dragging: false }).setView([RSUD_LAT, RSUD_LNG], 16);
    // Peta dasar OpenStreetMap (CARTO kini mewajibkan API key -> peta kosong "API KEY REQUIRED")
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    L.circle([RSUD_LAT, RSUD_LNG], { radius: MAX_RADIUS, color: 'none', fillColor: '#10B981', fillOpacity: 0.15 }).addTo(map);
    // Zona tertutup (kos/permukiman mepet RSUD) — sama dengan validasi server
    const ZONA_TERTUTUP = @json(\App\Http\Controllers\AbsensiController::ZONA_TERTUTUP);
    ZONA_TERTUTUP.forEach(z => L.circle([z.lat, z.lng], { radius: z.radius, color: '#dc2626', weight: 1, fillColor: '#dc2626', fillOpacity: 0.25 }).addTo(map));
    const diZonaTertutup = (lat, lng) => ZONA_TERTUTUP.some(z => calculateDistance(lat, lng, z.lat, z.lng) <= z.radius);

    const userMarker = L.marker([RSUD_LAT, RSUD_LNG]).addTo(map);
    const btn = document.getElementById('btn-submit');
    const statusTxt = document.getElementById('gps-status-text');

    const geoOptions = {
        enableHighAccuracy: true,
        timeout: 20000,
        maximumAge: 3000
    };

    // Panduan GPS: muncul bila akurasi buruk terus (>=1 km langsung, atau >12 detik belum stabil)
    const help = document.getElementById('gps-help');
    const isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent);
    if (help) {
        document.getElementById('gps-help-android').style.display = isIOS ? 'none' : '';
        document.getElementById('gps-help-ios').style.display = isIOS ? '' : 'none';
    }
    function tampilBantuan(judul, acc) {
        if (!help) return;
        document.getElementById('gps-help-judul').textContent = judul;
        document.getElementById('gps-help-acc').textContent = acc ? `Akurasi saat ini ±${acc >= 1000 ? (acc / 1000).toFixed(1) + ' km' : acc + ' m'}.` : '';
        help.classList.add('show');
    }
    let terbaik = null;      // posisi dengan akurasi terbaik selama pencarian
    let watchId = null;
    let timerBantuan = setTimeout(() => {
        if (!terbaik || terbaik.coords.accuracy > AKURASI_MAKS) tampilBantuan('Sinyal GPS belum stabil', terbaik ? Math.round(terbaik.coords.accuracy) : null);
    }, 12000);

    function success(posBaru) {
        // pakai bacaan paling akurat; bacaan baru yang lebih buruk tidak menimpa (kecuali yang lama sudah basi > 60 dtk)
        if (!terbaik || posBaru.coords.accuracy <= terbaik.coords.accuracy || posBaru.timestamp - terbaik.timestamp > 60000) terbaik = posBaru;
        const pos = terbaik;
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        const acc = Math.round(pos.coords.accuracy);
        const distance = Math.round(calculateDistance(lat, lng, RSUD_LAT, RSUD_LNG));

        document.getElementById('geo-lat').value = lat;
        document.getElementById('geo-lng').value = lng;
        document.getElementById('geo-acc').value = acc;

        userMarker.setLatLng([lat, lng]);
        map.setView([lat, lng], acc > 1000 ? 13 : 17);

        if (acc > AKURASI_MAKS) {
            btn.disabled = true;
            statusTxt.innerHTML = `<span class="text-warning"><i class="bi bi-broadcast"></i> Mencari sinyal stabil (${acc}m)...</span>`;
            if (acc >= 1000) tampilBantuan('Lokasi presisi HP belum aktif', acc);   // ciri lokasi perkiraan (±2 km)
            return;
        }
        if (help) help.classList.remove('show');
        clearTimeout(timerBantuan);
        if (distance <= MAX_RADIUS && diZonaTertutup(lat, lng)) {
            statusTxt.innerHTML = `<span class="text-danger"><i class="bi bi-house-x-fill"></i> Area kos / permukiman, bukan RSUD — masuk ke area rumah sakit dulu</span>`;
            btn.disabled = true;
        } else if (distance <= MAX_RADIUS) {
            statusTxt.innerHTML = `<span class="text-success"><i class="bi bi-geo-alt-fill"></i> Area Terdeteksi (${distance}m)</span>`;
            btn.disabled = false;
        } else {
            statusTxt.innerHTML = `<span class="text-danger"><i class="bi bi-x-octagon-fill"></i> Di Luar Area (${distance}m)</span>`;
            btn.disabled = true;
        }
    }

    function error(err) {
        console.warn(`ERROR(${err.code}): ${err.message}`);
        if (MODE_UJI && !terbaik) {   // komputer tanpa GPS: pakai titik RSUD
            return success({ coords: { latitude: RSUD_LAT, longitude: RSUD_LNG, accuracy: 10 }, timestamp: Date.now() });
        }
        let errMsg = "Klik 'Izinkan Lokasi' di browser";
        
        if(err.code === 1) errMsg = "Izin lokasi ditolak. Cek setelan browser.";
        if(err.code === 2) errMsg = "Sinyal GPS hilang. Coba ke area terbuka.";
        if(err.code === 3) errMsg = "Gagal mengunci lokasi (Timeout).";

        statusTxt.innerHTML = `<span class="text-danger"><i class="bi bi-shield-x"></i> ${errMsg}</span>`;
        if (!terbaik || terbaik.coords.accuracy > AKURASI_MAKS) {
            btn.disabled = true;
            tampilBantuan(err.code === 1 ? 'Izin lokasi ditolak' : 'GPS belum terkunci', null);
        }
    }

    function mulaiGps() {
        if (watchId !== null) navigator.geolocation.clearWatch(watchId);
        navigator.geolocation.getCurrentPosition(success, error, { ...geoOptions, maximumAge: 0 });
        watchId = navigator.geolocation.watchPosition(success, error, geoOptions);
    }
    const btnCoba = document.getElementById('gps-coba-lagi');
    if (btnCoba) btnCoba.addEventListener('click', () => {
        terbaik = null;
        if (help) help.classList.remove('show');
        statusTxt.innerHTML = `<span class="text-secondary"><i class="bi bi-arrow-clockwise"></i> Mencari ulang lokasi...</span>`;
        clearTimeout(timerBantuan);
        timerBantuan = setTimeout(() => {
            if (!terbaik || terbaik.coords.accuracy > AKURASI_MAKS) tampilBantuan('Sinyal GPS belum stabil', terbaik ? Math.round(terbaik.coords.accuracy) : null);
        }, 12000);
        mulaiGps();
    });

    if (navigator.geolocation) {
        mulaiGps();
    } else {
        statusTxt.innerHTML = `<span class="text-danger">Browser tidak mendukung GPS</span>`;
    }
}

@if($wajahAktif)
// ===================== ABSEN WAJAH =====================
const KW = {
    arah: @json($arahToleh),
    overlay: document.getElementById('kamera-wajah'),
    video: document.getElementById('kw-video'),
    kanvas: document.getElementById('kw-kanvas'),
    bingkai: document.getElementById('kw-bingkai'),
    petunjuk: document.getElementById('kw-petunjuk'),
    hitung: document.getElementById('kw-hitung'),
    stream: null,
    batal: false,
};
const tunda = ms => new Promise(r => setTimeout(r, ms));

function kwTutup() {
    if (KW.stream) KW.stream.getTracks().forEach(t => t.stop());
    KW.stream = null;
    KW.overlay.hidden = true;
    kwPanah(null);
}
function kwPanah(arah) {
    document.getElementById('kw-panah-kiri').classList.toggle('on', arah === 'kiri');
    document.getElementById('kw-panah-kanan').classList.toggle('on', arah === 'kanan');
}
document.getElementById('kw-batal').addEventListener('click', () => { KW.batal = true; kwTutup(); });

function kwFoto() {
    const v = KW.video, c = KW.kanvas;
    const lebar = 480, tinggi = Math.round(lebar * (v.videoHeight / v.videoWidth || 0.75));
    c.width = lebar; c.height = tinggi;
    c.getContext('2d').drawImage(v, 0, 0, lebar, tinggi);   // TIDAK dicerminkan (server menghitung arah dari gambar asli)
    return c.toDataURL('image/jpeg', 0.85);
}

/** Ketajaman kasar bagian tengah foto terakhir di kanvas (variansi Laplacian, sama seperti server). */
function kwKetajaman() {
    try {
        const c = KW.kanvas, ctx = c.getContext('2d');
        const s = Math.min(c.width, c.height) >> 1, x0 = (c.width - s) >> 1, y0 = (c.height - s) >> 1;
        const d = ctx.getImageData(x0, y0, s, s).data;
        const g = new Float32Array(s * s);
        for (let i = 0, j = 0; i < d.length; i += 4, j++) g[j] = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        let jml = 0, jml2 = 0, n = 0;
        for (let y = 1; y < s - 1; y++) for (let x = 1; x < s - 1; x++) {
            const k = y * s + x, l = g[k - 1] + g[k + 1] + g[k - s] + g[k + s] - 4 * g[k];
            jml += l; jml2 += l * l; n++;
        }
        return n ? jml2 / n - (jml / n) ** 2 : 0;
    } catch (e) { return 0; }
}

function kwLangkah(n) {
    ['kw-l1', 'kw-l2', 'kw-l3'].forEach((id, i) => document.getElementById(id).classList.toggle('on', i < n));
}

async function kwHitungMundur(detik) {
    for (let i = detik; i > 0; i--) {
        if (KW.batal) throw new Error('batal');
        KW.hitung.textContent = i;
        await tunda(700);
    }
    KW.hitung.textContent = '';
}

/** Kirim catatan error kamera ke server (tanpa foto) supaya admin tahu penyebab di HP mahasiswa. */
function kwLapor(pesan) {
    try {
        const data = JSON.stringify({
            pesan: String(pesan).slice(0, 300),
            galat: KW.galatKamera || null,
            media: !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia),
            aman: window.isSecureContext, sentuh: navigator.maxTouchPoints || 0,
            // Diagnosis: Lockdown Mode iOS mematikan WebAssembly; WebRTC/getUserMedia lama juga dicek
            diag: [
                'wasm=' + (typeof WebAssembly !== 'undefined' ? 1 : 0),
                'rtc=' + (typeof RTCPeerConnection !== 'undefined' ? 1 : 0),
                'gumLama=' + (navigator.getUserMedia || navigator.webkitGetUserMedia ? 1 : 0),
                'iframe=' + (window.top !== window.self ? 1 : 0),
                'standalone=' + (navigator.standalone ? 1 : 0),
            ].join(' ')
        });
        fetch(@json(route('absensi.lapor_kamera', $mahasiswa->share_token)), {
            method: 'POST', keepalive: true,
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: data
        }).catch(() => {});
    } catch (e) {}
}

/** Pesan bila browser tidak memberi akses kamera: arahkan ke browser yang tepat sesuai HP. */
function kwPesanTanpaKamera() {
    const ua = navigator.userAgent || '';
    const ios = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    const dalamAplikasi = /FBAN|FBAV|FB_IAB|Instagram|Line\/|WhatsApp|Snapchat|TikTok|musical_ly|Telegram|; wv\)/i.test(ua);
    let salin = '';
    try { if (navigator.clipboard) { navigator.clipboard.writeText(location.href); salin = ' Link kartu absen sudah disalin, tinggal tempel di address bar.'; } } catch (e) {}
    if (!window.isSecureContext) return 'Halaman harus dibuka lewat alamat https:// agar kamera bisa dipakai.';
    if (ios && (dalamAplikasi || /CriOS|FxiOS|EdgiOS|OPiOS|GSA\//.test(ua))) {
        return 'Browser ini di iPhone tidak memberi akses kamera. Cek Pengaturan iPhone > ' + (/CriOS/.test(ua) ? 'Chrome' : 'aplikasi browser ini') + ' > Kamera harus AKTIF, lalu buka ulang. Bila tetap gagal, buka kartu absen ini lewat SAFARI.' + salin
            + ' Bila lalu muncul "Perangkat Salah", minta admin Diklat reset perangkat (sekali saja).';
    }
    if (dalamAplikasi) {
        return 'Link ini terbuka di dalam aplikasi (WhatsApp/Instagram/dll) yang tidak mengizinkan kamera. Buka di ' + (ios ? 'Safari' : 'Chrome')
            + ': ketuk menu ⋮ / ••• lalu pilih "Buka di ' + (ios ? 'Safari' : 'Chrome') + '".' + salin;
    }
    return 'Browser ini tidak mendukung kamera. Perbarui browser, atau buka kartu absen di ' + (ios ? 'Safari' : 'Chrome') + '.' + salin;
}

/** Ambil foto: jumlahDepan foto lurus + 1 foto menoleh. */
async function kwAmbil(judul, jumlahDepan) {
    KW.batal = false;
    KW.galatKamera = null;
    document.getElementById('kw-judul').textContent = judul;
    KW.petunjuk.textContent = 'Menyiapkan kamera...';
    KW.bingkai.className = 'kw-bingkai';
    kwLangkah(0);
    KW.overlay.hidden = false;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        kwTutup();
        throw new Error(kwPesanTanpaKamera());
    }
    try {
        // Wajib KAMERA DEPAN: minta persis kamera depan dulu; bila perangkat tidak mengenali permintaan itu
        // (mis. webcam laptop), pakai permintaan biasa lalu periksa kamera mana yang benar-benar terbuka.
        const ukuranVideo = { width: { ideal: 640 }, height: { ideal: 480 } };
        try {
            KW.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { exact: 'user' }, ...ukuranVideo }, audio: false });
        } catch (e1) {
            if (e1.name !== 'OverconstrainedError' && e1.name !== 'ConstraintNotSatisfiedError') throw e1;
            KW.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', ...ukuranVideo }, audio: false });
        }
        const trekKamera = KW.stream.getVideoTracks()[0];
        const arahKamera = (trekKamera && trekKamera.getSettings ? trekKamera.getSettings().facingMode : '') || '';
        const namaKamera = ((trekKamera && trekKamera.label) || '').toLowerCase();
        if (arahKamera === 'environment' || (!arahKamera && /back|rear|belakang|environment/.test(namaKamera))) {
            const eBelakang = new Error('kamera belakang');
            eBelakang.name = 'KameraBelakang';
            throw eBelakang;
        }
    } catch (e) {
        kwTutup();
        KW.galatKamera = e.name + ': ' + (e.message || '');
        if (e.name === 'KameraBelakang') throw new Error('Absen wajib memakai KAMERA DEPAN. Kamera belakang tidak bisa dipakai; tutup aplikasi lain yang memakai kamera depan lalu coba lagi.');
        throw new Error(e.name === 'NotAllowedError' ? 'Izin kamera ditolak. Izinkan kamera di setelan browser lalu coba lagi.' : 'Kamera tidak bisa dibuka (' + e.name + ').');
    }
    KW.video.srcObject = KW.stream;
    await new Promise(r => { if (KW.video.readyState >= 2) r(); else KW.video.onloadeddata = () => r(); });
    await tunda(400);

    const depan = [];
    KW.petunjuk.innerHTML = 'Lihat <b>lurus</b> ke kamera, wajah di tengah lingkaran';
    await kwHitungMundur(3);
    // Tiap foto depan: ambil 3 kandidat beruntun, pakai yang paling tajam (kurangi gagal "foto kurang tajam")
    for (let i = 0; i < jumlahDepan; i++) {
        let terbaik = null;
        for (let k = 0; k < 3; k++) {
            if (k) await tunda(180);
            const url = kwFoto();
            const nilai = kwKetajaman();
            if (!terbaik || nilai > terbaik.nilai) terbaik = { url, nilai };
        }
        depan.push(terbaik.url);
        KW.bingkai.classList.add('kw-ok');
        kwLangkah(i + 1);
        if (i < jumlahDepan - 1) await tunda(500);
    }

    KW.bingkai.className = 'kw-bingkai kw-gerak';
    KW.petunjuk.innerHTML = 'Sekarang tolehkan kepala pelan ke <b>' + (KW.arah === 'kiri' ? '⬅ KIRI' : 'KANAN ➡') + '</b>';
    kwPanah(KW.arah);
    await kwHitungMundur(2);
    if (KW.batal) throw new Error('batal');
    // 3 foto beruntun selama ±1 detik: server memilih yang gerakan menolehnya paling jelas
    KW.petunjuk.innerHTML = '<b>Tahan</b> posisi menoleh ke <b>' + (KW.arah === 'kiri' ? '⬅ KIRI' : 'KANAN ➡') + '</b>...';
    const toleh = [];
    for (let i = 0; i < 3; i++) {
        if (i) await tunda(450);
        toleh.push(kwFoto());
    }
    kwPanah(null);
    kwLangkah(3);
    KW.bingkai.className = 'kw-bingkai kw-ok';
    KW.petunjuk.textContent = 'Memeriksa wajah...';
    await tunda(300);
    kwTutup();
    return { depan, toleh };
}

// Absen masuk/pulang: ambil selfie dulu, baru kirim form
(function () {
    const form = document.getElementById('absen-form');
    if (!form) return;
    let siapKirim = false;
    // Masa transisi: pilihan pakai/tidak verifikasi wajah, diingat di HP ini
    const pakai = document.getElementById('pakai-wajah');
    if (pakai) {
        if (localStorage.getItem('sindikat_pakai_wajah') === '0') pakai.checked = false;
        pakai.addEventListener('change', () => localStorage.setItem('sindikat_pakai_wajah', pakai.checked ? '1' : '0'));
    }
    form.addEventListener('submit', async function (e) {
        if (siapKirim) return;
        if (pakai && !pakai.checked) {
            document.getElementById('wajah-depan').value = '';
            document.getElementById('wajah-toleh').value = '';
            form.querySelectorAll('input[name="wajah_toleh_lain[]"]').forEach(el => el.remove());
            return; // kirim biasa tanpa selfie
        }
        e.preventDefault();
        try {
            const foto = await kwAmbil('Verifikasi Wajah', 1);
            document.getElementById('wajah-depan').value = foto.depan[0];
            document.getElementById('wajah-toleh').value = foto.toleh[0];
            form.querySelectorAll('input[name="wajah_toleh_lain[]"]').forEach(el => el.remove());
            foto.toleh.slice(1).forEach(f => {
                const inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'wajah_toleh_lain[]'; inp.value = f;
                form.appendChild(inp);
            });
            siapKirim = true;
            document.getElementById('loader').style.display = 'flex';
            form.submit();
        } catch (err) {
            if (err.message !== 'batal') { kwLapor(err.message); Swal.fire({ icon: 'error', title: 'Kamera', text: err.message, confirmButtonColor: '#7c1316' }); }
        }
    });
})();

// Pindah kunci perangkat ke browser ini dengan verifikasi wajah
(function () {
    const btn = document.getElementById('btn-pindah-perangkat');
    if (!btn) return;
    btn.addEventListener('click', async function () {
        let foto;
        try {
            foto = await kwAmbil('Verifikasi Wajah', 1);
        } catch (err) {
            if (err.message !== 'batal') { kwLapor(err.message); Swal.fire({ icon: 'error', title: 'Kamera', text: err.message, confirmButtonColor: '#7c1316' }); }
            return;
        }
        Swal.fire({ title: 'Mencocokkan wajah...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            const res = await fetch(@json(route('absensi.pindah_perangkat', $mahasiswa->share_token)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ device_id: clientDeviceId, depan: foto.depan[0], toleh: foto.toleh })
            });
            const j = await res.json().catch(() => ({}));
            if (j.arah_baru) KW.arah = j.arah_baru;
            if (res.ok && j.ok) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Akun sekarang terkunci di browser ini. Selalu buka kartu absen dari browser ini ya.', confirmButtonColor: '#7c1316' }).then(() => location.reload());
            } else {
                Swal.fire({ icon: 'error', title: 'Belum berhasil', text: j.pesan || (j.errors ? Object.values(j.errors).flat()[0] : 'Coba lagi.'), confirmButtonColor: '#7c1316', confirmButtonText: 'Coba lagi' });
            }
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Koneksi terputus. Coba lagi.', confirmButtonColor: '#7c1316' });
        }
    });
})();

// Pendaftaran wajah
(function () {
    const btn = document.getElementById('btn-daftar-wajah');
    if (!btn) return;
    const setuju = document.getElementById('wajah-setuju');
    setuju.addEventListener('change', () => { btn.disabled = !setuju.checked; });
    btn.addEventListener('click', async function () {
        let foto;
        try {
            foto = await kwAmbil('Pendaftaran Wajah', 2);
        } catch (err) {
            if (err.message !== 'batal') { kwLapor(err.message); Swal.fire({ icon: 'error', title: 'Kamera', text: err.message, confirmButtonColor: '#7c1316' }); }
            return;
        }
        Swal.fire({ title: 'Mendaftarkan wajah...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            const res = await fetch(@json(route('absensi.daftar_wajah', $mahasiswa->share_token)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ device_id: clientDeviceId, persetujuan: 1, depan: foto.depan, toleh: foto.toleh })
            });
            const j = await res.json().catch(() => ({}));
            if (j.arah_baru) KW.arah = j.arah_baru;
            if (res.ok && j.ok) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Wajah terdaftar. Sekarang Anda bisa absen.', confirmButtonColor: '#7c1316' }).then(() => location.reload());
            } else {
                const pesan = j.pesan || j.message || (j.errors ? Object.values(j.errors).flat()[0] : 'Pendaftaran gagal.');
                Swal.fire({ icon: 'error', title: 'Belum berhasil', text: pesan, confirmButtonColor: '#7c1316', confirmButtonText: 'Coba lagi' })
                    .then(() => { if (res.status === 419) location.reload(); });
            }
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Koneksi', text: 'Gagal mengirim. Cek koneksi lalu coba lagi.', confirmButtonColor: '#7c1316' });
        }
    });
})();
@endif

@if(session('success')) 
    Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')), timer: 2000, showConfirmButton: false }); 
@endif

@if(session('error'))
    (function() {
        const errMsg = @json(session('error'));
        const isLate = errMsg.includes('Terlambat'); // Deteksi pesan error terlambat

        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: errMsg,
            confirmButtonColor: '#7c1316',
            confirmButtonText: 'OK',
            // Jika terlambat, tampilkan tombol tambahan
            showCancelButton: isLate, 
            cancelButtonText: isLate ? 'Buat Dispen Terlambat' : '',
            cancelButtonColor: '#F59E0B', // Warna kuning (disesuaikan dengan tema UI Anda)
            reverseButtons: true
        }).then((result) => {
            // Jika tombol 'Buat Dispen Terlambat' diklik
            if (result.dismiss === Swal.DismissReason.cancel) {
                window.location.href = "{{ route('mahasiswa.dispensasi.create') }}";
            }
        });
    })();
@endif
</script>

@include('partials.pesan_admin', [
    // Admin/karu yang membuka kartu ini tidak ikut melihat (dan tidak menandai dibaca)
    'pesanAdmin' => (auth()->check() && auth()->user()->role !== 'user') ? null : \App\Support\PesanMahasiswa::belumDibaca($mahasiswa->id),
    'urlDibaca' => route('absensi.pesan_dibaca', $mahasiswa->share_token),
])
</body>
</html>