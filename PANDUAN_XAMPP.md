# Menjalankan SIPPSES di Windows dengan XAMPP

Panduan ini untuk menjalankan aplikasi yang sama seperti di server Fedora, tetapi
memakai **XAMPP for Windows**. Seluruh aplikasi tetap berada di satu folder; yang
perlu disesuaikan hanya DocumentRoot Apache, koneksi DB, dan path Python.

## Cara cepat (otomatis)

1. Install **XAMPP** dan **Python 3** (lihat bagian 1 di bawah).
2. Jalankan XAMPP Control Panel **sekali** dan klik **Start** pada **Apache**
   dan **MySQL** (untuk mendaftarkan service Windows).
3. Klik 2x file **`setup-xampp.bat`** di folder project, lalu setujui UAC.
4. Buka `http://localhost/` dan login dengan password yang Anda berikan
   (default: `admin / admin123` dan `guru / guru123`).

Skrip ini **aman dijalankan ulang** (idempoten): tidak menduplikasi vhost, tidak
menghapus data, dan hanya mengubah konfigurasi yang memang belum sesuai.
Data siswa contoh **hanya dimuat jika diminta** dengan `-Demo`.

```powershell
.\setup-xampp.ps1 -XamppPath 'D:\xampp' -Port 8080
.\setup-xampp.ps1 -DbRootPassword 'password-root-xampp'   # jika root MySQL bukan kosong
.\setup-xampp.ps1 -Demo -AdminPassword 'rahasia123' -GuruPassword 'gururelah' -NoPause
```

Gunakan `-AdminPassword` / `-GuruPassword` saat seed pertama agar password
bawaan tidak dipakai. Jika akun sudah ada, ubah password lewat phpMyAdmin
(tabel `users`, kolom `password` memakai `password_hash` bcrypt).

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

### 4.2 File `.env` (jangan edit `config.php`)

Setup otomatis menulis `.env` di folder project. Untuk instalasi manual, salin
`.env.example` menjadi `.env` lalu isi:

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=sippses
DB_USER=sippses
DB_PASS=sippses
PYTHON_BIN=C:/Python312/python.exe
ELIGIBILITY_THRESHOLD=70
ALLOWED_ORIGIN=
ADMIN_PASSWORD=admin123
GURU_PASSWORD=guru123
```

Ganti `C:/Python312/python.exe` dengan lokasi `python.exe` Anda (cek:
`where python`). Pakai tanda `/` pada path Windows. Jika Apache dijalankan
sebagai service, PATH user belum tentu terbaca — **wajib path lengkap**.

`app\config\config.php` membaca nilai dari `.env`, jadi file tersebut tidak
perlu disentuh (dan tidak akan ditimpa setup). `.env` tidak ikut di-commit.

## 5. Menyiapkan database

1. Di **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL**.
2. Buka `http://localhost/phpmyadmin`.
3. Import `C:\xampp\htdocs\sippses\database\init.sql`
   (tab **Import** → pilih file → **Go**). Ini membuat database `sippses`
   beserta tabel `users`, `criteria`, `students`, `calculation_logs`,
   dan `audit_logs`.
4. Masih di phpMyAdmin, tab **SQL**, jalankan:

```sql
CREATE USER IF NOT EXISTS 'sippses'@'localhost' IDENTIFIED BY 'sippses';
CREATE USER IF NOT EXISTS 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'localhost';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'127.0.0.1';
FLUSH PRIVILEGES;
```

5. **Instalasi baru:** tidak perlu menjalankan migrasi, karena `init.sql`
   sudah memuat kolom `asal_sekolah` dan tabel `audit_logs`. (Kalau memakai DB
   lama, import `database\migrations\001_add_asal_sekolah.sql` dan
   `002_add_audit_logs.sql`.)
6. Seed akun dan kriteria lewat Command Prompt (data contoh **opsional**):

```powershell
cd C:\xampp\htdocs\sippses
C:\xampp\php\php.exe scripts\seed.php
# tambahkan --demo hanya jika ingin 11 siswa contoh:
C:\xampp\php\php.exe scripts\seed.php --demo
```

Password akun dibaca dari `.env` (`ADMIN_PASSWORD`, `GURU_PASSWORD`).
Output yang diharapkan:

```
Seed users: admin, guru (ganti password setelah login pertama)
Seed criteria: Nilai Ujian 0.60, Nilai Raport 0.40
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
| `admin` | nilai `ADMIN_PASSWORD` di `.env` (default `admin123`) | admin |
| `guru` | nilai `GURU_PASSWORD` di `.env` (default `guru123`) | guru |

Setelah login, panel navigasi (**Dashboard · Input Data Siswa · Input Asal
Sekolah · Ranking & Hasil · Riwayat Aktivitas**) tampil di semua halaman.
Guru tidak bisa menghapus data atau mengubah bobot; tombolnya disembunyikan
dan server tetap menolak (403). Setiap perubahan mengirim token CSRF otomatis
dari `app.js`, jadi tidak perlu diisi manual.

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
6. **Riwayat Aktivitas** — mencatat login, tambah/edit/hapus siswa, dan ubah
   bobot. Klik **Detail** pada Ranking untuk melihat riwayat perhitungan siswa.

Jika tampilan terasa lama, tekan **Ctrl+F5** (hard refresh).

## 8. Mengatasi masalah

| Gejala | Penyebab & solusi |
|--------|-------------------|
| `http://localhost/` 404 | DocumentRoot vhost belum benar / Apache belum di-restart. Cek vhost lalu restart Apache. |
| `/api/students` 404, halaman HTML tampil | `AllowOverride All` belum aktif atau `mod_rewrite` masih dikomentari. Aktifkan keduanya, restart Apache. |
| `SQLSTATE[HY000] [1045] Access denied for user 'sippses'@'localhost'` | User DB belum dibuat atau passwordnya beda. Jalankan ulang `setup-xampp.bat`: skrip membuat user bila belum ada dan **mereset password otomatis hanya bila verifikasi gagal**. Bisa juga dipaksa dengan `-ResetDbPassword`, atau jalankan manual SQL di bawah. |
| Error koneksi database lain | Pastikan MySQL jalan, database `sippses` ada, dan `DB_*` di `.env` sesuai. |
| “Gagal menjalankan Python calculation engine” / skor tidak muncul | `PYTHON_BIN` salah. Cek `where python`, isi path lengkap di `.env`, restart Apache. Cek juga `python --version` (min. 3.8). |
| `Token keamanan tidak valid. Muat ulang halaman…` | Token CSRF sesi lama. Tekan F5 lalu ulangi aksi; pastikan `GET /api/auth/status` tidak diblokir. |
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
