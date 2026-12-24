#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H7: Build aset Vite/Tailwind v3, tanpa CDN runtime, tanpa {!! !!}, dan route UI 200
# Jalankan: bash docs/verifikasi/H7.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H7 Verifikasi UI & Design System ==="

# -- HARUS: hasil build Vite (manifest.json + aset font/css/js) tersedia
echo "[1/4] Cek artefak build Vite"
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan. Jalankan npm run build." >&2
    exit 1
fi
ASSET_COUNT="$(find public/build/assets -type f | wc -l | tr -d ' ')"
if [[ "$ASSET_COUNT" -lt 3 ]]; then
    echo "GAGAL: jumlah file di public/build/assets terlalu sedikit ($ASSET_COUNT)." >&2
    exit 1
fi
echo "      OK: manifest.json ada (${ASSET_COUNT} file aset lokal termasuk font self-host)"

# -- HARUS: tidak ada referensi CDN runtime (fonts.bunny.net, googleapis, cdn, unpkg, jsdelivr, cdnjs) di resources/
echo "[2/4] Cek tidak ada CDN runtime di resources/"
if grep -rnE 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/; then
    echo "GAGAL: ditemukan referensi CDN runtime di resources/!" >&2
    exit 1
fi
echo "      OK: 0 referensi CDN runtime di resources/"

# -- HARUS: tidak ada {!! !!} di seluruh resources/views/
echo "[3/4] Cek tidak ada output HTML mentah {!! !!} di resources/"
if grep -rn '{!!' resources/; then
    echo "GAGAL: ditemukan {!! !!} di resources/!" >&2
    exit 1
fi
echo "      OK: 0 penggunaan {!! !!} di resources/ (seluruh konten pengguna ter-escape)"

# -- HARUS: route UI utama mengembalikan HTTP 200 untuk pemilik kasus (demo@hakku.test)
echo "[4/4] Cek route UI utama mengembalikan 200 untuk demo@hakku.test"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$demo = App\Models\User::query()->where("email", "demo@hakku.test")->first();
if (!$demo) {
    fwrite(STDERR, "GAGAL: user demo@hakku.test tidak ditemukan.\n");
    exit(1);
}
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$uris = ["/dashboard", "/kasus", "/kasus/baru", "/kasus/HK-2026-0001", "/inbox", "/korpus"];
foreach ($uris as $uri) {
    Illuminate\Support\Facades\Auth::setUser($demo);
    $req = Illuminate\Http\Request::create($uri, "GET");
    $res = $kernel->handle($req);
    $code = $res->getStatusCode();
    $kernel->terminate($req, $res);
    if ($code !== 200) {
        fwrite(STDERR, "GAGAL: GET $uri harus 200, aktual: $code\n");
        exit(1);
    }
}
echo "      OK: seluruh 6 route UI utama mengembalikan 200\n";
'

echo "=== [HAKKU] H7 VERIFIKASI SELESAI (EXIT 0) ==="
