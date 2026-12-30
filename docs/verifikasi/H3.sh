#!/usr/bin/env bash
set -euo pipefail

# Verifikasi H3: Provider LLM (Fallback, Ollama bila hidup, kebersihan thinking, outage -> fallback)
# Jalankan: bash docs/verifikasi/H3.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

echo "=== [HAKKU] H3 Verifikasi Provider LLM ==="

# -- HARUS: semua rulepack memiliki provenans lengkap per aturan & SLA realistis
# -- PERUBAHAN H20.6 (didokumentasikan di docs/LEGAL_SOURCES.md):
#    Sebelumnya H3.sh menuntut text_is_summary=true untuk seluruh paket.
#    Sejak H20.1, setiap aturan diverifikasi satu per satu terhadap 3 sumber resmi
#    (is_verbatim=true wajib memiliki 3 URL resmi; aturan yang belum terverifikasi
#    di 3 sumber tetap is_verbatim=false berlabel "Ringkasan internal").
#    Selain itu SLA BPSK dikoreksi dari 30 hari menjadi 21 hari kerja sesuai UU 8/1999 Pasal 55.
echo "[1/5] Verifikasi provenans per aturan & SLA realistis pada 4 rulepack"
php -r '
$expected = [
    "refund-ecommerce.json" => [[7, 14, 21], ["calendar", "calendar", "business"]],
    "transaksi-gagal-terdebet.json" => [[10, 20, 60], ["business", "business", "calendar"]],
    "langganan-auto-renew.json" => [[7, 14, 21], ["calendar", "calendar", "business"]],
    "garansi-ditolak.json" => [[7, 14, 21], ["calendar", "calendar", "business"]],
];
foreach ($expected as $file => [$slas, $units]) {
    $data = json_decode(file_get_contents("rulepacks/" . $file), true);
    $rules = $data["rules"] ?? [];
    if (count($rules) === 0) {
        fwrite(STDERR, "GAGAL: $file tidak memiliki aturan\n");
        exit(1);
    }
    foreach ($rules as $rule) {
        $rid = $rule["id"] ?? "?";
        if (empty($rule["article"]) || empty($rule["accessed_at"]) || !array_key_exists("is_verbatim", $rule) || !is_bool($rule["is_verbatim"])) {
            fwrite(STDERR, "GAGAL: $file [$rid] provenans tidak lengkap\n");
            exit(1);
        }
        $validUrls = 0;
        foreach (["source_primary", "source_check_1", "source_check_2"] as $sk) {
            $url = $rule[$sk]["url"] ?? "";
            if ($url !== "" && filter_var($url, FILTER_VALIDATE_URL)) {
                $validUrls++;
            }
        }
        if ($validUrls < 3) {
            fwrite(STDERR, "GAGAL: $file [$rid] wajib memiliki 3 URL sumber resmi (ditemukan $validUrls)\n");
            exit(1);
        }
        if ($rule["is_verbatim"] === true && $validUrls < 3) {
            fwrite(STDERR, "GAGAL: $file [$rid] is_verbatim=true wajib memiliki 3 URL sumber\n");
            exit(1);
        }
    }
    $actual = array_column($data["escalation_ladder"] ?? [], "sla_days");
    $actualUnits = array_column($data["escalation_ladder"] ?? [], "sla_unit");
    if ($actual !== $slas || $actualUnits !== $units) {
        fwrite(STDERR, "GAGAL: SLA/unit $file tidak sesuai: " . json_encode($actual) . " / " . json_encode($actualUnits) . "\n");
        exit(1);
    }
}
echo "      OK: 4 rulepack valid (provenans 3 sumber lengkap, SLA & satuan hari kerja/kalender realistis)\n";
'

# -- HARUS: hakku:llm-ping --provider=fallback exit 0 dan content bebas <think>
echo "[2/5] Ping provider fallback"
php artisan hakku:llm-ping --provider=fallback

