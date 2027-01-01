# Katalog Entitas Database

## Status Dokumen

Dokumen ini merupakan keluaran konseptual Phase 2.1. Dokumen belum merupakan skema fisik, migration, atau SQL.

## 1. Tujuan Desain Database

Katalog ini menetapkan entitas, tanggung jawab, relasi, kardinalitas, data utama, status NULL, serta jejak audit yang dibutuhkan sebelum desain detail pada Phase 2.2.

Desain harus mendukung:

- Satu penelitian yang memiliki banyak reaktor dinamis.
- Satu reaktor yang memiliki banyak observasi dan transaksi feed.
- Observasi berkala dengan tanggal aktual.
- Metode pengukuran berat dan panjang yang independen.
- Sampel individual yang dapat tidak lengkap secara parameter.
- Nilai rata-rata langsung beserta jumlah sampelnya.
- Populasi positif, nol, belum diukur, dan tidak tersedia.
- Koreksi bersejarah yang tidak dapat tertimpa.
- Larangan penghapusan permanen sampai kebijakan disetujui.

## 2. Keputusan yang Sudah Dikukuhkan

| Keputusan | Status |
|---|---|
| Sistem mengelola satu penelitian | Dikukuhkan |
| Satu penelitian memiliki banyak reaktor | Dikukuhkan |
| Jumlah reaktor dinamis | Dikukuhkan |
| Pengguna awal adalah satu peneliti | Dikukuhkan |
| Autentikasi diperlukan | Dikukuhkan |
| Pengamatan direncanakan setiap 7 hari | Dikukuhkan |
| Tanggal observasi aktual wajib disimpan | Dikukuhkan |
| Semua pengukuran dan feed dimasukkan manual | Dikukuhkan |
| Berat dan panjang dapat memakai metode berbeda dalam satu observasi | Dikukuhkan |
| Populasi terpisah dari jumlah sampel | Dikukuhkan |
| Riwayat koreksi harus dipertahankan | Dikukuhkan |
| Penghapusan permanen belum diizinkan | Dikukuhkan |

## 3. Daftar Entitas Awal

| Entitas | Tanggung Jawab Utama |
|---|---|
| `research` | Menyimpan satu record penelitian dan identitas data penelitian |
| `users` | Menyimpan akun peneliti yang digunakan untuk autentikasi dan identitas audit |
| `reactors` | Menyimpan reaktor yang secara dinamis menjadi bagian dari penelitian |
| `observations` | Menyimpan satu pengamatan aktual pada satu reaktor |
| `samples` | Menyimpan pengukuran berat dan/atau panjang dari satu udang fisik dalam suatu observasi |
| `feed_transactions` | Menyimpan satu kejadian pemberian feed untuk satu reaktor |
| `audit_log` | Menyimpan penambahan, koreksi, deaktivasi, nilai sebelum/sesudah, pelaku, waktu, dan alasan lintas entitas |

Entitas `observation_revisions` dan `feed_revisions` dievaluasi sebagai alternatif terpisah pada bagian Alternatif Desain. Pada rekomendasi utama, keduanya digantikan oleh `audit_log` agar seluruh tindakan terhadap observasi, sampel, feed, dan status aktif dapat ditelusuri dalam pola yang sama.

## 4. Tanggung Jawab dan Data Entitas

### 4.1 `research`

Tanggung jawab:

- Menjadi induk data pada model satu penelitian.
- Memuat identitas atau metadata penelitian yang dikonfirmasi.

Data konseptual:

- ID penelitian.
- Nama atau identitas penelitian.
- Tanggal dibuat.
- Timestamp perubahan.
- Status aktif/deaktivasi jika disetujui.

Data yang dapat NULL:

- Data pendukung penelitian yang belum ditetapkan dapat menjadi NULL atau dipindahkan ke metadata TBD.

Tidak ada entitas penelitian tambahan yang disarankan pada Phase 2.1 karena keputusan saat ini adalah satu penelitian.

### 4.2 `users`

