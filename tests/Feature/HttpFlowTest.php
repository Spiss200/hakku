<?php

namespace Tests\Feature;

use App\Agents\HakKuAgent;
use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
use App\Services\Verification\VerifierService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HttpFlowTest extends TestCase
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

    private function demoUser(): User
    {
        return User::query()->where('email', 'demo@hakku.test')->firstOrFail();
    }

    public function test_other_user_receives_403_on_all_case_routes(): void
    {
        $owner = $this->demoUser();
        $stranger = User::factory()->create();
        $case = DisputeCase::query()->ownedBy($owner)->where('case_number', 'HK-2026-0001')->firstOrFail();

        Storage::fake('local');
        $path = UploadedFile::fake()->create('struk.pdf', 10, 'application/pdf')
            ->storeAs("evidence/{$case->id}", 'secret-hash.pdf', 'local');

        $evidence = Evidence::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $owner->id,
            'kind' => 'receipt',
            'title' => 'Berkas Rahasia',
            'original_filename' => 'struk.pdf',
            'mime_type' => 'application/pdf',
            'file_path' => $path,
        ]);

        $this->actingAs($stranger)
            ->get(route('cases.show', $case->case_number))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('cases.run', $case->case_number))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('cases.approve', $case->case_number), ['consent' => '1'])
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('cases.reject', $case->case_number))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('cases.send', $case->case_number))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('cases.escalate', $case->case_number))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->get(route('evidence.download', [$case->case_number, $evidence]))
            ->assertForbidden();

        // Pemilik asli dapat mengunduh bukti
        $this->actingAs($owner)
            ->get(route('evidence.download', [$case->case_number, $evidence]))
            ->assertOk();
    }

    public function test_intake_valid_creates_case_and_private_evidence_and_invalid_fails(): void
    {
        Storage::fake('local');
        $user = $this->demoUser();

        // Validasi gagal bila data kosong / nominal terlalu kecil
        $this->actingAs($user)
            ->post(route('cases.store'), [
                'title' => '',
                'category' => 'tidak-valid',
                'claim_amount' => 100,
                'summary' => 'pendek',
            ])
            ->assertSessionHasErrors(['title', 'category', 'merchant_name', 'claim_amount', 'summary']);

        $file = UploadedFile::fake()->create('invoice.pdf', 25, 'application/pdf');

        $response = $this->actingAs($user)->post(route('cases.store'), [
            'title' => 'Refund monitor pecah saat diterima',
            'category' => 'refund_ecommerce',
            'merchant_name' => 'Toko Monitor Dummy',
            'claim_amount' => 1750000,
            'summary' => 'Paket monitor dibuka dengan video unboxing dan layar retak pada bagian tengah.',
            'order_ref' => 'INV-MON-2026',
            'evidence_kind' => 'receipt',
            'evidence_title' => 'Invoice Monitor',
            'evidence_text' => 'Invoice INV-MON-2026 Rp1.750.000',
            'evidence_file' => $file,
        ]);

        $created = DisputeCase::query()->where('title', 'Refund monitor pecah saat diterima')->firstOrFail();
        $response->assertRedirect(route('cases.show', $created->case_number));
        $this->assertSame('need_evidence', $created->status);

        $ev = $created->evidence()->firstOrFail();
        $this->assertNotNull($ev->file_path);
        $this->assertStringNotContainsString('invoice.pdf', $ev->file_path);
        Storage::disk('local')->assertExists($ev->file_path);
    }

    public function test_run_agent_route_updates_status_and_fills_tool_log(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $this->actingAs($user)
            ->post(route('cases.run', $case->case_number), ['fresh' => 1])
            ->assertRedirect(route('cases.show', $case->case_number))
            ->assertSessionHas('success');

        $case->refresh();
        $this->assertSame('approval', $case->status);
        $this->assertGreaterThanOrEqual(7, count($case->tool_log ?? []));
    }

    public function test_approve_requires_consent_and_passing_verdict(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $run = app(HakKuAgent::class)->run($case, fresh: true);
        $complaint = $run->complaint;

        // Tanpa consent -> ditolak
        $this->actingAs($user)
            ->post(route('cases.approve', $case->case_number), ['complaint_id' => $complaint->id])
            ->assertSessionHasErrors('consent');
        $this->assertSame(0, Approval::query()->where('complaint_id', $complaint->id)->count());

        // Dengan consent + verdict lolos -> approval tercatat
        $this->actingAs($user)
            ->post(route('cases.approve', $case->case_number), [
                'complaint_id' => $complaint->id,
                'consent' => '1',
                'notes' => 'Sudah saya tinjau.',
            ])
            ->assertRedirect(route('cases.show', $case->case_number))
            ->assertSessionHas('success');

        $this->assertSame(1, Approval::query()
            ->where('complaint_id', $complaint->id)
            ->where('user_id', $user->id)
            ->where('decision', 'approved')
            ->where('consent_checked', true)
            ->count());
    }

    public function test_send_blocks_without_approval_and_blocks_with_failed_verdict(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $run = app(HakKuAgent::class)->run($case, fresh: true);
        $complaint = $run->complaint;

        // Tanpa approval -> 422
        $this->actingAs($user)
            ->postJson(route('cases.send', $case->case_number))
            ->assertStatus(422);

        // Dengan approval tetapi draf diedit sehingga verdict batal -> 422
        Approval::query()->create([
            'dispute_case_id' => $case->id,
            'complaint_id' => $complaint->id,
            'user_id' => $user->id,
            'decision' => 'approved',
            'consent_checked' => true,
            'decided_at' => now(),
        ]);

        $complaint->body = $complaint->body.' Tambahan tanpa verifikasi ulang.';
        $complaint->save();
        $this->assertFalse(VerifierService::hasPassingVerdict($complaint->fresh()));

        $this->actingAs($user)
            ->postJson(route('cases.send', $case->case_number))
            ->assertStatus(422);
    }

    public function test_illegal_transition_need_evidence_to_sent_returns_422(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0005')->firstOrFail();
        $this->assertSame('need_evidence', $case->status);

        $this->actingAs($user)
            ->post(route('cases.send', $case->case_number))
            ->assertStatus(422);

        $this->actingAs($user)
            ->postJson(route('cases.send', $case->case_number))
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'from', 'to']);

        $this->assertSame('need_evidence', $case->fresh()->status);
    }

    public function test_full_http_flow_intake_run_approve_send_escalate(): void
    {
        $user = $this->demoUser();

        // 1. Intake
        $this->actingAs($user)->post(route('cases.store'), [
            'title' => 'Refund keyboard mekanis tidak menyala',
            'category' => 'refund_ecommerce',
            'merchant_name' => 'Toko Keyboard Nusantara',
            'claim_amount' => 850000,
            'summary' => 'Keyboard mekanis diterima mati total dan penjual menolak pengembalian.',
            'order_ref' => 'INV-KB-7711',
            'evidences' => [
                ['kind' => 'receipt', 'title' => 'Nota Pembelian', 'raw_text' => 'INV-KB-7711 Rp850.000'],
                ['kind' => 'chat', 'title' => 'Chat Penjual', 'raw_text' => 'Penjual menolak retur.'],
                ['kind' => 'photo', 'title' => 'Foto Produk', 'raw_text' => 'Keyboard tidak menyala saat dicolok.'],
            ],
        ])->assertRedirect();

        $case = DisputeCase::query()->where('title', 'Refund keyboard mekanis tidak menyala')->firstOrFail();

        // 2. Jalankan agen
        $this->actingAs($user)
            ->post(route('cases.run', $case->case_number))
            ->assertRedirect(route('cases.show', $case->case_number));
        $case->refresh();
        $this->assertSame('approval', $case->status);
        $complaint = $case->complaints()->firstOrFail();
        $this->assertTrue(VerifierService::hasPassingVerdict($complaint));

        // 3. Setuju (manusia)
        $this->actingAs($user)
            ->post(route('cases.approve', $case->case_number), [
                'complaint_id' => $complaint->id,
                'consent' => '1',
            ])
            ->assertRedirect(route('cases.show', $case->case_number));

        // 4. Kirim
        $this->actingAs($user)
            ->post(route('cases.send', $case->case_number))
            ->assertRedirect(route('cases.show', $case->case_number));
        $case->refresh();
        $this->assertSame('sent', $case->status);
        $this->assertSame('sent', $complaint->fresh()->status);

        // 5. Eskalasi (merchant -> platform)
        $this->actingAs($user)
            ->post(route('cases.escalate', $case->case_number))
            ->assertRedirect(route('cases.show', $case->case_number));
        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('platform', $case->current_stage);
    }

    public function test_reject_draft_records_rejection_and_returns_to_drafting(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $this->actingAs($user)
            ->post(route('cases.reject', $case->case_number), ['notes' => 'Perlu bahasa lebih tegas.'])
            ->assertRedirect(route('cases.show', $case->case_number));

        $this->assertSame('drafting', $case->fresh()->status);
        $this->assertTrue(Approval::query()
            ->where('dispute_case_id', $case->id)
            ->where('decision', 'rejected')
            ->exists());
    }

    public function test_seeded_complaints_pass_verifier_independently(): void
    {
        $verifier = app(VerifierService::class);
        $cases = DisputeCase::query()
            ->whereIn('status', ['approval', 'sent', 'escalate_ready', 'won'])
            ->with('complaints')
            ->get();

        $this->assertGreaterThan(0, $cases->count());
        foreach ($cases as $case) {
            $complaint = $case->complaints->first();
            $this->assertInstanceOf(Complaint::class, $complaint);
            $verdict = $verifier->verify($complaint, persist: false);
            $this->assertTrue(
                $verdict->passes,
                "Seed {$case->case_number} gagal verifier: ".json_encode($verdict->blockers())
            );
        }
    }
}
