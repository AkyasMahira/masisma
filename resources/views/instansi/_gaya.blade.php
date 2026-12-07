{{-- Gaya bersama halaman portal instansi (MoU, Rekap & Laporan) --}}
<style>
    .ins-page { --mr:#7c1316; --mr2:#a3191d; --mr-s:#fcf0f1; --ink:#0f172a; --mut:#64748b; --line:#eef2f6; }
    .ins-hero { background:linear-gradient(120deg,#7c1316 0%,#5f0f12 60%,#3f0a0c 100%); color:#fff; border-radius:22px; padding:26px 30px; margin-bottom:1.25rem; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px; box-shadow:0 18px 40px -18px rgba(124,19,22,.55); position:relative; overflow:hidden; }
    .ins-hero::before { content:''; position:absolute; right:-60px; top:-80px; width:240px; height:240px; border-radius:50%; background:radial-gradient(circle,rgba(255,255,255,.14),transparent 70%); pointer-events:none; }
    .ins-hero::after { content:''; position:absolute; right:120px; bottom:-90px; width:180px; height:180px; border-radius:50%; background:rgba(255,255,255,.05); pointer-events:none; }
    .ins-hero h4 { font-weight:800; margin:2px 0 4px; letter-spacing:-.01em; }
    .ins-eyebrow { font-size:.72rem; text-transform:uppercase; letter-spacing:.08em; opacity:.75; font-weight:700; }
    .ins-sub { opacity:.9; font-size:.9rem; }
    .ins-card { background:#fff; border-radius:18px; border:1px solid var(--line); box-shadow:0 6px 24px -12px rgba(15,23,42,.12); overflow:hidden; }
    .ins-card-title { font-weight:800; color:var(--ink); font-size:.95rem; margin-bottom:1rem; display:flex; align-items:center; gap:8px; }
    .ins-card-title i { color:var(--mr); }
    .ins-pill { display:inline-flex; align-items:center; gap:4px; padding:4px 11px; border-radius:30px; font-size:.72rem; font-weight:700; white-space:nowrap; }
    .ins-field { background:#f8fafc; border:1px solid var(--line); border-radius:12px; padding:10px 14px; height:100%; display:flex; flex-direction:column; gap:2px; }
    .ins-field span { font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:var(--mut); font-weight:700; }
    .ins-field b { color:var(--ink); }
    .ins-doc { display:flex; align-items:center; gap:14px; padding:12px 14px; border:1px solid var(--line); border-radius:14px; margin-bottom:10px; text-decoration:none; transition:.15s; }
    .ins-doc:hover { border-color:var(--mr); background:var(--mr-s); transform:translateY(-1px); }
    .ins-doc-ic { width:40px; height:40px; border-radius:11px; background:var(--mr-s); color:var(--mr); display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }

    /* Statistik */
    .ins-stat { background:#fff; border:1px solid var(--line); border-radius:16px; padding:16px 18px; height:100%; display:flex; align-items:center; gap:14px; box-shadow:0 6px 20px -14px rgba(15,23,42,.18); }
    .ins-stat-ic { width:46px; height:46px; border-radius:13px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
    .ins-stat .n { font-size:1.55rem; font-weight:800; line-height:1.05; color:var(--ink); }
    .ins-stat .l { color:var(--mut); font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }

    /* Toolbar */
    .ins-tabs { display:inline-flex; flex-wrap:wrap; gap:4px; background:#f1f5f9; padding:4px; border-radius:14px; }
    .ins-tabs a { padding:7px 14px; border-radius:10px; font-weight:700; font-size:.8rem; color:var(--mut); text-decoration:none; transition:.15s; }
    .ins-tabs a:hover { color:var(--mr); }
    .ins-tabs a.active { background:#fff; color:var(--mr); box-shadow:0 2px 8px rgba(15,23,42,.08); }
    .ins-search { position:relative; }
    .ins-search i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#94a3b8; }
    .ins-search input { padding-left:34px; border-radius:12px; border:1px solid #e2e8f0; min-width:240px; height:38px; font-size:.85rem; }
    .ins-search input:focus { border-color:var(--mr); box-shadow:0 0 0 .2rem rgba(124,19,22,.1); }
    .ins-btn { background:var(--mr); color:#fff; border:none; border-radius:12px; font-weight:700; height:38px; padding:0 16px; font-size:.85rem; }
    .ins-btn:hover { background:var(--mr2); color:#fff; }

    /* Tabel */
    .ins-table { margin:0; }
    .ins-table thead th { background:#fafbfc; color:var(--mut); font-size:.68rem; text-transform:uppercase; letter-spacing:.06em; font-weight:800; border-bottom:1px solid var(--line); padding:12px 14px; white-space:nowrap; }
    .ins-table tbody td { padding:12px 14px; border-color:var(--line); vertical-align:middle; }
    .ins-table tbody tr.ins-row:hover td { background:#fffafa; }
    .ins-avatar { width:36px; height:36px; border-radius:50%; background:var(--mr-s); color:var(--mr); font-weight:800; font-size:.8rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .ins-name { font-weight:700; color:var(--ink); line-height:1.2; }
    .ins-meta { font-size:.75rem; color:var(--mut); }
    .st-selesai { background:#dcfce7; color:#15803d; } .st-jalan { background:#fef3c7; color:#b45309; } .st-none { background:#f1f5f9; color:#64748b; }
    .ins-nilai { display:inline-flex; align-items:center; justify-content:center; min-width:48px; height:30px; padding:0 10px; border-radius:9px; font-weight:800; background:var(--mr-s); color:var(--mr); }
    .ins-nilai.kosong { background:#f8fafc; color:#94a3b8; font-weight:600; }
    .ins-act { font-size:.72rem; font-weight:700; border-radius:9px; padding:6px 10px; text-decoration:none; display:inline-flex; align-items:center; gap:5px; border:1px solid transparent; cursor:pointer; transition:.15s; background:none; }
    .ins-act.a1 { background:var(--mr); color:#fff; } .ins-act.a1:hover { background:var(--mr2); }
    .ins-act.a2 { background:#fff; color:var(--mr); border-color:#f3c9cb; } .ins-act.a2:hover { background:var(--mr-s); }
    .ins-act.a3 { background:#f1f5f9; color:#334155; } .ins-act.a3:hover { background:#e2e8f0; }
    .ins-act.a3[aria-expanded="true"] { background:#334155; color:#fff; }
    .ins-detail td { background:#fbfcfe !important; padding:0 !important; }
    .ins-detail-in { padding:18px 20px; display:grid; gap:14px; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); }
    .ins-box { background:#fff; border:1px solid var(--line); border-radius:14px; padding:14px 16px; }
    .ins-box h6 { font-size:.78rem; font-weight:800; color:var(--mr); text-transform:uppercase; letter-spacing:.04em; margin-bottom:10px; display:flex; align-items:center; gap:6px; }
    .ins-kv { display:flex; justify-content:space-between; gap:10px; padding:6px 0; border-bottom:1px dashed var(--line); font-size:.82rem; }
    .ins-kv:last-child { border-bottom:0; }
    .ins-kv span { color:var(--mut); }
    .ins-chip { display:inline-flex; align-items:center; gap:5px; padding:5px 10px; border-radius:9px; font-size:.78rem; font-weight:700; }
    .ins-grp { display:flex; justify-content:space-between; align-items:center; padding:12px 18px; background:linear-gradient(90deg,var(--mr-s),#fff); border-bottom:1px solid var(--line); font-weight:800; color:var(--mr); }
    .ins-materi { display:flex; align-items:center; gap:8px; padding:5px 0; font-size:.8rem; border-bottom:1px dashed var(--line); }
    .ins-materi:last-child { border-bottom:0; }
    .pagination { margin-bottom:0; }
    .pagination .page-link { border-radius:9px !important; margin:0 2px; color:var(--mr); border-color:var(--line); }
    .pagination .active .page-link { background:var(--mr); border-color:var(--mr); color:#fff; }
    @media (max-width: 575px) { .ins-hero { padding:20px; } .ins-search input { min-width:0; width:100%; } }
</style>