Tanggung jawab:

- Menyediakan autentikasi untuk satu peneliti.
- Menjadi identitas pelaku perubahan apabila tersedia pada audit.

Data konseptual:

- ID pengguna.
- Identitas login.
- Kredensial terproteksi.
- Timestamp dibuat dan diperbarui.
- Status aktif/deaktivasi jika diperlukan.

Kredensial tidak boleh disimpan sebagai teks asal. Detail implementasi autentikasi masih TBD.

### 4.3 `reactors`

Tanggung jawab:

- Mengidentifikasi reaktor dalam satu penelitian.
- Menjadi induk observasi dan transaksi feed.

Data konseptual:

- ID reaktor.
- Relasi ke penelitian.
- Identitas atau kode reaktor.
- Timestamp dibuat dan diperbarui.
- Status aktif/deaktivasi.

Data yang dapat NULL:

- Kode reaktor dapat NULL hanya sampai format identitas dikonfirmasi, tetapi diperlukan identitas teknis internal.

Jumlah reaktor tidak dibatasi pada katalog ini.

### 4.4 `observations`

Tanggung jawab:

- Menyimpan satu pengamatan aktual pada satu reaktor.
- Menyimpan metode dan jumlah sampel untuk berat dan panjang secara terpisah.
- Menyimpan nilai rata-rata berat dan panjang, status populasi, dan nilai populasi.
- Menyimpan tanggal aktual serta rencana interval 7 hari secara terpisah apabila rencana tersebut disimpan.

Data konseptual:

- ID observasi.
- Relasi ke reaktor.
- Tanggal observasi aktual.
- Tanggal atau referensi jadwal rencana, jika disimpan.
- Metode pengukuran berat: `INDIVIDUAL`, `DIRECT_AVERAGE`, atau `NOT_AVAILABLE`.
- Nilai rata-rata berat atau hasil perhitungan berat, jika tersedia.
- Jumlah sampel berat yang dihitung atau diinput sesuai metode.
- Metode pengukuran panjang: `INDIVIDUAL`, `DIRECT_AVERAGE`, atau `NOT_AVAILABLE`.
- Nilai rata-rata panjang atau hasil perhitungan panjang, jika tersedia.
- Jumlah sampel panjang yang dihitung atau diinput sesuai metode.
- Status populasi.
- Nilai populasi integer.
- Timestamp dibuat dan diperbarui.
- Relasi `created_by` dan `updated_by` ke `users`.
- Status aktif/deaktivasi.

Data yang dapat NULL:

- `average_weight` boleh NULL jika berat tidak tersedia.
- `weight_sample_count` boleh NULL pada kasus berat langsung hanya jika jumlah sampel belum diketahui; tetapi jika nilai langsung dipakai, jumlah sampel berat harus disimpan sesuai BR-07.
- `average_length` boleh NULL jika panjang tidak tersedia.
- `length_sample_count` berlaku sama seperti berat.
- `population_value` boleh NULL untuk status belum diukur atau tidak tersedia.
- Tanggal rencana boleh NULL jika hanya tanggal aktual yang dipakai untuk menyimpan observasi.

Aturan metode berat dan panjang:

| Metode | Nilai pada observasi | Jumlah sampel | Data mentah |
|---|---|---|---|
| `INDIVIDUAL` | NULL atau nilai rata-rata hasil perhitungan yang ditandai sebagai kalkulasi | Dihitung dari `samples` yang memiliki nilai parameter; tidak boleh diinput manual | Nilai individual tersimpan pada `samples` |
| `DIRECT_AVERAGE` | Nilai rata-rata langsung yang diinput | Wajib tersedia dan bernilai positif | Tidak ada kewajiban record `samples` |
| `NOT_AVAILABLE` | NULL | NULL | Tidak ada nilai dibuat atau diturunkan |

Metode berat dan panjang disimpan secara independen. Kombinasi `INDIVIDUAL`/`DIRECT_AVERAGE`/`NOT_AVAILABLE` pada satu observasi harus dapat direpresentasikan tanpa membuat nilai untuk parameter yang tidak tersedia.

