<script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/sweetalert2@11/index.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- 1. FLASH MESSAGE (Notifikasi Sukses/Gagal dari Controller) ---
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: @json(session('success')),
            timer: 3000,
            showConfirmButton: false
        });
    @endif

    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: @json(session('error')),
        });
    @endif

    // Error validasi: banyak halaman tidak menampilkan $errors -> tampilkan toast kecil (tidak menghalangi)
    @if($errors->any())
        Swal.fire({
            toast: true, position: 'top-end', icon: 'warning',
            title: 'Periksa kembali isian',
            html: @json('<div style="text-align:left;font-size:.85rem">' . collect($errors->all())->unique()->take(5)->map(fn ($e) => '• ' . e($e))->implode('<br>') . '</div>'),
            showConfirmButton: false, timer: 7000, timerProgressBar: true,
        });
    @endif

    // Menampilkan Akun Mahasiswa yang baru dibuat (Khusus Admin)
    @if(session('created_mahasiswa_credentials'))
        const creds = @json(session('created_mahasiswa_credentials'));
        Swal.fire({
            title: 'Akun Mahasiswa Terbuat',
            html: `
                <div style="text-align: left;">
                    <p>Silakan simpan data ini:</p>
                    <p><strong>Nama:</strong> ${creds.name}</p>
                    <p><strong>Email:</strong> ${creds.email}</p>
                    <p><strong>Password:</strong> ${creds.password}</p>
                </div>
            `,
            icon: 'info',
            confirmButtonText: 'Tutup & Salin',
        });
    @endif


    // --- 2. KONFIRMASI TOMBOL DELETE (Form Method DELETE) ---
    // Mencari semua form yang punya input _method=DELETE
    document.querySelectorAll('form').forEach(function(form) {
        // Cek apakah ini form delete
        const methodInput = form.querySelector('input[name="_method"]');
        if (methodInput && methodInput.value.toUpperCase() === 'DELETE' && !form.dataset.noConfirm) {
            
            form.addEventListener('submit', function(e) {
                if (window.__konfirmasiLolos) return; // sudah dikonfirmasi lewat dialog confirm() global
                e.preventDefault(); // Stop submit asli
                
                Swal.fire({
                    title: 'Apakah Anda Yakin?',
                    text: "Data yang dihapus tidak dapat dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626', // Warna merah untuk hapus
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit(); // Lanjutkan submit jika user klik Ya
                    }
                });
            });
        }
    });


    // --- 3. KONFIRMASI LINK/TOMBOL UMUM (Non-Delete) ---
    // Gunakan class="btn-confirm" atau atribut data-confirm-text="Pesan..." pada link <a> atau button
    document.querySelectorAll('.btn-confirm, [data-confirm-text]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            e.preventDefault(); // Tahan link/button
            
            // Ambil pesan custom atau default
            const message = el.getAttribute('data-confirm-text') || 'Lanjutkan tindakan ini?';
            const href = el.getAttribute('href'); // Jika itu link <a>

            Swal.fire({
                title: 'Konfirmasi',
                text: message,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#7c1316',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Jika elemen adalah Link <a>, pindah halaman
                    if (href) {
                        window.location.href = href;
                    } 
                    // Jika elemen adalah tombol submit dalam form biasa (bukan delete)
                    else if (el.type === 'submit' || el.closest('form')) {
                        el.closest('form').submit();
                    }
                }
            });
        });
    });

});

