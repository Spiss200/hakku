<?php

namespace Tests\Feature;

use App\Http\Requests\ApproveComplaintRequest;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
use App\Services\Verification\VerifierService;
use Carbon\Carbon;
use Database\Seeders\RulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotionDepthTest extends TestCase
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

    public function test_dashboard_count_up_renders_exact_final_values_and_choreography(): void
    {
        $user = User::factory()->create();

        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9501',
            'title' => 'Kasus won count-up',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'won',
            'merchant_name' => 'Toko Count (Fiktif)',
            'claim_amount' => 1350000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'resolved_at' => now('Asia/Jakarta')->subWeeks(1),
            'summary' => 'Dana kembali minggu lalu.',
        ]);

        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9502',
            'title' => 'Kasus won count-up kedua',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'won',
            'merchant_name' => 'Toko Count 2 (Fiktif)',
            'claim_amount' => 650000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'resolved_at' => now('Asia/Jakarta'),
            'summary' => 'Dana kembali minggu ini.',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('hakkuCountUp(2000000', false)
            ->assertSee('data-count-target="2000000"', false)
            ->assertSee('Rp2.000.000')
            ->assertSee('hakku-spark-draw')
            ->assertSee('hakku-endpoint-pulse')
            ->assertSee('animation-delay: 60ms;', false)
            ->assertSee('animation-delay: 120ms;', false)
            ->assertSee('animation-delay: 180ms;', false)
            ->assertSee('animation-delay: 240ms;', false)
            ->assertSee('animation-delay: 300ms;', false);
    }

    public function test_case_show_renders_skeleton_seal_rail_keeps_consent_and_technical_panel(): void
    {
        $user = User::factory()->create();

        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9503',
            'title' => 'Kasus motion detail',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'approval',
            'merchant_name' => 'Toko Motion (Fiktif)',
            'claim_amount' => 500000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => now('Asia/Jakarta')->addDays(5),
            'facts' => ['order_id' => 'ORD-9503'],
            'citations' => [['rule_id' => 'R3', 'ref' => 'UU 8/1999 Pasal 4 huruf h']],
            'summary' => 'Barang tidak sesuai.',
        ]);

        foreach (['receipt', 'photo', 'chat'] as $idx => $kind) {
            Evidence::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $user->id,
                'kind' => $kind,
                'title' => 'Bukti '.($idx + 1),
                'raw_text' => 'ORD-9503 Rp500.000',
                'masked_text' => 'ORD-9503 Rp500.000',
                'is_verified' => true,
            ]);
        }

        $complaint = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'version' => 1,
            'recipient_stage' => 'merchant',
            'recipient_name' => $case->merchant_name,
            'subject' => 'Pengaduan ORD-9503',
            'body' => 'Dengan hormat, saya mengadukan ORD-9503 senilai Rp500.000 merujuk [R3] dengan bukti [B1], [B2], [B3].',
            'status' => 'verified',
            'citations' => $case->citations,
            'llm_provider' => 'fallback',
            'llm_model' => 'deterministic-template',
        ]);

        $this->assertTrue(app(VerifierService::class)->verify($complaint, persist: true)->passes);

        $response = $this->actingAs($user)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('data-draft-skeleton="true"', false)
            ->assertSee('Menyusun surat…')
            ->assertSee('Memeriksa kutipan…')
            ->assertSee('hakku-skeleton-bar')
            ->assertSee('brass-seal-stamp')
            ->assertSee('hakku-rail-step')
            ->assertSee('hakku-rail-active')
            ->assertSee('Lihat detail teknis')
            ->assertSee(ApproveComplaintRequest::CONSENT_TEXT);

        // Pastikan skeleton tidak menampilkan persentase progres palsu
        $this->assertStringNotContainsString('persen selesai', strtolower($response->getContent()));

        // Gerbang consent tetap wajib
        $this->actingAs($user)
            ->post(route('cases.approve', $case->case_number), [
                'complaint_id' => $complaint->id,
            ])
            ->assertSessionHasErrors('consent');
    }

    public function test_motion_tokens_and_reduced_motion_rules_never_hide_content(): void
    {
        $tailwind = (string) file_get_contents(base_path('tailwind.config.js'));
        $css = (string) file_get_contents(base_path('resources/css/app.css'));

        // Token durasi & easing resmi U1
        foreach (['120:', '180:', '240:', '420:', '700:', 'hakku-standard', 'hakku-entrance', 'hakku-exit'] as $token) {
            $this->assertStringContainsString($token, $tailwind);
        }

        // Reduced-motion tetap menampilkan konten (opacity: 1, transform: none)
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertStringContainsString('opacity: 1 !important;', $css);
        $this->assertStringContainsString('transform: none !important;', $css);
        $this->assertStringContainsString('stroke-dashoffset: 0 !important;', $css);

        // Halaman auth & landing memakai ambient panel ink dan segel kuningan
        $this->get('/')
            ->assertOk()
            ->assertSee('surface-l3-ambient')
            ->assertSee('brass-seal-stamp');
        $this->get('/login')
            ->assertOk()
            ->assertSee('surface-l3-ambient')
            ->assertSee('brass-seal-stamp')
            ->assertSee('hakku-field-group')
            ->assertSee('hakku-btn-primary');
    }
}
