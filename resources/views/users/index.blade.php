@extends('layouts.app')

@section('content')
<!-- Choices.js CSS -->
<link rel="stylesheet" href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css') }}" />

<style>
    :root {
        --maroon: #7c1316;
        --maroon-dark: #5a0e10;
        --maroon-light: rgba(124, 19, 22, 0.05);
        --white: #ffffff;
    }

    /* --- Global & Layout --- */
    .content-wrapper { padding: 1.5rem; animation: fadeIn 0.5s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    /* --- Header Section --- */
    .header-card {
        background: var(--white);
        border-radius: 15px;
        border-left: 7px solid var(--maroon);
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .data-badge {
        background: var(--maroon-light);
        color: var(--maroon);
        padding: 8px 16px;
        border-radius: 50px;
        font-weight: 800;
        font-size: 0.85rem;
    }

    /* --- Table & Card --- */
    .main-card {
        border: none;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.03);
        background: var(--white);
        overflow: hidden;
    }
    
    .table thead th {
        background-color: #fafafa;
        color: #8a8a8a;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 1px;
        padding: 18px 25px;
        border-bottom: 1px solid #f0f0f0;
    }

    .table tbody td { padding: 18px 25px; border-bottom: 1px solid #f8f8f8; }
    .table-hover tbody tr:hover { background-color: #fff9f9; transition: 0.2s; }

    .avatar-box {
        width: 42px; height: 42px;
        background: var(--maroon);
        color: var(--white);
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 1.1rem;
        box-shadow: 0 4px 8px rgba(124, 19, 22, 0.2);
    }

    /* --- Choices.js Premium Styling --- */
    .choices__inner {
        border-radius: 10px !important;
        border: 1px solid #e0e0e0 !important;
        background-color: var(--white) !important;
        padding: 6px 15px !important;
        font-size: 0.9rem;
    }

    .choices__list--dropdown .choices__item--selectable.is-highlighted {
        background-color: var(--white) !important;
        color: var(--maroon) !important;
        font-weight: 700;
    }

    /* --- Form Controls --- */
    .form-label-custom { font-size: 0.75rem; font-weight: 700; color: #999; text-transform: uppercase; margin-bottom: 7px; display: block; }
    .input-custom { border-radius: 10px; padding: 10px 15px; border: 1px solid #e0e0e0; }
    .input-custom:focus { border-color: var(--maroon); box-shadow: 0 0 0 0.25rem var(--maroon-light); }

    .btn-maroon {
        background: var(--maroon);
        color: var(--white);
        border: none;
        padding: 11px 25px;
        border-radius: 10px;
        font-weight: 700;
        transition: 0.3s;
    }
    .btn-maroon:hover { background: var(--maroon-dark); color: var(--white); transform: translateY(-2px); box-shadow: 0 5px 12px rgba(124, 19, 22, 0.2); }

</style>

<div class="content-wrapper">
    {{-- Header Section --}}
    <div class="header-card">
        <div>
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-person-gear me-2"></i>Manajemen User</h3>
            <p class="text-muted mb-0 small">Kelola data akses mahasiswa dan unit kerja secara real-time.</p>
        </div>
        <div class="text-end d-flex flex-wrap gap-2 justify-content-end">
            @if(($jumlahDiblokir ?? 0) > 0)
                <a href="{{ request()->fullUrlWithQuery(['status' => 'diblokir', 'page' => null]) }}" class="data-badge text-decoration-none" style="background:#fdecec;color:#b02a37;">
                    <i class="bi bi-slash-circle me-1"></i>{{ $jumlahDiblokir }} akun diblokir
                </a>
            @endif
            <span class="data-badge">
                <i class="bi bi-person-check-fill me-2"></i>Loaded: {{ $allUsers->total() }} Data
            </span>
        </div>
    </div>

    {{-- Main Filter & Table Card --}}
    <div class="main-card">
        <div class="p-4 border-bottom">
            <form action="{{ url()->current() }}" method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label-custom">Pencarian Global</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control input-custom border-start-0 ps-0" name="search" value="{{ request('search') }}" placeholder="Nama / Email / Prodi...">
                    </div>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label-custom">Filter Instansi</label>
                    <select name="mou_id" class="choice-select">
                        <option value="">Semua Instansi / MOU</option>
                        @foreach($instansis as $ins)
                            <option value="{{ $ins->id }}" {{ request('mou_id') == $ins->id ? 'selected' : '' }}>
                                {{ $ins->nama_universitas ?? $ins->nama_instansi }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label-custom">Hak Akses</label>
                    <select name="role" class="choice-select">
                        <option value="">Semua Role</option>
                        <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin Sistem</option>
                        <option value="ruangan" {{ request('role') == 'ruangan' ? 'selected' : '' }}>Kepala Ruangan</option>
                        <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>Mahasiswa</option>
                    </select>
                </div>

                <div class="col-md-1">
                    <label class="form-label-custom">Status</label>
                    <select name="status" class="choice-select">
                        <option value="">Semua</option>
                        <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="diblokir" {{ request('status') == 'diblokir' ? 'selected' : '' }}>Diblokir</option>
                    </select>
                </div>

                <div class="col-md-1">
                    <label class="form-label-custom">Urutkan</label>
                    <select name="sort" class="choice-select">
                        <option value="created_at" {{ request('sort') == 'created_at' ? 'selected' : '' }}>Tgl Terdaftar</option>
                        <option value="name" {{ request('sort') == 'name' ? 'selected' : '' }}>Nama (A-Z)</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-maroon w-100">
                        <i class="bi bi-filter-right me-1"></i>Terapkan
                    </button>
                    <a href="{{ url()->current() }}" class="btn btn-light border p-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise fs-5 text-muted"></i>
                    </a>
                </div>
            </form>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <div class="mx-4 mt-3 alert alert-success border-0 shadow-sm rounded-3">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mx-4 mt-3 alert alert-danger border-0 shadow-sm rounded-3">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" width="70">No</th>
                        <th>Informasi Profil</th>
                        <th>Unit / Instansi Asal</th>
                        <th class="text-center">Role</th>
                        <th class="text-end" width="120">Opsi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allUsers as $user)
                    <tr @if($user->diblokir()) style="background:#fff5f5;" @endif>
                        <td class="text-center text-muted fw-bold">
                            {{ $loop->iteration + ($allUsers->currentPage() - 1) * $allUsers->perPage() }}
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-box">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                <div>
                                    <div class="fw-bold text-dark mb-0">{{ $user->name }}</div>
                                    <small class="text-muted"><i class="bi bi-envelope me-1"></i>{{ $user->email }}</small>
                                    @if($user->diblokir())
                                        <div class="mt-1">
                                            <span class="badge bg-danger"><i class="bi bi-slash-circle me-1"></i>DIBLOKIR</span>
                                            <small class="text-danger d-block mt-1">
                                                {{ $user->diblokir_at->translatedFormat('d M Y H:i') }}
                                                @if($user->diblokir_oleh && isset($namaPemblokir[$user->diblokir_oleh])) &middot; oleh {{ $namaPemblokir[$user->diblokir_oleh] }} @endif
                                                @if($user->alasan_blokir) <br>Alasan: {{ $user->alasan_blokir }} @endif
                                            </small>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark small mb-1">{{ $user->mou ? ($user->mou->nama_universitas ?? $user->mou->nama_instansi) : 'Internal RS' }}</div>
                            <span class="badge bg-light text-dark border-0 fw-bold" style="font-size: 9px; letter-spacing: 0.5px;">
                                {{ strtoupper($user->program_studi ?? 'Official') }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($user->role == 'admin')
                                <span class="badge bg-dark rounded-pill px-3 py-2">Administrator</span>
                            @elseif($user->role == 'ruangan')
                                <span class="badge bg-info text-white rounded-pill px-3 py-2">Ka. Ruangan</span>
                            @else
                                <span class="badge bg-light text-dark border rounded-pill px-3 py-2">Mahasiswa</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                {{-- Tombol Edit --}}
                                <button type="button" class="btn btn-sm btn-light text-primary border" 
                                    onclick="openEditModal({{ json_encode($user) }})">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                {{-- Tombol Ganti Password --}}
                                @if($user->role !== 'instansi')
                                <button type="button" class="btn btn-sm btn-light text-warning border" title="Ganti password"
                                    onclick="openPasswordModal({{ $user->id }}, @js($user->name), @js($user->email))">
                                    <i class="bi bi-key-fill"></i>
                                </button>
                                @endif

                                {{-- Tombol Blokir / Buka Blokir --}}
                                @if($user->diblokir())
                                    <form action="{{ route('users.buka_blokir', $user->id) }}" method="POST" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light text-success border" title="Buka blokir"
                                            onclick="return confirm(@js('Buka blokir akun ' . $user->name . '? Akun bisa login dan absen lagi.'))">
                                            <i class="bi bi-unlock-fill"></i>
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-light text-danger border" title="Blokir akun"
                                        onclick="openBlokirModal({{ $user->id }}, @js($user->name), @js($user->email))">
                                        <i class="bi bi-slash-circle"></i>
                                    </button>
                                @endif

                                {{-- Tombol Delete --}}
                                <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light text-danger border" onclick="return confirm(@js('Hapus user ' . $user->name . ' secara permanen?'))">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-database-exclamation display-4 mb-3 d-block opacity-25"></i>
                            <p class="mb-0">Tidak ada data user yang sesuai dengan filter pencarian.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-4 pb-3">{{ $allUsers->links() }}</div>
    </div>
</div>

{{-- MODAL EDIT --}}
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <form id="formEdit" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-0 p-4 pb-0">
                    <h5 class="fw-bold text-maroon"><i class="bi bi-pencil-square me-2"></i>Edit Informasi User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <input type="text" name="name" id="edit_name" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Hak Akses (Role)</label>
                        <select name="role" id="edit_role" class="form-select rounded-3">
                            <option value="admin">Admin Sistem</option>
                            <option value="ruangan">Kepala Ruangan</option>
                            <option value="user">Mahasiswa</option>
                            <option value="instansi">Instansi Mitra</option>
                            <option value="kasir">Kasir</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Asal Kampus / Instansi</label>
                        <select name="mou_id" id="edit_mou">
                            <option value="">— Internal RS / tidak ada —</option>
                            @foreach($instansis as $ins)
                                <option value="{{ $ins->id }}">{{ $ins->nama_universitas ?? $ins->nama_instansi }}</option>
                            @endforeach
                        </select>
                        <div class="form-check mt-2" id="wrap_sync_magang">
                            <input class="form-check-input" type="checkbox" name="sync_magang" value="1" id="edit_sync_magang" checked>
                            <label class="form-check-label small" for="edit_sync_magang">Terapkan juga ke data magang mahasiswa ini (rekap, presensi kampus, sertifikat)</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Program Studi</label>
                        <input type="text" name="program_studi" id="edit_prodi" class="form-control rounded-3">
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-maroon rounded-pill px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL GANTI PASSWORD --}}
<div class="modal fade" id="modalPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <form id="formPassword" method="POST" autocomplete="off">
                @csrf
                @method('PUT')
                <div class="modal-header border-0 p-4 pb-0">
                    <div>
                        <h5 class="fw-bold text-maroon mb-1"><i class="bi bi-key-fill me-2"></i>Ganti Password</h5>
                        <div class="small text-muted"><span id="pw_nama" class="fw-semibold text-dark"></span> &middot; <span id="pw_email"></span></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label small fw-bold">Password baru</label>
                    <div class="input-group mb-1">
                        <input type="text" name="password_baru" id="pw_baru" class="form-control rounded-start-3" minlength="6" maxlength="64" required autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary" id="pw_acak" title="Buat password acak"><i class="bi bi-shuffle"></i> Acak</button>
                        <button type="button" class="btn btn-outline-secondary rounded-end-3" id="pw_salin" title="Salin"><i class="bi bi-clipboard"></i></button>
                    </div>
                    <div class="form-text mb-3">Minimal 6 karakter. Password terlihat agar mudah disampaikan ke mahasiswa.</div>
                    <label class="form-label small fw-bold">Ulangi password baru</label>
                    <input type="text" name="password_baru_confirmation" id="pw_ulang" class="form-control rounded-3" minlength="6" maxlength="64" required autocomplete="new-password">
                    <div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Setelah disimpan, password lama tidak berlaku lagi. Minta mahasiswa menggantinya sendiri lewat menu <b>Ganti Password</b>.</div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-maroon rounded-pill px-4">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL BLOKIR AKUN --}}
<div class="modal fade" id="modalBlokir" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <form id="formBlokir" method="POST">
                @csrf
                <div class="modal-header border-0 p-4 pb-0">
                    <div>
                        <h5 class="fw-bold text-danger mb-1"><i class="bi bi-slash-circle me-2"></i>Blokir Akun</h5>
                        <div class="small text-muted"><span id="blk_nama" class="fw-semibold text-dark"></span> &middot; <span id="blk_email"></span></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label small fw-bold">Alasan blokir</label>
                    <textarea name="alasan_blokir" id="blk_alasan" class="form-control rounded-3" rows="3" maxlength="255" required
                        placeholder="Contoh: dugaan absen dari luar rumah sakit (Fake GPS)"></textarea>
                    <div class="form-text">Alasan ini ikut ditampilkan ke pemilik akun saat ia mencoba login atau absen.</div>
                    <div class="alert alert-light border small mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>Setelah diblokir, akun <b>tidak bisa login</b>, semua sesi yang sedang terbuka ikut keluar,
                        dan <b>kartu absennya ditolak</b>. Data akun, magang, dan riwayat absen <b>tidak dihapus</b>. Blokir bisa dibuka kapan saja lewat tombol <i class="bi bi-unlock-fill text-success"></i>.
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4"><i class="bi bi-slash-circle me-1"></i>Blokir Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Choices.js JS -->
<script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const elements = document.querySelectorAll('.choice-select');
        elements.forEach(el => {
            new Choices(el, {
                searchEnabled: true,
                itemSelectText: '',
                shouldSort: false,
                allowHTML: true,
            });
        });
    });

    let editMouChoices = null;
    document.addEventListener('DOMContentLoaded', function () {
        editMouChoices = new Choices(document.getElementById('edit_mou'), { searchEnabled: true, itemSelectText: '', shouldSort: false, searchResultLimit: 30, allowHTML: false });
    });

    function openEditModal(user) {
        const modal = new bootstrap.Modal(document.getElementById('modalEdit'));
        
        // Update Action URL (Sesuaikan dengan route name kamu)
        document.getElementById('formEdit').action = `/users/${user.id}`;
        
        // Isi Data ke Form
        document.getElementById('edit_name').value = user.name;
        document.getElementById('edit_email').value = user.email;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_prodi').value = user.program_studi || '';
        if (editMouChoices) editMouChoices.setChoiceByValue(user.mou_id ? String(user.mou_id) : '');
        document.getElementById('wrap_sync_magang').style.display = user.role === 'user' ? '' : 'none';
        
        modal.show();
    }

    function openBlokirModal(id, nama, email) {
        document.getElementById('formBlokir').action = `/users/${id}/blokir`;
        document.getElementById('blk_nama').textContent = nama;
        document.getElementById('blk_email').textContent = email;
        document.getElementById('blk_alasan').value = '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBlokir')).show();
    }

    function openPasswordModal(id, nama, email) {
        document.getElementById('formPassword').action = `/users/${id}/password`;
        document.getElementById('pw_nama').textContent = nama;
        document.getElementById('pw_email').textContent = email;
        document.getElementById('pw_baru').value = '';
        document.getElementById('pw_ulang').value = '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPassword')).show();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const baru = document.getElementById('pw_baru'), ulang = document.getElementById('pw_ulang');
        document.getElementById('pw_acak').addEventListener('click', function () {
            const huruf = 'abcdefghjkmnpqrstuvwxyz23456789';
            const acak = new Uint32Array(8);
            crypto.getRandomValues(acak);
            const pw = Array.from(acak, n => huruf[n % huruf.length]).join('');
            baru.value = pw; ulang.value = pw;
        });
        document.getElementById('pw_salin').addEventListener('click', function () {
            if (baru.value && navigator.clipboard) navigator.clipboard.writeText(baru.value);
        });
        document.getElementById('formPassword').addEventListener('submit', function (e) {
            if (baru.value !== ulang.value) { e.preventDefault(); alert('Konfirmasi password tidak sama.'); }
        });
    });
</script>
@endsection