#!/usr/bin/env bash
# Uji alur utama API melalui HTTP. Aman dijalankan berulang kali:
# data uji dibuat lalu dihapus lagi di akhir. Butuh curl + python3.
set -euo pipefail

BASE="${BASE:-http://localhost}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
ADMIN_JAR="$TMP/admin.txt"
GURU_JAR="$TMP/guru.txt"
OUT="$TMP/out.json"
NISN="$(date +%s)"

fail() { echo "FAIL: $*" >&2; exit 1; }
token() {
    curl -fsS -b "$1" -c "$1" "$BASE/api/auth/status" \
        | python3 -c 'import json,sys; print(json.load(sys.stdin)["csrf_token"])'
}
field() {
    python3 -c "import json,sys; data=json.load(sys.stdin); print($1)" < "$OUT"
}
request() {
    local jar="$1" method="$2" path="$3" data="${4:-}" expected="$5" code
    local args=(-s -b "$jar" -c "$jar" -X "$method" -o "$OUT" -w '%{http_code}')
    if [ "$method" != "GET" ]; then args+=(-H "X-CSRF-Token: $ADMIN_TOKEN"); fi
    if [ -n "$data" ]; then args+=(-H 'Content-Type: application/json' --data "$data"); fi
    code="$(curl "${args[@]}" "$BASE$path")"
    [ "$code" = "$expected" ] || fail "$method $path: expected $expected, got $code — $(cat "$OUT")"
}

echo "== Smoke test SIPPSES: $BASE =="
curl -fsS -c "$ADMIN_JAR" "$BASE/api/auth/status" >/dev/null || fail "API tidak merespons"
ADMIN_TOKEN="$(token "$ADMIN_JAR")"

echo ".. CSRF wajib untuk login"
code="$(curl -s -b "$ADMIN_JAR" -X POST -H 'Content-Type: application/json' \
    --data '{"username":"admin","password":"admin123"}' -o "$OUT" -w '%{http_code}' \
    "$BASE/api/auth/login")"
[ "$code" = "403" ] || fail "login tanpa CSRF harus 403, got $code"

echo ".. login admin"
request "$ADMIN_JAR" POST /api/auth/login '{"username":"admin","password":"admin123"}' 200
[ "$(field "data['success']")" = "True" ] || fail "login admin gagal"

echo ".. tambah siswa uji (NISN $NISN)"
request "$ADMIN_JAR" POST /api/students \
    "{\"nisn\":\"$NISN\",\"nama\":\"Siswa Smoke Test\",\"asal_sekolah\":\"SMP Uji Smoke\",\"nilai_ujian\":80,\"nilai_raport\":90}" 201
ID="$(field "data['student']['id']")"

echo ".. riwayat perhitungan siswa"
request "$ADMIN_JAR" GET "/api/students/$ID/logs" "" 200
[ "$(field "len(data['logs'])")" -ge 1 ] || fail "calculation_logs belum tercatat"

echo ".. edit siswa + hitung ulang"
request "$ADMIN_JAR" PUT "/api/students/$ID" \
    "{\"nisn\":\"$NISN\",\"nama\":\"Siswa Smoke Test Edit\",\"asal_sekolah\":\"SMP Uji Smoke\",\"nilai_ujian\":90,\"nilai_raport\":95}" 200

echo ".. audit log mencatat edit"
request "$ADMIN_JAR" GET /api/audit?limit=10 "" 200
field "[x['action'] for x in data['logs']]" | grep -q student_update || fail "audit student_update tidak ditemukan"

echo ".. validasi bobot kriteria menolak update sebagian"
request "$ADMIN_JAR" POST /api/criteria '{"items":[{"id":1,"bobot":1}]}' 422

echo ".. hak akses guru (tidak boleh hapus)"
curl -fsS -c "$GURU_JAR" "$BASE/api/auth/status" >/dev/null
GURU_TOKEN="$(token "$GURU_JAR")"
code="$(curl -s -b "$GURU_JAR" -X POST -H "X-CSRF-Token: $GURU_TOKEN" -H 'Content-Type: application/json' \
    --data '{"username":"guru","password":"guru123"}' -o "$OUT" -w '%{http_code}' \
    "$BASE/api/auth/login")"
[ "$code" = "200" ] || fail "login guru gagal ($code)"
ADMIN_TOKEN="$GURU_TOKEN"
request "$GURU_JAR" DELETE /api/students/1 "" 403

echo ".. hapus siswa uji"
ADMIN_TOKEN="$(token "$ADMIN_JAR")"
request "$ADMIN_JAR" DELETE "/api/students/$ID" "" 200

echo ".. halaman publik merespons"
for path in / /login /dashboard /input /ranking /asal-sekolah /riwayat; do
    code="$(curl -s -o /dev/null -w '%{http_code}' "$BASE$path")"
    [ "$code" = "200" ] || fail "GET $path: expected 200, got $code"
done

echo "SMOKE OK — login, CSRF, CRUD, audit, RBAC, dan halaman utama berfungsi."
