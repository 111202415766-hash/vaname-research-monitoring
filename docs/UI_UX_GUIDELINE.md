# Panduan UI/UX VRMS

## 1. Tujuan

Panduan ini menetapkan arah antarmuka aplikasi pencatatan penelitian yang mengutamakan ketepatan data, keterbacaan, dan alur input yang jelas. Ini merupakan pedoman desain, bukan perubahan tampilan atau persetujuan untuk menambah fitur.

## 2. Prinsip Desain

1. **Akurasi penelitian**: nilai, metode, status, dan satuan terlihat jelas; nilai hilang tidak disamarkan sebagai nol.
2. **Fokus tugas**: setiap halaman memiliki satu tujuan utama dan aksi primer yang mudah dikenali.
3. **Konsisten**: label, status, navigasi, tabel, formulir, serta format tanggal konsisten antar-modul.
4. **Responsif dan dapat diakses**: berfungsi pada layar desktop dan seluler, dapat dinavigasi dengan keyboard, dan memiliki label kontrol yang jelas.
5. **Tanpa data semu**: grafik dan ringkasan tidak menampilkan data contoh seolah-olah hasil penelitian.
6. **Perubahan dapat dipahami**: tindakan koreksi atau deaktivasi menjelaskan dampaknya dan mempertahankan histori.

## 3. Identitas Visual dan Sistem Komponen

### Baseline yang ditemukan

Layout saat ini memakai Bootstrap 5.3.3 dari CDN, Lucide, sidebar gelap, area konten terang, serta pola tabel dan card Bootstrap. View dipisahkan per modul dan menggunakan layout utama bersama.

### Arahan

- Pertahankan Bootstrap 5 sebagai framework UI; jangan menambahkan framework CSS/komponen baru.
- Gunakan latar konten netral, permukaan putih, teks gelap, dan satu warna aksen utama yang konsisten.
- Gunakan merah hanya untuk tindakan destruktif/nonaktif atau galat, hijau untuk status aktif/berhasil, dan amber/biru untuk peringatan/informasi.
- Gunakan skala tipografi Bootstrap yang konsisten; tampilkan judul halaman, deskripsi singkat, lalu konten.
- Batasi card untuk kelompok informasi yang memang terpisah. Hindari card berlapis dan dekorasi yang tidak meningkatkan pemahaman.
- Pakai ikon Lucide secara konsisten; ikon harus disertai label untuk aksi penting.
- Jangan menampilkan unit berat, panjang, atau pakan yang belum disetujui. Gunakan label netral seperti “satuan belum ditetapkan” bila konteks memerlukannya.

## 4. Navigasi dan Kerangka Halaman

Navigasi utama yang sesuai modul saat ini:

1. Dashboard
2. Reaktor
3. Observasi
4. Pemberian Pakan
5. Rekap Pakan
6. Analitik
7. Laporan
8. Pengaturan Penelitian

Perilaku:

- Tandai halaman/kelompok menu aktif.
- Pada seluler, navigasi harus dapat digunakan tanpa menyembunyikan tujuan penting.
- Header menampilkan judul halaman dan akses sesi/akun yang relevan.
- Pesan sukses, validasi, dan galat sistem memiliki gaya yang berbeda dan tidak menghapus konteks form.

## 5. Pola Halaman

### Dashboard

- Tampilkan ringkasan yang membantu peneliti memahami data tersimpan, bukan prediksi.
- Jelaskan periode dan status aktif untuk setiap angka agregat.
- Saat data belum tersedia, tunjukkan empty state dengan langkah yang relevan seperti menambah reaktor atau mencatat observasi.
- Jangan menampilkan jadwal berikutnya kecuali tanggal dasar dan kebijakan penjadwalan sudah disetujui.

### Daftar dan tabel

- Letakkan judul, deskripsi, dan aksi utama sebelum tabel.
- Filter harus tetap terlihat dan dapat dikirim ulang; sediakan cara mereset filter.
- Gunakan kolom yang cukup untuk identifikasi, tanggal, status, dan aksi.
- Pada layar sempit, tabel menggunakan area scroll horizontal yang jelas atau bentuk penyajian adaptif yang tidak menghilangkan data.
- Status aktif/nonaktif harus berupa teks yang dapat dibaca, bukan warna saja.
- Pertahankan urutan tanggal eksplisit dan konsisten.

### Formulir penelitian

