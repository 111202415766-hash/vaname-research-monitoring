# Rancangan Database VRMS

## 1. Tujuan dan Status

Dokumen ini merangkum rancangan relasional VRMS untuk pengembangan dan peninjauan skema. Dokumen ini melengkapi, bukan menggantikan:

- [Katalog Entitas Database](DATABASE_ENTITY_CATALOG.md)
- [ERD Konseptual](ERD_CONCEPTUAL.md)
- [Aturan Bisnis](BUSINESS_RULES.md)
- [Pertanyaan Terbuka](OPEN_QUESTIONS.md)

Rancangan membedakan konsep yang telah dikukuhkan dari detail fisik yang masih perlu keputusan. Skema yang saat ini terpasang adalah kondisi implementasi yang dapat diperiksa pada migration; keberadaan kolom fisik tidak otomatis berarti keputusan ilmiah terkait satuan atau presisinya telah disetujui.

## 2. Batas Data

- Sistem saat ini mengelola satu penelitian utama.
- Satu penelitian memiliki banyak reaktor; jumlahnya tidak dibatasi secara hardcoded.
- Setiap observasi dan transaksi pakan terkait dengan satu reaktor.
- Setiap observasi dapat memiliki nol atau banyak record sampel individual.
- Pengguna tunggal tetap diautentikasi dan menjadi identitas pencipta, pengubah, atau pelaku audit.
- Riwayat koreksi dan deaktivasi dipertahankan. Penghapusan permanen bukan operasi rutin yang disetujui.

## 3. Entitas dan Tanggung Jawab

| Entitas | Tanggung jawab | Relasi utama |
|---|---|---|
| `users` | Akun pengguna dan identitas autentikasi | Pencipta/pengubah pada record; aktor audit |
| `research` | Metadata penelitian tunggal | Induk reaktor |
| `reactors` | Unit eksperimen dinamis | Anak penelitian; induk observasi dan transaksi pakan |
| `observations` | Catatan pada tanggal observasi aktual | Anak reaktor; induk sampel |
| `samples` | Pengukuran individual mentah | Anak observasi |
| `feed_transactions` | Satu kejadian pemberian pakan | Anak reaktor |
| `audit_log` | Catatan append-only untuk tindakan dan perubahan | Aktor FK ke pengguna; target polimorfik |

Tidak diperlukan tabel terpisah per reaktor. `observation_schedules` masih opsional dan tidak menjadi bagian skema inti sebelum kebutuhan pengelolaan status jadwal mandiri disetujui.

## 4. Relasi dan Integritas

| Relasi | Aturan |
|---|---|
| `research` 1:N `reactors` | Reaktor merujuk satu penelitian. |
| `reactors` 1:N `observations` | Observasi hanya dapat terhubung ke satu reaktor. Tanggal yang sama belum dinyatakan unik. |
| `reactors` 1:N `feed_transactions` | Transaksi merepresentasikan satu pemberian untuk satu reaktor. |
| `observations` 1:N `samples` | Sampel harus merujuk observasi yang benar; ID sampel unik dalam observasi. |
| `users` 1:N record yang dibuat/diubah | Referensi aktor harus tetap dapat ditelusuri. |
| `users` 1:N `audit_log` | `actor_user_id` dapat nullable sesuai skema saat ini; kebijakan proses tanpa aktor perlu ditinjau. |
| Target 1:N `audit_log` secara logis | `entity_type` + `entity_id` bukan foreign key langsung ke semua target. |

Foreign key langsung disarankan bagi relasi yang jelas dan tetap: penelitian-reaktor, reaktor-observasi/feed, observasi-sampel, dan pengguna-audit/aktor. Deaktivasi mempertahankan record dan relasinya; jangan menghapus induk saat record historis masih merujuk kepadanya.

## 5. Representasi Pengukuran dan Data Hilang

### 5.1 Berat dan panjang

- Metode berat dan panjang ditentukan secara terpisah.
- Nilai metode: `INDIVIDUAL`, `DIRECT_AVERAGE`, atau `NOT_AVAILABLE`.
- Pada metode individual, nilai mentah berada pada `samples`; jumlah valid dihitung independen untuk berat dan panjang.
- Pada metode direct average, nilai dan jumlah sampel untuk tiap parameter diinput peneliti.
- `NOT_AVAILABLE` direpresentasikan tanpa angka; tidak menggunakan nol sebagai pengganti data hilang.
- Jika berat dan panjang berasal dari udang yang sama, keduanya menggunakan identitas sampel yang sama.

