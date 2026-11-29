# SIPPSES — Dependency Notes

Project ini sengaja dibuat **zero third-party runtime dependency** untuk mode lokal.

## Runtime

| Kebutuhan | Versi | Status |
|-----------|-------|--------|
| Python | >= 3.8 (teruji 3.15) | Modul `http.server`, `sqlite3`, `json` — bawaan Python |
| SQLite | bawaan modul `sqlite3` Python | Tidak perlu server database terpisah |
| Bootstrap | 5.3.3 | Di-vendor di `assets/css` & `assets/js` |
| Bootstrap Icons | 1.11.3 | Di-vendor di `assets/css` + `assets/css/fonts` |

## Perintah

```bash
# 1. Pasang / verifikasi dependensi (tanpa sudo)
./install_deps.sh

# 2. Jalankan aplikasi
./run_local.sh
# atau: PORT=8080 ./run_local.sh
```

Buka <http://localhost:8000/> lalu login dengan username `admin` atau `guru`
dan password bebas (mode demo).

## Mode PHP/MySQL (opsional, sesuai PRD)

Folder ini tetap memuat source PHP (`index.php`, `api.php`, `controllers/`,
`config.php`) yang memakai SQLite melalui ekstensi PHP `sqlite3`. Untuk
menjalankannya dibutuhkan paket sistem (perlu akses root):

```bash
sudo dnf install php-cli php-sqlite3
php -S localhost:8001 index.php
```

Catatan: jalur utama yang sudah diverifikasi berjalan di mesin ini adalah
`run_server.py` (Python), karena PHP belum terpasang dan tidak ada akses sudo.
