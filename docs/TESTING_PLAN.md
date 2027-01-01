# Rencana Pengujian VRMS

## 1. Tujuan dan Batas

Rencana ini mendefinisikan validasi fungsional, integritas, keamanan, dan tampilan VRMS. Pengujian harus membuktikan bahwa aplikasi mengolah data yang dimasukkan, mempertahankan histori, dan tidak mengubah ketiadaan data menjadi hasil penelitian.

Dokumen ini tidak menyatakan semua skenario telah dijalankan. Hasil eksekusi harus dicatat terpisah berdasarkan build/lingkungan dan data yang benar-benar digunakan.

## 2. Lingkungan yang Diperiksa

Pada pemeriksaan dokumentasi ini:

- PHP CLI: 8.2.12.
- Composer: 2.9.2.
- CodeIgniter: 4.7.7.
- Database `vrms` terhubung melalui driver MySQLi pada localhost port 3306.
- Delapan migration inti/perubahan tercatat telah dijalankan.
- Tabel `reactors` tersedia dan kosong saat diperiksa.
- Perintah `mysql` tidak tersedia pada PATH.
- Direktori proyek tidak berada di dalam repository Git pada pemeriksaan ini.

Versi server MariaDB yang tepat belum diverifikasi. Sebelum sertifikasi, catat versi server langsung dari koneksi database, konfigurasi XAMPP, atau klien database yang tersedia. Jangan memasukkan kredensial ke laporan pengujian.

## 3. Prinsip Pengujian Data

- Jangan membuat record sintetis pada database penelitian aktif.
- Fixture pengujian hanya boleh digunakan pada database test terpisah, diberi label, dan dibersihkan dengan aman.
- Jangan menggunakan database produksi atau database yang berisi penelitian aktual untuk pengujian destruktif.
- NULL, nol terukur, “belum diukur”, “tidak tersedia”, dan nonaktif harus diuji sebagai keadaan berbeda.
- Pengujian rumus dibatasi pada rata-rata sampel dan agregasi yang telah disetujui; tidak ada SGR, FCR, konversi satuan, atau estimasi biologis.
- Catat versi PHP, framework, database, commit/revisi kode bila tersedia, dan hasil setiap run.

## 4. Matriks Pengujian

| ID | Area | Skenario penting | Hasil yang diharapkan |
|---|---|---|---|
| T-01 | Autentikasi | Login benar/salah, logout, akses route tanpa sesi | Sesi valid diterima; akses tanpa autentikasi ditolak/diarahkan; password tidak tercatat sebagai teks biasa |
| T-02 | CSRF dan validasi | Kirim form tanpa token atau dengan field invalid | Request tidak sah ditolak; pesan tidak membocorkan detail sensitif |
| T-03 | Reaktor | Tambah, koreksi, nonaktifkan; reaktor memiliki histori | Status berubah tanpa menghapus observasi atau transaksi yang sudah terhubung |
| T-04 | Observasi | Tanggal aktual, reaktor aktif/nonaktif, tanggal invalid, koreksi dan deaktivasi | Tanggal aktual tersimpan; reaktor nonaktif tidak dipakai untuk observasi baru; histori dan audit tetap tersedia |
| T-05 | Metode pengukuran | Uji lima kombinasi metode berat/panjang yang didukung | Metode parameter independen; nilai yang tidak diukur tetap kosong; metode asal dipertahankan |
| T-06 | Sampel | Beberapa nilai valid, nilai kosong, kode ganda, koreksi/deaktivasi sampel | Jumlah dan rata-rata dihitung dari nilai valid per parameter; kode duplikat ditolak; perubahan sampel diaudit |
| T-07 | Populasi | Positif, nol, belum diukur, tidak tersedia | Keempat status tidak tertukar; nol tetap nilai yang valid; tidak ada estimasi dari sampel/sebelumnya |
| T-08 | Feed | Satu transaksi, tanggal/waktu opsional, kuantitas invalid, satuan | Satu pemberian tersimpan sebagai satu transaksi; nilai nonpositif ditolak sesuai aturan modul; satuan tidak dikonversi |
| T-09 | Rekap feed | Harian/mingguan, unit berbeda, transaksi nonaktif, batas tanggal | Hanya transaksi aktif; satuan terpisah; batas/filter konsisten; definisi kalender diberi label dan tidak disebut minggu penelitian |
| T-10 | Dashboard | Database kosong dan berisi data | Empty state informatif; angka dan aktivitas hanya berasal dari database; tidak ada nilai dummy |
| T-11 | Analitik | Data terurut, filter reaktor/tanggal, titik NULL dan status tidak tersedia | Urutan tanggal benar; data kosong tidak diperlakukan nol atau disambungkan seolah terukur; satuan dipisahkan |
| T-12 | Laporan | Preview, PDF, XLSX dengan filter sama | Ketiga keluaran menggunakan filter/dataset sama, nilai NULL dan status tetap benar, file dapat dibuka, tidak ada perubahan data sumber |
| T-13 | Audit | Create, koreksi berurutan, deaktivasi | Aktor/tindakan/waktu/nilai lama-baru sesuai; entri lama tidak ditimpa; relasi target polimorfik divalidasi |
| T-14 | Responsivitas/a11y | Desktop, tablet, seluler, keyboard | Navigasi, form, filter, tabel dan status dapat dipahami/digunakan; tidak mengandalkan warna saja |
| T-15 | Referensial | Record referensi hilang atau penghapusan parent | Database menolak referensi invalid; parent dengan histori tidak terhapus permanen |
| T-16 | HCI sampel/populasi | Populasi 98; jumlah sampel 10, 89, 98, 105, -1, 0, dan pecahan | 10 menampilkan 10,2%; 89/98/100% menampilkan peringatan hanya saat ambang dikonfigurasi; nilai negatif, nol, pecahan, atau >98 memblokir simpan sesuai metode. |
| T-17 | HCI metode sampel | Berat 89 dan panjang 10; checkbox penyamaan mati/hidup | Jumlah berbeda tetap valid dan menampilkan prompt tinjauan; panjang hanya disamakan setelah checkbox dipilih secara eksplisit. |
| T-18 | Prompt observasi | Tanggal berbeda dari observasi aktif sebelumnya + 7 hari, tanggal duplikat, perubahan populasi/rata-rata | Fakta pemicu ditampilkan sebagai prompt yang dapat dilanjutkan; tanggal aktual/nilai tidak diubah dan perubahan tidak disebut abnormal secara ilmiah. |
| T-19 | Ambang dan konteks feed | Ambang tidak diatur/diatur; kuantitas feed berbeda | Ambang kosong tidak menegakkan batas; ambang tersimpan memunculkan warning. Peringatan perubahan feed tidak boleh mengarang ambang sebelum definisi disetujui. |

