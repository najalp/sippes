# Design Document
## Sistem Informasi Peneringkatan dan Penetapan Siswa Eligible SNBP

### 1. Arsitektur Sistem
- **Frontend (HTML/CSS)**: Berjalan di browser pengguna. Semua antarmuka pengguna dibangun dengan HTML5 dan styling CSS3. Gunakan framework CSS seperti Bootstrap 5 untuk mempercepat pengembangan dan responsivitas.
- **Backend (PHP)**: Mengurus permintaan HTTP, otentikasi sesi, validasi input, dan menjalankan script Python. Menggunakan model MVC sederhana (Model-View-Controller) untuk kepraktisan pemeliharaan.
- **Python Calculation Engine**: Script independen (`calculate_eligibility.py`) yang menerima input berupa JSON dan mengembalikan hasil berupa JSON. Dipanggil dari PHP melalui `shell_exec()` atau proses `PCNTL`. Script ini berjalan secara lokal di server sama dengan PHP, tidak memerlukan service terpisah.
- **Database (MySQL/MariaDB)**: Menyimpan entitas: `users`, `students`, `criteria`, `calculation_logs`. Gunakan schema relasional untuk menjaga integritas data.

### 2. Desain Database (ER Model Sederhana)

**Tabel: `users`**
- `id` (INT, Primary Key, Auto Increment)
- `username` (VARCHAR 50, Unique)
- `password` (VARCHAR 255, hashed)
- `role` ('admin' | 'guru')
- `created_at` (DATETIME)

**Tabel: `students`**
- `id` (INT, Primary Key, Auto Increment)
- `nisn` (VARCHAR 20, Unique)
- `nama` (VARCHAR 100)
- `nilai_ujian` (DECIMAL 5,2)
- `nilai_raport` (DECIMAL 5,2)
- `status_eligible` (BOOLEAN)
- `total_skor` (DECIMAL 5,2)
- `created_at` (DATETIME)

**Tabel: `criteria`**
- `id` (INT, Primary Key, Auto Increment)
- `nama_kriteria` (VARCHAR 50) – misal: "Nilai Ujian", "Nilai Raport"
- `bobot` (DECIMAL 4,2) – misal: 0.60 untuk ujian, 0.40 untuk raport
- `created_at` (DATETIME)

**Tabel: `calculation_logs`**
- `id` (INT, Primary Key, Auto Increment)
- `student_id` (INT, FK ke students)
- `input_data` (JSON)
- `hasil_skor` (DECIMAL 5,2)
- `hasil_status` (BOOLEAN)
- `created_at` (DATETIME)

### 3. Alur UI / Desain Antarmuka

#### 3.1. Login Page
- Form masuk dengan field username & password.
- Tombol "Masuk".
- Background warna netschool (misal: abu-ungu cerah) atau warna sekolah yang diinginkan.
- Validasi sederhana dengan PHP session.

#### 3.2. Dashboard (Setelah Login)
- **Header**: Menampilkan nama pengguna & tautan keluar.
- **Sidebar**: Navigasi ke Dashboard, Input Data, Kelola Kriteria, Ranking, Laporan.
- **Konten Utama**:
  - *Ringkasan*: Kartu total siswa, rata-rata skor.
  - *Link Cepat*: Input data siswa baru, lihat ranking hari ini.

#### 3.3. Halaman Input Data Siswa
- Form bertag `<form>` dengan metode POST.
- Field:
  - NISN (text)
  - Nama siswa (text)
  - Nilai Ujian (number, min 0, max 100)
  - Nilai Raport (number, min 0, max 100)
- Tombol "Hitung & Simpan".
- Saat dikirim, PHP akan:
  1. Validasi input (pastikan angka).
  2. Persiapan data JSON ke Python.
  3. Menjalankan `python calculate_eligibility.py --data '{...}'`.
  4. Menerima hasil (skor, status) dan menyimpan ke DB.
  5. Redirect ke halaman ranking dengan pesan sukses.

#### 3.4. Halaman Kelola Kriteria
- Tabel menampilkan daftar kriteria beserta bobot.
- Form tambah/edit bobot kriteria.
- Perubahan bobot segera berlaku untuk perhitungan berikutnya (disimpan di tabel `criteria`).

