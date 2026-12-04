"""
Layanan pencocok wajah Sindikat (hanya untuk 127.0.0.1).

POST /embed  {"gambar": "<base64 JPEG/PNG>"}  (header X-Token wajib)
 -> {"ok": true, "embedding": [128 float], "landmark": {...}, "skor_deteksi": .., "lebar_wajah": .., "ketajaman": ..}
 -> {"ok": false, "kode": "tanpa_wajah" | "banyak_wajah" | "wajah_kecil" | "buram" | "gambar_rusak", "pesan": "..."}

GET /sehat -> {"ok": true}

Model: YuNet (deteksi + 5 titik wajah) dan SFace (embedding 128 dimensi), keduanya dari OpenCV Zoo.
Perbandingan (cosine) dilakukan di Laravel supaya ambang bisa diatur admin.
"""
import base64
import hmac
import json
import os
import sys
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

import cv2
import numpy as np

DIR = os.path.dirname(os.path.abspath(__file__))
MODEL_DETEKSI = os.path.join(DIR, "models", "face_detection_yunet_2023mar.onnx")
MODEL_KENALI = os.path.join(DIR, "models", "face_recognition_sface_2021dec.onnx")

HOST = os.environ.get("FACE_HOST", "127.0.0.1")
PORT = int(os.environ.get("FACE_PORT", "8099"))
TOKEN = os.environ.get("FACE_TOKEN", "")
MAKS_BYTE = 3 * 1024 * 1024       # gambar maks 3 MB
LEBAR_KERJA = 640                 # gambar diperkecil ke lebar ini sebelum deteksi
MIN_LEBAR_WAJAH = 90              # px pada LEBAR_KERJA (wajah terlalu jauh -> tolak)
MIN_KETAJAMAN = 15.0              # variansi Laplacian area wajah (di bawah ini dianggap buram); foto lolos median ±190

_lokal = threading.local()        # model OpenCV tidak thread-safe -> satu instance per thread


def model():
    if not hasattr(_lokal, "det"):
        _lokal.det = cv2.FaceDetectorYN.create(MODEL_DETEKSI, "", (320, 320), 0.8, 0.3, 50)
        _lokal.rec = cv2.FaceRecognizerSF.create(MODEL_KENALI, "")
    return _lokal.det, _lokal.rec


def gagal(kode, pesan):
    return {"ok": False, "kode": kode, "pesan": pesan}


def proses(b64):
    try:
        data = base64.b64decode(b64.split(",", 1)[-1], validate=False)
    except Exception:
        return gagal("gambar_rusak", "Gambar tidak bisa dibaca.")
    if not data or len(data) > MAKS_BYTE:
        return gagal("gambar_rusak", "Ukuran gambar tidak valid.")
    img = cv2.imdecode(np.frombuffer(data, np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        return gagal("gambar_rusak", "Format gambar tidak dikenali.")

    h, w = img.shape[:2]
    if w > LEBAR_KERJA:
        skala = LEBAR_KERJA / w
        img = cv2.resize(img, (LEBAR_KERJA, int(round(h * skala))), interpolation=cv2.INTER_AREA)
        h, w = img.shape[:2]

    det, rec = model()
    det.setInputSize((w, h))
    _, wajah = det.detect(img)
    if wajah is None or len(wajah) == 0:
        return gagal("tanpa_wajah", "Wajah tidak terdeteksi. Pastikan wajah terlihat jelas dan cukup terang.")

    # Wajah lain yang cukup besar di belakang = tolak (cegah absen titipan berdua di satu foto)
    utama = max(wajah, key=lambda f: f[2] * f[3])
    besar = [f for f in wajah if f[2] >= utama[2] * 0.6]
    if len(besar) > 1:
        return gagal("banyak_wajah", "Terdeteksi lebih dari satu wajah. Pastikan hanya Anda yang ada di kamera.")

    x, y, fw, fh = [float(v) for v in utama[:4]]
    if fw < MIN_LEBAR_WAJAH:
        return gagal("wajah_kecil", "Wajah terlalu jauh. Dekatkan HP ke wajah.")

    x0, y0 = max(int(x), 0), max(int(y), 0)
    x1, y1 = min(int(x + fw), w), min(int(y + fh), h)
    abu = cv2.cvtColor(img[y0:y1, x0:x1], cv2.COLOR_BGR2GRAY)
    tajam = float(cv2.Laplacian(abu, cv2.CV_64F).var()) if abu.size else 0.0
    if tajam < MIN_KETAJAMAN:
        hasil = gagal("buram", "Foto kurang tajam. Lap lensa kamera depan, cari tempat lebih terang, dan tahan HP tetap diam saat difoto.")
        hasil["ketajaman"] = round(tajam, 1)
        return hasil

    sejajar = rec.alignCrop(img, utama)
    fitur = rec.feature(sejajar).flatten().astype(float)
    norma = float(np.linalg.norm(fitur)) or 1.0
    fitur = (fitur / norma).tolist()

    # 5 titik YuNet: mata kanan, mata kiri, hidung, mulut kanan, mulut kiri (dari sisi gambar)
    t = [float(v) for v in utama[4:14]]
    titik = {"mata_a": t[0:2], "mata_b": t[2:4], "hidung": t[4:6], "mulut_a": t[6:8], "mulut_b": t[8:10]}

    return {
        "ok": True,
        "embedding": [round(v, 6) for v in fitur],
        "landmark": titik,
        "kotak": [x, y, fw, fh],
        "skor_deteksi": round(float(utama[14]), 4),
        "lebar_wajah": round(fw, 1),
        "lebar_gambar": w,
        "ketajaman": round(tajam, 1),
    }


class Handler(BaseHTTPRequestHandler):
    server_version = "SindikatWajah/1.0"

    def _kirim(self, kode, isi):
        b = json.dumps(isi).encode()
        self.send_response(kode)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(b)))
        self.end_headers()
        self.wfile.write(b)

    def _izin(self):
        return TOKEN and hmac.compare_digest(self.headers.get("X-Token", ""), TOKEN)

    def do_GET(self):
        if self.path == "/sehat":
            return self._kirim(200, {"ok": True})
        self._kirim(404, {"ok": False})

    def do_POST(self):
        if not self._izin():
            return self._kirim(401, gagal("token", "Token layanan salah."))
        if self.path != "/embed":
            return self._kirim(404, {"ok": False})
        n = int(self.headers.get("Content-Length") or 0)
        if n <= 0 or n > MAKS_BYTE * 2:
            return self._kirim(413, gagal("gambar_rusak", "Ukuran permintaan tidak valid."))
        try:
            isi = json.loads(self.rfile.read(n))
            hasil = proses(str(isi.get("gambar", "")))
        except Exception as e:  # jangan pernah bocorkan stack trace
            print("error:", repr(e), file=sys.stderr, flush=True)
            return self._kirim(500, gagal("internal", "Gagal memproses gambar."))
        self._kirim(200, hasil)

    def log_message(self, fmt, *args):  # log ringkas tanpa isi gambar
        sys.stderr.write("%s %s\n" % (self.address_string(), fmt % args))


if __name__ == "__main__":
    if not TOKEN:
        sys.exit("FACE_TOKEN wajib diisi.")
    for f in (MODEL_DETEKSI, MODEL_KENALI):
        if not os.path.isfile(f):
            sys.exit("Model tidak ditemukan: " + f)
    print(f"Layanan wajah jalan di http://{HOST}:{PORT}", flush=True)
    ThreadingHTTPServer((HOST, PORT), Handler).serve_forever()
