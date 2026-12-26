#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H15: Perbaikan visibilitas grafik batang, ritme vertikal, sparkline jujur,
# dan parity halaman auth & landing terhadap design system H14.
# Jalankan: bash docs/verifikasi/H15.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H15 Verifikasi Grafik, Ritme Vertikal, & Parity Auth ==="

check_absent() {
    local label="$1"
    local pattern="$2"
    local target="$3"
    local out=""
    local rc=0

    set +e
    out="$(grep -rnE "$pattern" "$target" 2>&1)"
    rc=$?
    set -e

    if [[ $rc -ge 2 ]]; then
        echo "GAGAL: error grep saat cek ${label} di ${target} (exit ${rc}): $out" >&2
        exit 1
    fi
    if [[ $rc -eq 0 ]]; then
        echo "GAGAL: ditemukan ${label} di ${target}:" >&2
        echo "$out" >&2
        exit 1
    fi
    echo "      OK: 0 temuan ${label} di ${target}"
}

# -- HARUS: 0 CDN runtime & 0 {!! !!} di resources/
echo "[1/5] Cek bebas CDN runtime dan {!! !!} di resources/"
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

# -- HARUS: tidak ada scaleY(0 / scaleY(.08) atau h-22 yang menyembunyikan grafik/SVG
echo "[2/5] Cek tidak ada animasi scaleY(0) atau class h-22"
check_absent "scaleY collapse pada CSS" 'scaleY\(0(\.[0-9]+)?\)' resources/css/
check_absent "class h-22 non-standar" '\bh-22\b' resources/views/

# -- HARUS: dashboard memuat data-chart-bar, items-start, dan keadaan jujur "Belum ada tren"
echo "[3/5] Cek perbaikan grafik, ritme bento, dan sparkline jujur di dashboard"
for needle in 'data-chart-bar="true"' 'items-start' 'Belum ada tren'; do
    if ! grep -qF "$needle" resources/views/dashboard.blade.php; then
        echo "GAGAL: '${needle}' tidak ditemukan di resources/views/dashboard.blade.php" >&2
        exit 1
    fi
done
echo "      OK: data-chart-bar, items-start, dan sparkline jujur ditemukan"

# -- HARUS: layout guest, welcome, dan 6 auth views memakai token H14 (surface-l3/bg-brass2/min-h-[46px])
echo "[4/5] Cek parity token H14 pada auth views & landing"
for file in \
    resources/views/layouts/guest.blade.php \
    resources/views/welcome.blade.php; do
    for tok in "surface-l3" "brass-seal" "bg-brass2"; do
        if ! grep -qF "$tok" "$file"; then
            echo "GAGAL: '${tok}' tidak ditemukan di ${file}" >&2
            exit 1
        fi
    done
done
for file in \
    resources/views/auth/login.blade.php \
    resources/views/auth/register.blade.php \
    resources/views/auth/forgot-password.blade.php \
    resources/views/auth/reset-password.blade.php \
    resources/views/auth/confirm-password.blade.php \
    resources/views/auth/verify-email.blade.php; do
    for tok in "bg-brass2" "min-h-[46px]" "text-h1"; do
        if ! grep -qF "$tok" "$file"; then
            echo "GAGAL: '${tok}' tidak ditemukan di ${file}" >&2
            exit 1
        fi
    done
done
echo "      OK: landing, layout guest, dan 6 auth views selaras dengan design system H14"

# -- HARUS: npm run build sukses & public/build/manifest.json tersedia
echo "[5/5] Cek build Vite"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
echo "      OK: npm run build sukses (public/build/manifest.json ada)"

echo "=== [HAKKU] H15 VERIFIKASI SELESAI (EXIT 0) ==="
