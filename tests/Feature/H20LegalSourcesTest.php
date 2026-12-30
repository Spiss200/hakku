<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\RulePack;
use App\Models\User;
use App\Services\RulePackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class H20LegalSourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_rulepacks_command_is_idempotent_and_preserves_case_data(): void
    {
        $this->seed();

        $beforeCases = DisputeCase::query()->count();
        $beforeEvidence = Evidence::query()->count();
        $beforeComplaints = Complaint::query()->count();
        $beforeApprovals = Approval::query()->count();

        $this->artisan('hakku:sync-rulepacks')->assertExitCode(0);
        $this->artisan('hakku:sync-rulepacks')->assertExitCode(0);

        $this->assertSame(4, RulePack::query()->count());
        $this->assertSame($beforeCases, DisputeCase::query()->count());
        $this->assertSame($beforeEvidence, Evidence::query()->count());
        $this->assertSame($beforeComplaints, Complaint::query()->count());
        $this->assertSame($beforeApprovals, Approval::query()->count());
    }

    public function test_rule_without_source_is_rejected(): void
    {
        $service = app(RulePackService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('minimal satu sumber resmi');

        $service->validateRuleProvenance([
            'id' => 'R1',
            'article' => 'Pasal 1',
            'accessed_at' => '2026-12-30',
            'is_verbatim' => false,
        ], 'test-pack');
    }

    public function test_verbatim_rule_requires_three_official_urls(): void
    {
        $service = app(RulePackService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('wajib memiliki 3 URL sumber resmi');

        $service->validateRuleProvenance([
            'id' => 'R1',
            'article' => 'Pasal 19',
            'accessed_at' => '2026-12-30',
            'is_verbatim' => true,
            'source_primary' => [
                'url' => 'https://peraturan.go.id/files/uu8-1999.pdf',
                'doc_type' => 'pdf',
                'deep_link' => 'https://peraturan.go.id/files/uu8-1999.pdf#page=14',
                'page_hint' => 14,
                'link_verified' => false,
            ],
            'source_check_1' => [
                'url' => 'https://peraturan.bpk.go.id/Download/33784/UU%20Nomor%208%20Tahun%201999.pdf',
                'doc_type' => 'pdf',
                'deep_link' => 'https://peraturan.bpk.go.id/Download/33784/UU%20Nomor%208%20Tahun%201999.pdf#page=14',
                'page_hint' => 14,
                'link_verified' => false,
            ],
        ], 'test-pack');
    }

    public function test_pdf_deep_link_with_fragment_requires_page_hint(): void
    {
        $service = app(RulePackService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('wajib menyertakan page_hint >= 1');

        $service->validateRuleProvenance([
            'id' => 'R1',
            'article' => 'Pasal 19',
            'accessed_at' => '2026-12-30',
            'is_verbatim' => false,
            'source_primary' => [
                'url' => 'https://peraturan.go.id/files/uu8-1999.pdf',
                'doc_type' => 'pdf',
                'deep_link' => 'https://peraturan.go.id/files/uu8-1999.pdf#page=14',
                'page_hint' => null,
                'link_verified' => false,
            ],
        ], 'test-pack');
    }

    public function test_h20_required_articles_and_bpsk_sla_business_days(): void
    {
        $packs = app(RulePackService::class)->all();

        $hasArticle = static function (array $pack, string $needle): bool {
            foreach ($pack['rules'] ?? [] as $rule) {
                if (stripos((string) ($rule['article'] ?? ''), $needle) !== false) {
                    return true;
                }
            }

            return false;
        };

        foreach ($packs as $slug => $pack) {
            $this->assertTrue($hasArticle($pack, 'Pasal 23'), "{$slug} wajib memuat Pasal 23 UU 8/1999");
        }

        $this->assertTrue($hasArticle($packs['refund-ecommerce'], 'Pasal 18 ayat (1) huruf c'));
        $this->assertTrue($hasArticle($packs['langganan-auto-renew'], 'Pasal 18 ayat (1) huruf f'));
        $this->assertTrue($hasArticle($packs['langganan-auto-renew'], 'Pasal 26'));
        $this->assertTrue($hasArticle($packs['garansi-ditolak'], 'Pasal 25 ayat (1) dan ayat (2) huruf a–b'));

        foreach (['refund-ecommerce', 'langganan-auto-renew', 'garansi-ditolak'] as $slug) {
            $bpsk = collect($packs[$slug]['escalation_ladder'])->firstWhere('channel', 'bpsk');
            $this->assertNotNull($bpsk);
            $this->assertSame(21, $bpsk['sla_days']);
            $this->assertSame('business', $bpsk['sla_unit']);
        }

        $ojkStep = collect($packs['transaksi-gagal-terdebet']['escalation_ladder'])->firstWhere('channel', 'ojk');
        $this->assertNotNull($ojkStep);
        $this->assertSame(20, $ojkStep['sla_days']);
        $this->assertSame('business', $ojkStep['sla_unit']);
        $this->assertStringContainsString('PUJK', (string) ($ojkStep['sla_note'] ?? ''));
    }

    public function test_print_route_allows_owner_and_blocks_other_user_without_endorsement_claims(): void
    {
        $this->seed();

        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $other = User::factory()->create();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $res = $this->actingAs($owner)->get(route('cases.print', [$case->case_number, 1]));
        $res->assertOk();
        $res->assertSee($case->case_number);
        $res->assertSee('Draf ini belum ditinjau oleh penasihat hukum berlisensi.');
        $res->assertSee('Nama');
        $res->assertSee('Tanda tangan');
        $res->assertSee('Tanggal');
        $res->assertSee('https://peraturan.go.id/files/uu8-1999.pdf', false);
        $res->assertDontSee('href="https://peraturan.go.id', false);
        $res->assertDontSee('disahkan oleh', false);
        $res->assertDontSee('stempel resmi', false);

        $this->actingAs($other)
            ->get(route('cases.print', [$case->case_number, 1]))
            ->assertForbidden();
    }

    public function test_rendering_pages_makes_zero_outbound_http_requests(): void
    {
        Http::preventStrayRequests();
        $this->seed();

        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $this->get('/')->assertOk();
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('corpus.index'))->assertOk();
        $this->actingAs($owner)->get(route('cases.show', $case->case_number))->assertOk();
        $this->actingAs($owner)->get(route('cases.print', [$case->case_number, 1]))->assertOk();

        Http::assertNothingSent();
    }

    public function test_seeded_cases_store_distinct_transaction_and_complaint_dates(): void
    {
        $this->seed();

        $cases = DisputeCase::query()->orderBy('case_number')->get();
        $this->assertCount(8, $cases);
        $this->assertSame(1, $cases->where('status', 'lost')->count());

        foreach ($cases as $case) {
            $this->assertNotNull($case->transaction_date, "{$case->case_number} wajib punya transaction_date");
            $this->assertNotNull($case->complaint_date, "{$case->case_number} wajib punya complaint_date");
            $this->assertNotSame(
                $case->transaction_date->toDateString(),
                $case->complaint_date->toDateString(),
                "{$case->case_number} tanggal transaksi & pengaduan harus berbeda wajar"
            );
        }
    }
}
