# Ruang Lingkup Sistem

## 1. Sasaran Sistem

VRMS adalah aplikasi web satu pengguna untuk mengelola data penelitian reaktor udang Vannamei secara manual, menampilkan analitik, mempertahankan riwayat, dan mengekspor hasil penelitian.

## 2. Dalam Ruang Lingkup

| Area | Fitur |
|---|---|
| Autentikasi | Login, logout, dan perlindungan sesi |
| Penelitian | Pengelolaan informasi proyek penelitian |
| Reaktor | Penambahan dan pengelolaan reaktor dalam jumlah dinamis |
| Observasi | Pencatatan tanggal aktual, interval rencana 7 hari, berat rata-rata, panjang rata-rata, dan populasi |
| Sampel | Pencatatan pengukuran individual atau input rata-rata langsung; jumlah sampel berat dan panjang dilacak secara independen |
| Feed | Pencatatan satu transaksi per pemberian dan ringkasan harian/mingguan |
| Dashboard | Ringkasan data aktual |
| Pertumbuhan | Grafik berat dan panjang rata-rata |
| Populasi | Grafik perubahan populasi |
| Perbandingan | Perbandingan antarreaktor |
| Riwayat | Rekam historis observasi, feed, dan perubahan yang sesuai |
| Ekspor | CSV dan Excel |
| Laporan | PDF |

## 2.1 Kardinalitas Penelitian

- Dikukuhkan: satu penelitian dapat memiliki banyak reaktor.
- Dikukuhkan untuk Phase 1/Phase 2: sistem mengelola satu penelitian.
- Tidak ada dukungan beberapa penelitian sekaligus pada ruang lingkup awal.

## 3. Modul Inti

1. Authentication
2. Research Management
3. Reactor Management
4. Observation Management
5. Sample Measurement Management
6. Feed Management
7. Dashboard
8. Growth Analytics
9. Population Analytics
10. Weekly Feed Summary
11. Reactor Comparison
12. Data Export
13. Historical Records

## 4. Di Luar Ruang Lingkup Awal

- Integrasi sensor atau perangkat IoT.
- Pengumpulan data real-time.
- Sinkronisasi otomatis dengan laboratorium atau perangkat eksternal.
- Sistem banyak role atau hak akses kompleks.
- Arsitektur multi-tenant.
- Simulasi data penelitian.
- Formula biologis yang belum disetujui.
- Jadwal pemberian feed otomatis.
- Konversi unit otomatis yang belum dikonfirmasi.
- Jurnal ilmiah, penerbitan, atau integrasi repositori eksternal.
- Kolaborasi real-time antarpeneliti.
- Mobile application atau integrasi pihak ketiga yang tidak diperlukan.

## 5. TBD

Keputusan berikut memerlukan konfirmasi sebelum implementasi final:

- Jumlah reaktor awal.
- Satuan berat rata-rata.
- Satuan panjang rata-rata.
- Satuan kuantitas feed.
- Presisi desimal dan pembulatan.
- Jadwal dan definisi rentang mingguan, termasuk pilihan Minggu kalender atau minggu relatif penelitian.
- Status populasi untuk observasi yang belum memiliki nilai.
- Pembeda Belum diukur dan Tidak tersedia pada populasi.
- Kebijakan koreksi, deaktivasi, dan penghapusan permanen.
- Format identitas reaktor.
- Momen dan mekanisme koreksi data.
- Soft delete versus pembatasan penghapusan permanen.
- Format nama penelitian dan data pendukungnya.
- Metode autentikasi detail dan kebijakan reset password.
- Format kolom/tampilan PDF final.
- Format nama file dan pilihan kolom ekspor.

Keputusan TBD harus dicatat di `OPEN_QUESTIONS.md` dan tidak boleh diputuskan diam-diam oleh implementasi.

## 6. Asumsi Kerja

Asumsi berikut hanya digunakan sebagai baseline dokumentasi dan tidak mengubah kebutuhan yang dikonfirmasi:

- Satu peneliti adalah satu akun awal.
- Browser modern menjadi lingkungan penggunaan utama.
- Tanggal kalender dan zona waktu menjadi dasar pencatatan transaksi.
- Data disimpan pada satu database MariaDB.
- Sistem bekerja secara online atau pada lingkungan yang menyediakan web server/PHP.
- Modul rekaman data tidak membutuhkan sinkronisasi otomatis.

Jika asumsi ini berubah, dokumentasi dan implementasi harus diperbarui secara konsisten.

## 7. Batas Proyek

Dokumentasi tidak mengakui hasil eksperimen hingga data benar-benar dimasukkan oleh peneliti. Tidak ada demo, mock dataset, atau grafik simulasi yang boleh ditampilkan sebagai hasil penelitian.
