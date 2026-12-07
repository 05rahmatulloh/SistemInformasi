# Sistem Pendukung Keputusan dan Prediksi Seleksi Penerima Beasiswa Internal Fakultas
Metode: Weighted Product (WP) + Klasifikasi Machine Learning (MLP/Backpropagation & Decision Tree)

## 1. Arsitektur Sistem

```
 Browser (Admin / Penilai / Pimpinan / Pengguna)
        |  HTTPS (Blade + Tailwind + Chart.js)
        v
 +--------------------------+        SQL (Eloquent)        +-----------------+
 |  Laravel 11+ (Web App)   | <--------------------------> |  MySQL / PgSQL  |
 |  - Auth, RBAC, Policy    |                              +-----------------+
 |  - WpService (hitung WP) |
 |  - MlClient (HTTP Client)|        REST/JSON (X-API-Key)
 |  - DomPDF, Laravel-Excel | ---------------------------> +-----------------------+
 +--------------------------+                              |  Python ML Service    |
                                                           |  FastAPI + scikit-learn|
                                                           |  pandas, numpy, joblib |
                                                           +-----------------------+
```

Pembagian tanggung jawab:
- **Laravel**: autentikasi, RBAC, CRUD, perhitungan WP (`App\Services\WpService`), penyimpanan hasil, dashboard, ekspor.
- **Python ML**: terima dataset (JSON), latih 2 model, hitung metrik, simpan model terbaik (`joblib`), melayani prediksi.
- **Alur data**: Laravel menghitung WP -> label -> kirim dataset berlabel ke `/train` -> hasil metrik disimpan di `model_evaluations` -> Mode Pengguna memanggil `/predict`.
- **Graceful fallback**: `MlClient` memakai timeout 5 detik + `Http::retry(1)`; bila gagal, UI menampilkan pesan "Layanan prediksi tidak tersedia", fitur WP tetap berjalan. Dashboard admin memanggil `GET /health` (cache 30 detik).

## 2. Kebutuhan Fungsional

| Kode | Aktor | Kebutuhan |
|---|---|---|
| FR-01 | Semua | Login/logout, proteksi route berdasarkan peran |
| FR-02 | Admin | CRUD akun pengguna dan role |
| FR-03 | Admin | CRUD kriteria (kode, nama, jenis, bobot, aktif/nonaktif) |
| FR-04 | Admin | CRUD skala penilaian per kriteria |
| FR-05 | Admin | CRUD alternatif + import Excel/CSV (>= 60 data) |
| FR-06 | Admin | Re-train model dari web: pilih split 70:30 / 80:20 dan `random_state` |
| FR-07 | Penilai | Lihat daftar pelamar |
| FR-08 | Penilai | Input/edit nilai kriteria memakai pilihan `skala_penilaians` |
| FR-09 | Penilai | Lihat langkah WP transparan: Wj, vektor S, vektor V, peringkat, label |
| FR-10 | Pimpinan | Dashboard: penerima, peringkat WP, grafik evaluasi model |
| FR-11 | Pimpinan | Bandingkan prediksi model terbaik vs keputusan manual narasumber (>= 10 data) |
| FR-12 | Pimpinan | Ekspor laporan seleksi & evaluasi (PDF/Excel) |
| FR-13 | Pengguna | Mode Prediksi Cepat: input nilai kriteria -> label + probabilitas |
| FR-14 | Admin | Atur threshold label kelayakan (2 atau 3 kelas) |

## 3. Kebutuhan Non-Fungsional

| Aspek | Kode | Rancangan |
|---|---|---|
| Keamanan | NFR-01 | CSRF (`@csrf`), Bcrypt (cast `hashed`), middleware `role:`, Policy, Form Request validation |
| | NFR-02 | Endpoint Python hanya menerima `X-API-Key` dari Laravel; Mode Pengguna dibatasi `throttle:30,1` |
| Kinerja | NFR-03 | WP dan prediksi < 2 detik; hitung WP in-memory dari 1 query |
| | NFR-04 | Eager loading: `Alternatif::with('penilaians.skala','penilaians.kriteria')`; tanpa N+1 |
| Ketersediaan | NFR-05 | Timeout + try/catch + pesan fallback; indikator status ML di dashboard admin |
| Kemudahan Pakai | NFR-06 | Responsif (Tailwind), menu per peran, halaman langkah WP bernomor sesuai rumus manual |

## 4. Skema Database (11 tabel)

Notasi: PK = primary key, FK = foreign key, UQ = unique.

**users**: id BIGINT PK; name VARCHAR(255); email VARCHAR(255) UQ; password VARCHAR(255); role ENUM(admin,penilai,pimpinan); remember_token; timestamps.

**kriterias**: id PK; kode_kriteria VARCHAR(10) UQ; nama_kriteria VARCHAR(100); jenis ENUM(benefit,cost); bobot DECIMAL(8,4); keterangan TEXT NULL; is_active BOOL; urutan SMALLINT; timestamps.

