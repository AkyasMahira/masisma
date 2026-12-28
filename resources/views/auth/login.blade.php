<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sindikat - Login & Register</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('icon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    <link href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css') }}" />

    <style>
        :root {
            --warna-primer: #7c1316;
            --warna-sekunder: #a3191d;
            --warna-tertiary: #fcf0f1;
            --warna-white: #ffffff;
            --warna-text-dark: #333;
        }

        html, body { 
            min-height: 100%; 
        }

        body {
            background-color: var(--warna-primer);
            color: var(--warna-white);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            padding: 2rem 1rem; /* Mencegah konten nempel di layar HP */
            overflow-y: auto; /* Mengizinkan scroll jika form melebihi tinggi layar */
        }

        .login-wrapper {
            width: 100%;
            max-width: 400px;
            /*padding: 1.5rem;*/
            position: relative;
            z-index: 10;
            animation: fadeIn 0.8s ease-out;
        }

        .login-header { margin-bottom: 2rem; }
        /* teks di atas latar maroon harus putih (tema global sindikat.css memberi body warna gelap) */
        .login-wrapper .login-header, .login-wrapper .toggle-link, .login-wrapper .toggle-link p { color: #fff; }
        .image-sidebar { width: 100%; height: auto; max-height: 200px; object-fit: contain; border-radius: 8px; margin-top:100px; }
        .login-header h2 { font-weight: 700; font-size: 2.3rem; }

        /* --- Styling Input Group (RESPONSIF FIX) --- */
        .input-group {
            border-radius: 20px; /* Diubah dari 50rem agar tetap rapi saat teks memanjang */
            background-color: var(--warna-white);
            border: 1px solid var(--warna-white);
            padding: 0.5rem 0.75rem;
            transition: all 0.3s ease;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            position: relative;
            flex-wrap: nowrap; /* Mencegah icon terlempar ke bawah */
        }

        /* Pilih ruangan awal (form daftar) */
        .ruang-wrap { background: rgba(255,255,255,.96); border-radius: 20px; padding: .9rem .9rem .6rem; margin-bottom: 1.25rem; text-align: left; }
        .ruang-judul { font-weight: 700; color: var(--warna-sekunder); font-size: .95rem; }
        .ruang-sub { font-size: .74rem; color: #6b7280; margin-bottom: .6rem; }
        .ruang-list { display: grid; gap: 8px; max-height: 300px; overflow-y: auto; }
        .ruang-opsi { display: block; margin: 0; cursor: pointer; position: relative; }
        .ruang-opsi input { position: absolute; opacity: 0; width: 1px; height: 1px; }
        .ruang-kartu { display: flex; justify-content: space-between; gap: 10px; border: 1.5px solid #ead7d8; border-radius: 14px; padding: .55rem .75rem; background: #fff; transition: all .2s ease; }
        .ruang-opsi:hover .ruang-kartu { border-color: var(--warna-sekunder); }
        .ruang-opsi input:checked + .ruang-kartu { border-color: var(--warna-sekunder); background: #fff5f5; box-shadow: 0 0 0 3px rgba(163,25,29,.15); }
        .ruang-opsi.penuh { cursor: not-allowed; opacity: .5; }
        .ruang-nama { font-weight: 700; color: #1f2937; font-size: .9rem; }
        .ruang-ket { font-size: .72rem; color: #6b7280; line-height: 1.35; }
        .ruang-sisa { font-size: .7rem; font-weight: 700; border-radius: 20px; padding: 2px 9px; white-space: nowrap; align-self: flex-start; display: inline-block; }
        .ruang-sisa.ok { background: #dcfce7; color: #15803d; } .ruang-sisa.tipis { background: #fef3c7; color: #b45309; } .ruang-sisa.habis { background: #fee2e2; color: #b91c1c; }
        .ruang-terisi { display: block; text-align: right; font-size: .66rem; color: #94a3b8; margin-top: 3px; }
        .ruang-info { font-size: .78rem; color: #6b7280; padding: .4rem .2rem; }
        .ruang-info:empty { display: none; }
        .ruang-info.peringatan { color: #b45309; font-weight: 600; }

        /* Jenis kelamin: dua tombol pilihan (pengganti dropdown bawaan browser) */
        .jk-pilih { display: flex; gap: 8px; flex: 1; min-width: 0; }
        .jk-opsi { flex: 1; margin: 0; cursor: pointer; position: relative; }
        .jk-opsi input { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
        .jk-opsi span { display: flex; align-items: center; justify-content: center; gap: 6px; padding: .4rem .5rem; border-radius: 14px;
            border: 1.5px solid #ead7d8; color: #6b7280; font-weight: 600; font-size: .9rem; transition: all .2s ease; white-space: nowrap; }
        .jk-opsi:hover span { border-color: var(--warna-sekunder); color: var(--warna-sekunder); }
        .jk-opsi input:checked + span { background: var(--warna-sekunder); border-color: var(--warna-sekunder); color: #fff; box-shadow: 0 4px 12px rgba(124,19,22,.25); }
        .jk-opsi input:focus-visible + span { outline: 2px solid var(--warna-sekunder); outline-offset: 2px; }

        .input-group:focus-within {
            border-color: var(--warna-sekunder);
            box-shadow: 0 0 0 0.25rem rgba(248, 234, 234, 0.5);
            transform: scale(1.01);
            z-index: 50;
        }

        .input-group .input-group-text {
            border: none;
            background-color: transparent;
            color: var(--warna-sekunder);
            padding-right: 0.5rem;
            padding-left: 0.25rem;
            z-index: 2;
            display: flex;
            align-items: center;
        }

        .input-group .form-control, 
        .input-group .form-select {
            border: none;
            background-color: transparent;
            color: var(--warna-text-dark);
            box-shadow: none;
            padding: 0.25rem 0.5rem;
        }

        .input-group .form-control:focus, 
        .input-group .form-select:focus {
            background-color: transparent;
            box-shadow: none;
        }

        /* --- TOGGLE PASSWORD BUTTON --- */
        .password-toggle {
            cursor: pointer;
            color: var(--warna-sekunder);
            padding: 0 5px;
            background: transparent;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3;
        }
        
        .password-toggle:hover { color: var(--warna-primer); }

        /* --- CUSTOM CSS CHOICES.JS (RESPONSIF & WRAP TEXT FIX) --- */
        .choices {
            flex-grow: 1;
            margin-bottom: 0;
            overflow: visible;
            min-width: 0; /* Penting untuk flexbox child agar bisa wrap */
        }

        .choices__inner {
            border: none !important;
            background-color: transparent !important;
            min-height: auto !important;
            padding: 0 !important;
            color: var(--warna-text-dark);
            font-size: 1rem;
            display: flex;
            align-items: center;
        }

        .choices__list--single {
            padding: 0 20px 0 4px !important; /* Ruang untuk tanda panah Choices.js */
            white-space: normal !important; /* Mengizinkan teks panjang turun ke bawah */
            word-break: break-word;
            color: var(--warna-text-dark);
        }

        .choices__input {
            background-color: transparent !important;
            margin-bottom: 0 !important;
            color: var(--warna-text-dark) !important;
        }

        /* Dropdown styling */
        .choices__list--dropdown {
            border: 1px solid #eee;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-top: 10px;
            z-index: 100;
            color: #333;
            background: #fff;
            max-height: 250px;
            overflow-y: auto;
        }

        .choices__list--dropdown .choices__item--selectable {
            padding: 10px 15px;
            font-size: 0.9rem;
        }

        .choices__list--dropdown .choices__item--selectable.is-highlighted {
            background-color: var(--warna-tertiary);
            color: var(--warna-primer);
        }

        .choices__placeholder { color: #6c757d; opacity: 1; }

        .is-focused .choices__inner,
        .is-open .choices__inner { border: none; box-shadow: none; }

        /* --- BUTTONS --- */
        .btn-login {
            background-color: var(--warna-white);
            color: var(--warna-primer);
            border: none;
            padding: 0.85rem;
            font-weight: 700;
            border-radius: 20px; /* Disamakan dengan input agar serasi */
            transition: all 0.2s ease;
            margin-top: 1rem;
        }
     .login-header h2 {margin-top: 100px;} 
        .btn-login:hover {
            background-color: var(--warna-tertiary);
            color: var(--warna-primer);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-modal-confirm {
            background-color: var(--warna-primer);
            color: white;
            border-radius: 20px;
            padding: 0.5rem 1.5rem;
            font-weight: 600;
            border: none;
        }
        
        .btn-modal-confirm:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        .btn-modal-confirm:not(:disabled):hover {
            background-color: var(--warna-sekunder);
            color: white;
        }

        .toggle-link {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }

        .toggle-link a {
            color: var(--warna-white);
            text-decoration: none;
            opacity: 0.85;
            font-weight: 600;
        }

        .toggle-link a:hover { opacity: 1; text-decoration: underline; }

        /* --- Wave Background Responsif --- */
        .wave-container { position: fixed; bottom: 0; left: 0; width: 100%; line-height: 0; z-index: 1; pointer-events: none; }
        .wave { position: absolute; bottom: 0; left: 0; width: 200%; } /* Diperlebar agar tidak patah di screen besar */
        .wave-1 { z-index: 2; opacity: .55; animation: waveMove 15s linear infinite; }
        .wave-2 { z-index: 3; opacity: .25; animation: waveMove 12s linear infinite; }

        @keyframes fadeIn { from { transform: translateY(16px); } to { transform: translateY(0); } }
        @keyframes waveMove { 0% { transform: translateX(0); } 50% { transform: translateX(-25%); } 100% { transform: translateX(0); } }
        
        @media (max-width: 576px) { 
            .login-header h2 { font-size: 2rem; margin-top: 0px;} 
                .image-sidebar { margin-top: 0px; } 
            .login-wrapper { padding: 0.75rem; }
        }
        
        .mou-wrapper { position: relative; }

        .mou-badge {
            position: absolute;
            right: 16px;
            bottom: -12px;
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 999px;
            background: #eee;
            color: #555;
            opacity: 0;
            transform: translateY(-4px);
            transition: all 0.2s ease;
            pointer-events: none;
            z-index: 15;
        }

        .mou-badge.show { opacity: 1; transform: translateY(0); }
        .mou-badge.active { background: #e8f5e9; color: #2e7d32; }
        .mou-badge.expired { background: #fdecea; color: #b71c1c; }

        .form-check-input:checked {
            background-color: var(--warna-primer);
            border-color: var(--warna-primer);
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/sindikat.css') }}?v={{ @filemtime(public_path('css/sindikat.css')) }}">
</head>

<body>
    <div class="login-wrapper">

        @php $dariDaftar = old('_form') === 'register'; @endphp
        {{-- Login Form --}}
        <div id="loginForm" @if($dariDaftar) style="display: none;" @endif>
            <div class="login-header text-center">
                <a href="https://sindikat-rsudslg.kedirikab.go.id/">
                    <img class="image-sidebar" src="{{ asset('icon.png') }}" alt="Logo">
                </a>
            </div>

            @if ($errors->any() && !$dariDaftar)
                <div class="alert alert-danger py-2 mb-3" style="border-radius: 1rem;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="Email" value="{{ $dariDaftar ? '' : old('email') }}" required>
                </div>

                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password" class="form-control password-input" placeholder="Password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword(this)">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>

                <div class="text-end mb-3">
                    <a href="{{ route('password.request') }}" style="color: white; font-size: 0.8rem; text-decoration: none; opacity: 0.8;">Lupa Password?</a>
                </div>
                <button type="submit" class="btn btn-login w-100">Masuk</button>
            </form>

            <div class="toggle-link">
                <p>Belum punya akun? <a href="#" id="showRegister">Daftar</a></p>
            </div>
        </div>

        {{-- Register Form --}}
        <div id="registerForm" @unless($dariDaftar) style="display: none;" @endunless>
            
            <div class="login-header text-center mb-4 mt-4">
                <h2 class="fw-bold">Daftar</h2>
                <p class="mb-0">Buat Akun Anda, Mulai Perjalanan Anda</p>
            </div>

            @if ($errors->any() && $dariDaftar)
                <div class="alert alert-danger py-2 mb-3" style="border-radius: 1rem;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form id="actualRegisterForm" action="{{ route('register.post') }}" method="POST">
                @csrf
                <input type="hidden" name="_form" value="register">

                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                    <input type="text" name="name" class="form-control" placeholder="NAMA LENGKAP" value="{{ old('name') }}" required 
                           style="text-transform: uppercase;" 
                           oninput="this.value = this.value.toUpperCase()">
                </div>

                <div class="input-group jk-group">
                    <span class="input-group-text"><i class="bi bi-gender-ambiguous"></i></span>
                    <div class="jk-pilih" role="radiogroup" aria-label="Jenis kelamin">
                        <label class="jk-opsi">
                            <input type="radio" name="jenis_kelamin" value="L" {{ old('jenis_kelamin') === 'L' ? 'checked' : '' }} required>
                            <span><i class="bi bi-gender-male"></i> Laki-laki</span>
                        </label>
                        <label class="jk-opsi">
                            <input type="radio" name="jenis_kelamin" value="P" {{ old('jenis_kelamin') === 'P' ? 'checked' : '' }}>
                            <span><i class="bi bi-gender-female"></i> Perempuan</span>
                        </label>
                    </div>
                </div>

                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="Email" value="{{ $dariDaftar ? old('email') : '' }}" required>
                </div>

                {{-- Input Universitas --}}
                <div class="input-group mou-wrapper" style="overflow: visible;">
                    <span class="input-group-text"><i class="bi bi-building-fill"></i></span>

                    <select name="mou_id" class="form-select" id="universitas-select" required>
                        <option value="" selected>Pilih Instansi</option>
                        @foreach ($universitas as $u)
                            <option 
                                value="{{ $u->id }}" 
                                data-tanggal-keluar="{{ $u->tanggal_keluar }}"
                                {{ (string) old('mou_id') === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->nama_universitas }}
                            </option>
                        @endforeach
                    </select>

                    <span id="mou-badge" class="mou-badge"></span>
                </div>


                {{-- Program Studi (Dropdown Searchable) --}}
                <div class="input-group" style="overflow: visible;">
                    <span class="input-group-text"><i class="bi bi-mortarboard-fill"></i></span>
                    
                    <select name="program_studi" class="form-select" id="prodi-select" required>
                        <option value="" selected>PILIH PROGRAM STUDI</option>
                        @foreach(\App\Models\MasterProdi::grouped() as $grupProdi => $itemsProdi)
                            <optgroup label="{{ $grupProdi }}">
                                @foreach($itemsProdi as $np)
                                    <option value="{{ $np }}" {{ old('program_studi') === $np ? 'selected' : '' }}>{{ $np }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                {{-- Keperluan: Magang/PKL wajib pilih ruangan awal dari booking kampus --}}
                @php $kepOld = old('keperluan', 'magang'); @endphp
                <div class="input-group jk-group">
                    <span class="input-group-text"><i class="bi bi-briefcase-fill"></i></span>
                    <div class="jk-pilih" role="radiogroup" aria-label="Keperluan">
                        <label class="jk-opsi"><input type="radio" name="keperluan" value="magang" {{ $kepOld === 'magang' ? 'checked' : '' }} required><span><i class="bi bi-hospital"></i> Magang / PKL</span></label>
                        <label class="jk-opsi"><input type="radio" name="keperluan" value="penelitian" {{ $kepOld === 'penelitian' ? 'checked' : '' }}><span><i class="bi bi-journal-text"></i> Penelitian</span></label>
                    </div>
                </div>

                <div id="ruanganWrap" class="ruang-wrap" data-url="{{ route('register.ruangan', [], false) }}" data-old="{{ old('booking_id') }}">
                    <div class="ruang-judul"><i class="bi bi-door-open-fill me-1"></i>Pilih Ruangan Awal</div>
                    <div class="ruang-sub">Hanya ruangan dari booking kampus Anda untuk prodi yang dipilih. Sisa kuota diperbarui otomatis.</div>
                    <div id="ruanganList" class="ruang-list"></div>
                    <div id="ruanganInfo" class="ruang-info">Pilih instansi dan program studi terlebih dahulu.</div>
                </div>

                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password" class="form-control password-input" placeholder="Password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword(this)">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>

                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password_confirmation" class="form-control password-input" placeholder="Konfirmasi Password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword(this)">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>

                <button type="button" id="btnTriggerModal" class="btn btn-login w-100">REGISTER</button>
            </form>

            <div class="toggle-link">
                <p>Sudah punya akun? <a href="#" id="showLogin">Masuk</a></p>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI --}}
    <div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="color: #333;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="confirmationModalLabel">
                        <i class="bi bi-exclamation-circle-fill text-danger me-2"></i>Konfirmasi Pendaftaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="mb-3 text-muted">Sebelum melanjutkan, pastikan data yang Anda masukkan sudah benar.</p>
                    
                    <div class="form-check p-3 bg-light rounded border">
                        <input class="form-check-input mt-1" type="checkbox" value="" id="agreeCheckbox" style="cursor: pointer;">
                        <label class="form-check-label fw-bold small" for="agreeCheckbox" style="cursor: pointer;">
                            Saya menyatakan bahwa:
                            <ul class="mb-0 ps-3 mt-1" style="font-weight: normal;">
                                <li class="mb-1">Telah membaca dan menyetujui seluruh peraturan serta ketentuan yang berlaku di <a style="text-decoration:none; font-style:italic;  font-weight:bold; font-color:#7c1316;" href="https://sindikat-rsudslg.kedirikab.go.id/">halaman utama</a>.</li>
                                <li><b>Bersedia dan komitmen untuk tidak menyebarkan informasi terkait pasien atau RS</b> selama dan setelah praktik (PKL, Penelitian atau Pelatihan) di RSUD SLG.</li>
                                <li class="text-danger">Memahami bahwa tindakan menyebarkan data pasien atau data rahasia rumah sakit adalah pelanggaran hukum dan akan <b>ditindak pidana</b> sesuai peraturan yang berlaku.</li>
                            </ul>
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="btnFinalRegister" class="btn btn-modal-confirm" disabled>
                        Lanjutkan Daftar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="wave-container">
        <div class="wave wave-1">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
                <path fill="#a3191d" d="M0,192L48,181.3C96,171,192,149,288,160C384,171,480,213,576,208C672,203,768,149,864,138.7C960,128,1056,160,1152,176C1248,192,1344,192,1392,192L1440,192L1440,320L0,320Z"></path>
            </svg>
        </div>
        <div class="wave wave-2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
                <path fill="#fcf0f1" d="M0,256L48,245.3C96,235,192,213,288,208C384,203,480,213,576,229.3C672,245,768,267,864,256C960,245,1056,203,1152,192C1248,181,1344,203,1392,213.3L1440,224L1440,320L0,320Z"></path>
            </svg>
        </div>
    </div>

    <script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js') }}"></script>

    <script>
        function togglePassword(button) {
            const input = button.parentElement.querySelector('input');
            const icon = button.querySelector('i');
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            } else {
                input.type = "password";
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            // 1. INIT DROPDOWN UNIVERSITAS
            const selectUniv = document.getElementById('universitas-select');
            const badge = document.getElementById('mou-badge');

            const choicesUniv = new Choices(selectUniv, {
                searchEnabled: true,
                itemSelectText: '',
                placeholder: true,
                placeholderValue: 'Pilih Instansi',
                searchPlaceholderValue: 'Cari instansi...',
                noResultsText: 'Tidak ditemukan',
                shouldSort: false,
            });

            // 2. INIT DROPDOWN PRODI
            const selectProdi = document.getElementById('prodi-select');
            const choicesProdi = new Choices(selectProdi, {
                searchEnabled: true,
                itemSelectText: '',
                placeholder: true,
                placeholderValue: 'PILIH PROGRAM STUDI',
                searchPlaceholderValue: 'Cari Program Studi...',
                noResultsText: 'Prodi tidak ditemukan',
                shouldSort: false,
            });

            // Logic Badge MoU
            selectUniv.addEventListener('change', function () {
                const option = selectUniv.options[selectUniv.selectedIndex];
                if (!option) return;
                
                const tanggalKeluar = option.getAttribute('data-tanggal-keluar');
                badge.className = 'mou-badge';
                badge.textContent = '';
                if (!tanggalKeluar) return;

                const today = new Date();
                today.setHours(0,0,0,0);
                const expiredDate = new Date(tanggalKeluar);
                badge.classList.add('show');

                if (expiredDate < today) {
                    badge.textContent = 'MOU EXPIRED';
                    badge.classList.add('expired');
                } else {
                    badge.textContent = `Aktif s/d ${expiredDate.toLocaleDateString('id-ID')}`;
                    badge.classList.add('active');
                }
            });

            // 3. PILIH RUANGAN AWAL (Magang/PKL): booking kampus sesuai instansi + prodi, kuota realtime
            const wrapRuang = document.getElementById('ruanganWrap');
            const daftarRuang = document.getElementById('ruanganList');
            const infoRuang = document.getElementById('ruanganInfo');
            let dipilih = wrapRuang.dataset.old || '';
            const keperluan = () => (document.querySelector('input[name=keperluan]:checked') || {}).value || 'magang';
            const esc = (t) => String(t == null ? '' : t).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            function muatRuangan() {
                const magang = keperluan() === 'magang';
                wrapRuang.style.display = magang ? '' : 'none';
                if (!magang) { daftarRuang.innerHTML = ''; return; }
                const mou = selectUniv.value, prodi = selectProdi.value;
                const cek = daftarRuang.querySelector('input:checked'); if (cek) dipilih = cek.value;
                if (!mou || !prodi) { daftarRuang.innerHTML = ''; infoRuang.className = 'ruang-info'; infoRuang.textContent = 'Pilih instansi dan program studi terlebih dahulu.'; return; }
                fetch(wrapRuang.dataset.url + '?mou=' + encodeURIComponent(mou) + '&prodi=' + encodeURIComponent(prodi), { headers: { 'Accept': 'application/json' } })
                    .then(r => r.ok ? r.json() : [])
                    .then(list => {
                        if (selectUniv.value !== mou || selectProdi.value !== prodi) return; // pilihan sudah berganti
                        daftarRuang.innerHTML = list.map(b => {
                            const habis = b.sisa <= 0, pilih = String(b.id) === String(dipilih) && !habis;
                            const kelas = habis ? 'habis' : (b.sisa <= 2 ? 'tipis' : 'ok');
                            return '<label class="ruang-opsi' + (habis ? ' penuh' : '') + '">'
                                + '<input type="radio" name="booking_id" value="' + b.id + '"' + (pilih ? ' checked' : '') + (habis ? ' disabled' : '') + '>'
                                + '<span class="ruang-kartu"><span><span class="ruang-nama d-block"><i class="bi bi-door-open me-1"></i>' + esc(b.ruangan) + '</span>'
                                + '<span class="ruang-ket d-block">' + esc(b.prodi) + '</span>'
                                + '<span class="ruang-ket d-block"><i class="bi bi-calendar-range me-1"></i>Magang ' + esc(b.periode) + '</span>'
                                + (b.ruang_sd ? '<span class="ruang-ket d-block"><i class="bi bi-arrow-repeat me-1"></i>Di ruangan ini s/d ' + esc(b.ruang_sd) + ', lalu rolling</span>' : '')
                                + '</span><span class="text-end"><span class="ruang-sisa ' + kelas + '">' + (habis ? 'penuh' : 'sisa ' + b.sisa) + '</span>'
                                + '<span class="ruang-terisi">' + b.terisi + '/' + b.kuota + ' terisi</span></span></span></label>';
                        }).join('');
                        const masihDipilih = daftarRuang.querySelector('input:checked');
                        if (!list.length) {
                            infoRuang.className = 'ruang-info peringatan';
                            infoRuang.textContent = 'Belum ada booking ruangan dari kampus Anda untuk prodi ini. Minta admin kampus mengajukan booking di Sindikat terlebih dahulu.';
                        } else if (list.every(b => b.sisa <= 0)) {
                            infoRuang.className = 'ruang-info peringatan';
                            infoRuang.textContent = 'Semua ruangan untuk prodi ini sudah penuh.';
                        } else if (dipilih && !masihDipilih && list.some(b => String(b.id) === String(dipilih))) {
                            infoRuang.className = 'ruang-info peringatan';
                            infoRuang.textContent = 'Ruangan yang Anda pilih baru saja penuh. Silakan pilih ruangan lain.';
                            dipilih = '';
                        } else { infoRuang.className = 'ruang-info'; infoRuang.textContent = ''; }
                    }).catch(() => {});
            }
            selectUniv.addEventListener('change', muatRuangan);
            selectProdi.addEventListener('change', muatRuangan);
            document.querySelectorAll('input[name=keperluan]').forEach(x => x.addEventListener('change', muatRuangan));
            daftarRuang.addEventListener('change', e => { if (e.target.name === 'booking_id') { dipilih = e.target.value; infoRuang.textContent = ''; } });
            setInterval(() => { if (!document.hidden && document.getElementById('registerForm').style.display !== 'none') muatRuangan(); }, 10000);
            muatRuangan();

            // Toggle Form
            document.getElementById('showRegister')?.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('loginForm').style.display = 'none';
                document.getElementById('registerForm').style.display = 'block';
            });

            document.getElementById('showLogin')?.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('registerForm').style.display = 'none';
                document.getElementById('loginForm').style.display = 'block';
            });

            // Modal Confirmation Logic
            const btnTrigger = document.getElementById('btnTriggerModal');
            const btnFinal = document.getElementById('btnFinalRegister');
            const formRegister = document.getElementById('actualRegisterForm');
            const checkbox = document.getElementById('agreeCheckbox');
            const confirmModal = new bootstrap.Modal(document.getElementById('confirmationModal'));

            btnTrigger.addEventListener('click', function() {
                if (keperluan() === 'magang' && !formRegister.querySelector('input[name=booking_id]:checked')) {
                    infoRuang.className = 'ruang-info peringatan';
                    if (daftarRuang.children.length) infoRuang.textContent = 'Pilih salah satu ruangan awal terlebih dahulu.';
                    else if (!infoRuang.textContent) infoRuang.textContent = 'Pilih instansi dan program studi terlebih dahulu.';
                    wrapRuang.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (formRegister.checkValidity()) {
                    confirmModal.show();
                } else {
                    formRegister.reportValidity();
                }
            });

            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    btnFinal.removeAttribute('disabled');
                } else {
                    btnFinal.setAttribute('disabled', 'disabled');
                }
            });

            btnFinal.addEventListener('click', function() {
                formRegister.submit();
            });
        });
    </script>
</body>
</html>