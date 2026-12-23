<?php

// Verifikasi H4: HakKuAgent (9 tools, tool_log terstruktur, gerbang kirim tanpa approval, latensi < budget)
// Jalankan: php docs/verifikasi/H4.php
// Catatan: membuat fixture sendiri di dalam transaksi lalu di-rollback agar deterministik dan DB dev tetap bersih.

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Agents\HakKuAgent;
use App\Models\Approval;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
use App\Services\RulePackService;
use Illuminate\Support\Facades\DB;

$fail = static function (string $msg): never {
    fwrite(STDERR, "GAGAL: {$msg}\n");
    exit(1);
};

// Paksa mode fallback agar tidak menyentuh jaringan / LLM lokal
config(['hakku.llm.provider' => 'fallback']);

DB::beginTransaction();
try {
    $user = User::query()->create([
        'name' => 'Fixture H4 User',
        'email' => 'fixture-h4@hakku.test',
        'password' => bcrypt('password'),
    ]);

    $case = DisputeCase::query()->create([
        'user_id' => $user->id,
        'case_number' => 'HK-FIX-H4-0001',
        'title' => 'Refund fixture pesanan rusak H4',
        'category' => 'refund_ecommerce',
        'rule_pack_slug' => 'refund-ecommerce',
        'status' => 'drafting',
        'merchant_name' => 'Toko Fixture H4 (Fiktif)',
        'claim_amount' => 1500000,
        'currency' => 'IDR',
        'current_stage' => 'merchant',
        'summary' => 'Pesanan laptop fixture diterima rusak.',
        'facts' => ['order_id' => 'INV-FIX-H4'],
    ]);

    Evidence::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $user->id,
        'kind' => 'receipt',
        'title' => 'Invoice INV-FIX-H4',
        'raw_text' => 'Invoice INV-FIX-H4 sebesar Rp1.500.000.',
    ]);
    Evidence::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $user->id,
        'kind' => 'photo',
        'title' => 'Foto Kerusakan H4',
        'raw_text' => 'Foto layar retak saat unboxing.',
    ]);
    Evidence::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $user->id,
        'kind' => 'chat',
        'title' => 'Chat Penjual H4',
        'raw_text' => 'Penjual menolak pengembalian dana.',
    ]);

    $approvalBefore = Approval::query()->count();

    /** @var HakKuAgent $agent */
    $agent = $app->make(HakKuAgent::class);
    $result = $agent->run($case, fresh: true);

    // -- HARUS: jumlah langkah tool_log >= 7 (target 9 tool lengkap) dan semua kunci baku ada
    if (count($result->toolLog) < 7) {
        $fail('Jumlah tool_log harus >= 7, aktual: '.count($result->toolLog));
    }
    $expectedKeys = ['step', 'tool', 'args_ringkas', 'hasil_ringkas', 'ms', 'ok', 'provider'];
    foreach ($result->toolLog as $entry) {
        if (array_keys($entry) !== $expectedKeys) {
            $fail('Format kunci tool_log tidak baku: '.json_encode(array_keys($entry)));
        }
    }
    echo '[1/5] OK: tool_log = '.count($result->toolLog)." langkah dengan format baku\n";

    // -- HARUS: status akhir = approval (bukan sent) dan send_via_user memblokir karena tanpa approval
    if ($result->status !== 'approval' || $result->case->status !== 'approval') {
        $fail('Status akhir harus approval, aktual: '.$result->status);
    }
    $sendLog = null;
    foreach ($result->toolLog as $entry) {
        if ($entry['tool'] === 'send_via_user') {
            $sendLog = $entry;
        }
    }
    if (! $sendLog || $sendLog['ok'] !== false) {
        $fail('send_via_user seharusnya memblokir pengiriman tanpa approval manusia');
    }
    echo "[2/5] OK: status akhir = approval, send_via_user memblokir pengiriman tanpa approval\n";

    // -- HARUS: semua kutipan aturan pada draf v1 valid di korpus RulePackService
    if (! $result->complaint || $result->complaint->version !== 1 || $result->citationCount <= 0) {
        $fail('Draf v1 atau kutipan tidak terbentuk sesuai ekspektasi deterministik');
    }
    $rulePackService = $app->make(RulePackService::class);
    foreach ($result->complaint->citations as $cit) {
        if (! $rulePackService->hasCitation($result->case->rule_pack_slug, (string) ($cit['rule_id'] ?? ''))) {
            $fail('Kutipan tidak valid di korpus: '.json_encode($cit));
        }
    }
    echo "[3/5] OK: draf v{$result->complaint->version} memiliki {$result->citationCount} kutipan valid di korpus\n";

    // -- HARUS: agen tidak pernah membuat record approvals
    $approvalAfter = Approval::query()->count();
    if ($approvalAfter !== $approvalBefore) {
        $fail("Agen mengubah jumlah approvals ({$approvalBefore} -> {$approvalAfter})");
    }
    echo "[4/5] OK: jumlah approvals tidak berubah ({$approvalBefore})\n";

    // -- HARUS: total latency < budget (default 30 detik)
    $budgetMs = ((int) config('hakku.latency_budget_seconds', 30)) * 1000;
    if ($result->exceededBudget || $result->totalMs >= $budgetMs) {
        $fail("Total latency {$result->totalMs} ms melewati budget {$budgetMs} ms");
    }
    echo "[5/5] OK: total latency = {$result->totalMs} ms (< budget {$budgetMs} ms, provider={$result->provider})\n";
} finally {
    DB::rollBack();
}

echo "=== [HAKKU] H4 VERIFIKASI SELESAI (EXIT 0) ===\n";
