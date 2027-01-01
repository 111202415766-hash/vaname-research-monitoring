# Panduan Deployment Produksi VRMS (CodeIgniter 4.7.7)

Dokumen ini berisi panduan konfigurasi dan keamanan untuk men-deploy **Vaname Research Monitoring System (VRMS)** ke server produksi tanpa mengubah konfigurasi lokal.

---

## 1. Persyaratan Server
- **OS**: Linux (Ubuntu/Debian/RHEL) atau Windows Server.
- **Web Server**: Nginx atau Apache 2.4+ dengan HTTPS (TLS 1.2/1.3).
- **Database**: MariaDB 10.4+ atau MySQL 8.0+.
- **PHP**: PHP 8.2 atau lebih baru.

---

## 2. Persiapan PHP dan Ekstensi
Pastikan ekstensi PHP berikut aktif:
- `intl`
- `mbstring`
- `mysqli`
- `json`
- `xml`
- `zlib` (digunakan oleh `ResearchReportXlsx` untuk arsip `.xlsx`)
- `iconv` (digunakan oleh `ResearchReportPdf` untuk konversi teks PDF)
- `openssl`

Pengaturan `php.ini` produksi yang disarankan:
```ini
display_errors = Off
display_startup_errors = Off
log_errors = On
expose_php = Off
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
```

---

## 3. Instalasi Dependency
Di direktori root project pada server produksi:
```bash
composer install --no-dev --optimize-autoloader
```

---

## 4. Konfigurasi Environment
1. Salin [`.env.production.example`](../.env.production.example) menjadi `.env` di server produksi.
2. Pastikan nilai berikut terisi sesuai server nyata:
   - `CI_ENVIRONMENT = production` (otomatis menonaktifkan Debug Toolbar, menyembunyikan stack trace, dan menurunkan log threshold ke `4`).
   - `app.baseURL = 'https://<DOMAIN_PRODUKSI>/'`
   - `app.forceGlobalSecureRequests = true`
   - `cookie.secure = true`, `cookie.httponly = true`, `cookie.samesite = 'Lax'`
   - Kredensial database produksi (bukan `root`).
3. Batasi izin file `.env` agar hanya dapat dibaca oleh user proses web server (`chmod 640 .env` di Linux atau NTFS ACL terbatas di Windows).

---

## 5. Pembuatan Database dan User Produksi
Buat database dan akun MariaDB khusus dengan hak minimum (hanya DML/DDL yang dibutuhkan aplikasi, tanpa `SUPER`/`GRANT OPTION`):

```sql
CREATE DATABASE vrms_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'vrms_app_user'@'localhost' IDENTIFIED BY '<PASSWORD_KUAT>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON vrms_prod.* TO 'vrms_app_user'@'localhost';
FLUSH PRIVILEGES;
```
> Setelah migrasi selesai, hak `CREATE, ALTER, INDEX, REFERENCES` dapat dicabut dari `vrms_app_user` jika tidak menjalankan migrasi otomatis dari aplikasi.

---

## 6. Migrasi Database
Jalankan migrasi dan seeder awal:
```bash
php spark migrate
php spark db:seed InitialSeeder
```
Setelah user awal terbentuk, kosongkan `VRMS_ADMIN_PASSWORD` di `.env` produksi atau ganti password melalui prosedur manajemen akun.

---

## 7. Konfigurasi Web Server & Document Root
Arahkan **Document Root** web server langsung ke folder **`public/`** (bukan root project), sehingga `.env`, `app/`, `vendor/`, `writable/`, `scripts/`, dan `storage/` berada di luar web root.

### Contoh Nginx
```nginx
server {
    listen 443 ssl http2;
    server_name <DOMAIN_PRODUKSI>;
    root /var/www/vrms/public;
    index index.php index.html;

    ssl_certificate     /etc/letsencrypt/live/<DOMAIN_PRODUKSI>/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/<DOMAIN_PRODUKSI>/privkey.pem;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~ /\. {
        deny all;
    }
}
```

