# Pertanyaan Terbuka

## 1. Status Konvensi

- **TBD**: belum dikonfirmasi dan wajib ditutup sebelum finalisasi bagian terkait.
- **Konfirmasi Sebagian**: keputusan sebagian diketahui tetapi detailnya masih kurang.
- **Diputuskan**: keputusan sudah tercatat dan tidak perlu ditinjau ulang tanpa perubahan kebutuhan.

## 2. Keputusan Penelitian

| ID | Pertanyaan | Status | Dampak |
|---|---|---|---|
| RQ-01 | Berapa jumlah reaktor eksperimen final? | TBD | Hanya memengaruhi data awal; sistem tidak boleh dibatasi jumlah tetap. |
| RQ-02 | Satuan berat rata-rata yang digunakan? | TBD | Mengubah metadata data, tampilan chart, dan ekspor. |
| RQ-03 | Satuan panjang rata-rata yang digunakan? | TBD | Mengubah metadata data, tampilan chart, dan ekspor. |
| RQ-04 | Satuan kuantitas feed? | TBD | Mengubah validasi dan ringkasan feed. |
| RQ-05 | Berapa presisi desimal untuk berat dan panjang? | TBD | Memengaruhi penyimpanan, pembulatan, dan tampilan. |
| RQ-06 | Apakah jumlah sampel ditetapkan untuk setiap metode atau dapat bervariasi per observasi? | Konfirmasi Sebagian | Sistem mendukung variasi per observasi berdasarkan BR-07; pada metode individual jumlah dihitung dari record yang ada; pada input langsung peneliti memasukkan jumlah untuk berat dan panjang secara independen. Presisi atau batas jumlah belum ditetapkan. |
| RQ-07 | Apakah selalu ada data populasi pada setiap observasi? | TBD | Jika tidak tersedia, sistem menampilkan status hilang dan tidak menyalin atau menghitung populasi. |
| RQ-08 | Metode dan tanggal awal untuk menghitung periode mingguan? | TBD | Alternatif: A) Minggu kalender Senin-Minggu; B) Minggu relatif terhadap tanggal mulai penelitian. Belum ada pilihan yang dikonfirmasi. |
| RQ-09 | Apakah feed dicatat per reaktor pada tanggal dan waktu tertentu? | Konfirmasi Sebagian | BR-11, FR-07, dan PROJECT_SPEC mengukuhkan satu transaksi untuk satu kejadian pemberian pada satu reaktor beserta tanggal pemberian. Waktu terpisah, satuan, dan presisi kuantitas masih TBD. |
| RQ-10 | Apakah formula tambahan yang bukan dalam dokumen diperlukan? | TBD | Tidak boleh ditambahkan tanpa metodologi dan persetujuan. |
| RQ-11 | Apakah sistem mendukung beberapa penelitian sekaligus atau hanya satu penelitian? | Diputuskan | Sistem hanya mengelola satu penelitian; satu penelitian memiliki banyak reaktor. Dukungan beberapa penelitian tidak menjadi ruang lingkup awal. |
| RQ-12 | Apakah entitas dan nilai koreksi harus dapat diretas melalui tampilan audit spesifik? | TBD | Wajib tersimpan entitas, record, nilai sebelum/sesudah, timestamp, identitas jika tersedia, dan alasan jika diberikan; retensi serta tampilan audit belum ditentukan. |
| RQ-13 | Bagaimana ambang peringatan proporsi sampel terhadap populasi ditetapkan? | Diputuskan | Ambang opsional diatur pada Pengaturan Penelitian dan kosong secara default. Jika dikonfigurasi, peneliti dapat mengubahnya. Angka 80% hanya contoh pengujian, bukan batas ilmiah atau nilai default. |
| RQ-14 | Berapa besar perubahan kuantitas pakan yang perlu memicu prompt peninjauan? | TBD | Sistem tidak membuat peringatan perubahan pakan “substansial” sebelum definisi atau ambang disetujui; transaksi valid tetap dapat dicatat. |
| RQ-15 | Apa acuan tanggal untuk prompt interval observasi 7 hari? | Diputuskan | Acuan adalah tanggal observasi aktif sebelumnya ditambah 7 hari. Selisih apa pun hanya pengingat yang dapat ditinjau; tanggal aktual tetap menjadi tanggal pencatatan dan tidak dipaksa mengikuti jadwal. |

## 3. Keputusan Model Data

