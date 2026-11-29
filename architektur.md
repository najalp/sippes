# Arsitektur Sistem SIPPSES

Dokumen ini menggambarkan arsitektur **implementasi aktual** setelah revisi:
setiap teknologi dipisahkan ke direktori dan tanggung jawabnya masing-masing.
Tidak ada lagi HTML yang ditulis di dalam file PHP.

---

## 1. Prinsip Arsitektur

1. **Separation of concerns** — frontend (HTML/CSS/JS), backend (PHP API),
   calculation engine (Python), dan database (MySQL) berada di direktori berbeda.
2. **API-first** — halaman HTML tidak menjalankan logika bisnis; semua data
   diambil dari endpoint JSON `/api/*`.
3. **Web root terbatas** — Apache hanya menyajikan `public/`; kode `app/`,
   `python/`, `database/`, dan `scripts/` tidak dapat diakses dari browser.
4. **Database relasional** — MySQL/MariaDB dengan prepared statement (PDO).
5. **Perhitungan terisolasi** — Python dipanggil tanpa shell, JSON via stdin/stdout.

---

## 2. Pemisahan Tech Stack

| Lapisan | Teknologi | Direktori | Tanggung jawab |
|---------|-----------|-----------|----------------|
| Presentasi | HTML5, CSS3, JavaScript | `public/*.html`, `public/assets/` | Tampilan, form, fetch API |
| Web server | Apache httpd | `deploy/apache/sippses.conf` | Static file, rewrite, virtual host |
| Aplikasi | PHP 8.5 + PHP-FPM | `public/api/`, `app/` | Routing API, validasi, auth, JSON |
| Komputasi | Python 3 | `python/` | Hitung skor & status eligible |
| Persistensi | MariaDB / MySQL | `database/init.sql` | Simpan user, siswa, kriteria, log |
| Operasional | Bash + rsync + SELinux | `scripts/`, `deploy/` | Setup DB, seed, deploy, service |

### Struktur direktori

```
SIPPSES/
├── public/                 # DocumentRoot (hanya aset publik)
│   ├── *.html              # frontend murni, tanpa sintaks PHP
│   ├── asal-sekolah.html   # input asal sekolah per siswa
│   ├── api/index.php       # router JSON (tanpa HTML)
│   ├── assets/             # Bootstrap, ikon, app-shell, auth-guard.js
│   └── .htaccess
├── app/                    # backend PHP
│   ├── bootstrap.php
│   ├── config/config.php
│   ├── core/               # Database.php, Auth.php, Response.php
│   ├── controllers/        # Auth, Student, Criteria, Calculate, Dashboard
│   ├── models/             # User, Student, Criteria
│   ├── services/           # EligibilityService.php
│   └── helpers/
├── python/calculate_eligibility.py
├── database/               # init.sql + migrations/ (asal_sekolah)
├── scripts/                # seed.php, setup_db.sh, deploy.sh
├── deploy/apache/sippses.conf
├── legacy/                 # implementasi lama (SQLite), tidak dipakai
└── README.md
```

---

## 3. Diagram Komponen

```mermaid
flowchart LR
    B[Browser<br/>HTML + JS] -->|HTTP| A[Apache httpd]
    A -->|static| P[public/*.html<br/>public/assets]
    A -->|/api/*| F[PHP-FPM<br/>public/api/index.php]
    F --> C[Controllers]
    C --> M[Models]
    M --> D[(MariaDB)]
    C --> S[EligibilityService]
    S -->|JSON stdin/stdout| PY[Python 3]
```

---

## 4. Alur Request

### 4.1. Halaman statis
1. Browser meminta `/dashboard`.
2. Apache `.htaccess` me-rewrite ke `dashboard.html`.
3. HTML memuat aset lokal dan memanggil `/api/auth/status`.
4. Jika belum login, `auth-guard.js` mengarahkan ke `/login`.

### 4.2. Login
1. `login.html` mengirim `POST /api/auth/login` (JSON).
2. Router `public/api/index.php` memanggil `AuthController::login`.
3. `Auth::attempt` memverifikasi password dengan `password_verify` (bcrypt).
4. Session PHP dibuat; response JSON berisi user & role.

### 4.3. Tambah siswa
1. `input.html` memvalidasi input di klien lalu `POST /api/students`:
   NISN 10–16 digit angka, nama 3–100 karakter, asal sekolah 3–150 karakter,
   dan nilai hanya angka 0–100 (maksimal dua desimal).
2. `StudentController::store` memvalidasi ulang hal yang sama di server.
3. Bobot aktif dibaca dari tabel `criteria`.
4. `EligibilityService` menjalankan Python via `proc_open` (tanpa shell).
5. `Student::createWithLog` menyimpan `students` + `calculation_logs`
   dalam satu transaksi MySQL.

### 4.4. Ranking
1. `ranking.html` memanggil `GET /api/students?page=&limit=&search=&filter=`.
2. `Student::paginate` menjalankan query `ORDER BY total_skor DESC`
   dengan pagination dan filter eligible.

