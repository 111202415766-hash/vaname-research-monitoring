# Aturan Bisnis

## 1. Daftar Aturan

| ID | Aturan | Dampak Sistem |
|---|---|---|
| BR-01 | Satu proyek penelitian dapat memiliki banyak reaktor. | Setiap reaktor harus terhubung ke satu penelitian dan dapat memiliki record tersendiri. |
| BR-02 | Jumlah reaktor bersifat dinamis. | Sistem tidak boleh menetapkan jumlah reaktor tetap atau batas berdasarkan asumsi. |
| BR-03 | Setiap reaktor memiliki record observasi independen. | Observasi tidak boleh bergabung lintas reaktor tanpa identitas reaktor. |
| BR-04 | Observasi direncanakan pada interval 7 hari. | Sistem harus mendukung penjadwalan atau indikasi interval 7 hari. |
| BR-05 | Tanggal observasi aktual wajib disimpan. | Tanggal aktual tidak boleh diganti dengan tanggal rencana atau tanggal sistem tanpa label yang jelas. |
| BR-06 | Berat dan panjang menggunakan sampel udang. | Nilai sampel atau nilai rata-rata harus memiliki metode asal yang jelas. |
| BR-07 | Jumlah udang sampel wajib dapat dilacak untuk nilai rata-rata. | Metode individual mendasarkan jumlah sampel pada record individu yang benar-benar tercatat. Metode rata-rata langsung mewajibkan peneliti memasukkan jumlah sampel. Jumlah sampel berat dan panjang dicatat secara independen. |
| BR-08 | Sistem mendukung pengukuran sampel individual dan input rata-rata langsung. | Form harus menyediakan dua metode yang tidak saling memaksa. |
| BR-09 | Pengukuran sampel mentah dibedakan dari rata-rata terhitung. | Record individual, rata-rata terhitung, dan rata-rata langsung harus memiliki status/metode asal yang jelas. |
| BR-10 | Jumlah populasi disimpan terpisah dari jumlah sampel. | Sistem tidak boleh menurunkan populasi dari jumlah sampel. |
| BR-11 | Feed dicatat untuk setiap transaksi pemberian. | Satu transaksi merepresentasikan satu pemberian untuk satu reaktor. |
| BR-12 | Ringkasan feed dihitung otomatis. | Ringkasan harian/mingguan dihitung dari transaksi tersimpan, bukan data manual duplikat. |
| BR-13 | Record historis tidak boleh ditimpa oleh observasi baru. | Data lama tetap tersedia sebagai bagian riwayat. |
| BR-14 | Modifikasi data menyimpan timestamp dan audit yang sesuai. | Record memiliki tanggal dibuat/diubah dan identitas pelaku jika arsitektur login tunggal mendukung. |
| BR-15 | Semua grafik menggunakan data penelitian aktual yang tersimpan. | Grafik tidak boleh menggunakan dataset sintetis, contoh, atau estimasi sebagai hasil aktual. |
| BR-16 | Koreksi, deaktivasi, dan penghapusan permanen adalah tindakan berbeda. | Penambahan observasi tidak menggantikan koreksi record lama. Koreksi mempertahankan audit; deaktivasi mempertahankan record tidak aktif; penghapusan permanen memerlukan kebijakan eksplisit yang TBD. |
| BR-17 | Populasi adalah parameter observasi terpisah. | Data populasi hilang ditandai, tidak ditiru, dan tidak dihitung dari jumlah sampel. |
| BR-18 | Definisi periode feed mingguan harus dikonfirmasi. | Hingga disetujui, sistem tidak boleh menetapkan satu definisi mingguan sebagai fakta penelitian. |
| BR-19 | Jumlah sampel tidak boleh melebihi populasi terukur. | Jumlah sampel harus bilangan bulat positif dan tidak lebih besar dari populasi; pelanggaran memblokir penyimpanan. |
| BR-20 | Proporsi sampel dibanding populasi ditampilkan sebagai bantuan input. | Sistem menampilkan `jumlah sampel / populasi × 100%` jika keduanya tersedia; jumlah sampel berat dan panjang tetap dihitung terpisah. |
| BR-21 | Ambang peringatan proporsi sampel bersifat opsional dan dapat dikonfigurasi. | Ambang kosong berarti tidak ada peringatan ambang. Jika terlampaui, peneliti dapat memeriksa atau tetap melanjutkan; ambang perangkat lunak bukan batas metodologi ilmiah. |
| BR-22 | Pemeriksaan kontekstual adalah prompt peninjauan, bukan kesimpulan ilmiah. | Selisih tanggal, tanggal duplikat, perubahan populasi/pengukuran, atau perbedaan jumlah sampel tidak otomatis ditolak kecuali melanggar validasi logis. |
| BR-23 | Acuan pengingat interval observasi adalah tanggal observasi aktif sebelumnya ditambah 7 hari. | Selisih tanggal aktual hanya memunculkan pengingat yang dapat ditinjau; tanggal aktual tetap dapat disimpan dan tidak ada tanggal rencana yang dipaksakan. |

