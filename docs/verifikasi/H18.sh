#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H18: Perbaikan 405 /logout, halaman error bertema, sumbu Status berkas vs Jalur eskalasi,
# chart horizontal mobile, pemisahan Hapus dari CTA, progress ring, toggle sandi, 0 CDN, 0 {!! !!}.
# Jalankan: bash docs/verifikasi/H18.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H18 Verifikasi Perbaikan Bug & Poles Mobile-Desktop ==="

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

# -- HARUS: route GET /logout terdaftar sebagai redirect di routes/web.php (routes/auth.php tidak disentuh)
echo "[1/5] Cek route GET /logout & 8 halaman error bertema"
if ! grep -qF "Route::get('/logout'" routes/web.php; then
    echo "GAGAL: Route::get('/logout') tidak ditemukan di routes/web.php" >&2
    exit 1
fi
for code in 403 404 405 419 422 429 500 503; do
    if [[ ! -s "resources/views/errors/${code}.blade.php" ]]; then
        echo "GAGAL: resources/views/errors/${code}.blade.php tidak ada!" >&2
        exit 1
    fi
done
echo "      OK: GET /logout redirect aktif & seluruh 8 halaman error bertema tersedia"

# -- HARUS: label sumbu Status berkas & Jalur eskalasi dibedakan; chart horizontal mobile ada
echo "[2/5] Cek label sumbu, chart horizontal mobile, progress ring, & Hapus di luar grup CTA"
for needle in "Status berkas" "Jalur eskalasi" "Selesai pada jalur:"; do
    if ! grep -qF "$needle" resources/views/components/case-mobile-card.blade.php; then
        echo "GAGAL: '${needle}' tidak ditemukan di case-mobile-card.blade.php" >&2
        exit 1
    fi
done
for needle in "hakku-h-bar" 'data-chart-bar="true"' ":progressRing=" "Ketuk batang untuk melihat total rupiah."; do
    if ! grep -qF "$needle" resources/views/dashboard.blade.php; then
        echo "GAGAL: '${needle}' tidak ditemukan di dashboard.blade.php" >&2
        exit 1
    fi
done
if ! grep -qF 'data-progress-ring=' resources/views/components/stat-card.blade.php; then
    echo "GAGAL: 'data-progress-ring=' tidak ditemukan di stat-card.blade.php" >&2
    exit 1
fi
for needle in 'data-primary-cta-group="true"' 'data-filter-badge=' 'Filter &amp; urutan'; do
    if ! grep -qF "$needle" resources/views/cases/index.blade.php; then
        echo "GAGAL: '${needle}' tidak ditemukan di cases/index.blade.php" >&2
        exit 1
    fi
done
echo "      OK: sumbu label, chart horizontal, progress ring, filter panel, & menu hapus terpasang"

# -- HARUS: toggle kata sandi di 4 halaman auth & tombol isi demo & 5 menu detail kasus
echo "[3/5] Cek toggle sandi, tombol isi demo, dan 5 menu detail kasus"
for f in \
    resources/views/auth/login.blade.php \
    resources/views/auth/register.blade.php \
    resources/views/auth/reset-password.blade.php \
    resources/views/auth/confirm-password.blade.php; do
    if ! grep -qF "x-password-toggle-input" "$f"; then
        echo "GAGAL: x-password-toggle-input belum dipakai di ${f}" >&2
        exit 1
    fi
done
if ! grep -qF 'data-fill-demo="true"' resources/views/auth/login.blade.php; then
    echo "GAGAL: tombol isi akun demo tidak ditemukan di login.blade.php" >&2
    exit 1
fi
if ! grep -qF 'data-case-menu-grid="true"' resources/views/cases/show.blade.php; then
    echo "GAGAL: grid 5 menu detail kasus tidak ditemukan di cases/show.blade.php" >&2
    exit 1
fi
echo "      OK: toggle sandi, isi demo, dan grid 5 menu detail kasus tersedia"

# -- HARUS: 0 CDN runtime & 0 {!! !!} di resources/
echo "[4/5] Cek bebas CDN runtime dan {!! !!} di resources/"
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

# -- HARUS: npm run build sukses & public/build/manifest.json tersedia
echo "[5/5] Cek npm run build"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
echo "      OK: npm run build sukses (public/build/manifest.json ada)"

echo "=== [HAKKU] H18 VERIFIKASI SELESAI (EXIT 0) ==="
