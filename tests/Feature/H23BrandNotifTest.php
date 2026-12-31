<?php

namespace Tests\Feature;

use App\Models\DisputeCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class H23BrandNotifTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_assets_exist_and_layouts_include_favicons_og_and_alt_text(): void
    {
        foreach ([
            'public/images/brand/hakku-mark.png',
            'public/images/brand/hakku-mark-192.png',
            'public/images/brand/hakku-mark-180.png',
            'public/images/brand/hakku-mark-32.png',
            'public/images/brand/hakku-mark-16.png',
            'public/images/brand/favicon.ico',
            'public/images/brand/hakku-logo-wide.png',
            'public/images/brand/og.png',
        ] as $asset) {
            $this->assertFileExists(base_path($asset));
            $this->assertGreaterThan(0, filesize(base_path($asset)));
        }

        $this->seed();
        $user = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        $welcome = $this->get('/');
        $welcome->assertOk();
        $welcome->assertSee('/images/brand/hakku-mark-32.png', false);
        $welcome->assertSee('/images/brand/hakku-mark-16.png', false);
        $welcome->assertSee('/images/brand/hakku-mark-180.png', false);
        $welcome->assertSee('property="og:image"', false);
        $welcome->assertSee('/images/brand/og.png', false);

        $login = $this->get('/login');
        $login->assertOk();
        $login->assertSee('/images/brand/hakku-mark.png', false);
        $login->assertSee('alt="Logo HakKu"', false);
        $login->assertSee('property="og:title"', false);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('/images/brand/hakku-mark-32.png', false);
        $dashboard->assertSee('/images/brand/hakku-mark-16.png', false);
        $dashboard->assertSee('/images/brand/hakku-mark-180.png', false);
        $dashboard->assertSee('/images/brand/hakku-mark.png', false);
        $dashboard->assertSee('alt="Logo HakKu"', false);

        $print = $this->actingAs($user)->get(route('cases.print', ['HK-2026-0001', 1]));
        $print->assertOk();
        $print->assertSee('/images/brand/hakku-mark.png', false);
        $print->assertSee('alt="Logo HakKu"', false);
    }

    public function test_notification_bell_is_a_button_and_panel_contains_real_owner_items(): void
    {
        $this->seed();
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        $res = $this->actingAs($owner)->get(route('dashboard'));
        $res->assertOk();
        $res->assertSee('<button', false);
        $res->assertSee('data-notif-toggle="true"', false);
        $res->assertSee('aria-haspopup="true"', false);
        $res->assertSee('aria-expanded="false"', false);
        $res->assertSee('data-notif-panel="true"', false);
        $res->assertSee('data-notif-dot="true"', false);
        $res->assertSee('Lihat semua masalah');

        $expectedCases = DisputeCase::query()
            ->ownedBy($owner)
            ->where(function ($q) {
                $q->whereIn('status', ['approval', 'escalate_ready'])
                    ->orWhere(function ($q2) {
                        $q2->whereNotIn('status', ['won', 'lost'])
                            ->whereNotNull('deadline_at')
                            ->where('deadline_at', '<=', now('Asia/Jakarta')->addDays(3));
                    });
            })
            ->pluck('case_number')
            ->all();

        $this->assertNotEmpty($expectedCases);
        $panelMatch = [];
        $this->assertSame(
            1,
            preg_match('/data-notif-panel="true"[\s\S]*?Lihat semua masalah/', $res->getContent() ?: '', $panelMatch)
        );
        $panelHtml = $panelMatch[0];

        foreach ($expectedCases as $num) {
            $this->assertStringContainsString($num, $panelHtml);
        }
    }

    public function test_empty_user_sees_smiling_stamp_robot_and_no_dot_and_cannot_open_other_case(): void
    {
        $this->seed();
        $freshUser = User::factory()->create();

        $res = $this->actingAs($freshUser)->get(route('dashboard'));
        $res->assertOk();
        $res->assertSee('data-notif-empty="true"', false);
        $res->assertSee('Semua tenang. Tidak ada yang menunggu keputusanmu.');
        $res->assertSee('Notifikasi (0 menunggu)', false);
        $res->assertDontSee('data-notif-dot="true"', false);
        $res->assertDontSee('HK-2026-0001');

        // Isolasi kepemilikan 403 tetap ketat
        $this->actingAs($freshUser)
            ->get(route('cases.show', 'HK-2026-0001'))
            ->assertForbidden();
    }

    public function test_main_authenticated_pages_return_200_with_brand_and_notif_panel(): void
    {
        $this->seed();
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        foreach (['dashboard', 'cases.index', 'inbox.index', 'corpus.index'] as $routeName) {
            $this->actingAs($owner)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('data-notif-toggle="true"', false)
                ->assertSee('data-notif-panel="true"', false);
        }
    }
}