Untuk metode `INDIVIDUAL`, nilai rata-rata pada observasi dapat berupa hasil kalkulasi atau hanya diturunkan saat dibaca. Keputusan cache hasil versus kalkulasi ulang tetap konseptual TBD dan tidak boleh mencampur nilai kalkulasi dengan nilai raw.

Pembedaan status populasi:

| Status | Nilai populasi |
|---|---|
| `MEASURED_POSITIVE` | Bilangan bulat lebih besar dari nol |
| `MEASURED_ZERO` | Nilai nol yang sah |
| `NOT_MEASURED` | NULL |
| `UNAVAILABLE` | NULL |

Status populasi tidak boleh disamakan dengan sample count dan tidak boleh disalin dari observasi sebelumnya.

### 4.5 `samples`

Tanggung jawab:

- Menyimpan pengukuran mentah satu udang dalam satu observasi.
- Menghubungkan berat dan panjang yang berasal dari udang fisik yang sama melalui ID sampel dalam observasi.

Data konseptual:

- ID sampel teknis.
- Identitas sampel unik dalam observasi.
- Relasi ke observasi.
- Nilai berat individual.
- Nilai panjang individual.
- Unit atau referensi unit.
- Timestamp dibuat dan diperbarui.
- Relasi `created_by` dan `updated_by` ke `users`.
- Status aktif/deaktivasi.

Data yang dapat NULL:

- Berat individual boleh NULL jika parameter tersebut tidak diukur.
- Panjang individual boleh NULL jika parameter tersebut tidak diukur.
- Unit dapat NULL hanya bila metadata unit belum dikonfirmasi; data numerik tidak boleh dicampur lintas unit diam-diam.

Satu baris sampel mewakili satu udang sampel. Kedua parameter dapat berada dalam baris yang sama, atau parameter satu dapat NULL secara independen.

Jumlah sampel berat dan panjang tidak disimpan sebagai jumlah baris populasi secara umum. Pada observasi:

- Jumlah sampel berat individual dihitung dari baris `samples` yang memiliki berat.
- Jumlah sampel panjang individual dihitung dari baris `samples` yang memiliki panjang.
- Jumlah sampel direct average disimpan pada `observations`.

`samples` tidak boleh menyimpan nilai rata-rata.

Jika berat dan panjang berasal dari udang fisik yang sama, keduanya harus berada pada satu baris `samples` atau terhubung dengan identitas sampel yang sama. `weight` dan `length` tetap boleh NULL secara independen.

Koreksi atau deaktivasi sampel tidak mengubah record lama secara diam-diam. Nilai aktif dan riwayat perubahan dicatat melalui `audit_log`.

### 4.6 `feed_transactions`

Tanggung jawab:

- Menyimpan satu kejadian pemberian feed untuk satu reaktor.
- Menjadi sumber agregat feed harian dan mingguan.

Data konseptual:

- ID transaksi.
- Relasi ke reaktor.
- Tanggal pemberian.
- Waktu pemberian, jika dikonfirmasi sebagai field terpisah.
- Kuantitas feed.
- Unit feed atau referensi unit.
- Catatan transaksi.
- Timestamp dibuat dan diperbarui.
- Relasi `created_by` dan `updated_by` ke `users`.
- Status aktif/deaktivasi.

Data yang dapat NULL:

- Waktu pemberian boleh NULL sampai keputusan RQ-09 dikonfirmasi.
- Unit boleh NULL hanya sampai satuan dikonfirmasi dan jika model mendukung metadata unit.
- Catatan boleh NULL.

Satu baris adalah satu pemberian, bukan ringkasan harian atau mingguan.

### 4.7 `audit_log`

Tanggung jawab:

- Menyimpan seluruh penambahan, koreksi, deaktivasi, dan perubahan status.
- Mencatat entitas dan record yang berubah serta identitas pelaku.
- Menjaga nilai sebelum dan sesudah secara append-only.

