#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H21: Topbar sticky saat scroll, overflow-x-clip, scroll-padding-top, urutan z-index.
# Jalankan: bash docs/verifikasi/H21.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H21 Verifikasi Topbar Sticky ==="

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

echo "[1/5] Cek ancestor overflow-x-clip (bukan overflow-x-hidden) di layout & app.css"
check_absent "overflow-x-hidden di layouts & app.css" 'overflow-x-hidden' \
    resources/views/layouts/app.blade.php \
    resources/views/layouts/guest.blade.php \
    resources/css/app.css
grep -q 'overflow-x-clip' resources/views/layouts/app.blade.php || { echo "GAGAL: overflow-x-clip hilang di app.blade.php" >&2; exit 1; }
grep -q 'overflow-x-clip' resources/views/layouts/guest.blade.php || { echo "GAGAL: overflow-x-clip hilang di guest.blade.php" >&2; exit 1; }
echo "      OK: layout app/guest & app.css memakai overflow-x-clip"

echo "[2/5] Cek atribut sticky, Alpine scrolled, dan bayangan topbar"
TOPBAR="resources/views/components/topbar.blade.php"
grep -q 'data-topbar="true"' "$TOPBAR" || { echo "GAGAL: data-topbar hilang" >&2; exit 1; }
grep -q 'sticky top-0' "$TOPBAR" || { echo "GAGAL: sticky top-0 hilang" >&2; exit 1; }
grep -q 'topbar-scrolled' "$TOPBAR" || { echo "GAGAL: class topbar-scrolled hilang di topbar" >&2; exit 1; }
grep -q 'window.scrollY > 8' "$TOPBAR" || { echo "GAGAL: listener scrollY > 8 hilang di topbar" >&2; exit 1; }
grep -q 'scroll-padding-top' resources/css/app.css || { echo "GAGAL: scroll-padding-top hilang di app.css" >&2; exit 1; }
grep -q '\.topbar-scrolled' resources/css/app.css || { echo "GAGAL: .topbar-scrolled hilang di app.css" >&2; exit 1; }
grep -q 'header\[data-topbar\]' resources/css/app.css || { echo "GAGAL: reduced-motion guard header[data-topbar] hilang" >&2; exit 1; }
echo "      OK: topbar sticky, scroll-padding-top, .topbar-scrolled, dan reduced-motion valid"

echo "[3/5] Cek urutan lapisan z-index (topbar < drawer/overlay < modal < toast)"
php -r '
function zval(string $file, string $pattern): int {
    $src = file_get_contents($file);
    if (!preg_match($pattern, $src, $m)) {
        fwrite(STDERR, "GAGAL: pola tidak ditemukan di $file\n");
        exit(1);
    }
    if (preg_match("/\bz-\[(\d+)\]/", $m[0], $zm)) return (int) $zm[1];
    if (preg_match("/\bz-(\d+)\b/", $m[0], $zm)) return (int) $zm[1];
    fwrite(STDERR, "GAGAL: z-index tidak ditemukan di $file\n");
    exit(1);
}
$top = zval("resources/views/components/topbar.blade.php", "/data-topbar=\"true\"[\s\S]*?\sclass=\"[^\"]*\"/");
$ovl = zval("resources/views/layouts/app.blade.php", "/x-show=\"sidebarOpen\"[\s\S]*?role=\"dialog\"/");
$drw = zval("resources/views/components/drawer.blade.php", "/x-show=\"open\"[\s\S]*?role=\"dialog\"/");
$mod = zval("resources/views/components/modal.blade.php", "/x-show=\"show\"[\s\S]*?role=\"dialog\"/");
$tst = zval("resources/views/components/toast.blade.php", "/role=\"status\"[\s\S]*?>/");
if (!($top < $ovl && $top < $drw && $drw < $mod && $mod < $tst)) {
    fwrite(STDERR, "GAGAL: urutan z-index invalid (topbar=$top, overlay=$ovl, drawer=$drw, modal=$mod, toast=$tst)\n");
    exit(1);
}
echo "      OK: urutan z-index valid (topbar=$top < overlay=$ovl/drawer=$drw < modal=$mod < toast=$tst)\n";
'

echo "[4/5] Cek 0 CDN runtime dan 0 {!! !!}"
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/

echo "[5/5] Cek npm run build"
npm run build >/dev/null
[[ -f "public/build/manifest.json" ]] || { echo "GAGAL: public/build/manifest.json tidak ditemukan" >&2; exit 1; }
echo "      OK: build produksi siap"

echo "=== [HAKKU] H21 VERIFIKASI SELESAI (EXIT 0) ==="
