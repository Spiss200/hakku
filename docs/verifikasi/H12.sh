#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H12: Glosarium bahasa manusia, view auth Indonesia, format tanggal id,
# bebas CDN runtime, bebas {!! !!}, dan build Vite sukses.
# Jalankan: bash docs/verifikasi/H12.sh
# Env opsional untuk uji negatif (H12_FIX.sh):
#   H12_VIEWS_DIR, H12_AUTH_DIR, H12_RESOURCES_DIR, H12_SKIP_BUILD=1

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

VIEWS_DIR="${H12_VIEWS_DIR:-resources/views}"
AUTH_DIR="${H12_AUTH_DIR:-${VIEWS_DIR}/auth}"
RESOURCES_DIR="${H12_RESOURCES_DIR:-resources}"

echo "=== [HAKKU] H12 Verifikasi Bahasa Manusia & Kemudahan Pakai ==="

# Helper anti hijau-palsu: status 0 = temuan (GAGAL), 1 = bersih (OK), >=2 = error grep (GAGAL)
run_forbidden_grep() {
    local label="$1"
    local pattern="$2"
    local target="$3"
    local strip_expr="${4:-}"
    local output=""
    local rc=0

    set +e
    output="$(grep -rnE "$pattern" "$target" 2>&1)"
    rc=$?
    set -e

    if [[ $rc -ge 2 ]]; then
        echo "GAGAL: error grep saat memeriksa ${label} di '${target}' (exit ${rc}):" >&2
        echo "$output" >&2
        exit 1
    fi

    if [[ $rc -eq 1 ]]; then
        echo "      OK: 0 temuan ${label} di ${target}"
        return 0
    fi

    # rc == 0: bila ada ekspresi yang diizinkan, buang HANYA ekspresi itu (bukan satu baris penuh!)
    if [[ -n "$strip_expr" ]]; then
        local filtered=""
        local f_rc=0
        set +e
        filtered="$(printf '%s\n' "$output" | sed -E "s/${strip_expr}//g" | grep -E "$pattern" 2>&1)"
        f_rc=$?
        set -e
        if [[ $f_rc -ge 2 ]]; then
            echo "GAGAL: error grep lanjutan saat memeriksa ${label} (exit ${f_rc}):" >&2
            echo "$filtered" >&2
            exit 1
        fi
        if [[ $f_rc -eq 1 ]]; then
            echo "      OK: 0 temuan ${label} di ${target} (ekspresi '${strip_expr}' dikecualikan tanpa membuang baris)"
            return 0
        fi
        output="$filtered"
    fi

    echo "GAGAL: masih ditemukan ${label} di ${target}:" >&2
    echo "$output" >&2
    exit 1
}

# -- HARUS: tidak ada istilah teknis lama dari glosarium H12.1 di teks tampilan resources/views/
echo "[1/5] Cek istilah lama glosarium sudah diganti di ${VIEWS_DIR}/"
OLD_TERMS='VERDICT: LOLOS|VERDICT: DITOLAK|Jalankan Agen|TANGGA ESKALASI|LOLOS VERIFIER|Daftar Kasus Sengketa|Korpus Aturan|Dana Pulih|Kasus Aktif|Inbox Terkirim|Ajukan Kasus|Nominal Klaim|Kutipan / Isi Teks Bukti|Log Agen|SLA s\.d\.|Verifikasi Ulang|Menunggu Setuju|Penyusunan Draf|Perlu Bukti|Siap Eskalasi|Selesai \(Menang\)|Ditutup \(Kalah\)|\btool_log\b'
run_forbidden_grep "istilah lama glosarium H12" "$OLD_TERMS" "$VIEWS_DIR" '\$case->tool_log'

# -- HARUS: tidak ada label Inggris tersisa di resources/views/auth/
echo "[2/5] Cek tidak ada label Inggris di ${AUTH_DIR}/"
EN_AUTH='Log in|Register|Forgot your password|Remember me|Confirm Password|Already registered|Resend Verification Email|Log Out|Email Password Reset Link|Reset Password'
run_forbidden_grep "label Inggris auth" "$EN_AUTH" "$AUTH_DIR"

# -- HARUS: format tanggal Carbon locale id menghasilkan "Des" (bukan "Dec")
echo "[3/5] Cek format tanggal Carbon locale id"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$formatted = Carbon\Carbon::create(2026, 12, 27, 10, 0, 0, "Asia/Jakarta")->translatedFormat("d M Y");
if ($formatted !== "27 Des 2026") {
    fwrite(STDERR, "GAGAL: format tanggal harus 27 Des 2026, aktual: $formatted\n");
    exit(1);
}
echo "      OK: Carbon locale=" . Carbon\Carbon::getLocale() . " -> $formatted\n";
'

# -- HARUS: bebas CDN runtime dan bebas {!! !!} di resources/
echo "[4/5] Cek bebas CDN runtime dan {!! !!} di ${RESOURCES_DIR}/"
run_forbidden_grep "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' "$RESOURCES_DIR"
run_forbidden_grep "penggunaan {!! !!}" '\{\!\!' "$RESOURCES_DIR"

# -- HARUS: build Vite sukses
if [[ "${H12_SKIP_BUILD:-0}" == "1" ]]; then
    echo "[5/5] Build Vite dilewati (H12_SKIP_BUILD=1)"
else
    echo "[5/5] Cek npm run build"
    npm run build >/dev/null
    if [[ ! -f "public/build/manifest.json" ]]; then
        echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
        exit 1
    fi
    echo "      OK: npm run build sukses"
fi

echo "=== [HAKKU] H12 VERIFIKASI SELESAI (EXIT 0) ==="