- Kelompokkan field berdasarkan konteks, beri label yang selalu terlihat, dan tandai wajib/opsional secara eksplisit.
- Tampilkan validasi di dekat field dan pertahankan input lain setelah validasi server gagal.
- Untuk form observasi, beri label metode berat dan panjang secara terpisah.
- Form harus menjelaskan perbedaan populasi, jumlah sampel, nilai nol, NULL, dan “tidak tersedia”.
- Untuk pengukuran individual, tampilkan identitas sampel dan field berat/panjang independen.
- Penggunaan JavaScript untuk membantu input tidak menggantikan validasi server.
- Tampilkan proporsi sampel terhadap populasi secara langsung untuk berat dan panjang secara terpisah. Pesan informasi, peringatan yang dapat dikonfirmasi, dan galat pemblokir harus memiliki teks serta perilaku yang berbeda.
- Ambang peringatan proporsi sampel bersifat opsional, dapat dikonfigurasi pada pengaturan penelitian, dan kosong secara default. Jelaskan bahwa ambang adalah bantuan perangkat lunak, bukan batas metodologi.
- Tampilkan pengingat selisih tanggal berdasarkan observasi aktif sebelumnya + 7 hari, tanggal duplikat, perubahan populasi/rata-rata, serta perbedaan jumlah sampel sebagai prompt peninjauan, bukan diagnosis atau penolakan otomatis.
- Untuk metode rata-rata langsung, checkbox “Jumlah sampel berat dan panjang sama” harus dipilih secara eksplisit sebelum jumlah berat disalin ke jumlah panjang. Tanpa pilihan, kedua jumlah tetap independen.
- Peringatan kontekstual memerlukan keputusan pengguna hanya saat terdapat pilihan bermakna. Tombol peninjauan mengarahkan fokus kembali ke konteks; tombol lanjutkan tidak boleh melewati galat pemblokir.

### Koreksi dan deaktivasi

- Gunakan kata kerja yang spesifik: “Simpan koreksi”, “Nonaktifkan”.
- Minta konfirmasi pada tindakan deaktivasi.
- Beri tempat untuk alasan koreksi jika tersedia.
- Jelaskan bahwa deaktivasi mempertahankan histori dan memengaruhi ringkasan aktif.

### Analitik dan laporan

- Tampilkan rentang tanggal, reaktor, metode, dan satuan yang relevan.
- Putuskan status kosong atau tidak terukur secara eksplisit; jangan menyambungkan titik seolah data tersedia.
- Grafik satuan berbeda harus dipisahkan.
- Tampilkan tabel data atau konteks yang cukup agar grafik dapat ditelusuri.
- Pratinjau dan ekspor harus menggunakan filter serta dataset yang sama.

## 6. Bahasa dan Status Data

Gunakan istilah konsisten dalam antarmuka:

| Kondisi | Label yang disarankan |
|---|---|
| Nilai tersimpan null | “Belum tersedia” atau “NULL” dengan penjelasan konteks |
| Metode `NOT_AVAILABLE` | “Tidak tersedia” |
| Populasi `NOT_MEASURED` | “Belum diukur” |
| Populasi `UNAVAILABLE` | “Tidak tersedia” |
| Populasi nol terukur | “0 (terukur)” |
| Satuan belum diketahui | “Satuan belum ditetapkan” |
| Tidak ada hasil sesuai filter | “Tidak ada data pada filter ini” |
| Record nonaktif | “Nonaktif” |

Jangan memakai teks kosong, strip, nol, dan status “tidak tersedia” secara saling tertukar tanpa penjelasan.

## 7. Responsivitas dan Aksesibilitas

- Pastikan form dan filter tetap dapat dioperasikan pada lebar seluler.
- Gunakan label eksplisit dan `aria-live` untuk hitungan atau informasi dinamis.
- Pastikan fokus keyboard terlihat dan urutan tab mengikuti alur halaman.
- Gunakan kontras memadai; jangan menyandikan status hanya dengan warna.
- Berikan teks alternatif/label pada grafik dan ringkasan tabel yang menyertai visualisasi.
- Tombol dengan aksi penting memakai nama yang jelas dan area interaksi yang memadai.

## 8. Keadaan Antarmuka yang Wajib Dirancang

- **Loading**: hanya untuk operasi yang benar-benar menunggu; jangan mengunci seluruh halaman tanpa alasan.
- **Empty state**: menyebutkan filter/konteks dan langkah berikut yang tersedia.
- **Validation error**: menjelaskan perbaikan dan mempertahankan input.
- **Informasi input**: menampilkan proporsi/hitungan saat tersedia dan diperbarui saat nilai berubah.
- **Peringatan kontekstual**: menyebut fakta pemicu dan menyediakan opsi memeriksa atau tetap lanjut; jangan menampilkan prompt yang sama berulang kali selama nilai tidak berubah.
- **Galat pemblokir**: menandai field tepat, diumumkan untuk pembaca layar, dan mencegah simpan sampai data logis.
- **System error**: pesan aman untuk pengguna; detail teknis hanya pada log.
- **Success**: menyebut aksi yang berhasil dan tautan ke record bila berguna.
- **Confirmation**: untuk deaktivasi dan perubahan yang berpengaruh pada histori.

## 9. Hal yang Belum Diputuskan

- Brand color dan identitas visual final.
- Target browser dan resolusi minimum.
- Strategi offline atau koneksi terbatas.
- Label satuan dan format tampilan angka.
- Kebijakan empty chart ketika terdapat beberapa observasi dengan status hilang.
- Detail presentasi dan ukuran halaman PDF.

Keputusan penelitian yang memengaruhi UI tetap mengikuti [OPEN_QUESTIONS.md](OPEN_QUESTIONS.md). Tidak ada satuan atau presisi yang ditetapkan oleh panduan ini.
