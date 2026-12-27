#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H16.0: Penggantian tipografi ke Bitter + Public Sans + Courier Prime
# (0 referensi font lama, 0 Caveat, font baru terdaftar, badan surat font-mono, build sukses).
# Jalankan: bash docs/verifikasi/H16.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H16.0 Verifikasi Tipografi Berkas & Surat Resmi ==="

check_absent() {
    local label="$1"
    local pattern="$2"
    shift 2
    local out=""
    local rc=0

    set +e
    out="$(grep -rniE "$pattern" "$@" 2>&1)"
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

# -- HARUS: 0 referensi fraunces / plus-jakarta / jetbrains / caveat di resources/, tailwind.config.js, package.json
echo "[1/4] Cek 0 referensi font lama & caveat"
check_absent "font lama (fraunces/plus-jakarta/jetbrains/caveat)" 'fraunces|plus[- ]jakarta|jetbrains|caveat' resources/ tailwind.config.js package.json

# -- HARUS: font baru & fallback terdaftar di resources/js/app.js, tailwind.config.js, dan package.json
echo "[2/4] Cek impor & konfigurasi Bitter, Public Sans, Courier Prime"
for needle in \
    "@fontsource/bitter/600.css" \
    "@fontsource/bitter/700.css" \
    "@fontsource/public-sans/400.css" \
    "@fontsource/public-sans/500.css" \
    "@fontsource/public-sans/600.css" \
    "@fontsource/public-sans/700.css" \
    "@fontsource/courier-prime/400.css" \
    "@fontsource/courier-prime/400-italic.css" \
    "@fontsource/courier-prime/700.css" \
    "@fontsource/courier-prime/700-italic.css"; do
    if ! grep -qF "$needle" resources/js/app.js; then
        echo "GAGAL: import '${needle}' tidak ditemukan di resources/js/app.js" >&2
        exit 1
    fi
done

for needle in "'Bitter'" "'Zilla Slab'" "'Public Sans'" "'IBM Plex Sans'" "'Courier Prime'" "'IBM Plex Mono'"; do
    if ! grep -qF "$needle" tailwind.config.js; then
        echo "GAGAL: font '${needle}' tidak ditemukan di tailwind.config.js" >&2
        exit 1
    fi
done
echo "      OK: seluruh import weight & fallback fontFamily baru terdaftar"

# -- HARUS: badan surat pengaduan memakai font-mono tabular-nums dan 0 CDN / {!! !!}
echo "[3/4] Cek badan surat font-mono, bebas CDN, dan bebas {!! !!}"
if ! grep -qF 'font-mono tabular-nums' resources/views/components/letter.blade.php; then
    echo "GAGAL: badan surat di letter.blade.php wajib memakai font-mono tabular-nums" >&2
    exit 1
fi
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

# -- HARUS: npm run build sukses & public/build/manifest.json memuat woff2 font baru
echo "[4/4] Cek build Vite dan aset font self-host baru"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
for fam in bitter public-sans courier-prime; do
    if ! grep -qi "$fam" public/build/manifest.json; then
        echo "GAGAL: aset font '${fam}' tidak ditemukan di public/build/manifest.json" >&2
        exit 1
    fi
done
echo "      OK: npm run build sukses dan aset font bitter/public-sans/courier-prime ter-bundle"

echo "=== [HAKKU] H16.0 VERIFIKASI SELESAI (EXIT 0) ==="
