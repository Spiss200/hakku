#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H19: Audit desain (skill Emil + OVERRIDES), pemeriksaan peramban nyata (Playwright),
# screenshot 5 lebar + 390x640, 0 CDN, 0 {!! !!}, font terkunci tidak berubah.
# Jalankan: bash docs/verifikasi/H19.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H19 Verifikasi Audit Desain & Peramban Nyata ==="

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

# -- HARUS: skill auditor terpasang & OVERRIDES.md + DESIGN_AUDIT.md tersedia
echo "[1/5] Cek skill design-audit, OVERRIDES.md, dan docs/DESIGN_AUDIT.md"
for f in \
    ".agents/skills/design-audit/OVERRIDES.md" \
    ".agents/skills/design-audit/emil-design-eng/SKILL.md" \
    ".agents/skills/design-audit/break-ui/SKILL.md" \
    ".agents/skills/design-audit/mobile-native/SKILL.md" \
    "docs/DESIGN_AUDIT.md" \
    "e2e/visual.spec.ts" \
    "playwright.config.ts"; do
    if [[ ! -s "$f" ]]; then
        echo "GAGAL: file wajib H19 tidak ditemukan/kosong: $f" >&2
        exit 1
    fi
done
echo "      OK: skill design-audit, OVERRIDES, DESIGN_AUDIT, dan konfigurasi Playwright lengkap"

# -- HARUS: font terkunci tidak berubah, 0 CDN runtime, 0 {!! !!}
echo "[2/5] Cek kunci identitas font, 0 CDN, dan 0 {!! !!}"
check_absent "referensi font lama/terlarang" 'fraunces|plus-jakarta|plus_jakarta|jetbrains|caveat' resources/ tailwind.config.js
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/
for font in "'Newsreader'" "'IBM Plex Sans'" "'IBM Plex Mono'"; do
    if ! grep -qF "$font" tailwind.config.js; then
        echo "GAGAL: font terkunci ${font} hilang dari tailwind.config.js" >&2
        exit 1
    fi
done
echo "      OK: Newsreader, IBM Plex Sans, dan IBM Plex Mono tetap terkunci"

# -- HARUS: npm run build sukses sebelum Playwright
echo "[3/5] Cek npm run build"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan" >&2
    exit 1
fi
echo "      OK: build produksi siap"

# -- HARUS: npm run test:e2e (Playwright Chromium nyata) EXIT 0
echo "[4/5] Menjalankan npm run test:e2e (Playwright Chromium nyata)"
npm run test:e2e

# -- HARUS: screenshot 5 lebar + 390x640 tersedia untuk kelima halaman
echo "[5/5] Cek screenshot di docs/screenshots/ (5 halaman x 6 viewport)"
MISSING=0
for page in welcome login dashboard cases-index cases-show; do
    for vp in 320 360 390 768 1280 390x640; do
        shot="docs/screenshots/${page}-${vp}.png"
        if [[ ! -s "$shot" ]]; then
            echo "GAGAL: screenshot tidak ada/kosong: $shot" >&2
            MISSING=$((MISSING + 1))
        fi
    done
done
if [[ $MISSING -gt 0 ]]; then
    exit 1
fi
echo "      OK: seluruh 30 screenshot tersedia di docs/screenshots/"

echo "=== [HAKKU] H19 VERIFIKASI SELESAI (EXIT 0) ==="
