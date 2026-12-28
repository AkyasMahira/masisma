@extends('layouts.app')

@section('title', 'Data Master Kompetensi')

@section('content')
    {{-- xlsx-js-style: SheetJS + gaya sel (warna judul, garis, wrap) --}}
    <script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js') }}"></script>

    <style>
        :root { --custom-maroon: #7c1316; --custom-maroon-light: #a3191d; --custom-maroon-subtle: #fcf0f1; --text-dark: #1f2937; --text-muted: #64748b; --card-radius: 12px; --shadow-soft: 0 4px 20px rgba(0, 0, 0, 0.05); --transition: 0.3s ease; }
        .header-card { background: white; border-radius: var(--card-radius); border-left: 5px solid var(--custom-maroon); padding: 20px; margin-bottom: 25px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .filter-card { background: #fff; border-radius: var(--card-radius); box-shadow: var(--shadow-soft); overflow: hidden; border: 1px solid #f8f9fa; margin-bottom: 1.5rem; }
        .filter-header { background-color: var(--custom-maroon-subtle); padding: 12px 20px; border-bottom: 1px solid #f1f5f9; color: var(--custom-maroon); font-weight: 700; display: flex; align-items: center; gap: 8px; }
        .filter-body { padding: 20px; }
        .filter-label { font-size: 0.75rem; color: var(--text-muted); font-weight: 600; letter-spacing: 0.5px; margin-bottom: 6px; display: block; }
        .search-input-group .input-group-text { background: #fff; border-right: none; border-radius: 8px 0 0 8px; color: var(--text-muted); }
        .search-input-group .form-control { border-left: none; border-radius: 0 8px 8px 0; box-shadow: none !important; border-color: #dee2e6; }
        .custom-table-card { background: #fff; border-radius: var(--card-radius); box-shadow: var(--shadow-soft); overflow: hidden; border: none; }
        .table thead th { background-color: var(--custom-maroon); color: white; border: none; padding: 1rem; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; vertical-align: middle; white-space: nowrap; }
        .table tbody td { padding: 1rem; vertical-align: middle; color: #475569; border-bottom: 1px solid #f1f5f9; font-size: 0.95rem; }
        .table-hover tbody tr:hover { background-color: #fff5f6; }
        .custom-pagination-wrapper { padding: 20px; display: flex; flex-direction: column; align-items: center; border-top: 1px solid #f1f5f9; }
        .custom-pagination { display: flex; justify-content: center; align-items: center; gap: 8px; list-style: none; padding: 0; margin: 0; }
        .custom-pagination li a { text-decoration: none; color: var(--custom-maroon); font-weight: 600; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; transition: all 0.2s; font-size: 0.95rem; }
        .custom-pagination li a:hover { background-color: var(--custom-maroon-subtle); }
        .custom-pagination li.active a { background-color: var(--custom-maroon); color: white; box-shadow: 0 4px 12px rgba(124, 19, 22, 0.4); }
        .custom-pagination li.disabled a { color: #cbd5e1; cursor: not-allowed; pointer-events: none; background: transparent; }
        .btn-maroon { background-color: var(--custom-maroon); color: #fff; border: none; border-radius: 8px; padding: 0.6rem 1.2rem; font-weight: 600; transition: var(--transition); display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-maroon:hover { background-color: var(--custom-maroon-light); color: white; }
        .btn-outline-custom { border: 1px solid #dee2e6; color: var(--text-dark); background: #fff; border-radius: 8px; padding: 0.6rem 1.2rem; font-weight: 600; transition: var(--transition); display: inline-flex; align-items: center; gap: 8px; }
        .btn-outline-custom:hover { background: #f8f9fa; color: var(--custom-maroon); }
        .action-btn { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: none; }
        .btn-edit { background: #fff7ed; color: #ea580c; }
        .btn-delete { background: #fef2f2; color: #dc2626; }
        .animate-up { animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1) forwards; opacity: 0; transform: translateY(20px); }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
        .header-card .btn-maroon, .header-card .btn-outline-custom { white-space: nowrap; }
        .km-ringkas { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .km-chip { font-size: .75rem; font-weight: 700; border-radius: 20px; padding: 3px 10px; display: inline-flex; align-items: center; gap: 5px; }
        .km-chip.total { background: var(--custom-maroon-subtle); color: var(--custom-maroon); }
        .km-chip.kosong { background: #fff7ed; color: #c2410c; }
        .km-chip.ok { background: #ecfdf5; color: #047857; }
        .km-desk-kosong { font-style: italic; color: #c2410c; font-size: .8rem; }
        .km-ind { font-size: .75rem; font-weight: 700; border-radius: 20px; padding: 4px 10px; display: inline-flex; align-items: center; gap: 5px; border: none; white-space: nowrap; }
        .km-ind.ada { background: #ecfdf5; color: #047857; cursor: pointer; }
        .km-ind.ada:hover { background: #d1fae5; }
        .km-ind.nol { background: #f1f5f9; color: #94a3b8; }
        .btn-detail { background: #eff6ff; color: #1d4ed8; }
        .km-nama { cursor: pointer; }
        .km-nama:hover { color: var(--custom-maroon) !important; text-decoration: underline; }
        .kd-label { font-size: .72rem; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 6px; }
        .kd-desk { background: #f8fafc; border-radius: 10px; padding: 12px 14px; color: #334155; white-space: pre-line; font-size: .92rem; }
        .kd-list { list-style: none; padding: 0; margin: 0; counter-reset: kd; }
        .kd-list li { counter-increment: kd; display: flex; gap: 10px; padding: 9px 0; border-bottom: 1px dashed #e2e8f0; color: #1f2937; font-size: .92rem; }
        .kd-list li:last-child { border-bottom: none; }
        .kd-list li::before { content: counter(kd); flex: 0 0 24px; height: 24px; border-radius: 50%; background: var(--custom-maroon-subtle); color: var(--custom-maroon); font-weight: 800; font-size: .75rem; display: inline-flex; align-items: center; justify-content: center; }
        .kd-kosong { color: #94a3b8; font-style: italic; font-size: .9rem; }
        .km-pager { padding: 16px 20px; border-top: 1px solid #f1f5f9; display: flex; justify-content: center; }
    </style>

    <div class="row animate-up">
        <div class="col-12">
            <div class="header-card d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-award me-2"></i>Data Master Kompetensi</h4>
                    <p class="mb-0 small text-muted">Kelola daftar standar kompetensi yang akan digunakan di berbagai kegiatan.</p>
                    @php
                        $tanpaDesk = $kompetensi->filter(fn ($k) => trim((string) $k->deskripsi_default) === '')->count();
                        $tanpaInd = $kompetensi->filter(fn ($k) => !count($k->daftar_indikator))->count();
                    @endphp
                    <div class="km-ringkas">
                        <span class="km-chip total"><i class="bi bi-collection"></i> {{ $kompetensi->count() }} kompetensi</span>
                        @if($tanpaDesk)
                            <span class="km-chip kosong" title="Deskripsi dipakai chatbot Sindi/Dika untuk menjelaskan kompetensi"><i class="bi bi-exclamation-circle"></i> {{ $tanpaDesk }} belum ada deskripsi</span>
                        @else
                            <span class="km-chip ok"><i class="bi bi-check-circle"></i> Semua sudah berdeskripsi</span>
                        @endif
                        @if($tanpaInd)
                            <span class="km-chip kosong"><i class="bi bi-list-check"></i> {{ $tanpaInd }} belum ada indikator</span>
                        @else
                            <span class="km-chip ok"><i class="bi bi-list-check"></i> Semua sudah ada indikator</span>
                        @endif
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn-outline-custom shadow-sm" onclick="unduhTemplate()">
                        <i class="bi bi-download"></i> Template
                    </button>
                    <button type="button" class="btn-outline-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="bi bi-file-earmark-excel"></i> Import
                    </button>
                    <button type="button" class="btn-outline-custom shadow-sm" onclick="exportKompetensi()">
                        <i class="bi bi-box-arrow-up-right"></i> Export
                    </button>
                    <a href="{{ route('admin.master_kompetensi.create') }}" class="btn-maroon shadow-sm">
                        <i class="bi bi-plus-lg"></i> Tambah Kompetensi
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success shadow-sm border-0 mb-4 rounded-3"><i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger shadow-sm border-0 mb-4 rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}</div>
            @endif

            <div class="filter-card">
                <div class="filter-header"><i class="bi bi-funnel-fill"></i> Filter & Pencarian</div>
                <div class="filter-body">
                    <div class="row">
                        <div class="col-md-12">
                            <label class="filter-label">CARI NAMA KOMPETENSI</label>
                            <div class="input-group search-input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" id="searchInput" class="form-control" placeholder="Ketik nama kompetensi atau deskripsi...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="custom-table-card mb-4">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="kompetensiTable">
                        <thead>
                            <tr>
                                <th class="text-center" width="5%">No</th>
                                <th width="30%">Nama Kompetensi</th>
                                <th>Deskripsi / Standar</th>
                                <th class="text-center" width="12%">Indikator</th>
                                <th class="text-center" width="14%" data-exclude="true">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            @foreach ($kompetensi as $index => $item)
                                <tr class="data-row">
                                    <td class="text-center text-muted fw-bold row-no">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center text-secondary fw-bold" style="width: 35px; height: 35px;"><i class="bi bi-award"></i></div>
                                            <span class="fw-bold text-dark search-target km-nama" onclick="lihatDetail({{ $item->id }})" title="Lihat detail">{{ $item->nama_kompetensi }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small text-muted search-target text-wrap" style="max-width: 400px;">
                                            @if(trim((string) $item->deskripsi_default) !== '')
                                                {{ $item->deskripsi_default }}
                                            @else
                                                <span class="km-desk-kosong"><i class="bi bi-pencil me-1"></i>Belum ada deskripsi</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php $nInd = count($item->daftar_indikator); @endphp
                                        @if($nInd)
                                            <button type="button" class="km-ind ada" onclick="lihatDetail({{ $item->id }})" title="Lihat indikator"><i class="bi bi-list-check"></i> {{ $nInd }} indikator</button>
                                        @else
                                            <span class="km-ind nol"><i class="bi bi-dash-circle"></i> Belum ada</span>
                                        @endif
                                        <span class="d-none search-target">{{ $item->indikator_keberhasilan }}</span>
                                    </td>
                                    <td class="text-center" data-exclude="true">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button type="button" class="action-btn btn-detail" onclick="lihatDetail({{ $item->id }})" title="Detail"><i class="bi bi-eye"></i></button>
                                            <a href="{{ route('admin.master_kompetensi.edit', $item->id) }}" class="action-btn btn-edit" title="Edit Data"><i class="bi bi-pencil-square"></i></a>
                                            <form action="{{ route('admin.master_kompetensi.destroy', $item->id) }}" method="POST" class="d-inline delete-form">
                                                @csrf @method('DELETE')
                                                <button type="button" class="action-btn btn-delete btn-submit-delete" title="Hapus Data"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="emptyRow" style="display:none"><td colspan="5" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-3 d-block mb-2"></i>{{ $kompetensi->isEmpty() ? 'Belum ada data kompetensi. Unduh Template lalu Import, atau klik Tambah Kompetensi.' : 'Tidak ada kompetensi yang cocok dengan pencarian.' }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="km-pager" id="paginationContainer"><ul class="pagination" id="paginationNav"></ul></div>
            </div>
        </div>
    </div>

    {{-- Modal Detail Kompetensi --}}
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content" style="border-radius: var(--card-radius); overflow: hidden;">
                <div class="modal-header text-white" style="background-color: var(--custom-maroon);">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2"><i class="bi bi-award"></i> <span id="kdNama"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="kd-label">Deskripsi / Standar</div>
                    <div class="kd-desk mb-4" id="kdDesk"></div>
                    <div class="kd-label d-flex justify-content-between"><span>Indikator Keberhasilan</span><span id="kdJml"></span></div>
                    <ol class="kd-list" id="kdInd"></ol>
                </div>
                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Tutup</button>
                    <a href="#" class="btn btn-maroon" id="kdEdit"><i class="bi bi-pencil-square"></i> Edit</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Import Excel --}}
    <div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: var(--card-radius); overflow: hidden;">
                <div class="modal-header text-white" style="background-color: var(--custom-maroon);">
                    <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-excel me-2"></i> Import Kompetensi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="importForm">
                    <div class="modal-body p-4">
                        <label class="form-label fw-bold">Pilih File (.xlsx / .csv)</label>
                        <input type="file" id="excel_file" class="form-control mb-3" accept=".xlsx, .xls, .csv" required>
                        <div class="small text-muted" style="line-height:1.6">
                            Pakai file dari tombol <strong>Template</strong> atau <strong>Export</strong>, lalu tambah/ubah barisnya di Excel.
                            <ul class="mb-0 ps-3 mt-1">
                                <li>Kolom wajib: <strong>Nama Kompetensi</strong>. <strong>Deskripsi / Standar</strong> dan <strong>Indikator Keberhasilan</strong> boleh kosong.</li>
                                <li>Indikator: satu indikator per baris dalam satu sel (di Excel tekan <strong>Alt+Enter</strong> untuk baris baru).</li>
                                <li>Baris yang punya <strong>ID</strong> (hasil Export) akan <strong>diperbarui</strong>; baris baru biarkan ID kosong.</li>
                                <li>Nama yang sudah ada tidak dobel — deskripsinya saja yang diperbarui. Tidak ada data yang dihapus.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer bg-light p-3">
                        <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-maroon" id="btnSubmitImport">Proses Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @php
        $dataExport = $kompetensi->sortBy('nama_kompetensi', SORT_NATURAL | SORT_FLAG_CASE)->values()
            ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kompetensi, 'deskripsi' => (string) $k->deskripsi_default, 'indikator' => $k->daftar_indikator]);
    @endphp
    <script src="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/sweetalert2@11/index.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Konfirmasi Hapus
            document.querySelectorAll('.btn-submit-delete').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    Swal.fire({ title: 'Hapus Kompetensi?', text: "Data ini akan terhapus permanen!", icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Hapus' }).then((result) => {
                        if (result.isConfirmed) this.closest('form').submit();
                    });
                });
            });

            // Live Search & Pagination
            const rowsPerPage = 10; let currentPage = 1;
            let allRows = Array.from(document.querySelectorAll('#tableBody .data-row'));
            let filteredRows = [...allRows];
            const searchInput = document.getElementById('searchInput');
            const paginationNav = document.getElementById('paginationNav');

            function updateTableDisplay() {
                let totalFiltered = filteredRows.length;
                if (totalFiltered === 0) {
                    allRows.forEach(row => row.style.display = 'none');
                    document.getElementById('emptyRow').style.display = '';
                    document.getElementById('paginationContainer').style.display = 'none';
                    return;
                } else {
                    document.getElementById('emptyRow').style.display = 'none';
                    document.getElementById('paginationContainer').style.display = 'flex';
                }

                let start = (currentPage - 1) * rowsPerPage; let end = start + rowsPerPage;
                allRows.forEach(row => row.style.display = 'none');
                filteredRows.slice(start, end).forEach((row, idx) => {
                    row.style.display = ''; row.querySelector('.row-no').innerText = start + idx + 1;
                });
                buildPaginationNav(totalFiltered);
            }

            function buildPaginationNav(totalFiltered) {
                let totalPages = Math.ceil(totalFiltered / rowsPerPage);
                paginationNav.innerHTML = '';
                if (totalPages <= 1) { document.getElementById('paginationContainer').style.display = 'none'; return; }

                let prevLi = document.createElement('li'); prevLi.className = 'page-item' + (currentPage === 1 ? ' disabled' : ''); prevLi.innerHTML = `<a class="page-link" href="#">&#8249;</a>`;
                prevLi.addEventListener('click', (e) => { e.preventDefault(); if(currentPage > 1) { currentPage--; updateTableDisplay(); } }); paginationNav.appendChild(prevLi);

                for (let i = 1; i <= totalPages; i++) {
                    let pageLi = document.createElement('li'); pageLi.className = 'page-item' + (currentPage === i ? ' active' : ''); pageLi.innerHTML = `<a class="page-link" href="#">${i}</a>`;
                    pageLi.addEventListener('click', (e) => { e.preventDefault(); currentPage = i; updateTableDisplay(); }); paginationNav.appendChild(pageLi);
                }

                let nextLi = document.createElement('li'); nextLi.className = 'page-item' + (currentPage === totalPages ? ' disabled' : ''); nextLi.innerHTML = `<a class="page-link" href="#">&#8250;</a>`;
                nextLi.addEventListener('click', (e) => { e.preventDefault(); if(currentPage < totalPages) { currentPage++; updateTableDisplay(); } }); paginationNav.appendChild(nextLi);
            }

            searchInput.addEventListener('input', function() {
                let query = this.value.toLowerCase().trim();
                filteredRows = allRows.filter(row => {
                    let textContext = Array.from(row.querySelectorAll('.search-target')).map(el => el.innerText.toLowerCase()).join(' ');
                    return textContext.includes(query);
                });
                currentPage = 1; updateTableDisplay();
            });

            updateTableDisplay();

            // Import: baca Excel di browser, kenali judul kolom secara longgar, kirim ke server
            document.getElementById('importForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const file = document.getElementById('excel_file').files[0]; if (!file) return;
                const btn = document.getElementById('btnSubmitImport');
                const selesai = () => { btn.disabled = false; btn.innerText = 'Proses Import'; };
                btn.disabled = true; btn.innerText = 'Memproses...';

                const reader = new FileReader();
                reader.onload = function(ev) {
                    let rows;
                    try {
                        const wb = XLSX.read(new Uint8Array(ev.target.result), { type: 'array' });
                        const ws = wb.Sheets[wb.SheetNames.find(n => !/petunjuk/i.test(n)) || wb.SheetNames[0]];
                        rows = bacaBaris(ws);
                    } catch (err) {
                        Swal.fire('File tidak terbaca', 'Pastikan file berformat .xlsx, .xls atau .csv.', 'error'); selesai(); return;
                    }
                    if (rows === null) {
                        Swal.fire('Kolom tidak ditemukan', 'Baris judul harus memuat kolom "Nama Kompetensi". Gunakan tombol Template agar formatnya pas.', 'error'); selesai(); return;
                    }
                    if (!rows.length) { Swal.fire('Kosong', 'Tidak ada baris kompetensi yang terisi.', 'warning'); selesai(); return; }

                    fetch("{{ route('admin.master_kompetensi.import') }}", {
                        method: "POST",
                        headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
                        body: JSON.stringify({ data: rows })
                    }).then(async res => {
                        let j = {}; try { j = await res.json(); } catch (x) {}
                        if (res.status === 419) throw new Error('Sesi login habis. Muat ulang halaman lalu coba lagi.');
                        if (!res.ok || !j.success) throw new Error(j.message || ('Server menolak (kode ' + res.status + ').'));
                        const det = (j.dilewati || []).length
                            ? '<div style="text-align:left;font-size:.85rem;max-height:180px;overflow:auto;margin-top:8px">' + j.dilewati.map(x => '• ' + x.replace(/</g, '&lt;')).join('<br>') + '</div>' : '';
                        return Swal.fire({ icon: 'success', title: 'Import selesai', html: j.message + det }).then(() => location.reload());
                    }).catch(err => Swal.fire('Import gagal', err.message || 'Gagal terhubung ke server.', 'error')).finally(selesai);
                };
                reader.readAsArrayBuffer(file);
            });
        });

        const DATA_KOMPETENSI = @json($dataExport);
        const JUDUL = ['ID', 'Nama Kompetensi', 'Deskripsi / Standar', 'Indikator Keberhasilan'];
        const PETUNJUK = [
            ['PETUNJUK IMPORT KOMPETENSI'], [],
            ['1. Isi data di sheet "Kompetensi". Jangan ubah baris judul (baris pertama).'],
            ['2. Kolom ID: biarkan KOSONG untuk kompetensi baru. Baris ber-ID (hasil Export) akan diperbarui.'],
            ['3. Nama Kompetensi wajib diisi. Deskripsi / Standar dan Indikator Keberhasilan boleh kosong.'],
            ['   Indikator Keberhasilan: satu indikator per baris di dalam sel yang sama (tekan Alt+Enter untuk pindah baris).'],
            ['4. Nama yang sudah ada tidak akan dobel; deskripsinya saja yang diperbarui.'],
            ['5. Menghapus baris di Excel TIDAK menghapus data di Sindikat (hapus lewat tombol di halaman).'],
            ['6. Deskripsi juga dipakai chatbot Sindi/Dika di halaman depan untuk menjawab pertanyaan pengunjung.'],
        ];

        const GARIS = { style: 'thin', color: { rgb: 'D9D9D9' } };
        const KOTAK = { top: GARIS, bottom: GARIS, left: GARIS, right: GARIS };
        function bukuKompetensi(baris, nama) {
            const ws = XLSX.utils.aoa_to_sheet([JUDUL, ...baris]);
            ws['!cols'] = [{ wch: 8 }, { wch: 42 }, { wch: 60 }, { wch: 70 }];
            ws['!rows'] = [{ hpt: 24 }];
            ws['!autofilter'] = { ref: 'A1:D' + (baris.length + 1) };
            const rng = XLSX.utils.decode_range(ws['!ref']);
            for (let r = rng.s.r; r <= rng.e.r; r++) {
                for (let c = 0; c <= 3; c++) {
                    const ref = XLSX.utils.encode_cell({ r, c });
                    if (!ws[ref]) ws[ref] = { t: 's', v: '' };
                    ws[ref].s = r === 0
                        ? { font: { bold: true, color: { rgb: 'FFFFFF' }, name: 'Calibri', sz: 11 }, fill: { fgColor: { rgb: '7C1316' } },
                            alignment: { horizontal: 'center', vertical: 'center' }, border: KOTAK }
                        : { font: { name: 'Calibri', sz: 11, bold: c === 1, color: { rgb: c === 0 ? '808080' : '1F2937' } },
                            fill: r % 2 === 0 ? { fgColor: { rgb: 'FCF0F1' } } : undefined,
                            alignment: { vertical: 'top', wrapText: c !== 0, horizontal: c === 0 ? 'center' : 'left' }, border: KOTAK };
                }
            }
            const wp = XLSX.utils.aoa_to_sheet(PETUNJUK); wp['!cols'] = [{ wch: 110 }];
            if (wp['A1']) wp['A1'].s = { font: { bold: true, sz: 14, color: { rgb: '7C1316' } } };
            for (let r = 2; r < PETUNJUK.length; r++) { const ref = 'A' + (r + 1); if (wp[ref]) wp[ref].s = { alignment: { wrapText: true, vertical: 'top' }, font: { sz: 11 } }; }
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Kompetensi');
            XLSX.utils.book_append_sheet(wb, wp, 'Petunjuk');
            XLSX.writeFile(wb, nama);
        }

        function exportKompetensi() {
            const tgl = new Date().toISOString().slice(0, 10);
            bukuKompetensi(DATA_KOMPETENSI.map(k => [k.id, k.nama, k.deskripsi, (k.indikator || []).join('\n')]), 'Kompetensi_Sindikat_' + tgl + '.xlsx');
        }

        function unduhTemplate() {
            bukuKompetensi([
                ['', 'Komunikasi Efektif dengan Pasien', 'Mampu menyampaikan informasi dengan jelas, sopan dan memastikan pasien memahami.', 'Memperkenalkan diri dan menjelaskan tujuan\nMenggunakan bahasa yang mudah dipahami pasien\nMengecek pemahaman pasien di akhir penjelasan'],
                ['', 'Pencegahan dan Pengendalian Infeksi (PPI)', 'Menerapkan kebersihan tangan 5 momen dan penggunaan APD sesuai standar.', 'Melakukan cuci tangan 6 langkah pada 5 momen\nMemakai dan melepas APD sesuai urutan'],
            ], 'Template_Kompetensi.xlsx');
        }

        // Ubah sheet -> [{baris, id, nama_kompetensi, deskripsi_default}]; null bila kolom nama tak ada.
        const URL_EDIT = @json(route('admin.master_kompetensi.edit', '__ID__'));
        let modalDetail = null;
        function lihatDetail(id) {
            const k = DATA_KOMPETENSI.find(x => x.id === id); if (!k) return;
            document.getElementById('kdNama').textContent = k.nama;
            const d = document.getElementById('kdDesk');
            d.textContent = k.deskripsi || 'Belum ada deskripsi.'; d.classList.toggle('kd-kosong', !k.deskripsi);
            const ul = document.getElementById('kdInd'); ul.innerHTML = '';
            (k.indikator || []).forEach(s => { const li = document.createElement('li'); li.textContent = s; ul.appendChild(li); });
            if (!(k.indikator || []).length) ul.innerHTML = '<div class="kd-kosong">Belum ada indikator keberhasilan. Klik Edit untuk menambahkan.</div>';
            document.getElementById('kdJml').textContent = (k.indikator || []).length ? k.indikator.length + ' indikator' : '';
            document.getElementById('kdEdit').href = URL_EDIT.replace('__ID__', id);
            (modalDetail = modalDetail || new bootstrap.Modal(document.getElementById('detailModal'))).show();
        }

        function bacaBaris(ws) {
            const aoa = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '', raw: false, blankrows: true });
            const norm = s => String(s || '').toLowerCase().replace(/[^a-z]/g, '');
            let h = -1, cNama = -1, cDesk = -1, cId = -1, cInd = -1;
            for (let r = 0; r < Math.min(aoa.length, 10) && h < 0; r++) {
                aoa[r].forEach((v, c) => {
                    const n = norm(v);
                    if (cNama < 0 && (n === 'namakompetensi' || n === 'kompetensi' || n === 'nama')) cNama = c;
                    else if (cDesk < 0 && (n.startsWith('deskripsi') || n.startsWith('standar') || n === 'keterangan')) cDesk = c;
                    else if (cId < 0 && n === 'id') cId = c;
                    else if (cInd < 0 && n.startsWith('indikator')) cInd = c;
                });
                if (cNama >= 0) h = r; else { cDesk = -1; cId = -1; cInd = -1; }
            }
            if (h < 0) return null;
            const out = [];
            for (let r = h + 1; r < aoa.length; r++) {
                const row = aoa[r];
                const nama = String(row[cNama] ?? '').trim();
                const desk = cDesk >= 0 ? String(row[cDesk] ?? '').trim() : '';
                const ind = cInd >= 0 ? String(row[cInd] ?? '').trim() : '';
                const id = cId >= 0 ? parseInt(String(row[cId]).trim(), 10) || null : null;
                if (!nama && !desk && !ind) continue;
                out.push({ baris: r + 1, id: id, nama_kompetensi: nama, deskripsi_default: desk, indikator_keberhasilan: ind });
            }
            return out;
        }
    </script>
@endsection