Data konseptual:

- ID audit.
- Jenis entitas.
- ID record entitas.
- Tindakan: `CREATE`, `CORRECT`, `DEACTIVATE`, atau tindakan lain yang dikukuhkan.
- Nama atau referensi field yang berubah.
- Nilai sebelum.
- Nilai sesudah.
- Timestamp perubahan.
- Relasi `actor_user_id` ke `users`.
- Alasan koreksi, jika diberikan.

Data yang dapat NULL:

- Nilai sebelum/sesudah boleh NULL untuk perubahan dari atau menuju keadaan tidak tersedia.
- Alasan boleh NULL jika tidak diberikan.
- `actor_user_id` direkomendasikan wajib mengacu ke satu akun yang tersedia pada sistem. Jika identitas belum tersedia pada suatu proses lama, status itu harus ditangani sebagai TBD dan tidak boleh dipalsukan.

Record audit tidak boleh diperbarui atau ditimpa oleh koreksi berikutnya.

## 5. Relasi dan Kardinalitas

| Relasi | Kardinalitas | Penjelasan |
|---|---|---|
| `research` ke `reactors` | 1:N | Satu penelitian memiliki nol atau banyak reaktor |
| `reactors` ke `observations` | 1:N | Satu reaktor memiliki banyak observasi |
| `observations` ke `samples` | 1:N | Satu observasi dapat memiliki banyak sampel |
| `reactors` ke `feed_transactions` | 1:N | Satu reaktor memiliki banyak transaksi feed |
| `observations` ke `audit_log` | 1:N | Satu observasi dapat memiliki banyak catatan audit |
| `samples` ke `audit_log` | 1:N | Satu sampel dapat memiliki banyak catatan audit |
| `feed_transactions` ke `audit_log` | 1:N | Satu transaksi dapat memiliki banyak catatan audit |
| `users` ke entitas data | 1:N | Satu pengguna dapat menjadi `created_by` atau `updated_by` |
| `users` ke `audit_log` | 1:N | Satu pengguna dapat menjadi pelaku banyak tindakan |

Relasi parent harus ada sebelum child dibuat. Tidak ada referensi ke reaktor atau observasi yang tidak terdaftar.

### 5.1 Relasi `users`

| Konsep | Makna | Entitas Penampung |
|---|---|---|
| `created_by` | Pengguna yang menciptakan versi atau record saat ini | Entitas data, misalnya observasi, sampel, atau transaksi feed |
| `updated_by` | Pengguna yang melakukan perubahan terakhir pada record saat ini | Entitas data yang dapat dikoreksi |
| `actor_user_id` | Pengguna yang melakukan tindakan tertentu pada waktu tertentu | `audit_log` |

Satu pengguna tidak menghilangkan kebutuhan identitas audit. Data historis tetap harus menyimpan pelaku setiap penambahan, koreksi, deaktivasi, atau perubahan status meskipun pada tahap awal hanya ada satu akun.

## 5.2 Alternatif Desain Audit

| Alternatif | Kelebihan | Kekurangan | Penilaian |
|---|---|---|---|
| A. `observation_revisions` dan `feed_revisions` terpisah | Struktur koreksi lebih dekat dengan jenis entitas; kueri histori satu jenis dapat sederhana | Tidak mencakup koreksi sampel dan deaktivasi secara seragam; menambah dua pola tabel dan duplikasi aturan | Kurang sederhana untuk kebutuhan lintas-entitas |
| B. `audit_log` umum | Satu pola untuk create, correction, deactivation, dan status; mencakup observasi, sampel, dan feed; append-only | Nilai lama/baru perlu representasi yang konsisten; kueri membutuhkan filter jenis entitas dan record | Rekomendasi: pendekatan paling sederhana untuk satu pengguna dan kebutuhan lintas-entitas |

Rekomendasi adalah audit log umum dengan kolom entitas, ID record, tindakan, field, nilai lama, nilai baru, timestamp, pelaku, dan alasan. Tabel revisi terpisah tidak direkomendasikan pada tahap ini kecuali kebutuhan kueri atau volume membuktikan bahwa pemisahan diperlukan.

