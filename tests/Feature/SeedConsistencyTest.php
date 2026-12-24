<?php

namespace Tests\Feature;

use App\Models\DisputeCase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedConsistencyTest extends TestCase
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

    public function test_seeded_sent_escalated_and_resolved_cases_have_accurate_facts_step(): void
    {
        $expectedSteps = [
            'HK-2026-0002' => ['status' => 'sent', 'stage' => 'bank', 'step' => 1],
            'HK-2026-0004' => ['status' => 'escalate_ready', 'stage' => 'platform', 'step' => 2],
            'HK-2026-0006' => ['status' => 'won', 'stage' => 'bank', 'step' => 1],
            'HK-2026-0007' => ['status' => 'lost', 'stage' => 'platform', 'step' => 2],
        ];

        foreach ($expectedSteps as $caseNumber => $expected) {
            $case = DisputeCase::query()->where('case_number', $caseNumber)->firstOrFail();

            $this->assertSame($expected['status'], $case->status, "Status {$caseNumber} tidak sesuai.");
            $this->assertSame($expected['stage'], $case->current_stage, "Stage {$caseNumber} tidak sesuai.");
            $this->assertArrayHasKey('step', $case->facts ?? [], "facts['step'] kosong pada {$caseNumber}.");
            $this->assertSame($expected['step'], (int) $case->facts['step'], "facts['step'] salah pada {$caseNumber}.");
        }
    }

    public function test_seeded_sent_case_escalates_to_exact_next_ladder_rung_without_skip_or_repeat(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0002')->firstOrFail();

        // HK-2026-0002: failed_debit (bank -> ojk -> laps), awal sent/bank step=1
        $this->assertSame('sent', $case->status);
        $this->assertSame('bank', $case->current_stage);
        $this->assertSame(1, (int) ($case->facts['step'] ?? 0));

        // Eskalasi ke tahap berikutnya harus ojk (bukan mengulang bank, bukan lompat laps)
        $this->actingAs($owner)
            ->post(route('cases.escalate', $case->case_number))
            ->assertRedirect(route('cases.show', $case->case_number));

        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('ojk', $case->current_stage);

        $draft = $case->complaints()->firstOrFail();
        $this->assertSame('ojk', $draft->recipient_stage);
        $this->assertNull($draft->sent_at);

        // Setujui & kirim draf OJK -> facts['step'] naik jadi 2, stage tetap ojk
        $this->actingAs($owner)
            ->post(route('cases.approve', $case->case_number), [
                'complaint_id' => $draft->id,
                'consent' => '1',
                'and_send' => '1',
            ])
            ->assertRedirect(route('cases.show', $case->case_number));

        $case->refresh();
        $this->assertSame('sent', $case->status);
        $this->assertSame('ojk', $case->current_stage);
        $this->assertSame(2, (int) ($case->facts['step'] ?? 0));
    }
}
