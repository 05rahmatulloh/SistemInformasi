# Tahap 8 - Ekspor laporan, import penilaian, kinerja/keamanan, dokumen akhir

Prasyarat: Tahap 1-7 terpasang dan berjalan.

## Pasang
1. `composer require barryvdh/laravel-dompdf`   (butuh internet; `maatwebsite/excel` sudah dari Tahap 4)
2. Salin isi zip ke root proyek. File yang MENIMPA versi sebelumnya:
   `bootstrap/app.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/pimpinan/{ringkasan,perbandingan}.blade.php`,
   `resources/views/pimpinan/evaluasi/index.blade.php`, `app/Http/Controllers/Pimpinan/PerbandinganController.php`,
   **dan `app/Http/Controllers/Controller.php`** (perbaikan bug Tahap 2: method `authorize()` hilang di Laravel 11).
3. `php artisan migrate` (1 migrasi: indeks pada `alternatifs`), lalu `php artisan optimize:clear`.
4. Uji: `php artisan test` (seluruh tahap), atau `--filter=EksporTest`, `ImportPenilaianTest`, `KinerjaDanKeamananTest`, `SelAmanTest`.

## Isi
- **Ekspor** (menu Pimpinan: tombol di Ringkasan, Evaluasi Model, Uji Banding): PDF, Excel (beberapa sheet), CSV (lembar utama; pemisah titik koma + BOM agar rapi di Excel Indonesia).
  Teks berawalan `= + - @` dinetralkan (anti CSV/formula injection).
- **Import Penilaian** (menu Penilai/Admin): unggah Excel/CSV (kolom `nim` + kode kriteria berisi nilai skala), template otomatis,
  dan "isi nilai default" per kriteria untuk pelamar yang belum bernilai. Penting saat menambah kriteria baru dan saat memasukkan 60+ data.
- **Keamanan**: header X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy untuk semua halaman web.
- **Kinerja**: indeks tambahan; tes memastikan jumlah query tidak bertambah seiring jumlah data (tanpa N+1) dan perhitungan WP 60 pelamar < 2 detik.
- **Dokumen** (folder `docs/`): `PANDUAN_DEMO.md`, `RENCANA_GIT.md`, `CHECKLIST_UAS.md`, `RANCANGAN_AKHIR.md`.

## Catatan produksi/hosting
`APP_ENV=production`, `APP_DEBUG=false`, `php artisan config:cache route:cache view:cache`, ganti password akun seeder, layanan Python hanya di 127.0.0.1,
ganti Tailwind CDN dengan build Vite jika dihosting.

## Catatan
Belum dijalankan di sini (tanpa PHP/jaringan). Kirim output jika ada error / test gagal.