## 2. Aturan Turunan untuk Formulir dan Penyimpanan

### 2.1 Observasi

- Satu observasi wajib terhubung ke reaktor dan tanggal aktual.
- Tanggal observasi tidak boleh otomatis dianggap sama dengan jadwal 7 hari jika peneliti mencatat tanggal berbeda.
- Berat rata-rata, panjang rata-rata, dan populasi dapat diisi sesuai data tersedia.
- Validasi mencegah nilai negatif dan memastikan tipe angka yang sesuai.
- Kombinasi berat rata-rata langsung, panjang rata-rata langsung, dan individual harus dapat ditelusuri.
- Metode berat dan panjang ditentukan secara independen pada satu observasi.

Skenario yang didukung:

1. Berat individual dan panjang individual.
2. Berat individual dan panjang rata-rata langsung.
3. Berat rata-rata langsung dan panjang individual.
4. Berat rata-rata langsung dan panjang rata-rata langsung.
5. Salah satu parameter tidak tersedia.

Pada skenario individual, ID sampel menghubungkan pengukuran dari udang fisik yang sama. Berat dan panjang dapat kosong secara independen.

### 2.2 Sampel

- Pengukuran individual membutuhkan identitas sampel yang unik dalam observasi.
- Jika berat dan panjang berasal dari udang fisik yang sama, keduanya wajib terkait melalui ID sampel yang sama.
- Pengukuran yang tidak tersedia boleh kosong atau dinyatakan hilang; sistem tidak boleh mengisi nol atau menebak nilai yang hilang.
- Rata-rata terhitung berat berasal dari record individu yang memiliki berat; jumlah sampel berat adalah jumlah record tersebut.
- Rata-rata terhitung panjang berasal dari record individu yang memiliki panjang; jumlah sampel panjang adalah jumlah record tersebut.
- Pada nilai rata-rata langsung, peneliti wajib memasukkan jumlah sampel yang digunakan untuk berat dan/atau panjang.
- Jumlah sampel pada nilai langsung tidak diturunkan dari jumlah populasi.
- Nilai hasil perhitungan tidak boleh diperlakukan sebagai pengukuran mentah.
- Sampel berat dan panjang divalidasi secara independen. Pengguna dapat memilih secara eksplisit untuk menyamakan jumlah pada metode rata-rata langsung; tanpa pilihan tersebut, satu nilai tidak disalin ke nilai lainnya.
- Saat populasi terukur dan jumlah sampel tersedia, antarmuka menampilkan proporsi sampel. Jumlah sampel negatif, nol untuk metode yang memerlukan sampel, bukan bilangan bulat, atau lebih besar dari populasi merupakan galat yang memblokir penyimpanan.
- Proporsi yang mencapai ambang konfigurasi menampilkan peringatan yang dapat dikonfirmasi, bukan penolakan otomatis. Ambang tidak dikonfigurasi secara default dan tidak menyatakan batas ilmiah.
- Jika jumlah sampel berat dan panjang berbeda, sistem meminta peneliti memeriksa metode tanpa menyamakan atau menolak jumlah tersebut secara otomatis.

### 2.3 Populasi

- Populasi adalah bilangan bulat non-negatif.
- Nilai positif berarti populasi telah diukur.
- Nilai nol berarti populasi telah diukur dan bernilai nol; nilai ini tidak boleh disamakan dengan NULL atau status belum diukur/tidak tersedia.
- Status belum diukur berbeda dari nilai nol.
- Status tidak tersedia berbeda dari kedua status di atas.
- Jika populasi tidak tersedia pada observasi, sistem menyimpan status data hilang dan tidak boleh menyalin nilai dari observasi sebelumnya.
- Populasi dicatat pada observasi dan tidak boleh sama dengan jumlah sampel kecuali memang benar secara data.
- Sistem tidak boleh menghasilkan atau menebak populasi dari data lain.
- Status terukur positif mewajibkan nilai populasi bilangan bulat positif; status terukur nol mewajibkan nilai nol. Status belum diukur atau tidak tersedia tidak boleh membawa nilai numerik.

### 2.4 Prompt pemeriksaan kontekstual

