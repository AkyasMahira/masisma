@extends('layouts.app')

@section('title', 'ID Card ' . $mahasiswa->nm_mahasiswa)

@section('content')
@include('mahasiswa._id_card_style')
<div class="container-fluid py-3">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('instansi.dashboard') }}" class="btn btn-light border mb-3"><i class="bi bi-arrow-left me-1"></i> Kembali</a>

    <div class="text-center">
        <h5 class="fw-bold mb-1" style="color:#7c1316;"><i class="bi bi-person-badge me-1"></i>ID Card Peserta Magang</h5>
        <p class="text-muted small mb-3">{{ $mahasiswa->nm_mahasiswa }} · {{ $mahasiswa->prodi ?: '-' }}</p>

        @if($mahasiswa->share_token)
            <div class="p-4 d-inline-block rounded-4" style="background:#f1f5f9;">
                @include('mahasiswa._id_card', ['mahasiswa' => $mahasiswa, 'instansiName' => $instansiName])
            </div>
            <div class="mt-3">
                <button type="button" id="btnUnduhIdCard" class="btn rounded-pill px-4 text-white fw-semibold" style="background:#7c1316;">
                    <i class="bi bi-download me-2"></i>Unduh ID Card (PNG)
                </button>
                @if(!$mahasiswa->foto_path)
                    <div class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>Pas foto belum ada — unggah lewat tombol <b>Ubah</b> di daftar peserta.</div>
                @endif
            </div>
        @else
            <div class="alert alert-warning d-inline-block"><i class="bi bi-exclamation-triangle me-1"></i>Link absen / QR mahasiswa ini belum dibuat, jadi ID card belum bisa dibuat. Hubungi admin diklat.</div>
        @endif
    </div>
</div>

<script src="{{ asset('vendor/cdn/cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js') }}"></script>
<script>
document.getElementById('btnUnduhIdCard')?.addEventListener('click', function () {
    var btn = this; btn.disabled = true;
    html2canvas(document.getElementById('captureArea'), { scale: 3, backgroundColor: null, useCORS: true }).then(function (canvas) {
        var a = document.createElement('a');
        a.download = @json('ID-Card-' . \Illuminate\Support\Str::slug($mahasiswa->nm_mahasiswa) . '.png');
        a.href = canvas.toDataURL('image/png');
        a.click();
    }).finally(function () { btn.disabled = false; });
});
</script>
@endsection
