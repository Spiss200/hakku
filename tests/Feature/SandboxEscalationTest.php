<?php

namespace Tests\Feature;

use App\Agents\HakKuAgent;
use App\Jobs\ScanOverdueDeadlinesJob;
use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Escalation;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\Sandbox\OutboxService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SandboxEscalationTest extends TestCase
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

    private function demoUser(): User
    {
        return User::query()->where('email', 'demo@hakku.test')->firstOrFail();
    }

    private function sendCaseViaHttp(User $user, DisputeCase $case): Complaint
    {
        $run = app(HakKuAgent::class)->run($case, fresh: true);
        $complaint = $run->complaint;

        $this->actingAs($user)
            ->post(route('cases.approve', $case->case_number), [
                'complaint_id' => $complaint->id,
                'consent' => '1',
                'and_send' => '1',
            ])
            ->assertRedirect(route('cases.show', $case->case_number));

        return $complaint->fresh();
    }

    public function test_send_records_outbox_message_with_channel_and_sla(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $complaint = $this->sendCaseViaHttp($user, $case);
        $case->refresh();

        $outbox = OutboxMessage::query()
            ->where('dispute_case_id', $case->id)
            ->where('complaint_id', $complaint->id)
            ->first();

        $this->assertNotNull($outbox);
        $this->assertSame('merchant', $outbox->channel);
        $this->assertSame($complaint->version, $outbox->complaint_version);
        $this->assertSame('waiting', $outbox->reply_status);
        $this->assertTrue($outbox->is_simulated);
        $this->assertNotNull($outbox->sent_at);
        $this->assertNotNull($outbox->sla_due_at);
        $this->assertSame(
            $case->deadline_at->copy()->setTimezone('Asia/Jakarta')->toDateString(),
            $outbox->sla_due_at->copy()->setTimezone('Asia/Jakarta')->toDateString()
        );

        // Halaman /inbox menampilkan kanal & label SIMULASI
        $this->actingAs($user)
            ->get(route('inbox.index', ['channel' => 'merchant']))
            ->assertOk()
            ->assertSee('SIMULASI')
            ->assertSee($case->case_number)
            ->assertSee('Menunggu balasan');
    }

    public function test_simulated_reply_ok_marks_won_records_recovered_amount_and_clears_deadline(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $this->sendCaseViaHttp($user, $case);

        $this->actingAs($user)
            ->post(route('cases.reply', $case->case_number), ['outcome' => 'ok'])
            ->assertRedirect(route('cases.show', $case->case_number))
            ->assertSessionHas('success');

        $case->refresh();
        $this->assertSame('won', $case->status);
        $this->assertSame((int) $case->claim_amount, (int) ($case->facts['recovered_amount'] ?? 0));
        $this->assertTrue((bool) ($case->facts['simulated_reply']['is_simulated'] ?? false));
        $this->assertNull($case->deadline_at);
        $this->assertNotNull($case->resolved_at);

        $outbox = $case->outboxMessages()->firstOrFail();
        $this->assertSame('refunded', $outbox->reply_status);
        $this->assertSame((int) $case->claim_amount, (int) $outbox->recovered_amount);
        $this->assertTrue($outbox->is_simulated);
    }

    public function test_simulated_reply_no_sets_escalate_ready_and_prepares_next_stage_draft_without_sending(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $sentComplaint = $this->sendCaseViaHttp($user, $case);
        $approvalCountBefore = Approval::query()->where('dispute_case_id', $case->id)->count();

        $this->actingAs($user)
            ->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])
            ->assertRedirect(route('cases.show', $case->case_number))
            ->assertSessionHas('warning');

        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('platform', $case->current_stage);

        $outbox = $case->outboxMessages()->firstOrFail();
        $this->assertSame('rejected', $outbox->reply_status);
        $this->assertTrue($outbox->is_simulated);

        $newDraft = $case->complaints()->firstOrFail();
        $this->assertSame($sentComplaint->version + 1, $newDraft->version);
        $this->assertSame('platform', $newDraft->recipient_stage);
        $this->assertNull($newDraft->sent_at);
        $this->assertNotSame('sent', $newDraft->status);

        // Tidak ada approval baru yang dibuat otomatis
        $this->assertSame($approvalCountBefore, Approval::query()->where('dispute_case_id', $case->id)->count());

        // Invarian HITL: draf eskalasi baru TETAP tidak bisa dikirim tanpa approval manusia
        $this->actingAs($user)
            ->postJson(route('cases.send', $case->case_number))
            ->assertStatus(422);
    }

    public function test_overdue_deadline_scan_prepares_escalation_and_draft_without_sending_and_is_idempotent(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0002')->firstOrFail();
        $this->assertSame('sent', $case->status);
        $this->assertSame('bank', $case->current_stage);

        $complaintsBefore = $case->complaints()->count();
        $approvalsBefore = Approval::query()->where('dispute_case_id', $case->id)->count();

        // Majukan waktu melewati SLA (Asia/Jakarta)
        $case->deadline_at = now('Asia/Jakarta')->subDay();
        $case->save();

        // Scan pertama via CLI
        $this->artisan('hakku:scan-deadline')
            ->expectsOutputToContain('HK-2026-0002')
            ->expectsOutputToContain('TIDAK (menunggu approval)')
            ->assertExitCode(0);

        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('ojk', $case->current_stage);
        $this->assertSame($complaintsBefore + 1, $case->complaints()->count());
        $this->assertSame($approvalsBefore, Approval::query()->where('dispute_case_id', $case->id)->count());

        $newDraft = $case->complaints()->firstOrFail();
        $this->assertSame('ojk', $newDraft->recipient_stage);
        $this->assertNull($newDraft->sent_at);

        $escalationsAfterFirst = Escalation::query()->where('dispute_case_id', $case->id)->count();
        $complaintsAfterFirst = $case->complaints()->count();

        // Scan kedua (idempoten): tidak boleh menduplikasi eskalasi maupun draf
        $second = app(OutboxService::class)->scanOverdueDeadlines();
        $this->assertSame(0, $second['escalated']);

        // Panggil prepareEscalation ulang langsung juga wajib idempoten
        $repeat = app(OutboxService::class)->prepareEscalation($case->fresh(), 'Uji idempotensi ulang');
        $this->assertFalse($repeat['created']);

        $this->assertSame($escalationsAfterFirst, Escalation::query()->where('dispute_case_id', $case->id)->count());
        $this->assertSame($complaintsAfterFirst, $case->complaints()->count());

        // Invarian HITL: draf eskalasi hasil scan tetap terkunci tanpa approval
        $this->actingAs($user)
            ->postJson(route('cases.send', $case->case_number))
            ->assertStatus(422);
    }

    public function test_non_owner_receives_403_on_simulated_reply_action(): void
    {
        $stranger = User::factory()->create();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0002')->firstOrFail();

        $this->actingAs($stranger)
            ->post(route('cases.reply', $case->case_number), ['outcome' => 'ok'])
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])
            ->assertForbidden();

        $this->assertSame('sent', $case->fresh()->status);
    }

    public function test_cli_hakku_reply_and_queue_dispatch_and_scheduler_registration(): void
    {
        // CLI hakku:reply ok
        $this->artisan('hakku:reply', ['case_number' => 'HK-2026-0002', 'outcome' => 'ok'])
            ->expectsOutputToContain('SIMULASI SANDBOX')
            ->expectsOutputToContain('Status akhir : won')
            ->assertExitCode(0);

        $this->assertSame('won', DisputeCase::query()->where('case_number', 'HK-2026-0002')->value('status'));

        // Argumen tidak valid -> exit 1
        $this->artisan('hakku:reply', ['case_number' => 'HK-2026-0002', 'outcome' => 'maybe'])
            ->assertExitCode(1);

        // --queue memasukkan job ke antrean
        Queue::fake();
        $this->artisan('hakku:scan-deadline', ['--queue' => true])
            ->assertExitCode(0);
        Queue::assertPushed(ScanOverdueDeadlinesJob::class);

        // Scheduler terdaftar untuk ScanOverdueDeadlinesJob
        $events = app(Schedule::class)->events();
        $hasJob = collect($events)->contains(
            static fn ($event): bool => str_contains((string) $event->description, ScanOverdueDeadlinesJob::class)
                || str_contains((string) $event->command, ScanOverdueDeadlinesJob::class)
        );
        $this->assertTrue($hasJob, 'ScanOverdueDeadlinesJob harus terdaftar pada Laravel Scheduler.');
    }
}
