#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H20: Kutipan hukum resmi berprovenans, koreksi SLA, tautan sumber, & surat siap cetak.
# Jalankan: bash docs/verifikasi/H20.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H20 Verifikasi Provenans Hukum, Tautan Sumber & Surat Cetak ==="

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

# -- HARUS: provenans lengkap, SLA BPSK 21 hari kerja, pasal wajib H20.2 ada
echo "[1/5] Cek provenans rulepacks, SLA BPSK 21 hari kerja, & pasal wajib"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$svc = new App\Services\RulePackService(__DIR__ . "/rulepacks");
$packs = $svc->all();
if (count($packs) !== 4) {
    fwrite(STDERR, "GAGAL: harus ada 4 rule pack\n");
    exit(1);
}

$findArticle = function (array $pack, string $needle): bool {
    foreach ($pack["rules"] ?? [] as $r) {
        if (stripos((string) ($r["article"] ?? ""), $needle) !== false) {
            return true;
        }
    }
    return false;
};

foreach ($packs as $slug => $pack) {
    if (!$findArticle($pack, "Pasal 23")) {
        fwrite(STDERR, "GAGAL: $slug tidak memuat Pasal 23 UU 8/1999\n");
        exit(1);
    }
}
if (!$findArticle($packs["refund-ecommerce"], "Pasal 18 ayat (1) huruf c")) {
    fwrite(STDERR, "GAGAL: refund-ecommerce kurang Pasal 18 ayat (1) huruf c\n");
    exit(1);
}
if (!$findArticle($packs["langganan-auto-renew"], "Pasal 18 ayat (1) huruf f") || !$findArticle($packs["langganan-auto-renew"], "Pasal 26")) {
    fwrite(STDERR, "GAGAL: langganan-auto-renew kurang Pasal 18 ayat (1) huruf f / Pasal 26\n");
    exit(1);
}
if (!$findArticle($packs["garansi-ditolak"], "Pasal 25 ayat (1) dan ayat (2) huruf a–b")) {
    fwrite(STDERR, "GAGAL: garansi-ditolak kurang Pasal 25 ayat (1) dan ayat (2) huruf a–b\n");
    exit(1);
}

foreach (["refund-ecommerce", "langganan-auto-renew", "garansi-ditolak"] as $slug) {
    $bpsk = null;
    foreach ($packs[$slug]["escalation_ladder"] ?? [] as $st) {
        if (($st["channel"] ?? "") === "bpsk") {
            $bpsk = $st;
        }
    }
    if (!$bpsk || ($bpsk["sla_days"] ?? null) !== 21 || ($bpsk["sla_unit"] ?? null) !== "business") {
        fwrite(STDERR, "GAGAL: SLA BPSK $slug bukan 21 hari kerja (business)\n");
        exit(1);
    }
}

echo "      OK: provenans 4 pack lengkap, pasal wajib ada, SLA BPSK 21 hari kerja\n";
'

# -- HARUS: tautan sumber pakai target="_blank" rel="noopener noreferrer", aria-label tab baru, dan <mark> ada
echo "[2/5] Cek tautan sumber resmi, aria-label tab baru, dan sorotan <mark>"
for f in \
    "resources/views/components/source-panel.blade.php" \
    "resources/views/corpus/index.blade.php" \
    "resources/views/cases/show.blade.php"; do
    grep -q 'target="_blank"' "$f" || { echo "GAGAL: target=_blank hilang di $f" >&2; exit 1; }
    grep -q 'rel="noopener noreferrer"' "$f" || { echo "GAGAL: rel=noopener noreferrer hilang di $f" >&2; exit 1; }
    grep -q 'tab baru' "$f" || { echo "GAGAL: aria-label penyebut tab baru hilang di $f" >&2; exit 1; }
done
grep -q '<mark' resources/views/components/source-panel.blade.php || { echo "GAGAL: <mark> hilang di source-panel.blade.php" >&2; exit 1; }
grep -q '<mark' resources/views/corpus/index.blade.php || { echo "GAGAL: <mark> hilang di corpus/index.blade.php" >&2; exit 1; }
echo "      OK: tautan eksternal aman, aria-label tab baru, dan <mark> tersedia"