# -- HARUS: uji live Ollama hanya ke host GPU non-lokal (JANGAN panggil 127.0.0.1:11434 di mesin dev)
echo "[3/5] Cek Ollama host GPU (skip localhost / jika offline)"
OLLAMA_URL="$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo rtrim((string) config("hakku.llm.ollama.host", "http://127.0.0.1:11434"), "/");
')"
if [[ "$OLLAMA_URL" =~ ^https?://(127\.0\.0\.1|localhost|\[\:\:1\])(:[0-9]+)?(/.*)?$ ]]; then
    echo "      LEWATI: Ollama lokal dinonaktifkan di mesin dev (${OLLAMA_URL}). Uji live hanya via OLLAMA_HOST GPU rekan."
elif curl -sS --max-time 3 "${OLLAMA_URL}/api/tags" >/dev/null 2>&1; then
    echo "      Ollama GPU hidup di ${OLLAMA_URL} -> menjalankan hakku:llm-ping --provider=ollama"
    php artisan hakku:llm-ping --provider=ollama
else
    echo "      LEWATI: Ollama GPU tidak terjangkau di ${OLLAMA_URL} (host mati / offline)."
fi

# -- HARUS: content selalu bersih dari <think> walau respons mentah berisi blok thinking atau </think> tanpa pembuka
echo "[4/5] Verifikasi ThinkingGuard membersihkan <think>...</think> dan </think> tanpa pembuka"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$stripped = App\Services\AI\ThinkingGuard::extractAndStrip("<think>rahasia internal</think>OK bersih");
if (App\Services\AI\ThinkingGuard::hasLeak($stripped["content"]) || $stripped["content"] !== "OK bersih") {
    fwrite(STDERR, "GAGAL: tag <think> tidak bersih\n");
    exit(1);
}
if ($stripped["thinking"] !== "rahasia internal") {
    fwrite(STDERR, "GAGAL: thinking tidak tersimpan terpisah\n");
    exit(1);
}
$orphan = App\Services\AI\ThinkingGuard::extractAndStrip("penalaran tanpa pembuka</think>OK akhir");
if (App\Services\AI\ThinkingGuard::hasLeak($orphan["content"]) || $orphan["content"] !== "OK akhir" || $orphan["thinking"] !== "penalaran tanpa pembuka") {
    fwrite(STDERR, "GAGAL: </think> tanpa pembuka tidak dibersihkan dengan benar\n");
    exit(1);
}
echo "      OK: content bersih (lengkap & </think> tanpa pembuka), thinking tersimpan terpisah\n";
'

# -- HARUS: saat Ollama mati/outage, LlmManager otomatis jatuh ke fallback dan hasilkan JSON sah
echo "[5/5] Verifikasi outage Ollama -> fallback deterministik (JSON sah)"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config([
    "hakku.llm.provider" => "ollama",
    "hakku.llm.ollama.host" => "http://127.0.0.1:1",
    "hakku.llm.ollama.timeout" => 1,
    "hakku.llm.ollama.retry" => 0,
    "hakku.llm.api.base_url" => "",
    "hakku.llm.api.key" => "",
]);
$res = $app->make(App\Services\AI\LlmManager::class)->chat([
    ["role" => "user", "content" => "Refund e-commerce barang rusak"],
], ["json" => true]);
$json = $res->decodedJson();
if ($res->provider !== "fallback" || !is_array($json) || $res->hasThinkingLeak()) {
    fwrite(STDERR, "GAGAL: outage tidak jatuh ke fallback JSON sah\n");
    exit(1);
}
echo "      OK: outage jatuh ke provider=" . $res->provider . ", rule_pack=" . ($json["rule_pack_slug"] ?? "-") . ", fallback_used=" . (($res->raw["fallback_used"] ?? false) ? "true" : "false") . "\n";
'

echo "=== [HAKKU] H3 VERIFIKASI SELESAI (EXIT 0) ==="
