#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H14: Rombak visual (token baru di tailwind.config.js, 0 CDN, 0 {!! !!},
# tabular-nums pada nominal, segel kuningan, rail progres, dan build Vite sukses).
# Jalankan: bash docs/verifikasi/H14.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H14 Verifikasi Sistem Visual ==="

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

# -- HARUS: 0 referensi CDN runtime & 0 {!! !!} di resources/
echo "[1/5] Cek bebas CDN runtime dan {!! !!} di resources/"
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

# -- HARUS: token H14 tersedia di tailwind.config.js
echo "[2/5] Cek token visual H14 di tailwind.config.js"
for tok in "hairline:" "display:" "label:" "bento:" "section:" "card: '16px'" "ctrl: '11px'" "pill: '999px'"; do
    if ! grep -qF "$tok" tailwind.config.js; then
        echo "GAGAL: token '${tok}' belum ada di tailwind.config.js" >&2
        exit 1
    fi
done
echo "      OK: seluruh token tipografi, spasi, hairline, dan radius H14 tersedia"

# -- HARUS: kelas signature H14 (tabular-nums, surface-l3, brass-seal, rail progres) terpasang di views/
echo "[3/5] Cek kelas tanda tangan H14 di resources/views/"
for needle in "tabular-nums" "surface-l3" "brass-seal" "Progres berkas 7 tahap"; do
    if ! grep -rqF "$needle" resources/views/; then
        echo "GAGAL: '${needle}' tidak ditemukan di resources/views/" >&2
        exit 1
    fi
done
echo "      OK: tabular-nums, surface-l3, brass-seal, dan rail progres 7 tahap ditemukan"

# -- HARUS: docs/UI_CHECKLIST.md dan .agents/skills/hakku-ui/SKILL.md tersedia
echo "[4/5] Cek dokumentasi checklist manusia dan skill hakku-ui"
for doc in "docs/UI_CHECKLIST.md" ".agents/skills/hakku-ui/SKILL.md"; do
    if [[ ! -f "$doc" ]]; then
        echo "GAGAL: $doc tidak ditemukan!" >&2
        exit 1
    fi
done
echo "      OK: docs/UI_CHECKLIST.md dan .agents/skills/hakku-ui/SKILL.md ada"

# -- HARUS: npm run build sukses & public/build/manifest.json tersedia
echo "[5/5] Cek build Vite"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
echo "      OK: npm run build sukses (public/build/manifest.json ada)"

echo "=== [HAKKU] H14 VERIFIKASI SELESAI (EXIT 0) ==="
