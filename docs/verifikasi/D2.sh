#!/usr/bin/env bash
set -euo pipefail

# Verifikasi D2: Deploy berbasis image GHCR (bukan build di server), bebas rahasia,
# panduan pull-based lengkap, dan sintaks docker-compose.prod.yml valid.
# Jalankan: bash docs/verifikasi/D2.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

COMPOSE_FILE="docker-compose.prod.yml"
DEPLOY_DOC="docs/DEPLOY.md"
EXPECTED_IMAGE="ghcr.io/spiss200/hakku:latest"

echo "=== [HAKKU] D2 Verifikasi Deploy Berbasis Image GHCR ==="

# -- HARUS: file docker-compose.prod.yml dan docs/DEPLOY.md ada
if [[ ! -f "$COMPOSE_FILE" ]]; then
    echo "GAGAL: $COMPOSE_FILE tidak ditemukan!" >&2
    exit 1
fi
if [[ ! -f "$DEPLOY_DOC" ]]; then
    echo "GAGAL: $DEPLOY_DOC tidak ditemukan!" >&2
    exit 1
fi

# -- HARUS: layanan app, queue, scheduler memakai image ghcr.io/spiss200/hakku:latest (bukan build:)
echo "[1/5] Cek referensi image GHCR dan ketiadaan blok build: di ${COMPOSE_FILE}"
set +e
BUILD_OUT="$(grep -nE '^[[:space:]]*build:' "$COMPOSE_FILE" 2>&1)"
BUILD_RC=$?
set -e
if [[ $BUILD_RC -ge 2 ]]; then
    echo "GAGAL: error grep saat cek blok build: (exit ${BUILD_RC}): $BUILD_OUT" >&2
    exit 1
fi
if [[ $BUILD_RC -eq 0 ]]; then
    echo "GAGAL: masih ditemukan blok build: di ${COMPOSE_FILE}:" >&2
    echo "$BUILD_OUT" >&2
    exit 1
fi

IMAGE_COUNT="$(grep -cE "^[[:space:]]*image:[[:space:]]*${EXPECTED_IMAGE}[[:space:]]*$" "$COMPOSE_FILE" || true)"
if [[ "$IMAGE_COUNT" -ne 3 ]]; then
    echo "GAGAL: diharapkan 3 referensi 'image: ${EXPECTED_IMAGE}' (app/queue/scheduler), aktual: ${IMAGE_COUNT}" >&2
    exit 1
fi

for svc in postgres app queue scheduler; do
    if ! grep -qE "^  ${svc}:" "$COMPOSE_FILE"; then
        echo "GAGAL: layanan '${svc}' tidak ditemukan di ${COMPOSE_FILE}" >&2
        exit 1
    fi
done
echo "      OK: postgres, app, queue, scheduler ada; 3 layanan memakai ${EXPECTED_IMAGE}; 0 blok build:"

# -- HARUS: tidak ada rahasia ter-hardcode di docker-compose.prod.yml maupun docs/DEPLOY.md
echo "[2/5] Cek bebas rahasia di ${COMPOSE_FILE} dan ${DEPLOY_DOC}"
SECRET_RE='(sk-[A-Za-z0-9]{20,}|gsk_[A-Za-z0-9]{20,}|ghp_[A-Za-z0-9]{20,}|AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY-----|APP_KEY=base64:[A-Za-z0-9+/=]{16,})'
set +e
SECRET_OUT="$(grep -nE "$SECRET_RE" "$COMPOSE_FILE" "$DEPLOY_DOC" 2>&1)"
SECRET_RC=$?
set -e
if [[ $SECRET_RC -ge 2 ]]; then
    echo "GAGAL: error grep saat cek rahasia (exit ${SECRET_RC}): $SECRET_OUT" >&2
    exit 1
fi
if [[ $SECRET_RC -eq 0 ]]; then
    echo "GAGAL: ditemukan pola rahasia:" >&2
    echo "$SECRET_OUT" >&2
    exit 1
fi
echo "      OK: 0 pola rahasia ter-hardcode"

# -- HARUS: docs/DEPLOY.md memuat alur pull-based lengkap
echo "[3/5] Cek kelengkapan alur pull-based di ${DEPLOY_DOC}"
for needle in \
    "docker pull ${EXPECTED_IMAGE}" \
    "migrate --force --seed" \
    "storage:link" \
    "config:cache" \
    "route:cache" \
    "view:cache" \
    "Caddy" \
    "schedule:run" \
    "curl -fsSI"; do
    if ! grep -qF "$needle" "$DEPLOY_DOC"; then
        echo "GAGAL: ${DEPLOY_DOC} belum memuat '${needle}'" >&2
        exit 1
    fi
done
echo "      OK: seluruh langkah pull-based tercatat di ${DEPLOY_DOC}"

# -- HARUS: docker compose -f docker-compose.prod.yml config --quiet valid (exit 0)
echo "[4/5] Cek validitas docker compose -f ${COMPOSE_FILE} config --quiet"
if ! command -v docker >/dev/null 2>&1; then
    echo "GAGAL: perintah docker tidak tersedia!" >&2
    exit 1
fi
# Gunakan dummy DB_PASSWORD hanya di lingkungan proses bila .env tidak menyediakan nilainya
if [[ -f ".env" ]] && grep -qE '^DB_PASSWORD=.+' .env; then
    docker compose -f "$COMPOSE_FILE" config --quiet
else
    DB_PASSWORD="dummy_config_check" docker compose -f "$COMPOSE_FILE" config --quiet
fi
echo "      OK: docker compose -f ${COMPOSE_FILE} config --quiet valid"

# -- HARUS: app/, routes/, resources/, database/, dan docker-compose.yml dev tidak diubah oleh D2
echo "[5/5] Cek batasan scope D2 (tanpa perubahan docker-compose.yml dev)"
if git diff --name-only origin/main...HEAD -- docker-compose.yml | grep -q .; then
    echo "GAGAL: docker-compose.yml dev tidak boleh berubah pada task D2!" >&2
    exit 1
fi
echo "      OK: docker-compose.yml dev tidak berubah"

echo "=== [HAKKU] D2 VERIFIKASI SELESAI (EXIT 0) ==="
