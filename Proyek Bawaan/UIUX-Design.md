# Rancangan UI/UX — Sistem Informasi Peneringkatan & Penetapan Siswa Eligible SNBP

**Versi:** 1.0 · **Tanggal:** 28 November 2026 · **Status:** Draft siap dikerjakan  
**Berdasarkan:** `Design.md` (Arsitektur HTML/CSS + PHP MVC + Python Engine + MySQL)

---

## 0. Ringkasan & Prinsip Desain

Dokumen ini memperinci **tampilan, interaksi, dan pengalaman pengguna** dari sistem yang telah didefinisikan secara teknis di `Design.md`. Fokus utama:

| Prinsip | Penerapan |
|---|---|
| **Jelas** | Status "Layak/Tidak Layak" tidak hanya warna, tetapi juga teks + ikon. |
| **Cepat** | Alur input → hitung → ranking maksimal 3 klik. Tombol aksi utama selalu terlihat. |
| **Konsisten** | Satu design system (warna, tipografi, komponen) dipakai di semua halaman. |
| **Aman** | Menu yang tidak diizinkan (Kelola Kriteria untuk role `guru`) disembunyikan, bukan hanya dinonaktifkan. |
| **Responsif** | Sidebar berubah menjadi hamburger menu; tabel menjadi kartu pada layar < 600px. |

> Catatan: seluruh field, endpoint, dan aturan bobot mengikuti `Design.md` — tidak menambah fitur di luar schema yang ada.

---

## 1. Peran & Persona

| Role | Persona | Kebutuhan Utama | Akses UI |
|---|---|---|---|
| **Admin** | Operator sekolah / admin sistem | Mengelola bobot kriteria, memantau hasil, mengekspor laporan | Dashboard, Input Data, Kelola Kriteria, Ranking, Laporan |
| **Guru** | Guru BK / wali kelas | Memasukkan nilai siswa dan melihat hasil peringkat | Dashboard, Input Data, Ranking, Laporan (**tanpa** Kelola Kriteria) |

Aturan akses mengikuti bagian 7 `Design.md`: **hanya admin yang bisa mengubah kriteria**.

---

## 2. Peta Informasi (Sitemap)

```
Sistem SNBP
├── /login                         → Halaman masuk
└── / (terotentikasi)
    ├── /dashboard                 → Ringkasan & akses cepat
    ├── /students/create           → Input Data Siswa
    ├── /criteria                  → Kelola Kriteria (admin only)
    ├── /ranking                   → Ranking & Hasil
    │   └── /ranking/{id}          → Detail perhitungan (modal)
    └── /reports                   → Laporan & unduhan CSV

Endpoint internal (tidak ditampilkan sebagai halaman):
    POST /api/calculate · GET /api/criteria · GET|POST /api/students
```

**Navigasi utama (sidebar):** Dashboard · Input Data · Kelola Kriteria · Ranking · Laporan  
**Header:** nama pengguna + tombol Keluar.

---

## 3. Peta Alur Pengguna (User Flow)

### 3.1 Alur Utama — Input & Hitung
```
[Login] → [Dashboard] → [Input Data Siswa]
   → isi NISN, Nama, Nilai Ujian, Nilai Raport
   → klik "Hitung & Simpan"
   → [validasi PHP] → [Python calculate_eligibility.py]
   → [simpan students + calculation_logs]
   → [Redirect ke /ranking] + toast "Data siswa berhasil disimpan"
```

### 3.2 Alur Admin — Ubah Bobot Kriteria
```
[Dashboard] → [Kelola Kriteria] → ubah bobot (inline)
   → validasi: tiap bobot 0–1, total harus = 1,00
   → klik "Simpan Perubahan" → konfirmasi
   → data tersimpan → perhitungan berikutnya memakai bobot baru
```

### 3.3 Alur Guru — Cek Hasil
```
[Login sebagai guru] → [Ranking] → cari NISN/nama atau filter status
   → klik "Lihat Detail" → modal rincian skor & log
   → (opsional) centang baris → "Export CSV"
```

### 3.4 Alur Laporan
```
[Dashboard] → [Laporan] → pilih rentang tanggal
   → ringkasan (total, layak, tidak layak, rata-rata) → "Unduh CSV"
```

