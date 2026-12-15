# Tahap 6 - Python ML Service (FastAPI + scikit-learn)

Layanan terpisah dari Laravel. Laravel (Tahap 7) mengirim dataset berlabel hasil WP ke `/train`, lalu memakai `/predict` untuk Mode Pengguna.

## Pasang & jalankan
Butuh Python 3.10+.

    cd ml_service
    python -m venv .venv
    .venv\Scripts\activate          # Windows   (Linux/macOS: source .venv/bin/activate)
    pip install -r requirements.txt
    copy .env.example .env          # Linux/macOS: cp .env.example .env  -> isi ML_API_KEY dengan string acak panjang
    uvicorn app.main:app --host 127.0.0.1 --port 8001

Dokumentasi interaktif: http://127.0.0.1:8001/docs  (tombol Authorize tidak ada; isi header `X-API-Key` manual di curl/Postman).
Jalankan hanya di 127.0.0.1 (satu mesin dengan Laravel) atau jaringan privat; jangan buka ke internet.

## Uji
    python -m unittest tests.test_training -v     # logika pelatihan/evaluasi/prediksi (16 test)
    python -m unittest tests.test_api -v          # endpoint HTTP (butuh fastapi + httpx)

## Coba cepat dengan curl (data SINTETIS, hanya untuk smoke test)
    python -m scripts.buat_contoh_data            # membuat sample_train.json
    curl -s http://127.0.0.1:8001/health
    curl -s -X POST http://127.0.0.1:8001/train -H "X-API-Key: <kunci>" -H "Content-Type: application/json" -d @sample_train.json
    curl -s -X POST http://127.0.0.1:8001/predict -H "X-API-Key: <kunci>" -H "Content-Type: application/json" \
         -d "{\"values\": {\"C1\":5,\"C2\":1,\"C3\":4,\"C4\":3,\"C5\":4,\"C6\":2}}"

## Endpoint (header `X-API-Key` wajib, kecuali /health)
| Method | Path | Fungsi |
|---|---|---|
| GET | /health | `{"status":"ok","model_loaded":bool}` (tanpa kunci; untuk indikator status di dashboard) |
| GET | /model | Info model aktif (jenis, split, random_state, waktu latih, akurasi, F1) |
| POST | /train | Latih MLP + Decision Tree pada satu split; kembalikan metrik lengkap |
| POST | /predict | Satu data -> label + probabilitas |
| POST | /predict/batch | Banyak data (maks 1000) -> untuk uji banding dengan narasumber |

### POST /train
Permintaan:

    {"features": ["C1","C2","C3","C4","C5","C6"],
     "split_ratio": "80:20",                 // "70:30" atau "80:20"
     "random_state": 123,                    // 0 .. 2147483647 (3 digit terakhir NIM)
     "deploy": true,                         // simpan model terbaik untuk /predict (default true)
     "hyperparameters": {"mlp": {"hidden_layer_sizes": [10], "max_iter": 2000, "learning_rate_init": 0.01},
                         "decision_tree": {"criterion": "gini", "max_depth": 5}},   // opsional
     "records": [{"id": 1, "C1": 4, "C2": 2, "C3": 3, "C4": 1, "C5": 5, "C6": 2, "label": "Layak"}, ...]}

Respons (ringkas):

    {"split_ratio":"80:20","random_state":123,"stratified":true,
     "jumlah_data":60,"jumlah_data_latih":48,"jumlah_data_uji":12,
     "distribusi_kelas":{"latih":{...},"uji":{...}}, "id_data_uji":[...],
     "labels":["Layak","Dipertimbangkan","Tidak Layak"],
     "models":[{"nama_model":"mlp","accuracy":0.75,"precision_macro":..,"recall_macro":..,"f1_macro":..,
                "labels":[...],"confusion_matrix":[[2,1,0],[1,1,2],[0,0,5]],   // baris = aktual, kolom = prediksi
                "per_class":[{"label":"Layak","precision":..,"recall":..,"f1_score":..,"support":3}],
                "hyperparameters":{...},
                "salah_klasifikasi":[{"id":17,"aktual":"Layak","prediksi":"Dipertimbangkan","keyakinan":0.81}]},
               {"nama_model":"decision_tree", ..., "pentingnya_fitur":{"C1":0.4,...}}],
     "best_model":"decision_tree","warnings":[],"deployed":true}

