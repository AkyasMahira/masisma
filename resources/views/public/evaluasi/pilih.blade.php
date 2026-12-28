<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluasi Pelatihan - RSUD Simpang Lima Gumul</title>
    <link rel="icon" type="image/png" href="{{ asset('icon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/cdn/cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/cdn/fastly.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css') }}">
    <style>
        :root { --primary-color:#7c1316; --primary-light:#fcebeb; --text-dark:#1f2937; --text-muted:#64748b; }
        body { background:#f0f2f5; font-family:'Poppins',sans-serif; color:var(--text-dark); padding:20px 14px 60px; }
        .wrap { max-width:820px; margin:0 auto; }
        .back-link { color:var(--text-muted); text-decoration:none; font-weight:600; font-size:14px; display:inline-flex; align-items:center; gap:6px; margin-bottom:14px; }
        .back-link:hover { color:var(--primary-color); text-decoration:none; }
        .head { background:#fff; border-radius:16px; border-top:5px solid var(--primary-color); box-shadow:0 10px 30px rgba(0,0,0,.08); padding:26px 28px; margin-bottom:18px; }
        .head h1 { font-size:24px; font-weight:700; color:var(--primary-color); margin:0 0 6px; }
        .head p { color:var(--text-muted); font-size:14px; margin:0; }
        .search { position:relative; margin-bottom:14px; }
        .search i { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:#94a3b8; }
        .search input { width:100%; border:1px solid #cbd5e0; border-radius:12px; padding:12px 14px 12px 42px; font-size:14px; background:#fff; }
        .search input:focus { outline:none; border-color:var(--primary-color); box-shadow:0 0 0 3px rgba(124,19,22,.08); }
        .item { display:flex; align-items:center; gap:14px; background:#fff; border-radius:14px; padding:14px 18px; margin-bottom:10px; text-decoration:none; color:inherit; border:1px solid transparent; box-shadow:0 4px 6px rgba(0,0,0,.02); transition:.15s; }
        .item:hover { border-color:#e8c2c4; transform:translateY(-1px); text-decoration:none; color:inherit; box-shadow:0 8px 18px rgba(124,19,22,.08); }
        .ic { width:42px; height:42px; border-radius:12px; background:var(--primary-light); color:var(--primary-color); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .tx { flex:1; min-width:0; }
        .tx b { display:block; font-size:14.5px; font-weight:600; }
        .tx small { color:var(--text-muted); font-size:12.5px; }
        .go { color:#cbd5e0; }
        .empty { text-align:center; color:var(--text-muted); background:#fff; border-radius:14px; padding:28px; }
        .lain { display:block; text-align:center; margin-top:16px; color:var(--text-muted); font-size:13px; }
        .lain a { color:var(--primary-color); font-weight:600; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/sindikat.css') }}?v={{ @filemtime(public_path('css/sindikat.css')) }}">
</head>
<body>
<div class="wrap">
    <a href="{{ route('landing') }}" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Beranda</a>

    <div class="head text-center">
        <div class="ic mx-auto mb-3" style="width:64px;height:64px;font-size:26px;"><i class="fas fa-link"></i></div>
        <h1>Evaluasi Pelatihan</h1>
        <p>Form evaluasi setiap pelatihan dibuka melalui <b>link khusus yang dibagikan panitia</b> kepada peserta
           (lewat grup WhatsApp, email, atau QR code saat pelatihan).</p>
    </div>
    <div class="empty"><i class="fas fa-info-circle d-block mb-2" style="font-size:22px;color:var(--primary-color);"></i>
        Belum menerima link evaluasi? Silakan hubungi panitia pelatihan Anda.</div>
</div>
</body>
</html>
