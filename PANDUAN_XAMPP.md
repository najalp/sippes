# Menjalankan SIPPSES di Windows dengan XAMPP

Panduan ini untuk menjalankan aplikasi yang sama seperti di server Fedora, tetapi
memakai **XAMPP for Windows**. Seluruh aplikasi tetap berada di satu folder; yang
perlu disesuaikan hanya DocumentRoot Apache, koneksi DB, dan path Python.

## Cara cepat (otomatis)

1. Install **XAMPP** dan **Python 3** (lihat bagian 1 di bawah).
2. Jalankan XAMPP Control Panel **sekali** dan klik **Start** pada **Apache**
   dan **MySQL** (untuk mendaftarkan service Windows).
3. Klik 2x file **`setup-xampp.bat`** di folder project, lalu setujui UAC.
4. Buka `http://localhost/` dan login `admin / admin123`.

Skrip ini **aman dijalankan ulang** (idempoten): tidak menduplikasi vhost, tidak
menghapus data, dan hanya mengubah konfigurasi yang memang belum sesuai.
Kalau XAMPP tidak terpasang di `C:\xampp` atau port 80 dipakai aplikasi lain:

```powershell
.\setup-xampp.ps1 -XamppPath 'D:\xampp' -Port 8080
.\setup-xampp.ps1 -DbRootPassword 'password-root-xampp'   # jika root MySQL bukan kosong
```

Bagian **1–7 di bawah** adalah penjelasan manual sebagai referensi; tidak perlu
dikerjakan jika skrip di atas sudah berhasil.

## 1. Yang perlu diinstall

| Kebutuhan | Keterangan |
|-----------|------------|
| XAMPP for Windows | Versi dengan **PHP 8.1 atau lebih baru** (mis. XAMPP 8.2/8.3). Jangan pakai XAMPP 7.x — kode memakai tipe `mixed` (PHP 8.0+). Unduh di apachefriends.org. |
| Python 3 | XAMPP **tidak** menyertakan Python. Install dari python.org, centang **“Add python.exe to PATH”**. |
| Git for Windows | Opsional, kalau mau `git clone`. Boleh juga download ZIP dari GitHub. |

Cek setelah install (Command Prompt / PowerShell):

```powershell
C:\xampp\php\php.exe -v
python --version
```

## 2. Letakkan project

Clone atau ekstrak menjadi `C:\xampp\htdocs\sippses`:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/najalp/sippes.git sippses
```

Struktur yang penting:

```
C:\xampp\htdocs\sippses\
├── public\      <- DocumentRoot Apache (HTML + api\index.php + .htaccess)
├── app\         <- logika PHP (bootstrap, config, controller, model, service)
├── python\      <- calculate_eligibility.py
├── database\    <- init.sql + migrations\
└── scripts\     <- seed.php
```

> Jangan memindahkan isi `public\` ke `htdocs\` root tanpa `app\` dan `python\`,
> karena API memanggil `..\app\bootstrap.php` dan Python engine relatif terhadap
> folder project.

## 3. Konfigurasi Apache

### 3.1 Aktifkan modul

Buka `C:\xampp\apache\conf\httpd.conf`, pastikan baris ini **tidak** diawali `#`:

```
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule headers_module modules/mod_headers.so
Include conf/extra/httpd-vhosts.conf
```

`mod_rewrite` wajib agar `.htaccess` menerjemahkan `/api/students` ke
`/api/index.php`. `mod_headers` hanya untuk header `no-cache` (boleh dilewat).

### 3.2 Tambah VirtualHost

Buka `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, tambahkan:

```apache
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot "C:/xampp/htdocs/sippses/public"

    <Directory "C:/xampp/htdocs/sippses/public">
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch "\.html$">
        Header set Cache-Control "no-store, no-cache, must-revalidate"
    </FilesMatch>
</VirtualHost>
```

**`AllowOverride All` jangan diubah ke `None`** — kalau tidak, semua endpoint
`/api/...` akan 404.

Jika port 80 sudah dipakai aplikasi lain, ganti ke 8080:

- `httpd.conf`: `Listen 80` → `Listen 8080`
- vhost: `<VirtualHost *:8080>`
- akses: `http://localhost:8080/`

## 4. Konfigurasi PHP dan Python

### 4.1 Ekstensi PHP

Di `C:\xampp\php\php.ini`, pastikan aktif:

```
extension=pdo_mysql
extension=mbstring
```

Cek dengan:

```powershell
C:\xampp\php\php.exe -m | findstr /i "pdo_mysql mbstring"
```

### 4.2 `app\config\config.php`

Sesuaikan koneksi DB dan path Python:

```php
'db' => [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'sippses',
    'user' => 'sippses',
    'pass' => 'sippses',
],
'python' => [
    'bin' => 'C:/Python312/python.exe',
    'script' => dirname(__DIR__, 2) . '/python/calculate_eligibility.py',
],
```

Ganti `C:/Python312/python.exe` dengan lokasi `python.exe` Anda (cek:
`where python`). Pakai tanda `/` atau `\\` pada path Windows. Jika Apache
dijalankan sebagai service, PATH user belum tentu terbaca — sebaiknya pakai
**path lengkap**, bukan sekadar `python`.