**skala_penilaians**: id PK; kriteria_id FK->kriterias.id; nilai_skala DECIMAL(8,2); deskripsi_rentang VARCHAR(150); UQ(kriteria_id, nilai_skala); UQ(id, kriteria_id).

**alternatifs**: id PK; nim VARCHAR(20) UQ; nama_mahasiswa VARCHAR(120); prodi VARCHAR(100); semester TINYINT; status_manual_narasumber ENUM(Layak,Dipertimbangkan,Tidak Layak) NULL.

**penilaians**: id PK; alternatif_id FK->alternatifs.id; kriteria_id FK->kriterias.id; skala_penilaian_id; nilai_aktual DECIMAL(12,2) NULL; penilai_id FK->users.id; UQ(alternatif_id, kriteria_id); **FK komposit (skala_penilaian_id, kriteria_id) -> skala_penilaians(id, kriteria_id)**.

**batch_perhitungans**: id PK; nama_batch; threshold_layak DECIMAL(8,6); threshold_dipertimbangkan DECIMAL(8,6) NULL; dibuat_oleh FK->users.id.

**batch_kriteria_snapshots**: id PK; batch_perhitungan_id FK; kriteria_id FK; bobot; jenis; UQ(batch, kriteria).

**hasil_wp**: id PK; batch_perhitungan_id FK; alternatif_id FK; vektor_s DECIMAL(24,12); vektor_v DECIMAL(14,12); peringkat INT; label_kelayakan VARCHAR(30); UQ(batch, alternatif).

**model_evaluations**: id PK; batch_perhitungan_id FK; nama_model ENUM(mlp,decision_tree); rasio_split ENUM('70:30','80:20'); random_state INT; jumlah_data_latih; jumlah_data_uji; accuracy; precision_macro; recall_macro; f1_macro; confusion_matrix JSON; hyperparameters JSON NULL; is_best BOOL; dilatih_oleh FK->users.id.

**model_evaluation_classes**: id PK; model_evaluation_id FK; label; precision; recall; f1_score; support; UQ(model_evaluation_id, label).

**prediction_logs**: id PK; model_evaluation_id FK; input_values JSON; label_prediksi; probabilitas; user_id FK NULL; ip_address.

### Dinamis tanpa migrasi ulang
Kriteria = baris di `kriterias`, nilai = baris di `penilaians` (bentuk EAV terkontrol, bukan kolom C1..C6). Ubah bobot = UPDATE satu kolom; tambah kriteria = INSERT baris + skalanya. `WpService` membaca kriteria aktif saat runtime. Snapshot per batch menjaga hasil lama tetap sah setelah bobot berubah.

### Bukti Normalisasi
- **1NF**: semua kolom atomik, tiap tabel punya PK, tidak ada kolom berulang (C1..C6 diganti baris). Catatan: `confusion_matrix` dan `hyperparameters` bertipe JSON sebagai satu nilai utuh yang selalu dibaca/ditulis bersamaan dan tidak dikueri per sel; metrik per kelas yang perlu dikueri dipisah ke `model_evaluation_classes`.
- **2NF**: semua PK tunggal (surrogate id); untuk tabel dengan kunci kandidat komposit (`penilaians` UQ(alternatif_id, kriteria_id), `hasil_wp` UQ(batch, alternatif)), atribut non-kunci bergantung pada seluruh kunci, bukan sebagian.
- **3NF**: tidak ada ketergantungan transitif. Atribut kriteria (nama, jenis, bobot) hanya di `kriterias`; nilai skala dan deskripsi hanya di `skala_penilaians` dan diambil lewat `skala_penilaian_id`; data pelamar hanya di `alternatifs`; threshold dan waktu hitung hanya di `batch_perhitungans`, bukan diulang per baris `hasil_wp`.
- **Catatan jujur tentang `penilaians.kriteria_id`**: karena `skala_penilaian_id` sudah menentukan kriteria, kolom ini secara teoritis redundan (ketergantungan transitif). Kolom dipertahankan karena diminta spesifikasi dan berguna untuk UQ(alternatif, kriteria), lalu **dikunci konsistensinya dengan FK komposit** sehingga anomali tidak mungkin terjadi. Jika dosen menuntut 3NF murni, hapus kolom itu dan turunkan kriteria lewat `skala`. Sebutkan trade-off ini di laporan.
- `nilai_aktual` adalah data mentah input penilai (mis. IPK 3.75), bukan turunan skala, jadi bukan pelanggaran.

## 5. Rancangan Route Laravel

