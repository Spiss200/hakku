#!/usr/bin/env bash
set -euo pipefail

# -- HARUS: skrip dijalankan dari root repo dan berhenti seketika saat ada error (fail-fast)
# -- ATURAN DB TEST: test pgsql WAJIB memakai database hakku_test (BUKAN hakku dev):
#    DB_CONNECTION=pgsql DB_DATABASE=hakku_test DB_HOST=127.0.0.1 DB_PORT=5434 DB_USERNAME=hakku DB_PASSWORD=secret php artisan test
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] RUN_ALL Verifikasi (fail-fast) ==="

# -- HARUS: branch kerja adalah branch fitur (feat/*) dan tag pra-hakku tersedia
BRANCH="$(git rev-parse --abbrev-ref HEAD)"
echo "[1/4] Git branch: $BRANCH"
if [[ "$BRANCH" != feat/* ]]; then
  echo "GAGAL: branch harus feat/* (bukan main; saat ini: $BRANCH)" >&2
  exit 1
fi
git rev-parse --verify --quiet "refs/tags/pra-hakku" >/dev/null || {
  echo "GAGAL: tag pra-hakku tidak ditemukan" >&2
  exit 1
}
echo "      OK: tag pra-hakku ada"

# -- HARUS: config/hakku.php valid dan memuat kunci wajib LLM/thinking/timeout/sla
echo "[2/4] Validasi config/hakku.php"
php -r '
require "vendor/autoload.php";
$cfg = require "config/hakku.php";
$checks = [
    "provider" => in_array($cfg["provider"] ?? null, ["ollama", "api", "fallback"], true),
    "ollama.model" => ($cfg["ollama"]["model"] ?? null) === "qwen3:4b",
    "ollama.num_ctx" => ($cfg["ollama"]["num_ctx"] ?? null) === 2048,
    "ollama.think" => ($cfg["ollama"]["think"] ?? null) === false,
    "ollama.no_think_suffix" => ($cfg["ollama"]["no_think_suffix"] ?? null) === "/no_think",
    "ollama.strip_think_tags" => ($cfg["ollama"]["strip_think_tags"] ?? null) === true,
    "think" => ($cfg["think"] ?? null) === false,
    "timeout" => is_int($cfg["timeout"] ?? null) && $cfg["timeout"] > 0,
    "latency_budget_seconds" => is_int($cfg["latency_budget_seconds"] ?? null) && $cfg["latency_budget_seconds"] <= 30,
    "sla.default_days" => is_int($cfg["sla"]["default_days"] ?? null) && $cfg["sla"]["default_days"] > 0,
];
$failed = array_keys(array_filter($checks, fn ($ok) => !$ok));
if ($failed) {
    fwrite(STDERR, "GAGAL: config/hakku.php invalid pada: " . implode(", ", $failed) . "\n");
    exit(1);
}
echo "      OK: semua kunci wajib config/hakku.php valid (provider=" . $cfg["provider"] . ", model=" . $cfg["ollama"]["model"] . ")\n";
'

# -- HARUS: seluruh unit & feature test hijau
echo "[3/4] Menjalankan php artisan test"
php artisan test

# -- HARUS: jalankan skrip verifikasi H1-H12 yang ada secara konsisten
echo "[4/4] Menjalankan skrip verifikasi per task (H1-H12)"
RAN_COUNT=0
PG_HOST="${DB_HOST:-127.0.0.1}"
PG_PORT="${DB_PORT:-5434}"
PG_USER="${DB_USERNAME:-hakku}"
PG_PASS="${DB_PASSWORD:-secret}"
PG_TEST_DB="${HAKKU_TEST_DB:-hakku_test}"

for task in H1 H2 H3 H4 H5 H6 H7 H8 H9 H10 H11 H12; do
  if [[ -f "docs/verifikasi/${task}.sh" ]]; then
    echo "      -> menjalankan docs/verifikasi/${task}.sh"
    bash "docs/verifikasi/${task}.sh"
    RAN_COUNT=$((RAN_COUNT + 1))
  fi
  if [[ -f "docs/verifikasi/${task}.php" ]]; then
    echo "      -> menjalankan docs/verifikasi/${task}.php"
    php "docs/verifikasi/${task}.php"
    RAN_COUNT=$((RAN_COUNT + 1))
  fi
  if [[ -f "docs/verifikasi/${task}.sql" ]]; then
    if command -v psql >/dev/null 2>&1 && PGPASSWORD="$PG_PASS" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_TEST_DB" -tAc "SELECT 1" >/dev/null 2>&1; then
      echo "      -> menjalankan docs/verifikasi/${task}.sql (terhadap ${PG_TEST_DB})"
      PGPASSWORD="$PG_PASS" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_TEST_DB" -v ON_ERROR_STOP=1 -f "docs/verifikasi/${task}.sql"
      RAN_COUNT=$((RAN_COUNT + 1))
    else
      echo "      -> LEWATI docs/verifikasi/${task}.sql: PostgreSQL ${PG_HOST}:${PG_PORT}/${PG_TEST_DB} atau biner psql tidak tersedia"
    fi
  fi
done
echo "      OK: ${RAN_COUNT} skrip Hx dijalankan"

if [[ -f "docs/verifikasi/H12_FIX.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H12_FIX.sh"
  bash "docs/verifikasi/H12_FIX.sh"
fi

if [[ -f "docs/verifikasi/D2.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/D2.sh"
  bash "docs/verifikasi/D2.sh"
fi

if [[ -f "docs/verifikasi/H14.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H14.sh"
  bash "docs/verifikasi/H14.sh"
fi

if [[ -f "docs/verifikasi/H15.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H15.sh"
  bash "docs/verifikasi/H15.sh"
fi

if [[ -f "docs/verifikasi/H16.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H16.sh"
  bash "docs/verifikasi/H16.sh"
fi

if [[ -f "docs/verifikasi/H17.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H17.sh"
  bash "docs/verifikasi/H17.sh"
fi

if [[ -f "docs/verifikasi/HF2.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/HF2.sh"
  bash "docs/verifikasi/HF2.sh"
fi

if [[ -f "docs/verifikasi/H18.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H18.sh"
  bash "docs/verifikasi/H18.sh"
fi

if [[ -f "docs/verifikasi/H19.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H19.sh"
  bash "docs/verifikasi/H19.sh"
fi

if [[ -f "docs/verifikasi/H20.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H20.sh"
  bash "docs/verifikasi/H20.sh"
fi

if [[ -f "docs/verifikasi/H21.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H21.sh"
  bash "docs/verifikasi/H21.sh"
fi

if [[ -f "docs/verifikasi/H23.sh" ]]; then
  echo "      -> menjalankan docs/verifikasi/H23.sh"
  bash "docs/verifikasi/H23.sh"
fi

echo "=== [HAKKU] RUN_ALL SELESAI (EXIT 0) ==="
