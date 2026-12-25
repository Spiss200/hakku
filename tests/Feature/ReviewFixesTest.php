<?php

namespace Tests\Feature;

use App\Agents\Tools\SendViaUserTool;
use App\Exceptions\InvalidTransitionException;
use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Escalation;
use App\Models\Evidence;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\Sandbox\OutboxService;
use App\Services\Verification\VerifierService;
use Carbon\Carbon;
use Database\Seeders\RulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.timezone' => 'Asia/Jakarta',
            'app.locale' => 'id',
            'hakku.llm.provider' => 'fallback',
        ]);

        Carbon::setLocale('id');
        $this->seed(RulePackSeeder::class);
    }

    public function test_sample_approval_cannot_pass_real_send_gate_even_if_consent_checked_true(): void
    {
        $user = User::factory()->create();
        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9801',
            'title' => 'Kasus asli uji consent',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'approval',
            'merchant_name' => 'Toko Asli (Fiktif)',
            'claim_amount' => 300000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => now('Asia/Jakarta')->addDays(7),
            'facts' => ['order_id' => 'ORD-9801'],
            'citations' => [['rule_id' => 'R3', 'ref' => 'UU 8/1999 Pasal 4 huruf h']],
            'summary' => 'Barang rusak.',
        ]);

        foreach (['receipt', 'photo', 'chat'] as $idx => $kind) {
            Evidence::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $user->id,
                'kind' => $kind,
                'title' => 'Bukti '.($idx + 1),
                'raw_text' => 'ORD-9801 Rp300.000',
                'masked_text' => 'ORD-9801 Rp300.000',
                'is_verified' => true,
            ]);
        }

        $complaint = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'version' => 1,
            'recipient_stage' => 'merchant',
            'recipient_name' => $case->merchant_name,
            'subject' => 'Pengaduan ORD-9801',
            'body' => 'Dengan hormat, saya mengadukan ORD-9801 senilai Rp300.000 merujuk [R3] dengan bukti [B1], [B2], [B3].',
            'status' => 'verified',
            'citations' => $case->citations,
        ]);

        $verdict = app(VerifierService::class)->verify($complaint, persist: true);
        $this->assertTrue($verdict->passes);

        // Suntik approval bersumber 'sample' meski consent_checked=true
        Approval::query()->create([
            'dispute_case_id' => $case->id,
            'complaint_id' => $complaint->id,
            'user_id' => $user->id,
            'decision' => 'approved',
            'source' => Approval::SOURCE_SAMPLE,
            'consent_checked' => true,
            'consent_text' => 'Palsu',
            'decided_at' => now('Asia/Jakarta'),
        ]);

        // OutboxService wajib menolak
        try {
            app(OutboxService::class)->assertReadyToSend($case, $complaint->fresh());
            $this->fail('Seharusnya approval sumber sample ditolak oleh OutboxService.');
        } catch (InvalidTransitionException $e) {
            $this->assertStringContainsString('sample', strtolower($e->getMessage()));
        }

        // SendViaUserTool wajib menolak
        $toolResult = app(SendViaUserTool::class)->handle([
            'case' => $case,
            'complaint' => $complaint->fresh(),
        ]);
        $this->assertFalse($toolResult['ok']);
        $this->assertTrue($toolResult['blocked']);

        // Jalur HTTP kirim nyata tanpa approval manusia juga tetap ditolak 422
        $this->actingAs($user)
            ->post(route('cases.send', $case->case_number))
            ->assertStatus(422);

        $this->assertSame(0, OutboxMessage::query()->where('dispute_case_id', $case->id)->count());
    }

    public function test_dashboard_excludes_sample_cases_from_recovered_amount_aggregate(): void
    {
        $user = User::factory()->create();

        // Kasus asli menang Rp250.000
        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9802',
            'title' => 'Kasus asli selesai',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'won',
            'merchant_name' => 'Toko Asli (Fiktif)',
            'claim_amount' => 250000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'facts' => ['recovered_amount' => 250000],
            'summary' => 'Dana kembali asli.',
        ]);

        // Kasus contoh menang Rp9.000.000 (tidak boleh menggelembungkan agregat)
        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9803',
            'title' => '[Contoh] Kasus contoh selesai',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'won',
            'merchant_name' => 'Toko Contoh (Fiktif)',
            'claim_amount' => 9000000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'facts' => ['is_sample' => true, 'recovered_amount' => 9000000],
            'summary' => 'Dana contoh.',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp250.000')
            ->assertSee('Rp9.000.000 (contoh)');
    }

    public function test_seed_samples_is_idempotent_throttled_and_creates_bank_escalation_without_fake_consent(): void
    {
        $route = Route::getRoutes()->getByName('cases.samples');
        $this->assertNotNull($route);
        $this->assertTrue(
            collect($route->gatherMiddleware())->contains(fn (string $m): bool => str_starts_with($m, 'throttle:')),
            'Route cases.samples wajib memakai middleware throttle.'
        );

        $user = User::factory()->create();

        // Double submit beruntun tetap menghasilkan tepat 3 kasus contoh
        $this->actingAs($user)->post(route('cases.samples'))->assertRedirect(route('dashboard'));
        $this->actingAs($user)->post(route('cases.samples'))->assertRedirect(route('dashboard'));

        $samples = DisputeCase::query()->ownedBy($user)->get();
        $this->assertCount(3, $samples);

        $bankCase = $samples->firstWhere('status', 'sent');
        $this->assertNotNull($bankCase);
        $this->assertSame('bank', $bankCase->current_stage);

        // Escalation bank terbentuk
        $this->assertDatabaseHas('escalations', [
            'dispute_case_id' => $bankCase->id,
            'stage' => 'bank',
            'status' => 'sent',
            'level' => 1,
        ]);

        // Approval sample TIDAK mengklaim consent manusia
        $this->assertDatabaseHas('approvals', [
            'dispute_case_id' => $bankCase->id,
            'source' => Approval::SOURCE_SAMPLE,
            'consent_checked' => false,
        ]);

        // Outbox fixture tetap ada
        $this->assertDatabaseHas('outbox_messages', [
            'dispute_case_id' => $bankCase->id,
            'channel' => 'bank',
            'is_simulated' => true,
            'reply_status' => 'waiting',
        ]);
    }

    public function test_overdue_text_marker_and_ladder_status_descriptions_and_show_step_display(): void
    {
        $user = User::factory()->create();
        $pastDue = Carbon::create(2026, 12, 10, 12, 0, 0, 'Asia/Jakarta');

        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9804',
            'title' => 'Uji penanda terlambat',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'sent',
            'merchant_name' => 'Toko Terlambat (Fiktif)',
            'claim_amount' => 175000,
            'currency' => 'IDR',
            'current_stage' => 'platform',
            'deadline_at' => $pastDue,
            'facts' => ['step' => 5], // sengaja beda dengan indeks ladder platform (2)
            'summary' => 'Uji UI jujur.',
        ]);

        $complaint = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'version' => 1,
            'recipient_stage' => 'platform',
            'recipient_name' => 'Platform (Simulasi)',
            'subject' => 'Pengaduan Terlambat',
            'body' => 'Isi surat uji.',
            'status' => 'sent',
            'sent_at' => $pastDue->copy()->subDays(14),
        ]);

        OutboxMessage::query()->create([
            'dispute_case_id' => $case->id,
            'complaint_id' => $complaint->id,
            'user_id' => $user->id,
            'channel' => 'platform',
            'recipient_name' => 'Platform (Simulasi)',
            'complaint_version' => 1,
            'subject' => $complaint->subject,
            'body_summary' => 'Ringkasan surat.',
            'sla_due_at' => $pastDue,
            'sent_at' => $pastDue->copy()->subDays(14),
            'reply_status' => 'waiting',
            'is_simulated' => true,
        ]);

        // merchant: won, platform: sent (overdue), bpsk: ready
        Escalation::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'stage' => 'merchant',
            'level' => 1,
            'recipient_name' => 'Penjual',
            'status' => 'won',
            'sla_due_at' => $pastDue->copy()->subDays(20),
        ]);
        Escalation::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'stage' => 'platform',
            'level' => 2,
            'recipient_name' => 'Platform',
            'status' => 'sent',
            'sla_due_at' => $pastDue,
        ]);
        Escalation::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'stage' => 'bpsk',
            'level' => 3,
            'recipient_name' => 'BPSK',
            'status' => 'ready',
            'sla_due_at' => now('Asia/Jakarta')->addDays(30),
        ]);

        // Dashboard & inbox menampilkan penanda teks "(Sudah lewat)"
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('(Sudah lewat)');

        $this->actingAs($user)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('(Sudah lewat)');

        // show.blade.php menampilkan Tahap 2 (indeks platform di ladder), bukan Tahap 5, tanpa mengubah facts.step
        $this->actingAs($user)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('Tahap 2: Hubungi platform')
            ->assertSee('Selesai — dana kembali')
            ->assertSee('Siap diajukan — menunggu persetujuanmu sebelum dikirim')
            ->assertSee('Balasan ditunggu sampai '.$pastDue->translatedFormat('d M Y'));

        $this->assertSame(5, (int) ($case->fresh()->facts['step'] ?? 0));
    }

    public function test_indonesian_validation_messages_include_uploaded_array_and_required_with(): void
    {
        $uploaded = trans('validation.uploaded', ['attribute' => 'Berkas bukti']);
        $array = trans('validation.array', ['attribute' => 'Daftar bukti']);
        $requiredWith = trans('validation.required_with', ['attribute' => 'Jenis bukti', 'values' => 'Daftar bukti']);

        $this->assertNotSame('validation.uploaded', $uploaded);
        $this->assertNotSame('validation.array', $array);
        $this->assertNotSame('validation.required_with', $requiredWith);
        $this->assertStringContainsString('Berkas bukti', $uploaded);
        $this->assertStringContainsString('Daftar bukti', $array);
        $this->assertStringContainsString('Jenis bukti', $requiredWith);
    }
}
