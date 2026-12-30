<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\DisputeCase;
use App\Models\OutboxMessage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EscalationLadderTest extends TestCase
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

    public function test_full_three_rung_escalation_ladder_e2e_to_won(): void
    {
        $user = $this->demoUser();
        $tz = 'Asia/Jakarta';

        // 1. Intake kasus refund_ecommerce (ladder: merchant 7h -> platform 14h -> bpsk 30h)
        $this->actingAs($user)->post(route('cases.store'), [
            'title' => 'Refund monitor OLED mati total',
            'category' => 'refund_ecommerce',
            'merchant_name' => 'Toko Monitor Utama (Fiktif)',
            'claim_amount' => 2500000,
            'summary' => 'Monitor OLED mati total saat pertama kali dinyalakan dan klaim refund ditolak.',
            'order_ref' => 'INV-OLED-9901',
            'evidences' => [
                ['kind' => 'receipt', 'title' => 'Invoice Monitor', 'raw_text' => 'INV-OLED-9901 Rp2.500.000'],
                ['kind' => 'chat', 'title' => 'Chat Penjual', 'raw_text' => 'Penjual menolak refund.'],
                ['kind' => 'photo', 'title' => 'Foto Unit Mati', 'raw_text' => 'Layar tidak menampilkan gambar.'],
            ],
        ])->assertRedirect();

        $case = DisputeCase::query()->where('title', 'Refund monitor OLED mati total')->firstOrFail();

        // 2. Jalankan agen -> status approval, draf v1 (merchant)
        $this->actingAs($user)->post(route('cases.run', $case->case_number))->assertRedirect();
        $case->refresh();
        $this->assertSame('approval', $case->status);
        $this->assertSame('merchant', $case->current_stage);
        $d1 = $case->complaints()->firstOrFail();
        $this->assertSame(1, $d1->version);

        // 3. Approve & kirim draf v1 -> sent (merchant), step=1, SLA +7 hari
        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $d1->id,
            'consent' => '1',
            'and_send' => '1',
        ])->assertRedirect();

        $case->refresh();
        $this->assertSame('sent', $case->status);
        $this->assertSame('merchant', $case->current_stage);
        $this->assertSame(1, (int) ($case->facts['step'] ?? 0));
        $this->assertSame(now($tz)->addDays(7)->toDateString(), $case->deadline_at->copy()->setTimezone($tz)->toDateString());
        $this->assertSame(1, OutboxMessage::query()->where('dispute_case_id', $case->id)->where('channel', 'merchant')->where('is_simulated', true)->count());

        // 4. Balasan simulasi 'no' -> escalate_ready (platform), draf v2 disiapkan
        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])->assertRedirect();
        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('platform', $case->current_stage);
        $d2 = $case->complaints()->firstOrFail();
        $this->assertSame(2, $d2->version);
        $this->assertSame('platform', $d2->recipient_stage);
        $this->assertNull($d2->sent_at);

        // Pastikan UI menampilkan panel tinjau surat naik tingkat tanpa form aksi cases.escalate
        $this->actingAs($user)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('Tinjau &amp; setujui surat naik tingkat', false)
            ->assertDontSee(route('cases.escalate', $case->case_number));

        // 5. Approve & kirim draf v2 -> sent (platform), step=2, SLA +14 hari
        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $d2->id,
            'consent' => '1',
            'and_send' => '1',
        ])->assertRedirect();

        $case->refresh();
        $this->assertSame('sent', $case->status);
        $this->assertSame('platform', $case->current_stage);
        $this->assertSame(2, (int) ($case->facts['step'] ?? 0));
        $this->assertSame(now($tz)->addDays(14)->toDateString(), $case->deadline_at->copy()->setTimezone($tz)->toDateString());
        $this->assertSame(1, OutboxMessage::query()->where('dispute_case_id', $case->id)->where('channel', 'platform')->where('is_simulated', true)->count());

        // 6. Balasan simulasi 'no' -> escalate_ready (bpsk), draf v3 disiapkan
        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])->assertRedirect();
        $case->refresh();
        $this->assertSame('escalate_ready', $case->status);
        $this->assertSame('bpsk', $case->current_stage);
        $d3 = $case->complaints()->firstOrFail();
        $this->assertSame(3, $d3->version);
        $this->assertSame('bpsk', $d3->recipient_stage);
        $this->assertNull($d3->sent_at);

        // 7. Approve & kirim draf v3 -> sent (bpsk), step=3, SLA +21 hari kerja (UU 8/1999 Pasal 55)
        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $d3->id,
            'consent' => '1',
            'and_send' => '1',
        ])->assertRedirect();

        $case->refresh();
        $this->assertSame('sent', $case->status);
        $this->assertSame('bpsk', $case->current_stage);
        $this->assertSame(3, (int) ($case->facts['step'] ?? 0));
        $this->assertSame(now($tz)->addDays(21)->toDateString(), $case->deadline_at->copy()->setTimezone($tz)->toDateString());
        $this->assertSame(1, OutboxMessage::query()->where('dispute_case_id', $case->id)->where('channel', 'bpsk')->where('is_simulated', true)->count());

        // Karena sudah di anak tangga tertinggi (bpsk), form aksi cases.escalate tidak muncul
        $this->actingAs($user)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertDontSee(route('cases.escalate', $case->case_number));

        // 8. Balasan simulasi 'ok' -> won, dana pulih Rp2.500.000 tercatat, deadline selesai
        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'ok'])->assertRedirect();
        $case->refresh();
        $this->assertSame('won', $case->status);
        $this->assertSame(2500000, (int) ($case->facts['recovered_amount'] ?? 0));
        $this->assertNull($case->deadline_at);

        // Invarian: jumlah record approvals = tepat 3 aksi manusia (v1, v2, v3)
        $this->assertSame(3, Approval::query()->where('dispute_case_id', $case->id)->count());
        $this->assertSame(3, OutboxMessage::query()->where('dispute_case_id', $case->id)->count());
    }

    public function test_approve_from_escalate_ready_without_passing_verdict_is_rejected(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $this->actingAs($user)->post(route('cases.run', $case->case_number))->assertRedirect();
        $v1 = $case->complaints()->firstOrFail();

        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $v1->id,
            'consent' => '1',
            'and_send' => '1',
        ])->assertRedirect();

        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])->assertRedirect();
        $v2 = $case->complaints()->firstOrFail();

        // Rusak isi draf v2 -> verdict lama otomatis hangus
        $v2->body = $v2->body.' klaim tambahan tanpa verifikasi.';
        $v2->save();
        $this->assertFalse((bool) $v2->fresh()->is_verified);

        $approvalsBefore = Approval::query()->where('dispute_case_id', $case->id)->count();

        $this->actingAs($user)
            ->postJson(route('cases.approve', $case->case_number), [
                'complaint_id' => $v2->id,
                'consent' => '1',
                'and_send' => '1',
            ])
            ->assertStatus(422);

        $this->assertSame($approvalsBefore, Approval::query()->where('dispute_case_id', $case->id)->count());
        $this->assertSame('escalate_ready', $case->fresh()->status);
    }

    public function test_cannot_send_escalated_draft_without_human_approval(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $this->actingAs($user)->post(route('cases.run', $case->case_number))->assertRedirect();
        $v1 = $case->complaints()->firstOrFail();

        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $v1->id,
            'consent' => '1',
            'and_send' => '1',
        ])->assertRedirect();

        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])->assertRedirect();
        $this->assertSame('escalate_ready', $case->fresh()->status);

        // Kirim langsung tanpa approval v2 -> wajib 422
        $this->actingAs($user)
            ->postJson(route('cases.send', $case->case_number))
            ->assertStatus(422);

        $this->assertSame(1, Approval::query()->where('dispute_case_id', $case->id)->count());
    }

    public function test_cannot_skip_escalation_ladder_steps(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $this->actingAs($user)->post(route('cases.run', $case->case_number))->assertRedirect();
        $v1 = $case->complaints()->firstOrFail();

        $this->actingAs($user)->post(route('cases.approve', $case->case_number), [
            'complaint_id' => $v1->id,
            'consent' => '1',
            'and_send' => '1',
        ])->assertRedirect();

        // Naik satu langkah ke platform (escalate_ready)
        $this->actingAs($user)->post(route('cases.reply', $case->case_number), ['outcome' => 'no'])->assertRedirect();
        $this->assertSame('platform', $case->fresh()->current_stage);
        $this->assertSame('escalate_ready', $case->fresh()->status);

        // Coba lompat langsung ke bpsk tanpa mengirim platform -> DITOLAK 422
        $this->actingAs($user)
            ->postJson(route('cases.escalate', $case->case_number))
            ->assertStatus(422);

        $this->assertSame('platform', $case->fresh()->current_stage);
        $this->assertSame('escalate_ready', $case->fresh()->status);
    }

    public function test_ladder_renders_all_three_stages_with_day_units_and_legal_references(): void
    {
        $user = $this->demoUser();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $res = $this->actingAs($user)->get(route('cases.show', $case->case_number));
        $res->assertOk();

        $html = $res->getContent();
        $this->assertNotFalse($html);
        $this->assertSame(
            1,
            preg_match('/<div[^>]*data-escalation-ladder="true"[^>]*>[\s\S]*?<\/ol>\s*<\/div>/', $html, $match),
            'Komponen tangga eskalasi harus ter-render di detail kasus'
        );
        $ladderHtml = $match[0];

        $this->assertStringContainsString('Tahap 1: Hubungi penjual', $ladderHtml);
        $this->assertStringContainsString('Tahap 2: Hubungi platform', $ladderHtml);
        $this->assertStringContainsString('Tahap 3: Hubungi BPSK', $ladderHtml);
        $this->assertStringContainsString('7 hari kalender', $ladderHtml);
        $this->assertStringContainsString('14 hari kalender', $ladderHtml);
        $this->assertStringContainsString('21 hari kerja', $ladderHtml);
        $this->assertStringContainsString('Dasar: UU 8/1999 Pasal 19 ayat (3)', $ladderHtml);
        $this->assertStringContainsString('Dasar: Kebijakan internal HAKKU', $ladderHtml);
        $this->assertStringContainsString('Dasar: UU 8/1999 Pasal 55', $ladderHtml);
        $this->assertStringNotContainsString('whitespace-nowrap', $ladderHtml);
        $this->assertStringNotContainsString('shrink-0', str_replace(['<svg class="hakku-ladder-arrow-down self-center w-4 h-4 text-ink3 shrink-0"', '<svg class="hakku-ladder-arrow-right w-4 h-4 text-ink3 shrink-0"'], '', $ladderHtml));
    }
}
