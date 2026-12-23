<?php

// Verifikasi H9: Sandbox Outbox Penerima, Simulasi Balasan, Scan Deadline SLA, & Idempotensi
// Jalankan: php docs/verifikasi/H9.php
// Catatan: memakai fixture sendiri dalam transaksi rollback agar DB dev `hakku` tetap bersih.

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Agents\HakKuAgent;
use App\Models\Approval;
use App\Models\DisputeCase;
use App\Models\Escalation;
use App\Models\Evidence;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\Sandbox\OutboxService;
use Illuminate\Support\Facades\DB;

$fail = static function (string $msg): never {
    fwrite(STDERR, "GAGAL: {$msg}\n");
    exit(1);
};

config(['hakku.llm.provider' => 'fallback']);

/** @var OutboxService $outboxService */
$outboxService = $app->make(OutboxService::class);
/** @var HakKuAgent $agent */
$agent = $app->make(HakKuAgent::class);

$makeSentFixture = static function (User $user, string $number, string $category, string $slug, string $stage) use ($agent, $outboxService): DisputeCase {
    $case = DisputeCase::query()->create([
        'user_id' => $user->id,
        'case_number' => $number,
        'title' => "Fixture H9 {$number}",
        'category' => $category,
        'rule_pack_slug' => $slug,
        'status' => 'drafting',
        'merchant_name' => 'Merchant Sandbox H9',
        'claim_amount' => 500000,
        'currency' => 'IDR',
        'summary' => 'Fixture pengujian sandbox outbox dan eskalasi H9.',
        'current_stage' => $stage,
        'deadline_at' => now('Asia/Jakarta')->addDays(7),
    ]);

    $kinds = $category === 'failed_debit' ? ['bank_statement', 'receipt', 'chat'] : ['receipt', 'chat', 'photo'];
    foreach ($kinds as $kind) {
        Evidence::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'kind' => $kind,
            'title' => "Bukti {$kind} {$number}",
            'raw_text' => "Teks bukti dummy {$kind} untuk {$number}",
        ]);
    }

    $run = $agent->run($case, fresh: true);
    $complaint = $run->complaint;
    Approval::query()->create([
        'dispute_case_id' => $case->id,
        'complaint_id' => $complaint->id,
        'user_id' => $user->id,
        'decision' => 'approved',
        'consent_checked' => true,
        'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim.',
        'decided_at' => now('Asia/Jakarta'),
    ]);

    $sentAt = now('Asia/Jakarta');
    $complaint->status = 'sent';
    $complaint->sent_at = $sentAt;
    $complaint->save();
    $case->status = 'sent';
    $case->save();

    $outboxService->recordSent($case, $complaint, $sentAt, $case->deadline_at);

    return $case->fresh();
};

