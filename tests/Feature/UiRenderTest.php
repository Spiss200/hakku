<?php

namespace Tests\Feature;

use App\Agents\HakKuAgent;
use App\Models\DisputeCase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiRenderTest extends TestCase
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

    public function test_primary_pages_render_200_for_owner_and_show_disclaimer(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Uang kembali')
            ->assertSee('Sedang berjalan')
            ->assertSee('Surat siap kirim')
            ->assertSee('Posisi semua masalah')
            ->assertSee('<svg', false)
            ->assertSee('bukan nasihat hukum');

        $this->actingAs($owner)
            ->get(route('cases.index'))
            ->assertOk()
            ->assertSee('Masalah saya')
            ->assertSee('HK-2026-0001')
            ->assertSee('Arsipkan Terpilih');

        $this->actingAs($owner)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('Surat terkirim');

        $this->actingAs($owner)
            ->get(route('corpus.index'))
            ->assertOk()
            ->assertSee('Dasar hukum')
            ->assertSee('Kutipan resmi')
            ->assertSee('Ringkasan internal')
            ->assertSee('bukan nasihat hukum');
    }

    public function test_case_detail_renders_citation_chips_and_disabled_send_without_consent(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $stranger = User::factory()->create();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        app(HakKuAgent::class)->run($case, fresh: true);

        $this->actingAs($owner)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('Sudah dicek — aman dikirim')
            ->assertSee('Dasar hukum')
            ->assertSee('Bukti kamu')
            ->assertSee('R = dasar hukum, B = bukti kamu.')
            ->assertSee('Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim.')
            ->assertSee(':disabled="!consent"', false)
            ->assertSee('Lihat detail teknis')
            ->assertSee('parse_evidence');

        $this->actingAs($stranger)
            ->get(route('cases.show', $case->case_number))
            ->assertForbidden();
    }

    public function test_letter_escapes_html_injection_in_complaint_body(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();
        $complaint = $case->complaints()->firstOrFail();

        $complaint->body = '<script>alert("xss")</script> Refund [R3] bukti [B1].';
        $complaint->save();

        $response = $this->actingAs($owner)
            ->get(route('cases.show', $case->case_number))
            ->assertOk();

        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }
}