| ID | Pertanyaan | Status | Dampak |
|---|---|---|---|
| DQ-01 | Format identitas atau kode reaktor? | TBD | Memengaruhi label, pencarian, dan ekspor. |
| DQ-02 | Informasi apa yang wajib pada record penelitian? | TBD | Memengaruhi Research Management dan laporan. |
| DQ-03 | Apakah satu observasi dapat mencampurkan metode individual dan rata-rata langsung untuk berat atau panjang? | Diputuskan | Berat dan panjang dapat memiliki metode asal independen. Sampel fisik yang sama tetap dihubungkan melalui ID sampel; satu parameter boleh tidak tersedia. |
| DQ-04 | Bagaimana koreksi observasi lama harus dicatat? | Konfirmasi Sebagian | Koreksi menyimpan entitas, record, nilai asli, nilai baru, timestamp, identitas pengguna jika tersedia, dan alasan bila diberikan. Mekanisme tampilan dan retensi audit detail masih TBD. |
| DQ-05 | Apakah penghapusan permanen diperbolehkan? | TBD | Belum diizinkan sebagai kebijakan default; BR-13 dan BR-16 memerlukan persetujuan strategi pelestarian histori. |
| DQ-06 | Apakah setiap transaksi feed dapat dikoreksi setelah disimpan? | Konfirmasi Sebagian | Koreksi feed mengikuti audit yang sama. Format koreksi dan apakah pengguna dapat menghapus atau menonaktifkan transaksi masih TBD. |
| DQ-07 | Apakah soft delete/deaktivasi harus diterapkan untuk semua data utama? | TBD | Prinsip deaktivasi sudah ditetapkan; cakupan implementasi dan penyimpanan status setiap entitas masih TBD. |
| DQ-08 | Bagaimana pengukuran individual yang belum lengkap ditangani? | Diputuskan | Nilai yang tidak tersedia boleh kosong atau dinyatakan hilang. Tidak dibuat nilai nol atau estimasi. |
| DQ-09 | Bagaimana ID sampel dibentuk dan dijaga keunikannya? | TBD | ID harus unik dalam satu observasi dan menghubungkan berat/panjang dari udang fisik yang sama. Format teknis belum ditentukan. |
| DQ-10 | Apakah jumlah sampel berat dan panjang boleh disamakan otomatis? | Diputuskan | Tidak. Jumlah tetap independen kecuali pengguna secara eksplisit memilih checkbox penyamaan pada metode rata-rata langsung; pilihan tersebut menyalin jumlah berat ke jumlah panjang. |

## 4. Keputusan Teknis

| ID | Pertanyaan | Status | Dampak |
|---|---|---|---|
| TQ-01 | Struktur folder, namespace, dan service/model pattern CodeIgniter final? | TBD | Belum boleh dianggap final sebelum implementasi tahap 1. |
| TQ-02 | Kebijakan reset dan pemulihan password? | TBD | Hanya pengguna tunggal tetapi tetap membutuhkan aturan operasional. |
| TQ-03 | Format autentikasi: session bawaan atau mekanisme lain? | Konfirmasi Sebagian | Digunakan session-based authentication pada CI4; detail proteksi TBD. |
| TQ-04 | Format nama file ekspor Excel/CSV/PDF? | TBD | Memengaruhi UX dan pelaporan. |
| TQ-05 | Kolom mana yang wajib pada setiap ekspor? | TBD | Memengaruhi header dan validasi output. |
| TQ-06 | Apakah Excel hanya file `.xlsx` atau dapat menyertakan format lain? | TBD | Sementara `FR-14` mencakup Excel/CSV tanpa format tertentu. |
| TQ-07 | Apakah PDF harus menyertakan grafik? | TBD | FR-15 hanya menyebutkan laporan PDF. |
| TQ-08 | Zona waktu pencatatan waktu server? | TBD | Memengaruhi timestamp dan pengelompokan tanggal. |
| TQ-09 | Strategi backup dan retensi database? | TBD | Memengaruhi operasional dan pelestarian historis. |
| TQ-10 | Target browser dan perangkat minimum? | TBD | Memengaruhi desain responsif dan pengujian. |

## 5. Keputusan Pelaporan

| ID | Pertanyaan | Status | Dampak |
|---|---|---|---|
| PQ-01 | Format laporan PDF final? | TBD | Memengaruhi template dan konten. |
| PQ-02 | Apakah PDF memuat data mentah sampel, ringkasan, atau keduanya? | TBD | Memengaruhi ukuran laporan dan privasi data. |
| PQ-03 | Apakah perbandingan antarreaktor ditampilkan pada satu grafik atau beberapa grafik? | TBD | Memengaruhi UX dan Chart.js. |
| PQ-04 | Apakah label kosong pada chart ditampilkan sebagai “belum tersedia”? | Konfirmasi Sebagian | Diperlukan format konsisten; detail format belum ditetapkan. |
| PQ-05 | Bagaimana status populasi positif, nol, belum diukur, dan tidak tersedia ditampilkan? | TBD | Nilai positif dan nol harus tetap numerik; belum diukur dan tidak tersedia membutuhkan status terpisah. |

## 6. Alternatif Periode Feed Mingguan

Periode feed mingguan belum dikonfirmasi. Dua alternatif yang disusun untuk keputusan peneliti adalah:

| Alternatif | Definisi | Perbedaan |
|---|---|---|
| A. Minggu kalender | Rentang Senin pukul 00:00 sampai Minggu pada akhir hari, atau satuan waktu yang dikonfirmasi. | Konsisten lintas kalender dan mudah dibandingkan dengan minggu kalender standar. Minggu pertama/terakhir penelitian dapat tidak penuh. |
| B. Minggu relatif penelitian | Rentang dihitung dari tanggal mulai penelitian atau observasi awal yang disepakati. | Setiap periode dapat selalu relatif terhadap penelitian, tetapi panjang minggu pertama/terakhir dan penanganan hari awal akhir perlu ditentukan. |

Belum ada alternatif yang dipilih. Sistem tidak boleh menetapkan salah satu sebagai pilihan final sebelum persetujuan peneliti.

## 7. Pertanyaan yang Belum Perlu Ditutup Sebelum Implementasi Dasar

Pertanyaan berikut dapat ditunda setelah fondasi data dan autentikasi dibuat:

- Format PDF final.
- Nama file ekspor.
- Kebijakan rate limit login.
- Target browser eksplisit.
- Struktur backup.
- Status tampilan label populasi hilang.
- Mekanisme penelusuran koreksi yang rinci.

Pertanyaan berikut memblokir implementasi terkait dan tidak boleh diasumsikan:

- Satuan berat dan panjang.
- Satuan feed.
- Presisi desimal.
- Rentang mingguan.
- Sifat populasi dan jumlah sampel pada setiap observasi.
- Strategi koreksi historis dan kebijakan penghapusan permanen.