- Tanggal observasi dibandingkan dengan tanggal observasi aktif sebelumnya ditambah tujuh hari. Selisih apa pun ditampilkan sebagai pengingat, bukan jadwal wajib.
- Tanggal observasi duplikat pada reaktor yang sama memunculkan prompt untuk memeriksa data, tetapi bukan penghalang otomatis.
- Perubahan populasi, berat rata-rata, atau panjang rata-rata dari observasi sebelumnya boleh ditampilkan sebagai perubahan faktual untuk ditinjau. Tanpa ambang metodologi yang disetujui, sistem tidak boleh menyebut perubahan tersebut tidak normal.
- Sistem tidak membuat peringatan “perubahan pakan substansial” sebelum peneliti menyetujui definisi kuantitatifnya.
- Peringatan dan galat ditampilkan dekat field terkait, mempertahankan input, dapat diakses dengan keyboard dan pembaca layar, serta tidak hanya dibedakan dengan warna.

### 2.5 Feed

- Setiap transaksi feed terhubung ke satu reaktor dan merepresentasikan satu kejadian pemberian.
- Tanggal pemberian wajib disimpan. Waktu pemberian terpisah adalah TBD.
- Jumlah feed tidak boleh negatif.
- Satuan feed dan presisi kuantitas adalah TBD; model tidak boleh mengasumsikan unit atau pembulatan final.
- Ringkasan harian mengelompokkan transaksi berdasarkan tanggal yang disepakati.
- Ringkasan mingguan menggunakan rentang periode yang didefinisikan dan tidak menggunakan estimasi.
- Perubahan atau penghapusan transaksi harus mempertimbangkan dampaknya terhadap ringkasan historis.
- Periode mingguan adalah TBD dan belum boleh dipilih sebagai Minggu kalender atau periode relatif penelitian tanpa persetujuan.

## 3. Aturan Audit dan Integritas

### 3.1 Penambahan Observasi

Penambahan observasi adalah penciptaan record baru pada reaktor dan tanggal aktual. Tindakan ini tidak boleh menggantikan atau mengubah record observasi lama.

### 3.2 Koreksi Observasi atau Record

Koreksi adalah perubahan pada record yang sudah ada. Koreksi minimal menyimpan:

- Entitas dan record yang berubah.
- Nilai asli.
- Nilai yang diperbarui.
- Timestamp modifikasi.
- Identitas pengguna jika tersedia.
- Alasan koreksi apabila diberikan.

Record hasil koreksi harus tetap menunjukkan riwayat versi sebelumnya. Koreksi tidak boleh direpresentasikan sebagai observasi baru.
Riwayat revisi lama tidak boleh ditimpa, dihapus, atau digabung dengan koreksi berikutnya.

### 3.3 Deaktivasi Record

Deaktivasi menandai record sebagai tidak aktif atau tidak berlaku untuk penggunaan normal tanpa menghapus jejak historis. Record yang dinonaktifkan harus dapat ditelusuri dalam audit atau tampilan riwayat.

### 3.4 Penghapusan Permanen

Penghapusan permanen menghilangkan record secara permanen dan hanya boleh dilakukan setelah kebijakan pelestarian historis disetujui. Kebijakan, otorisasi, dan kewajiban audit penghapusan permanen adalah TBD. Selama belum disetujui, record observasi dan transaksi feed tidak boleh dihapus permanen.

Pembuatan, koreksi, dan deaktivasi menyimpan timestamp yang sesuai. Identitas peneliti tunggal dapat dicatat melalui sesi ketika implementasi autentikasi tersedia.

## 4. Perhitungan yang Diperbolehkan

### BR-07 sampai BR-10

```text
average_weight = sum(sample_weights) / weight_sample_count
average_length = sum(sample_lengths) / length_sample_count

weight_sample_count:
  - metode individual: jumlah record individu yang memiliki berat
  - metode langsung: nilai jumlah sampel berat yang diberikan peneliti

length_sample_count:
  - metode individual: jumlah record individu yang memiliki panjang
  - metode langsung: nilai jumlah sampel panjang yang diberikan peneliti
```

### BR-12

```text
daily_feed = sum(feed_transactions_for_date)
weekly_feed = sum(feed_transactions_in_period)
```

### Analitik

```text
weight_change = current_average_weight - previous_average_weight
length_change = current_average_length - previous_average_length
```

Perubahan hanya dihitung apabila kedua observasi yang dibandingkan memiliki nilai yang valid.

## 5. Batasan Formula

Formula biologis lain, indeks pertumbuhan, rasio konversi feed, atau estimasi populasi tidak diperbolehkan ditambahkan tanpa:

1. Definisi metodologi tertulis.
2. Satuan yang jelas.
3. Persetujuan peneliti.
4. Pengujian dan kriteria penerimaan yang terpisah.
