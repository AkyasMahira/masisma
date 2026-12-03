<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Chatbot Sindi (dibaca lewat config karena server memakai config:cache -> env() di luar config bernilai null)
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
    ],

    // Layanan pencocok wajah (face-service/app.py) untuk absen wajah; hanya di 127.0.0.1
    'wajah' => [
        'url' => env('FACE_SERVICE_URL', 'http://127.0.0.1:8099'),
        'token' => env('FACE_SERVICE_TOKEN'),
    ],

    // API data pegawai (orientasi pegawai) & API SLG Survei (rekomendasi pelatihan)
    'masdayat' => [
        'url' => env('MASDAYAT_API_URL', 'http://192.168.244.104/masdayat/api/v1'),
        'key' => env('MASDAYAT_API_KEY'),
    ],
    'slg_survei' => [
        'url' => env('SLG_SURVEI_URL', 'http://103.139.47.173/slgsurvei/tna-ikm'),
        'key' => env('SLG_SURVEI_KEY'),
    ],

];
