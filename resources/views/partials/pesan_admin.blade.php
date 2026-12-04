{{-- Pop-up wajib-baca pesan admin. Variabel: $pesanAdmin (array dari PesanMahasiswa::belumDibaca), $urlDibaca --}}
@if (!empty($pesanAdmin))
<style>
    .pa-isi { text-align: left; font-size: .9rem; line-height: 1.55; max-height: 55vh; overflow-y: auto; padding: 2px 4px; color: #1f2937; }
    .pa-isi b { color: #7c1316; }
</style>
<script>
(function () {
    const pesan = @json(['judul' => $pesanAdmin['judul'], 'html' => \App\Support\PesanMahasiswa::html($pesanAdmin['isi'])]);
    const DETIK = 10;
    function tampil() {
        if (typeof Swal === 'undefined') return setTimeout(tampil, 300);
        if (Swal.isVisible()) return setTimeout(tampil, 800); // tunggu pop-up lain ditutup dulu
        let sisa = DETIK, jam;
        Swal.fire({
            icon: 'info',
            title: pesan.judul,
            html: '<div class="pa-isi">' + pesan.html + '</div>',
            allowOutsideClick: false, allowEscapeKey: false, showCloseButton: false,
            confirmButtonColor: '#7c1316',
            confirmButtonText: 'Saya sudah membaca (' + sisa + ')',
            didOpen: () => {
                const b = Swal.getConfirmButton(); b.disabled = true;
                jam = setInterval(() => {
                    sisa--;
                    if (sisa > 0) { b.textContent = 'Saya sudah membaca (' + sisa + ')'; return; }
                    clearInterval(jam); b.disabled = false; b.textContent = 'Saya sudah membaca';
                }, 1000);
            },
            willClose: () => clearInterval(jam),
        }).then(() => {
            fetch(@json($urlDibaca), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' } }).catch(() => {});
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => setTimeout(tampil, 1200));
    else setTimeout(tampil, 1200);
})();
</script>
@endif