## 6. Data Mentah, Hasil Perhitungan, dan Audit

### Data mentah

- Berat individual pada `samples`.
- Panjang individual pada `samples`.
- Nilai populasi pada `observations`.
- Kuantitas dan tanggal/waktu feed pada `feed_transactions`.
- Rata-rata langsung pada `observations`, tetapi hanya bila berasal dari input peneliti.

### Hasil perhitungan

- Rata-rata berat yang dihitung dari berat individual.
- Rata-rata panjang yang dihitung dari panjang individual.
- Jumlah sampel individual berdasarkan record yang memiliki nilai.
- Perubahan berat dan panjang antarobservasi.
- Ringkasan feed harian.
- Ringkasan feed mingguan.

Hasil perhitungan tidak boleh disimpan sebagai sampel mentah. Rekaman hasil harus menyimpan asal nilai sehingga dapat dibedakan antara perhitungan dan input langsung.

### Audit

- Penambahan, koreksi, deaktivasi, dan perubahan status dicatat pada `audit_log`.
- Timestamp dibuat dan diperbarui pada record data.
- `created_by` dan `updated_by` pada record data membedakan pencipta dan pengubah saat ini.
- `actor_user_id` pada `audit_log` membedakan pelaku setiap tindakan historis.
- Alasan koreksi jika diberikan.

Deaktivasi dan penghapusan permanen harus dibedakan. Record yang dinonaktifkan tetap dapat ditelusuri.

## 7. Aturan Integritas dan Keterkaitan

1. Setiap reaktor wajib terhubung ke satu penelitian.
2. Setiap observasi wajib terhubung ke satu reaktor dan menyimpan tanggal aktual.
3. Setiap sampel wajib terhubung ke satu observasi.
4. ID sampel harus unik dalam satu observasi.
5. Berat dan panjang yang berasal dari udang fisik yang sama harus berada dalam satu record sampel atau terhubung dengan ID yang sama.
6. Berat dan panjang individual boleh NULL secara independen.
7. Metode berat dan panjang pada observasi dapat berbeda dan harus memiliki asal nilai yang dapat ditelusuri.
8. Jumlah sampel langsung wajib disimpan untuk setiap rata-rata langsung yang diberi jumlah sampelnya.
9. Jumlah sampel individual dihitung hanya dari record individual yang memiliki parameter relevan.
10. Jumlah sampel tidak boleh digunakan sebagai populasi.
11. Populasi nol disimpan sebagai nilai nol dengan status terukur nol, bukan sebagai NULL.
12. Populasi belum diukur dan tidak tersedia menggunakan status berbeda dari nilai nol.
13. Populasi tidak boleh disalin otomatis dari observasi sebelumnya.
14. Setiap transaksi feed wajib terhubung ke satu reaktor.
15. Satu transaksi hanya boleh merepresentasikan satu kejadian pemberian.
16. Kuantitas feed tidak boleh negatif.
17. Ringkasan harian dan mingguan dihitung dari transaksi aktif yang tersimpan.
18. Koreksi menambah record pada `audit_log` dan tidak mengubah atau menghapus catatan audit lama.
19. Penghapusan permanen dilarang sampai kebijakan disetujui.

Aturan integritas tambahan:

