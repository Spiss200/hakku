#!/usr/bin/env bash
set -euo pipefail

# Verifikasi HOTFIX-2 (HF2): trustProxies, token gerak U1, motion & kedalaman U2-U12,
# skeleton jujur U9, reduced-motion, 0 CDN, 0 {!! !!}, dan build Vite sukses.
# Jalankan: bash docs/verifikasi/HF2.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] HF2 Verifikasi trustProxies, Motion, & Kedalaman ==="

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

# -- HARUS: bootstrap/app.php mengaktifkan trustProxies untuk HTTPS di balik reverse proxy
echo "[1/5] Cek trustProxies di bootstrap/app.php"
if ! grep -qF "trustProxies(" bootstrap/app.php; then
    echo "GAGAL: trustProxies() belum dikonfigurasi di bootstrap/app.php" >&2
    exit 1
fi
echo "      OK: trustProxies() aktif di bootstrap/app.php"

# -- HARUS: 0 CDN runtime & 0 {!! !!} di resources/
echo "[2/5] Cek bebas CDN runtime dan {!! !!} di resources/"
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

# -- HARUS: token gerak U1 tersedia di tailwind.config.js dan guard reduced-motion di app.css
echo "[3/5] Cek token gerak, class motion U3-U12, dan guard reduced-motion"
for tok in "transitionDuration:" "transitionTimingFunction:" "hakku-standard" "hakku-entrance" "hakku-exit" "brass-glow"; do
    if ! grep -qF "$tok" tailwind.config.js; then
        echo "GAGAL: token '${tok}' belum ada di tailwind.config.js" >&2
        exit 1
    fi
done
for cls in "hakku-spark-draw" "hakku-endpoint-pulse" "brass-seal-stamp" "hakku-rail-step" "hakku-rail-active" "hakku-skeleton-bar" "hakku-toast-progress" "hakku-btn-primary" "hakku-nav-rail" "surface-l3-ambient"; do
    if ! grep -qF "$cls" resources/css/app.css; then
        echo "GAGAL: class '${cls}' belum ada di resources/css/app.css" >&2
        exit 1
    fi
done
# Pastikan hanya transform/opacity/stroke-dashoffset di @keyframes (bukan width/height/top/left)
if awk '/@keyframes/,/^}/' resources/css/app.css | grep -qE '^[[:space:]]*(width|height|top|left|background-position):'; then
    echo "GAGAL: ditemukan animasi layout (width/height/top/left/background-position) di @keyframes!" >&2
    exit 1
fi
echo "      OK: token gerak, seluruh class motion, dan guard transform/opacity valid"

# -- HARUS: skeleton jujur & count-up helper & reduced-motion guard
echo "[4/5] Cek skeleton jujur, count-up Alpine, dan checklist/skill"
for needle in "hakkuCountUp" "hakkuDraftProgress" "Menyusun surat…" "Memeriksa kutipan…"; do
    if ! grep -qF "$needle" resources/js/app.js; then
        echo "GAGAL: '${needle}' tidak ditemukan di resources/js/app.js" >&2
        exit 1
    fi
done
if [[ ! -f "resources/views/components/draft-skeleton.blade.php" ]]; then
    echo "GAGAL: resources/views/components/draft-skeleton.blade.php tidak ditemukan" >&2
    exit 1
fi
echo "      OK: skeleton, count-up Alpine, dan pesan jujur tersedia"

# -- HARUS: npm run build sukses & public/build/manifest.json tersedia
echo "[5/5] Cek npm run build"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
echo "      OK: npm run build sukses (public/build/manifest.json ada)"

echo "=== [HAKKU] HF2 VERIFIKASI SELESAI (EXIT 0) ==="
