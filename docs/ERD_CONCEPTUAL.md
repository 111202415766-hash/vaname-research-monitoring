# ERD Konseptual VRMS

## Status Dokumen

Dokumen ini merupakan ERD konseptual untuk Phase 2.2.1. Dokumen belum merupakan skema fisik, DDL, migration, model, atau diagram implementasi MariaDB.

ERD ini mengikuti [Katalog Entitas Database](DATABASE_ENTITY_CATALOG.md) dan dokumentasi Phase 1. Unit, presisi, format identifier, retensi audit, dan jadwal observasi yang masih TBD tidak dinyatakan sebagai keputusan final.

## 1. Tujuan ERD Konseptual

ERD ini memetakan entitas, tanggung jawab, kardinalitas, dan batasan relasional yang diperlukan untuk perancangan database Phase 2.2.2.

ERD harus merepresentasikan:

- Satu penelitian yang memiliki banyak reaktor.
- Reaktor yang memiliki observasi dan transaksi feed.
- Observasi yang memiliki banyak sampel.
- Metode berat dan panjang yang independen.
- Populasi yang terpisah dari jumlah sampel.
- Koreksi dan deaktivasi yang dapat ditelusuri.
- Pengguna sebagai pencipta, pengubah, dan pelaku audit.
- Audit polimorfik sebagai pendekatan konseptual yang paling sederhana.
- Observation schedules hanya sebagai entitas alternatif, bukan entitas wajib.

## 2. Entitas Konseptual

| Entitas | Status | Tanggung Jawab |
|---|---|---|
| `research` | Wajib | Menyimpan satu record utama penelitian |
| `users` | Wajib | Menyimpan akun peneliti dan identitas audit |
| `reactors` | Wajib | Menyimpan reaktor dinamis dalam satu penelitian |
| `observations` | Wajib | Menyimpan satu pengamatan aktual pada satu reaktor |
| `samples` | Wajib | Menyimpan nilai berat/panjang individual yang terhubung dengan fisik sampel |
| `feed_transactions` | Wajib | Menyimpan satu kejadian pemberian feed untuk satu reaktor |
| `audit_log` | Wajib sebagai pendekatan rekomendasi | Menyimpan penambahan, koreksi, deaktivasi, nilai lama/baru, waktu, pelaku, dan alasan |
| `observation_schedules` | Opsional/TBD | Menyimpan jadwal observasi terencana jika kebutuhan status jadwal terpisah dikonfirmasi |

Entitas berikut berasal dari katalog dan tidak dianggap entitas tambahan baru:

- `observation_revisions`
- `feed_revisions`

Pada ERD ini, kedua entitas tersebut tidak digambarkan sebagai entitas wajib. Katalog merekomendasikan `audit_log` umum sebagai pendekatan paling sederhana.

## 3. Diagram ERD Konseptual

```mermaid
erDiagram
    RESEARCH ||--o{ REACTORS : memiliki
    USERS ||--o{ OBSERVATIONS : created_by
    USERS ||--o{ OBSERVATIONS : updated_by
    USERS ||--o{ FEED_TRANSACTIONS : created_by
    USERS ||--o{ FEED_TRANSACTIONS : updated_by
    USERS ||--o{ AUDIT_LOG : acts_as_actor

    REACTORS ||--o{ OBSERVATIONS : memiliki
    REACTORS ||--o{ FEED_TRANSACTIONS : menerima
    OBSERVATIONS ||--o{ SAMPLES : memiliki

    OBSERVATIONS o{..o{ AUDIT_LOG : audited_by_entity_id
    SAMPLES o{..o{ AUDIT_LOG : audited_by_entity_id
    FEED_TRANSACTIONS o{..o{ AUDIT_LOG : audited_by_entity_id
    REACTORS o{..o{ AUDIT_LOG : audited_by_entity_id

    RESEARCH {
        conceptual_id research_id
        string title_optional
        datetime created_at
        datetime updated_at
        status active_status
    }

    USERS {
        conceptual_id user_id
        string login_identity
        datetime created_at
        datetime updated_at
        status active_status
    }

    REACTORS {
        conceptual_id reactor_id
        conceptual_id research_id
        string reactor_code_optional
        datetime created_at
        datetime updated_at
        status active_status
    }

    OBSERVATIONS {
        conceptual_id observation_id
        conceptual_id reactor_id
        date actual_observation_date
        date planned_observation_date_optional
        measurement_method weight_method
        measured_value weight_average_optional
        positive_count weight_sample_count_optional
        measurement_method length_method
        measured_value length_average_optional
        positive_count length_sample_count_optional
        population_status population_status
        integer population_value_optional
        datetime created_at
        datetime updated_at
        status active_status
        conceptual_id created_by
        conceptual_id updated_by
    }

    SAMPLES {
        conceptual_id sample_id
        conceptual_id observation_id
        string sample_code
        measured_value weight_optional
        measured_value length_optional
        datetime created_at
        datetime updated_at
        status active_status
        conceptual_id created_by
        conceptual_id updated_by
    }

    FEED_TRANSACTIONS {
        conceptual_id feed_transaction_id
        conceptual_id reactor_id
        date feeding_date
        datetime feeding_time_optional
        measured_quantity feed_quantity
        string feed_unit_optional
        datetime created_at
        datetime updated_at
        status active_status
        conceptual_id created_by
        conceptual_id updated_by
    }

    AUDIT_LOG {
        conceptual_id audit_id
        string entity_type
        conceptual_id entity_id
        string action
        string field_name_optional
        stored_value old_value_optional
        stored_value new_value_optional
        datetime occurred_at
        conceptual_id actor_user_id
        text reason_optional
    }

    OBSERVATION_SCHEDULES {
        conceptual_id schedule_id_optional
        conceptual_id reactor_id_optional
        date planned_observation_date_optional
        schedule_status status_optional
    }

    REACTORS o{..o{ OBSERVATION_SCHEDULES : optional_planned_schedule
```

