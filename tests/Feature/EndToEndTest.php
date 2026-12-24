<?php

namespace Tests\Feature;

use App\Agents\HakKuAgent;
use App\Exceptions\InvalidTransitionException;
use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
use App\Services\Sandbox\OutboxService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.timezone' => 'Asia/Jakarta',
            'hakku.llm.provider' => 'fallback',
            'hakku.latency_budget_seconds' => 30,
        ]);

        $this->seed(DatabaseSeeder::class);
    }

    private function demoUser(): User
    {
        return User::query()->where('email', 'demo@hakku.test')->firstOrFail();
    }

    public function test_full_http_e2e_flow_matches_human_approval_count(): void
    {
        $user = $this->demoUser();

        // 1. Intake
        $this->actingAs($user)->post(route('cases.store'), [
            'title' => 'Refund mouse wireless rusak tombol klik',
            'category' => 'refund_ecommerce',
            'merchant_name' => 'Toko Periferal Dummy',
            'claim_amount' => 450000,
            'summary' => 'Mouse wireless INV-MS-1002 diterima dengan klik kiri macet dan penjual menolak retur.',
            'order_ref' => 'INV-MS-1002',
            'evidences' => [
                ['kind' => 'receipt', 'title' => 'Nota INV-MS-1002', 'raw_text' => 'INV-MS-1002 Rp450.000'],
                ['kind' => 'chat', 'title' => 'Chat Penjual', 'raw_text' => 'Penjual menolak pengembalian barang.'],
                ['kind' => 'photo', 'title' => 'Foto Unit Mouse', 'raw_text' => 'Tombol klik kiri tidak kembali.'],
            ],
        ])->assertRedirect();

        $case = DisputeCase::query()->where('title', 'Refund mouse wireless rusak tombol klik')->firstOrFail();
        $this->assertSame('need_evidence', $case->status);

        // 2. Jalankan agen (tanpa membuat approval)
        $this->actingAs($user)->post(route('cases.run', $case->case_number))->assertRedirect();
        $case->refresh();
        $this->assertSame('approval', $case->status);
        $this->assertSame(0, Approval::query()->where('dispute_case_id', $case->id)->count());

        $v1 = $case->complaints()->firstOrFail();

        // 3. Setuju (consent) & kirim -> sent (merchant)
        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $v1->id,
            'consent' => '1',
        ])->assertRedirect();
        $this->actingAs($user)->post(route('cases.send', $case->case_number))->assertRedirect();
        $this->assertSame('sent', $case->fresh()->status);

        // 4. Balasan simulasi 'no' -> escalate_ready (platform) + draf v2
        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])->assertRedirect();
        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('platform', $case->current_stage);
        $v2 = $case->complaints()->firstOrFail();
        $this->assertSame(2, $v2->version);

        // 5. Setuju (consent) & kirim draf v2 -> sent (platform)
        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $v2->id,
            'consent' => '1',
            'and_send' => '1',
        ])->assertRedirect();
        $this->assertSame('sent', $case->fresh()->status);

        // 6. Balasan simulasi 'ok' -> won, dana pulih tercatat
        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'ok'])->assertRedirect();
        $case->refresh();
        $this->assertSame('won', $case->status);
        $this->assertSame(450000, (int) ($case->facts['recovered_amount'] ?? 0));

        // Invarian HITL: tepat 2 record approval (v1 & v2), sesuai 2 aksi manusia
        $this->assertSame(2, Approval::query()->where('dispute_case_id', $case->id)->count());
    }

    public function test_full_cli_e2e_flow_with_run_reply_scan_deadline(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        // 1. CLI hakku:run
        $this->artisan('hakku:run', ['case_number' => $case->case_number, '--fresh' => true])
            ->expectsOutputToContain('Status akhir  : approval')
            ->assertExitCode(0);

        $v1 = $case->complaints()->firstOrFail();

        // Gerbang HITL manusia (tidak bisa dilewati CLI)
        Approval::query()->create([
            'dispute_case_id' => $case->id,
            'complaint_id' => $v1->id,
            'user_id' => $user->id,
            'decision' => 'approved',
            'consent_checked' => true,
            'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim.',
            'decided_at' => now('Asia/Jakarta'),
        ]);
        $this->actingAs($user)->post(route('cases.send', $case->case_number))->assertRedirect();

        // 2. CLI hakku:reply no -> escalate_ready (platform)
        $this->artisan('hakku:reply', ['case_number' => $case->case_number, 'outcome' => 'no'])
            ->expectsOutputToContain('Status akhir : escalate_ready')
            ->assertExitCode(0);

        // 3. CLI hakku:scan-deadline tidak menggandakan / tidak mengirim otomatis
        $this->artisan('hakku:scan-deadline')
            ->assertExitCode(0);

        $case->refresh();
        $v2 = $case->complaints()->firstOrFail();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('platform', $case->current_stage);
        $this->assertNull($v2->sent_at);

        // 4. Persetujuan manusia untuk draf v2 -> kirim
        Approval::query()->create([
            'dispute_case_id' => $case->id,
            'complaint_id' => $v2->id,
            'user_id' => $user->id,
            'decision' => 'approved',
            'consent_checked' => true,
            'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim.',
            'decided_at' => now('Asia/Jakarta'),
        ]);
        $this->actingAs($user)->post(route('cases.send', $case->case_number))->assertRedirect();

        // 5. CLI hakku:fast-forward + hakku:scan-deadline -> escalate_ready (bpsk)
        $this->artisan('hakku:fast-forward', ['case_number' => $case->case_number, 'hari' => 20])
            ->assertExitCode(0);
        $this->artisan('hakku:scan-deadline')
            ->expectsOutputToContain($case->case_number)
            ->assertExitCode(0);

        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('bpsk', $case->current_stage);

        // 6. CLI hakku:reply ok -> won
        $this->artisan('hakku:reply', ['case_number' => $case->case_number, 'outcome' => 'ok'])
            ->expectsOutputToContain('Status akhir : won')
            ->assertExitCode(0);

        $this->assertSame('won', $case->fresh()->status);
    }

    public function test_service_layer_hitl_guard_blocks_direct_record_sent(): void
    {
        $outbox = app(OutboxService::class);
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        // Kasus 1: draf tanpa verdict LOLOS
        $unverified = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $case->user_id,
            'version' => 99,
            'recipient_stage' => 'merchant',
            'recipient_name' => $case->merchant_name,
            'subject' => 'Draf tanpa verifikasi',
            'body' => 'Draf tanpa verifikasi ulang [R3] [B1].',
            'status' => 'draft',
            'is_verified' => false,
        ]);

        try {
            $outbox->recordSent($case, $unverified);
            $this->fail('OutboxService::recordSent seharusnya menolak draf tanpa verdict lolos.');
        } catch (InvalidTransitionException $e) {
            $this->assertSame(422, $e->getCode());
            $this->assertStringContainsString('verdict', $e->getMessage());
        }

        // Kasus 2: draf LOLOS verdict tetapi TANPA approval manusia
        $run = app(HakKuAgent::class)->run($case, fresh: true);
        $verifiedNoApproval = $run->complaint;
        $this->assertTrue((bool) $verifiedNoApproval->is_verified);

        try {
            $outbox->recordSent($case, $verifiedNoApproval);
            $this->fail('OutboxService::recordSent seharusnya menolak draf tanpa approval manusia.');
        } catch (InvalidTransitionException $e) {
            $this->assertSame(422, $e->getCode());
            $this->assertStringContainsString('persetujuan manusia', $e->getMessage());
        }

        $this->assertSame(0, $case->outboxMessages()->where('complaint_id', $verifiedNoApproval->id)->count());
    }

    public function test_non_owner_receives_403_on_complete_matrix_of_case_routes(): void
    {
        Storage::fake('local');
        $owner = $this->demoUser();
        $stranger = User::factory()->create();
        $case = DisputeCase::query()->ownedBy($owner)->where('case_number', 'HK-2026-0001')->firstOrFail();

        $path = UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')
            ->storeAs("evidence/{$case->id}", 'private-matrix.pdf', 'local');
        $evidence = Evidence::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $owner->id,
            'kind' => 'receipt',
            'title' => 'Bukti Privat Matrix',
            'file_path' => $path,
        ]);

        $matrix = [
            ['GET', route('cases.show', $case->case_number), []],
            ['DELETE', route('cases.destroy', $case->case_number), []],
            ['POST', route('cases.restore', $case->case_number), []],
            ['POST', route('cases.run', $case->case_number), []],
            ['POST', route('cases.draft.update', $case->case_number), ['subject' => 'Uji edit ilegal', 'body' => 'Isi percobaan edit draf oleh bukan pemilik kasus.']],
            ['POST', route('cases.verify', $case->case_number), []],
            ['POST', route('cases.approve', $case->case_number), ['consent' => '1']],
            ['POST', route('cases.reject', $case->case_number), []],
            ['POST', route('cases.send', $case->case_number), []],
            ['POST', route('cases.escalate', $case->case_number), []],
            ['POST', route('cases.reply', $case->case_number), ['outcome' => 'ok']],
            ['POST', route('evidence.store', $case->case_number), ['kind' => 'chat', 'title' => 'Bukti ilegal']],
            ['GET', route('evidence.download', [$case->case_number, $evidence]), []],
        ];

        $this->assertCount(13, $matrix);

        foreach ($matrix as [$method, $url, $payload]) {
            $response = $this->actingAs($stranger)->json($method, $url, $payload);
            $this->assertSame(
                403,
                $response->getStatusCode(),
                "Route {$method} {$url} harus 403 untuk bukan pemilik, aktual: {$response->getStatusCode()}"
            );
        }
    }

    public function test_agent_cycle_stays_within_latency_budget(): void
    {
        $budgetSeconds = (int) config('hakku.latency_budget_seconds', 30);
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $result = app(HakKuAgent::class)->run($case, fresh: true);

        $this->assertFalse($result->exceededBudget);
        $this->assertLessThan($budgetSeconds * 1000, $result->totalMs);
    }
}
