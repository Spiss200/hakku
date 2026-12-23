<?php

namespace Tests\Feature;

use App\Agents\HakKuAgent;
use App\Agents\Tools\ToolRegistry;
use App\Models\Approval;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
use App\Services\AI\LlmManager;
use App\Services\RulePackService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HakKuAgentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'hakku.llm.provider' => 'fallback',
            'hakku.agent.max_steps' => 12,
            'hakku.latency_budget_seconds' => 30,
        ]);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_tool_registry_contains_all_nine_required_tools(): void
    {
        $registry = app(ToolRegistry::class);

        $expected = [
            'parse_evidence',
            'mask_sensitive',
            'classify_dispute',
            'load_rule_pack',
            'check_required_proofs',
            'draft_complaint',
            'verify_citations',
            'schedule_deadline',
            'send_via_user',
        ];

        $this->assertSame($expected, $registry->names());
    }

    public function test_full_cycle_via_fallback_produces_valid_log_citations_and_approval_status(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        // Tambahkan bukti dengan pola sensitif untuk menguji mask_sensitive tanpa mengubah raw_text
        $rawSensitive = 'Kartu 4111 2222 3333 4444, rekening 123456789012, kode OTP 654321.';
        $evidence = Evidence::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $case->user_id,
            'kind' => 'receipt',
            'title' => 'Struk Tambahan Dummy',
            'raw_text' => $rawSensitive,
        ]);

        $approvalCountBefore = Approval::query()->count();

        $result = app(HakKuAgent::class)->run($case, fresh: true);

        // Minimal 7 langkah (seluruh 9 tool dieksekusi)
        $this->assertGreaterThanOrEqual(7, count($result->toolLog));
        $this->assertCount(9, $result->toolLog);
        $this->assertSame('approval', $result->status);
        $this->assertSame('approval', $result->case->status);
        $this->assertNotNull($result->complaint);
        $this->assertGreaterThan(0, $result->citationCount);
        $this->assertFalse($result->exceededBudget);
        $this->assertSame('fallback', $result->provider);

        // Struktur baku setiap entri tool_log
        $requiredKeys = ['step', 'tool', 'args_ringkas', 'hasil_ringkas', 'ms', 'ok', 'provider'];
        foreach ($result->toolLog as $idx => $entry) {
            $this->assertSame($requiredKeys, array_keys($entry));
            $this->assertSame($idx + 1, $entry['step']);
            $this->assertIsInt($entry['ms']);
            $this->assertIsBool($entry['ok']);
        }

        // Kutipan aturan seluruhnya valid di korpus
        $rulePackService = app(RulePackService::class);
        foreach ($result->complaint->citations as $cit) {
            $this->assertTrue($rulePackService->hasCitation($result->case->rule_pack_slug, $cit['rule_id']));
        }

        // Bukti asli TIDAK berubah; teks kerja tersamarkan
        $evidence->refresh();
        $this->assertSame($rawSensitive, $evidence->raw_text);
        $this->assertStringNotContainsString('4111 2222 3333 4444', (string) $evidence->masked_text);
        $this->assertStringNotContainsString('123456789012', (string) $evidence->masked_text);
        $this->assertStringNotContainsString('654321', (string) $evidence->masked_text);
        $this->assertStringContainsString('[OTP-DISEMBUNYIKAN]', (string) $evidence->masked_text);

        // INVARIAN KERAS: agen tidak pernah membuat record approvals
        $this->assertSame($approvalCountBefore, Approval::query()->count());
    }

    public function test_missing_required_proofs_stops_at_need_evidence_without_drafting(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0005')->firstOrFail();
        $complaintsBefore = $case->complaints()->count();

        $result = app(HakKuAgent::class)->run($case, fresh: true);

        $this->assertSame('need_evidence', $result->status);
        $this->assertSame('need_evidence', $result->case->status);
        $this->assertContains('photo', $result->missingProofs);
        $this->assertContains('photo', $result->case->facts['missing_proofs'] ?? []);
        $this->assertNull($result->complaint);
        $this->assertSame($complaintsBefore, $case->complaints()->count());

        $toolsRan = array_column($result->toolLog, 'tool');
        $this->assertNotContains('draft_complaint', $toolsRan);
        $this->assertNotContains('send_via_user', $toolsRan);
    }

    public function test_send_via_user_without_approval_is_blocked_and_status_is_not_sent(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $approvalCountBefore = Approval::query()->count();

        $result = app(HakKuAgent::class)->run($case, fresh: true);

        $sendEntry = collect($result->toolLog)->firstWhere('tool', 'send_via_user');
        $this->assertNotNull($sendEntry);
        $this->assertFalse($sendEntry['ok']);
        $this->assertStringContainsString('Diblokir', $sendEntry['hasil_ringkas']);
        $this->assertNotSame('sent', $result->case->status);
        $this->assertSame('approval', $result->case->status);
        $this->assertSame($approvalCountBefore, Approval::query()->count());
    }

    public function test_agent_respects_max_steps_limit_and_stops_with_explicit_reason(): void
    {
        config(['hakku.agent.max_steps' => 3]);
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $result = app(HakKuAgent::class)->run($case, fresh: true);

        $this->assertTrue($result->stoppedByMaxSteps);
        $this->assertSame(3, $result->stepsExecuted);
        $this->assertCount(3, $result->toolLog);
        $this->assertSame('drafting', $result->status);
        $this->assertStringContainsString('max_steps', $result->stopReason);
        $this->assertStringContainsString('max_steps', $result->case->facts['agent_stop_reason'] ?? '');
        $this->assertNull($result->complaint);
    }

    public function test_rerun_increments_complaint_version_idempotently_without_duplicates(): void
    {
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $initialMaxVersion = (int) $case->complaints()->max('version');
        $initialCount = $case->complaints()->count();

        $run1 = app(HakKuAgent::class)->run($case, fresh: true);
        $run2 = app(HakKuAgent::class)->run($case->fresh());

        $this->assertSame($initialMaxVersion + 1, $run1->complaint->version);
        $this->assertSame($initialMaxVersion + 2, $run2->complaint->version);
        $this->assertSame($initialCount + 2, $case->complaints()->count());

        $versions = $case->complaints()->pluck('version')->all();
        $this->assertSame(count($versions), count(array_unique($versions)));
    }

    public function test_verify_citations_rejects_hallucinated_rule_id_from_llm(): void
    {
        config([
            'hakku.llm.provider' => 'ollama',
            'hakku.llm.ollama.host' => 'http://ollama.test:11434',
            'hakku.llm.ollama.retry' => 0,
            'hakku.llm.api.base_url' => '',
            'hakku.llm.api.key' => '',
        ]);

        Http::fake([
            'http://ollama.test:11434/api/chat' => Http::response([
                'model' => 'qwen3:4b',
                'message' => [
                    'content' => json_encode([
                        'subject' => 'Draf dengan kutipan palsu',
                        'body' => 'Merujuk pasal fiktif [R99] dan bukti [B1].',
                        'citations' => [['rule_id' => 'R99', 'ref' => 'UU Fiktif']],
                        'evidence_refs' => ['B1'],
                    ]),
                ],
            ], 200),
        ]);

        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaintsBefore = $case->complaints()->count();

        app(LlmManager::class)->useDriver(null);
        $result = app(HakKuAgent::class)->run($case, fresh: true);

        $verifyEntry = collect($result->toolLog)->firstWhere('tool', 'verify_citations');
        $this->assertNotNull($verifyEntry);
        $this->assertFalse($verifyEntry['ok']);
        $this->assertStringContainsString('R99', $verifyEntry['hasil_ringkas']);
        $this->assertSame('drafting', $result->status);
        $this->assertNull($result->complaint);
        $this->assertSame($complaintsBefore, $case->complaints()->count());
    }

    public function test_hakku_run_command_outputs_table_and_summary(): void
    {
        $this->artisan('hakku:run', ['case_number' => 'HK-2026-0001', '--fresh' => true])
            ->expectsOutputToContain('HakKuAgent: HK-2026-0001')
            ->expectsOutputToContain('Status akhir  : approval')
            ->expectsOutputToContain('parse_evidence')
            ->expectsOutputToContain('send_via_user')
            ->assertExitCode(0);

        $this->artisan('hakku:run', ['case_number' => 'HK-TIDAK-ADA'])
            ->expectsOutputToContain('tidak ditemukan')
            ->assertExitCode(1);
    }

    public function test_agent_never_creates_approval_for_other_user_case(): void
    {
        $user = User::factory()->create();
        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-TEST-NOAPP',
            'title' => 'Refund pesanan rusak dummy',
            'status' => 'drafting',
            'merchant_name' => 'Toko Uji',
            'claim_amount' => 250000,
        ]);

        foreach (['receipt', 'chat', 'photo'] as $kind) {
            Evidence::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $user->id,
                'kind' => $kind,
                'title' => "Bukti {$kind}",
                'raw_text' => "Isi bukti dummy {$kind}",
            ]);
        }

        $approvalCountBefore = Approval::query()->count();
        $result = app(HakKuAgent::class)->run($case);

        $this->assertSame('approval', $result->status);
        $this->assertSame($approvalCountBefore, Approval::query()->count());
        $this->assertSame(0, $case->approvals()->count());
    }
}