Catatan diagram:

- Garis putus-putus pada `audit_log` menandai relasi konseptual polimorfik dan bukan foreign key fisik langsung.
- `observation_schedules` digambarkan sebagai entitas opsional/TBD. Entitas tersebut tidak dianggap wajib pada ERD inti.
- Nama atribut pada diagram bersifat konseptual. Tipe data, panjang, precision, dan constraint fisik tidak ditetapkan pada Phase ini.

## 4. Tabel Relasi dan Kardinalitas

| Relasi | Kardinalitas | Kepemilikan/Keterkaitan Konseptual | Status |
|---|---|---|---|
| `research` - `reactors` | 1:N | Satu penelitian memiliki banyak reaktor; satu reaktor terkait satu penelitian | Dikukuhkan |
| `users` - `observations` | 1:N untuk `created_by`, 1:N untuk `updated_by` | Satu pengguna dapat membuat/mengubah banyak observasi | Dikukuhkan secara identitas audit |
| `users` - `feed_transactions` | 1:N untuk `created_by`, 1:N untuk `updated_by` | Satu pengguna dapat membuat/mengubah banyak transaksi feed | Dikukuhkan secara identitas audit |
| `users` - `audit_log` | 1:N | Satu pengguna dapat menjadi pelaku banyak record audit | Dikukuhkan sebagai kebutuhan pelaku |
| `reactors` - `observations` | 1:N | Satu reaktor memiliki banyak observasi | Dikukuhkan |
| `reactors` - `feed_transactions` | 1:N | Satu reaktor memiliki banyak transaksi feed | Dikukuhkan |
| `observations` - `samples` | 1:N | Satu observasi dapat memiliki nol atau banyak sampel | Dikukuhkan |
| `observations` - `audit_log` | 1:N secara logis | Satu observasi dapat memiliki banyak catatan audit polimorfik | Rekomendasi konseptual |
| `samples` - `audit_log` | 1:N secara logis | Satu sampel dapat memiliki banyak catatan koreksi/deaktivasi | Rekomendasi konseptual |
| `feed_transactions` - `audit_log` | 1:N secara logis | Satu transaksi feed dapat memiliki banyak catatan koreksi/deaktivasi | Rekomendasi konseptual |
| `reactors` - `observation_schedules` | 1:N secara opsional | Jadwal dapat ditautkan ke reaktor jika entitas jadwal disetujui | TBD |
| `observation_schedules` - `observations` | 0/1:N secara opsional | Satu jadwal dapat menghasilkan satu observasi aktual, atau belum memiliki observasi | TBD |

Observasi tidak mewajibkan sampel, karena data observasi dapat memakai rata-rata langsung atau parameter tidak tersedia.

## 5. Penjelasan Setiap Relasi

### 5.1 `research` terhadap `reactors`

Satu penelitian menjadi induk semua reaktor. Kardinalitas adalah satu penelitian ke banyak reaktor, bukan banyak penelitian ke banyak reaktor pada ruang lingkup saat ini.

Reaktor dinamis dan tidak dibatasi jumlahnya oleh entitas penelitian.

### 5.2 `users` terhadap `observations`

Relasi konseptual dibagi menjadi:

- `created_by`: pengguna yang membuat observasi.
- `updated_by`: pengguna yang melakukan perubahan terakhir pada record aktif.

Keduanya mengarah ke `users`; satu pengguna tetap dapat dikaitkan dengan banyak observasi.

`updated_by` tidak menggantikan riwayat koreksi. Perubahan historis juga dicatat melalui `audit_log.actor_user_id`.

### 5.3 `users` terhadap `feed_transactions`

Hubungan yang sama digunakan untuk transaksi feed:

- `created_by` untuk pencipta transaksi.
- `updated_by` untuk pengubah terakhir.
- `actor_user_id` pada `audit_log` untuk pelaku setiap tindakan historis.

### 5.4 `users` terhadap `audit_log`

Setiap record audit direkomendasikan memiliki `actor_user_id` yang merujuk ke `users`. Identitas pengguna tetap diperlukan meskipun sistem awal hanya memiliki satu peneliti.

### 5.5 `reactors` terhadap `observations`

Setiap observasi harus dimiliki satu reaktor. Satu reaktor dapat memiliki banyak observasi pada tanggal yang berbeda. Apakah satu reaktor boleh memiliki lebih dari satu observasi pada tanggal yang sama adalah TBD.

### 5.6 `reactors` terhadap `feed_transactions`

Setiap transaksi feed harus memiliki satu reaktor. Satu reaktor dapat memiliki banyak transaksi, dan satu transaksi merepresentasikan satu kejadian pemberian, bukan ringkasan.

### 5.7 `observations` terhadap `samples`

Satu observasi dapat memiliki banyak sampel individual. Setiap sampel harus terhubung ke satu observasi.

`sample_code` harus unik dalam satu observasi. Berat dan panjang pada fisik udang yang sama harus berada pada satu record atau terhubung oleh identitas sampel yang sama.

### 5.8 Entitas Target terhadap `audit_log`

Pada pendekatan umum, `audit_log` menyimpan `entity_type` dan `entity_id` untuk menunjuk record target.

Catatan ini adalah relasi polimorfik konseptual:

- `entity_type = OBSERVATION`, `entity_id` menunjukkan record observasi.
- `entity_type = SAMPLE`, `entity_id` menunjukkan record sampel.
- `entity_type = FEED_TRANSACTION`, `entity_id` menunjukkan record transaksi feed.
- `entity_type = REACTOR`, `entity_id` dapat menunjukkan perubahan status/deaktivasi reaktor.

Relasi ini tidak memiliki foreign key tunggal yang langsung dapat diarahkan ke seluruh tabel target. Jika perlu ditetapkan sebagai field fisik, mekanisme penguatan integrity referensial pada Phase 2.2 tetap harus dievaluasi.

## 6. Representasi Metode Pengukuran

Metode berat dan panjang disimpan secara independen pada `observations`.

| Metode | Nilai | Jumlah sampel | Penyimpanan sampel |
|---|---|---|---|
| `INDIVIDUAL` | Hasil rata-rata dihitung dari data individual | Dihitung dari record `samples` aktif yang memiliki nilai parameter | Nilai mentah tersimpan pada `samples` |
| `DIRECT_AVERAGE` | Rata-rata langsung diinput peneliti | Wajib tersedia dan tidak boleh berasal dari populasi | Tidak memerlukan record individual |
| `NOT_AVAILABLE` | NULL | NULL | Tidak boleh membuat atau menebak nilai |

Berat dan panjang dapat memiliki kombinasi berikut:

1. Berat `INDIVIDUAL`, panjang `INDIVIDUAL`.
2. Berat `INDIVIDUAL`, panjang `DIRECT_AVERAGE`.
3. Berat `DIRECT_AVERAGE`, panjang `INDIVIDUAL`.
4. Berat `DIRECT_AVERAGE`, panjang `DIRECT_AVERAGE`.
5. Salah satu `NOT_AVAILABLE`, parameter lain tetap tersedia.

Jumlah sampel berat dan panjang tetap diperlakukan sebagai dua nilai independen.

## 7. Representasi Populasi

`observations` harus membedakan empat keadaan:

| Status | Representasi konseptual | NULL |
|---|---|---|
| Diukur bernilai positif | Nilai populasi integer positif | Tidak |
| Diukur bernilai nol | Nilai populasi integer = 0 | Tidak |
| Belum diukur | Status `NOT_MEASURED` | Ya |
| Tidak tersedia | Status `UNAVAILABLE` | Ya |

Populasi tidak boleh disalin dari observasi sebelumnya dan tidak boleh diturunkan dari jumlah sampel.