| Method | URI | Middleware | Fungsi |
|---|---|---|---|
| GET/POST | /login, /logout | guest/auth | Autentikasi |
| GET | /dashboard | auth | Dashboard sesuai role |
| resource | /admin/users | role:admin | CRUD user |
| resource | /admin/kriteria | role:admin | CRUD kriteria |
| resource | /admin/kriteria/{kriteria}/skala | role:admin | CRUD skala |
| resource | /admin/alternatif | role:admin | CRUD alternatif |
| POST | /admin/alternatif/import | role:admin | Import Excel/CSV |
| GET | /admin/model | role:admin | Status ML + riwayat training |
| POST | /admin/model/train | role:admin | Re-train (split, random_state) |
| GET | /penilai/alternatif | role:admin,penilai | Daftar pelamar |
| GET/PUT | /penilai/alternatif/{id}/nilai | role:penilai | Form input nilai |
| POST | /penilai/wp/hitung | role:admin,penilai | Jalankan WP (buat batch) |
| GET | /penilai/wp/{batch} | role:admin,penilai | Langkah WP transparan |
| GET | /pimpinan/ringkasan | role:pimpinan,admin | Penerima & peringkat |
| GET | /pimpinan/evaluasi | role:pimpinan,admin | Grafik metrik + confusion matrix |
| GET | /pimpinan/perbandingan | role:pimpinan,admin | Prediksi vs narasumber |
| GET | /pimpinan/ekspor/{pdf\|excel} | role:pimpinan,admin | Ekspor laporan |
| GET/POST | /prediksi | throttle | Mode Pengguna |

## 6. Endpoint API Python (FastAPI)

Header wajib: `X-API-Key: <secret>`.

**GET /health**
```json
{"status":"ok","sklearn":"1.5.0","model_loaded":true}
```

**POST /train**
```json
{
  "features": ["C1","C2","C3","C4","C5","C6"],
  "split_ratio": "80:20",
  "random_state": 42,
  "records": [
    {"id": 1, "C1": 4, "C2": 2, "C3": 3, "C4": 1, "C5": 5, "C6": 2, "label": "Layak"}
  ]
}
```
Respons:
```json
{
  "models": [
    {
      "nama_model": "mlp",
      "accuracy": 0.9167, "precision_macro": 0.91, "recall_macro": 0.90, "f1_macro": 0.90,
      "labels": ["Dipertimbangkan","Layak","Tidak Layak"],
      "confusion_matrix": [[3,1,0],[0,5,0],[0,0,3]],
      "per_class": [{"label":"Layak","precision":0.83,"recall":1.0,"f1_score":0.91,"support":5}],
      "hyperparameters": {"hidden_layer_sizes":[10],"max_iter":1000,"random_state":42}
    },
    {"nama_model": "decision_tree", "...": "..."}
  ],
  "best_model": "decision_tree"
}
```

**POST /predict**
```json
{"values": {"C1":4,"C2":2,"C3":3,"C4":1,"C5":5,"C6":2}}
```
Respons:
```json
{"label":"Layak","probability":0.87,"probabilities":{"Layak":0.87,"Dipertimbangkan":0.10,"Tidak Layak":0.03},"model":"decision_tree"}
```

**POST /predict/batch** (perbandingan dengan narasumber): `{"items":[{"id":1,"values":{...}}]}` -> `{"results":[{"id":1,"label":"Layak","probability":0.87}]}`

Error standar: `{"error":"kode","message":"..."}` dengan HTTP 422 (data kurang dari 60 / kelas tunggal) atau 401 (API key salah).

## 7. Rumus WP (dipakai `WpService`)
- Wj = wj / sum(wj); pangkat +Wj (benefit), -Wj (cost)
- Si = prod(Xij ^ Wj)
- Vi = Si / sum(Si)
- Label: Vi >= threshold_layak -> Layak; Vi >= threshold_dipertimbangkan -> Dipertimbangkan; selain itu Tidak Layak. Default threshold = persentil (mis. 33% teratas Layak) agar kelas tidak timpang saat demo.

## 8. Pembagian Modul Tim (4 orang, Git)

| Anggota | Branch | Modul |
|---|---|---|
| A (Lead/Backend) | `feat/auth-rbac`, `feat/wp-service` | Auth, middleware, Policy, `WpService`, batch & hasil |
| B (Data) | `feat/master-data` | CRUD user/kriteria/skala/alternatif, import Excel, form penilaian |
| C (ML) | `feat/ml-service` | FastAPI, training, metrik, `MlClient`, re-train UI, Mode Pengguna |
| D (Frontend/Laporan) | `feat/dashboard-export` | Layout Blade, dashboard, Chart.js, perbandingan narasumber, PDF/Excel |

Aturan Git: branch dari `develop`, PR ke `develop`, minimal 1 reviewer, migrasi diberi prefiks tanggal agar tidak bentrok, `.env` tidak di-commit.

## 9. Roadmap Implementasi (tahap = zip)
1. Spesifikasi + database (migrasi, model, seeder) **<- zip ini**
2. Autentikasi, RBAC, manajemen user
3. CRUD kriteria & skala penilaian
4. CRUD alternatif + import Excel/CSV
5. Input penilaian + `WpService` + halaman langkah WP
6. Python ML service (FastAPI)
7. Integrasi Laravel-ML: re-train, dashboard, perbandingan narasumber, Mode Pengguna
8. Ekspor PDF/Excel, uji non-fungsional, finalisasi
