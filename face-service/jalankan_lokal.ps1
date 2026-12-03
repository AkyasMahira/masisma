# Jalankan layanan wajah + Laravel untuk uji lokal (APP_ENV=lokal). Tutup jendela ini untuk berhenti.
$root = Split-Path $PSScriptRoot -Parent
$token = (Select-String -Path "$root\.env.lokal" -Pattern '^FACE_SERVICE_TOKEN=(.*)$').Matches[0].Groups[1].Value
$env:FACE_TOKEN = $token
Start-Process -NoNewWindow -FilePath "$PSScriptRoot\.venv\Scripts\python.exe" -ArgumentList "$PSScriptRoot\app.py"
$env:APP_ENV = 'lokal'
Set-Location $root
php artisan serve --host=127.0.0.1 --port=8000
