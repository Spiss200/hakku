#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H11: Kesiapan penilaian (README 9 bagian, LICENSE, artefak deploy,
# akun demo & facts.step di DB, serta higienitas rahasia).
# Jalankan: bash docs/verifikasi/H11.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H11 Verifikasi Siap Dinilai ==="

# -- HARUS: README.md memuat 9 bagian bernomor + disclaimer bukan nasihat hukum
echo "[1/5] Cek README.md (9 bagian + disclaimer)"
for sec in "## 1." "## 2." "## 3." "## 4." "## 5." "## 6." "## 7." "## 8." "## 9."; do
    if ! grep -qF "$sec" README.md; then
        echo "GAGAL: README.md tidak memuat bagian '$sec'" >&2
        exit 1
    fi
done
if ! grep -qi "bukan nasihat hukum" README.md || ! grep -qF '```mermaid' README.md; then
    echo "GAGAL: README.md harus memuat disclaimer 'bukan nasihat hukum' dan diagram Mermaid" >&2
    exit 1
fi
echo "      OK: README.md memuat 9 bagian, diagram Mermaid, dan disclaimer"

# -- HARUS: LICENSE (MIT) ada
echo "[2/5] Cek LICENSE (MIT)"
if [[ ! -f "LICENSE" ]] || ! grep -qi "MIT License" LICENSE; then
    echo "GAGAL: file LICENSE MIT tidak ditemukan" >&2
    exit 1
fi
echo "      OK: LICENSE (MIT) tersedia"

# -- HARUS: Dockerfile, docker-compose.prod.yml, dan docs/DEPLOY.md ada (tanpa Ollama)
echo "[3/5] Cek artefak deploy produksi"
for f in Dockerfile docker-compose.prod.yml docs/DEPLOY.md; do
    if [[ ! -f "$f" ]]; then
        echo "GAGAL: file deploy '$f' tidak ditemukan" >&2
        exit 1
    fi
done
if grep -qiE '^\s+ollama:' docker-compose.prod.yml; then
    echo "GAGAL: docker-compose.prod.yml tidak boleh menjalankan service Ollama" >&2
    exit 1
fi
echo "      OK: Dockerfile, docker-compose.prod.yml (tanpa Ollama), dan docs/DEPLOY.md ada"

# -- HARUS: akun demo demo@hakku.test ada di DB dan kasus seed sent/escalate_ready/won punya facts.step
echo "[4/5] Cek akun demo & konsistensi facts.step di database"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$demo = App\Models\User::query()->where("email", "demo@hakku.test")->first();
if (!$demo) {
    fwrite(STDERR, "GAGAL: akun demo demo@hakku.test tidak ditemukan di DB\n");
    exit(1);
}
$cases = App\Models\DisputeCase::query()
    ->ownedBy($demo)
    ->whereIn("case_number", ["HK-2026-0002", "HK-2026-0004", "HK-2026-0006", "HK-2026-0007"])
    ->get();
if ($cases->count() !== 4) {
    fwrite(STDERR, "GAGAL: kasus seed tidak lengkap di DB (ditemukan " . $cases->count() . ")\n");
    exit(1);
}
foreach ($cases as $c) {
    if (!isset($c->facts["step"]) || !is_int($c->facts["step"])) {
        fwrite(STDERR, "GAGAL: {$c->case_number} tidak memiliki facts[step] integer\n");
        exit(1);
    }
}
echo "      OK: demo@hakku.test ada & 4 kasus seed memiliki facts.step terisi\n";
'

# -- HARUS: tidak ada rahasia di repo (.env tidak ter-commit, .env.example APP_KEY kosong, 0 pola secret)
echo "[5/5] Cek higienitas rahasia di repo"
if git ls-files --error-unmatch .env >/dev/null 2>&1; then
    echo "GAGAL: file .env ter-commit di git!" >&2
    exit 1
fi
if ! grep -qx "APP_KEY=" .env.example; then
    echo "GAGAL: APP_KEY pada .env.example harus kosong" >&2
    exit 1
fi
SECRET_HITS="$(git grep -nE '(sk-[A-Za-z0-9]{20,}|ghp_[A-Za-z0-9]{20,}|AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY-----)' -- . ':!docs/verifikasi/H10.sh' ':!docs/verifikasi/H11.sh' || true)"
if [[ -n "$SECRET_HITS" ]]; then
    echo "GAGAL: ditemukan pola rahasia pada repo:" >&2
    echo "$SECRET_HITS" >&2
    exit 1
fi
echo "      OK: 0 rahasia ter-commit & APP_KEY pada .env.example kosong"

echo "=== [HAKKU] H11 VERIFIKASI SELESAI (EXIT 0) ==="
