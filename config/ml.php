<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Layanan Machine Learning (Python)
    |--------------------------------------------------------------------------
    |
    | Pengaturan endpoint, autentikasi, batas waktu request, dan jumlah minimum
    | data untuk komunikasi antara aplikasi utama dan layanan ML.
    |
    */

    'base_url' => env('ML_BASE_URL', 'http://127.0.0.1:8001'),
    'api_key' => env('ML_API_KEY', ''),
    'timeout' => (int) env('ML_TIMEOUT', 5),          // detik, untuk /predict dan /health
    'train_timeout' => (int) env('ML_TRAIN_TIMEOUT', 90),   // detik, untuk /train
    'min_records' => (int) env('ML_MIN_RECORDS', 60),     // samakan dengan ML_MIN_RECORDS di layanan Python
];
