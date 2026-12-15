# Checklist akhir UAS Sistem Informasi: SPK WP + Prediksi

## A. Bukti yang hanya bisa dibuat kelompok/mahasiswa sendiri
Bagian ini tidak boleh dibuatkan AI menurut ketentuan tugas (data, perhitungan manual, jurnal, jawaban refleksi). Sistem hanya menyediakan alat bantu.
- [ ] Wawancara minimal 1 narasumber nyata (instansi/UMKM sekitar kampus): nama, kontak, foto kunjungan, surat keterangan atau tanda tangan.
- [ ] 5-6 kriteria dengan skala, jenis, bobot, dan justifikasi **dari narasumber**.
- [ ] Data asli minimal 60 pelamar/alternatif (bukan data seeder dummy). Keputusan manual narasumber untuk >= 10 data.
- [ ] Perhitungan manual **ditulis tangan**, diberi tanggal, difoto/dipindai, 3 alternatif nyata dengan bobot NIM masing-masing.
      Cocokkan dengan menu Kalkulator WP; jika berbeda, jelaskan penyebabnya.
- [ ] Jurnal kerja harian (3-5 baris/hari: pekerjaan, kendala, keputusan) ditulis sendiri.
- [ ] Jawaban 3 pertanyaan refleksi, ditulis sendiri (lihat bagian D untuk tempat mencari bahan di sistem).
- [ ] Dua skenario UAT individual, ditulis dan dijalankan sendiri (template di bagian F).
- [ ] Deklarasi pemakaian AI di lampiran (template di bagian E).
- [ ] Diagram Konteks, DFD Level 1, ERD (>= 6 entitas, 3NF), use case diagram.

## B. Fitur sistem dan tahap yang menyediakannya
| Tuntutan tugas | Tersedia di |
|---|---|
| Login berbasis peran (admin, penilai, pimpinan) | Tahap 2 |
| CRUD kriteria/bobot dan skala (tabel skala terpisah dari penilaian) | Tahap 1, 3 |
| 60+ data alternatif, import Excel/CSV | Tahap 4, 8 |
| Vektor S, V, peringkat, label; langkah transparan | Tahap 5 |
| Ekspor laporan | Tahap 8 (PDF, Excel, CSV) |
| Label SPK sebagai data latih; 2 model; split 70:30 dan 80:20; random_state | Tahap 6, 7 |
| Mode pengguna (input nilai kriteria, tanpa bobot) | Tahap 7 (`/prediksi`) |
| Confusion matrix, akurasi, precision, recall, F1 per kelas | Tahap 6, 7 |
| Banding dengan keputusan narasumber (>= 10 data) | Tahap 7 (Uji Banding) |
| Penyesuaian 10 menit saat demo | `PANDUAN_DEMO.md` |

## C. Pemetaan ke rubrik (bobot 100)
| Komponen (bobot) | Yang perlu ditunjukkan |
|---|---|
| Pemahaman metode artikel (15) | Kutipan [A1], [A3], [A4], [A6]; tabel "diadaptasi vs diubah" (mis. objek, kriteria, jumlah model, mode pengguna) |
| Data dan pra-pemrosesan (10) | Asal data, skala 1-5 dari narasumber, cara label (persentil/ambang), distribusi kelas, validasi import |
| Perhitungan manual (10) | Foto tulisan tangan + tabel pembanding dengan alat |
| Implementasi/analisis (30) | Aplikasi berjalan, repositori Git, fitur individual, demo perubahan |
| Evaluasi dan interpretasi (25) | Confusion matrix, metrik per kelas, perbandingan 2 model dan 2 split, uji banding narasumber, analisis kesalahan |
| Laporan dan presentasi (10) | 12-15 halaman, rapi, konsisten dengan sistem |

## D. Bahan pertanyaan refleksi (cara menemukan, bukan jawabannya)
1. *Dua keputusan berbeda dari artikel acuan*: bandingkan pengaturan Anda (objek, jumlah kriteria, cara label, model, split) dengan artikel; kutip data sendiri.
2. *Hal yang gagal / tak sesuai dugaan*: catat sendiri di jurnal harian saat terjadi (error, akurasi rendah, kelas timpang, dan cara menanganinya).
3. *Data paling sulit diklasifikasikan*: menu **Evaluasi Model** -> **Confusion matrix** -> tabel "Data uji yang salah diklasifikasikan"
   (urut dari yang paling diyakini tetapi salah). Lihat nilai kriterianya di halaman Langkah WP dan analisis sendiri mengapa sulit.

## E. Template deklarasi pemakaian AI (isi sendiri dengan jujur)
| Alat | Tujuan | Contoh prompt | Bagian yang terdampak |
|---|---|---|---|
| (nama alat) | (mis. memahami konsep WP / mencari bug) | (salin prompt sebenarnya) | (file/fitur) |

Catatan penting: ketentuan tugas menyebut penggunaan AI yang **boleh** adalah memahami konsep, mencari bug, dan memperbaiki bahasa.
Kode aplikasi yang dihasilkan AI tidak disebut eksplisit. Konfirmasikan kepada dosen apakah pembuatan kerangka kode dengan AI dapat diterima,
dan deklarasikan seluruh pemakaian secara terbuka. Anda tetap harus memahami setiap bagian kode karena demo meminta perubahan langsung.

## F. Template UAT
Satu skenario = satu tabel. Setiap mahasiswa menulis dan menjalankan 2 skenario yang berbeda.

| Kolom | Isi |
|---|---|
| ID / Judul | UAT-xx: ... |
| Peran | admin / penilai / pimpinan / pengguna |
| Prasyarat | data/kondisi awal |
| Langkah | 1... 2... 3... |
| Hasil diharapkan | ... |
| Hasil aktual | (isi saat dijalankan) |
| Status | Lulus / Gagal (+ bukti: tangkapan layar) |

Daftar kandidat skenario tingkat sistem yang bisa dipilih: login salah dan benar; hak akses per peran; CRUD kriteria dan validasi bobot;
import pelamar dengan baris salah; input penilaian lalu hitung WP; ubah bobot lalu bandingkan batch; latih model dengan dua split;
Mode Pengguna saat layanan Python mati; ekspor PDF/Excel; uji banding narasumber.

## G. Kerangka laporan 12-15 halaman
1. Pendahuluan dan objek (narasumber, tujuan) -- 1 hal.
2. Pemahaman metode dan adaptasi dari artikel acuan -- 1-2 hal.
3. Analisis kebutuhan (aktor, 6+ fungsional, 4+ non-fungsional) -- 1-2 hal.
4. Kriteria, skala, bobot dan justifikasi -- 1 hal.
5. Perancangan: Diagram Konteks, DFD Level 1, ERD 3NF (12 tabel final di `RANCANGAN_AKHIR.md`), use case -- 2-3 hal.
6. Implementasi (arsitektur Laravel + FastAPI, cuplikan antarmuka) -- 1-2 hal.
7. Perhitungan manual WP dan pencocokan dengan alat -- 1 hal.
8. Data, pra-pemrosesan, perbandingan model dan split -- 1-2 hal.
9. Evaluasi teknis dan uji banding narasumber -- 1-2 hal.
10. Jawaban refleksi, kesimpulan -- 1 hal.
Lampiran (di luar hitungan halaman): bukti wawancara, foto manual, jurnal, UAT, deklarasi AI.
