# Spesifikasi Proyek

## 1. Identitas Proyek

| Item | Ketentuan |
|---|---|
| Nama proyek | Vaname Research Monitoring System (VRMS) |
| Jenis | Aplikasi web pemantauan penelitian |
| Objek penelitian | Udang Vannamei (*Litopenaeus vannamei*) |
| Pengguna awal | Satu peneliti |
| Bahasa antarmuka | Bahasa Indonesia |
| Bahasa dokumentasi teknis | Indonesia dengan istilah teknis bahasa Inggris yang relevan |

## 2. Latar Belakang

Peneliti menggunakan beberapa reaktor eksperimen untuk melakukan pengamatan. Jumlah reaktor belum ditentukan dan harus dapat dikelola secara dinamis oleh aplikasi.

Pengamatan dilaksanakan direncanakan setiap 7 hari. Tanggal aktual pengamatan wajib dicatat agar jadwal dan kenyataan pelaksanaan dapat dibedakan. Semua data dimasukkan secara manual. Tidak ada sensor, IoT, integrasi real-time, atau data otomatis pada ruang lingkup awal.

## 2.1 Kardinalitas Penelitian

- Requirement yang dikonfirmasi: satu penelitian dapat memiliki banyak reaktor.
- Sistem mengelola satu penelitian dalam ruang lingkup Phase 1 dan Phase 2.
- Dukungan beberapa penelitian sekaligus tidak menjadi kebutuhan awal dan tidak perlu dimodelkan.

## 3. Tujuan Bisnis

1. Mengelola informasi penelitian.
2. Mengelola reaktor eksperimen secara dinamis.
3. Menyimpan observasi berkala udang.
4. Menyimpan pengukuran sampel individual jika tersedia.
5. Menghitung rata-rata berat dan panjang.
6. Mencatat populasi udang secara terpisah.
7. Mencatat setiap transaksi pemberian feed.
8. Menghasilkan ringkasan feed harian dan mingguan.
9. Memvisualisasikan pertumbuhan udang.
10. Membandingkan pertumbuhan antarreaktor.
11. Mengekspor data penelitian.
12. Melestarikan catatan historis.

## 4. Pengguna dan Akses

### 4.1 Pengguna Teridentifikasi

Pengguna awal adalah satu peneliti. Sistem tetap memerlukan autentikasi. Pada tahap awal, tidak ada kebutuhan kompleks untuk beberapa role, organisasi, atau penyewa.

### 4.2 Prinsip Autentikasi

- Akun hanya dapat mengakses sistem setelah autentikasi berhasil.
- Data penelitian tidak dipublikasikan tanpa fitur ekspor atau laporan yang diizinkan.
- Konfigurasi password, sesi, dan proteksi form mengikuti praktik PHP/CodeIgniter yang aman.
- Otorisasi multi-role ditunda sebagai kebutuhan masa depan.

## 5. Alur Bisnis Utama

1. Peneliti membuat atau membuka data penelitian.
2. Peneliti menambah reaktor sesuai kebutuhan proyek.
3. Untuk setiap reaktor, peneliti mencatat transaksi feed.
4. Sesuai periode observasi, peneliti memilih reaktor dan tanggal aktual.
5. Peneliti memilih metode input rata-rata langsung atau pengukuran sampel individual.
6. Sistem menghitung rata-rata dari sampel atau menyimpan nilai rata-rata langsung beserta asal metodenya serta jumlah sampel yang relevan.
7. Peneliti menyimpan populasi udang secara terpisah dari jumlah sampel dan menandai populasi yang belum tersedia.
8. Sistem menampilkan dashboard, grafik pertumbuhan, populasi, dan ringkasan feed.
9. Peneliti mengekspor data atau menghasilkan laporan PDF/Excel/CSV.

## 6. Parameter Pengamatan

Parameter yang dikonfirmasi adalah:

| Parameter | Bentuk data | Keterangan |
|---|---|---|
| Berat rata-rata | Angka desimal | Dihitung dari sampel atau diinput langsung |
| Panjang rata-rata | Angka desimal | Dihitung dari sampel atau diinput langsung |
| Populasi udang | Bilangan bulat | Jumlah total yang dicatat untuk reaktor pada observasi |

Satuan berat, satuan panjang, dan presisi desimal belum ditetapkan dan ditandai TBD.

## 7. Pengelolaan Sampel

