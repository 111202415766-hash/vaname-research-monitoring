# Kebutuhan Sistem

## 1. Konvensi Status

| Status | Arti |
|---|---|
| Dikukuhkan | Wajib sesuai ringkasan proyek |
| Asumsi Kerja | Usulan sementara untuk mendukung perancangan |
| TBD | Belum dikonfirmasi dan belum boleh dianggap keputusan final |

## 2. Kebutuhan Fungsional

| ID | Nama | Status | Deskripsi | Kriteria Penerimaan |
|---|---|---|---|---|
| FR-01 | Authentication | Dikukuhkan | Pengguna harus login untuk mengakses fitur aplikasi. | Pengguna tidak terautentikasi dialihkan ke halaman login; kredensial valid dapat membuka aplikasi; sesi tidak sah ditolak. |
| FR-02 | Research dashboard | Dikukuhkan | Menampilkan ringkasan data penelitian yang tersedia. | Dashboard menampilkan hanya data tersimpan dan jelas menandai ketika belum ada data. |
| FR-03 | Research management | Dikukuhkan | Mengelola satu record penelitian. | Peneliti dapat membuat, melihat, mengubah, dan mempertahankan satu record penelitian yang valid. Dukungan beberapa penelitian sekaligus bukan ruang lingkup awal. |
| FR-04 | Dynamic reactor management | Dikukuhkan | Menambah dan mengelola reaktor penelitian tanpa jumlah baku. | Jumlah reaktor dapat bertambah sesuai input; reaktor dapat dibedakan dan berhubungan dengan observasi serta feed. |
| FR-05 | Periodic observation input | Dikukuhkan | Mencatat observasi 7 hari beserta tanggal aktual. | Setiap observasi menyimpan reaktor, tanggal aktual, berat rata-rata/panjang rata-rata jika tersedia, serta status populasi; jadwal 7 hari tidak mengubah atau mengganti tanggal aktual. Jika populasi belum ada, statusnya harus dibedakan sebagai belum diukur atau tidak tersedia dan tidak diisi otomatis. |
| FR-06 | Individual sample measurement | Dikukuhkan | Mendukung pengukuran berat/panjang individual serta nilai rata-rata langsung secara independen. | Sistem menyimpan baris sampel individual dengan ID unik; menghitung rata-rata dari nilai individual yang tersedia; atau menyimpan rata-rata langsung beserta jumlah sampel untuk parameter tersebut. Kelima kombinasi metode harus dapat direpresentasikan tanpa menghasilkan nilai untuk parameter yang tidak tersedia. |
| FR-07 | Feed transaction input | Dikukuhkan | Menyimpan satu kejadian pemberian feed untuk satu reaktor sebagai satu transaksi. | Setiap transaksi menyimpan relasi reaktor, tanggal pemberian, dan jumlah feed. Waktu pemberian terpisah, satuan, presisi kuantitas, serta strategi koreksi detail masih TBD; satu transaksi tidak menggabungkan beberapa pemberian. |
| FR-08 | Daily feed summary | Dikukuhkan | Menghitung jumlah feed harian. | Ringkasan harian adalah jumlah semua transaksi pada tanggal yang dipilih tanpa menyertakan data simulasi. |
| FR-09 | Weekly feed summary | Dikukuhkan | Menghitung jumlah feed mingguan. | Jumlah periode sama dengan seluruh transaksi feed dalam rentang periode yang ditentukan; tanggal dan aturan rentang konsisten. Definisi periode Minggu kalender atau minggu relatif penelitian masih TBD. |
| FR-10 | Growth charts | Dikukuhkan | Memvisualisasikan pertumbuhan berat dan panjang. | Grafik menggunakan observasi tersimpan, memisahkan reaktor, dan tidak menyisipkan data palsu. |
| FR-11 | Population charts | Dikukuhkan | Memvisualisasikan perubahan populasi. | Grafik memakai nilai positif atau nol yang benar-benar tersimpan, bukan jumlah sampel; observasi belum diukur atau tidak tersedia ditandai secara terpisah dan tidak diisi atau disambungkan ke nilai sebelumnya secara otomatis. |
| FR-12 | Reactor comparison | Dikukuhkan | Membandingkan pertumbuhan antarreaktor. | Perbandingan hanya menampilkan reaktor dan observasi valid yang dipilih atau tersedia. |
| FR-13 | Historical records | Dikukuhkan | Menyimpan dan menampilkan riwayat penambahan, koreksi, deaktivasi, dan perubahan data lama. | Record lama tetap tersedia setelah record baru ditambah; koreksi menyimpan entitas, record, nilai asli, nilai baru, timestamp, identitas pengguna jika tersedia, dan alasan bila diberikan; koreksi berikutnya tidak menimpa riwayat revisi lama; deaktivasi tidak menghapus jejak historis. |
| FR-14 | Excel/CSV export | Dikukuhkan | Mengekspor data penelitian ke Excel atau CSV. | Data diekspor sesuai pilihan user; format header jelas; nilai tidak berubah dan data simulasi tidak disertakan. |
| FR-15 | PDF reporting | Dikukuhkan | Menghasilkan laporan PDF. | PDF memuat periode/data yang dipilih, identitas reaktor, unit yang diketahui, dan informasi kosong bila tidak ada data. |
| FR-16 | Validasi sampel terhadap populasi | Dikukuhkan | Membantu peneliti memeriksa jumlah sampel berat dan panjang terhadap populasi secara independen. | Jika tersedia, proporsi setiap parameter ditampilkan langsung. Jumlah sampel wajib berupa bilangan bulat positif dan tidak melebihi populasi terukur. Nilai mustahil memblokir simpan; proporsi tinggi hanya memberi peringatan yang dapat dikonfirmasi bila ambang opsional telah dikonfigurasi. |
| FR-17 | Prompt pemeriksaan observasi | Dikukuhkan | Menampilkan konteks tanggal, duplikasi, dan perubahan data sebelumnya tanpa menyimpulkan anomali ilmiah. | Selisih dari tanggal observasi aktif sebelumnya + 7 hari, tanggal duplikat, dan perubahan populasi/rata-rata dapat ditinjau dan tetap dapat dilanjutkan. Input dipertahankan; tanggal aktual tidak diubah. |

