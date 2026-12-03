#!/usr/bin/env bash
# Pasang / perbarui layanan wajah di server produksi (jalankan sebagai root dari folder aplikasi).
#   bash face-service/pasang_server.sh
# Syarat: model .onnx sudah ada di face-service/models/ (disalin dari lokal / opencv_zoo),
#         FACE_SERVICE_TOKEN sudah ada di .env aplikasi.
set -euo pipefail
cd "$(dirname "$0")"
DIR="$(pwd)"
APP_DIR="$(dirname "$DIR")"

for m in face_detection_yunet_2023mar.onnx face_recognition_sface_2021dec.onnx; do
  [ -s "models/$m" ] || { echo "Model models/$m belum ada"; exit 1; }
done

TOKEN="$(grep -E '^FACE_SERVICE_TOKEN=' "$APP_DIR/.env" | head -1 | cut -d= -f2- | tr -d '"')"
[ -n "$TOKEN" ] || { echo "FACE_SERVICE_TOKEN belum diisi di $APP_DIR/.env"; exit 1; }

if [ ! -x .venv/bin/python ]; then
  python3 -m venv .venv
fi
.venv/bin/pip install -q --upgrade pip
.venv/bin/pip install -q -r requirements.txt

# Token disimpan terpisah (hanya root & www yang bisa baca), bukan di file unit
install -m 640 -o root -g www /dev/null /etc/sindikat-wajah.env
echo "FACE_TOKEN=$TOKEN" > /etc/sindikat-wajah.env

cat > /etc/systemd/system/sindikat-wajah.service <<EOF
[Unit]
Description=Sindikat - layanan pencocok wajah (OpenCV)
After=network.target

[Service]
User=www
Group=www
WorkingDirectory=$DIR
EnvironmentFile=/etc/sindikat-wajah.env
Environment=FACE_HOST=127.0.0.1
Environment=FACE_PORT=8099
Environment=OMP_NUM_THREADS=2
ExecStart=$DIR/.venv/bin/python $DIR/app.py
Restart=always
RestartSec=3
MemoryMax=1G
NoNewPrivileges=true
PrivateTmp=true

[Install]
WantedBy=multi-user.target
EOF

chown -R www:www "$DIR/.venv" "$DIR/models"
systemctl daemon-reload
systemctl enable --now sindikat-wajah
systemctl restart sindikat-wajah
sleep 3
curl -fsS http://127.0.0.1:8099/sehat && echo " <- layanan wajah OK"
