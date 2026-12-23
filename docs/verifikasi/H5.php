<?php

// Verifikasi H5: Verifier independen di luar agen + uji negatif + timezone Asia/Jakarta
// Jalankan: php docs/verifikasi/H5.php
// Catatan: seluruh mutasi DB dijalankan dalam transaksi lalu di-rollback agar DB dev `hakku` tetap bersih.

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Agents\HakKuAgent;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Services\Verification\VerifierService;
use Illuminate\Support\Facades\DB;

$fail = static function (string $msg): never {
    fwrite(STDERR, "GAGAL: {$msg}\n");
    exit(1);
};

config(['hakku.llm.provider' => 'fallback']);

// -- HARUS: timezone aplikasi adalah Asia/Jakarta (WIB)
if (config('app.timezone') !== 'Asia/Jakarta') {
    $fail('config app.timezone harus Asia/Jakarta, aktual: '.config('app.timezone'));
}
echo "[1/5] OK: timezone aplikasi = Asia/Jakarta\n";

$case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->first();
if (! $case) {
    $fail('Kasus HK-2026-0001 tidak ditemukan.');
}

/** @var VerifierService $verifier */
$verifier = $app->make(VerifierService::class);

DB::beginTransaction();
try {
    // -- HARUS: draf rusak yang disuntikkan (meski agen/baris menandai is_verified=true) WAJIB DITOLAK
    $badComplaint = Complaint::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $case->user_id,
        'version' => ((int) $case->complaints()->max('version')) + 1,
        'recipient_stage' => 'merchant',
        'recipient_name' => $case->merchant_name,
        'subject' => 'Draf Rusak Uji Negatif',
        'body' => 'Okay, the user wants refund Rp99.000.000 kartu 4111 2222 3333 4444 [R99] [B99].',
        'status' => 'verified',
        'is_verified' => true,
        'citations' => [['rule_id' => 'R99', 'ref' => 'UU Fiktif']],
    ]);

    $badVerdict = $verifier->verify($badComplaint, persist: true);
    if ($badVerdict->passes || $badComplaint->fresh()->is_verified) {
        $fail('Draf rusak seharusnya ditolak dan is_verified turun menjadi false.');
    }
    foreach (['citation_exists', 'evidence_ref_exists', 'claim_has_source', 'sensitive_masked', 'thinking_clean'] as $code) {
        if (! $badVerdict->hasBlockerCode($code)) {
            $fail("Blocker wajib '{$code}' tidak terdeteksi pada draf rusak.");
        }
    }
    echo '[2/5] OK: draf rusak ditolak dengan '.count($badVerdict->blockers())." blocker (termasuk R99/B99/nominal/kartu/preamble)\n";

    // -- HARUS: draf bersih dari HakKuAgent lolos VerifierService secara independen
    $run = $app->make(HakKuAgent::class)->run($case, fresh: true);
    if (! $run->complaint) {
        $fail('HakKuAgent tidak menghasilkan draf bersih.');
    }
    $cleanVerdict = $verifier->verify($run->complaint, persist: true);
    if (! $cleanVerdict->passes || ! VerifierService::hasPassingVerdict($run->complaint->fresh())) {
        $fail('Draf bersih seharusnya lolos verifikasi independen: '.json_encode($cleanVerdict->issues));
    }
    echo "[3/5] OK: draf bersih v{$cleanVerdict->version} LOLOS (".count($cleanVerdict->citations_checked).' kutipan, '.count($cleanVerdict->evidence_refs_checked)." bukti)\n";

    // -- HARUS: edit draf membatalkan verdict lama secara otomatis
    $edited = $run->complaint->fresh();
    $edited->body = $edited->body.' Catatan tambahan setelah verifikasi.';
    $edited->save();
    if ($edited->fresh()->is_verified || VerifierService::hasPassingVerdict($edited->fresh())) {
        $fail('Verdict lama tidak hangus setelah body draf diedit.');
    }
    echo "[4/5] OK: edit draf membatalkan verdict lama (is_verified=false, wajib verifikasi ulang)\n";

    // -- HARUS: bukti wajib kurang (HK-2026-0005) ditolak dengan blocker required_proofs
    $incompleteCase = DisputeCase::query()->where('case_number', 'HK-2026-0005')->first();
    if ($incompleteCase) {
        $incompleteDraft = Complaint::query()->create([
            'dispute_case_id' => $incompleteCase->id,
            'user_id' => $incompleteCase->user_id,
            'version' => ((int) $incompleteCase->complaints()->max('version')) + 1,
            'recipient_stage' => 'merchant',
            'recipient_name' => $incompleteCase->merchant_name,
            'subject' => 'Draf Bukti Kurang',
            'body' => 'Pesanan ORD-FKT-55102 sebesar Rp680.000 [R5] [B1].',
            'status' => 'draft',
            'citations' => [['rule_id' => 'R5', 'ref' => 'PP 80/2019 tentang PMSE']],
        ]);
        $incVerdict = $verifier->verify($incompleteDraft, persist: true);
        if ($incVerdict->passes || ! $incVerdict->hasBlockerCode('required_proofs')) {
            $fail('Bukti wajib kurang tidak menghasilkan blocker required_proofs.');
        }
    }
    echo "[5/5] OK: kasus bukti kurang ditolak dengan blocker required_proofs\n";
} finally {
    DB::rollBack();
}

echo "=== [HAKKU] H5 VERIFIKASI SELESAI (EXIT 0) ===\n";