Nilai default di `config.php` sebenarnya sudah cocok dengan panduan ini
(`127.0.0.1`, `sippses`/`sippses`, `python3`), jadi yang wajib diubah hanya
`python.bin` untuk Windows.

## 5. Menyiapkan database

1. Di **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL**.
2. Buka `http://localhost/phpmyadmin`.
3. Import `C:\xampp\htdocs\sippses\database\init.sql`
   (tab **Import** → pilih file → **Go**). Ini membuat database `sippses`
   beserta tabel `users`, `criteria`, `students`, `calculation_logs`.
4. Masih di phpMyAdmin, tab **SQL**, jalankan:

```sql
CREATE USER IF NOT EXISTS 'sippses'@'localhost' IDENTIFIED BY 'sippses';
CREATE USER IF NOT EXISTS 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'localhost';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'127.0.0.1';
FLUSH PRIVILEGES;
```

5. **Instalasi baru:** tidak perlu menjalankan migrasi, karena `init.sql`
   sudah memuat kolom `asal_sekolah`. (Kalau memakai DB lama, import
   `database\migrations\001_add_asal_sekolah.sql`.)
6. Seed akun dan data contoh lewat Command Prompt:

```powershell
cd C:\xampp\htdocs\sippses
C:\xampp\php\php.exe scripts\seed.php --demo
```

Output yang diharapkan:

```
Seed users: admin/admin123, guru/guru123
Seed criteria: Nilai Ujian 0.60, Nilai Raport 0.40
Seed demo students: 11 baris
Seed selesai.
```

## 6. Menjalankan aplikasi

Buka browser:

```
http://localhost/
```

Halaman utama langsung menampilkan login.

| Akun | Password | Role |
|------|----------|------|
| `admin` | `admin123` | admin |
| `guru` | `guru123` | guru |

Setelah login, panel navigasi (**Dashboard · Input Data Siswa · Input Asal
Sekolah · Ranking & Hasil**) tampil di semua halaman.

## 7. Uji cepat

1. **Input Data Siswa** — isi NISN 10–16 digit, nama, asal sekolah (min. 3
   karakter), nilai 0–100. Simpan → muncul pesan sukses, lalu diarahkan ke
   **Ranking** dan data terlihat di tabel.
2. Coba NISN 17 digit atau nilai `abc` → ditolak.
3. **Ranking** — tombol **Edit** mengubah nilai/skor/status; **Hapus**
   menghapus baris setelah konfirmasi.
4. **Input Asal Sekolah** — ubah sekolah lalu **Simpan** per baris atau
   **Simpan Semua**.
5. **Dashboard** — kartu **Bobot Penilaian** masih bisa diubah admin.

Jika tampilan terasa lama, tekan **Ctrl+F5** (hard refresh).

## 8. Mengatasi masalah

| Gejala | Penyebab & solusi |
|--------|-------------------|
| `http://localhost/` 404 | DocumentRoot vhost belum benar / Apache belum di-restart. Cek vhost lalu restart Apache. |
| `/api/students` 404, halaman HTML tampil | `AllowOverride All` belum aktif atau `mod_rewrite` masih dikomentari. Aktifkan keduanya, restart Apache. |
| `SQLSTATE[HY000] [1045] Access denied for user 'sippses'@'localhost'` | User DB belum dibuat atau passwordnya beda. Jalankan ulang `setup-xampp.bat` (skrip sekarang otomatis membuat **dan mereset** password user), atau jalankan manual SQL di bawah. |
| Error koneksi database lain | Pastikan MySQL jalan, database `sippses` ada, dan `config.php` sesuai. |
| “Gagal menjalankan Python calculation engine” / skor tidak muncul | `python.bin` salah. Cek `where python`, isi path lengkap di `config.php`, restart Apache. Cek juga `python --version` (min. 3.8). |
| `pdo_mysql` / `mbstring` tidak ada | Aktifkan di `php.ini`, restart Apache, cek `php.exe -m`. |
| Panel navigasi tidak muncul | `assets/js/app-shell.js` gagal dimuat — cek tab Network di DevTools, lalu hard refresh. |
| Data tidak muncul setelah simpan | Lihat pesan error/toast: NISN duplikat, asal sekolah < 3 karakter, atau nilai bukan angka 0–100. |
| Port 80 bentrok | Pakai port 8080 seperti langkah 3.2. |

SQL manual untuk memperbaiki user `sippses` (phpMyAdmin → tab **SQL**):

```sql
CREATE DATABASE IF NOT EXISTS sippses CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'sippses'@'localhost' IDENTIFIED BY 'sippses';
CREATE USER IF NOT EXISTS 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
ALTER USER 'sippses'@'localhost' IDENTIFIED BY 'sippses';
ALTER USER 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'localhost';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Log error Apache: `C:\xampp\apache\logs\error.log`.

## 9. Catatan

- Python engine hanya memakai modul standar (`json`, `sys`), jadi **tidak
  perlu `pip install`**.
- Perhitungan dipanggil PHP lewat `proc_open` (tanpa shell), sehingga aman
  dari injection.
- Semua file HTML murni tanpa PHP; komunikasi hanya lewat JSON API di
  `/api/*`.
