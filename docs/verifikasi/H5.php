<?php

// Verifikasi H5: Verifier independen di luar agen + uji negatif + timezone Asia/Jakarta
// Jalankan: php docs/verifikasi/H5.php
// Catatan: membuat fixture sendiri di dalam transaksi lalu di-rollback agar deterministik dan DB dev tetap bersih.

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Agents\HakKuAgent;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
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

/** @var VerifierService $verifier */
$verifier = $app->make(VerifierService::class);

DB::beginTransaction();
try {
    $user = User::query()->create([
        'name' => 'Fixture H5 User',
        'email' => 'fixture-h5@hakku.test',
        'password' => bcrypt('password'),
    ]);

    $case = DisputeCase::query()->create([
        'user_id' => $user->id,
        'case_number' => 'HK-FIX-H5-0001',
        'title' => 'Refund fixture H5 lengkap',
        'category' => 'refund_ecommerce',
        'rule_pack_slug' => 'refund-ecommerce',
        'status' => 'drafting',
        'merchant_name' => 'Toko Fixture H5 (Fiktif)',
        'claim_amount' => 4250000,
        'currency' => 'IDR',
        'current_stage' => 'merchant',
        'summary' => 'Pesanan laptop fixture H5 rusak saat tiba.',
        'facts' => ['order_id' => 'INV-FIX-H5'],
    ]);

    Evidence::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $user->id,
        'kind' => 'receipt',
        'title' => 'Invoice INV-FIX-H5',
        'raw_text' => 'Invoice INV-FIX-H5 Rp4.250.000.',
    ]);
    Evidence::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $user->id,
        'kind' => 'photo',
        'title' => 'Foto Layar Retak H5',
        'raw_text' => 'Layar retak saat unboxing.',
    ]);
    Evidence::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $user->id,
        'kind' => 'chat',
        'title' => 'Chat Penolakan H5',
        'raw_text' => 'Penjual menolak retur.',
    ]);

    // -- HARUS: draf rusak yang disuntikkan (meski menandai is_verified=true) WAJIB DITOLAK
    $badComplaint = Complaint::query()->create([
        'dispute_case_id' => $case->id,
        'user_id' => $user->id,
        'version' => 1,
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
    echo '[2/5] OK: draf rusak v1 ditolak dengan '.count($badVerdict->blockers())." blocker (R99/B99/nominal/kartu/preamble)\n";

    // -- HARUS: draf bersih dari HakKuAgent (v2) lolos VerifierService secara independen
    $run = $app->make(HakKuAgent::class)->run($case, fresh: true);
    if (! $run->complaint || $run->complaint->version !== 2) {
        $fail('HakKuAgent tidak menghasilkan draf bersih v2 deterministik.');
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

    // -- HARUS: bukti wajib kurang ditolak dengan blocker required_proofs
    $incompleteCase = DisputeCase::query()->create([
        'user_id' => $user->id,
        'case_number' => 'HK-FIX-H5-0002',
        'title' => 'Kasus fixture bukti kurang',
        'category' => 'refund_ecommerce',
        'rule_pack_slug' => 'refund-ecommerce',
        'status' => 'need_evidence',
        'merchant_name' => 'Toko Kurang Bukti',
        'claim_amount' => 680000,
        'currency' => 'IDR',
        'facts' => ['order_id' => 'ORD-FIX-H5'],
    ]);
    Evidence::query()->create([
        'dispute_case_id' => $incompleteCase->id,
        'user_id' => $user->id,
        'kind' => 'receipt',
        'title' => 'Struk ORD-FIX-H5',
        'raw_text' => 'ORD-FIX-H5 Rp680.000',
    ]);
    $incompleteDraft = Complaint::query()->create([
        'dispute_case_id' => $incompleteCase->id,
        'user_id' => $user->id,
        'version' => 1,
        'recipient_stage' => 'merchant',
        'recipient_name' => $incompleteCase->merchant_name,
        'subject' => 'Draf Bukti Kurang',
        'body' => 'Pesanan ORD-FIX-H5 sebesar Rp680.000 [R5] [B1].',
        'status' => 'draft',
        'citations' => [['rule_id' => 'R5', 'ref' => 'PP 80/2019 tentang PMSE']],
    ]);
    $incVerdict = $verifier->verify($incompleteDraft, persist: true);
    if ($incVerdict->passes || ! $incVerdict->hasBlockerCode('required_proofs')) {
        $fail('Bukti wajib kurang tidak menghasilkan blocker required_proofs.');
    }
    echo "[5/5] OK: kasus bukti kurang ditolak dengan blocker required_proofs\n";
} finally {
    DB::rollBack();
}

echo "=== [HAKKU] H5 VERIFIKASI SELESAI (EXIT 0) ===\n";