### POST /predict
    {"values": {"C1":5,"C2":1,"C3":4,"C4":3,"C5":4,"C6":2}}
    -> {"label":"Layak","probability":0.87,"probabilities":{"Layak":0.87,"Dipertimbangkan":0.10,"Tidak Layak":0.03},
        "model":"decision_tree","trained_at":"2026-12-14T..."}

### Format error (HTTP 4xx/5xx)
    {"error":"kode","message":"penjelasan","details":[...]}
Kode: `unauthorized` (401), `validation_error` / `data_kurang` / `kelas_tunggal` / `kolom_hilang` / `nilai_tidak_valid` /
`fitur_tidak_cocok` / `hyperparameter_tidak_valid` (422), `model_not_ready` (409), `server_misconfigured` (503), `internal_error` (500).

## Keputusan desain (untuk laporan)
- **Dua model:** Backpropagation = `MLPClassifier` (1 hidden layer 10 neuron, aktivasi logistic, adam, StandardScaler di-fit hanya pada data latih)
  dan `DecisionTreeClassifier` (max_depth 5). Keduanya memakai `random_state` yang sama.
- **Split:** `train_test_split` dengan jumlah data uji = ceil(N x 30% atau 20%), stratified bila tiap kelas >= 2 data (jika tidak, ada peringatan).
  60 data -> 42:18 (70:30) atau 48:12 (80:20).
- **Metrik:** confusion matrix, accuracy, precision/recall/F1 per kelas; rata-rata makro hanya atas kelas yang ada di data uji.
- **Model terbaik:** F1 makro tertinggi, lalu akurasi; jika seri dipilih Decision Tree. Model yang disimpan adalah model hasil latih pada
  data latih (konsisten dengan metrik yang dilaporkan), bukan dilatih ulang pada seluruh data.
- **`salah_klasifikasi`:** data uji yang salah, diurutkan dari yang paling yakin tetapi salah. Itu bahan untuk pertanyaan refleksi
  "data yang paling sulit diklasifikasikan". `id_data_uji` mencatat data mana yang jadi data uji.
- **Probabilitas Decision Tree** adalah proporsi kelas pada daun, sehingga sering 1.0; probabilitas MLP lebih halus.
- **Keamanan:** API key dibandingkan dengan `hmac.compare_digest`; tanpa `ML_API_KEY` server menolak semua permintaan berkunci (503).
  Model disimpan dengan joblib secara atomik; jangan pernah memuat file `.joblib` dari sumber lain.

## Perbedaan dengan rancangan Tahap 1
Ditambahkan: `deploy`, `hyperparameters`, `id_data_uji`, `salah_klasifikasi`, `pentingnya_fitur`, `GET /model`, dan `/health` tanpa versi sklearn.
Tahap 7 akan menyesuaikan tabel `model_evaluations` untuk menyimpan sebagian dari field tambahan ini.

## Catatan
- Pada data sintetis contoh, akurasi sekitar 0.67-0.78 (kelas "Dipertimbangkan" paling sulit karena berada di pita tengah peringkat).
  Itu wajar: label berasal dari peringkat WP, bukan dari fungsi yang dapat dipisah tegas oleh 6 fitur bulat 1-5.
  Angka untuk laporan harus berasal dari data asli kelompok.
- FastAPI belum dijalankan di sandbox pembuatan (paket tidak tersedia); logika pelatihan sudah diuji. Kirim output jika `tests.test_api` gagal.
