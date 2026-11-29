# SIPPSES

Sistem Informasi Peneringkatan dan Penetapan Siswa Eligible SNBP.

Arsitektur **terpisah per teknologi**: halaman HTML murni di `public/`, API JSON
PHP di `public/api/` + `app/`, perhitungan Python di `python/`, dan database
MySQL/MariaDB di `database/`. Tanpa Composer/framework — sengaja dibuat CRUD
PHP standar agar mudah dipelajari dan di-deploy.

## Panduan instalasi

- **Fedora/RHEL:** `install_deps.sh` → `scripts/setup_db.sh` → `scripts/deploy.sh`.
  Tambahkan `--demo` pada `setup_db.sh` hanya jika ingin 11 data siswa contoh.
- **Windows + XAMPP:** klik 2x `setup-xampp.bat` (setup otomatis, idempoten)
  atau ikuti [PANDUAN_XAMPP.md](PANDUAN_XAMPP.md) untuk langkah manual.
  Tambahkan `-Demo` hanya jika ingin data contoh.

Kredensial awal dibuat saat seed pertama kali. Ganti sebelum dipakai bersama
dengan mengubah `ADMIN_PASSWORD` / `GURU_PASSWORD` di `.env` atau memberi argumen
pada setup Windows. Kredensial **tidak ditampilkan** di halaman login.

## Stack

| Lapisan | Teknologi | Lokasi |
|---------|-----------|--------|
| Web server | Apache httpd 2.4 | sistem / XAMPP |
| Application server | PHP 8.0+ (PHP-FPM di Fedora) | `app/`, `public/api/` |
| Frontend | HTML5, CSS3, JavaScript (Bootstrap lokal) | `public/*.html`, `public/assets/` |
| Calculation engine | Python 3.8+ | `python/calculate_eligibility.py` |
| Database | MariaDB/MySQL | `database/init.sql` |
| Deployment | Apache vhost + rsync | `deploy/`, `scripts/` |

## Struktur direktori

```
SIPPSES/
├── public/                 # DocumentRoot Apache (hanya file publik)
│   ├── index.html          # redirect ke /login
│   ├── login.html          # HTML murni, tanpa petunjuk kredensial
│   ├── dashboard.html      # statistik + kartu Bobot Penilaian (admin)
│   ├── input.html          # tambah siswa + pratinjau skor
│   ├── ranking.html        # ranking, filter, edit/hapus, export CSV
│   ├── asal-sekolah.html   # kelola asal sekolah siswa
│   ├── riwayat.html        # jejak aktivitas (admin & guru)
│   ├── .htaccess           # clean URL + front controller /api
│   ├── api/index.php       # router API JSON (tanpa HTML, CSRF, error handling)
│   └── assets/             # CSS/JS/font lokal (app.js = API client bersama)
├── app/
│   ├── bootstrap.php       # autoloader, .env, pengaturan cookie session
│   ├── config/config.php   # konfigurasi DB & Python (dari environment)
│   ├── core/               # Database, Auth, Response
│   ├── controllers/        # Auth, Student, Criteria, Calculate, Dashboard, Audit
│   ├── models/             # User, Student, Criteria, AuditLog
│   └── services/           # EligibilityService (memanggil Python)
├── python/
│   └── calculate_eligibility.py
├── database/
│   ├── init.sql            # skema lengkap + index + audit_logs
│   └── migrations/         # 001 asal_sekolah, 002 audit_logs (idempoten)
├── scripts/
│   ├── seed.php            # akun + kriteria (+ data demo jika --demo)
│   ├── setup_db.sh         # buat DB, user, skema, migrasi, .env, seed
│   ├── deploy.sh           # cek sintaks + rsync izin ketat + Apache/SELinux
│   ├── backup.sh           # dump .sql.gz ke backups/
│   ├── restore.sh          # pulihkan dari .sql/.sql.gz
│   └── smoke_test.sh       # uji alur API lewat HTTP
├── deploy/apache/
│   └── sippses.conf
├── legacy/                 # implementasi lama SQLite/Python server (referensi)
├── PRD.md, Design.md, architektur.md
└── PANDUAN_XAMPP.md
```

## Instalasi Fedora/RHEL

```bash
# 1. Pasang Apache, PHP-FPM, MariaDB, Python (perlu sudo)
./install_deps.sh

# 2. Buat database + user + skema + .env + seed
./scripts/setup_db.sh          # tambahkan --demo untuk data contoh

# 3. Deploy ke /var/www/sippses, restart Apache/PHP-FPM
./scripts/deploy.sh

# 4. Uji alur utama (opsional, tapi disarankan)
bash scripts/smoke_test.sh
```

Buka <http://localhost/>.

### Konfigurasi `.env`

`setup_db.sh` membuat `.env` dari `.env.example`. File ini **tidak ikut
di-commit** dan ikut di-deploy dengan izin `640 root:apache`. Nilai yang bisa
diubah:

