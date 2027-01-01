# Rencana Pengembangan

## 1. Prinsip Pengembangan

- Dokumentasi menjadi baseline sebelum source code.
- Implementasi mengikuti pola MVC CodeIgniter 4.
- Tidak ada penambahan framework yang tidak perlu.
- Setiap perubahan harus mempertahankan data historis.
- Keputusan TBD tidak boleh diselesaikan dengan asumsi ilmiah yang tidak dikonfirmasi.

## 2. Urutan Implementasi

| Tahap | Tujuan | Deliverable |
|---|---|---|
| 0. Konfirmasi | Menutup pertanyaan kritis | Jawaban unit, rentang mingguan, aturan koreksi, dan format identitas |
| 1. Fondasi | Menyiapkan struktur aplikasi | Konfigurasi CI4, autentikasi, pola MVC, environment contoh |
| 2. Domain data | Memodelkan data | Skema terkonfirmasi untuk penelitian, reaktor, observasi, sampel, populasi, dan feed |
| 3. Autentikasi | Melindungi aplikasi | Login/logout dan perlindungan route |
| 4. Penelitian dan reaktor | Mengelola entitas utama | CRUD penelitian dan CRUD reaktor dinamis |
| 5. Observasi | Mencatat pengamatan | Form observasi, tanggal aktual, rata-rata langsung, status populasi |
| 6. Sampel | Menyimpan pengukuran mentah | Entri individual, ID sampel unik, pengukuran kosong, perhitungan rata-rata, pembedaan metode asal |
| 7. Feed | Merekam transaksi dan agregat | Transaksi feed, ringkasan harian/mingguan |
| 8. Dashboard | Menyajikan ringkasan | Kartu ringkasan dan status data kosong |
| 9. Analitik | Memvisualisasikan data | Grafik pertumbuhan, populasi, dan perbandingan reaktor |
| 10. Riwayat | Menjamin pelestarian | Tampilan riwayat, timestamp, koreksi, deaktivasi, dan audit |
| 11. Ekspor | Menyediakan keluaran data | CSV, Excel, dan PDF |
| 12. Pengujian | Memastikan ketepatan | Unit, integration, browser, dan acceptance testing |
| 13. Penyelesaian | Menyiapkan deployment | Dokumentasi operasional dan pemeriksaan keamanan |

Urutan tahapan harus disesuaikan hanya untuk mendukung dependensi teknis, bukan untuk mengubah kebutuhan bisnis.

## 3. Prioritas Moduli

### Prioritas Tinggi

- FR-01 Authentication
- FR-03 Research management
- FR-04 Dynamic reactor management
- FR-05 Periodic observation input
- FR-06 Individual sample measurement
- FR-07 Feed transaction input
- FR-13 Historical records

### Prioritas Menengah

- FR-02 Research dashboard
- FR-08 Daily feed summary
- FR-09 Weekly feed summary
- FR-10 Growth charts
- FR-11 Population charts
- FR-12 Reactor comparison

### Ekspor dan Pelaporan

- FR-14 Excel/CSV export
- FR-15 PDF reporting

## 4. Strategi Pengujian

| Jenis | Fokus |
|---|---|
| Unit | Perhitungan rata-rata, perubahan, dan ringkasan feed |
| Integration | CRUD, relasi penelitian/reaktor/observasi/feed, dan transaksi database |
| Validation | Nilai wajib, tipe angka, rentang, tanggal, dan referensi |
| Browser | Alur pengguna, responsivitas, chart, dan pesan galat |
| Export | Kesesuaian data, header, unit, rentang, dan format file |
| Security | Login, sesi, proteksi CSRF, otorisasi route, dan validasi server |
| Acceptance | Setiap kriteria penerimaan FR-01 sampai FR-15 |

Pengujian tidak boleh memakai hasil penelitian sintetis sebagai verifikasi data aktual; data uji harus dilepas secara jelas sebagai fixture pengujian dan tidak masuk ke hasil penelitian produksi.

## 5. Validasi Perhitungan

Kasus pengujian minimal:

1. Sampel berat dan panjang dengan data individual.
2. Dua sampel individual menghasilkan rata-rata yang benar.
3. Sampel dengan jumlah nol ditolak.
4. Nilai rata-rata langsung tetap dibedakan dari rata-rata terhitung.
5. Populasi berbeda dari jumlah sampel.
6. Feed harian menjumlahkan semua transaksi pada satu tanggal.
7. Feed mingguan menjumlahkan rentang yang tepat.
8. Perubahan berat/panjang dihitung dari dua observasi yang valid.
9. Nilai kosong tidak menghasilkan angka atau estimasi palsu.
10. Ekspor dan grafik menggunakan data yang sama dengan database.
11. Jumlah sampel berat dan panjang dihitung secara independen.
12. Pengukuran berat/panjang yang hilang tidak menghasilkan nol atau estimasi.
13. Koreksi menyimpan nilai lama, nilai baru, timestamp, dan alasan jika tersedia.
14. Deaktivasi tidak menghapus riwayat record.
15. Populasi hilang ditandai dan tidak disalin dari observasi sebelumnya.
16. Periode feed mingguan tidak diuji sebagai pilihan final sebelum definisi dikonfirmasi.
17. Empat representasi populasi diuji: positif, nol, belum diukur, dan tidak tersedia.
18. Koreksi berurutan tidak menimpa atau menghapus riwayat revisi sebelumnya.
19. Satu transaksi feed hanya merepresentasikan satu kejadian pemberian untuk satu reaktor.

## 6. Cakupan Keamanan Awal

- Password hashing bawaan framework.
- Proteksi sesi dan CSRF.
- Validasi server sebagai sumber kebenaran.
- Escape output untuk mencegah script injection.
- Penanganan galat tanpa detail sensitif.
- Pembatasan rate login hanya jika dikonfirmasi dan sesuai arsitektur.
- Tidak ada kredensial atau secret di dokumentasi atau source code.

## 7. Kriteria Siap Implementasi

Implementasi boleh dimulai setelah:

### A. Wajib diselesaikan sebelum desain database

1. Kardinalitas penelitian dan reaktor (Diputuskan: satu penelitian dan banyak reaktor dinamis).
2. Struktur metode pengukuran berat dan panjang, termasuk metode independen.
3. Relasi sampel individu dengan observasi dan ID sampel fisik.
4. Representasi populasi positif, nol, belum diukur, dan tidak tersedia.
5. Strategi penyimpanan riwayat koreksi dan revisi berurutan.
6. Relasi satu transaksi feed dengan satu kejadian pemberian untuk satu reaktor.

### B. Bisa tetap TBD selama desain awal

1. Satuan dan presisi final, apabila model mendukung metadata unit.
2. Definisi periode Minggu kalender atau minggu relatif penelitian, apabila periode dapat dikonfigurasi.
3. Format laporan PDF.
4. Format nama file ekspor.
5. Detail tampilan audit.
6. Target browser dan perangkat minimum.
7. Format identitas reaktor dan data pendukung penelitian, apabila tidak mengubah relasi inti.

Keputusan TBD di kelompok B tidak boleh diperlakukan sebagai keputusan final. Keputusan di kelompok A harus ditutup atau dibatasi dalam model konseptual sebelum skema database disusun.

## 8. Kegiatan yang Belum Diperkenankan

Dokumentasi fase ini tidak mencakup pembuatan source code, database migration, pemasangan dependency, konfigurasi CodeIgniter, komponen frontend, atau data hasil simulasi.
