<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class H21StickyTopbarTest extends TestCase
{
    use RefreshDatabase;

    private function extractZIndex(string $content, string $contextPattern): ?int
    {
        if (! preg_match($contextPattern, $content, $matches)) {
            return null;
        }

        if (preg_match('/\bz-\[(\d+)\]/', $matches[0], $zm)) {
            return (int) $zm[1];
        }

        if (preg_match('/\bz-(\d+)\b/', $matches[0], $zm)) {
            return (int) $zm[1];
        }

        return null;
    }

    public function test_topbar_has_sticky_data_attribute_and_alpine_scroll_state(): void
    {
        $topbar = file_get_contents(resource_path('views/components/topbar.blade.php'));
        $this->assertNotFalse($topbar);

        $this->assertStringContainsString('data-topbar="true"', $topbar);
        $this->assertStringContainsString('sticky top-0', $topbar);
        $this->assertStringContainsString('z-40', $topbar);
        $this->assertStringContainsString('backdrop-blur-md', $topbar);
        $this->assertStringContainsString('scrolled: false', $topbar);
        $this->assertStringContainsString("window.scrollY > 8", $topbar);
        $this->assertStringContainsString("scrolled ? 'topbar-scrolled' : ''", $topbar);
        $this->assertStringContainsString('{ passive: true }', $topbar);
        $this->assertStringContainsString('transition-shadow duration-200', $topbar);
    }

    public function test_app_and_guest_layouts_use_overflow_x_clip_without_overflow_x_hidden(): void
    {
        $appLayout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $guestLayout = file_get_contents(resource_path('views/layouts/guest.blade.php'));

        $this->assertNotFalse($appLayout);
        $this->assertNotFalse($guestLayout);

        $this->assertStringNotContainsString('overflow-x-hidden', $appLayout);
        $this->assertStringContainsString('overflow-x-clip', $appLayout);
        $this->assertStringNotContainsString('h-screen overflow-y-auto', $appLayout);

        $this->assertStringNotContainsString('overflow-x-hidden', $guestLayout);
        $this->assertStringContainsString('overflow-x-clip', $guestLayout);
    }

    public function test_app_css_defines_scroll_padding_top_and_topbar_scrolled_shadow(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse($css);

        $this->assertStringNotContainsString('overflow-x-hidden', $css);
        $this->assertStringContainsString('overflow-x-clip', $css);
        $this->assertStringContainsString('--topbar-h:', $css);
        $this->assertStringContainsString('scroll-padding-top: calc(var(--topbar-h) + 16px);', $css);
        $this->assertStringContainsString('.topbar-scrolled', $css);
        $this->assertStringContainsString('header[data-topbar]', $css);
    }

    public function test_z_index_layering_orders_topbar_below_drawer_modal_and_toast(): void
    {
        $topbar = (string) file_get_contents(resource_path('views/components/topbar.blade.php'));
        $appLayout = (string) file_get_contents(resource_path('views/layouts/app.blade.php'));
        $drawer = (string) file_get_contents(resource_path('views/components/drawer.blade.php'));
        $modal = (string) file_get_contents(resource_path('views/components/modal.blade.php'));
        $toast = (string) file_get_contents(resource_path('views/components/toast.blade.php'));

        $topbarZ = $this->extractZIndex($topbar, '/data-topbar="true"[\s\S]*?\sclass="[^"]*"/');
        $mobileOverlayZ = $this->extractZIndex($appLayout, '/x-show="sidebarOpen"[\s\S]*?role="dialog"/');
        $drawerZ = $this->extractZIndex($drawer, '/x-show="open"[\s\S]*?role="dialog"/');
        $modalZ = $this->extractZIndex($modal, '/x-show="show"[\s\S]*?role="dialog"/');
        $toastZ = $this->extractZIndex($toast, '/role="status"[\s\S]*?>/');

        $this->assertNotNull($topbarZ);
        $this->assertNotNull($mobileOverlayZ);
        $this->assertNotNull($drawerZ);
        $this->assertNotNull($modalZ);
        $this->assertNotNull($toastZ);

        $this->assertGreaterThan($topbarZ, $mobileOverlayZ, 'Overlay mobile harus di atas topbar');
        $this->assertGreaterThan($topbarZ, $drawerZ, 'Drawer harus di atas topbar');
        $this->assertGreaterThan($drawerZ, $modalZ, 'Modal harus di atas drawer');
        $this->assertGreaterThan($modalZ, $toastZ, 'Toast harus di atas modal');
    }

    public function test_authenticated_main_pages_return_200_with_sticky_topbar(): void
    {
        $this->seed();
        $user = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        foreach (['dashboard', 'cases.index', 'inbox.index', 'corpus.index'] as $routeName) {
            $response = $this->actingAs($user)->get(route($routeName));
            $response->assertOk();
            $response->assertSee('data-topbar="true"', false);
            $response->assertSee('overflow-x-clip', false);
        }
    }
}