- `sample_code` harus unik bersama `observation_id`; kode sampel yang sama tidak boleh muncul dua kali dalam satu observasi.
- Apakah satu reaktor boleh memiliki lebih dari satu observasi pada tanggal aktual yang sama adalah TBD. Selama belum dikunci, sistem tidak boleh menyatakan duplikat sebagai satu-satunya observasi untuk tanggal tersebut.
- Satu `research` hanya boleh menjadi satu record utama pada model Phase 2.1.
- Reaktor yang dinonaktifkan harus ditandai tidak aktif dan tidak boleh dipakai untuk transaksi baru kecuali kebijakan penggunaan entitas lama dikonfirmasi; data lama tetap tersedia.
- Sampel dapat dikoreksi atau dinonaktifkan. Koreksi tidak menghapus record raw lama; agregasi dihitung dari sampel aktif dan sesuai dengan metode `INDIVIDUAL`.
- Transaksi feed dapat dikoreksi atau dinonaktifkan. Koreksi tidak mengubah audit lama; agregasi hanya memakai transaksi yang berlaku pada periode.
- Unit numerik harus konsisten dalam satu observasi, reaktor, atau agregasi feed. Konversi unit dan pencampuran unit tidak disetujui sampai unit dikonfirmasi.

## 8. Aturan Depan untuk Metode Pengukuran

| Berat | Panjang | Simpanan | Jumlah sampel |
|---|---|---|---|
| Individual | Individual | Record sampel untuk kedua parameter | Dihitung masing-masing |
| Individual | Rata-rata langsung | Berat pada samples; panjang rata-rata pada observasi | Berat dihitung; panjang diinput |
| Rata-rata langsung | Individual | Berat rata-rata pada observasi; panjang pada samples | Berat diinput; panjang dihitung |
| Rata-rata langsung | Rata-rata langsung | Kedua nilai pada observasi | Masing-masing diinput |
| Salah satu tidak tersedia | Parameter lain tersedia | Parameter tidak tersedia tetap kosong/status hilang | Hanya parameter tersedia yang memiliki jumlah sampel |

Sistem tidak boleh mencampurkan nilai mentah individual dengan hasil perhitungan dalam satu field nilai.

## 8.1 Jadwal Observasi

Alternatif desain jadwal:

| Alternatif | Kelebihan | Kekurangan | Penilaian |
|---|---|---|---|
| A. Jadwal sederhana tanpa tabel khusus | Lebih sedikit entitas; tanggal aktual dan interval 7 hari dapat disimpan pada observasi atau metadata penelitian | Sulit melacak jadwal yang belum dilakukan, terlambat, atau terlewat sebagai record independen | Memadai untuk pencatatan observasi awal, dengan tanggal rencana TBD |
| B. Entitas `observation_schedules` terpisah | Dapat melacak status terencana, terlambat, selesai, dan terlewat; dapat membedakan tanggal rencana dari tanggal aktual | Menambah entitas dan aturan status; memerlukan definisi penyelesaian serta pengelolaan jadwal | Belum direkomendasikan kecuali kebutuhan pelacakan jadwal terlewat dikonfirmasi |

Konsekuensi:

- Pengamatan terlambat: tanggal aktual harus berbeda dari tanggal rencana.
- Pengamatan belum dilakukan: belum memiliki observasi aktual. Alternatif jadwal sederhana tidak memiliki record status yang jelas.
- Pengamatan terlewat: memerlukan status jadwal atau audit manual pada entitas jadwal.
- Tanggal aktual berbeda dari jadwal: keduanya harus dapat disimpan terpisah pada observasi atau melalui relasi ke jadwal.

Rekomendasi Phase 2.1 adalah tidak menambah `observation_schedules` sebelum kebutuhan status terencana/terlambat/terlewat dikukuhkan. Jika tabel khusus disetujui, jadwal dapat menjadi entitas tambahan pada Phase 2.2.

## 9. Keputusan yang Masih TBD

