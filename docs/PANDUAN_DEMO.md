# Panduan Demo: perubahan 10 menit (ubah satu bobot / tambah satu kriteria)

Dosen dapat meminta salah satu perubahan ini saat demo. Latih sampai Anda bisa melakukannya tanpa membaca panduan.

## Sebelum demo (cek 5 menit)
- [ ] Database terisi data asli (bukan seeder dummy), minimal 60 pelamar bernilai lengkap.
- [ ] `php artisan serve` berjalan; layanan Python berjalan (`uvicorn app.main:app --host 127.0.0.1 --port 8001`).
- [ ] `ML_API_KEY` Laravel dan Python sama; dashboard admin menampilkan **Terhubung**.
- [ ] Sudah ada satu model aktif (menu Model ML); Mode Pengguna `/prediksi` menampilkan form.
- [ ] Minimal 10 pelamar punya `status_manual_narasumber`.
- [ ] Siapkan akun: admin, penilai, pimpinan (password diganti dari bawaan seeder).
- [ ] Ada cadangan database (`mysqldump`) agar demo bisa diulang dari kondisi awal.

## Skenario A: ubah satu bobot (target 3 menit)
1. Login admin -> **Kriteria & Skala** -> **Ubah** pada kriteria yang diminta -> ganti bobot -> Simpan. Kolom **Wj** berubah otomatis.
2. Menu **Perhitungan WP** -> beri nama batch baru -> **Hitung & simpan**.
3. Buka **Lihat langkah**: tunjukkan Langkah 1 (Wj baru), Langkah 4 (peringkat berubah). Batch lama tidak berubah (snapshot).
4. (Jika diminta) **Model ML** -> pilih batch baru -> latih ulang. Label berubah karena label berasal dari WP.
Yang perlu dijelaskan: bobot tidak harus berjumlah 1 (dinormalisasi), tidak ada migrasi database.

## Skenario B: tambah satu kriteria (target 8 menit)
1. **Kriteria & Skala** -> **Tambah Kriteria** (kode baru, mis. C7; jangan memakai kode `id` atau `label`) -> Simpan.
2. Di halaman skala, tambahkan minimal 2-5 skala (nilai skala > 0).
3. Menu **Import Penilaian** -> pada kartu kriteria baru, pilih skala lalu **Terapkan** (mengisi pelamar yang belum bernilai).
   Untuk nilai berbeda per pelamar: **Unduh template**, isi kolom kriteria baru, **Import**.
4. **Perhitungan WP** -> batch baru. Tanpa langkah 3, semua pelamar dilewati karena nilainya belum lengkap.
5. **Model ML** -> latih ulang memakai batch baru (fitur model bertambah satu).
6. Buka **/prediksi**: form otomatis menampilkan kriteria baru. Tunjukkan prediksi dan tingkat keyakinan.

## Variasi yang mungkin diminta
| Permintaan | Langkah singkat |
|---|---|
| Ubah jenis benefit <-> cost | Kriteria -> Ubah -> Jenis -> hitung batch baru (pangkat berubah tanda di Langkah 1) |
| Nonaktifkan satu kriteria | Kriteria -> Nonaktifkan -> hitung batch baru (kriteria itu tidak ikut) |
| Ubah ambang label | Perhitungan WP -> ubah % Layak/Dipertimbangkan atau mode ambang V manual |
| Ganti split atau random_state | Model ML -> pilih split dan angka -> latih |
| Cocokkan dengan hitungan manual | Perhitungan WP -> Kalkulator WP (pilih pelamar, ubah bobot, tidak disimpan) |

## Masalah yang sering muncul
| Gejala | Penyebab / solusi |
|---|---|
| Semua pelamar "dilewati" | Ada kriteria aktif baru yang belum dinilai: pakai Import Penilaian / isi massal |
| "Tidak terhubung" di dashboard | Layanan Python mati atau `ML_API_KEY` beda; status di-cache 30 detik |
| "Kode kriteria 'id'/'label' tidak boleh" | Ubah kode kriteria menjadi mis. C1 |
| Latih gagal "data minimal 60" | Batch berisi < 60 pelamar lengkap |
| Mode Pengguna "belum siap" | Belum ada pelatihan; latih dari menu Model ML |
| Grafik kosong | Chart.js dari CDN: periksa internet |
