#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H17: Favicon & ikon PWA, token fungsional ala Primer,
# kartu mobile ala ResourceList, KPI triad, kepadatan tabel, dan build sukses.
# Jalankan: bash docs/verifikasi/H17.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H17 Verifikasi Favicon, Token Fungsional, & Kartu Mobile ==="

check_absent() {
    local label="$1"
    local pattern="$2"
    shift 2
    local out=""
    local rc=0

    set +e
    out="$(grep -rnE "$pattern" "$@" 2>&1)"
    rc=$?
    set -e

    if [[ $rc -ge 2 ]]; then
        echo "GAGAL: error grep saat cek ${label} (exit ${rc}): $out" >&2
        exit 1
    fi
    if [[ $rc -eq 0 ]]; then
        echo "GAGAL: ditemukan ${label}:" >&2
        echo "$out" >&2
        exit 1
    fi
    echo "      OK: 0 temuan ${label}"
}

# -- HARUS: aset favicon, PNG ikon hasil npm run icons, dan manifest tersedia di public/
echo "[1/5] Cek aset favicon, ikon PNG, dan manifest.webmanifest"
for f in \
    public/favicon.svg \
    public/favicon-32.png \
    public/apple-touch-icon.png \
    public/icon-192.png \
    public/icon-512.png \
    public/manifest.webmanifest \
    scripts/generate-icons.mjs; do
    if [[ ! -s "$f" ]]; then
        echo "GAGAL: file '$f' tidak ada atau kosong!" >&2
        exit 1
    fi
done
echo "      OK: seluruh 6 aset ikon/manifest + skrip generator tersedia"

# -- HARUS: 0 CDN runtime & 0 {!! !!} di resources/
echo "[2/5] Cek bebas CDN runtime dan {!! !!} di resources/"
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

# -- HARUS: token fungsional Primer terdaftar di tailwind.config.js
echo "[3/5] Cek token fungsional (fg/border/bg/accent/danger/success/warning) di tailwind.config.js"
for tok in "fg:" "border:" "bg:" "accent:" "danger:" "success:" "warning:" "sp1:" "sp10:"; do
    if ! grep -qF "$tok" tailwind.config.js; then
        echo "GAGAL: token semantik '${tok}' belum ada di tailwind.config.js" >&2
        exit 1
    fi
done
echo "      OK: seluruh token fungsional dan skala spasi semantik terdaftar"

# -- HARUS: kartu mobile ResourceList & KPI triad & favicon link terpasang
echo "[4/5] Cek komponen kartu mobile, KPI triad, dan tautan favicon di layout"
for needle in "'data-mobile-case-card' => 'true'" 'line-clamp-2' 'Tahap ' '(Sudah lewat)'; do
    if ! grep -qF "$needle" resources/views/components/case-mobile-card.blade.php; then
        echo "GAGAL: '${needle}' tidak ada di case-mobile-card.blade.php" >&2
        exit 1
    fi
done
if ! grep -qF 'data-kpi-triad="true"' resources/views/components/stat-card.blade.php; then
    echo "GAGAL: KPI triad tidak ada di stat-card.blade.php" >&2
    exit 1
fi
for layout in resources/views/layouts/app.blade.php resources/views/layouts/guest.blade.php resources/views/welcome.blade.php; do
    for link in "/favicon.svg" "/favicon-32.png" "/apple-touch-icon.png" "/manifest.webmanifest" "theme-color"; do
        if ! grep -qF "$link" "$layout"; then
            echo "GAGAL: '${link}' belum dirujuk di ${layout}" >&2
            exit 1
        fi
    done
done
echo "      OK: kartu mobile, KPI triad, dan metadata ikon lengkap di seluruh layout"

# -- HARUS: npm run build sukses & public/build/manifest.json tersedia
echo "[5/5] Cek npm run build"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
echo "      OK: npm run build sukses (public/build/manifest.json ada)"

echo "=== [HAKKU] H17 VERIFIKASI SELESAI (EXIT 0) ==="