| Area | Keputusan TBD |
|---|---|
| Unit berat | Satuan berat rata-rata dan individual |
| Unit panjang | Satuan panjang rata-rata dan individual |
| Presisi | Presisi desimal untuk berat, panjang, dan pembulatan |
| Unit feed | Satuan kuantitas feed |
| Presisi feed | Presisi kuantitas feed |
| Waktu feed | Apakah waktu pemberian terpisah dari tanggal wajib disimpan |
| Periode mingguan | Minggu kalender atau minggu relatif penelitian |
| Identitas reaktor | Format identitas atau kode reaktor |
| Identitas sampel | Format teknis ID sampel yang unik dalam observasi |
| Rencana observasi | Detail penyimpanan tanggal rencana 7 hari |
| Status active/deactivated | Mekanisme status dan cakupan entitas yang dinonaktifkan |
| Audit | Format tampilan, retensi, dan pembatasan audit |
| Penghapusan permanen | Kebijakan otorisasi yang belum disetujui |
| Metadata unit | Bentuk penyimpanan unit bila dipilih di Phase 2.2 |
| Unik tanggal observasi | Apakah satu reaktor boleh memiliki lebih dari satu observasi pada tanggal yang sama |
| Format audit | Apakah nilai lama/baru disimpan sebagai field terstruktur atau representasi lain |
| Retensi audit | Lama penyimpanan audit dan mekanisme arsip |
| Jadwal observasi | Apakah jadwal terlambat/terlewat memerlukan entitas `observation_schedules` |
| Status reaktor | Batas kapan reaktor dinonaktifkan dan apakah data lama tetap dapat dipakai untuk koreksi |
| Status sampel | Mekanisme deaktivasi dan koreksi sampel |
| Status feed | Mekanisme deaktivasi dan koreksi transaksi feed |
| Konversi unit | Tidak ada konversi atau pencampuran unit sampai unit dikonfirmasi |

## 10. Keterlacakan FR dan BR

| Ruang Lingkup | Entitas Utama | Kebutuhan Terkait |
|---|---|---|
| Autentikasi | `users` | FR-01, NFR-02 |
| Dashboard | `observations`, `feed_transactions`, `reactors` | FR-02 |
| Manajemen penelitian | `research`, `reactors` | FR-03, BR-01, BR-02 |
| Manajemen reaktor | `reactors` | FR-04, BR-02, BR-03 |
| Observasi berkala | `observations` | FR-05, BR-04, BR-05 |
| Pengukuran sampel | `samples`, `observations` | FR-06, BR-06, BR-07, BR-08, BR-09 |
| Transaksi feed | `feed_transactions` | FR-07, BR-11 |
| Ringkasan harian | `feed_transactions` | FR-08, BR-12 |
| Ringkasan mingguan | `feed_transactions` | FR-09, BR-12, BR-18 |
| Chart pertumbuhan | `observations`, `samples` | FR-10, BR-15 |
| Chart populasi | `observations` | FR-11, BR-10, BR-17 |
| Perbandingan reaktor | `observations`, `reactors` | FR-12 |
| Riwayat dan koreksi | `audit_log`, data entitas terkait | FR-13, BR-13, BR-14, BR-16 |
| Ekspor Excel/CSV | Semua entitas data aktif dan audit yang dipilih | FR-14 |
| Pelaporan PDF | Semua entitas data aktif dan audit yang dipilih | FR-15 |

## 11. Risiko Desain dan Pemeriksaan Phase 2.2

1. Risiko mencampurkan rata-rata langsung dengan rata-rata terhitung dalam satu field.
2. Risiko memakai satu jumlah sampel untuk berat dan panjang meskipun keduanya independen.
3. Risiko memakai jumlah sampel sebagai populasi atau menyalin populasi lama.
4. Risiko menyimpan nilai nol populasi sebagai NULL atau tidak tersedia.
5. Risiko menyimpan berat atau panjang sebagai NULL padahal nilainya sebenarnya nol tanpa status metode yang tepat.
6. Risiko memperbarui revisi lama alih-alih menambah revisi append-only.
7. Risiko mengizinkan penghapusan permanen sebelum kebijakan disetujui.
8. Risiko menyimpan unit dan presisi tanpa metadata, sehingga ekspor atau analitik tidak konsisten.
9. Risiko memilih periode mingguan sebagai fakta final sebelum persetujuan peneliti.
10. Risiko membuat entitas tambahan sebelum hubungan dan kebutuhan datanya dinyatakan jelas.
11. Risiko kehilangan identitas pelaku audit jika semua koreksi tidak mengarah ke `users`.
12. Risiko menghitung ringkasan feed dari record yang dinonaktifkan atau direvisi tanpa aturan status yang jelas.
13. Risiko menyimpan metode parameter secara text tanpa membedakan `INDIVIDUAL`, `DIRECT_AVERAGE`, dan `NOT_AVAILABLE`.
14. Risiko menjadikan `NULL` sebagai nol populasi atau data pengukuran yang tidak tersedia.
15. Risiko membedakan nama `created_by`, `updated_by`, dan `actor_user_id` secara tidak konsisten.
16. Risiko membuat `observation_schedules` meskipun kebutuhan status jadwal belum dikonfirmasi.
17. Risiko mengizinkan duplikasi `sample_code` dalam satu observasi.
18. Risiko membiarkan satu observasi memiliki dua record pada tanggal yang sama tanpa aturan status.
19. Risiko menghitung agregat feed dari transaksi dinonaktifkan atau unit yang tidak konsisten.

