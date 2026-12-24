#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H12: Glosarium bahasa manusia, view auth Indonesia, format tanggal id,
# bebas CDN runtime, bebas {!! !!}, dan build Vite sukses.
# Jalankan: bash docs/verifikasi/H12.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H12 Verifikasi Bahasa Manusia & Kemudahan Pakai ==="

# -- HARUS: tidak ada istilah teknis lama dari glosarium H12.1 di teks tampilan resources/views/
echo "[1/5] Cek istilah lama glosarium sudah diganti di resources/views/"
OLD_TERMS='VERDICT: LOLOS|VERDICT: DITOLAK|Jalankan Agen|TANGGA ESKALASI|LOLOS VERIFIER|Daftar Kasus Sengketa|Korpus Aturan|Dana Pulih|Kasus Aktif|Inbox Terkirim|Ajukan Kasus|Nominal Klaim|Kutipan / Isi Teks Bukti|Log Agen|SLA s\.d\.|Verifikasi Ulang|Menunggu Setuju|Penyusunan Draf|Perlu Bukti|Siap Eskalasi|Selesai \(Menang\)|Ditutup \(Kalah\)|\btool_log\b'
if grep -rnE "$OLD_TERMS" resources/views/ | grep -vE '\$case->tool_log'; then
    echo "GAGAL: masih ditemukan istilah lama glosarium H12 di resources/views/!" >&2
    exit 1
fi
echo "      OK: 0 istilah lama glosarium tersisa di teks tampilan resources/views/"

# -- HARUS: tidak ada label Inggris tersisa di resources/views/auth/
echo "[2/5] Cek tidak ada label Inggris di resources/views/auth/"
EN_AUTH='Log in|Register|Forgot your password|Remember me|Confirm Password|Already registered|Resend Verification Email|Log Out|Email Password Reset Link|Reset Password'
if grep -rnE "$EN_AUTH" resources/views/auth/; then
    echo "GAGAL: masih ditemukan label Inggris di resources/views/auth/!" >&2
    exit 1
fi
echo "      OK: 0 label Inggris tersisa di resources/views/auth/"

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
echo "[4/5] Cek bebas CDN runtime dan {!! !!} di resources/"
if grep -rnE 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/; then
    echo "GAGAL: ditemukan referensi CDN runtime di resources/!" >&2
    exit 1
fi
if grep -rn '{!!' resources/; then
    echo "GAGAL: ditemukan {!! !!} di resources/!" >&2
    exit 1
fi
echo "      OK: 0 referensi CDN runtime dan 0 {!! !!} di resources/"

# -- HARUS: build Vite sukses
echo "[5/5] Cek npm run build"
npm run build >/dev/null
if [[ ! -f "public/build/manifest.json" ]]; then
    echo "GAGAL: public/build/manifest.json tidak ditemukan setelah npm run build" >&2
    exit 1
fi
echo "      OK: npm run build sukses"

echo "=== [HAKKU] H12 VERIFIKASI SELESAI (EXIT 0) ==="