## 3. Kebutuhan Non-Fungsional

| ID | Kebutuhan | Kriteria Penerimaan |
|---|---|---|
| NFR-01 | Responsive interface | Fitur utama dapat digunakan pada desktop dan perangkat dengan lebar layar yang lebih kecil tanpa kehilangan fungsi inti. |
| NFR-02 | Secure authentication | Password disimpan dengan mekanisme aman; akses tidak sah ditolak; proteksi CSRF, session, dan validasi input diterapkan. |
| NFR-03 | Input validation | Nilai wajib, tipe, rentang dasar, tanggal, dan relasi dipastikan sebelum penyimpanan. |
| NFR-04 | Referential data integrity | Record turunan tidak dapat merujuk reaktor atau penelitian yang tidak ada; penghapusan mematuhi strategi audit/histori. |
| NFR-05 | Maintainable code architecture | Kode mengikuti pola MVC, memisahkan concern, dan dapat dipahami dengan penamaan jelas. |
| NFR-06 | Clear user experience | Tindakan kunci mudah ditemukan; pesan galat dan berhasil jelas; konsep sampel/populasi dibedakan pada formulir. |
| NFR-07 | Consistent measurement units | Unit yang dipilih ditampilkan konsisten dan disimpan sebagai metadata; unit belum dikonfirmasi ditandai TBD. |
| NFR-08 | Accurate calculations | Rata-rata, perubahan berat/panjang, dan agregat feed menggunakan rumus yang sama pada semua tampilan dan ekspor. |
| NFR-09 | Historical data preservation | Data lama tidak ditimpa atau hilang akibat record baru; perubahan utama memiliki audit yang sesuai. |
| NFR-10 | Appropriate error handling | Galat validasi ditampilkan ke pengguna; galat sistem dicatat tanpa memaparkan kredensial atau detail sensitif. |
| NFR-11 | Accessible input feedback | Informasi, peringatan, galat pemblokir, dan konfirmasi simpan dapat dipahami tanpa mengandalkan warna, diumumkan untuk teknologi bantu, dan dapat dioperasikan dengan keyboard. |

## 4. Aturan Perhitungan

| Nama | Formula | Kondisi |
|---|---|---|
| Berat rata-rata sampel | `sum(sample_weights) / weight_sample_count` | `weight_sample_count` adalah jumlah record individu yang memiliki berat |
| Panjang rata-rata sampel | `sum(sample_lengths) / length_sample_count` | `length_sample_count` adalah jumlah record individu yang memiliki panjang |
| Rata-rata berat langsung | Nilai input peneliti | Peneliti wajib menyertakan jumlah sampel berat yang digunakan |
| Rata-rata panjang langsung | Nilai input peneliti | Peneliti wajib menyertakan jumlah sampel panjang yang digunakan |
| Feed mingguan | `sum(feed_transactions_in_period)` | Berdasarkan rentang yang ditetapkan |
| Perubahan berat | `current_average_weight - previous_average_weight` | Hanya jika kedua observasi memiliki berat rata-rata |
| Perubahan panjang | `current_average_length - previous_average_length` | Hanya jika kedua observasi memiliki panjang rata-rata |

Pembulatan harus konsisten dan dikonfirmasi. Tidak ada formula biologis tambahan yang ditetapkan pada fondasi ini.

## 5. Batasan Data dan Metode Input

- Berat individual, panjang individual, berat rata-rata, panjang rata-rata, jumlah sampel berat, jumlah sampel panjang, dan populasi adalah field yang dibedakan.
- Untuk metode individual, jumlah sampel berat diperoleh dari jumlah record individu yang memiliki berat; jumlah sampel panjang diperoleh dari jumlah record individu yang memiliki panjang.
- Untuk metode rata-rata langsung, peneliti wajib memasukkan jumlah sampel untuk berat dan/atau panjang yang telah dirata-ratakan.
- Populasi tidak boleh bernilai sama dengan jumlah sampel secara otomatis.
- Setiap sampel individual memiliki ID unik dalam observasi. Jika satu fisik udang memiliki berat dan panjang, kedua nilai terhubung melalui ID sampel yang sama.
- Nilai pengukuran yang tidak tersedia harus kosong atau dinyatakan hilang; sistem tidak boleh menebak atau membuat nilai nol.
- Observasi dapat menyimpan berat atau panjang rata-rata meskipun hanya salah satu parameter tersedia.
- Metode input individual atau rata-rata langsung harus dapat dilacak.
- Jika hanya rata-rata tersedia, pengukuran individual tidak wajib.
- Kombinasi berat individual/panjang individual, berat individual/panjang langsung, berat langsung/panjang individual, dan berat langsung/panjang langsung didukung.
- Jika hanya satu parameter yang tersedia, parameter lain tetap kosong atau berstatus tidak tersedia.

## 6. Persyaratan Laporan

- Data yang diekspor harus berasal dari record database.
- Tidak boleh ada penambahan data sampel atau hasil simulasi.
- Kolom unit ditampilkan sesuai unit yang dikonfirmasi.
- Ketiadaan data ditandai dengan “belum tersedia” atau format kosong yang konsisten.
- Rentang waktu dan reaktor harus jelas pada PDF dan ekspor.