| Variable | Default | Fungsi |
|----------|---------|--------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `127.0.0.1`, `3306`, `sippses`, `sippses`, `sippses` | Koneksi database |
| `PYTHON_BIN` | `python3` | Path ke Python 3.8+ (pakai path lengkap di Windows) |
| `ELIGIBILITY_THRESHOLD` | `70` | Ambang status layak |
| `ALLOWED_ORIGIN` | kosong | Origin CORS; kosong = same-origin saja |
| `ADMIN_PASSWORD`, `GURU_PASSWORD` | `admin123`, `guru123` | Password saat seed pertama |

## Hak akses

| Aksi | admin | guru |
|------|:----:|:----:|
| Melihat dashboard & ranking | ✓ | ✓ |
| Menambah & mengedit siswa | ✓ | ✓ |
| Menghapus siswa | ✓ | — |
| Mengubah bobot kriteria | ✓ | — |
| Melihat riwayat aktivitas | ✓ | ✓ |

Tombol aksi yang tidak diizinkan disembunyikan di UI dan **tetap ditolak server**
(HTTP 403). Panel navigasi (Dashboard · Input Data Siswa · Input Asal Sekolah ·
Ranking & Hasil · Riwayat Aktivitas) muncul di semua halaman setelah login.
Data siswa wajib memiliki NISN 10–16 digit, nama, **asal sekolah**, dan nilai
angka 0–100.

## Keamanan

- Setiap request `POST`/`PUT`/`DELETE` wajib membawa `X-CSRF-Token` dari
  `GET /api/auth/status`. Frontend mengambilnya sekali lewat `app.js`.
- Login dibatasi 5 percobaan gagal → kunci 60 detik per sesi.
- Cookie session: `HttpOnly`, `SameSite=Lax`, `secure` otomatis saat HTTPS,
  dan ID sesi di-regenerate saat login.
- Error 500 hanya menampilkan pesan umum + `request_id`; detail masuk log server.
- CORS tidak terbuka untuk sembarang origin kecuali `ALLOWED_ORIGIN` di-set.

## Endpoint API

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| GET | `/api/auth/status` | Sesi + CSRF token + daftar izin |
| POST | `/api/auth/login` | Login (butuh CSRF; JSON `username`, `password`) |
| POST | `/api/auth/logout` | Logout (butuh CSRF) |
| GET | `/api/students` | List: `page`, `limit`, `search`, `filter`, `school` |
| POST | `/api/students` | Tambah siswa (izin `create`) |
| GET | `/api/students/{id}` | Detail siswa |
| GET | `/api/students/{id}/logs` | Riwayat perhitungan siswa |
| PUT | `/api/students/{id}` | Edit + hitung ulang skor & log (izin `update`) |
| DELETE | `/api/students/{id}` | Hapus siswa + log (izin `delete`) |
| GET | `/api/criteria` | Bobot kriteria + ambang layak |
| POST | `/api/criteria` | Update seluruh bobot (admin, total harus 1.00) |
| POST | `/api/calculate` | Hitung skor via Python |
| GET | `/api/dashboard` | Statistik + top ranking + kriteria |
| GET | `/api/audit` | Log aktivitas: `page`, `limit`, `action`, `search` |

## Perhitungan

`app/services/EligibilityService.php` memanggil
`python3 python/calculate_eligibility.py` lewat `proc_open` (tanpa shell),
mengirim JSON via stdin, dan membaca JSON dari stdout. Bobot diambil dari tabel
`criteria`, sehingga perubahan bobot langsung berlaku.

Rumus: `total = nilai_ujian × bobot_ujian + nilai_raport × bobot_raport`,
ambang layak `>= ELIGIBILITY_THRESHOLD` (default 70).

## Backup & restore

```bash
# Backup (hasil: backups/sippses_YYYYMMDD_HHMMSS.sql.gz)
bash scripts/backup.sh

# Pulihkan (akan menimpa data saat ini)
bash scripts/restore.sh backups/sippses_YYYYMMDD_HHMMSS.sql.gz
```

Simpan file backup di luar server. Di XAMPP, backup bisa juga dilakukan lewat
phpMyAdmin → Export, restore lewat tab Import.

## Catatan

- Frontend tidak memakai CDN; Bootstrap & ikon sudah di-vendor di `public/assets/`.
- `legacy/` hanya referensi implementasi lama (SQLite + Python server), tidak dipakai.
- SELinux: `scripts/deploy.sh` memasang context `httpd_sys_content_t` dan
  mengaktifkan `httpd_can_network_connect_db`.
- Riwayat perhitungan tiap siswa tersimpan di `calculation_logs`; aktivitas
  pengguna (login, CRUD, ubah bobot) tersimpan di `audit_logs`.
