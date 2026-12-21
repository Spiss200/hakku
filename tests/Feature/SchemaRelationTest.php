<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Escalation;
use App\Models\Evidence;
use App\Models\User;
use App\Services\RulePackService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispute_case_and_complaint_relations_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $case = DisputeCase::query()->where('case_number', 'HK-2026-0004')->firstOrFail();

        $this->assertSame(3, $case->evidence()->count());
        $this->assertSame(1, $case->complaints()->count());
        $this->assertSame(1, $case->approvals()->count());
        $this->assertSame(2, $case->escalations()->count());
        $this->assertNotNull($case->rulePack);
        $this->assertSame('garansi-ditolak', $case->rulePack->slug);

        $complaint = $case->complaints()->firstOrFail();
        $this->assertSame(1, $complaint->approvals()->count());

        $user = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $this->assertSame(8, $user->disputeCases()->count());
    }

    public function test_scope_owned_by_isolates_cases_between_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $caseA = DisputeCase::query()->create([
            'user_id' => $userA->id,
            'case_number' => 'HK-TEST-A1',
            'title' => 'Kasus milik User A',
            'status' => 'need_evidence',
        ]);

        DisputeCase::query()->create([
            'user_id' => $userB->id,
            'case_number' => 'HK-TEST-B1',
            'title' => 'Kasus milik User B',
            'status' => 'need_evidence',
        ]);

        $evidenceA = Evidence::query()->create([
            'dispute_case_id' => $caseA->id,
            'user_id' => $userA->id,
            'kind' => 'receipt',
            'title' => 'Bukti A',
        ]);

        $complaintA = Complaint::query()->create([
            'dispute_case_id' => $caseA->id,
            'user_id' => $userA->id,
            'version' => 1,
            'subject' => 'Subjek A',
            'body' => 'Isi A',
        ]);

        Approval::query()->create([
            'dispute_case_id' => $caseA->id,
            'complaint_id' => $complaintA->id,
            'user_id' => $userA->id,
            'decision' => 'approved',
            'consent_checked' => true,
        ]);

        Escalation::query()->create([
            'dispute_case_id' => $caseA->id,
            'user_id' => $userA->id,
            'stage' => 'merchant',
            'level' => 1,
        ]);

        $this->assertSame(1, DisputeCase::query()->ownedBy($userA)->count());
        $this->assertSame('HK-TEST-A1', DisputeCase::query()->ownedBy($userA)->value('case_number'));
        $this->assertSame(0, DisputeCase::query()->ownedBy($userA)->where('case_number', 'HK-TEST-B1')->count());
        $this->assertSame(1, Evidence::query()->ownedBy($userA)->count());
        $this->assertSame(0, Evidence::query()->ownedBy($userB)->count());
        $this->assertSame($caseA->id, $evidenceA->disputeCase->id);
    }

    public function test_rule_pack_service_validates_citations_and_required_proofs(): void
    {
        $service = app(RulePackService::class);
        $service->invalidateCache();

        $this->assertCount(4, $service->all());
        $this->assertTrue($service->hasCitation('refund-ecommerce', 'R1'));
        $this->assertFalse($service->hasCitation('refund-ecommerce', 'R99'));
        $this->assertFalse($service->hasCitation('slug-tidak-ada', 'R1'));
        $this->assertContains('receipt', $service->requiredProofs('refund-ecommerce'));
        $this->assertNotNull($service->forCategory('failed_debit'));
    }
}
