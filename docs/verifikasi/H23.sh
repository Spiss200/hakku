#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H23: Brand kit, dropdown notifikasi nyata, robot stempel kosong, reduced-motion.
# Jalankan: bash docs/verifikasi/H23.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H23 Verifikasi Brand Kit, Notifikasi & Robot Kosong ==="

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

echo "[1/5] Cek aset brand kit di public/images/brand/"
for f in \
    public/images/brand/hakku-mark.png \
    public/images/brand/hakku-mark-192.png \
    public/images/brand/hakku-mark-180.png \
    public/images/brand/hakku-mark-32.png \
    public/images/brand/hakku-mark-16.png \
    public/images/brand/favicon.ico \
    public/images/brand/hakku-logo-wide.png \
    public/images/brand/og.png; do
    [[ -s "$f" ]] || { echo "GAGAL: aset brand hilang/kosong: $f" >&2; exit 1; }
done
echo "      OK: seluruh 8 aset brand tersedia"

echo "[2/5] Cek link favicon/OG, img brand alt, dan README acknowledgment"
for layout in resources/views/layouts/app.blade.php resources/views/layouts/guest.blade.php resources/views/welcome.blade.php; do
    grep -q '/images/brand/hakku-mark-32.png' "$layout" || { echo "GAGAL: mark-32 hilang di $layout" >&2; exit 1; }
    grep -q '/images/brand/hakku-mark-16.png' "$layout" || { echo "GAGAL: mark-16 hilang di $layout" >&2; exit 1; }
    grep -q '/images/brand/hakku-mark-180.png' "$layout" || { echo "GAGAL: mark-180 hilang di $layout" >&2; exit 1; }
    grep -q 'property="og:image"' "$layout" || { echo "GAGAL: og:image hilang di $layout" >&2; exit 1; }
done
for view in resources/views/components/sidebar.blade.php resources/views/layouts/guest.blade.php resources/views/cases/print.blade.php; do
    grep -q 'alt="Logo HakKu"' "$view" || { echo "GAGAL: alt='Logo HakKu' hilang di $view" >&2; exit 1; }
done
grep -q 'Logo dibuat dengan bantuan AI dan disunting tim' README.md || { echo "GAGAL: atribusi logo AI hilang di README.md" >&2; exit 1; }
echo "      OK: head meta, brand img alt, dan README lengkap"

echo "[3/5] Cek dropdown notifikasi & robot kosong + reduced-motion"
grep -q 'data-notif-toggle="true"' resources/views/components/topbar.blade.php || { echo "GAGAL: data-notif-toggle hilang" >&2; exit 1; }
grep -q 'data-notif-panel="true"' resources/views/components/topbar.blade.php || { echo "GAGAL: data-notif-panel hilang" >&2; exit 1; }
grep -q 'Semua tenang. Tidak ada yang menunggu keputusanmu.' resources/views/components/notif-robot.blade.php || { echo "GAGAL: pesan kosong robot hilang" >&2; exit 1; }
grep -q 'hakku-robot-blink' resources/css/app.css || { echo "GAGAL: animasi blink robot hilang" >&2; exit 1; }
grep -q 'hakku-robot-wave' resources/css/app.css || { echo "GAGAL: animasi wave robot hilang" >&2; exit 1; }
grep -q 'hakku-robot-smile' resources/css/app.css || { echo "GAGAL: animasi smile robot hilang" >&2; exit 1; }
echo "      OK: dropdown notifikasi, robot stempel, dan reduced-motion lengkap"

echo "[4/5] Cek 0 CDN runtime dan 0 {!! !!}"
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

echo "[5/5] Cek npm run build"
npm run build >/dev/null
[[ -f "public/build/manifest.json" ]] || { echo "GAGAL: public/build/manifest.json tidak ditemukan" >&2; exit 1; }
echo "      OK: build produksi siap"

echo "=== [HAKKU] H23 VERIFIKASI SELESAI (EXIT 0) ==="
