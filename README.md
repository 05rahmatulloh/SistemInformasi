# Tahap 3 - CRUD Kriteria & Skala Penilaian

Prasyarat: Tahap 1 dan 2 terpasang.

## Pasang
1. Salin isi zip ke root proyek.
   - `routes/web.php` dan `resources/views/layouts/app.blade.php` MENIMPA versi Tahap 2
     (menambah route kriteria/skala dan menu "Kriteria & Skala"). Jika sudah Anda ubah, gabungkan manual.
2. Tidak ada migrasi baru. Login sebagai admin, buka menu "Kriteria & Skala".
3. Uji: `php artisan test --filter=KriteriaSkalaTest`

## Aturan bisnis yang diterapkan
- Kode kriteria unik; bobot > 0 (tidak harus berjumlah 1, dinormalisasi otomatis: Wj = wj / Σwj, ditampilkan di tabel).
- Nilai skala WAJIB > 0 dan unik per kriteria (WP memangkatkan nilai; 0 merusak pangkat negatif pada kriteria cost).
- Kriteria/skala yang sudah dipakai penilaian tidak bisa dihapus -> pakai "Nonaktifkan".
- Kriteria nonaktif tidak ikut perhitungan WP (scope `Kriteria::aktif()`), data lama tetap utuh.
- Tambah kriteria/ubah bobot saat demo tidak perlu migrasi; hasil WP lama aman karena snapshot per batch (Tahap 5).
- Penjelasan parameter route: `->parameters(['kriteria' => 'kriteria'])` dipakai agar Laravel tidak men-singularkan "kriteria".

## Catatan
Belum dijalankan di sini (tanpa PHP/jaringan). Kirim output jika ada error/test gagal.