### 3.5 State Validasi ( penting )
| Kondisi | Perilaku UI |
|---|---|
| Username/password salah | Alert merah di dalam kartu login, field tetap terisi |
| NISN kosong / duplikat | Error inline di bawah field NISN |
| Nilai < 0 atau > 100 | Error inline: "Nilai harus antara 0–100" |
| Total bobot ≠ 1,00 | Indicator merah + tombol Simpan disabled |
| Python engine gagal | Alert "Perhitungan gagal. Silakan coba lagi." + data tidak disimpan |
| Data kosong | Empty state dengan tombol "Input Data Siswa" |

---

## 4. Sistem Desain (Design System)

### 4.1 Palet Warna
| Peran | Hex | Penggunaan |
|---|---|---|
| Primer | `#2c3e50` | Header, sidebar, teks utama |
| Primer gelap | `#1f2d3d` | Hover header, footer |
| Aksen (netschool) | `#6c5ce7` | Background login, fokus, link cepat |
| Latar | `#f4f4f4` | Body |
| Permukaan | `#ffffff` | Kartu, modal, tabel |
| Sukses / Layak | `#27ae60` | Badge "Layak", toast sukses |
| Bahaya / Tidak Layak | `#e74c3c` | Badge "Tidak Layak", error |
| Peringatan | `#f39c12` | Validasi bobot, konfirmasi |
| Info | `#3498db` | Tooltip, petunjuk |
| Teks sekunder | `#7f8c8d` | Label, caption, placeholder |
| Border | `#e1e5ea` | Garis kartu/tabel/input |

Turunan badge: Layak → bg `#eafaf1` / teks `#27ae60`; Tidak Layak → bg `#fdedec` / teks `#e74c3c`.

### 4.2 Tipografi
- **Font:** `"Segoe UI", system-ui, -apple-system, sans-serif`
- **Skala:** 12px (caption) · 14px (body/label) · 16px (subheading) · 18px (heading card) · 24px (judul halaman) · 32px (angka statistik)
- **Berat:** 400 regular · 500 medium · 600 semibold · 700 bold
- **Warna teks:** `#2c3e50` (utama), `#7f8c8d` (sekunder), `#fff` (di atas primer)

### 4.3 Spacing, Radius, Shadow
- **Spacing dasar 4px:** 8 · 12 · 16 · 24 · 32 · 48 px
- **Radius:** 6px (input/button) · 8px (kartu/modal) · 999px (badge)
- **Shadow kartu:** `0 1px 3px rgba(44,62,80,.08)` · **shadow modal:** `0 10px 40px rgba(44,62,80,.25)`