### Contoh Apache VirtualHost
```apache
<VirtualHost *:443>
    ServerName <DOMAIN_PRODUKSI>
    DocumentRoot "D:/Projects/vaname-research-monitoring/public"

    <Directory "D:/Projects/vaname-research-monitoring/public">
        AllowOverride All
        Require all granted
    </Directory>

    SSLEngine on
    SSLCertificateFile "<PATH_CERT>"
    SSLCertificateKeyFile "<PATH_KEY>"
</VirtualHost>
```

---

## 8. Aktivasi HTTPS
- Pasang sertifikat TLS (misalnya Let's Encrypt atau sertifikat internal institusi).
- Tambahkan redirect HTTP (port 80) ke HTTPS (port 443) di web server.
- Aktifkan `app.forceGlobalSecureRequests = true` dan `cookie.secure = true` di `.env` produksi.

---

## 9. Permission Folder
- Hanya folder `writable/` (cache, logs, session, uploads) dan `storage/backups/` yang memerlukan izin tulis oleh proses aplikasi/skrip backup.
- `app/`, `public/`, `vendor/`, dan `.env` sebaiknya bersifat read-only bagi user proses web server.
- Di Windows, batasi NTFS ACL pada `storage/backups/` dan `storage/backups/.db-cred.xml` hanya untuk akun pelaksana backup dan Administrator.

---

## 10. Backup dan Restore
- Gunakan mekanisme yang sudah didokumentasikan di [`DATABASE_BACKUP_RESTORE.md`](DATABASE_BACKUP_RESTORE.md).
- Pastikan folder `storage/backups/` berada di luar `public/`.
- Pada server produksi Windows, jika backup harus berjalan saat pengguna tidak login, gunakan `LogonType Password` atau akun backup MariaDB terpisah dengan file opsi ber-ACL ketat (karena `LogonType S4U` tidak dapat mendekripsi kredensial DPAPI user).

---

## 11. Checklist Keamanan Sebelum Aplikasi Dipublikasikan
- [ ] `CI_ENVIRONMENT = production` aktif di `.env` produksi.
- [ ] `display_errors = Off` di `php.ini` dan Debug Toolbar tidak muncul.
- [ ] `app.baseURL` mengarah ke URL `https://` produksi.
- [ ] `cookie.secure = true`, `cookie.httponly = true`, `cookie.samesite = 'Lax'`.
- [ ] `forceGlobalSecureRequests = true`.
- [ ] Filter `secureheaders` dan `csrf` aktif di `app/Config/Filters.php`.
- [ ] Akun database produksi bukan `root` dan memiliki hak minimum.
- [ ] Document root web server mengarah ke `public/`.
- [ ] Akses HTTP ke `/.env`, `/vendor/`, `/writable/`, `/storage/` mengembalikan 404/403.
- [ ] Identitas penelitian sudah diisi melalui menu **Pengaturan Penelitian**.
- [ ] Backup otomatis dan uji restore ke database terpisah sudah terverifikasi di server target.

---

## 12. Prosedur Pembaruan Aplikasi dan Rollback
1. **Sebelum pembaruan**: jalankan backup database (`scripts/backup-db.ps1`) dan catat commit/versi rilis sebelumnya.
2. **Pembaruan**: tarik kode rilis baru, jalankan `composer install --no-dev --optimize-autoloader`, dan jalankan `php spark migrate` bila ada migrasi baru.
3. **Verifikasi**: uji login, `/dashboard`, `/observations`, `/feed`, `/analytics`, dan `/reports` (PDF & XLSX).
4. **Rollback jika gagal**: kembalikan kode ke rilis sebelumnya dan pulihkan database menggunakan `scripts/restore-db.ps1` hanya jika migrasi skema menyebabkan ketidakcocokan data.
