# Changelog

Catatan perubahan ringkas. Format tanggal: YYYY-MM-DD.

## 2026-11-30 — Sprint 1: keamanan & bug

- CSRF token per sesi untuk semua `POST`/`PUT`/`DELETE` (`X-CSRF-Token`).
- Error 500 disamarkan untuk klien; detail hanya di log server + `request_id`.
- CORS tidak lagi wildcard; hanya `ALLOWED_ORIGIN` yang diizinkan.
- Cookie session `HttpOnly` + `SameSite=Lax` + `secure` saat HTTPS, strict mode aktif.
- Pembatasan 5 kali login gagal → kunci 60 detik.
- Konfigurasi dipindah ke `.env` (di-ignore git); deploy dengan izin `640`.
- Petunjuk kredensial dihapus dari halaman login; seed demo menjadi opsional.
- Tombol Export CSV diperbaiki (bukan `type="submit"` lagi).
- `app.js` menyatukan auth/API client/toast; `auth-guard.js` tidak duplikat fetch.
- Setup XAMPP: fail-fast bila API mati, tidak menimpa `config.php`, reset
  password DB hanya saat verifikasi gagal (atau `-ResetDbPassword`).
- Migrasi `asal_sekolah` dibuat portabel untuk MySQL 5.7+/MariaDB.
- `install_deps.sh` & `setup_db.sh` memberi error jelas bila dependency kurang.

## 2026-11-30 — Sprint 2: integritas data

- Matriks izin server-side: admin (create/update/delete/criteria/audit), guru
  (create/update/audit); UI menyembunyikan tombol yang tidak diizinkan.
- Semua output data pengguna di-escape sebelum masuk HTML (termasuk detail log).
- Tabel `audit_logs` + endpoint `/api/audit` + halaman `/riwayat`.
- Update kriteria wajib mengirim seluruh bobot dan total tepat 1.00; transaksi DB.
- Seed demo memakai `EligibilityService` + bobot dari tabel `criteria`
  (bukan angka hard-coded) dan menghasilkan `calculation_logs`.
- Index DB tambahan untuk `nama`, `asal_sekolah`, serta `calculation_logs`.
- Skrip `backup.sh` / `restore.sh` untuk cadangan database.

## 2026-11-30 — Sprint 3: UX & alur

- Loading/error/empty state dengan tombol coba lagi di semua daftar.
- Peringatan perubahan belum disimpan saat pindah halaman / logout.
- Tombol **Simpan & Tambah Lagi** pada input siswa.
- Filter ranking: status, asal sekolah, pencarian NISN/nama + pagination.
- Detail siswa menampilkan riwayat perhitungan; edit/hapus lewat modal.
- Navigasi mobile (toggle) dan skip-link untuk aksesibilitas.
- `scripts/smoke_test.sh` untuk verifikasi alur API sebelum deploy.