## 8. Aturan Bisnis yang Direpresentasikan

ERD konseptual merepresentasikan aturan berikut:

- BR-01: satu penelitian memiliki banyak reaktor.
- BR-02: jumlah reaktor dinamis.
- BR-03: observasi dan feed terhubung ke reaktor masing-masing.
- BR-04: observasi direncanakan pada interval 7 hari.
- BR-05: tanggal aktual observasi wajib disimpan.
- BR-06 sampai BR-09: metode individual/direct average dan asal nilai dapat ditelusuri.
- BR-10: populasi terpisah dari jumlah sampel.
- BR-11: satu transaksi feed adalah satu kejadian pemberian untuk satu reaktor.
- BR-12: feed harian/mingguan merupakan agregasi dari transaksi.
- BR-13: observasi baru tidak menimpa observasi lama.
- BR-14: modifikasi data memiliki timestamp dan identitas pelaku.
- BR-16: penambahan, koreksi, deaktivasi, dan penghapusan permanen dibedakan.
- BR-17: status populasi terpisah dan tidak dibuat oleh aplikasi.
- BR-18: definisi periode mingguan tetap TBD.

## 9. Audit Konseptual

Pendekatan utama adalah `audit_log` umum.

`audit_log` direkomendasikan untuk mencatat:

- Penambahan record.
- Koreksi nilai.
- Deaktivasi record.
- Perubahan status aktif/deaktivasi.
- Nilai sebelum dan sesudah.
- Timestamp kejadian.
- `actor_user_id`.
- Alasan koreksi jika diberikan.

Revisi audit tidak boleh diperbarui atau ditimpa oleh revisi berikutnya. Riwayat koreksi menjadi catatan append-only.

### 9.1 Keterbatasan `entity_type + entity_id`

Pendekatan polimorfik memiliki keterbatasan:

- Tidak ada foreign key langsung tunggal ke seluruh jenis entitas target.
- Integritas referensial tidak dapat dijamin sepenuhnya oleh database terhadap target polimorfik.
- Rekam audit dapat menunjuk ke entitas yang telah dinonaktifkan atau tidak lagi tersedia.
- Validasi referensi memerlukan logika domain atau integrity procedure tambahan.
- Penghapusan target yang tidak diizinkan mengurangi risiko orphan audit, tetapi deaktivasi tetap harus dipertahankan.

Tidak ada desain fisik yang menyembunyikan keterbatasan ini. Penguatan integritas perlu dievaluasi pada Phase 2.2.2.

### 9.2 Alternatif Audit

| Alternatif | Kelebihan | Kekurangan | Status |
|---|---|---|---|
| `audit_log` umum | Pola sederhana lintas observasi, sampel, dan feed; satu mekanisme append-only | Relasi polimorfik, validasi referensi tidak langsung | Direkomendasikan |
| Tabel revisi terpisah | Foreign key langsung untuk entitas tertentu; histori lebih terstruktur | Duplikasi pola untuk observations, samples, dan feed; kurang menyeluruh untuk deaktivasi | Alternatif untuk evaluasi |
| Hybrid: audit umum + tabel koreksi khusus | Audit lintas entitas dan relasi kuat untuk koreksi utama | Lebih kompleks dan berpotensi duplikasi riwayat | Alternatif, belum diputuskan |

Keputusan akhir mekanisme audit tetap terbuka pada Phase 2.2.2.

## 10. Evaluasi `observation_schedules`

Entitas `observation_schedules` dievaluasi sebagai opsional.

### Alternatif A: Jadwal sederhana tanpa tabel khusus

- Rencana 7 hari dapat direpresentasikan melalui tanggal rencana pada observasi atau metadata research/reactor.
- Lebih sedikit entitas.
- Mudah mencatat pengamatan terlambat dengan tanggal aktual berbeda dari tanggal rencana.
- Tidak mudah menunjukkan observasi yang belum dilakukan atau terlewat sebagai record jadwal mandiri.

### Alternatif B: `observation_schedules` terpisah

- Dapat menyimpan jadwal rencana, status terencana, terlambat, selesai, atau terlewat.
- Dapat membedakan tanggal rencana dari tanggal aktual.
- Memerlukan status jadwal dan aturan apakah satu jadwal dapat memiliki banyak observasi aktual.
- Menambah entitas yang belum dibuktikan wajib oleh kebutuhan saat ini.

Rekomendasi konseptual:

