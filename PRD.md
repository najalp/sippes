# Product Requirements Document (PRD)
## Sistem Informasi Peneringkatan dan Penetapan Siswa Eligible SNBP

### 1. Latar Belakang
Sistem ini dirancang untuk memudahkan proses pemeringkatan dan penetapan siswa yang layak (eligible) dalam program SNBP (Seleksi Nasional Berbasis Prinsip). Sistem akan mengotomatiskan perhitungan skor, pengurutan ranking, dan menghasilkan daftar kelayakan siswa berdasarkan kriteria yang telah ditetapkan.

### 2. Tujuan
- Mengurangi kemanuman dalam pemeringkatan secara manual.
- Memastikan transparansi dalam penetapan kelayakan siswa.
- Mempercepat proses pengolahan data nilai dan kriteria.
- Menyediakan laporan yang dapat dicetak/diversifikasi untuk pihak sekolah.

### 3. Audience
- **Admin**: Memiliki akses penuh untuk mengelola data siswa, kriteria, dan melihat semua laporan.
- **Guru/Petugas**: dapat memasukkan data nilai siswa, melihat daftar ranking, dan menandai kelayakan.
- **Siswa/Orang Tua**: dapat melihat hasil ranking dan kelayakan (opsional, depend on permission).

### 4. Fitur Utama
| Fitur | Deskripsi |
|-------|-----------|
| **Dashboard** | Halaman utama dengan ringkasan total siswa, rata-rata skor, dan link rapidek. |
| **Input Data Siswa** | Formulir untuk memasukkan data siswa: NISN, nama, nilai ujian, nilai raport, dan data pendukung. |
| **Kelola Kriteria** | Pengaturan bobot kriteria (mis: nilai ujian 60%, nilai raport 40%) yang digunakan dalam perhitungan Python. |
| **Perhitungan Otomatis** | Sistem memanggil script Python untuk menghitung skor total dan menentukan kelayakan berdasarkan ambang batas. |
| **Ranking & Pemeringkat** | Menampilkan daftar siswa yang sudah diurutkan dari skor tertinggi ke terendah beserta status eligible/not eligible. |
| **Laporan** | Export data ke CSV/PDF atau tampilkan daftar lengkap yang bisa dicetak. |
| **Autentikasi** | Login berbasis sesi untuk admin dan guru (gunakan PHP session). |

### 5. Teknologi Stack
- **Frontend**: HTML5, CSS3 (responsive design), optionally Bootstrap for UI components.
- **Backend**: PHP 8.x untuk menangani routing, autentikasi, dan interaksi dengan database.
- **Perhitungan**: Script Python (mis: `calculate_eligibility.py`) yang menerima data JSON/mengembalikan hasil skor dan status. PHP akan menjalankan script ini melalui `exec()` atau `proc_open()` atau menggunakan API lokal.
- **Database**: MySQL (atau MariaDB) untuk menyimpan data siswa, kriteria, dan log perhitungan.
- **Environment**: Web server (Apache/Nginx) dengan dukungan PHP dan Python terinstall.

### 6. Alur Data (Data Flow)
1. Guru memasukkan data siswa melalui form HTML.
2. Data dikirim ke server PHP via metode POST.
3. PHP mengonversi data ke format JSON dan menyimpannya sementara atau langsung ke DB.
4. PHP memanggil interpreter Python dengan argumen data tersebut.
5. Script Python melakukan perhitungan berdasarkan bobot kriteria yang tersimpan di DB.
6. Python mengembalikan hasil (skor total, status eligible) ke PHP.
7. PHP menyimpan hasil ke database dan mengarahkan pengguna ke halaman ranking yang menampilkan hasil tersebut.

### 7. Persyaratan Non-Fungksional
- **Responsiveness**: Antarmuka harus bekerja baik di desktop dan tablet (menggunakan CSS media queries).
- **Keamanan**: Validasi input di sisi klien dan server; hindari injection pada pemanggilan Python.
- **Performansi**: Perhitungan Python harus selesai dalam <= 2 detik untuk batch hingga 500 siswa.
- **Aksesibilitas**: Warna teks dan background harus kontras (WCAG minimal Level AA).

### 8. Acceptance Criteria
- Sistem mampu menerima input minimal 10 siswa sekaligus.
- Hasil perhitungan Python sejalan dengan rumus bobot yang ditetapkan (misal: 0.6 * nilai ujian + 0.4 * nilai raport).
- Ranking menampilkan urutan terurut dengan benar.
- Tombol "Export CSV" menghasilkan file yang dapat dibuka di Excel dengan kolom: NISN, Nama, Total Skor, Status.
- Halaman login hanya dapat diakses oleh pengguna yang memiliki akun valid.

### 9. Rencana Pembangunan (Roadmap)
1. **Sprint 1**: Desain database, halaman login dasar, dan form input data siswa (HTML + PHP).
2. **Sprint 2**: Integrasi script Python pertama untuk perhitungan skor sederhana.
3. **Sprint 3**: Membuat halaman ranking dan fitur kelola kriteria.
4. **Sprint 4**: Laporan CSV/PDF, pengoptimasian UI, dan pengujian UAT.
5. **Sprint 5**: Deploy ke server produksi dan dokumentasi akhir.