# Tahap 5 - Input Penilaian, WpService, Langkah Perhitungan WP

Prasyarat: Tahap 1-4 terpasang (termasuk `maatwebsite/excel`).

## Pasang
1. Salin isi zip ke root proyek. File yang MENIMPA versi sebelumnya:
   `routes/web.php`, `resources/views/layouts/app.blade.php`, `app/Models/BatchPerhitungan.php`,
   `app/Http/Controllers/Admin/KriteriaController.php` (tambahan: kriteria yang tercatat di batch tidak bisa dihapus).
2. `php artisan migrate` (ada 1 migrasi baru: `batch_nilai_snapshots`).
3. Uji: `php artisan test --filter=WpHitungTest` dan `--filter=PenilaianWpTest`.

## Alur pemakaian
1. Penilai/admin: menu **Input Penilaian** -> pilih skala per kriteria (tombol "Simpan & lanjut" ke pelamar berikutnya yang belum lengkap).
2. Menu **Perhitungan WP** -> isi nama batch + cara label -> **Hitung & simpan**.
3. **Lihat langkah**: Langkah 1 (Wj & pangkat), 2 (matriks X), 3 (vektor S), 4 (vektor V, peringkat, label).
4. **Kalkulator WP**: pilih pelamar dan ubah bobot tanpa menyimpan, untuk mencocokkan hitungan manual yang Anda tulis tangan.

## Aturan
- Hanya pelamar dengan nilai lengkap untuk SEMUA kriteria aktif yang dihitung; sisanya dilewati dan dilaporkan.
- Label: mode *persentil* (mis. 30% teratas Layak, 30% berikutnya Dipertimbangkan, sisanya Tidak Layak; % Dipertimbangkan = 0 -> 2 kelas)
  atau mode *ambang V manual*. Ambang V disimpan di batch (dibulatkan ke bawah 6 desimal agar pelamar di batas tetap lolos).
- Peringkat kompetisi: V sama berbagi peringkat (1,2,2,4).
- Batch menyimpan snapshot bobot, jenis, dan nilai Xij. Mengubah bobot/penilaian setelahnya tidak mengubah batch lama
  (tabel baru `batch_nilai_snapshots`; catatan 3NF: ini data historis/audit, bukan atribut turunan yang redundan).
- Menghapus pelamar juga menghapusnya dari batch lama (ΣV batch itu tidak lagi 1, terlihat di footer tabel).
- Batch yang sudah dipakai melatih model (Tahap 7) tidak bisa dihapus.

## Catatan
- Data seeder (60 pelamar dummy dari Tahap 1) hanya untuk uji coba. Untuk laporan/UAS, ganti dengan data asli
  (lihat tombol "Kosongkan seluruh data pelamar" di Tahap 4).
- Belum dijalankan di sini (tanpa PHP/jaringan). Kirim output jika ada error / test gagal.
