# Rencana Git dan pembagian kerja (3-4 anggota)

Syarat tugas: **minimal 10 commit, tersebar selama 2 minggu, atas nama masing-masing anggota**, dan satu fitur individual per mahasiswa
tercatat di riwayat commit sendiri. Riwayat commit harus mencerminkan pengerjaan nyata: jangan mengubah tanggal commit,
jangan memakai identitas anggota lain, dan setiap anggota harus memahami modul yang ia commit karena dosen dapat meminta
perubahan langsung saat demo.

## Pembagian modul (usulan)
| Anggota | Branch | Modul |
|---|---|---|
| A | `feat/auth-rbac`, `feat/wp-service` | Login, middleware role, Policy, WpService, batch dan langkah WP |
| B | `feat/master-data` | CRUD user, kriteria, skala, alternatif; import pelamar dan penilaian |
| C | `feat/ml-service`, `feat/ml-integrasi` | FastAPI, pelatihan/evaluasi, MlClient, latih ulang, Mode Pengguna |
| D | `feat/dashboard-export` | Layout, dashboard, Chart.js, uji banding, ekspor PDF/Excel/CSV |
Jika hanya 3 orang, gabungkan modul D ke A dan B.

## Alur
1. `main` dilindungi; semua kerja di branch fitur dari `develop`; pull request ke `develop` dengan minimal 1 reviewer.
2. Pesan commit: `jenis(modul): ringkasan`, mis. `feat(wp): hitung vektor S dan V`, `fix(import): tolak NIM duplikat`, `test(wp): contoh hitung tangan`.
3. `.env` dan folder `vendor/`, `node_modules/`, `ml_service/.venv/`, `*.joblib` tidak di-commit.
4. Migrasi diberi prefiks tanggal agar tidak bentrok antar anggota.

## Jadwal 2 minggu (contoh, sesuaikan)
| Hari | Kegiatan | Contoh commit |
|---|---|---|
| 1-2 | Wawancara narasumber, tetapkan kriteria; setup repo dan migrasi | `chore: inisialisasi proyek`, `feat(db): migrasi 3NF` |
| 3-4 | Auth dan RBAC; CRUD kriteria dan skala | `feat(auth): login dan middleware role` |
| 5-6 | CRUD alternatif, import; input penilaian | `feat(alternatif): import excel` |
| 7-8 | WpService dan halaman langkah; hitung manual dan bandingkan | `feat(wp): halaman langkah perhitungan` |
| 9-10 | Layanan ML; integrasi dan evaluasi | `feat(ml): endpoint train dan predict` |
| 11-12 | Dashboard, uji banding, ekspor; UAT | `feat(export): laporan pdf` |
| 13-14 | Perbaikan, laporan, latihan demo | `docs: laporan akhir`, `fix: ...` |

## Fitur individual (tercatat atas nama masing-masing)
Setiap mahasiswa memilih satu modul/fitur kecil yang ia kerjakan dan commit sendiri, misalnya: filter dan pencarian tertentu,
satu halaman ekspor, validasi tambahan, satu laporan statistik, atau satu halaman dashboard. Tulis nama fitur dan hash commit-nya
di bagian individual laporan.
