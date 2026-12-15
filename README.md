# Tahap 7 - Integrasi Laravel <-> Layanan ML, Dashboard Pimpinan, Mode Pengguna

Prasyarat: Tahap 1-6 terpasang. Layanan Python Tahap 6 harus berjalan (`uvicorn app.main:app --port 8001`).

## Pasang
1. Tambahkan ke `.env` Laravel (nilai ML_API_KEY HARUS sama dengan `.env` layanan Python):

       ML_BASE_URL=http://127.0.0.1:8001
       ML_API_KEY=isi-kunci-yang-sama
       ML_TIMEOUT=5
       ML_TRAIN_TIMEOUT=90
       ML_MIN_RECORDS=60

2. Salin isi zip ke root proyek. File yang MENIMPA versi sebelumnya:
   `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/auth/login.blade.php`,
   `resources/views/dashboard/admin.blade.php`, `app/Http/Controllers/DashboardController.php`, `app/Models/ModelEvaluation.php`.
   Jika ada yang sudah Anda ubah, gabungkan manual.
3. `php artisan migrate` (1 migrasi baru: kolom detail pada `model_evaluations`).
4. Uji: `php artisan test --filter=MlIntegrasiTest` (semua panggilan HTTP dipalsukan, layanan Python tidak perlu berjalan).

## Alur uji manual
1. Admin -> **Input Penilaian** sampai semua pelamar lengkap -> **Perhitungan WP** -> hitung batch (>= 60 pelamar).
2. Admin -> **Model ML** -> pilih batch, split (70:30 / 80:20 / bandingkan keduanya), isi `random_state` -> **Latih model**.
   Model terbaik (F1 makro tertinggi) otomatis menjadi model aktif.
3. Pimpinan -> **Ringkasan** (sebaran label, peringkat, grafik metrik), **Evaluasi Model** (grafik, confusion matrix, metrik per kelas,
   data uji yang salah), **Uji Banding Narasumber** (isi dulu `status_manual_narasumber` minimal 10 pelamar di Data Pelamar).
4. Siapa pun -> **/prediksi** (tanpa login): pilih nilai tiap kriteria, dapat label + tingkat keyakinan. Tiap prediksi tercatat di `prediction_logs`.

## Perilaku penting
- **Fitur model = kriteria pada batch yang dipakai melatih**, bernilai skala (Xij). Mode Pengguna menampilkan kriteria dan skala
  dari batch model aktif, jadi form selalu cocok dengan model walau kriteria berubah belakangan.
- **Opsi "bandingkan keduanya"**: melatih 70:30 dan 80:20 tanpa menyimpan, memilih yang terbaik, lalu melatih ulang pemenangnya
  dengan simpan (hasil identik karena `random_state` sama). Ketiga permintaan memakai dataset yang sama.
- **Graceful fallback**: bila layanan Python mati, dashboard admin menampilkan "Tidak terhubung", pelatihan/prediksi menampilkan pesan
  (bukan error 500), halaman lain (WP, CRUD) tetap normal. Status koneksi di-cache 30 detik, jadi setelah layanan dihidupkan
  tunggu hingga 30 detik atau latih model (cache dibersihkan).
- Kode kriteria `id` atau `label` ditolak saat melatih (bentrok dengan kolom dataset); ganti mis. menjadi C1.
- Uji banding narasumber: pelamar yang sama bisa juga menjadi data latih, sehingga kecocokan bisa optimistis. Gunakan metrik data uji
  (halaman Evaluasi) sebagai angka evaluasi utama di laporan, dan uji banding sebagai pelengkap.
- Chart.js dimuat dari CDN (jsDelivr); butuh internet saat membuka halaman grafik.

## Catatan
- `DashboardController` kini memanggil status ML untuk admin; pada test lama (`RbacTest`) panggilan itu gagal-tenang (layanan tidak ada), hasil test tidak berubah.
- Belum dijalankan di sini (tanpa PHP/jaringan). Kirim output jika ada error / test gagal.