### 4.5. Edit & hapus siswa
1. Tombol Edit/Hapus tersedia di tabel dan kartu ranking.
2. Edit memuat `GET /api/students/{id}`, menampilkan form + preview skor
   memakai bobot aktif, lalu mengirim `PUT /api/students/{id}`.
3. `StudentController::update` memvalidasi ulang (NISN unik kecuali dirinya
   sendiri), menghitung ulang via Python, lalu
   `Student::updateWithLog` menyimpan perubahan + log baru dalam transaksi.
4. Hapus memakai `DELETE /api/students/{id}` dengan konfirmasi modal;
   `calculation_logs` ikut terhapus melalui `ON DELETE CASCADE`.

### 4.6. Panel navigasi & asal sekolah
- `public/assets/js/app-shell.js` menyuntik header dan panel yang sama ke
  `dashboard`, `input`, `ranking`, dan `asal-sekolah`, sehingga panel tidak
  hilang saat berpindah halaman.
- Menu lama **Kelola Kriteria** diganti **Input Asal Sekolah**
  (`/asal-sekolah`). Halaman ini mengisi kolom `asal_sekolah` siswa lewat
  `PUT /api/students/{id}` (per baris atau sekaligus).
- Pengaturan bobot tetap tersedia sebagai kartu **Bobot Penilaian** di dashboard.

---

## 5. Skema Database (MySQL)

```sql
users(id, username UNIQUE, password, role ENUM('admin','guru'), created_at)
criteria(id, nama_kriteria, bobot DECIMAL(4,2), created_at)
students(id, nisn UNIQUE, nama, asal_sekolah, nilai_ujian, nilai_raport,
         total_skor, status_eligible, created_at)
calculation_logs(id, student_id FK, input_data JSON,
                 hasil_skor, hasil_status, created_at)
```

- `students` 1:N `calculation_logs` (`ON DELETE CASCADE`).
- Indeks `total_skor DESC` dan `status_eligible` untuk ranking/filter.
- Skema dibuat oleh `database/init.sql`; seed oleh `scripts/seed.php`.

---

## 6. Kontrak API

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| GET | `/api/auth/status` | — | Status sesi |
| POST | `/api/auth/login` | — | Login JSON |
| POST | `/api/auth/logout` | login | Hapus sesi |
| GET | `/api/students` | login | List + pagination + filter |
| POST | `/api/students` | login | Tambah siswa + hitung |
| GET | `/api/students/{id}` | login | Detail siswa |
| PUT | `/api/students/{id}` | login | Edit siswa + hitung ulang & log baru |
| DELETE | `/api/students/{id}` | login | Hapus siswa + log (CASCADE) |
| GET | `/api/criteria` | login | Bobot kriteria |
| POST | `/api/criteria` | admin | Update bobot (total 1.00) |
| POST | `/api/calculate` | login | Preview skor via Python |
| GET | `/api/dashboard` | login | Statistik ringkas |

Semua response berformat JSON `{ "success": bool, ... }`.

---

## 7. Perhitungan Python

`python/calculate_eligibility.py`:

- Input: JSON dari stdin (fallback `argv[1]`).
- Validasi nilai `0–100`.
- Rumus: `total = ujian × bobot_ujian + raport × bobot_raport`.
- Status: `total >= threshold` (default 70).
- Output: JSON `{total_skor, status_eligible, threshold, bobot_*}`.

Pemanggilan dari PHP memakai array command (`proc_open`) sehingga tidak ada
shell injection, dan data tidak ditempel ke string perintah.

---

## 8. Keamanan

- **SQL injection** — PDO prepared statements, `ATTR_EMULATE_PREPARES=false`.
- **XSS** — data ditampilkan via `textContent`/template yang dikendalikan;
  input divalidasi di server.
- **Auth** — session HttpOnly + SameSite=Lax, `session_regenerate_id` saat login,
  password bcrypt (`password_hash`).
- **RBAC** — update kriteria hanya role `admin`.
- **Shell injection** — Python dipanggil tanpa shell, JSON via stdin.
- **Web root** — hanya `public/` yang diekspos Apache.
- **SELinux** — context `httpd_sys_content_t`, boolean
  `httpd_can_network_connect_db=1`.

---

## 9. Deployment

| Komponen | Service | Port |
|----------|---------|------|
| Apache | `httpd` | 80 |
| PHP | `php-fpm` | unix socket `/run/php-fpm/www.sock` |
| MariaDB | `mariadb` | 3306 |

Perintah:

```bash
./install_deps.sh          # paket + enable service
./scripts/setup_db.sh --demo
./scripts/deploy.sh        # rsync ke /var/www/sippses + vhost + SELinux
```

Konfigurasi database dibaca dari environment (`DB_HOST`, `DB_PORT`, `DB_NAME`,
`DB_USER`, `DB_PASS`) dengan default local `sippses/sippses`.

---

## 10. Catatan Legacy

`legacy/` menyimpan implementasi lama (PHP + SQLite dan `run_server.py`).
Kode tersebut **tidak dipakai** oleh stack baru dan dipertahankan hanya sebagai
referensi/migrasi.
