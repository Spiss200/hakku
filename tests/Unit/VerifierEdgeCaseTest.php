<?php

namespace Tests\Unit;

use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
use App\Services\Verification\VerifierService;
use Database\Seeders\RulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifierEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private DisputeCase $case;

    private VerifierService $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'Asia/Jakarta']);
        $this->seed(RulePackSeeder::class);

        $this->owner = User::factory()->create();
        $this->case = DisputeCase::query()->create([
            'user_id' => $this->owner->id,
            'case_number' => 'HK-UNIT-0001',
            'title' => 'Refund sepatu lari cacat produksi',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'drafting',
            'merchant_name' => 'Toko Lari Fiktif',
            'claim_amount' => 750000,
            'currency' => 'IDR',
            'summary' => 'Sepatu lari INV-RUN-7788 diterima sobek pada 2026-12-10.',
            'facts' => ['order_id' => 'INV-RUN-7788', 'purchase_date' => '2026-12-10'],
            'current_stage' => 'merchant',
        ]);

        foreach ([
            ['kind' => 'receipt', 'title' => 'Nota INV-RUN-7788', 'raw_text' => 'INV-RUN-7788 Rp750.000 tanggal 2026-12-10'],
            ['kind' => 'chat', 'title' => 'Chat Penjual', 'raw_text' => 'Penjual menolak retur.'],
            ['kind' => 'photo', 'title' => 'Foto Sol Sobek', 'raw_text' => 'Sol sepatu sobek saat paket dibuka.'],
        ] as $ev) {
            Evidence::query()->create(array_merge($ev, [
                'dispute_case_id' => $this->case->id,
                'user_id' => $this->owner->id,
                'masked_text' => $ev['raw_text'],
            ]));
        }

        $this->verifier = app(VerifierService::class);
    }

    private function makeDraft(array $overrides = []): Complaint
    {
        return Complaint::query()->create(array_merge([
            'dispute_case_id' => $this->case->id,
            'user_id' => $this->owner->id,
            'version' => ((int) $this->case->complaints()->max('version')) + 1,
            'recipient_stage' => 'merchant',
            'recipient_name' => $this->case->merchant_name,
            'subject' => 'Pengaduan HK-UNIT-0001',
            'body' => 'Mohon refund Rp750.000 atas INV-RUN-7788 tanggal 2026-12-10 sesuai [R3]. Bukti: [B1], [B2], [B3].',
            'status' => 'draft',
            'is_verified' => false,
            'citations' => [['rule_id' => 'R3', 'ref' => 'UU 8/1999 Pasal 4 huruf h']],
        ], $overrides));
    }

    public function test_check_1_citation_exists_pass_and_fail(): void
    {
        $pass = $this->verifier->verify($this->makeDraft());
        $this->assertTrue($pass->passes);
        $this->assertFalse($pass->hasBlockerCode('citation_exists'));

        $fail = $this->verifier->verify($this->makeDraft([
            'body' => 'Refund Rp750.000 INV-RUN-7788 sesuai [R99]. Bukti [B1].',
            'citations' => [['rule_id' => 'R99', 'ref' => 'Palsu']],
        ]));
        $this->assertFalse($fail->passes);
        $this->assertTrue($fail->hasBlockerCode('citation_exists'));
    }

    public function test_check_2_evidence_ref_exists_pass_and_fail(): void
    {
        $pass = $this->verifier->verify($this->makeDraft());
        $this->assertTrue($pass->passes);
        $this->assertFalse($pass->hasBlockerCode('evidence_ref_exists'));

        $fail = $this->verifier->verify($this->makeDraft([
            'body' => 'Refund Rp750.000 INV-RUN-7788 sesuai [R3]. Bukti [B99].',
        ]));
        $this->assertFalse($fail->passes);
        $this->assertTrue($fail->hasBlockerCode('evidence_ref_exists'));
    }

    public function test_check_3_claim_has_source_pass_and_fail(): void
    {
        $pass = $this->verifier->verify($this->makeDraft());
        $this->assertTrue($pass->passes);
        $this->assertFalse($pass->hasBlockerCode('claim_has_source'));

        $fail = $this->verifier->verify($this->makeDraft([
            'body' => 'Refund Rp99.500.000 atas INV-PALSU-999 tanggal 2025-01-01 sesuai [R3]. Bukti [B1].',
        ]));
        $this->assertFalse($fail->passes);
        $this->assertTrue($fail->hasBlockerCode('claim_has_source'));
        $this->assertGreaterThanOrEqual(3, count(array_filter(
            $fail->blockers(),
            static fn (array $i): bool => $i['code'] === 'claim_has_source'
        )));
    }

    public function test_check_4_sensitive_masked_pass_and_fail(): void
    {
        $pass = $this->verifier->verify($this->makeDraft([
            'body' => 'Refund Rp750.000 ke rekening ****1234 INV-RUN-7788 sesuai [R3]. Bukti [B1].',
        ]));
        $this->assertTrue($pass->passes);
        $this->assertFalse($pass->hasBlockerCode('sensitive_masked'));

        $fail = $this->verifier->verify($this->makeDraft([
            'body' => 'Refund Rp750.000 rekening 123456789012 OTP 998877 INV-RUN-7788 sesuai [R3]. Bukti [B1].',
        ]));
        $this->assertFalse($fail->passes);
        $this->assertTrue($fail->hasBlockerCode('sensitive_masked'));
    }

    public function test_check_5_thinking_clean_pass_and_fail(): void
    {
        $pass = $this->verifier->verify($this->makeDraft());
        $this->assertTrue($pass->passes);
        $this->assertFalse($pass->hasBlockerCode('thinking_clean'));

        $failTag = $this->verifier->verify($this->makeDraft([
            'body' => 'analisis</think>Refund Rp750.000 INV-RUN-7788 [R3] [B1].',
        ]));
        $this->assertFalse($failTag->passes);
        $this->assertTrue($failTag->hasBlockerCode('thinking_clean'));

        $failPreamble = $this->verifier->verify($this->makeDraft([
            'body' => 'Okay, the user wants a refund. Let me check: Rp750.000 INV-RUN-7788 [R3] [B1].',
        ]));
        $this->assertFalse($failPreamble->passes);
        $this->assertTrue($failPreamble->hasBlockerCode('thinking_clean'));
    }

    public function test_check_6_required_proofs_pass_and_fail(): void
    {
        $pass = $this->verifier->verify($this->makeDraft());
        $this->assertTrue($pass->passes);
        $this->assertFalse($pass->hasBlockerCode('required_proofs'));

        // Hapus bukti photo sehingga required_proofs gagal
        $this->case->evidence()->where('kind', 'photo')->delete();

        $fail = $this->verifier->verify($this->makeDraft());
        $this->assertFalse($fail->passes);
        $this->assertTrue($fail->hasBlockerCode('required_proofs'));
    }

    public function test_check_7_pack_match_pass_and_fail(): void
    {
        $pass = $this->verifier->verify($this->makeDraft());
        $this->assertTrue($pass->passes);
        $this->assertFalse($pass->hasBlockerCode('pack_match'));

        // Ubah kategori kasus agar tidak cocok dengan rule_pack_slug (refund-ecommerce)
        $this->case->category = 'failed_debit';
        $this->case->save();

        $fail = $this->verifier->verify($this->makeDraft());
        $this->assertFalse($fail->passes);
        $this->assertTrue($fail->hasBlockerCode('pack_match'));
    }

    public function test_editing_body_without_bumping_version_invalidates_verdict_and_content_hash(): void
    {
        $complaint = $this->makeDraft();
        $originalVersion = $complaint->version;

        $verdict = $this->verifier->verify($complaint, persist: true);
        $originalHash = $verdict->content_hash;

        $this->assertTrue($verdict->passes);
        $this->assertTrue(VerifierService::hasPassingVerdict($complaint->fresh()));

        // Edit body TANPA menaikkan version
        $complaint->body = $complaint->body.' Tambahan kalimat tanpa ubah versi.';
        $complaint->save();
        $complaint->refresh();

        $this->assertSame($originalVersion, $complaint->version);
        $this->assertFalse($complaint->is_verified);
        $this->assertNull($complaint->verification_result);
        $this->assertNotSame($originalHash, VerifierService::contentHash($complaint));
        $this->assertFalse(VerifierService::hasPassingVerdict($complaint));
    }
}
