# Sistem Backup dan Restore Database VRMS (Windows / XAMPP)

Dokumen ini menjelaskan mekanisme backup otomatis, kebijakan retensi, pemeriksaan log, dan prosedur pemulihan (restore) database MariaDB untuk **Vaname Research Monitoring System (VRMS)**.

---

## 1. Lokasi Penyimpanan Backup dan Log

- **Folder backup**: `storage/backups/` (di luar `public/` dan web root sehingga tidak dapat diakses melalui HTTP).
- **Format nama file**: `<database>-YYYYMMDD-HHmmss.sql` (contoh: `vrms-20261231-191500.sql`).
- **File log**: `storage/backups/backup.log`.
- **Kredensial terenkripsi (opsional, disarankan)**: `storage/backups/.db-cred.xml` (terenkripsi DPAPI Windows untuk akun pengguna yang membuat/menjalankan skrip).

> File `.sql`, `.log`, dan `.db-cred.xml` di dalam `storage/backups/` sudah dikecualikan di `.gitignore`.

---

## 2. Pengamanan Kredensial

Skrip tidak menyimpan password di dalam kode maupun argumen baris perintah (`--password` tidak pernah digunakan). Saat memanggil `mysqldump.exe` atau `mysql.exe`, skrip membuat file `--defaults-extra-file` sementara di `%TEMP%` dan langsung menghapusnya pada blok `finally`.

Untuk menyimpan kredensial MariaDB secara terenkripsi per-akun Windows (DPAPI):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup-db.ps1 -InitCredential
```

Jika `storage/backups/.db-cred.xml` belum dibuat, skrip membaca `database.default.*` dari `.env` di memori tanpa memodifikasi `.env`.

---

## 3. Cara Menjalankan Backup Manual

```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup-db.ps1
```

Parameter opsional:
- `-RetentionDays 14` (default `14` hari).
- `-Database vrms` (default mengikuti `.env`).
- `-BackupDir "D:\Backups\VRMS"` (bila ingin menyimpan ke lokasi lain di luar project).

Perilaku saat eksekusi:
- Memeriksa exit code `mysqldump.exe` dan memastikan file `.sql` tidak kosong (> 0 byte).
- Jika backup gagal, file parsial dihapus, kegagalan dicatat ke `backup.log`, dan **backup lama tidak dihapus**.

---

## 4. Kebijakan Retensi Backup

- Masa retensi default: **14 hari**.
- Retensi hanya dijalankan **setelah backup terbaru berhasil**.
- File backup **terbaru selalu dipertahankan**, meskipun masa retensi disetel `0`.
- File yang belum melewati batas `-RetentionDays` tidak akan dihapus.
- **Cara mengubah masa retensi**: ubah nilai `-RetentionDays` saat menjalankan `backup-db.ps1` atau saat mendaftarkan Task Scheduler (mis. `-RetentionDays 30`).

---

## 5. Cara Memeriksa Log

Periksa `storage/backups/backup.log` dengan PowerShell:

```powershell
Get-Content storage\backups\backup.log -Tail 30
```

Setiap baris mencatat timestamp, level (`[OK]`, `[ERROR]`, `[RETENTION]`, `[RESTORE]`, `[INFO]`), nama file, ukuran file, dan durasi/status eksekusi.

---

## 6. Cara Menjalankan Restore Database

Gunakan `scripts/restore-db.ps1`. Skrip mewajibkan `-BackupFile` dan menampilkan konfirmasi eksplisit sebelum eksekusi.

### A. Pengujian Restore ke Database Terpisah (Aman)
1. Siapkan database pengujian terpisah (misalnya `vrms_restore_test`), **jangan** memakai `vrms`.
2. Jalankan:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\restore-db.ps1 -BackupFile "storage\backups\vrms-YYYYMMDD-HHmmss.sql" -TargetDatabase "vrms_restore_test"
   ```
3. Ketik `YA` saat diminta konfirmasi.
4. Verifikasi jumlah tabel dan baris pada database pengujian tersebut.

### B. Prosedur Pemulihan Saat Database Utama (`vrms`) Mengalami Kerusakan
1. Hentikan sementara akses web/aplikasi VRMS agar tidak ada transaksi baru selama pemulihan.
2. Buat backup kondisi terkini (bila MariaDB masih bisa diakses) atau amankan file data MariaDB terlebih dahulu.
3. Jalankan skrip restore:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\restore-db.ps1 -BackupFile "storage\backups\vrms-YYYYMMDD-HHmmss.sql" -TargetDatabase "vrms"
   ```
4. Periksa detail file dan ukuran yang ditampilkan, lalu ketik persis **`RESTORE vrms`** saat diminta konfirmasi.
5. Periksa `storage/backups/backup.log` untuk memastikan status `[RESTORE] ... berhasil`, lalu verifikasi data penelitian melalui VRMS sebelum membuka akses kembali.

---

## 7. Penjadwalan Otomatis (Windows Task Scheduler)

Target jadwal: **setiap hari pukul 23:00**, berjalan meskipun pengguna tidak sedang membuka aplikasi VRMS.

Untuk mendaftarkan task `VRMS-Daily-DB-Backup`, buka **PowerShell sebagai Administrator** lalu jalankan:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\register-backup-task.ps1 -Time "23:00" -RetentionDays 14
```

Catatan penting:
- Pendaftaran task dengan `LogonType S4U` (agar berjalan tanpa sesi login interaktif) memerlukan hak **Administrator**.
- Jika menggunakan DPAPI (`storage/backups/.db-cred.xml`), pastikan `-InitCredential` dijalankan oleh akun Windows yang sama dengan akun pelaksana Task Scheduler.
- Setelah terdaftar, uji satu kali dari Task Scheduler (`Run`) dan periksa `storage/backups/backup.log`.