Sistem mendukung dua metode:

1. **Pengukuran individual**: setiap berat dan panjang udang sampel disimpan terpisah, lalu sistem menghitung rata-rata.
2. **Nilai rata-rata langsung**: peneliti memasukkan berat rata-rata dan/atau panjang rata-rata serta jumlah sampel yang digunakan untuk masing-masing nilai.

Metode input dan jumlah sampel harus dibedakan secara terpisah untuk berat dan panjang. Metode tersebut dapat berbeda dalam satu observasi. Sistem tidak boleh memaksa pengukuran individual jika peneliti hanya memiliki nilai rata-rata.

Setiap record sampel individual memiliki ID sampel yang unik dalam observasi. Berat dan panjang dari udang fisik yang sama harus memakai ID sampel yang sama. Apabila metodologi hanya mengukur satu parameter, nilai parameter lain untuk sampel tersebut dapat kosong; sistem tidak boleh membuat atau menebak nilai yang hilang.

Jumlah sampel dihitung sebagai berikut:

- Untuk metode individual: jumlah sampel berat dihitung dari record individu yang memiliki berat; jumlah sampel panjang dihitung dari record individu yang memiliki panjang.
- Untuk metode rata-rata langsung: peneliti wajib memasukkan jumlah sampel yang digunakan untuk menghasilkan rata-rata berat dan/atau panjang.

Jumlah sampel tidak sama dengan populasi total.

Metode berat dan panjang ditentukan secara independen pada satu observasi. Skenario berikut didukung:

| Berat | Panjang | Perlakuan |
|---|---|---|
| Individual | Individual | Kedua parameter memiliki record sampel; berat dan panjang yang berasal dari udang fisik yang sama memakai ID sampel yang sama |
| Individual | Rata-rata langsung | Berat dihitung dari sampel individual dan jumlah sampel berat dihitung; panjang memakai nilai langsung dan jumlah sampel panjang diinput |
| Rata-rata langsung | Individual | Berat memakai nilai langsung dan jumlah sampel berat diinput; panjang dihitung dari sampel individual dan jumlah sampel panjang dihitung |
| Rata-rata langsung | Rata-rata langsung | Masing-masing nilai langsung menyimpan jumlah sampel yang digunakan secara independen |
| Salah satu tidak tersedia | Parameter lain tersedia | Parameter yang tidak tersedia tetap kosong atau berstatus hilang; tidak dibuat nol atau estimasi |

Metode asal nilai dan asal jumlah sampel harus dapat ditelusuri untuk setiap parameter.

Saat populasi terukur dan jumlah sampel tersedia, antarmuka menampilkan proporsi `jumlah sampel / populasi × 100%` secara real-time untuk berat dan panjang secara terpisah. Jumlah sampel harus bilangan bulat positif dan tidak boleh melebihi populasi; nilai yang mustahil memblokir penyimpanan. Proporsi tinggi hanya menghasilkan peringatan yang dapat dikonfirmasi apabila ambang opsional diatur pada Pengaturan Penelitian. Ambang kosong secara default; 80% hanya contoh pengujian, bukan batas ilmiah.

Jumlah sampel berat dan panjang tidak disalin otomatis. Pada metode rata-rata langsung, pengguna dapat memilih secara eksplisit checkbox penyamaan jumlah. Jika jumlah berbeda, sistem memberi prompt untuk memeriksa metode tetapi tetap mengizinkan penyimpanan.

## 8. Pengelolaan Feed

Setiap pemberian feed dicatat sebagai transaksi independen. Transaksi wajib terkait dengan reaktor dan tanggal pemberian. Sistem menghitung:

- Ringkasan feed harian.
- Ringkasan feed mingguan berdasarkan periode yang dipilih.
- Perbandingan atau total antarreaktor hanya untuk data yang tersimpan.

Satu transaksi merepresentasikan satu kejadian pemberian feed untuk satu reaktor. Hubungan transaksi dengan reaktor sudah dikukuhkan; tanggal pemberian sudah dikukuhkan sebagai data yang harus tersimpan, sedangkan waktu pemberian yang terpisah dari tanggal masih TBD.

Satuan feed, presisi kuantitas, dan ketentuan pembagian periode mingguan wajib dikonfirmasi; saat ini ditandai TBD. Alternatif periode mingguan yang perlu diputuskan adalah Minggu kalender Senin-Minggu atau minggu relatif terhadap tanggal mulai penelitian.

