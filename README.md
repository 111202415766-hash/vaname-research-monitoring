<<<<<<< HEAD
# Vaname Research Monitoring System (VRMS)

## Gambaran Umum

VRMS adalah aplikasi web untuk mendukung satu peneliti dalam mengelola, mencatat, menganalisis, dan melaporkan data penelitian udang Vannamei (*Litopenaeus vannamei*). Data dimasukkan secara manual; pada ruang lingkup awal tidak ada integrasi sensor, IoT, atau perangkat keras real-time.

Dokumentasi ini membedakan secara tegas:

- **Kebutuhan yang dikonfirmasi**: berasal langsung dari ringkasan proyek ini.
- **Asumsi kerja**: kebutuhan sementara yang dapat digunakan untuk perancangan tanpa mengubah keputusan penelitian.
- **TBD**: keputusan yang belum ditentukan dan memerlukan konfirmasi peneliti atau pengambil keputusan.

## Dokumen Utama

| Dokumen | Tujuan |
|---|---|
| [PROJECT_SPEC.md](docs/PROJECT_SPEC.md) | Menjelaskan ruang lingkup, visi, pengguna, arsitektur awal, dan batasan proyek |
| [DATABASE_DESIGN.md](docs/DATABASE_DESIGN.md) | Merangkum rancangan relasional dan kondisi skema yang telah diterapkan |
| [UI_UX_GUIDELINE.md](docs/UI_UX_GUIDELINE.md) | Menetapkan prinsip antarmuka dan pola UX VRMS |
| [TESTING_PLAN.md](docs/TESTING_PLAN.md) | Mendefinisikan skenario dan kriteria pengujian |
| [REQUIREMENTS.md](docs/REQUIREMENTS.md) | Mendefinisikan kebutuhan fungsional, non-fungsional, dan kriteria penerimaan |
| [BUSINESS_RULES.md](docs/BUSINESS_RULES.md) | Mendokumentasikan aturan bisnis BR-01 sampai BR-18 |
| [SYSTEM_SCOPE.md](docs/SYSTEM_SCOPE.md) | Memisahkan fitur dalam ruang lingkup, luar ruang lingkup, dan TBD |
| [DEVELOPMENT_PLAN.md](docs/DEVELOPMENT_PLAN.md) | Menyediakan tahapan pengembangan, deliverable, pengujian, dan kesiapan implementasi |
| [AI_WORKFLOW.md](docs/AI_WORKFLOW.md) | Mengatur penggunaan GitHub Copilot dan AI secara aman serta terkontrol |
| [OPEN_QUESTIONS.md](docs/OPEN_QUESTIONS.md) | Mencatat keputusan teknis dan penelitian yang belum ditetapkan |

## Stack Awal

- Backend: PHP 8.2+ dan CodeIgniter 4
- Database: MariaDB
- Frontend: Bootstrap 5, HTML5, CSS3, JavaScript
- Visualisasi: Chart.js
- Ikon: Lucide Icons
- Pengembangan: Visual Studio Code, Git, GitHub, GitHub Copilot

Stack ini merupakan keputusan awal. Framework atau teknologi tambahan tidak boleh ditambahkan tanpa persetujuan yang tercatat.

## Konsep Data Penting

VRMS membedakan konsep berikut:

- **Jumlah sampel**: banyaknya udang yang digunakan untuk pengukuran parameter tertentu. Jumlah sampel berat dan panjang dicatat secara independen.
- **Populasi**: jumlah total udang yang tersimpan untuk reaktor pada periode pengamatan tertentu.
- **Berat rata-rata**: rata-rata berat dari sampel atau nilai rata-rata langsung yang diinput.
- **Panjang rata-rata**: rata-rata panjang dari sampel atau nilai rata-rata langsung yang diinput.
- **Jumlah feed**: kuantitas total feed pada satu transaksi atau periode.

Setiap pengukuran individu memiliki ID sampel unik dalam observasi. Jika berat dan panjang berasal dari udang fisik yang sama, kedua nilai terhubung melalui ID yang sama. Nilai yang tidak tersedia tidak boleh dibuat, disalin, atau diperkirakan.

Jumlah sampel tidak boleh digunakan sebagai populasi udang. Populasi yang hilang harus ditandai sebagai data hilang.

Status populasi dibedakan secara eksplisit:

- **Sudah diukur, bernilai positif**: populasi memiliki nilai bulat positif.
- **Sudah diukur, bernilai nol**: populasi memiliki nilai nol yang sah dan tidak boleh sama dengan kondisi belum diukur atau tidak tersedia.
- **Belum diukur**: pengukuran populasi untuk observasi tersebut belum dilakukan.
- **Tidak tersedia**: status penelitian atau sumber data tidak memberikan nilai populasi.

Perubahan data dibedakan menjadi penambahan observasi, koreksi record, deaktivasi, dan penghapusan permanen. Koreksi menyimpan nilai asli, nilai baru, timestamp, dan alasan koreksi jika diberikan.

Definisi periode feed mingguan belum dikonfirmasi: pilihan antara minggu kalender Senin-Minggu dan minggu relatif terhadap tanggal mulai penelitian masih TBD.

## Status Implementasi

Aplikasi CodeIgniter 4.7.7 beserta autentikasi, dashboard, manajemen reaktor, observasi dan sampel, transaksi serta rekap pakan, analitik, dan halaman laporan tersedia pada source saat ini. Migration inti dan migration catatan observasi tercatat telah berjalan pada database `vrms` saat pemeriksaan terakhir. Tabel `reactors` kosong pada pemeriksaan tersebut; tidak ada data penelitian contoh yang dibuat.

## Menjalankan Aplikasi

Pastikan MariaDB XAMPP aktif, kemudian jalankan:

```powershell
php spark migrate
php spark db:seed InitialSeeder
php spark serve --host=127.0.0.1 --port=8080
```

Buka `http://localhost:8080/`.

Seeder membuat satu record research utama tanpa data penelitian atau nama percobaan, serta akun awal bila variabel lokal tersedia.

Konfigurasi akun awal berada pada `.env` dengan kunci:

```text
VRMS_ADMIN_USERNAME
VRMS_ADMIN_PASSWORD
```

Jangan memasukkan password ke source code atau Git. `.env` sudah diabaikan oleh Git. Setelah seeder dijalankan, ganti password melalui mekanisme pengelolaan akun ketika fitur tersebut tersedia.

## Cara Membaca Dokumentasi

Mulai dari `PROJECT_SPEC.md` untuk memahami sistem, lanjutkan ke `REQUIREMENTS.md` dan `BUSINESS_RULES.md`, kemudian gunakan `DEVELOPMENT_PLAN.md` sebagai urutan persiapan implementasi. Keputusan yang belum jelas berada di `OPEN_QUESTIONS.md`.
=======
# vaname-research-monitoring
Vaname Research Monitoring System (VRMS) - Web-based shrimp aquaculture research monitoring application.
>>>>>>> 34a464cd6f438173e70dd38b05c7fa5d2f62478b