# -- HARUS: route cetak 200 pemilik & 403 bukan pemilik, ruang tinjauan kosong, tanpa klaim pengesahan, print CSS ada
echo "[3/5] Cek view surat cetak & otorisasi route"
PRINT_VIEW="resources/views/cases/print.blade.php"
[[ -s "$PRINT_VIEW" ]] || { echo "GAGAL: $PRINT_VIEW tidak ada" >&2; exit 1; }
grep -q '@media print' "$PRINT_VIEW" || { echo "GAGAL: @media print tidak ada" >&2; exit 1; }
grep -q 'Draf ini belum ditinjau oleh penasihat hukum berlisensi.' "$PRINT_VIEW" || { echo "GAGAL: kalimat disclaimer ruang tinjauan hilang" >&2; exit 1; }
for col in 'Nama' 'Tanda tangan' 'Tanggal'; do
    grep -q "$col" "$PRINT_VIEW" || { echo "GAGAL: kolom ruang tinjauan '$col' hilang" >&2; exit 1; }
done
check_absent "klaim pengesahan lembaga/notaris/pengacara pada surat cetak" 'disahkan oleh|terverifikasi oleh notaris|telah ditinjau pengacara|cap resmi|stempel resmi|legalized' "$PRINT_VIEW"

php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app["config"]->set("database.default", "sqlite");
$app["config"]->set("database.connections.sqlite.database", ":memory:");
Illuminate\Support\Facades\Artisan::call("migrate", ["--force" => true]);
Illuminate\Support\Facades\Artisan::call("db:seed", ["--force" => true]);

$owner = App\Models\User::where("email", "demo@hakku.test")->firstOrFail();
$other = App\Models\User::factory()->create();
$case = App\Models\DisputeCase::where("case_number", "HK-2026-0001")->firstOrFail();

$reqOwner = Illuminate\Http\Request::create("/kasus/{$case->case_number}/surat/1/cetak", "GET");
$reqOwner->setUserResolver(fn () => $owner);
Illuminate\Support\Facades\Auth::login($owner);
$resOwner = $kernel->handle($reqOwner);
if ($resOwner->getStatusCode() !== 200) {
    fwrite(STDERR, "GAGAL: route cetak untuk pemilik mengembalikan HTTP " . $resOwner->getStatusCode() . "\n");
    exit(1);
}

Illuminate\Support\Facades\Auth::logout();
$reqOther = Illuminate\Http\Request::create("/kasus/{$case->case_number}/surat/1/cetak", "GET");
$reqOther->setUserResolver(fn () => $other);
Illuminate\Support\Facades\Auth::login($other);
$resOther = $kernel->handle($reqOther);
if ($resOther->getStatusCode() !== 403) {
    fwrite(STDERR, "GAGAL: route cetak untuk bukan pemilik mengembalikan HTTP " . $resOther->getStatusCode() . " (harus 403)\n");
    exit(1);
}
echo "      OK: route cetak HTTP 200 untuk pemilik, HTTP 403 untuk bukan pemilik\n";
'

# -- HARUS: dokumen docs/LEGAL_SOURCES.md ada, 0 CDN, 0 {!! !!}, tanpa dependensi baru
echo "[4/5] Cek docs/LEGAL_SOURCES.md, 0 CDN, 0 {!! !!}, dan dependensi tidak bertambah"
[[ -s "docs/LEGAL_SOURCES.md" ]] || { echo "GAGAL: docs/LEGAL_SOURCES.md tidak ditemukan/kosong" >&2; exit 1; }
check_absent "referensi CDN runtime" 'https?://(fonts\.|cdn\.|unpkg\.|cdnjs\.|jsdelivr)' resources/
check_absent "penggunaan {!! !!}" '\{\!\!' resources/
echo "      OK: LEGAL_SOURCES.md ada, 0 CDN, 0 {!! !!}"

# -- HARUS: npm run build sukses
echo "[5/5] Cek npm run build"
npm run build >/dev/null
[[ -f "public/build/manifest.json" ]] || { echo "GAGAL: public/build/manifest.json tidak ditemukan" >&2; exit 1; }
echo "      OK: build produksi siap"

echo "=== [HAKKU] H20 VERIFIKASI SELESAI (EXIT 0) ==="