### 4.4 Komponen Inti (Bootstrap 5 + utilitas CSS)
| Komponen | Spesifikasi |
|---|---|
| Button | Tinggi 38px, radius 6px. Varian: `Primary` (#2c3e50), `Outline`, `Danger` (#e74c3c), `Ghost`. Icon opsional di kiri. |
| Input form | Label di atas, tinggi 38px, border `#e1e5ea`, focus ring `0 0 0 3px rgba(108,92,231,.18)`. Error → border merah + pesan 12px. |
| Card | Background #fff, radius 8px, padding 20–24px, shadow halus, border 1px `#e1e5ea`. |
| Table | Header sticky bg `#f8f9fa`, baris hover `#f6f8fa`, angka rata kanan, 20 baris/halaman. |
| Badge status | Pill, teks + ikon: ✓ **Layak** / ✕ **Tidak Layak**. |
| Alert / Toast | Alert inline (validasi) & toast kanan-atas (sukses/gagal), auto-hide 4 detik. |
| Modal | Lebar 560px, backdrop gelap 50%, tombol tutup kanan-atas. |
| Pagination | Prev · nomor · Next, nomor aktif beraksen. |

---

## 5. Layout Global

### 5.1 Desktop (≥ 992px)
```
+----------------------------------------------------------------+
| HEADER 60px: [Logo] Sistem SNBP        👤 Nama User ▾  Keluar  |
+------+---------------------------------------------------------+
|      | BREADCRUMB  Dashboard / Halaman Saat Ini                 |
| SIDE |                                                         |
| BAR  | KONTEN UTAMA (max-width 1200px, padding 24px)            |
| 240  |                                                         |
| px   |                                                         |
+------+---------------------------------------------------------+
```
- Header & sidebar **fixed**, konten memiliki `margin-left: 240px; margin-top: 60px`.
- Menu aktif: background `rgba(108,92,231,.18)` + border-left 3px aksen.

### 5.2 Mobile (< 600px)
```
+--------------------------------+
| [☰] Sistem SNBP      👤  🚪    |
+--------------------------------+
| Judul halaman                  |
| [Kartu 1]                      |
| [Kartu 2]                      |
| ...                            |
+--------------------------------+
```
- Sidebar jadi **off-canvas** (slide dari kiri), dibuka tombol hamburger.
- Grid 2–4 kolom → **1 kolom**. Tabel → daftar kartu (lihat 6.5).
- Tombol aksi utama full-width di bawah form.

---

## 6. Spesifikasi Layar

### 6.1 Login Page — `/login`
**Tujuan:** autentikasi sesi PHP. Background gradien abu-ungu cerah.

```
+----------------------------------------------------------+
|                                                          |
|              ◈  SISTEM SNBP                              |
|     Peneringkatan & Penetapan Siswa Eligible             |
|                                                          |
|      +----------------------------------------------+    |
|      | Masuk ke Sistem                              |    |
|      |                                              |    |
|      | Username                                     |    |
|      | [______________________________________]      |    |
|      |                                              |    |
|      | Password                          [👁]       |    |
|      | [______________________________________]      |    |
|      |                                              |    |
|      | [ ! ] Username atau password salah.          |    | ← hanya saat error
|      |                                              |    |
|      | [            Masuk                  ]        |    |
|      +----------------------------------------------+    |
|              © 2026 — Sistem Informasi SNBP              |
+----------------------------------------------------------+
```
- Kartu login: lebar 400px, center vertikal & horizontal.
- Tombol "Masuk" full-width, ikon panah kanan, state loading saat submit.
- Toggle mata untuk menampilkan password.
- Enter pada field mana pun = submit.
- **Mobile:** kartu lebar `calc(100% - 32px)`, margin atas 24px.

---

### 6.2 Dashboard — `/dashboard`
**Tujuan:** ringkasan cepat + pintasan alur utama.

```
+----------------------------------------------------------------+
| ☰  ◈ Sistem SNBP                       👤 Admin ▾   Keluar    |
+------+---------------------------------------------------------+
| ▸ Dashboard | Selamat datang, Admin 👋                        |
|   Input Data| Rabu, 28 November 2026                          |
|   Kriteria  |                                                 |
|   Ranking   | +------------+------------+------------+--------+ |
|   Laporan   | | Total Siswa| Rata-rata  | Eligible  | Proses | |
|             | |    128     |   78,45    |    96     |   12   | |
|             | +------------+------------+------------+--------+ |
|             |                                                 |
|             | AKSES CEPAT                                     |
|             | [＋ Input Data Siswa Baru] [🏆 Ranking Hari Ini]  |
|             |                                                 |
|             | RANKING TERATAS                     [Lihat semua]|
|             | No  Nama           Skor    Status               |
|             | 1   Siti Aisyah    92,40   ✓ Layak              |
|             | 2   Budi Pratama   88,10   ✓ Layak              |
|             | ...                                             |
+------+---------------------------------------------------------+
```
- Kartu statistik 4 kolom (2 kolom di tablet, 1 kolom di mobile). Angka besar 32px bold.
- "Proses hari ini" dihitung dari `calculation_logs.created_at`.
- Link cepat memakai warna aksen dengan hover naik 2px.
- Untuk `guru`, menu "Kriteria" tidak dirender.

---

### 6.3 Input Data Siswa — `/students/create`
**Tujuan:** entry nilai → eksekusi Python → simpan → redirect ranking.

```
+----------------------------------------------------------------+
| Dashboard / Input Data Siswa                                   |
| +------------------------------------------------------------+ |
| | Input Data Siswa                                           | |
| |                                                            | |
| | NISN *              Nama Siswa *                           | |
| | [1234567890____]    [________________________]             | |
| | 16 digit angka      Nama lengkap sesuai ijazah            | |
| |                                                            | |
| | Nilai Ujian *       Nilai Raport *                         | |
| | [85______]          [90______]                             | |
| | 0–100              0–100                                   | |
| |                                                            | |
| | ⓘ Bobot saat ini: Ujian 60% · Raport 40%                   | |
| |                                     [Batal] [Hitung & Simpan]|
| +------------------------------------------------------------+ |
|                                                            |
| +------------------------------------------------------------+ |
| | PRATINJAU PERHITUNGAN                                      | |
| | Skor = (Ujian × 0,60) + (Raport × 0,40)                     | |
| | Estimasi Skor: 87,00        Status: ✓ Layak                | |
| | ⓘ Pratinjau mengikuti bobot dari halaman Kelola Kriteria    | |
| +------------------------------------------------------------+ |
```
- Layout desktop: form 2 kolom + panel pratinjau di bawah/samping (grid 8/4).
- Pratinjau dihitung di browser memakai bobot dari `/api/criteria` (fallback 0,6 / 0,4); **final tetap dari Python**.
- Validasi inline langsung saat blur: required, numerik, rentang 0–100, NISN unik (cek `/api/students`).
- Tombol submit → disabled + spinner "Menghitung…" → redirect ke `/ranking?success=1`.
- **Mobile:** satu kolom, panel pratinjau di atas tombol submit, tombol full-width.

---

### 6.4 Kelola Kriteria — `/criteria` (Admin only)
**Tujuan:** mengubah bobot yang dipakai engine perhitungan.

```
+----------------------------------------------------------------+
| Dashboard / Kelola Kriteria                                    |
| +------------------------------------------------------------+ |
| | Daftar Kriteria                        [＋ Tambah Kriteria] | |
| |                                                            | |
| | No  Nama Kriteria        Bobot      Aksi                   | |
| | 1   Nilai Ujian       [ 0,60 ]     [Simpan]                | |
| | 2   Nilai Raport      [ 0,40 ]     [Simpan]                | |
| |                                                            | |
| | Total Bobot: 1,00   ✓ Valid      [Simpan Semua Perubahan]  | |
| | ⓘ Perubahan berlaku untuk perhitungan berikutnya.          | |
| +------------------------------------------------------------+ |
```
- Inline edit angka 0,00–1,00 dengan step 0,05.
- Indikator total: hijau jika = 1,00; merah + tombol disabled jika ≠ 1,00.
- "Tambah Kriteria" → modal: nama kriteria + bobot. Hapus → modal konfirmasi.
- Jika role `guru` mengakses URL langsung → redirect ke `/dashboard` dengan alert "Akses ditolak".

---

### 6.5 Ranking & Hasil — `/ranking`
**Tujuan:** melihat peringkat, detail, dan ekspor.

```
+----------------------------------------------------------------+
| Dashboard / Ranking & Hasil                                    |
| [🔍 Cari NISN / nama____________] [Status: Semua ▾] [⬇ Export CSV]
| ⓘ Diurutkan dari total skor tertinggi · Bobot: Ujian 60% / Raport 40%
| +------------------------------------------------------------+ |
| | No | NISN       | Nama           | Total Skor | Status     |Aksi|
| | 1  | 1234567890 | Siti Aisyah    | 92,40      | ✓ Layak    | Detail|
| | 2  | 0987654321 | Budi Pratama   | 88,10      | ✓ Layak    | Detail|
| | 3  | 1122334455 | Rina Sari      | 68,30      | ✕ Tdk Layak| Detail|
| +------------------------------------------------------------+ |
| Menampilkan 1–20 dari 128 siswa        « 1 2 3 4 … 7 »         |
+----------------------------------------------------------------+
```
- Sorting: `total_skor DESC` (default). Klik header skor → toggle asc/desc.
- Filter status: Semua / Layak / Tidak Layak. Pencarian client-side atau query `/api/students`.
- Checkbox di tiap baris → "Export CSV (terpilih)"; tanpa pilihan → ekspor semua hasil filter.
- Paginasi **20 record/halaman**.
- Status selalu teks + ikon + warna (tidak hanya warna).
- **Mobile:** tabel berubah menjadi kartu:
```
+------------------------------+
| 1  Siti Aisyah       ✓ Layak |
|    NISN 1234567890           |
|    Skor 92,40     [Detail →] |
+------------------------------+
```

**Modal Detail (klik "Detail"):**
```
+------------------------------------------+
| Detail Perhitungan — Siti Aisyah    [✕]  |
|------------------------------------------|
| NISN              : 1234567890          |
| Nilai Ujian       : 90,00 (bobot 0,60)  |
| Nilai Raport      : 94,00 (bobot 0,40)  |
| --------------------------------------- |
| Total Skor        : 91,60               |
| Status            : ✓ Layak             |
| Waktu Hitung      : 28 Nov 2026, 09:41  |
| --------------------------------------- |
| Input data (JSON) : { ... }             |
|                         [Tutup]         |
+------------------------------------------+
```
- Diambil dari `calculation_logs` (`input_data`, `hasil_skor`, `hasil_status`, `created_at`).

---

### 6.6 Laporan — `/reports`
**Tujuan:** ringkasan periode + unduhan CSV.

```
+----------------------------------------------------------------+
| Dashboard / Laporan                                            |
| Dari [01 Nov 2026]  Sampai [28 Nov 2026]   [Terapkan]          |
| +----------+----------+----------+----------------+            |
| | Total    | Layak    | Tdk Layak| Rata-rata Skor |            |
| | 128      | 96 (75%) | 32 (25%) | 78,45          |            |
| +----------+----------+----------+----------------+            |
| RINGKASAN PER HARI / STATUS                                    |
| [⬇ Unduh Laporan CSV]                                          |
+----------------------------------------------------------------+
```
- Filter tanggal memakai `calculation_logs.created_at`.
- Tabel ringkasan memakai komponen tabel yang sama dengan halaman ranking.

---

## 7. Responsivitas & Breakpoint

| Breakpoint | Perilaku |
|---|---|
| **< 600px** | Satu kolom; sidebar off-canvas hamburger; kartu statistik stack; tabel → kartu; tombol full-width; modal hampir full-screen. |
| **600–991px** | Sidebar tetap off-canvas; grid form 1 kolom; statistik 2 kolom; tabel masih bisa di-scroll horizontal. |
| **≥ 992px** | Sidebar 240px permanen; form 2 kolom; statistik 4 kolom; tabel penuh. |

Aturan tambahan:
- Sentuhan minimum 44×44px untuk tombol/toggle di mobile.
- Header sticky dengan `z-index` lebih tinggi dari konten.
- Hindari horizontal scroll pada body; tabel dibungkus `.table-responsive`.

---

## 8. Aksesibilitas

- Kontras teks primer di atas putih ≈ 11:1; status hijau/merah tetap dibedakan oleh **teks + ikon**.
- Semua input memiliki `<label for>`; error dihubungkan dengan `aria-describedby` + `aria-invalid`.
- Navigasi keyboard: Tab/Shift+Tab, Enter submit, Esc menutup modal/off-canvas.
- Focus ring terlihat (3px aksen) pada semua elemen interaktif.
- Tabel memakai `<thead>`, `<th scope="col">`, dan `<caption>` tersembunyi secara visual.
- Link "Lewati ke konten" (`skip-link`) di atas header.
- Toast memakai `role="status"` / `role="alert"`.

---

## 9. Micro-interaction & Feedback

| Event | Feedback |
|---|---|
| Submit form | Tombol disabled, spinner, teks "Menghitung…" |
| Pratinjau nilai berubah | Angka skor & badge status ikut berubah (transisi 150ms) |
| Simpan kriteria | Toast sukses + indikator "✓ Valid" |
| Bobot invalid | Indikator merah + tombol Simpan disabled + pesan 12px |
| Redirect setelah simpan | Toast hijau "Data siswa berhasil disimpan" di halaman ranking |
| Ekspor CSV | Toast "CSV berhasil diunduh" + file terunduh otomatis |
| Hover kartu/link | Shadow naik / translateY(-2px), 150ms ease |
| Empty state | Ilustrasi sederhana + tombol "Input Data Siswa" |

---

## 10. Pemetaan UI ↔ Backend

| Elemen UI | Sumber / Tujuan |
|---|---|
| Kartu statistik dashboard | `students`, `calculation_logs` |
| Pratinjau skor | `GET /api/criteria` (bobot) + rumus Python (mirror) |
| Tombol "Hitung & Simpan" | `POST /students/create` → Python → `students` + `calculation_logs` |
| Tabel kriteria | `criteria` (CRUD, admin only) |
| Tabel ranking | `students` ORDER BY `total_skor` DESC |
| Modal detail | `calculation_logs` by `student_id` |
| Filter/ekspor | `GET /api/students` + generated CSV |

---

## 11. Checklist Handoff ke Implementasi

- [ ] Bootstrap 5 + CSS variables design system dipasang global
- [ ] Layout header/sidebar/off-canvas dibuat sebagai partial/view bersama
- [ ] Validasi form frontend + backend (`filter_var`, range 0–100)
- [ ] Role-based menu rendering (guru tidak melihat Kelola Kriteria)
- [ ] Pratinjau skor sinkron dengan bobot `criteria`
- [ ] Toast & alert terpasang di semua aksi submit
- [ ] Paginasi 20 baris + filter status + pencarian
- [ ] Modal detail menampilkan JSON log
- [ ] Ekspor CSV (terpilih / semua hasil filter)
- [ ] Uji breakpoint 375px, 768px, 1366px
- [ ] Uji keyboard & pembaca layar dasar

---

### Lampiran
Prototipe visual interaktif tersedia di `prototype/index.html` (buka di browser; memakai CDN Bootstrap 5, data dummy, logout/login simulasi).