## 5. Jenis Pengujian

### Unit

- Perhitungan rata-rata berat/panjang dari record valid.
- Hitungan sampel berat dan panjang secara independen.
- Agregasi transaksi per tanggal/periode dan satuan.
- Validasi filter tanggal dan identitas reaktor.
- Proporsi sampel, validasi hard-limit, dan ambang peringatan opsional.
- Klasifikasi prompt konteks sebagai informasi/peringatan tanpa mengubah atau memblokir data valid.
- Pembentukan payload/worksheet dan penanganan nilai NULL.

### Integrasi

- Controller, validation, model/query builder, transaction, audit, dan database.
- Foreign key dan penolakan operasi yang merusak histori.
- Filter pada daftar, ringkasan, grafik, pratinjau, dan ekspor.

### HTTP/UI

- Route yang dilindungi auth, CSRF pada operasi perubahan, status HTTP, redirect, dan flash messages.
- Render empty state serta hasil berisi fixture test.
- Pemeriksaan responsive dan aksesibilitas keyboard/label.

### Ekspor

- PDF memiliki signature dan dapat dibuka parser pembaca PDF.
- XLSX merupakan paket OpenXML ZIP yang memuat relasi dan semua worksheet yang disyaratkan serta dapat dibuka aplikasi spreadsheet.
- Periksa escaping XML, karakter Bahasa Indonesia, angka desimal, status, filter, dan data NULL.
- Bandingkan isi ekspor dengan dataset pratinjau untuk filter identik.

## 6. Kriteria Kelulusan

Satu run dianggap lulus jika:

1. Tidak ada kegagalan syntax, routing, atau error tidak tertangani pada alur yang diuji.
2. Seluruh acceptance criteria pada kebutuhan terkait terpenuhi.
3. Tidak ada test yang mengubah data penelitian aktual.
4. Hasil kosong dan data hilang tidak dibuat menjadi nol atau estimasi.
5. Rekap dan grafik tidak mencampur satuan.
6. Riwayat koreksi/deaktivasi tetap dapat ditelusuri.
7. Dokumen hasil menyebutkan kasus yang tidak dapat dijalankan dan alasan faktualnya.

## 7. Format Laporan Pengujian

Untuk setiap run, catat:

| Item | Nilai |
|---|---|
| Tanggal/waktu dan zona waktu | |
| Revisi kode atau identifikasi build | |
| PHP / CodeIgniter / MariaDB | |
| Perintah atau prosedur | |
| Kasus yang dijalankan | |
| Hasil: lulus/gagal/tidak dijalankan | |
| Data test: database terpisah/fixture | |
| Galat dan tindak lanjut | |

Jangan menyatakan pass untuk kasus yang hanya direncanakan atau tidak benar-benar dijalankan.
