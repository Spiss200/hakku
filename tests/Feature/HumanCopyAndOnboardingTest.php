<?php

namespace Tests\Feature;

use App\Http\Requests\ApproveComplaintRequest;
use App\Models\DisputeCase;
use App\Models\User;
use App\Services\Verification\VerifierService;
use Carbon\Carbon;
use Database\Seeders\RulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HumanCopyAndOnboardingTest extends TestCase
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

    public function test_auth_views_use_indonesian_without_english_labels(): void
    {
        $forbidden = [
            'Log in',
            'Register',
            'Forgot your password',
            'Remember me',
            'Confirm Password',
            'Already registered',
            'Email Password Reset Link',
        ];

        foreach (['/login', '/register', '/forgot-password'] as $uri) {
            $res = $this->get($uri)->assertOk();
            foreach ($forbidden as $en) {
                $res->assertDontSee($en);
            }
        }

        $this->get('/login')
            ->assertSee('Masuk')
            ->assertSee('Kata sandi')
            ->assertSee('Ingat saya')
            ->assertSee('Lupa kata sandi?');

        $this->get('/register')
            ->assertSee('Daftar')
            ->assertSee('Nama lengkap')
            ->assertSee('Ulangi kata sandi');
    }

    public function test_indonesian_date_format_uses_des_not_dec(): void
    {
        $user = User::factory()->create();
        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9901',
            'title' => 'Pengujian tanggal Indonesia',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'sent',
            'merchant_name' => 'Toko Uji (Fiktif)',
            'claim_amount' => 150000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => Carbon::create(2026, 12, 27, 12, 0, 0, 'Asia/Jakarta'),
            'summary' => 'Uji format tanggal lokal id.',
        ]);

        $this->actingAs($user)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('Balasan ditunggu sampai 27 Des 2026')
            ->assertDontSee('27 Dec 2026');

        $this->actingAs($user)
            ->get(route('cases.index'))
            ->assertOk()
            ->assertSee('27 Des 2026')
            ->assertDontSee('27 Dec 2026');
    }

    public function test_empty_dashboard_and_copy_three_sample_cases_isolated_to_user(): void
    {
        $newUser = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($newUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada masalah yang dilaporkan')
            ->assertSee('Salin 3 kasus contoh');

        $this->actingAs($newUser)
            ->post(route('cases.samples'))
            ->assertRedirect(route('dashboard'));

        $samples = DisputeCase::query()->ownedBy($newUser)->get();
        $this->assertCount(3, $samples);
        $this->assertTrue($samples->every(fn (DisputeCase $c): bool => str_starts_with($c->title, '[Contoh]')));
        $this->assertSame(0, DisputeCase::query()->ownedBy($otherUser)->count());

        // Kasus contoh yang sudah ada suratnya tetap terverifikasi jujur
        $approvalSample = $samples->firstWhere('status', 'approval');
        $this->assertNotNull($approvalSample);
        $this->assertTrue(VerifierService::hasPassingVerdict($approvalSample->complaints()->firstOrFail()));

        // Isolasi kepemilikan: user lain tidak boleh membuka kasus contoh milik newUser
        $this->actingAs($otherUser)
            ->get(route('cases.show', $approvalSample->case_number))
            ->assertForbidden();

        // Dashboard kini menampilkan isi (bukan empty state lagi)
        $this->actingAs($newUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Uang kembali')
            ->assertSee('Surat siap kirim')
            ->assertDontSee('Salin 3 kasus contoh');
    }

    public function test_technical_detail_panel_preserves_issue_codes_and_provider(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('cases.samples'));

        $case = DisputeCase::query()->ownedBy($user)->where('status', 'approval')->firstOrFail();
        $complaint = $case->complaints()->firstOrFail();

        // Suntik kutipan palsu lalu verifikasi ulang
        $complaint->body = 'Klaim dengan aturan palsu [R99] tanpa dasar.';
        $complaint->save();
        app(VerifierService::class)->verify($complaint, persist: true);

        $this->actingAs($user)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('Belum bisa dikirim — ada yang perlu diperbaiki')
            ->assertSee('Lihat detail teknis')
            ->assertSee('Kode pemeriksaan surat')
            ->assertSee('citation_exists')
            ->assertSee('fallback');
    }

    public function test_updated_consent_checkbox_remains_mandatory(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('cases.samples'));

        $case = DisputeCase::query()->ownedBy($user)->where('status', 'approval')->firstOrFail();
        $complaint = $case->complaints()->firstOrFail();

        $this->assertSame(
            'Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim.',
            ApproveComplaintRequest::CONSENT_TEXT
        );

        // Tanpa centang consent harus ditolak validasi
        $this->actingAs($user)
            ->post(route('cases.approve', $case->case_number), [
                'complaint_id' => $complaint->id,
            ])
            ->assertSessionHasErrors('consent');

        $this->assertDatabaseCount('approvals', 1); // hanya 1 fixture approval dari sample #2 (bukan persetujuan manusia)
        $this->assertDatabaseHas('approvals', [
            'source' => 'sample',
            'consent_checked' => false,
        ]);
    }
}
