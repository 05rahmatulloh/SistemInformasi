# Tahap 4 - Data Pelamar (Alternatif) + Import Excel/CSV

Prasyarat: Tahap 1-3 terpasang. PHP butuh ekstensi `zip` dan `gd` (aktifkan di php.ini / XAMPP bila belum).

## Pasang
1. `composer require maatwebsite/excel`   (butuh internet; Laravel 11 mendeteksi otomatis, tidak perlu edit config)
2. Salin isi zip ke root proyek.
   - `routes/web.php` dan `resources/views/layouts/app.blade.php` MENIMPA versi Tahap 3
     (menambah route alternatif dan menu "Data Pelamar"). Jika sudah Anda ubah, gabungkan manual.
3. Tidak ada migrasi baru. Login admin -> menu "Data Pelamar".
4. Uji: `php artisan test --filter=AlternatifTest`

## Cara pakai import
- Unduh template (xlsx) lalu isi, atau pakai CSV dengan header:
  `nim,nama_mahasiswa,prodi,semester,status_manual_narasumber`
- Kolom `status_manual_narasumber` boleh kosong; isi Layak / Dipertimbangkan / Tidak Layak (huruf besar-kecil bebas).
  Isi minimal 10 pelamar untuk uji banding dengan narasumber.
- NIM yang sudah ada diperbarui, bukan diduplikasi. NIM yang disimpan Excel sebagai angka ditangani otomatis.
- Semua-atau-tidak: bila ada baris salah (kosong, semester di luar 1-14, status tak dikenal, NIM dobel dalam file),
  tidak ada yang tersimpan dan daftar baris bermasalah ditampilkan (maks 50).
- CSV dari Excel Indonesia (pemisah titik koma) umumnya terbaca otomatis; jika tidak, simpan ulang sebagai koma / xlsx.
- Data dummy 60 pelamar dari seeder Tahap 1 bisa dibuang lewat "Kosongkan seluruh data pelamar" sebelum import data asli.

## Catatan
Belum dijalankan di sini (tanpa PHP/jaringan). Kirim output jika ada error / test gagal.