// --- 4. GANTI confirm() BAWAAN BROWSER DENGAN DIALOG SWEETALERT (global) ---
// Tombol/form lama memakai onclick/onsubmit="return confirm('...')". Event dicegat lebih dulu (capture),
// pesannya diambil dengan menjalankan handler aslinya memakai confirm palsu, lalu ditampilkan di Swal.
// Bila disetujui, handler asli dijalankan ulang dengan confirm = true.
(function () {
    var asli = window.confirm.bind(window);
    var lolos = false;

    function ambilPesan(fn, ctx, ev) {
        var pesan = null;
        window.confirm = function (m) { if (pesan === null) pesan = String(m == null ? '' : m); return false; };
        try { fn.call(ctx, ev); } catch (e) {} finally { window.confirm = asli; }
        return pesan;
    }
    function jalankanSetuju(aksi) {
        lolos = window.__konfirmasiLolos = true;
        window.confirm = function () { return true; };
        try { aksi(); } finally { window.confirm = asli; lolos = window.__konfirmasiLolos = false; }
    }
    function tampil(pesan) {
        var bahaya = /hapus|tolak|batal|nonaktif|reset|keluar|permanen/i.test(pesan);
        return Swal.fire({
            title: bahaya ? 'Yakin?' : 'Konfirmasi',
            text: pesan,
            icon: bahaya ? 'warning' : 'question',
            showCancelButton: true,
            reverseButtons: true,
            focusCancel: bahaya,
            confirmButtonText: bahaya ? 'Ya, lanjutkan' : 'Ya',
            cancelButtonText: 'Batal',
            customClass: { popup: 'swal-sindikat', confirmButton: bahaya ? 'swal-btn-bahaya' : 'swal-btn-ok', cancelButton: 'swal-btn-batal' },
            buttonsStyling: false,
        }).then(function (r) { return r.isConfirmed; });
    }

    // Klik pada elemen ber-onclick yang memanggil confirm()
    document.addEventListener('click', function (e) {
        if (lolos || typeof Swal === 'undefined') return;
        var el = e.target.closest && e.target.closest('[onclick*="confirm("]');
        if (!el || typeof el.onclick !== 'function') return;
        var pesan = ambilPesan(el.onclick, el, e);
        if (pesan === null) return;            // confirm tidak terpanggil -> biarkan normal
        e.preventDefault(); e.stopPropagation();
        tampil(pesan).then(function (ok) { if (ok) jalankanSetuju(function () { el.click(); }); });
    }, true);

    // Submit form ber-onsubmit yang memanggil confirm()
    document.addEventListener('submit', function (e) {
        if (lolos || typeof Swal === 'undefined') return;
        var form = e.target;
        if (!form || typeof form.onsubmit !== 'function' || !/confirm\(/.test(form.getAttribute('onsubmit') || '')) return;
        var pesan = ambilPesan(form.onsubmit, form, e);
        if (pesan === null) return;
        e.preventDefault(); e.stopPropagation();
        var pengirim = e.submitter;
        tampil(pesan).then(function (ok) {
            if (!ok) return;
            jalankanSetuju(function () {
                if (form.onsubmit.call(form, e) === false) return;
                if (pengirim && pengirim.name) {
                    var h = document.createElement('input');
                    h.type = 'hidden'; h.name = pengirim.name; h.value = pengirim.value;
                    form.appendChild(h);
                }
                HTMLFormElement.prototype.submit.call(form);
            });
        });
    }, true);
})();
</script>
<style>
    .swal-sindikat { border-radius: 18px !important; padding: 1.4rem 1.2rem 1.2rem !important; font-family: inherit; }
    .swal-sindikat .swal2-title { font-size: 1.2rem; font-weight: 800; color: #1f2937; }
    .swal-sindikat .swal2-html-container { font-size: .92rem; color: #475569; }
    .swal-sindikat .swal2-actions { gap: 10px; }
    .swal-btn-ok, .swal-btn-bahaya, .swal-btn-batal { border: none; border-radius: 10px; padding: .55rem 1.3rem; font-weight: 700; font-size: .88rem; cursor: pointer; transition: .15s; }
    .swal-btn-ok { background: #7c1316; color: #fff; box-shadow: 0 4px 12px rgba(124,19,22,.25); }
    .swal-btn-ok:hover { background: #a3191d; }
    .swal-btn-bahaya { background: #dc2626; color: #fff; box-shadow: 0 4px 12px rgba(220,38,38,.25); }
    .swal-btn-bahaya:hover { background: #b91c1c; }
    .swal-btn-batal { background: #f1f5f9; color: #475569; }
    .swal-btn-batal:hover { background: #e2e8f0; }
</style>