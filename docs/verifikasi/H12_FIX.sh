#!/usr/bin/env bash
set -euo pipefail

# Uji negatif untuk H12.sh (anti hijau-palsu).
# Membuktikan:
# 1) Label lama di baris yang SAMA dengan `$case->tool_log` HARUS gagal.
# 2) Direktori target yang hilang (grep exit status >= 2) HARUS gagal.
# 3) Hanya ekspresi `$case->tool_log` tanpa label lama HARUS lulus.
# Seluruh fixture sementara dibersihkan otomatis saat keluar.

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/hakku-h12-fix.XXXXXX")"
trap 'rm -rf "$TMP_DIR"' EXIT

echo "=== [HAKKU] H12_FIX Uji Negatif Skrip Verifikasi H12.sh ==="

# Siapkan struktur fixture dasar yang bersih
mkdir -p "$TMP_DIR/clean/views/auth"
echo '<x-agent-log :logs="$case->tool_log ?? []" />' > "$TMP_DIR/clean/views/ok.blade.php"
echo '<button>Masuk</button>' > "$TMP_DIR/clean/views/auth/login.blade.php"

# -- HARUS: fixture bersih yang hanya berisi $case->tool_log LULUS (exit 0)
echo "[1/3] Fixture bersih dengan \$case->tool_log saja"
if H12_VIEWS_DIR="$TMP_DIR/clean/views" \
   H12_AUTH_DIR="$TMP_DIR/clean/views/auth" \
   H12_RESOURCES_DIR="$TMP_DIR/clean" \
   H12_SKIP_BUILD=1 \
   bash docs/verifikasi/H12.sh >/dev/null 2>&1; then
    echo "      OK: fixture bersih lulus"
else
    echo "GAGAL: fixture bersih seharusnya lulus!" >&2
    exit 1
fi

# -- HARUS: label lama di baris yang SAMA dengan $case->tool_log GAGAL (exit != 0)
echo "[2/3] Uji negatif: label lama di baris yang sama dengan \$case->tool_log"
mkdir -p "$TMP_DIR/dirty/views/auth"
echo '<x-agent-log :logs="$case->tool_log ?? []" title="Log Agen" />' > "$TMP_DIR/dirty/views/bad.blade.php"
echo '<button>Masuk</button>' > "$TMP_DIR/dirty/views/auth/login.blade.php"

if H12_VIEWS_DIR="$TMP_DIR/dirty/views" \
   H12_AUTH_DIR="$TMP_DIR/dirty/views/auth" \
   H12_RESOURCES_DIR="$TMP_DIR/dirty" \
   H12_SKIP_BUILD=1 \
   bash docs/verifikasi/H12.sh >/dev/null 2>&1; then
    echo "GAGAL: H12.sh hijau palsu! Label lama di baris \$case->tool_log lolos." >&2
    exit 1
else
    echo "      OK: H12.sh menolak label lama meski satu baris dengan \$case->tool_log"
fi

# -- HARUS: direktori target hilang (grep exit >= 2) GAGAL (exit != 0)
echo "[3/3] Uji negatif: direktori target hilang"
if H12_VIEWS_DIR="$TMP_DIR/tidak-ada" \
   H12_AUTH_DIR="$TMP_DIR/tidak-ada/auth" \
   H12_RESOURCES_DIR="$TMP_DIR/tidak-ada" \
   H12_SKIP_BUILD=1 \
   bash docs/verifikasi/H12.sh >/dev/null 2>&1; then
    echo "GAGAL: H12.sh hijau palsu! Direktori hilang lolos." >&2
    exit 1
else
    echo "      OK: H12.sh menolak direktori target yang hilang"
fi

echo "=== [HAKKU] H12_FIX SELESAI (EXIT 0) ==="