DB::beginTransaction();
try {
    $user = User::query()->create([
        'name' => 'User Fixture H9',
        'email' => 'fixture-h9@hakku.test',
        'password' => bcrypt('password'),
    ]);

    // -- HARUS: kirim mencatat surat keluar di outbox_messages dengan is_simulated=true & kanal benar
    $caseOk = $makeSentFixture($user, 'HK-H9-OK', 'refund_ecommerce', 'refund-ecommerce', 'merchant');
    $outboxOk = OutboxMessage::query()->where('dispute_case_id', $caseOk->id)->first();
    if (! $outboxOk || $outboxOk->channel !== 'merchant' || ! $outboxOk->is_simulated) {
        $fail('Outbox record tidak terbentuk dengan kanal merchant / is_simulated=true.');
    }
    echo "[1/6] OK: outbox tercatat (channel={$outboxOk->channel}, v{$outboxOk->complaint_version}, is_simulated=true)\n";

    // -- HARUS: balasan ok -> status won, recovered_amount tercatat, deadline_at selesai (null)
    $resOk = $outboxService->simulateReply($caseOk, 'ok');
    if ($resOk['status'] !== 'won' || (int) $resOk['recovered_amount'] !== 500000 || $caseOk->fresh()->deadline_at !== null) {
        $fail('Balasan ok tidak menghasilkan won + nominal pulih + deadline selesai.');
    }
    echo "[2/6] OK: balasan 'ok' -> status=won, dana pulih=Rp500.000, deadline selesai\n";

    // -- HARUS: balasan no -> escalate_ready, naik tahap ladder, draf baru disiapkan tanpa approval & tanpa kirim
    $caseNo = $makeSentFixture($user, 'HK-H9-NO', 'refund_ecommerce', 'refund-ecommerce', 'merchant');
    $approvalsBeforeNo = Approval::query()->where('dispute_case_id', $caseNo->id)->count();
    $resNo = $outboxService->simulateReply($caseNo, 'no');
    if ($resNo['status'] !== 'escalate_ready' || $resNo['next_stage'] !== 'platform' || ! $resNo['draft']) {
        $fail('Balasan no tidak menyiapkan eskalasi platform + draf baru.');
    }
    if ($resNo['draft']->sent_at !== null || Approval::query()->where('dispute_case_id', $caseNo->id)->count() !== $approvalsBeforeNo) {
        $fail('Balasan no tidak boleh mengirim atau membuat approval baru.');
    }
    echo "[3/6] OK: balasan 'no' -> escalate_ready (platform), draf v{$resNo['draft']->version} belum dikirim & tanpa approval baru\n";

    // -- HARUS: deadline lewat + scanOverdueDeadlines -> escalate_ready, draf ojk tersiap, TIDAK terkirim
    $caseDue = $makeSentFixture($user, 'HK-H9-DUE', 'failed_debit', 'transaksi-gagal-terdebet', 'bank');
    $caseDue->deadline_at = now('Asia/Jakarta')->subHours(2);
    $caseDue->save();
    $scan1 = $outboxService->scanOverdueDeadlines();
    $caseDue->refresh();
    $newDueDraft = $caseDue->complaints()->first();
    if ($caseDue->status !== 'escalate_ready' || $caseDue->current_stage !== 'ojk' || ! $newDueDraft || $newDueDraft->sent_at !== null) {
        $fail('Scan deadline tidak memindahkan kasus ke escalate_ready (ojk) dengan draf belum terkirim.');
    }
    echo "[4/6] OK: scan deadline memicu escalate_ready (ojk), draf v{$newDueDraft->version} disiapkan (scanned={$scan1['scanned']}, escalated={$scan1['escalated']})\n";

    // -- HARUS: scan ulang / prepareEscalation ulang idempoten (tidak menggandakan eskalasi atau draf)
    $escCount = Escalation::query()->where('dispute_case_id', $caseDue->id)->count();
    $cmpCount = $caseDue->complaints()->count();
    $repeat = $outboxService->prepareEscalation($caseDue, 'Scan ulang idempoten');
    if ($repeat['created'] !== false
        || Escalation::query()->where('dispute_case_id', $caseDue->id)->count() !== $escCount
        || $caseDue->complaints()->count() !== $cmpCount
    ) {
        $fail('Eskalasi tidak idempoten saat dipanggil ulang.');
    }
    // Pastikan tidak ada approval untuk draf eskalasi baru
    $hasApprovalNewDraft = Approval::query()->where('complaint_id', $newDueDraft->id)->exists();
    if ($hasApprovalNewDraft) {
        $fail('Draf eskalasi tidak boleh memiliki approval otomatis.');
    }
    echo "[5/6] OK: eskalasi idempoten (0 duplikasi) dan invarian HITL utuh (draf baru tanpa approval)\n";

    // -- HARUS: tangga penuh 3 anak tangga (merchant -> platform -> bpsk -> won) berjalan mulus dengan 3 approval manusia
    $ladderCase = $makeSentFixture($user, 'HK-H9-LADDER', 'refund_ecommerce', 'refund-ecommerce', 'merchant');
    $expectedNextStages = ['platform', 'bpsk'];
    foreach ($expectedNextStages as $expectedStage) {
        $rej = $outboxService->simulateReply($ladderCase->fresh(), 'no');
        if ($rej['status'] !== 'escalate_ready' || $rej['next_stage'] !== $expectedStage || ! $rej['draft']) {
            $fail("Tangga eskalasi gagal menyiapkan tahap {$expectedStage}.");
        }
        $nextDraft = $rej['draft'];
        Approval::query()->create([
            'dispute_case_id' => $ladderCase->id,
            'complaint_id' => $nextDraft->id,
            'user_id' => $user->id,
            'decision' => 'approved',
            'consent_checked' => true,
            'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim.',
            'decided_at' => now('Asia/Jakarta'),
        ]);
        $sentAt = now('Asia/Jakarta');
        $nextDraft->status = 'sent';
        $nextDraft->sent_at = $sentAt;
        $nextDraft->save();
        $ladderCase->refresh();
        $ladderCase->status = 'sent';
        $ladderCase->current_stage = $expectedStage;
        $ladderCase->save();
        $outboxService->recordSent($ladderCase, $nextDraft, $sentAt, $sentAt->copy()->addDays(14));
    }
    $finalWin = $outboxService->simulateReply($ladderCase->fresh(), 'ok');
    $approvalCount = Approval::query()->where('dispute_case_id', $ladderCase->id)->count();
    $outboxCount = OutboxMessage::query()->where('dispute_case_id', $ladderCase->id)->count();
    if ($finalWin['status'] !== 'won' || $approvalCount !== 3 || $outboxCount !== 3) {
        $fail("Tangga penuh gagal (status={$finalWin['status']}, approvals={$approvalCount}, outbox={$outboxCount}).");
    }
    echo "[6/6] OK: tangga penuh merchant -> platform -> bpsk -> won (approvals={$approvalCount}, outbox={$outboxCount})\n";
} finally {
    DB::rollBack();
}

echo "=== [HAKKU] H9 VERIFIKASI SELESAI (EXIT 0) ===\n";
