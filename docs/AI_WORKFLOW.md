# Alur Kerja GitHub Copilot dan AI

## 1. Tujuan

Dokumen ini menetapkan penggunaan AI untuk membantu pengembangan VRMS secara aman, akurat, dan dapat diaudit.

## 2. Prinsip Utama

1. AI membantu implementasi, tetapi manusia bertanggung jawab atas keputusan.
2. Kebutuhan, aturan bisnis, dan metodologi penelitian tidak boleh dibuat berdasarkan asumsi.
3. AI tidak boleh membuat data penelitian, grafik hasil, atau kesimpulan ilmiah palsu.
4. Setiap keputusan penting harus dapat ditelusuri ke dokumen atau konfirmasi peneliti.
5. AI hanya boleh bekerja dalam ruang lingkup task yang diberikan.
6. Stack awal tidak boleh diperluas tanpa persetujuan.

## 3. Alur Kerja Pengembangan

| Tahap | Tindakan |
|---|---|
| 1. Pahami | Baca README, PROJECT_SPEC, REQUIREMENTS, BUSINESS_RULES, dan OPEN_QUESTIONS |
| 2. Batasi | Nyatakan file, modul, dan requirement yang terkait |
| 3. Rencanakan | Buat rencana perubahan kecil dan urutkan dependensi |
| 4. Konfirmasi | Jika ada keputusan TBD, tanyakan atau blokir implementasi bagian tersebut |
| 5. Implementasikan | Gunakan pola CodeIgniter 4 dan helper/kode yang ada |
| 6. Verifikasi | Jalankan pengujian terkecil yang mencakup perubahan |
| 7. Tinjau | Bandingkan hasil dengan requirement dan business rule |
| 8. Dokumentasikan | Perbarui dokumentasi yang terdampak |

## 4. Context yang Harus Dibaca AI

Sebelum mengubah implementasi, AI harus membaca minimal:

- `README.md`
- `docs/PROJECT_SPEC.md`
- `docs/REQUIREMENTS.md`
- `docs/BUSINESS_RULES.md`
- `docs/SYSTEM_SCOPE.md`
- `docs/OPEN_QUESTIONS.md`
- `docs/DEVELOPMENT_PLAN.md`

Untuk task tertentu, tambahkan `DEVELOPMENT_PLAN.md`.

## 5. Larangan untuk AI

AI tidak boleh:

- Membuat source code, migration, atau konfigurasi bila task adalah dokumentasi.
- Menentukan satuan pengukuran yang belum dikonfirmasi.
- Menentukan jumlah reaktor, jumlah sampel, jumlah feed, atau jadwal feeding.
- Menambahkan formula biologis yang belum disetujui.
- Menampilkan dataset palsu sebagai data aktual.
- Mengubah record historis tanpa strategi audit.
- Memindahkan satu konsep data ke konsep lain, misalnya sampel menjadi populasi.
- Menentukan kardinalitas penelitian/reaktor atau status populasi yang belum dikonfirmasi.
- Menyamakan populasi nol dengan NULL atau data yang belum tersedia.
- Menimpa riwayat koreksi lama dengan revisi baru.
- Menambahkan framework, library, atau service tanpa persetujuan.
- Mengabaikan requirement ID dalam implementasi atau pengujian.

## 6. Penggunaan GitHub Copilot

GitHub Copilot dapat digunakan untuk:

- Menulis atau melengkapi implementasi berdasarkan requirement.
- Membuat unit test untuk rumus yang sudah didefinisikan.
- Menjelaskan atau merapikan kode.
- Membantu dokumentasi teknis dalam batas data yang dikonfirmasi.
- Mengidentifikasi code smell atau potensi bug pada diff.

Copilot tidak boleh digunakan sebagai satu-satunya dasar untuk keputusan metodologi penelitian atau keputusan arsitektur yang belum tercatat.

## 7. Pembuatan Perubahan

Setiap perubahan harus:

- Berkaitan langsung dengan task.
- Mengikuti penamaan dan pola yang sudah ada.
- Tidak mengubah perilaku yang tidak diminta.
- Memvalidasi input di server.
- Mempertahankan integritas data.
- Menyertakan test untuk behavior baru atau perubahan bug.
- Tidak menambah data palsu atau demo hasil ke environment penelitian.
- Tidak menganggap satuan, presisi, periode mingguan, atau format audit yang TBD sebagai final.

## 8. Pembuatan Test

AI harus membuat test ketika behavior baru diperkenalkan atau bug diperbaiki. Test minimal mencakup:

- Perhitungan yang benar.
- Penolakan input tidak valid.
- Pembedaan sampel dan populasi.
- Pembedaan populasi positif, nol, belum diukur, dan tidak tersedia.
- Riwayat koreksi berurutan beserta nilai sebelum dan sesudah.
- Ringkasan feed harian dan mingguan.
- Perilaku record historis.
- Penggunaan data tersimpan pada grafik dan ekspor.

## 9. Pembuatan Dokumentasi

Dokumentasi harus:

- Ditulis dalam Bahasa Indonesia untuk pengguna.
- Menjaga istilah teknis yang relevan.
- Menggunakan requirement ID yang konsisten.
- Menandai asumsi dan TBD.
- Tidak memasukkan parameter penelitian yang tidak dikonfirmasi.

## 10. Prosedur Saat Ada Keputusan Tidak Jelas

Jika keputusan belum jelas:

1. Jangan menebak.
2. Catat pertanyaan di `OPEN_QUESTIONS.md`.
3. Tambahkan status TBD pada dokumen yang terdampak.
4. Hentikan bagian implementasi yang bergantung pada keputusan tersebut.
5. Lanjutkan implementasi bagian independen bila aman.
