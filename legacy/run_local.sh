#!/usr/bin/env bash
# Jalankan SIPPSES secara lokal memakai Python standard library.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

if ! command -v python3 >/dev/null 2>&1; then
  echo "ERROR: python3 tidak ditemukan. Jalankan ./install_deps.sh terlebih dahulu." >&2
  exit 1
fi

export PORT="${PORT:-8000}"
echo "Menjalankan SIPPSES di http://localhost:${PORT}/"
exec python3 run_server.py