## 8.1 Populasi Observasi

Populasi merupakan parameter observasi yang terpisah dari berat, panjang, dan jumlah sampel. Jika nilai populasi belum tersedia untuk suatu observasi, sistem harus menampilkannya sebagai data hilang atau belum tersedia. Sistem tidak boleh menyalin populasi dari observasi sebelumnya dan tidak boleh menghitung populasi dari jumlah sampel.

Status populasi memiliki representasi yang berbeda:

- **Nilai positif**: populasi telah diukur dan bernilai bilangan bulat positif.
- **Nilai nol**: populasi telah diukur dan bernilai nol. Status ini tidak boleh disamakan dengan NULL atau belum diukur.
- **Belum diukur**: pengukuran populasi memang belum dilakukan.
- **Tidak tersedia**: nilai populasi tidak dapat diperoleh atau tidak ada pada sumber observasi.

Form observasi dapat menampilkan tanggal duplikat serta perubahan populasi, berat rata-rata, atau panjang rata-rata dibanding catatan aktif sebelumnya sebagai prompt pemeriksaan. Pengingat tanggal menggunakan tanggal observasi aktif sebelumnya + 7 hari. Prompt tidak menyatakan data abnormal dan tidak menolak data yang valid. Ambang perubahan kuantitas pakan belum ditentukan, sehingga sistem tidak membuat peringatan “perubahan pakan substansial”.

## 9. Perhitungan Awal

```text
average_weight = sum(sample_weights) / weight_sample_count
average_length = sum(sample_lengths) / length_sample_count
weekly_feed = sum(feed_transactions_in_period)
weight_change = current_average_weight - previous_average_weight
length_change = current_average_length - previous_average_length
```

Pada metode individual, `weight_sample_count` dan `length_sample_count` dihitung dari record individu yang memiliki nilai masing-masing. Pada metode rata-rata langsung, nilainya berasal dari jumlah sampel yang diberikan peneliti untuk parameter yang bersangkutan.

Formula tambahan yang bersifat biologis tidak boleh ditambahkan sebelum ada metodologi tertulis dan konfirmasi peneliti.

## 10. Arsitektur Awal

- Pola MVC dari CodeIgniter 4.
- PHP 8.2+ sebagai runtime backend.
- MariaDB sebagai penyimpanan data.
- Bootstrap 5, HTML5, CSS3, dan JavaScript untuk antarmuka.
- Chart.js untuk grafik dari data yang tersimpan.
- Lucide Icons untuk ikon antarmuka.
- Service atau helper terkontrol untuk perhitungan agregat dan ekspor.

Keputusan struktur detail, koneksi database, skema tabel, dan migration sengaja ditunda sampai implementasi direncanakan dan dikonfirmasi.

## 11. Prinsip Data

- Referensi data harus terjaga.
- Record observasi dan transaksi feed tidak boleh ditimpa oleh pencatatan baru.
- Penambahan observasi menciptakan record baru dan tidak menggantikan koreksi record lama.
- Koreksi menyimpan nilai asli, nilai baru, timestamp modifikasi, dan alasan koreksi bila diberikan.
- Setiap revisi mencatat entitas dan record yang berubah, nilai sebelum perubahan, nilai sesudah perubahan, timestamp, identitas pengguna jika tersedia, serta alasan koreksi bila diberikan.
- Revisi lama tidak boleh ditimpa oleh koreksi berikutnya; seluruh riwayat perubahan harus tetap dapat ditelusuri.
- Deaktivasi menyembunyikan record dari penggunaan normal tanpa menghapus jejak historis.
- Penghapusan permanen belum menjadi kebijakan yang dikonfirmasi dan harus dibatasi sampai disetujui.
- Perubahan data harus menyimpan timestamp dan audit yang sesuai.
- Rekam data individual dan agregat tidak boleh dicampur sebagai satu konsep.
- Data historis tetap dapat ditelusuri.
- Semua grafik hanya menggunakan record yang benar-benar tersimpan.
- Tidak boleh menggunakan dataset palsu atau simulasi sebagai hasil aktual.

## 12. Batasan

Dokumentasi ini tidak merupakan source code, migration, konfigurasi CI4, komponen frontend, atau hasil penelitian. Produk implementasi dapat dimulai hanya setelah keputusan TBD utama dikonfirmasi.
