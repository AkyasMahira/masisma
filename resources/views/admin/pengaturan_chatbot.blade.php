@extends('layouts.app')

@section('title', 'Pengaturan Chatbot')

@section('content')
<div class="pe-wrap">
    <div class="pe-head">
        <div class="pe-ikon"><i class="bi bi-robot"></i></div>
        <div>
            <h1>Pengaturan Asisten Chat (Sindi &amp; Dika)</h1>
            <p>Token Google Gemini untuk asisten chat yang muncul di semua dashboard: admin, kasir, karu, mahasiswa, dan kampus.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex gap-2"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div></div>
    @endif

    <div class="pe-status">
        <div><span>Status</span><b class="{{ $aktif && $adaToken ? 'text-success' : 'text-danger' }}">{{ !$adaToken ? 'Token belum ada' : ($aktif ? 'Aktif' : 'Dinonaktifkan') }}</b></div>
        <div><span>Token</span><b>{{ $tokenSamar ?? '—' }}</b></div>
        <div><span>Model</span><b>{{ $model }}</b></div>
        <div><span>Sumber</span><b>{{ $sumber === 'aplikasi' ? 'Diatur dari aplikasi' : ($sumber === '.env' ? 'File .env' : '—') }}</b>
            @if ($diubahAt)<small>{{ \Carbon\Carbon::parse($diubahAt)->translatedFormat('d M Y H:i') }}{{ $pengubah ? ' · ' . $pengubah : '' }}</small>@endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('admin.pengaturan_chatbot.update') }}" class="pe-card" autocomplete="off">
                @csrf @method('PUT')
                <h2><i class="bi bi-key me-1"></i> Token &amp; Model</h2>

                <div class="mb-3">
                    <label class="form-label" for="token">API Key Gemini</label>
                    <div class="input-group">
                        <input type="password" id="token" name="token" class="form-control @error('token') is-invalid @enderror" placeholder="AIza..." autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary" id="lihatToken" title="Tampilkan"><i class="bi bi-eye"></i></button>
                        @error('token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-text">{{ $adaToken ? 'Kosongkan bila hanya mengganti model atau status.' : 'Belum ada token tersimpan.' }} Token disimpan terenkripsi.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="model">Model <span class="text-danger">*</span></label>
                    <input type="text" id="model" name="model" value="{{ old('model', $model) }}" class="form-control @error('model') is-invalid @enderror" required>
                    @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Default: <code>{{ \App\Support\PengaturanChatbot::MODEL_DEFAULT }}</code></div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="aktif" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1" {{ old('aktif', $aktif) ? 'checked' : '' }}>
                    <label class="form-check-label" for="aktif">Asisten chat aktif untuk semua pengguna</label>
                </div>
                <button class="btn pe-btn w-100" type="submit"><i class="bi bi-shield-check me-1"></i> Uji Token &amp; Simpan</button>
                <div class="form-text text-center mt-2">Sistem mengirim pesan uji ke Gemini dulu. Bila ditolak, pengaturan lama tetap dipakai.</div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="pe-card pe-panduan">
                <h2><i class="bi bi-question-circle me-1"></i> Cara mendapatkan token</h2>
                <ol>
                    <li>Login akun Google kantor di <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a>.</li>
                    <li>Klik <b>Create API key</b>, pilih/buat project.</li>
                    <li>Salin key (diawali <code>AIza</code>) dan tempel di kolom API Key.</li>
                </ol>
                <p class="mb-0 small text-muted">Asisten hanya diberi data milik akun yang sedang login (mahasiswa: data dirinya; karu: ruangannya; kampus: mahasiswanya; admin: ringkasan sistem).</p>
            </div>

            <div class="pe-card mt-3">
                <h2><i class="bi bi-gender-ambiguous me-1"></i> Belum isi jenis kelamin</h2>
                @if ($belumJk->isEmpty())
                    <p class="mb-0 small text-success">Semua akun sudah mengisi jenis kelamin.</p>
                @else
                    <ul class="small mb-2 ps-3">
                        @foreach ($belumJk as $role => $total)
                            <li>{{ ['user' => 'Mahasiswa', 'ruangan' => 'Karu', 'instansi' => 'Kampus', 'admin' => 'Admin', 'kasir' => 'Kasir'][$role] ?? ucfirst($role) }}: <b>{{ $total }}</b> akun</li>
                        @endforeach
                    </ul>
                    <p class="mb-0 small text-muted">Mereka melihat peringatan di dashboard sampai memilih. Laki-laki ditemani <b>Dika</b>, perempuan ditemani <b>Sindi</b>.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .pe-wrap { max-width: 1000px; margin: 8px auto 24px; }
    .pe-head { display: flex; gap: 14px; align-items: center; margin-bottom: 18px; }
    .pe-head h1 { font-size: 1.3rem; font-weight: 700; margin: 0; }
    .pe-head p { margin: 2px 0 0; color: #777; font-size: .9rem; }
    .pe-ikon { width: 48px; height: 48px; flex: 0 0 48px; border-radius: 12px; background: #fcf0f1; color: #7c1316; display: grid; place-items: center; font-size: 1.4rem; }
    .pe-status { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; margin-bottom: 16px; }
    .pe-status > div { background: #fff; border: 1px solid #f1e4e4; border-radius: 12px; padding: 10px 14px; min-width: 0; }
    .pe-status span { display: block; font-size: .75rem; color: #888; }
    .pe-status b { display: block; font-size: .92rem; word-break: break-all; }
    .pe-status small { color: #999; font-size: .72rem; }
    .pe-card { background: #fff; border: 1px solid #f1e4e4; border-radius: 16px; padding: 20px; box-shadow: 0 6px 24px rgba(124, 19, 22, .06); }
    .pe-card h2 { font-size: 1rem; font-weight: 700; margin-bottom: 14px; color: #7c1316; }
    .pe-card .form-label { font-weight: 600; font-size: .88rem; }
    .pe-btn { background: #7c1316; color: #fff; font-weight: 600; padding: 10px; border-radius: 10px; }
    .pe-btn:hover { background: #a3191d; color: #fff; }
    .pe-panduan ol { padding-left: 18px; font-size: .88rem; margin-bottom: 10px; }
    .pe-panduan li { margin-bottom: 4px; }
    .form-check-input:checked { background-color: #7c1316; border-color: #7c1316; }
</style>
@endpush

@push('scripts')
<script>
    document.getElementById('lihatToken').addEventListener('click', function () {
        var i = document.getElementById('token'), t = i.type === 'password';
        i.type = t ? 'text' : 'password';
        this.innerHTML = t ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
</script>
@endpush
