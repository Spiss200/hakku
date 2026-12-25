#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H10: Higienitas repo (bebas CDN runtime, bebas {!! !!}, bebas rahasia,
# kelengkapan .env.example terhadap config/hakku.php, dan build Vite sukses).
# Jalankan: bash docs/verifikasi/H10.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H10 Verifikasi Higienitas Repo ==="

# -- HARUS: tidak ada referensi CDN runtime di resources/
echo "[1/5] Cek bebas CDN runtime di resources/"
if grep -rnE 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/; then
    echo "GAGAL: ditemukan referensi CDN runtime di resources/!" >&2
    exit 1
fi
echo "      OK: 0 referensi CDN runtime di resources/"

# -- HARUS: tidak ada {!! !!} di seluruh resources/
echo "[2/5] Cek bebas {!! !!} di resources/"
if grep -rn '{!!' resources/; then
    echo "GAGAL: ditemukan {!! !!} di resources/!" >&2
    exit 1
fi
echo "      OK: 0 penggunaan {!! !!} di resources/"

# -- HARUS: tidak ada file .env atau pola kunci rahasia ter-commit di git
echo "[3/5] Cek tidak ada rahasia ter-commit di indeks git"
if git ls-files --error-unmatch .env >/dev/null 2>&1; then
    echo "GAGAL: file .env ikut ter-commit di git!" >&2
    exit 1
fi
SECRET_HITS="$(git grep -nE '(sk-[A-Za-z0-9]{20,}|gsk_[A-Za-z0-9]{20,}|ghp_[A-Za-z0-9]{20,}|AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY-----)' -- . ':!docs/verifikasi/H10.sh' || true)"
if [[ -n "$SECRET_HITS" ]]; then
    echo "GAGAL: ditemukan pola rahasia pada file ter-commit:" >&2
    echo "$SECRET_HITS" >&2
    exit 1
fi
echo "      OK: .env tidak ter-commit dan 0 pola rahasia ditemukan"

# -- HARUS: seluruh kunci env() yang dibaca config/hakku.php ada di .env.example
echo "[4/5] Cek kelengkapan .env.example terhadap config/hakku.php"
php -r '
$cfgContent = file_get_contents("config/hakku.php");
$envExample = file_get_contents(".env.example");
preg_match_all("/env\(\x27([^\x27]+)\x27/", $cfgContent, $m);
$keys = array_values(array_unique($m[1] ?? []));
$missing = [];
foreach ($keys as $key) {
    if (!preg_match("/^" . preg_quote($key, "/") . "=/m", $envExample)) {
        $missing[] = $key;
    }
}
if ($missing !== []) {
    fwrite(STDERR, "GAGAL: kunci config/hakku.php belum ada di .env.example: " . implode(", ", $missing) . "\n");
    exit(1);
}
echo "      OK: seluruh " . count($keys) . " kunci config/hakku.php terdaftar di .env.example\n";
'

# -- HARUS: npm run build sukses menghasilkan manifest.json
echo "[5/5] Cek npm run build"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
echo "      OK: npm run build sukses (public/build/manifest.json ada)"

echo "=== [HAKKU] H10 VERIFIKASI SELESAI (EXIT 0) ==="