#### 3.5. Halaman Ranking & Hasil
- Tabel terurut berdasarkan `total_skor` menurun.
- Kolom: No, NISN, Nama, Total Skor, Status Eligible (Layak/Tidak Layak).
- Setiap baris bisa memiliki aksi: "Lihat Detail", "Export CSV" (untuk baris tersebut atau sekumpulan terpilih).
- Paginasi jika data banyak (> 20 record per halaman).

#### 3.6. Desain Visually (CSS Guidelines)
- **Warna Primer**: #2c3e50 (biru tua) untuk header/nav, #e74c3c (merah) untuk status "tidak layak", #27ae60 (hijau) untuk "layak".
- **Warna Latar**: #f4f4f4 untuk body, #fff untuk kartu konten.
- **Tipografi**: Gunakan font "Segoe UI" atau sans-serif default.
- **Responsiveness**: Layout beralih menjadi kolom satu di layar < 600px (mobile). Navigasi sidebar menjadi hamburger menu di mobile.

### 4. Endpoint API (PHP Internal)
Meskipun sistem utama berbasis formulir, beberapa endpoint internal bisa dimanfaatkan:

| Endpoint | Method | Deskripsi |
|----------|--------|-----------|
| `/api/calculate` | POST | Menerima JSON data siswa, menjalankan Python, mengembalikan JSON {score, status}. |
| `/api/criteria` | GET | Mendapatkan daftar bobot kriteria. |
| `/api/students` | GET/POST | CRUD data siswa. |

**Contoh permintaan ke `/api/calculate`:**
```json
{
  "nisn": "1234567890",
  "nama": "John Doe",
  "nilai_ujian": 85,
  "nilai_raport": 90,
  "bobot_ujian": 0.6,
  "bobot_raport": 0.4
}
```
**Respons Python:**
```json
{
  "total_skor": 87.0,
  "status_eligible": true
}
```

### 5. Script Python (Contoh Sederhana)
Simpan sebagai `calculate_eligibility.py` di root web server.

```python
#!/usr/bin/env python3
import sys
import json

def hitung_skor(nilai_ujian, nilai_raport, bobot_ujian, bobot_raport):
    total = (nilai_ujian * bobot_ujian) + (nilai_raport * bobot_raport)
    # Misal ambang layak adalah 70
    eligible = total >= 70
    return round(total, 2), eligible

def main():
    # Baca data dari stdin atau argumen baris perintah
    input_data = json.loads(sys.argv[1]) if len(sys.argv) > 1 else {}
    nilai_ujian = float(input_data.get("nilai_ujian", 0))
    nilai_raport = float(input_data.get("nilai_raport", 0))
    bobot_ujian = float(input_data.get("bobot_ujian", 0.6))
    bobot_raport = float(input_data.get("bobot_raport", 0.4))

    total, eligible = hitung_skor(nilai_ujian, nilai_raport, bobot_ujian, bobot_raport)
    result = {"total_skor": total, "status_eligible": eligible}
    print(json.dumps(result))

if __name__ == "__main__":
    main()
```

### 6. Alur Proses Perhitungan (Step-by-step)
1. Pengisi form memasukkan nilai dan menekan Submit.
2. PHP menerima data, melakukan validasi basic (cek angka, range 0-100).
3. JSON dibuat: `{ "nilai_ujian": X, "nilai_raport": Y, "bobot_ujian": B1, "bobot_raport": B2 }`.
4. PHP menjalankan perintah: `python3 /var/www/calculate_eligibility.py '{json_data}'`.
5. Output Python terbacaoleh PHP (melalui `shell_exec()` atau `proc_get_status`).
6. PHP menyimpan `total_skor` dan `status_eligible` ke tabel `students` dan `calculation_logs`.
7. User diarahkan ke halaman ranking yang menampilkan data tersebut beserta peringkat otomatis.

### 7. Keamanan & Validasi
- Semua input dari form divalidasi menggunakan `filter_var()` PHP dan cek batas nilai.
- Jalankan script Python dengan parameter berupa string JSON tunggal hindari injection shell.
- Gunakan prepared statements MySQL untuk menyimpan data.
- Password user disimpan dengan hash `password_hash()`.
- Role-based access control (hanya admin yang bisa mengubah kriteria).

### 8. Tanggal & Versi Desain
- Versi 1.0: Fitur dasar input, perhitungan, ranking.
- Tanggal pembuatan: 28 November 2026.
- Status: Draft desain, siap dikodekan.