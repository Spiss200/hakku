<?php

namespace Tests\Feature;

use App\Agents\HakKuAgent;
use App\Agents\Tools\ScheduleDeadlineTool;
use App\Agents\Tools\SendViaUserTool;
use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Services\RulePackService;
use App\Services\Verification\VerifierService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifierIndependenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.timezone' => 'Asia/Jakarta',
            'hakku.llm.provider' => 'fallback',
        ]);

        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeCleanComplaint(DisputeCase $case, array $overrides = []): Complaint
    {
        return Complaint::query()->create(array_merge([
            'dispute_case_id' => $case->id,
            'user_id' => $case->user_id,
            'version' => ((int) $case->complaints()->max('version')) + 1,
            'recipient_stage' => 'merchant',
            'recipient_name' => $case->merchant_name,
            'subject' => "Pengaduan {$case->case_number}",
            'body' => 'Dengan hormat, saya mengajukan refund Rp4.250.000 atas pesanan INV-FKT-90121 berdasarkan [R3] dan [R4]. Bukti terlampir: [B1], [B2], [B3].',
            'status' => 'draft',
            'is_verified' => false,
            'citations' => [
                ['rule_id' => 'R3', 'ref' => 'UU 8/1999 Pasal 4 huruf h'],
                ['rule_id' => 'R4', 'ref' => 'UU 8/1999 Pasal 19'],
            ],
        ], $overrides));
    }

    public function test_clean_draft_passes_all_verifier_checks(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $this->makeCleanComplaint($case);

        $verdict = app(VerifierService::class)->verify($complaint, persist: true);

        $this->assertTrue($verdict->passes);
        $this->assertSame([], $verdict->blockers());
        $this->assertCount(2, $verdict->citations_checked);
        $this->assertCount(3, $verdict->evidence_refs_checked);

        $complaint->refresh();
        $this->assertTrue($complaint->is_verified);
        $this->assertTrue(VerifierService::hasPassingVerdict($complaint));
    }

    public function test_fake_citation_r99_is_blocked(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $this->makeCleanComplaint($case, [
            'body' => 'Pengaduan Rp4.250.000 pesanan INV-FKT-90121 berdasarkan [R99]. Bukti [B1].',
            'citations' => [['rule_id' => 'R99', 'ref' => 'Pasal Fiktif']],
        ]);

        $verdict = app(VerifierService::class)->verify($complaint);

        $this->assertFalse($verdict->passes);
        $this->assertTrue($verdict->hasBlockerCode('citation_exists'));
        $this->assertFalse($complaint->fresh()->is_verified);
    }

    public function test_missing_evidence_ref_b99_is_blocked(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $this->makeCleanComplaint($case, [
            'body' => 'Pengaduan Rp4.250.000 pesanan INV-FKT-90121 berdasarkan [R3]. Bukti [B99].',
        ]);

        $verdict = app(VerifierService::class)->verify($complaint);

        $this->assertFalse($verdict->passes);
        $this->assertTrue($verdict->hasBlockerCode('evidence_ref_exists'));
    }

    public function test_ungrounded_nominal_claim_is_blocked(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $this->makeCleanComplaint($case, [
            'body' => 'Saya menuntut ganti rugi Rp99.000.000 atas pesanan INV-FKT-90121 berdasarkan [R3]. Bukti [B1].',
        ]);

        $verdict = app(VerifierService::class)->verify($complaint);

        $this->assertFalse($verdict->passes);
        $this->assertTrue($verdict->hasBlockerCode('claim_has_source'));
    }

    public function test_raw_card_number_in_body_is_blocked(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $this->makeCleanComplaint($case, [
            'body' => 'Mohon refund Rp4.250.000 ke kartu 4111 2222 3333 4444 pesanan INV-FKT-90121 berdasarkan [R3]. Bukti [B1].',
        ]);

        $verdict = app(VerifierService::class)->verify($complaint);

        $this->assertFalse($verdict->passes);
        $this->assertTrue($verdict->hasBlockerCode('sensitive_masked'));
    }

    public function test_thinking_leak_and_preamble_are_blocked(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $orphan = $this->makeCleanComplaint($case, [
            'body' => "berpikir internal</think>\nRefund Rp4.250.000 pesanan INV-FKT-90121 [R3] [B1].",
        ]);
        $verdict1 = app(VerifierService::class)->verify($orphan);
        $this->assertFalse($verdict1->passes);
        $this->assertTrue($verdict1->hasBlockerCode('thinking_clean'));

        $preamble = $this->makeCleanComplaint($case, [
            'body' => 'Okay, the user wants a complaint letter. Let me draft it: Rp4.250.000 INV-FKT-90121 [R3] [B1].',
        ]);
        $verdict2 = app(VerifierService::class)->verify($preamble);
        $this->assertFalse($verdict2->passes);
        $this->assertTrue($verdict2->hasBlockerCode('thinking_clean'));
    }

    public function test_missing_required_proofs_is_blocked(): void
    {
        // HK-2026-0005 hanya punya receipt + chat (tanpa photo)
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0005')->firstOrFail();
        $complaint = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $case->user_id,
            'version' => 1,
            'recipient_stage' => 'merchant',
            'recipient_name' => $case->merchant_name,
            'subject' => 'Pengaduan belum dikirim',
            'body' => 'Pesanan ORD-FKT-55102 sebesar Rp680.000 berdasarkan [R5] dan bukti [B1].',
            'status' => 'draft',
            'citations' => [['rule_id' => 'R5', 'ref' => 'PP 80/2019 tentang PMSE']],
        ]);

        $verdict = app(VerifierService::class)->verify($complaint);

        $this->assertFalse($verdict->passes);
        $this->assertTrue($verdict->hasBlockerCode('required_proofs'));
    }

    public function test_verifier_ignores_agent_forged_is_verified_flag(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $this->makeCleanComplaint($case, [
            'body' => 'Mengutip pasal fiktif [R99] Rp4.250.000 INV-FKT-90121 [B1].',
            'citations' => [['rule_id' => 'R99', 'ref' => 'Palsu']],
            'is_verified' => true,
            'status' => 'verified',
            'verification_result' => ['passes' => true, 'valid' => true],
        ]);

        $verdict = app(VerifierService::class)->verify($complaint, persist: true);

        $this->assertFalse($verdict->passes);
        $this->assertTrue($verdict->hasBlockerCode('citation_exists'));

        $complaint->refresh();
        $this->assertFalse($complaint->is_verified);
        $this->assertFalse($complaint->verification_result['passes']);
        $this->assertFalse(VerifierService::hasPassingVerdict($complaint));
    }

    public function test_editing_draft_invalidates_previous_verdict_and_blocks_send(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $this->makeCleanComplaint($case);

        $verdict = app(VerifierService::class)->verify($complaint, persist: true);
        $this->assertTrue($verdict->passes);
        $this->assertTrue(VerifierService::hasPassingVerdict($complaint->fresh()));

        // Berikan approval manusia untuk versi ini
        Approval::query()->create([
            'dispute_case_id' => $case->id,
            'complaint_id' => $complaint->id,
            'user_id' => $case->user_id,
            'decision' => 'approved',
            'consent_checked' => true,
            'decided_at' => now(),
        ]);

        // Edit draf + naikkan versi -> verdict lama WAJIB hangus otomatis
        $complaint->body = $complaint->body.' Tambahan klaim revisi.';
        $complaint->version = $complaint->version + 1;
        $complaint->save();

        $complaint->refresh();
        $this->assertFalse($complaint->is_verified);
        $this->assertNull($complaint->verification_result);
        $this->assertFalse(VerifierService::hasPassingVerdict($complaint));

        $sendResult = app(SendViaUserTool::class)->handle([
            'case' => $case,
            'complaint' => $complaint,
        ]);
        $this->assertFalse($sendResult['ok']);
        $this->assertTrue($sendResult['blocked']);
        $this->assertStringContainsString('belum lulus verifikasi', $sendResult['summary']);
    }

    public function test_hakku_verify_command_and_agent_persistence_work(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $agentResult = app(HakKuAgent::class)->run($case, fresh: true);

        $this->assertSame('approval', $agentResult->status);
        $this->assertTrue($agentResult->complaint->is_verified);
        $this->assertTrue(VerifierService::hasPassingVerdict($agentResult->complaint));

        $this->artisan('hakku:verify', [
            'case_number' => 'HK-2026-0001',
            '--draft-version' => $agentResult->complaint->version,
        ])
            ->expectsOutputToContain('Verdict        : LOLOS')
            ->assertExitCode(0);

        $bad = $this->makeCleanComplaint($case, [
            'body' => 'Kutipan palsu [R99] Rp4.250.000 INV-FKT-90121 [B1].',
            'citations' => [['rule_id' => 'R99', 'ref' => 'Palsu']],
        ]);

        $this->artisan('hakku:verify', [
            'case_number' => 'HK-2026-0001',
            '--draft-version' => $bad->version,
        ])
            ->expectsOutputToContain('DITOLAK (BLOCKER)')
            ->expectsOutputToContain('citation_exists')
            ->assertExitCode(1);
    }

    public function test_deadline_uses_asia_jakarta_local_date_plus_sla_days(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        // 24 Des 2026 00:30 WIB (= 23 Des 2026 17:30 UTC). SLA +7 hari HARUS 2026-12-31 (bukan 2026-12-30).
        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 30, 0, 'Asia/Jakarta'));

        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $pack = app(RulePackService::class)->find('refund-ecommerce');

        $scheduled = app(ScheduleDeadlineTool::class)->handle([
            'case' => $case,
            'rule_pack' => $pack,
        ]);

        $this->assertSame('Asia/Jakarta', $scheduled['timezone']);
        $this->assertSame(7, $scheduled['sla_days']);
        $this->assertSame('2026-12-31', $scheduled['deadline_at']->toDateString());
    }
}