- Jangan membuat `observation_schedules` wajib pada ERD inti sebelum kebutuhan status jadwal terlewat atau belum dilakukan dikonfirmasi.
- Tetap simpan tanggal aktual pada `observations`.
- Jadwal rencana dan interval 7 hari dapat diperiksa pada Phase 2.2.2.

## 11. Keputusan TBD yang Memengaruhi ERD

| Keputusan | Dampak ERD |
|---|---|
| Format dan batas jumlah reaktor | Memengaruhi aturan operasional reaktor, bukan kardinalitas 1:N |
| Format `research` dan field utamanya | Bentuk atribut utama penelitian |
| Unik observasi pada tanggal sama | Menentukan apakah reaktor dapat memiliki lebih dari satu observasi pada tanggal yang sama |
| Detail format `sample_code` | Menentukan implementasi keunikan dalam observasi |
| Penimpanan hasil rata-rata individual | Menentukan apakah nilai rata-rata disimpan atau selalu dihitung |
| Unit dan presisi berat/panjang | Memengaruhi atribut unit dan nilai numerik |
| Unit dan presisi feed | Memengaruhi atribut kuantitas dan ringkasan |
| Waktu pemberian terpisah dari tanggal | Menentukan apakah waktu di field feed wajib atau opsional |
| Definisi minggu feed | Tidak mengubah entitas transaksi, tetapi memengaruhi cara agregasi |
| Status active/deactivated entitas | Memengaruhi bagian status pada reaktor, observasi, sampel, dan feed |
| Mekanisme deactivasi sampel/feed | Memengaruhi aturan agregasi dan koreksi |
| Kebijakan retensi audit | Memengaruhi desain pertahanan riwayat dan pemisahan entitas audit |
| Format nilai lama/baru pada audit | Memengaruhi struktur representasi field pada `audit_log` |
| Kebutuhan jadwal observasi terpisah | Menentukan perlu tidaknya entitas `observation_schedules` |

## 12. Risiko dan Pertanyaan untuk Phase 2.2.2

1. Apakah satu reaktor boleh memiliki lebih dari satu observasi pada tanggal aktual yang sama?
2. Haruskah hasil rata-rata individual disimpan pada observasi atau selalu dihitung ulang dari sampel aktif?
3. Bagaimana konsistensi jumlah sampel individual dipertahankan ketika sampel dikoreksi atau dinonaktifkan?
4. Bagaimana nilai rata-rata direct average dan jumlah sampelnya dibedakan dari hasil individual?
5. Bagaimana audit polimorfik dijaga terhadap orphan atau entitas target yang tidak valid?
6. Apakah `audit_log.entity_id` memerlukan penanganan domain khusus untuk validasi referensial?
7. Haruskah `reactors`, `observations`, `samples`, dan `feed_transactions` memiliki status aktif/deaktivasi yang seragam?
8. Apakah record lama yang dinonaktifkan tetap dapat digunakan dalam perbandingan historis?
9. Apakah agregat feed mengabaikan atau memproses ulang transaksi yang dikoreksi/deaktivasi?
10. Apakah unit feed perlu disimpan pada setiap transaksi atau sebagai metadata konsisten pada observasi penelitian?
11. Apakah waktu pemberian harus disimpan terpisah dari tanggal pemberian?
12. Apakah jadwal observasi perlu status terlewat atau belum dilakukan?
13. Apakah satu observasi aktual dapat dikaitkan ke satu jadwal rencana atau beberapa observasi dapat terjadi dari satu jadwal?
14. Bagaimana satu record `research` dijamin sebagai satu-satunya record utama pada model konseptual?
15. Bagaimana identitas pelaku audit direpresentasikan bila proses autentikasi belum tersedia atau mengalami kegagalan?

## 13. Checklist Konsistensi

- Satu penelitian memiliki banyak reaktor.
- Satu reaktor memiliki banyak observasi.
- Satu reaktor memiliki banyak transaksi feed.
- Satu observasi memiliki nol atau banyak sampel.
- Setiap observasi memiliki tanggal aktual.
- Metode berat dan panjang independen.
- `INDIVIDUAL`, `DIRECT_AVERAGE`, dan `NOT_AVAILABLE` direpresentasikan.
- Jumlah sampel individual dihitung dari sampel yang valid.
- Jumlah sampel direct average disimpan sebagai input.
- Populasi terpisah dari jumlah sampel.
- Koreksi dan deaktivasi dapat ditelusuri melalui audit.
- Riwayat tidak hilang akibat deaktivasi reaktor.
- Penghapusan permanen tidak direpresentasikan sebagai tindakan yang diizinkan.
- Sistem tetap berada dalam satu-penelitian untuk ruang lingkup saat ini.