## 12. Rekomendasi Desain

Rekomendasi konseptual untuk Phase 2.2:

1. Gunakan satu entitas `research` karena sistem hanya mengelola satu penelitian.
2. Pertahankan relasi `research` -> `reactors` -> `observations`/`feed_transactions`.
3. Simpan metode berat dan panjang secara terpisah pada observasi sebagai `INDIVIDUAL`, `DIRECT_AVERAGE`, atau `NOT_AVAILABLE`.
4. Simpan sampel individual hanya pada `samples`; jangan simpan nilai mentah sebagai nilai rata-rata.
5. Simpan jumlah sampel berat dan panjang secara independen. Untuk `DIRECT_AVERAGE`, jumlah sampel wajib tersedia; untuk `INDIVIDUAL`, jumlah dihitung dari sampel aktif.
6. Gunakan `audit_log` umum sebagai pendekatan paling sederhana untuk penambahan, koreksi, deaktivasi, dan perubahan status.
7. Pisahkan `created_by`, `updated_by`, dan `actor_user_id` agar pencipta, pengubah terakhir, dan pelaku tindakan historis tidak tercampur.
8. Jangan menambah `observation_schedules` sampai kebutuhan pelacakan jadwal terlambat atau terlewat dikonfirmasi. Tetap gunakan tanggal aktual dan rencana yang tersedia sebagai field konseptual.
9. Pertahankan larangan penghapusan permanen dan gunakan deaktivasi plus audit untuk data yang tidak aktif.
10. Jangan menetapkan unit, presisi, tanggal rencana, atau format audit sebagai final sebelum konfirmasi.

## 13. Alternatif Desain yang Dievaluasi

1. **Jadwal sederhana versus jadwal terpisah**: jadwal terpisah tidak direkomendasikan pada katalog awal karena status terencana/terlambat/terlewat belum dikukuhkan.
2. **Tabel revisi spesifik versus audit log umum**: audit log umum direkomendasikan untuk kesederhanaan lintas-entitas.
3. **Jumlah sampel manual untuk semua metode versus jumlah independen**: jumlah manual hanya untuk `DIRECT_AVERAGE`; metode `INDIVIDUAL` dihitung dari sampel.
4. **Populasi tunggal tanpa status versus populasi bernilai/status**: status positif, nol, belum diukur, dan tidak tersedia dipertahankan agar NULL tidak ditafsirkan sebagai nol.
5. **Penghapusan permanen versus deaktivasi**: deaktivasi adalah pendekatan konseptual untuk mempertahankan jejak historis; penghapusan permanen belum diizinkan.

## 14. Batas Phase 2.1

Katalog ini belum menentukan:

- Nama field teknis final.
- Tipe data fisik MariaDB.
- Constraint atau index.
- Primary key, foreign key, atau migration.
- Struktur tabel materialized untuk ringkasan.
- Mekanisme penyimpanan file atau PDF.

Keputusan tersebut menjadi bahan Phase 2.2 setelah katalog entitas ini ditinjau dan semua kebutuhan blokir ditutup atau dibatasi secara eksplisit.
