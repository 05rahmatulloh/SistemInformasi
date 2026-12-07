# Tahap 2 - Autentikasi, RBAC, Manajemen User

Prasyarat: Tahap 1 sudah terpasang dan `php artisan migrate --seed` berhasil.

## Pasang
1. Salin isi zip ke root proyek Laravel 11+.
   - `bootstrap/app.php` MENIMPA file bawaan (hanya menambah alias middleware `role`).
     Jika file Anda sudah dimodifikasi, cukup tambahkan blok `$middleware->alias([...])` secara manual.
   - `app/Models/User.php` menimpa versi Tahap 1 (menambah `hasRelatedRecords()`).
   - `routes/web.php` menimpa bawaan.
2. `php artisan serve`, buka `/login`.
3. Uji: `php artisan test --filter=RbacTest`

## Akun demo (password: `password`)
admin@demo.test, penilai@demo.test, pimpinan@demo.test

## Catatan
- Tailwind lewat CDN agar langsung jalan; ganti ke Vite saat finalisasi.
- Login dibatasi 5 percobaan/menit, session di-regenerate setelah login, password Bcrypt via cast `hashed`.
- `UserPolicy` terdeteksi otomatis (Laravel 11).
- Test memakai `User::factory()` (password bawaan = `password`); pakai DB test terpisah (mis. SQLite in-memory di phpunit.xml).
- Belum dijalankan di sini (tanpa PHP/jaringan). Jika ada yang gagal, kirim outputnya.
# SistemInformasi
