<?php

namespace Tests\Feature;

use App\Models\DisputeCase;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class H18UxFixesTest extends TestCase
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
        $this->seed(DatabaseSeeder::class);
    }

    public function test_get_logout_redirects_to_login_without_405_and_does_not_logout_session(): void
    {
        $user = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        // Guest GET /logout -> redirect login (bukan 405)
        $this->get('/logout')->assertRedirect(route('login'));

        // User login GET /logout -> redirect login & sesi TETAP aktif (GET tidak melakukan logout)
        $this->actingAs($user)->get('/logout')->assertRedirect(route('login'));
        $this->assertAuthenticatedAs($user);

        // POST /logout tetap berfungsi & keluar bersih
        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_themed_error_views_exist_for_all_codes_and_have_no_debug_text(): void
    {
        foreach (['403', '404', '405', '419', '422', '429', '500', '503'] as $code) {
            $path = resource_path("views/errors/{$code}.blade.php");
            $this->assertFileExists($path);
            $content = (string) file_get_contents($path);
            $this->assertStringContainsString('x-guest-layout', $content);
            $this->assertStringNotContainsString('Oops! An Error Occurred', $content);
            $this->assertStringNotContainsString('stack trace', strtolower($content));
        }

        $res404 = $this->get('/halaman-tidak-ada-uji-h18')->assertNotFound();
        $res404->assertSee('HAKKU')
            ->assertSee('Halaman tidak ditemukan')
            ->assertDontSee('Oops! An Error Occurred');

        // 405 pada route GET-only (/dashboard tidak menerima POST)
        $res405 = $this->post('/dashboard')->assertStatus(405);
        $res405->assertSee('HAKKU')
            ->assertSee('Alamat ini tidak bisa dibuka langsung')
            ->assertDontSee('Oops! An Error Occurred');
    }

    public function test_status_berkas_and_jalur_eskalasi_axes_are_distinct_for_completed_seed_case(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $wonCase = DisputeCase::query()->where('status', 'won')->firstOrFail();
        $stageLabel = \App\Services\CaseStateMachine::stageLabel((string) $wonCase->current_stage);

        $indexHtml = $this->actingAs($owner)
            ->get(route('cases.index'))
            ->assertOk()
            ->assertSee('Status berkas')
            ->assertSee('Jalur eskalasi')
            ->assertSee("Selesai pada jalur: {$stageLabel}")
            ->getContent();

        $this->assertStringNotContainsString('Tahap 6 dari 7', $indexHtml);

        $showHtml = $this->actingAs($owner)
            ->get(route('cases.show', $wonCase->case_number))
            ->assertOk()
            ->assertSee('Status berkas 6/7')
            ->assertSee("Selesai pada jalur: {$stageLabel}")
            ->getContent();

        $this->assertStringNotContainsString('Tahap 6 dari 7', $showHtml);
    }

    public function test_cases_index_separates_delete_from_primary_cta_has_filter_panel_and_single_cta(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        $res = $this->actingAs($owner)
            ->get(route('cases.index', ['category' => 'refund_ecommerce', 'sort' => 'deadline']))
            ->assertOk()
            ->assertSee('data-filter-badge="2"', false)
            ->assertSee('Filter &amp; urutan', false)
            ->assertSee('data-primary-cta-group="true"', false)
            ->assertSee('Hapus berkas')
            ->assertSee('Ya, hapus');

        $html = $res->getContent();

        // Pastikan tombol Hapus tidak berada di dalam grup CTA utama
        preg_match_all('/<div[^>]*data-primary-cta-group="true"[^>]*>.*?<\/div>/s', $html, $groups);
        $this->assertNotEmpty($groups[0]);
        foreach ($groups[0] as $groupHtml) {
            $this->assertStringNotContainsString('Hapus', $groupHtml);
            $this->assertStringNotContainsString('DELETE', $groupHtml);
        }

        // Pastikan di header desktop /kasus tombol Lapor masalah hanya 1 di header & 1 sticky mobile
        $this->assertSame(2, substr_count($html, '<span>Lapor masalah</span>'));
    }

    public function test_dashboard_renders_horizontal_and_vertical_charts_progress_ring_and_ai_preview(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        $res = $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('sm:hidden', false)
            ->assertSee('hidden sm:block', false)
            ->assertSee('Ketuk batang untuk melihat total rupiah.')
            ->assertSee('Arahkan atau tekan Tab pada batang untuk melihat total rupiah.')
            ->assertSee('data-progress-ring=', false)
            ->assertSee('data-kpi-triad="true"', false)
            ->assertSee('Riwayat kerja AI terbaru');

        $html = $res->getContent();
        preg_match_all('/data-chart-bar="true"/', $html, $bars);
        // 7 batang horizontal (mobile) + 7 batang vertikal (desktop) = 14
        $this->assertGreaterThanOrEqual(14, count($bars[0]));
    }

    public function test_case_detail_renders_all_five_menu_cards_with_real_badges(): void
    {
        $owner = User::query()->where('email', 'demo@hakku.test')->firstOrFail();
        $case = DisputeCase::query()->where('case_number', 'HK-2026-0001')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('data-case-menu-grid="true"', false)
            ->assertSee('Surat pengaduan')
            ->assertSee('Jalur pengaduan &amp; batas waktu', false)
            ->assertSee('Kronologi &amp; bukti', false)
            ->assertSee('Riwayat persetujuan &amp; versi surat', false)
            ->assertSee('Lihat detail teknis')
            ->assertSee($case->evidence->count().' berkas')
            ->assertSee($case->approvals->count().' catatan');
    }

    public function test_auth_password_toggles_demo_fill_and_disclaimer_disclosure(): void
    {
        // 4 halaman auth memiliki tombol toggle kata sandi
        foreach (['/login', '/register'] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee('data-password-toggle="true"', false)
                ->assertSee('aria-pressed', false);
        }
        $demo = User::query()->where('email', config('hakku.demo_account.email'))->firstOrFail();
        $this->actingAs($demo)->get('/confirm-password')
            ->assertOk()
            ->assertSee('data-password-toggle="true"', false)
            ->assertSee('aria-pressed', false);
        $this->post('/logout');

        $resetUrl = route('password.reset', ['token' => 'tok-uji-h18', 'email' => 'uji@hakku.test']);
        $this->get($resetUrl)
            ->assertOk()
            ->assertSee('data-password-toggle="true"', false);

        // Landing memuat pratinjau produk & disclaimer disclosure
        $this->get('/')
            ->assertOk()
            ->assertSee('Pratinjau · data contoh')
            ->assertSee('Buka penjelasan lengkap catatan hukum');

        // Login memuat tombol isi demo dari config & login tetap berfungsi
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-fill-demo="true"', false)
            ->assertSee('Isi akun demo ('.config('hakku.demo_account.email').')');

        $this->post('/login', [
            'email' => config('hakku.demo_account.email'),
            'password' => config('hakku.demo_account.password'),
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($demo);
    }
}
