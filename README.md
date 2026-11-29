# SIPPSES

Sistem Informasi Peneringkatan dan Penetapan Siswa Eligible SNBP.

Arsitektur **terpisah per teknologi**: halaman HTML murni di `public/`, API JSON
PHP di `public/api/` + `app/`, perhitungan Python di `python/`, dan database
MySQL/MariaDB di `database/`.

## Panduan instalasi

- **Fedora/RHEL:** `install_deps.sh` → `scripts/setup_db.sh --demo` → `scripts/deploy.sh`.
- **Windows + XAMPP:** klik 2x `setup-xampp.bat` (setup otomatis, idempoten)
  atau ikuti [PANDUAN_XAMPP.md](PANDUAN_XAMPP.md) untuk langkah manual.

## Stack

| Lapisan | Teknologi | Lokasi |
|---------|-----------|--------|
| Web server | Apache httpd 2.4 | sistem |
| Application server | PHP 8.5 + PHP-FPM | `app/`, `public/api/` |
| Frontend | HTML5, CSS3, JavaScript (Bootstrap lokal) | `public/*.html`, `public/assets/` |
| Calculation engine | Python 3 | `python/calculate_eligibility.py` |
| Database | MariaDB/MySQL | `database/init.sql` |
| Deployment | Apache vhost + rsync | `deploy/`, `scripts/` |

## Struktur direktori

```
SIPPSES/
├── public/                 # DocumentRoot Apache (hanya file publik)
│   ├── index.html          # redirect ke /login
│   ├── login.html          # HTML murni, tanpa PHP
│   ├── dashboard.html
│   ├── input.html
│   ├── ranking.html
│   ├── asal-sekolah.html   # kelola asal sekolah siswa
│   ├── assets/css/app-shell.css + js/app-shell.js  # panel navigasi bersama
│   ├── .htaccess           # clean URL + front controller /api
│   ├── api/index.php       # router API JSON (tanpa HTML)
│   └── assets/             # CSS/JS/font lokal
├── app/                    # backend PHP (tanpa HTML)
│   ├── bootstrap.php       # autoloader + session
│   ├── config/config.php   # konfigurasi DB & Python
│   ├── core/               # Database, Auth, Response
│   ├── controllers/        # Auth, Student, Criteria, Calculate, Dashboard
│   ├── models/             # User, Student, Criteria
│   └── services/           # EligibilityService (memanggil Python)
├── python/
│   └── calculate_eligibility.py
├── database/
│   ├── init.sql
│   └── migrations/         # migrasi idempoten (asal_sekolah)
├── scripts/
│   ├── seed.php            # seed admin/guru/kriteria (+ --demo)
│   ├── setup_db.sh         # buat DB, user, skema, seed
│   └── deploy.sh           # rsync + konfigurasi Apache/SELinux
├── deploy/apache/
│   └── sippses.conf
├── legacy/                 # implementasi lama SQLite/Python server (referensi)
├── PRD.md
├── Design.md
└── architektur.md
```

## Instalasi

```bash
# 1. Pasang Apache, PHP-FPM, MariaDB, Python (perlu sudo)
./install_deps.sh

# 2. Buat database + seed (tambahkan --demo untuk data contoh)
./scripts/setup_db.sh --demo

# 3. Deploy ke /var/www/sippses dan restart Apache
./scripts/deploy.sh
```

Buka <http://localhost/>.

### Kredensial demo

| Username | Password | Role |
|----------|----------|------|
| `admin` | `admin123` | admin |
| `guru` | `guru123` | guru |

Panel navigasi (Dashboard · Input Data Siswa · Input Asal Sekolah · Ranking & Hasil)
muncul di semua halaman setelah login. Data siswa wajib memiliki NISN 10–16 digit,
nama, **asal sekolah**, dan nilai angka 0–100.

## Endpoint API

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| GET | `/api/auth/status` | Cek sesi login |
| POST | `/api/auth/login` | Login (JSON `username`, `password`) |
| POST | `/api/auth/logout` | Logout |
| GET | `/api/students` | List siswa (`page`, `limit`, `search`, `filter`) |
| POST | `/api/students` | Tambah siswa (butuh login) |
| GET | `/api/students/{id}` | Detail siswa |
| PUT | `/api/students/{id}` | Edit siswa + hitung ulang skor & log |
| DELETE | `/api/students/{id}` | Hapus siswa (log ikut terhapus) |
| GET | `/api/criteria` | Bobot kriteria |
| POST | `/api/criteria` | Update bobot (admin, total harus 1.00) |
| POST | `/api/calculate` | Hitung skor via Python |
| GET | `/api/dashboard` | Statistik + top ranking + kriteria |

## Perhitungan

`app/services/EligibilityService.php` memanggil
`python3 python/calculate_eligibility.py` lewat `proc_open` (tanpa shell),
mengirim JSON via stdin, dan membaca JSON dari stdout. Bobot diambil dari tabel
`criteria`, sehingga perubahan bobot langsung berlaku.

Rumus: `total = nilai_ujian × bobot_ujian + nilai_raport × bobot_raport`,
ambang layak `>= 70`.

## Catatan

- Frontend tidak memakai CDN; Bootstrap & ikon sudah di-vendor di `public/assets/`.
- `legacy/` hanya referensi implementasi lama (SQLite + Python server), tidak dipakai.
- SELinux: `scripts/deploy.sh` memasang context `httpd_sys_content_t` dan
  mengaktifkan `httpd_can_network_connect_db`.
