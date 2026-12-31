<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class H19DesignAuditTest extends TestCase
{
    use RefreshDatabase;
    public function test_design_audit_skill_overrides_and_report_exist(): void
    {
        $this->assertFileExists(base_path('.agents/skills/design-audit/OVERRIDES.md'));
        $this->assertFileExists(base_path('.agents/skills/design-audit/emil-design-eng/SKILL.md'));
        $this->assertFileExists(base_path('docs/DESIGN_AUDIT.md'));
        $this->assertFileExists(base_path('e2e/visual.spec.ts'));

        $overrides = (string) file_get_contents(base_path('.agents/skills/design-audit/OVERRIDES.md'));
        $this->assertStringContainsString('Newsreader', $overrides);
        $this->assertStringContainsString('IBM Plex Sans', $overrides);
        $this->assertStringContainsString('IBM Plex Mono', $overrides);
    }

    public function test_layouts_declare_viewport_fit_cover_without_disabling_zoom(): void
    {
        foreach ([
            'resources/views/layouts/app.blade.php',
            'resources/views/layouts/guest.blade.php',
            'resources/views/welcome.blade.php',
        ] as $path) {
            $content = (string) file_get_contents(base_path($path));
            $this->assertStringContainsString('viewport-fit=cover', $content, "{$path} must include viewport-fit=cover");
            $this->assertStringNotContainsString('user-scalable=no', $content, "{$path} must never disable zoom");
        }
    }

    public function test_explicit_transitions_and_mobile_native_hover_gating(): void
    {
        $modal = (string) file_get_contents(base_path('resources/views/components/modal.blade.php'));
        $dashboard = (string) file_get_contents(base_path('resources/views/dashboard.blade.php'));
        $drawer = (string) file_get_contents(base_path('resources/views/components/drawer.blade.php'));
        $dropdown = (string) file_get_contents(base_path('resources/views/components/dropdown.blade.php'));
        $css = (string) file_get_contents(base_path('resources/css/app.css'));
        $tw = (string) file_get_contents(base_path('tailwind.config.js'));

        $this->assertStringNotContainsString('transition-all', $modal);
        $this->assertStringNotContainsString('transition-all', $dashboard);
        $this->assertStringNotContainsString('ease-in ', $drawer);
        $this->assertStringNotContainsString('ease-in ', $dropdown);
        $this->assertStringContainsString('touch-action: manipulation', $css);
        $this->assertStringContainsString('@media (hover: hover) and (pointer: fine)', $css);
        $this->assertStringContainsString('hoverOnlyWhenSupported', $tw);
    }

    public function test_sidebar_labels_meet_contrast_floor_and_identity_fonts_intact(): void
    {
        $sidebar = (string) file_get_contents(base_path('resources/views/components/sidebar.blade.php'));
        $this->assertStringNotContainsString('text-paper/45', $sidebar);
        $this->assertStringContainsString('text-paper/70', $sidebar);

        $tw = (string) file_get_contents(base_path('tailwind.config.js'));
        $this->assertStringContainsString("'Newsreader'", $tw);
        $this->assertStringContainsString("'IBM Plex Sans'", $tw);
        $this->assertStringContainsString("'IBM Plex Mono'", $tw);
        $this->assertStringNotContainsString('fraunces', strtolower($tw));
        $this->assertStringNotContainsString('plus-jakarta', strtolower($tw));
        $this->assertStringNotContainsString('jetbrains', strtolower($tw));
    }

    public function test_collapsible_desktop_sidebar_and_rich_dashboard_panels_exist(): void
    {
        $topbar = (string) file_get_contents(base_path('resources/views/components/topbar.blade.php'));
        $appLayout = (string) file_get_contents(base_path('resources/views/layouts/app.blade.php'));
        $dashboard = (string) file_get_contents(base_path('resources/views/dashboard.blade.php'));
        $statCard = (string) file_get_contents(base_path('resources/views/components/stat-card.blade.php'));

        $this->assertStringContainsString('data-sidebar-toggle="true"', $topbar);
        $this->assertStringContainsString('data-desktop-sidebar="true"', $appLayout);
        $this->assertStringContainsString('sidebarCollapsed', $appLayout);
        $this->assertStringContainsString('Sebaran per jenis masalah', $dashboard);
        $this->assertStringContainsString('Berkas terbaru &amp; progres', $dashboard);
        $this->assertStringContainsString('Nominal Rp', $dashboard);
        $this->assertStringNotContainsString('border-l-[3px]', $statCard);
    }

    public function test_landing_showcase_marquee_pause_and_artistic_palette_exist(): void
    {
        $tw = (string) file_get_contents(base_path('tailwind.config.js'));
        $this->assertStringContainsString('terracotta', $tw);
        $this->assertStringContainsString('verdigris', $tw);
        $this->assertStringContainsString('burgundy', $tw);

        $this->get('/')
            ->assertOk()
            ->assertSee('Simulasi interaktif')
            ->assertSee('Penjelajah dasar hukum')
            ->assertSee('Bukan sekadar obrolan AI biasa')
            ->assertSee('Yang sering ditanyakan')
            ->assertSee('Jeda pita teks berjalan');
    }

    public function test_dashboard_live_wib_clock_uses_minute_synced_alpine_helper(): void
    {
        $appJs = (string) file_get_contents(base_path('resources/js/app.js'));
        $dashboard = (string) file_get_contents(base_path('resources/views/dashboard.blade.php'));

        $this->assertStringContainsString('hakkuLiveClock', $appJs);
        $this->assertStringContainsString('visibilitychange', $appJs);
        $this->assertStringContainsString('data-live-clock="true"', $dashboard);
        $this->assertStringContainsString("->format('H:i')", $dashboard);
    }

    public function test_mobile_layout_and_enriched_topbar_prevent_crowding(): void
    {
        $topbar = (string) file_get_contents(base_path('resources/views/components/topbar.blade.php'));
        $dashboard = (string) file_get_contents(base_path('resources/views/dashboard.blade.php'));
        $casesIndex = (string) file_get_contents(base_path('resources/views/cases/index.blade.php'));
        $ornament = (string) file_get_contents(base_path('resources/views/components/bg-ornament.blade.php'));

        $this->assertStringContainsString('sr-only sm:not-sr-only', $topbar);
        $this->assertStringContainsString('data-notif-toggle="true"', $topbar);
        $this->assertStringContainsString('Cari nomor atau judul…', $topbar);
        $this->assertStringContainsString('whitespace-nowrap', $dashboard);
        $this->assertStringContainsString('clamp(1.85rem,9.6vw,3.1rem)', $dashboard);
        $this->assertStringContainsString('clamp(0.84rem,4.1vw,1.25rem)', $casesIndex);
        $this->assertStringContainsString('opacity-[0.07] md:opacity-[0.26]', $ornament);
    }

    public function test_corpus_page_renders_pancasila_scales_and_legal_glossary(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)
            ->get(route('corpus.index'))
            ->assertOk()
            ->assertSee('Pilar Keadilan')
            ->assertSee('Pancasila')
            ->assertSee('Keadilan Sosial bagi Seluruh Rakyat Indonesia')
            ->assertSee('hakku-scales-beam', false)
            ->assertSee('Istilah hukum yang sering muncul')
            ->assertSee('Kutipan resmi')
            ->assertSee('Ringkasan internal')
            ->assertSee('bukan nasihat hukum');
    }
}