### 5.2 Populasi

Populasi bukan jumlah sampel. Status harus membedakan nilai positif, nilai nol yang terukur, belum diukur, dan tidak tersedia. Nilai nol adalah nilai sah; kondisi yang belum diukur atau tidak tersedia tidak boleh diisi dari pengamatan sebelumnya.

### 5.3 Satuan dan presisi

Satuan berat, panjang, pakan, presisi ilmiah, pembulatan, dan batas maksimum belum dikonfirmasi. Jangan melakukan konversi, pembulatan asumtif, ataupun menetapkan satuan ilmiah lewat skema atau antarmuka.

## 6. Ringkasan Pakan

Transaksi tetap menjadi sumber data tunggal. Ringkasan harian dan mingguan dihitung dari transaksi aktif, dikelompokkan setidaknya menurut reaktor dan satuan. Nilai yang satuannya berbeda tidak dijumlahkan bersama.

Definisi minggu penelitian masih TBD. Implementasi yang sementara menggunakan minggu kalender ISO Senin–Minggu harus diberi label sebagai ringkasan kalender, bukan sebagai minggu penelitian.

## 7. Audit dan Riwayat

Skema `audit_log` menggunakan `entity_type`, `entity_id`, `action`, field/nilai lama/nilai baru, waktu kejadian, aktor, dan alasan opsional.

Keterbatasan integritas:

- Database tidak dapat menggunakan satu foreign key polimorfik untuk menjamin bahwa `entity_id` benar-benar ada di tabel target yang disebut `entity_type`.
- Validasi target harus dilakukan oleh lapisan aplikasi dan/atau prosedur pemeriksaan integritas.
- Catatan audit tidak boleh ikut terhapus ketika target dinonaktifkan.
- Nilai audit harus dicatat append-only; koreksi lanjutan membuat catatan baru.

Alternatif desain yang harus tetap dievaluasi sebelum skema audit dianggap final:

1. Mempertahankan satu `audit_log` dan menambah validasi target di aplikasi.
2. Membuat tabel revisi khusus dengan foreign key langsung per domain.
3. Pendekatan hybrid, dengan risiko kompleksitas dan duplikasi audit.

Keputusan ini tidak mengubah desain audit yang sedang direkomendasikan; trade-off dan tindak lanjut dirujuk dalam [ERD Konseptual](ERD_CONCEPTUAL.md).

## 8. Kondisi Implementasi yang Diperiksa

Migration yang tersedia pada saat dokumen ini disusun:

| Migration | Entitas/perubahan |
|---|---|
| `CreateUsers` | Akun pengguna |
| `CreateResearch` | Metadata penelitian |
| `CreateReactors` | Reaktor dan FK penelitian |
| `CreateObservations` | Observasi, metode pengukuran, rata-rata, populasi, status, timestamp, dan aktor |
| `CreateSamples` | Nilai individual berat/panjang, kode sampel, dan FK observasi |
| `CreateFeedTransactions` | Tanggal/waktu, kuantitas, satuan, status, reaktor, dan aktor |
| `CreateAuditLog` | Audit polimorfik dan FK aktor |
| `AddNotesToObservations` | Kolom catatan observasi |

`php spark migrate:status` menunjukkan migration di atas sudah tercatat berjalan pada database `vrms` saat diperiksa. Tabel `reactors` ada dan belum berisi reaktor pada pemeriksaan tersebut. Tidak ada data observasi atau feed yang dibuat sebagai bagian dari pemeriksaan.

## 9. Keputusan yang Masih Terbuka

Sebelum skema atau kebijakan terkait dianggap final, tinjau:

- Satuan serta presisi berat, panjang, dan pakan.
- Aturan minggu kalender versus minggu relatif penelitian.
- Keunikan observasi untuk reaktor dan tanggal yang sama.
- Keunikan serta format kode sampel.
- Sumber nilai rata-rata tersimpan dan perhitungan ulang saat sampel dikoreksi/deaktivasi.
- Kebijakan deaktivasi dan penghapusan permanen.
- Validasi target `audit_log` polimorfik dan kebijakan aktor nullable.
- Kebutuhan entitas jadwal observasi terpisah.

Daftar lengkap pertanyaan menjadi rujukan pada [OPEN_QUESTIONS.md](OPEN_QUESTIONS.md).
