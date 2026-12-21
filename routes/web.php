<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LinktreeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\AdminOrientasiController;
use App\Http\Controllers\PraPenelitianController;
use App\Http\Controllers\PelatihanController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\KonsultasiController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\SuratBalasanController;
use App\Http\Controllers\SuratPenelitianController;
use App\Http\Controllers\RoomSequenceController;
use App\Http\Controllers\MouController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PresentasiController;
use App\Http\Controllers\ProgresController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\RoomScheduleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CorporateInstructorController;
use App\Http\Controllers\OrientasiController;
use App\Http\Controllers\DispensasiController;
use App\Http\Controllers\ShiftScheduleController;
use App\Http\Controllers\CustomFormController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MasterInstansiController;
use App\Http\Controllers\MasterRuanganController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\RoomShiftController;
use App\Http\Controllers\KegiatanPesertaController;
use App\Http\Controllers\PenilaianSettingController;
use App\Http\Controllers\InputNilaiTeoriController;
use App\Http\Controllers\FasilitatorPenilaianController;
use App\Http\Controllers\RekapPenilaianController;

// Route Pendaftaran Pelatihan Eksternal (Publik)
Route::get('/daftar-kegiatan/{id}', [KegiatanPesertaController::class, 'publicDaftarForm'])->name('public.kegiatan.daftar');
Route::post('/daftar-kegiatan/{id}', [KegiatanPesertaController::class, 'submitDaftarPublic'])->name('public.kegiatan.daftar.submit')->middleware('throttle:10,1');

// Penilaian Fasilitator (Publik): token -> materi -> peserta -> form
Route::get('/penilaian-fasilitator/{token}', [FasilitatorPenilaianController::class, 'formPenilaian'])
    ->name('fasilitator.penilaian.index');
Route::get('/penilaian-fasilitator/{token}/materi/{materi_id}', [FasilitatorPenilaianController::class, 'daftarPeserta'])
    ->name('fasilitator.penilaian.materi');
Route::get('/penilaian-fasilitator/{token}/materi/{materi_id}/peserta/{peserta_id}', [FasilitatorPenilaianController::class, 'showFormPeserta'])
    ->name('fasilitator.penilaian.form');
Route::post('/penilaian-fasilitator/{token}/materi/{materi_id}/peserta/{peserta_id}', [FasilitatorPenilaianController::class, 'submitPenilaian'])
    ->name('fasilitator.penilaian.submit')->middleware('throttle:60,1');

Route::get('/invoice/print/{token}', [InvoiceController::class, 'publicPrint'])->name('public.invoice.print');
Route::get('/pay/{token}', [InvoiceController::class, 'publicPayment'])->name('public.invoice.pay');
Route::post('/pay/{token}', [InvoiceController::class, 'submitPayment'])->name('public.invoice.submit')->middleware('throttle:10,1');
Route::get('/v/{slug}', [LinktreeController::class, 'showPublic'])->name('linktree.view');
Route::get('/formst/{slug}/download-bukti/{response_id}', [CustomFormController::class, 'downloadPDF'])->name('forms.public.download_pdf');
Route::get('/forms/{slug}/sukses', [CustomFormController::class, 'showSuccess'])->name('forms.public.success');
Route::get('/forms/{slug}', [CustomFormController::class, 'showPublic'])->name('forms.public.show');
Route::post('/forms/{slug}', [CustomFormController::class, 'submitPublic'])->name('forms.public.submit')->middleware('throttle:20,1');
Route::view('/sosmed', 'public.sosmed')->name('sosmed');
Route::get('/galeri', [\App\Http\Controllers\GaleriController::class, 'publik'])->name('galeri.publik');
Route::get('/', [PublicController::class, 'landing'])->name('landing');
// Chatbot halaman depan (publik). Batas per sesi & harian diatur di controller (bukan per IP: 1 NAT).
Route::post('/chatbot', [\App\Http\Controllers\ChatbotPublikController::class, 'kirim'])->name('chatbot.ask');
Route::post('/chatbot/reset', [\App\Http\Controllers\ChatbotPublikController::class, 'reset'])->name('chatbot.reset');

