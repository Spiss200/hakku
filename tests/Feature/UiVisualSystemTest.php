<?php

namespace Tests\Feature;

use App\Http\Requests\ApproveComplaintRequest;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\User;
use App\Services\Verification\VerifierService;
use Carbon\Carbon;
use Database\Seeders\RulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiVisualSystemTest extends TestCase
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

    public function test_dashboard_renders_bento_hero_tabular_nums_sparkline_and_focusable_chart_tooltip(): void
    {
        $user = User::factory()->create();

        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9701',
            'title' => 'Kasus won untuk sparkline',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'won',
            'merchant_name' => 'Toko Uji (Fiktif)',
            'claim_amount' => 450000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'resolved_at' => now('Asia/Jakarta'),
            'summary' => 'Dana kembali.',
        ]);

        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9702',
            'title' => 'Kasus tenggat lewat',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'sent',
            'merchant_name' => 'Toko Terlambat (Fiktif)',
            'claim_amount' => 200000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => now('Asia/Jakarta')->subDays(2),
            'summary' => 'Belum dibalas.',
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('surface-l3')
            ->assertSee('tabular-nums')
            ->assertSee('Rp450.000')
            ->assertSee('Sparkline area pemulihan dana 8 minggu terakhir')
            ->assertSee('belum ada tren pembanding')
            ->assertSee('rata-rata (')
            ->assertSee('tabindex="0"', false)
            ->assertSee('activeBar')
            ->assertSee('Jumlah laporan')
            ->assertSee('(Sudah lewat)')
            ->assertDontSee('h-22');

        // H15.0: Pastikan >=7 rect batang grafik memiliki height > 0 dan label tiap tahap tampil
        $html = $response->getContent();
        preg_match_all('/<rect\s+data-chart-bar="true"[^>]*height="([0-9.]+)"[^>]*\/>/s', $html, $matches);
        $this->assertGreaterThanOrEqual(7, count($matches[1]), 'Grafik wajib merender minimal 7 batang rect.');
        foreach ($matches[1] as $idx => $height) {
            $this->assertGreaterThan(0.0, (float) $height, "Batang grafik ke-{$idx} harus memiliki height > 0.");
        }
        foreach (['Bukti', 'Disusun', 'Setuju', 'Terkirim', 'Naik', 'Kembali', 'Tutup'] as $label) {
            $response->assertSee($label);
        }
    }

    public function test_dashboard_sparkline_shows_honest_empty_trend_when_no_recovered_cases(): void
    {
        $user = User::factory()->create();

        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9705',
            'title' => 'Kasus aktif tanpa won',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'sent',
            'merchant_name' => 'Toko Belum Selesai (Fiktif)',
            'claim_amount' => 300000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => now('Asia/Jakarta')->addDays(5),
            'summary' => 'Menunggu balasan.',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada tren')
            ->assertSee('belum ada tren pembanding pada 8 minggu terakhir.');
    }

    public function test_auth_and_landing_pages_use_h14_design_system_and_login_works(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('surface-l3')
            ->assertSee('brass-seal')
            ->assertSee('bg-brass2');

        foreach (['/login', '/register', '/forgot-password'] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee('surface-l3')
                ->assertSee('surface-l1')
                ->assertSee('brass-seal')
                ->assertSee('bg-brass2')
                ->assertSee('min-h-[46px]', false);
        }

        $user = User::factory()->create(['password' => bcrypt('rahasia123')]);
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_cases_index_renders_mobile_card_layout_sticky_cta_and_tabular_nums(): void
    {
        $user = User::factory()->create();

        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9703',
            'title' => 'Kasus daftar responsif',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'approval',
            'merchant_name' => 'Toko Responsif (Fiktif)',
            'claim_amount' => 875000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => now('Asia/Jakarta')->addDays(4),
            'summary' => 'Uji tampilan daftar.',
        ]);

        $this->actingAs($user)
            ->get(route('cases.index'))
            ->assertOk()
            ->assertSee('tabular-nums')
            ->assertSee('Rp875.000')
            ->assertSee('md:hidden', false)
            ->assertSee('Lapor masalah');
    }

    public function test_case_show_renders_progress_rail_brass_seal_technical_panel_and_keeps_consent_mandatory(): void
    {
        $user = User::factory()->create();

        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9704',
            'title' => 'Kasus detail segel',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'approval',
            'merchant_name' => 'Toko Segel (Fiktif)',
            'claim_amount' => 620000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => now('Asia/Jakarta')->addDays(5),
            'facts' => ['order_id' => 'ORD-9704'],
            'citations' => [['rule_id' => 'R3', 'ref' => 'UU 8/1999 Pasal 4 huruf h']],
            'summary' => 'Barang tidak sesuai.',
        ]);

        foreach (['receipt', 'photo', 'chat'] as $idx => $kind) {
            Evidence::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $user->id,
                'kind' => $kind,
                'title' => 'Bukti '.($idx + 1),
                'raw_text' => 'ORD-9704 Rp620.000',
                'masked_text' => 'ORD-9704 Rp620.000',
                'is_verified' => true,
            ]);
        }

        $complaint = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $user->id,
            'version' => 1,
            'recipient_stage' => 'merchant',
            'recipient_name' => $case->merchant_name,
            'subject' => 'Pengaduan ORD-9704',
            'body' => 'Dengan hormat, saya mengadukan ORD-9704 senilai Rp620.000 merujuk [R3] dengan bukti [B1], [B2], [B3].',
            'status' => 'verified',
            'citations' => $case->citations,
            'llm_provider' => 'fallback',
            'llm_model' => 'deterministic-template',
        ]);

        $verdict = app(VerifierService::class)->verify($complaint, persist: true);
        $this->assertTrue($verdict->passes);

        $this->actingAs($user)
            ->get(route('cases.show', $case->case_number))
            ->assertOk()
            ->assertSee('Progres berkas 7 tahap')
            ->assertSee('aria-current="step"', false)
            ->assertSee('brass-seal')
            ->assertSee('tabular-nums')
            ->assertSee('Lihat detail teknis')
            ->assertSee('Riwayat kerja AI')
            ->assertSee(ApproveComplaintRequest::CONSENT_TEXT);

        // Gerbang consent tetap wajib
        $this->actingAs($user)
            ->post(route('cases.approve', $case->case_number), [
                'complaint_id' => $complaint->id,
            ])
            ->assertSessionHasErrors('consent');
    }

    public function test_h16_typography_replaces_old_fonts_and_letter_body_uses_mono(): void
    {
        $tailwind = file_get_contents(base_path('tailwind.config.js'));
        $appJs = file_get_contents(base_path('resources/js/app.js'));
        $packageJson = file_get_contents(base_path('package.json'));

        // Tidak boleh ada referensi font lama di tailwind.config.js, resources/js/app.js, dan package.json
        foreach ([$tailwind, $appJs, $packageJson] as $content) {
            $this->assertDoesNotMatchRegularExpression('/fraunces|plus[- ]jakarta|jetbrains|caveat/i', (string) $content);
        }

        // Tidak boleh ada referensi font lama di seluruh resources/
        $rii = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('resources')));
        foreach ($rii as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $content = (string) file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                '/fraunces|plus[- ]jakarta|jetbrains/i',
                $content,
                "Font lama ditemukan di {$file->getPathname()}"
            );
        }

        // fontFamily baru + fallback wajib terdaftar
        $this->assertStringContainsString("'Bitter'", (string) $tailwind);
        $this->assertStringContainsString("'Zilla Slab'", (string) $tailwind);
        $this->assertStringContainsString("'Public Sans'", (string) $tailwind);
        $this->assertStringContainsString("'IBM Plex Sans'", (string) $tailwind);
        $this->assertStringContainsString("'Courier Prime'", (string) $tailwind);
        $this->assertStringContainsString("'IBM Plex Mono'", (string) $tailwind);

        // Badan surat pengaduan wajib memakai kelas mono + tabular-nums
        $letterView = file_get_contents(base_path('resources/views/components/letter.blade.php'));
        $this->assertStringContainsString('data-letter-body="true"', (string) $letterView);
        $this->assertStringContainsString('font-mono tabular-nums', (string) $letterView);
    }

    public function test_h17_favicon_manifest_and_titles_are_present_and_linked(): void
    {
        foreach ([
            'public/favicon.svg',
            'public/favicon-32.png',
            'public/apple-touch-icon.png',
            'public/icon-192.png',
            'public/icon-512.png',
            'public/manifest.webmanifest',
        ] as $asset) {
            $this->assertFileExists(base_path($asset));
        }

        $manifest = json_decode((string) file_get_contents(base_path('public/manifest.webmanifest')), true);
        $this->assertSame('#0C2129', $manifest['theme_color'] ?? null);
        $this->assertNotEmpty($manifest['icons'] ?? []);

        // Guest layout (login) & landing page
        $this->get('/login')
            ->assertOk()
            ->assertSee('<title>Masuk — HAKKU</title>', false)
            ->assertSee('rel="icon" type="image/svg+xml" href="/favicon.svg"', false)
            ->assertSee('href="/favicon-32.png"', false)
            ->assertSee('href="/apple-touch-icon.png"', false)
            ->assertSee('href="/manifest.webmanifest"', false)
            ->assertSee('name="theme-color" content="#0C2129"', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Beranda — HAKKU</title>', false)
            ->assertSee('href="/favicon.svg"', false);

        // App layout (dashboard)
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Ringkasan — HAKKU</title>', false)
            ->assertSee('href="/favicon.svg"', false)
            ->assertSee('href="/manifest.webmanifest"', false)
            ->assertSee('name="theme-color" content="#0C2129"', false);
    }

    public function test_h17_mobile_resource_list_card_and_kpi_triad_render_honestly(): void
    {
        $user = User::factory()->create();

        DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => 'HK-2026-9601',
            'title' => 'Pengembalian dana headphone bluetooth yang sangat panjang untuk uji clamp dua baris',
            'category' => 'refund_ecommerce',
            'rule_pack_slug' => 'refund-ecommerce',
            'status' => 'approval',
            'merchant_name' => 'Toko Audio Nusantara (Fiktif)',
            'claim_amount' => 1250000,
            'currency' => 'IDR',
            'current_stage' => 'merchant',
            'deadline_at' => now('Asia/Jakarta')->subDays(3),
            'summary' => 'Barang rusak saat dibuka.',
        ]);

        // Daftar kasus: kartu mobile memuat judul line-clamp-2, rail mini 7 tahap berlabel "Status berkas", chip tenggat, dan tombol aksi "Setujui"
        $casesRes = $this->actingAs($user)
            ->get(route('cases.index'))
            ->assertOk()
            ->assertSee('data-mobile-case-card="true"', false)
            ->assertSee('line-clamp-2')
            ->assertSee('role="progressbar"', false)
            ->assertSee('Status berkas')
            ->assertSee('3/7')
            ->assertSee('Jalur eskalasi')
            ->assertSee('Lewat 3 hari')
            ->assertSee('(Sudah lewat)')
            ->assertSee('Setujui')
            ->assertSee('Rp1.250.000')
            ->assertSee('density-compact');

        // Pastikan judul di dalam kartu mobile memakai line-clamp-2 (bukan 1 baris truncate)
        $this->assertMatchesRegularExpression(
            '/<h3[^>]*line-clamp-2[^>]*>.*?Pengembalian dana headphone bluetooth/s',
            $casesRes->getContent()
        );

        // Dashboard: KPI triad menampilkan periode pembanding jujur ("belum ada pembanding")
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-kpi-triad="true"', false)
            ->assertSee('belum ada pembanding')
            ->assertSee('data-mobile-case-card="true"', false);
    }
}
