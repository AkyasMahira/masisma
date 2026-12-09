{{-- Gaya ID card peserta magang (dipakai dashboard mahasiswa & portal kampus) --}}
<style>
        /* =========================================
           2. ID CARD STYLES (GENERATOR) - FIXED
           ========================================= */
        
        .id-card-wrapper {
            width: 320px;
            height: 520px;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        /* Background Decoration Pattern */
        .card-bg-decoration {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 20px 20px; opacity: 0.5; z-index: 0;
        }

        /* --- LARGE BACKGROUND LOGOS (FIXED POSITIONS) --- */
        .card-big-bg-logo {
            position: absolute;
            top: 90%; /* Posisi vertikal tengah */
            transform: translateY(-50%);
            width: 300px; 
            height: 300px;
            object-fit: contain;
            opacity: 0.12; /* Transparan */
            z-index: 1; 
            pointer-events: none;
        }

        /* Geser ke KIRI */
        .bg-left {
            left: -120px; 
        }

        /* Geser ke KANAN */
        .bg-right {
            right: -120px; 
            left: auto; /* Penting: Reset left agar right berfungsi */
        }

        /* --- HEADER SHAPE --- */
        .card-header-shape {
            width: 100%; height: 140px;
            background: linear-gradient(135deg, #7c1316 0%, #a3191d 100%);
            border-bottom-left-radius: 40px; border-bottom-right-radius: 40px;
            position: relative; z-index: 2; color: white;
            display: flex; justify-content: center; align-items: flex-start;
            padding: 25px 20px 0 20px;
        }
/* THEME GREEN (Non-Kesehatan) */
.id-card-wrapper.theme-green .card-header-shape { background: linear-gradient(135deg, #065f46 0%, #10b981 100%) !important; }
.id-card-wrapper.theme-green .card-role { background-color: #ecfdf5 !important; color: #065f46 !important; border-color: #a7f3d0 !important; }
.id-card-wrapper.theme-green .qr-text { color: #065f46 !important; }
.id-card-wrapper.theme-green .card-footer-shape { background: #065f46 !important; }
        .card-title-text {
            text-align: center; color: white;
        }
        .card-title-text h6 { font-size: 11px; text-transform: uppercase; letter-spacing: 3px; margin-bottom: 4px; opacity: 0.9; }
        .card-title-text h4 { font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin: 0; line-height: 1.1; }

        /* Photo Section */
        .card-photo-container {
            margin-top: -35px; 
            z-index: 3; 
            position: relative;
        }

        .card-photo {
            width: 110px; height: 110px; border-radius: 50%;
            object-fit: cover; border: 5px solid #ffffff;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15); background: #f1f5f9;
        }

        /* Content Section */
        .card-content {
            padding: 5px 25px 15px 25px; width: 100%; 
            z-index: 3;
            flex-grow: 1; display: flex; flex-direction: column; align-items: center;
        }

        .card-name { font-size: 18px; font-weight: 700; color: #1e293b; margin-top: 8px; line-height: 1.2; }
        .card-role { 
            background-color: #fef2f2; color: #7c1316; 
            font-size: 10px; font-weight: 700; 
            padding: 4px 12px; border-radius: 20px; 
            margin-top: 6px; margin-bottom: 15px;
            letter-spacing: 0.5px; border: 1px solid #fecaca; text-transform: uppercase;
        }

        /* Detail Lines */
        .detail-box { width: 100%; text-align: left; }
        .detail-row {
            display: flex; justify-content: space-between;
            border-bottom: 1px dashed #cbd5e1; padding: 6px 0;
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: #64748b; font-weight: 600; font-size: 10px; text-transform: uppercase; }
        .detail-val { color: #334155; font-weight: 700; text-align: right; max-width: 65%; font-size: 11px; }

        /* QR Section */
        .card-qr-section {
            margin-top: auto; 
            margin-bottom: 25px; 
            z-index: 3;
            background: white; 
            padding: 6px; 
            border-radius: 8px;
            border: 1px solid #f1f5f9; 
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            position: relative;
            min-width: 90px; 
        }
        
        .card-qr img { width: 65px; height: 65px; display: block; margin: 0 auto; }
        
        .qr-text { 
            font-size: 9px; font-weight: 700; color: #7c1316; margin-top: 4px; 
            letter-spacing: 1px; display: block; 
        }

        /* Footer Shape */
        .card-footer-shape {
            position: absolute; bottom: 0; left: 0; width: 100%; height: 15px;
            background: #7c1316; z-index: 2;
        }
</style>