// Evaluasi Publik (kritik, saran & IKM diklat) - dari landing
Route::get('/evaluasi', [\App\Http\Controllers\EvaluasiController::class, 'publicForm'])->name('evaluasi.public.form');
Route::get('/evaluasi/terima-kasih', [\App\Http\Controllers\EvaluasiController::class, 'terimaKasih'])->name('evaluasi.public.terimakasih');
Route::post('/evaluasi', [\App\Http\Controllers\EvaluasiController::class, 'publicStore'])->name('evaluasi.public.store')->middleware('throttle:10,1');
// Evaluasi per pelatihan & per penelitian (link bertoken, tanpa login)
Route::get('/evaluasi/pelatihan/{kegiatan}/{token}', [\App\Http\Controllers\EvaluasiController::class, 'formPelatihan'])->name('evaluasi.pelatihan.form');
Route::post('/evaluasi/pelatihan/{kegiatan}/{token}', [\App\Http\Controllers\EvaluasiController::class, 'storePelatihan'])->name('evaluasi.pelatihan.store');
Route::get('/evaluasi/penelitian/{pra}/{token}', [\App\Http\Controllers\EvaluasiController::class, 'formPenelitian'])->name('evaluasi.penelitian.form');
Route::post('/evaluasi/penelitian/{pra}/{token}', [\App\Http\Controllers\EvaluasiController::class, 'storePenelitian'])->name('evaluasi.penelitian.store');
// Evaluasi narasumber (fasilitator) per pelatihan
Route::get('/evaluasi/narasumber/{kegiatan}/{token}', [\App\Http\Controllers\EvaluasiNarasumberController::class, 'form'])->name('evaluasi.narasumber.form');
Route::post('/evaluasi/narasumber/{kegiatan}/{token}', [\App\Http\Controllers\EvaluasiNarasumberController::class, 'store'])->name('evaluasi.narasumber.store')->middleware('throttle:10,1');
Route::get('/forgot-password', [AuthController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:5,1');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update')->middleware('throttle:10,1');
// Halaman cek/input data pelatihan versi lama (tabel lokal) sudah diganti Database SDM via API -> dialihkan ke beranda
Route::redirect('/cek-data-pelatihan', '/')->name('public.pelatihan.index');
Route::redirect('/input-data-pelatihan/{pelatihan}/edit', '/')->name('public.pelatihan.edit');
Route::redirect('/input-data-pelatihan/{pelatihan}', '/')->name('public.pelatihan.update');
Route::get('/mou-publik', [MouController::class, 'publicIndex'])->name('mou.public_index');
Route::get('/input-data-mou/create', [MouController::class, 'publicCreate'])->name('public.mou.create');
Route::post('/input-data-mou', [MouController::class, 'publicStore'])->name('public.mou.store')->middleware('throttle:5,1');
Route::get('/penilaian/{token}', [PresentasiController::class, 'formPenilaian'])->name('ci.penilaian');
Route::post('/penilaian/{token}', [PresentasiController::class, 'submitPenilaian'])->name('ci.submit-penilaian')->middleware('throttle:20,1');
// Verifikasi keaslian surat penelitian (QR)
Route::get('/surat/verifikasi/{kode}', [SuratPenelitianController::class, 'verifikasi'])->name('surat.verifikasi');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/register', [AuthController::class, 'register'])->name('register.post')->middleware('throttle:5,1');
Route::get('/daftar/ruangan', [AuthController::class, 'ruanganTersedia'])->name('register.ruangan');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/sertifikat/download/{token}', [AbsensiController::class, 'generateSertifikatPublik'])->name('sertifikat.download');
Route::get('/validasi-sertifikat/{token}', [AbsensiController::class, 'validasiSertifikat'])->name('sertifikat.validasi');
Route::get('/kegiatan/absen/{token}', [KegiatanController::class, 'publicFormAbsen'])->name('public.kegiatan.absen');
Route::post('/kegiatan/absen/{token}', [KegiatanController::class, 'submitAbsen'])->name('public.kegiatan.absen.submit')->middleware('throttle:30,1');
Route::get('/sertifikat/peserta/{id}/{hash}', [KegiatanPesertaController::class, 'publicSertifikat'])->name('public.sertifikat.peserta');

// ROUTE ABSENSI (PUBLIK - TANPA LOGIN)
Route::get('/absensi/{token}', [AbsensiController::class, 'card'])->name('absensi.card');
Route::post('/absensi/{token}/toggle', [AbsensiController::class, 'toggle'])->name('absensi.toggle');
Route::post('/absensi/{token}/register-device', [AbsensiController::class, 'registerDevice'])->name('absensi.register_device');
Route::post('/absensi/{token}/daftar-wajah', [AbsensiController::class, 'daftarWajah'])->name('absensi.daftar_wajah');
Route::post('/absensi/{token}/pindah-perangkat', [AbsensiController::class, 'pindahPerangkat'])->name('absensi.pindah_perangkat');
Route::post('/absensi/{token}/lapor-kamera', [AbsensiController::class, 'laporKamera'])->name('absensi.lapor_kamera');
Route::post('/absensi/{token}/pesan-dibaca', [AbsensiController::class, 'pesanDibaca'])->name('absensi.pesan_dibaca');
Route::post('/pesan-admin/dibaca', function () {
    foreach (\App\Models\Mahasiswa::where('user_id', auth()->id())->pluck('id') as $id) \App\Support\PesanMahasiswa::tandaiDibaca((int) $id);
    return response()->json(['ok' => true]);
})->middleware('auth')->name('pesan_admin.dibaca');
Route::get('/absensi/foto-wajah/{absensi}', [AbsensiController::class, 'fotoWajah'])->middleware('auth')->name('absensi.foto_wajah');
Route::get('/absensi/wajah-terdaftar/{wajah}', [AbsensiController::class, 'fotoWajahTerdaftar'])->middleware('auth')->name('absensi.foto_wajah_terdaftar');
// Self-service backdate pulang DINONAKTIFKAN: lupa pulang wajib lewat Dispensasi Lupa Pulang (ACC Karu = 90%).
// Route::post('/absensi/{token}/backdate-pulang', [AbsensiController::class, 'backdatePulang'])->name('absensi.backdate_pulang');

// =========================================================================
// 1. ROUTES UNTUK USER LOGIN (UMUM)
// =========================================================================
Route::middleware(['auth'])->group(function () {
    // Asisten chat Sindi/Dika (semua role yang login). Throttle per akun (semua user lewat 1 NAT IP).
    Route::post('/asisten/kirim', [\App\Http\Controllers\AsistenChatController::class, 'kirim'])->name('asisten.kirim')->middleware('throttle:15,1');
    Route::post('/asisten/reset', [\App\Http\Controllers\AsistenChatController::class, 'reset'])->name('asisten.reset');
    Route::post('/akun/jenis-kelamin', [\App\Http\Controllers\AsistenChatController::class, 'simpanJenisKelamin'])->name('akun.jenis_kelamin');
    // Lonceng notifikasi (semua role)
    Route::get('/notifikasi', [\App\Http\Controllers\NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/ringkas', [\App\Http\Controllers\NotifikasiController::class, 'ringkas'])->name('notifikasi.ringkas')->middleware('throttle:30,1');
    Route::get('/notifikasi/{notifikasi}/buka', [\App\Http\Controllers\NotifikasiController::class, 'buka'])->whereNumber('notifikasi')->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [\App\Http\Controllers\NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca_semua');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Ganti password akun sendiri
    Route::get('/akun/ganti-password', [AuthController::class, 'showGantiPassword'])->name('akun.password');
    Route::put('/akun/ganti-password', [AuthController::class, 'gantiPassword'])->name('akun.password.update')->middleware('throttle:10,1');

    // Evaluasi magang (wajib sebelum unduh sertifikat)
    Route::get('/evaluasi-magang', [\App\Http\Controllers\EvaluasiController::class, 'magangForm'])->name('evaluasi.magang.form');
    Route::post('/evaluasi-magang', [\App\Http\Controllers\EvaluasiController::class, 'magangStore'])->name('evaluasi.magang.store');
    // Evaluasi Saya (mahasiswa): layanan RSUD + tiap ruangan/karu tempat praktik
    Route::get('/evaluasi-saya', [\App\Http\Controllers\EvaluasiController::class, 'mahasiswaIndex'])->name('evaluasi.mahasiswa.index');
    Route::get('/evaluasi-ruangan/{mahasiswa}/{ruangan}', [\App\Http\Controllers\EvaluasiController::class, 'karuForm'])->whereNumber(['mahasiswa', 'ruangan'])->name('evaluasi.karu.form');
    Route::post('/evaluasi-ruangan/{mahasiswa}/{ruangan}', [\App\Http\Controllers\EvaluasiController::class, 'karuStore'])->whereNumber(['mahasiswa', 'ruangan'])->name('evaluasi.karu.store')->middleware('throttle:10,1');
    // Lapor ke Diklat (mahasiswa) — rahasia, hanya dibaca Tim Diklat
    Route::get('/lapor-diklat', [\App\Http\Controllers\LaporanMahasiswaController::class, 'saya'])->name('laporan.saya');
    Route::post('/lapor-diklat', [\App\Http\Controllers\LaporanMahasiswaController::class, 'store'])->name('laporan.store');
    Route::get('/lapor-diklat/{id}/lampiran', [\App\Http\Controllers\LaporanMahasiswaController::class, 'lampiran'])->whereNumber('id')->name('laporan.lampiran');
    Route::get('/mahasiswa/{id}/rolling', [MahasiswaController::class, 'editRolling'])->name('mahasiswa.rolling.edit')->middleware('admin');
    Route::put('/mahasiswa/{id}/rolling', [MahasiswaController::class, 'updateRolling'])->name('mahasiswa.rolling.update')->middleware('admin');
    Route::get('/room-sequences/{id}/manage-shift', [ShiftScheduleController::class, 'manage'])->name('shift_schedule.manage');
    Route::post('/room-sequences/{id}/manage-shift', [ShiftScheduleController::class, 'store'])->name('shift_schedule.store');
    Route::post('/room-sequences/{id}/rentang', [ShiftScheduleController::class, 'updateRentang'])->name('shift_schedule.rentang');
    Route::prefix('pengajuan')->name('pengajuan.')->group(function () {
        Route::get('/', [PengajuanController::class, 'index'])->name('index');
        Route::get('/detail/{jenis}', [PengajuanController::class, 'detail'])->name('detail');
        Route::post('/pra', [PengajuanController::class, 'ajukanPra'])->name('pra');
        Route::post('/magang', [PengajuanController::class, 'ajukanMagang'])->name('magang');
        Route::post('/{pengajuan}/upload-bukti', [PengajuanController::class, 'uploadBuktiPembayaran'])->name('upload-bukti');
        Route::get('/{pengajuan}/surat/{jenis}', [SuratPenelitianController::class, 'mahasiswa'])->name('surat')->whereIn('jenis', ['balasan', 'pengantar', 'selesai', 'sertifikat']);
        Route::delete('/{pengajuan}', [PengajuanController::class, 'destroy'])->name('destroy');
    });
    Route::prefix('/room_sequences')->name('room_sequences.')->group(function () {
        Route::get('/', [RoomSequenceController::class, 'index'])->name('index');
        Route::get('/create', [RoomSequenceController::class, 'create'])->name('create');
        Route::post('/', [RoomSequenceController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [RoomSequenceController::class, 'edit'])->name('edit');
        Route::put('/{id}', [RoomSequenceController::class, 'update'])->name('update');
        Route::delete('/{id}', [RoomSequenceController::class, 'destroy'])->name('destroy');
    });
    Route::middleware(['magang'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/dashboard', [MahasiswaController::class, 'dashboard'])->name('dashboard');
        Route::get('/ruangan-info/{id}', [MahasiswaController::class, 'getRuanganInfo'])->name('ruangan.info');
        Route::get('/search/universitas', [MahasiswaController::class, 'searchUniversitas'])->name('search.universitas');
        Route::get('/{mahasiswa}/edit', [MahasiswaController::class, 'edit'])->name('edit');
        Route::put('/{mahasiswa}', [MahasiswaController::class, 'update'])->name('update');
        Route::get('/create', [MahasiswaController::class, 'create'])->name('create');
        Route::post('/', [MahasiswaController::class, 'store'])->name('store');
        Route::get('/booking-kuota', [MahasiswaController::class, 'bookingKuota'])->name('booking.kuota');
        Route::patch('/{id}/approve-id-card', [MahasiswaController::class, 'approveIdCard'])->name('approve_id_card')->middleware('admin');
        Route::get('/dispensasi/template', [DispensasiController::class, 'downloadTemplate'])->name('dispensasi.template');
        Route::get('/dispensasi', [DispensasiController::class, 'index'])->name('dispensasi.index');
        Route::get('/dispensasi/create', [DispensasiController::class, 'create'])->name('dispensasi.create');
        Route::post('/dispensasi', [DispensasiController::class, 'store'])->name('dispensasi.store');
    });
    Route::middleware(['pra'])->prefix('pra-penelitian')->name('pra-penelitian.')->group(function () {
        Route::get('/create', [PraPenelitianController::class, 'create'])->name('create');
        Route::post('/', [PraPenelitianController::class, 'store'])->name('store');
    });
    Route::prefix('konsultasi')->name('konsultasi.')->group(function () {
        Route::get('/', [KonsultasiController::class, 'index'])->name('index');
        Route::post('/', [KonsultasiController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [KonsultasiController::class, 'edit'])->name('edit');
        Route::put('/{id}', [KonsultasiController::class, 'update'])->name('update');
        Route::delete('/{id}', [KonsultasiController::class, 'destroy'])->name('destroy');
    });
    Route::prefix('presentasi')->name('presentasi.')->group(function () {
        Route::get('/', [PresentasiController::class, 'show'])->name('show');
        Route::post('/{id}/upload-ppt', [PresentasiController::class, 'uploadPpt'])->name('upload-ppt');
        Route::post('/{id}/upload-laporan', [PresentasiController::class, 'uploadLaporan'])->name('upload-laporan');
        Route::get('/{id}/sertifikat/{nama_anggota}', [PresentasiController::class, 'downloadSertifikatAnggota'])->name('download-sertifikat');
        Route::get('/{id}/surat-selesai/{nama_anggota}', [PresentasiController::class, 'downloadSuratSelesaiAnggota'])->name('download-surat-selesai');
    });
    Route::get('/orientasi', [OrientasiController::class, 'index'])->name('orientasi.index');
    Route::post('/orientasi/start', [OrientasiController::class, 'startPreTest'])->name('orientasi.start');
    Route::get('/orientasi/pre-test', [OrientasiController::class, 'showPreTest'])->name('orientasi.pre');
    Route::post('/orientasi/pre-test', [OrientasiController::class, 'submitPreTest'])->name('orientasi.pre.submit');
    Route::get('/orientasi/post-test', [OrientasiController::class, 'showPostTest'])->name('orientasi.post');
    Route::post('/orientasi/post-test', [OrientasiController::class, 'submitPostTest'])->name('orientasi.post.submit');
    Route::get('/orientasi/sertifikat', [OrientasiController::class, 'sertifikat'])->name('orientasi.sertifikat');
    Route::get('/orientasi/sertifikat/{id}/unduh', [OrientasiController::class, 'unduhSertifikat'])->name('orientasi.sertifikat.unduh');
    Route::post('/orientasi/complete/{id}', [OrientasiController::class, 'completeMaterial'])->name('orientasi.complete');
    Route::get('/orientasi/materi/{id}', [OrientasiController::class, 'showMaterial'])->name('orientasi.materi.show');
    Route::post('/orientasi/materi/{id}/complete', [OrientasiController::class, 'completeMaterial'])->name('orientasi.materi.complete');
});

Route::middleware(['auth', 'admin.kasir'])->prefix('admin/invoices')->name('admin.invoices.')->group(function () {
    Route::get('/', [InvoiceController::class, 'index'])->name('index');
    Route::get('/create', [InvoiceController::class, 'create'])->name('create');
    Route::post('/', [InvoiceController::class, 'store'])->name('store');
    Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])->name('edit');
    Route::put('/{invoice}', [InvoiceController::class, 'update'])->name('update');
    Route::delete('/{invoice}', [InvoiceController::class, 'destroy'])->name('destroy');
    Route::get('/report', [InvoiceController::class, 'report'])->name('report');
    Route::get('/{invoice}/print', [InvoiceController::class, 'print'])->name('print');
    Route::patch('/{invoice}/update-status', [InvoiceController::class, 'updateStatus'])->name('updateStatus');
    Route::patch('/{invoice}/verify', [InvoiceController::class, 'verify'])->name('verify');
});

// =========================================================================
// 2. ROUTES KHUSUS ADMIN
// =========================================================================
Route::middleware(['auth', 'admin'])->group(function () {
    // Cari sertifikat peserta lintas kegiatan
    Route::get('/admin/cari-sertifikat', [\App\Http\Controllers\KegiatanPesertaController::class, 'cariSertifikat'])->name('admin.cari_sertifikat');
    Route::post('/admin/cari-sertifikat/{id}/nama', [\App\Http\Controllers\KegiatanPesertaController::class, 'updateNamaPeserta'])->name('admin.cari_sertifikat.nama');

    // Galeri (admin kelola; publik di /galeri)
    Route::prefix('admin/galeri')->name('admin.galeri.')->group(function () {
        Route::get('/', [\App\Http\Controllers\GaleriController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\GaleriController::class, 'store'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\GaleriController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\GaleriController::class, 'destroy'])->name('destroy');
    });

    // Laporan penilaian lintas ruangan (tabel berfilter + unduh CSV)
    Route::get('/admin/laporan-penilaian', [\App\Http\Controllers\LaporanPenilaianController::class, 'laporan'])->name('admin.laporan_penilaian');

    // Setup indikator penilaian per ruangan (admin memilih ruangan)
    Route::get('/admin/setup-penilaian', [\App\Http\Controllers\LaporanPenilaianController::class, 'setupPenilaian'])->name('admin.setup_penilaian');
    Route::post('/admin/setup-penilaian', [\App\Http\Controllers\LaporanPenilaianController::class, 'syncPenilaian'])->name('admin.setup_penilaian.sync');
    Route::post('/admin/setup-penilaian/standar', [\App\Http\Controllers\LaporanPenilaianController::class, 'standarPenilaian'])->name('admin.setup_penilaian.standar');

    Route::get('/admin/evaluasi-institusi', [DashboardController::class, 'evaluasiInstitusi'])->name('admin.evaluasi_institusi');
    Route::delete('/admin/hapus-nilai-magang/{mahasiswa_id}/{ruangan_id}', [DashboardController::class, 'hapusNilai'])->name('admin.hapus_nilai_magang');


    // TNA (Analisis Kebutuhan Pelatihan) — rekap form Kepala Ruang & matriks pelatihan wajib
    Route::get('/admin/tna', [\App\Http\Controllers\TnaController::class, 'adminIndex'])->name('admin.tna.index');
    Route::get('/admin/tna/rekap-usulan', [\App\Http\Controllers\TnaController::class, 'adminRekapUsulan'])->name('admin.tna.rekap');
    Route::get('/admin/tna/matriks', [\App\Http\Controllers\TnaController::class, 'adminMatriks'])->name('admin.tna.matriks');
    Route::post('/admin/tna/matriks', [\App\Http\Controllers\TnaController::class, 'adminMatriksSimpan'])->name('admin.tna.matriks.simpan');
    Route::get('/admin/tna/{id}', [\App\Http\Controllers\TnaController::class, 'adminShow'])->whereNumber('id')->name('admin.tna.show');
    Route::post('/admin/tna/{id}/kembalikan', [\App\Http\Controllers\TnaController::class, 'adminKembalikan'])->whereNumber('id')->name('admin.tna.kembalikan');
    Route::post('/admin/mahasiswa/{id}/update-nilai-ruangan', [MahasiswaController::class, 'updateNilaiRuangan'])->name('admin.mahasiswa.update_nilai_ruangan');
    Route::get('/admin/orientasi/sertifikat-user/{user_id}', [OrientasiController::class, 'cetakSertifikat'])->name('admin.orientasi.sertifikat_user');

    Route::prefix('admin/master-instansi')->name('admin.master_instansi.')->group(function () {
        Route::get('/', [MasterInstansiController::class, 'index'])->name('index');
        Route::get('/create', [MasterInstansiController::class, 'create'])->name('create');
        Route::post('/', [MasterInstansiController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [MasterInstansiController::class, 'edit'])->name('edit');
        Route::put('/{id}', [MasterInstansiController::class, 'update'])->name('update');
        Route::delete('/{id}', [MasterInstansiController::class, 'destroy'])->name('destroy');
        Route::post('/import', [MasterInstansiController::class, 'import'])->name('import');
    });

    Route::prefix('admin/master-ruangan')->name('admin.master_ruangan.')->group(function () {
        Route::get('/', [MasterRuanganController::class, 'index'])->name('index');
        Route::get('/create', [MasterRuanganController::class, 'create'])->name('create');
        Route::post('/', [MasterRuanganController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [MasterRuanganController::class, 'edit'])->name('edit');
        Route::put('/{id}', [MasterRuanganController::class, 'update'])->name('update');
        Route::delete('/{id}', [MasterRuanganController::class, 'destroy'])->name('destroy');
        Route::post('/import', [MasterRuanganController::class, 'import'])->name('import');
    });

    Route::prefix('admin/api/export')->name('admin.api.export.')->group(function () {
        Route::get('/presensi-kampus', [AbsensiController::class, 'exportPresensiKampusJson'])->name('presensi');
        Route::get('/nilai-akhir', [AbsensiController::class, 'exportNilaiAkhirJson'])->name('nilai');
    });

    Route::prefix('admin/master-kompetensi')->name('admin.master_kompetensi.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MasterKompetensiController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\MasterKompetensiController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\MasterKompetensiController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\MasterKompetensiController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\MasterKompetensiController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\MasterKompetensiController::class, 'destroy'])->name('destroy');
        Route::post('/import', [\App\Http\Controllers\MasterKompetensiController::class, 'import'])->name('import');
    });

    // ---------------------------------------------------------------------
    // EVALUASI DIKLAT + IKM
    // ---------------------------------------------------------------------
    // Laporan rahasia mahasiswa ("Lapor ke Diklat")
    Route::prefix('admin/laporan-mahasiswa')->name('admin.laporan_mahasiswa.')->group(function () {
        Route::get('/', [\App\Http\Controllers\LaporanMahasiswaController::class, 'adminIndex'])->name('index');
        Route::get('/{id}', [\App\Http\Controllers\LaporanMahasiswaController::class, 'adminShow'])->whereNumber('id')->name('show');
        Route::put('/{id}', [\App\Http\Controllers\LaporanMahasiswaController::class, 'adminUpdate'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\LaporanMahasiswaController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::prefix('admin/evaluasi')->name('admin.evaluasi.')->group(function () {
        Route::get('/', [\App\Http\Controllers\EvaluasiController::class, 'index'])->name('index');
        Route::get('/export/csv', [\App\Http\Controllers\EvaluasiController::class, 'exportCsv'])->name('export.csv');
        Route::get('/export/pdf', [\App\Http\Controllers\EvaluasiController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/link-pelatihan', [\App\Http\Controllers\EvaluasiController::class, 'linkPelatihan'])->name('link_pelatihan');
        Route::get('/{id}', [\App\Http\Controllers\EvaluasiController::class, 'show'])->name('show');
        Route::delete('/{id}', [\App\Http\Controllers\EvaluasiController::class, 'destroy'])->name('destroy');
    });
    // Absensi manual oleh admin (atur jam masuk/pulang, banyak mahasiswa sekaligus)
    Route::prefix('admin/absensi-manual')->name('admin.absen_manual.')->group(function () {
        Route::get('/', [\App\Http\Controllers\AbsenManualController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\AbsenManualController::class, 'store'])->name('store');
        Route::delete('/{mahasiswa}', [\App\Http\Controllers\AbsenManualController::class, 'destroy'])->name('destroy');
    });
    Route::prefix('admin/evaluasi-narasumber')->name('admin.evaluasi_narasumber.')->group(function () {
        Route::get('/', [\App\Http\Controllers\EvaluasiNarasumberController::class, 'index'])->name('index');
        Route::get('/{kegiatan}/pdf', [\App\Http\Controllers\EvaluasiNarasumberController::class, 'exportPdf'])->name('pdf');
        Route::get('/{kegiatan}/csv', [\App\Http\Controllers\EvaluasiNarasumberController::class, 'exportCsv'])->name('csv');
        Route::delete('/{id}', [\App\Http\Controllers\EvaluasiNarasumberController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin/master-prodi')->name('admin.master_prodi.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MasterProdiController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\MasterProdiController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\MasterProdiController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\MasterProdiController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\MasterProdiController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\MasterProdiController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin/master-evaluasi')->name('admin.master_evaluasi.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MasterEvaluasiController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\MasterEvaluasiController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\MasterEvaluasiController::class, 'store'])->name('store');
        Route::post('/salin-default/{kegiatan}', [\App\Http\Controllers\MasterEvaluasiController::class, 'salinDefault'])->name('salin_default');
        Route::post('/pakai-default/{kegiatan}', [\App\Http\Controllers\MasterEvaluasiController::class, 'pakaiDefault'])->name('pakai_default');
        Route::get('/{id}/edit', [\App\Http\Controllers\MasterEvaluasiController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\MasterEvaluasiController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\MasterEvaluasiController::class, 'destroy'])->name('destroy');
    });

    // ---------------------------------------------------------------------
    // KEGIATAN + PESERTA
    // ---------------------------------------------------------------------
    Route::prefix('admin/kegiatan')->name('admin.kegiatan.')->group(function () {
        Route::get('/', [KegiatanController::class, 'index'])->name('index');
        Route::get('/create', [KegiatanController::class, 'create'])->name('create');
        Route::post('/', [KegiatanController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [KegiatanController::class, 'edit'])->name('edit');
        Route::put('/{id}', [KegiatanController::class, 'update'])->name('update');
        Route::delete('/{id}', [KegiatanController::class, 'destroy'])->name('destroy');
        Route::post('/import', [KegiatanController::class, 'import'])->name('import');
        Route::patch('/{id}/update-status', [KegiatanController::class, 'updateStatus'])->name('update_status');

        // Routing Kegiatan Peserta
        Route::get('/{kegiatan_id}/peserta', [KegiatanPesertaController::class, 'index'])->name('peserta.index');
        Route::post('/{kegiatan_id}/peserta', [KegiatanPesertaController::class, 'store'])->name('peserta.store');

        // Approve / Batal Approve Peserta
        Route::post('/{kegiatan_id}/peserta/{id}/approve', [KegiatanPesertaController::class, 'approve'])->name('peserta.approve');
        Route::post('/{kegiatan_id}/peserta/{id}/batal-approve', [KegiatanPesertaController::class, 'batalApprove'])->name('peserta.batal_approve');

        Route::delete('/{kegiatan_id}/peserta/{id}', [KegiatanPesertaController::class, 'destroy'])->name('peserta.destroy');
        Route::post('/{kegiatan_id}/peserta/import', [KegiatanPesertaController::class, 'import'])->name('peserta.import');
        // Set instansi semua peserta kegiatan ini jadi RSUD SLG (untuk in-house training)
        Route::post('/{kegiatan_id}/peserta/set-instansi-rsud', [KegiatanPesertaController::class, 'setInstansiRsud'])->name('peserta.set_instansi_rsud');
        Route::post('/{kegiatan_id}/toggle-absen', [KegiatanPesertaController::class, 'toggleAbsen'])->name('toggle_absen');
        Route::put('/{kegiatan_id}/peserta/{id}', [KegiatanPesertaController::class, 'update'])->name('peserta.update');
        Route::get('/{kegiatan_id}/peserta-export', [KegiatanPesertaController::class, 'export'])->name('peserta.export');
        Route::delete('/{kegiatan_id}/peserta/{id}/reset-absen', [KegiatanPesertaController::class, 'resetAbsen'])->name('peserta.reset_absen');
        Route::get('/{id}/rekap', [KegiatanController::class, 'rekap'])->name('rekap');
    });

    // ---------------------------------------------------------------------
    // PENILAIAN PELATIHAN (Kegiatan -> Materi -> Item; Fasilitator <-> Materi)
    // ---------------------------------------------------------------------
    Route::prefix('admin/kegiatan/{kegiatan_id}/penilaian')->name('admin.kegiatan.penilaian.')->group(function () {
        // Cetak lembar observasi: per peserta per materi
        Route::get('/rekap/{peserta_id}/cetak-pdf/{materi_id}', [RekapPenilaianController::class, 'cetakPdf'])->name('cetak_pdf');

        Route::get('/setting', [PenilaianSettingController::class, 'index'])->name('setting');
        Route::post('/setting', [PenilaianSettingController::class, 'storeSetting'])->name('setting.store');

        // Materi
        Route::post('/materi', [PenilaianSettingController::class, 'storeMateri'])->name('materi.store');
        Route::put('/materi/{materi}', [PenilaianSettingController::class, 'updateMateri'])->name('materi.update');
        Route::delete('/materi/{materi}', [PenilaianSettingController::class, 'destroyMateri'])->name('materi.destroy');

        // Item checklist: tambah lewat materi
        Route::post('/materi/{materi}/item', [PenilaianSettingController::class, 'storeItem'])->name('item.store');
        Route::put('/item/{item}', [PenilaianSettingController::class, 'updateItem'])->name('item.update');
        Route::delete('/item/{item}', [PenilaianSettingController::class, 'destroyItem'])->name('item.destroy');

        // Fasilitator
        Route::post('/fasilitator', [PenilaianSettingController::class, 'storeFasilitator'])->name('fasilitator.store');
        Route::delete('/fasilitator/{fasilitator}', [PenilaianSettingController::class, 'destroyFasilitator'])->name('fasilitator.destroy');

        // Nilai teori (Pre/Post-Test)
        Route::get('/nilai-teori', [InputNilaiTeoriController::class, 'index'])->name('teori.index');
        Route::post('/nilai-teori/{peserta_id}', [InputNilaiTeoriController::class, 'updateNilai'])->name('teori.update');

        // Rekap & kelulusan
        Route::get('/rekap', [RekapPenilaianController::class, 'index'])->name('rekap');
        Route::post('/rekap/posttest', [RekapPenilaianController::class, 'setPosttest'])->name('rekap.posttest');
    });

    Route::get('/admin/sync-perpustakaan', [PresentasiController::class, 'apiLaporan'])->name('admin.sync.perpustakaan');
    Route::post('/ruangan/generate-users', [RuanganController::class, 'generateUsers'])->name('ruangan.generate_users');

    Route::prefix('admin/dispensasi')->name('admin.dispensasi.')->group(function () {
        Route::get('/', [DispensasiController::class, 'adminIndex'])->name('index');
        Route::get('/{id}/edit', [DispensasiController::class, 'adminEdit'])->name('edit');
        Route::put('/{id}', [DispensasiController::class, 'adminUpdate'])->name('update');
        Route::delete('/{id}', [DispensasiController::class, 'adminDestroy'])->name('destroy');
        Route::post('/{id}/approve', [DispensasiController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [DispensasiController::class, 'reject'])->name('reject');
    });

    Route::prefix('admin/link')->name('admin.linktree.')->group(function () {
        Route::get('/', [LinktreeController::class, 'index'])->name('index');
        Route::post('/', [LinktreeController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [LinktreeController::class, 'edit'])->name('edit');
        Route::put('/{id}', [LinktreeController::class, 'update'])->name('update');
        Route::delete('/{id}', [LinktreeController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle', [LinktreeController::class, 'toggleStatus'])->name('toggle');
        Route::post('/item/{packageId}', [LinktreeController::class, 'storeItem'])->name('item.store');
        Route::delete('/item/{id}', [LinktreeController::class, 'destroyItem'])->name('item.destroy');
        Route::post('/content/{itemId}', [LinktreeController::class, 'storeContent'])->name('content.store');
        Route::delete('/content/{id}', [LinktreeController::class, 'destroyContent'])->name('content.destroy');
    });

    Route::prefix('admin/forms')->name('admin.forms.')->group(function () {
        Route::get('/', [CustomFormController::class, 'index'])->name('index');
        Route::post('/{id}/duplicate', [CustomFormController::class, 'duplicate'])->name('duplicate');
        Route::get('/create', [CustomFormController::class, 'create'])->name('create');
        Route::post('/', [CustomFormController::class, 'store'])->name('store');
        Route::delete('/response/{id}', [CustomFormController::class, 'destroyResponse'])->name('responses.destroy');
        Route::get('/{id}/edit', [CustomFormController::class, 'edit'])->name('edit');
        Route::put('/{id}', [CustomFormController::class, 'update'])->name('update');
        Route::delete('/{id}', [CustomFormController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/responses', [CustomFormController::class, 'responses'])->name('responses');
        Route::get('/{id}/export-pdf', [CustomFormController::class, 'exportResponsesPDF'])->name('export_pdf');
    });
    Route::patch('/admin/forms/{id}/toggle', [CustomFormController::class, 'toggleStatus'])->name('admin.forms.toggle');

    Route::get('/admin/orientasi', [AdminOrientasiController::class, 'index'])->name('admin.orientasi.index');
    Route::get('admin/orientasi/api-data', [AdminOrientasiController::class, 'apiData'])->name('admin.orientasi.api');
    Route::delete('/admin/orientasi/{id}', [AdminOrientasiController::class, 'destroy'])->name('admin.orientasi.destroy');

    // Orientasi Pegawai (data dari API SDM)
    Route::prefix('admin/orientasi-pegawai')->name('admin.orientasi_pegawai.')->group(function () {
        Route::get('/', [\App\Http\Controllers\OrientasiPegawaiController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\OrientasiPegawaiController::class, 'store'])->name('store');
        Route::delete('/{nip}', [\App\Http\Controllers\OrientasiPegawaiController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin/pengajuan')->name('admin.pengajuan.')->group(function () {
        Route::get('/', [PengajuanController::class, 'adminIndex'])->name('index');
        Route::post('/{pengajuan}/approve', [PengajuanController::class, 'approve'])->name('approve');
        Route::post('/{pengajuan}/reject', [PengajuanController::class, 'reject'])->name('reject');
        Route::post('/{pengajuan}/kirim-galasan', [PengajuanController::class, 'kirimGalasan'])->name('kirim-galasan');
        Route::post('/{pengajuan}/approve-pembayaran', [PengajuanController::class, 'approvePembayaran'])->name('approve-pembayaran');
        Route::get('/{pengajuan}', [PengajuanController::class, 'show'])->name('show');
        Route::delete('/{pengajuan}', [PengajuanController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-action', [PengajuanController::class, 'bulkAction'])->name('bulk_action');
        Route::post('/{pengajuan}/update-ci2', [PengajuanController::class, 'updateCi2'])->name('update-ci2');
        Route::get('/{pengajuan}/download-surat-otomatis', [PengajuanController::class, 'downloadSuratOtomatis'])->name('download-surat-otomatis');
        Route::get('/{pengajuan}/surat/{jenis}', [SuratPenelitianController::class, 'admin'])->name('surat')->whereIn('jenis', ['balasan', 'pengantar', 'selesai', 'sertifikat']);
        Route::post('/{pengajuan}/surat-pengantar/tujuan', [SuratPenelitianController::class, 'tujuan'])->name('surat.tujuan');
        Route::post('/{pengajuan}/cancel', [PengajuanController::class, 'cancel'])->name('cancel');
    });

    Route::get('/mahasiswa/export-data', [MahasiswaController::class, 'exportData'])->name('mahasiswa.export_all');
    Route::get('/rekap-rolling', [MahasiswaController::class, 'rekapRolling'])->name('mahasiswa.rekap_rolling');
    Route::prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/', [MahasiswaController::class, 'index'])->name('index');
        Route::post('/import-excel', [MahasiswaController::class, 'importExcel'])->name('import_excel');
        Route::get('/export', [MahasiswaController::class, 'exportData'])->name('export');
        Route::get('/links', [MahasiswaController::class, 'copyLinks'])->name('links');
        Route::get('/{id}/sertifikat/summary', [MahasiswaController::class, 'showSertifikatSummary'])->name('sertifikat.summary');
        Route::get('/{mahasiswa}', [MahasiswaController::class, 'show'])->name('show');
        Route::delete('/{mahasiswa}', [MahasiswaController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/sertifikat', [AbsensiController::class, 'generateSertifikatPublik'])->name('sertifikat');
        Route::post('/{id}/reset-device', [MahasiswaController::class, 'resetDevice'])->name('reset-device');
        Route::post('/{id}/reset-edit', [MahasiswaController::class, 'resetEdit'])->name('reset-edit');
    });

    Route::prefix('pra-penelitian')->name('pra-penelitian.')->group(function () {
        Route::get('/', [PraPenelitianController::class, 'index'])->name('index');
        Route::get('/{pra_penelitian}', [PraPenelitianController::class, 'show'])->name('show');
        Route::get('/{pra_penelitian}/edit', [PraPenelitianController::class, 'edit'])->name('edit');
        Route::put('/{pra_penelitian}', [PraPenelitianController::class, 'update'])->name('update');
        Route::delete('/{pra_penelitian}', [PraPenelitianController::class, 'destroy'])->name('destroy');
        Route::patch('/{pra_penelitian}/batal', [PraPenelitianController::class, 'batal'])->name('batal');
        Route::post('/{praPenelitian}/approve-form', [PraPenelitianController::class, 'approveForm'])->name('approve');
        Route::post('/{praPenelitian}/reject-form', [PraPenelitianController::class, 'rejectForm'])->name('reject');
        Route::patch('/{id}/update-jenis', [PraPenelitianController::class, 'updateJenisMahasiswa'])->name('update-jenis');
    });

    Route::prefix('ruangan')->name('ruangan.')->group(function () {
        Route::get('/', [RuanganController::class, 'index'])->name('index');
        Route::get('/create', [RuanganController::class, 'create'])->name('create');
        Route::post('/', [RuanganController::class, 'store'])->name('store');
        Route::get('/{ruangan}/edit', [RuanganController::class, 'edit'])->name('edit');
        Route::put('/{ruangan}', [RuanganController::class, 'update'])->name('update');
        Route::delete('/{ruangan}', [RuanganController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/shifts', [RoomShiftController::class, 'index'])->name('shifts.index');
        Route::post('/{id}/shifts', [RoomShiftController::class, 'store'])->name('shifts.store');
        Route::delete('/shifts/{shift_id}', [RoomShiftController::class, 'destroy'])->name('shifts.destroy');
    });

    Route::get('pelatihan', [PelatihanController::class, 'index'])->name('pelatihan.index');
    Route::get('pelatihan/export-data', [PelatihanController::class, 'exportData'])->name('pelatihan.exportData');
    Route::post('pelatihan/{id}', [PelatihanController::class, 'storePelatihan'])->name('pelatihan.storeAPI');
    Route::put('pelatihan/{id}/{index}', [PelatihanController::class, 'updatePelatihan'])->name('pelatihan.updateAPI');
    Route::delete('pelatihan/{id}/{index}', [PelatihanController::class, 'destroyPelatihan'])->name('pelatihan.destroyAPI');
    Route::get('pelatihan/{id}/{index}/detail', [PelatihanController::class, 'showPelatihanAPI'])->name('pelatihan.showAPI');

    Route::get('pelatihan/{id}', [PelatihanController::class, 'show'])->name('pelatihan.show');

    Route::prefix('surat-balasan')->name('surat-balasan.')->group(function () {
        Route::get('/', [SuratBalasanController::class, 'index'])->name('index');
        Route::get('/create', [SuratBalasanController::class, 'create'])->name('create');
        Route::post('/store', [SuratBalasanController::class, 'store'])->name('store');
        Route::get('/edit/{suratBalasan}', [SuratBalasanController::class, 'edit'])->name('edit');
        Route::put('/update/{suratBalasan}', [SuratBalasanController::class, 'update'])->name('update');
        Route::delete('/delete/{suratBalasan}', [SuratBalasanController::class, 'destroy'])->name('destroy');
        Route::get('/pdf/{suratBalasan}', [SuratBalasanController::class, 'generatePdf'])->name('pdf');
    });

    Route::prefix('mou')->name('mou.')->group(function () {
        Route::get('/akun-instansi/export', [MouController::class, 'exportAkun'])->name('export_akun');
        // Pengajuan perpanjangan MoU dari akun instansi -> ACC Tim Diklat
        Route::get('/perpanjangan', [\App\Http\Controllers\MouPerpanjanganController::class, 'index'])->name('perpanjangan.index');
        Route::post('/perpanjangan/{perpanjangan}/setujui', [\App\Http\Controllers\MouPerpanjanganController::class, 'setujui'])->name('perpanjangan.setujui');
        Route::post('/perpanjangan/{perpanjangan}/tolak', [\App\Http\Controllers\MouPerpanjanganController::class, 'tolak'])->name('perpanjangan.tolak');
        Route::get('/', [MouController::class, 'index'])->name('index');
        Route::get('/create', [MouController::class, 'create'])->name('create');
        Route::post('/', [MouController::class, 'store'])->name('store');
        Route::post('/import', [MouController::class, 'importExcel'])->name('import_excel');
        Route::get('/{mou}/edit', [MouController::class, 'edit'])->name('edit');
        Route::put('/{mou}', [MouController::class, 'update'])->name('update');
        Route::delete('/{mou}', [MouController::class, 'destroy'])->name('destroy');
        Route::post('/{mou}/buat-akun', [MouController::class, 'buatAkun'])->name('buat_akun');
        Route::post('/{mou}/reset-akun', [MouController::class, 'resetAkun'])->name('reset_akun');
        Route::delete('/{mou}/hapus-akun', [MouController::class, 'hapusAkun'])->name('hapus_akun');
        Route::post('/{mou}/setujui', [MouController::class, 'setujui'])->name('setujui');
        Route::delete('/{mou}/tolak', [MouController::class, 'tolak'])->name('tolak');
    });

    // Manajemen booking ruangan dari instansi mitra (sisi admin)
    Route::prefix('admin/booking')->name('admin.booking.')->group(function () {
        Route::get('/', [\App\Http\Controllers\InstansiController::class, 'adminIndex'])->name('index');
        Route::get('/kalender', [\App\Http\Controllers\InstansiController::class, 'adminKalender'])->name('kalender');
        Route::get('/create', [\App\Http\Controllers\InstansiController::class, 'adminCreateBooking'])->name('create');
        Route::post('/', [\App\Http\Controllers\InstansiController::class, 'adminStoreBooking'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\InstansiController::class, 'adminEditBooking'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\InstansiController::class, 'adminUpdateBooking'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\InstansiController::class, 'adminDestroyBooking'])->name('destroy');
        Route::post('/{id}/approve', [\App\Http\Controllers\InstansiController::class, 'adminApprove'])->name('approve');
        Route::post('/{id}/reject', [\App\Http\Controllers\InstansiController::class, 'adminReject'])->name('reject');
        Route::post('/{id}/batas', [\App\Http\Controllers\InstansiController::class, 'adminSetBatas'])->name('batas');
        // Booking multi-prodi: setujui semua rincian satu induk sekaligus
        Route::post('/grup/{grupId}/approve', [\App\Http\Controllers\InstansiController::class, 'adminApproveGrup'])->name('grup.approve');
        // Pengajuan perubahan dari kampus atas rincian yang sudah disetujui
        Route::post('/{id}/perubahan/setujui', [\App\Http\Controllers\InstansiController::class, 'adminSetujuiPerubahan'])->name('perubahan.setujui');
        Route::post('/{id}/perubahan/tolak', [\App\Http\Controllers\InstansiController::class, 'adminTolakPerubahan'])->name('perubahan.tolak');
        // ACC/tolak peserta magang -> jadi akun mahasiswa
        Route::post('/peserta/{id}/approve', [\App\Http\Controllers\InstansiController::class, 'pesertaApprove'])->name('peserta.approve');
        Route::post('/peserta/{id}/reject', [\App\Http\Controllers\InstansiController::class, 'pesertaReject'])->name('peserta.reject');
    });

    Route::prefix('admin/presentasi')->name('admin.presentasi.')->group(function () {
        Route::get('/', [PresentasiController::class, 'adminIndex'])->name('index');
        Route::get('/create/{pengajuan}', [PresentasiController::class, 'create'])->name('create');
        Route::post('/{pengajuan}', [PresentasiController::class, 'store'])->name('store');
        Route::get('/detail/{id}', [PresentasiController::class, 'detail'])->name('detail');
        Route::post('/{id}/review-laporan', [PresentasiController::class, 'reviewLaporan'])->name('review-laporan');
        Route::post('/{id}/finalisasi', [PresentasiController::class, 'terimaSemuaNilai'])->name('finalisasi');
    });

    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
    Route::delete('/notes/{id}', [NoteController::class, 'destroy'])->name('notes.destroy');

    Route::prefix('admin/ci')->name('admin.ci.')->group(function () {
        Route::get('/', [CorporateInstructorController::class, 'index'])->name('index');
        Route::get('/create', [CorporateInstructorController::class, 'create'])->name('create');
        Route::post('/', [CorporateInstructorController::class, 'store'])->name('store');
        Route::get('/{ci}/edit', [CorporateInstructorController::class, 'edit'])->name('edit');
        Route::put('/{ci}', [CorporateInstructorController::class, 'update'])->name('update');
        Route::delete('/{ci}', [CorporateInstructorController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('room_schedules')->name('room_schedules.')->group(function () {
        Route::get('/', [RoomScheduleController::class, 'index'])->name('index');
        Route::delete('/{id}', [RoomScheduleController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin/materi')->name('admin.materi.')->group(function () {
        Route::get('/', [MaterialController::class, 'index'])->name('index');
        Route::get('/create', [MaterialController::class, 'create'])->name('create');
        Route::post('/', [MaterialController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [MaterialController::class, 'edit'])->name('edit');
        Route::put('/{id}', [MaterialController::class, 'update'])->name('update');
        Route::delete('/{id}', [MaterialController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/files', [MaterialController::class, 'manageFiles'])->name('files');
        Route::post('/{id}/files', [MaterialController::class, 'storeFile'])->name('files.store');
        Route::delete('/file/{id}', [MaterialController::class, 'destroyFile'])->name('files.destroy');
    });

    Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
    // Rekap absensi janggal (dugaan lokasi palsu, titik dipakai bersama, satu HP banyak akun) + laporan per mahasiswa
    Route::get('/absensi-janggal', [\App\Http\Controllers\AbsensiJanggalController::class, 'rekap'])->name('absensi.janggal');
    Route::get('/absensi-janggal/{user}', [\App\Http\Controllers\AbsensiJanggalController::class, 'laporan'])->whereNumber('user')->name('absensi.janggal.laporan');
    Route::delete('/absensi/hapus-banyak', [AbsensiController::class, 'hapusBanyak'])->name('absensi.hapus_banyak');
    Route::delete('/absensi/{absensi}/hapus', [AbsensiController::class, 'hapus'])->name('absensi.hapus');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/{id}/approve', [UserController::class, 'approve'])->name('users.approve');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::put('/users/{id}/password', [UserController::class, 'gantiPassword'])->name('users.password');
    Route::post('/users/{id}/blokir', [UserController::class, 'blokir'])->whereNumber('id')->name('users.blokir');
    Route::delete('/users/{id}/blokir', [UserController::class, 'bukaBlokir'])->whereNumber('id')->name('users.buka_blokir');
    Route::get('/admin/pengaturan-email', [\App\Http\Controllers\PengaturanEmailController::class, 'index'])->name('admin.pengaturan_email');
    Route::put('/admin/pengaturan-email', [\App\Http\Controllers\PengaturanEmailController::class, 'update'])->name('admin.pengaturan_email.update')->middleware('throttle:10,1');
    Route::post('/admin/pengaturan-email/tes', [\App\Http\Controllers\PengaturanEmailController::class, 'tes'])->name('admin.pengaturan_email.tes')->middleware('throttle:5,1');
    Route::get('/admin/absen-wajah', [\App\Http\Controllers\AbsenWajahAdminController::class, 'index'])->name('admin.absen_wajah');
    Route::put('/admin/absen-wajah', [\App\Http\Controllers\AbsenWajahAdminController::class, 'update'])->name('admin.absen_wajah.update');
    Route::delete('/admin/absen-wajah/{wajah}', [\App\Http\Controllers\AbsenWajahAdminController::class, 'reset'])->name('admin.absen_wajah.reset');
    Route::get('/admin/pesan-mahasiswa', [\App\Http\Controllers\PesanMahasiswaAdminController::class, 'index'])->name('admin.pesan_mahasiswa.index');
    Route::post('/admin/pesan-mahasiswa', [\App\Http\Controllers\PesanMahasiswaAdminController::class, 'store'])->name('admin.pesan_mahasiswa.store');
    Route::post('/admin/pesan-mahasiswa/{mahasiswa}/ulang', [\App\Http\Controllers\PesanMahasiswaAdminController::class, 'tampilkanLagi'])->whereNumber('mahasiswa')->name('admin.pesan_mahasiswa.ulang');
    Route::delete('/admin/pesan-mahasiswa/{mahasiswa}', [\App\Http\Controllers\PesanMahasiswaAdminController::class, 'destroy'])->whereNumber('mahasiswa')->name('admin.pesan_mahasiswa.destroy');
    Route::post('/admin/absen-wajah/pengecualian', [\App\Http\Controllers\AbsenWajahAdminController::class, 'kecualikan'])->name('admin.absen_wajah.kecualikan');
    Route::delete('/admin/absen-wajah/pengecualian/{user}', [\App\Http\Controllers\AbsenWajahAdminController::class, 'hapusKecuali'])->whereNumber('user')->name('admin.absen_wajah.hapus_kecuali');
    Route::get('/admin/absen-wajah/{wajah}/riwayat', [\App\Http\Controllers\AbsenWajahAdminController::class, 'riwayat'])->name('admin.absen_wajah.riwayat');
    Route::get('/admin/absen-wajah/{wajah}/foto',[\App\Http\Controllers\AbsenWajahAdminController::class, 'foto'])->name('admin.absen_wajah.foto');
    Route::get('/admin/pengaturan-chatbot', [\App\Http\Controllers\AsistenChatController::class, 'pengaturan'])->name('admin.pengaturan_chatbot');
    Route::put('/admin/pengaturan-chatbot', [\App\Http\Controllers\AsistenChatController::class, 'simpanPengaturan'])->name('admin.pengaturan_chatbot.update')->middleware('throttle:10,1');
});


// =========================================================================
// 3. ROUTES KHUSUS KARU
// =========================================================================
Route::middleware(['auth'])->prefix('kepala-ruangan')->name('kepala_ruangan.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\KepalaRuanganController::class, 'dashboard'])->name('dashboard');
    Route::post('/ruangan/mahasiswa/{id}/nilai', [\App\Http\Controllers\KepalaRuanganController::class, 'simpanNilai'])->name('simpan_nilai');

    // Halaman khusus kelola dispensasi (search + filter rentang + pagination)
    Route::get('/dispensasi', [\App\Http\Controllers\KepalaRuanganController::class, 'dispensasiIndex'])->name('dispensasi.index');

    // Kalender roster ruangan (klik -> biodata mahasiswa, tanpa no HP)
    Route::get('/kalender', [\App\Http\Controllers\KepalaRuanganController::class, 'kalender'])->name('kalender');

    // Setup indikator penilaian ruangan
    Route::get('/setup-penilaian', [\App\Http\Controllers\KepalaRuanganController::class, 'setupPenilaian'])->name('penilaian.setup');
    Route::post('/setup-penilaian', [\App\Http\Controllers\KepalaRuanganController::class, 'syncPenilaian'])->name('penilaian.sync');
    Route::post('/setup-penilaian/standar', [\App\Http\Controllers\KepalaRuanganController::class, 'standarPenilaian'])->name('penilaian.standar');

    // Laporan penilaian (tabel berfilter + unduh CSV)
    Route::get('/laporan-penilaian', [\App\Http\Controllers\KepalaRuanganController::class, 'laporanPenilaian'])->name('penilaian.laporan');
    Route::get('/mahasiswa/{id}/form-nilai', [\App\Http\Controllers\KepalaRuanganController::class, 'formNilai'])->name('mahasiswa.form_nilai');

    // Kelola kompetensi/keahlian mahasiswa (Karu TIDAK bisa edit biodata)
    Route::get('/mahasiswa/{id}/kompetensi', [\App\Http\Controllers\KepalaRuanganController::class, 'editKompetensi'])->name('mahasiswa.kompetensi');
    Route::put('/mahasiswa/{id}/kompetensi', [\App\Http\Controllers\KepalaRuanganController::class, 'updateKompetensi'])->name('mahasiswa.kompetensi.update');

    // Kepala ruangan boleh ACC / tolak dispensasi mahasiswa di ruangannya
    // (otorisasi kepemilikan ruangan dicek di DispensasiController::bolehKelola)
    Route::post('/dispensasi/{id}/approve', [\App\Http\Controllers\DispensasiController::class, 'approve'])->name('dispensasi.approve');
    Route::post('/dispensasi/{id}/reject', [\App\Http\Controllers\DispensasiController::class, 'reject'])->name('dispensasi.reject');

    // Form TNA (Analisis Kebutuhan Pelatihan) unit/ruang
    Route::get('/tna', [\App\Http\Controllers\TnaController::class, 'karuForm'])->name('tna');
    Route::post('/tna', [\App\Http\Controllers\TnaController::class, 'karuSimpan'])->name('tna.simpan');
    Route::get('/tna/cetak', [\App\Http\Controllers\TnaController::class, 'karuCetak'])->name('tna.cetak');
});

// =========================================================================
// PORTAL INSTANSI MITRA (role 'instansi', otorisasi dicek di controller)
// =========================================================================
Route::middleware(['auth'])->prefix('instansi')->name('instansi.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\InstansiController::class, 'dashboard'])->name('dashboard');
    // Evaluasi instansi mitra terhadap RSUD (U1-U9, sekali per semester)
    Route::get('/evaluasi', [\App\Http\Controllers\EvaluasiController::class, 'instansiForm'])->name('evaluasi.form');
    Route::post('/evaluasi', [\App\Http\Controllers\EvaluasiController::class, 'instansiStore'])->name('evaluasi.store')->middleware('throttle:10,1');
    Route::get('/rekap', [\App\Http\Controllers\InstansiController::class, 'rekap'])->name('rekap');
    Route::get('/mou', [\App\Http\Controllers\InstansiController::class, 'mou'])->name('mou');
    Route::get('/mou/perpanjangan/ajukan', [\App\Http\Controllers\MouPerpanjanganController::class, 'create'])->name('mou.perpanjangan.create');
    Route::post('/mou/perpanjangan', [\App\Http\Controllers\MouPerpanjanganController::class, 'store'])->name('mou.perpanjangan.store')->middleware('throttle:10,1');
    Route::post('/mou/perpanjangan/{perpanjangan}/konfirmasi-wa', [\App\Http\Controllers\MouPerpanjanganController::class, 'konfirmasiWa'])->name('mou.perpanjangan.wa');
    Route::post('/mou/perpanjangan/{perpanjangan}/batal', [\App\Http\Controllers\MouPerpanjanganController::class, 'batal'])->name('mou.perpanjangan.batal');
    Route::get('/rekap/unduh-penilaian', [\App\Http\Controllers\InstansiController::class, 'unduhPenilaian'])->name('rekap.unduh_penilaian');
    Route::get('/absensi-harian', [\App\Http\Controllers\InstansiController::class, 'absensiHarian'])->name('absensi_harian');
    Route::get('/mahasiswa/{mahasiswaId}/sertifikat-orientasi', [\App\Http\Controllers\InstansiController::class, 'sertifikatOrientasi'])->name('sertifikat.orientasi');
    Route::get('/booking/create', [\App\Http\Controllers\InstansiController::class, 'bookingCreate'])->name('booking.create');
    Route::post('/booking', [\App\Http\Controllers\InstansiController::class, 'bookingStore'])->name('booking.store');
    Route::post('/booking/{bookingId}/ubah', [\App\Http\Controllers\InstansiController::class, 'bookingAjukanPerubahan'])->name('booking.ubah');
    Route::post('/booking/{bookingId}/ubah/batal', [\App\Http\Controllers\InstansiController::class, 'bookingBatalPerubahan'])->name('booking.ubah.batal');

    // Daftar anak magang (peserta) per booking
    Route::get('/booking/{bookingId}/peserta', [\App\Http\Controllers\InstansiController::class, 'pesertaIndex'])->name('booking.peserta.index');
    Route::post('/booking/{bookingId}/peserta', [\App\Http\Controllers\InstansiController::class, 'pesertaStore'])->name('booking.peserta.store');
    Route::delete('/booking/{bookingId}/peserta/{pesertaId}', [\App\Http\Controllers\InstansiController::class, 'pesertaDestroy'])->name('booking.peserta.destroy');
    Route::put('/booking/{bookingId}/peserta/{pesertaId}', [\App\Http\Controllers\InstansiController::class, 'pesertaUpdate'])->name('booking.peserta.update');
    Route::get('/mahasiswa/{mahasiswaId}/id-card', [\App\Http\Controllers\InstansiController::class, 'idCard'])->name('mahasiswa.id_card');
});