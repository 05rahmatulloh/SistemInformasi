# Rancangan akhir sistem (untuk laporan dan ERD)

## Tabel final (12)
| Tabel | Fungsi |
|---|---|
| users | Akun dan peran (admin, penilai, pimpinan) |
| kriterias | Kriteria: kode, nama, jenis, bobot, aktif, urutan |
| skala_penilaians | Skala per kriteria (terpisah dari penilaian) |
| alternatifs | Pelamar; `status_manual_narasumber` untuk uji banding |
| penilaians | Nilai pelamar per kriteria (FK komposit skala-kriteria) |
| batch_perhitungans | Satu kali perhitungan WP + ambang label |
| batch_kriteria_snapshots | Snapshot bobot dan jenis kriteria saat batch dihitung |
| batch_nilai_snapshots | Snapshot nilai Xij saat batch dihitung (data historis/audit) |
| hasil_wp | Vektor S, V, peringkat, label per pelamar per batch |
| model_evaluations | Satu baris per model per split: metrik, confusion matrix, data salah, model aktif |
| model_evaluation_classes | Precision/recall/F1/support per kelas |
| prediction_logs | Catatan prediksi Mode Pengguna |

Catatan 3NF: tiga hal yang perlu dijelaskan di laporan.
1. `penilaians.kriteria_id` secara teori dapat diturunkan dari `skala_penilaian_id`; dipertahankan dan dikunci dengan FK komposit.
2. Tabel snapshot adalah data historis (fakta pada saat perhitungan), bukan duplikasi yang dapat diturunkan, karena bobot dan nilai bisa berubah setelahnya.
3. Kolom JSON (`confusion_matrix`, `salah_klasifikasi`, dll.) berisi satu nilai utuh yang selalu dibaca bersamaan; metrik per kelas yang perlu dikueri dipisah ke `model_evaluation_classes`.

## Alur data (untuk Diagram Konteks / DFD Level 1)
- Aktor: Admin, Penilai, Pimpinan, Pengguna (Mode Pengguna), Narasumber (sumber bobot/keputusan manual; berinteraksi di luar sistem).
- Proses utama DFD-1: 1 Kelola data master (user, kriteria, skala, alternatif) -> 2 Input penilaian -> 3 Hitung WP (S, V, peringkat, label)
  -> 4 Latih dan evaluasi model (layanan ML) -> 5 Prediksi (Mode Pengguna) -> 6 Laporan dan uji banding.
- Penyimpanan data: D1 users, D2 kriteria dan skala, D3 alternatif, D4 penilaian, D5 hasil WP dan snapshot, D6 evaluasi model, D7 log prediksi.
- Penyimpanan di luar basis data: file model (`models/best_model.joblib`) pada layanan Python.

## Peta halaman (ringkas)
| Peran | Halaman |
|---|---|
| Admin | Manajemen User; Kriteria & Skala; Data Pelamar (+import); Model ML; semua halaman penilai dan pimpinan |
| Penilai | Input Penilaian; Import Penilaian; Perhitungan WP (+langkah, kalkulator) |
| Pimpinan | Ringkasan; Evaluasi Model; Uji Banding Narasumber; Ekspor PDF/Excel/CSV |
| Publik | Login; Prediksi Cepat (`/prediksi`) |

## Layanan ML
Endpoint: `GET /health`, `GET /model`, `POST /train`, `POST /predict`, `POST /predict/batch` (kunci `X-API-Key`). Detail: `ml_service/README.md`.
