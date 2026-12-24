<?php

namespace Tests\Feature;

use App\Models\DisputeCase;
use App\Services\AI\Drivers\ApiDriver;
use App\Services\AI\Drivers\OllamaDriver;
use App\Services\AI\LlmException;
use App\Services\AI\LlmManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LlmProviderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'hakku.llm.ollama.host' => 'http://ollama.test:11434',
            'hakku.llm.ollama.model' => 'qwen3:4b',
            'hakku.llm.ollama.num_ctx' => 2048,
            'hakku.llm.ollama.temperature' => 0.3,
            'hakku.llm.ollama.retry' => 1,
            'hakku.llm.ollama.timeout' => 5,
            'hakku.llm.api.base_url' => '',
            'hakku.llm.api.key' => '',
            'hakku.llm.api.model' => 'gpt-4o-mini',
            'hakku.llm.api.retry' => 1,
            'hakku.llm.api.timeout' => 5,
            'hakku.llm.no_think_suffix' => '/no_think',
            'hakku.llm.think' => false,
        ]);
    }

    public function test_ollama_driver_applies_all_three_thinking_guards(): void
    {
        Http::fake([
            'http://ollama.test:11434/api/chat' => Http::response([
                'model' => 'qwen3:4b',
                'message' => [
                    'role' => 'assistant',
                    'content' => '<think>menimbang pasal</think>OK, siap membantu.',
                    'thinking' => 'internal reasoning',
                ],
                'prompt_eval_count' => 42,
                'eval_count' => 12,
                'total_duration' => 350000000,
            ], 200),
        ]);

        config(['hakku.llm.provider' => 'ollama']);
        $result = app(LlmManager::class)->chat([
            ['role' => 'system', 'content' => 'Asisten HAKKU.'],
            ['role' => 'user', 'content' => 'balas: OK'],
        ]);

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'http://ollama.test:11434/api/chat'
                && $body['stream'] === false
                && $body['think'] === false
                && $body['options']['num_ctx'] === 2048
                && str_ends_with($body['messages'][0]['content'], '/no_think');
        });

        $this->assertSame('ollama', $result->provider);
        $this->assertSame('qwen3:4b', $result->model);
        $this->assertSame('OK, siap membantu.', $result->content);
        $this->assertFalse($result->hasThinkingLeak());
        $this->assertStringContainsString('internal reasoning', $result->thinking);
        $this->assertStringContainsString('menimbang pasal', $result->thinking);
        $this->assertSame(42, $result->promptTokens);
        $this->assertSame(12, $result->evalTokens);
    }

    public function test_swap_provider_via_config_uses_api_driver_with_json_format(): void
    {
        config([
            'hakku.llm.provider' => 'api',
            'hakku.llm.api.base_url' => 'https://api.llm.test/v1',
            'hakku.llm.api.key' => 'sk-dummy-key',
            'hakku.llm.api.model' => 'dummy-model-1',
        ]);

        Http::fake([
            'https://api.llm.test/v1/chat/completions' => Http::response([
                'model' => 'dummy-model-1',
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => '{"status":"ok","category":"refund_ecommerce"}',
                    ],
                    'finish_reason' => 'stop',
                ]],
                'usage' => [
                    'prompt_tokens' => 30,
                    'completion_tokens' => 15,
                ],
            ], 200),
        ]);

        $result = app(LlmManager::class)->chat([
            ['role' => 'system', 'content' => 'Klasifikasikan kasus.'],
            ['role' => 'user', 'content' => 'Refund laptop rusak'],
        ], ['json' => true]);

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.llm.test/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer sk-dummy-key')
                && ($body['response_format']['type'] ?? null) === 'json_object'
                && str_ends_with($body['messages'][0]['content'], '/no_think');
        });

        $this->assertSame('api', $result->provider);
        $this->assertSame(30, $result->promptTokens);
        $this->assertSame(15, $result->evalTokens);
        $this->assertSame(['status' => 'ok', 'category' => 'refund_ecommerce'], $result->decodedJson());
    }

    public function test_ollama_500_retries_then_falls_back_to_fallback_driver_with_valid_content(): void
    {
        config(['hakku.llm.provider' => 'ollama']);

        Http::fake([
            'http://ollama.test:11434/api/chat' => Http::response(['error' => 'internal server error'], 500),
        ]);

        $result = app(LlmManager::class)->chat([
            ['role' => 'user', 'content' => 'Tolong buatkan draf refund e-commerce untuk pesanan rusak.'],
        ]);

        Http::assertSentCount(2); // 1 awal + 1 retry pada 5xx
        $this->assertSame('fallback', $result->provider);
        $this->assertNotEmpty(trim($result->content));
        $this->assertFalse($result->hasThinkingLeak());
        $this->assertTrue($result->raw['fallback_used'] ?? false);
        $this->assertNotEmpty($result->raw['fallback_reasons'] ?? []);
    }

    public function test_ollama_500_falls_back_to_api_before_fallback_when_api_configured(): void
    {
        config([
            'hakku.llm.provider' => 'ollama',
            'hakku.llm.api.base_url' => 'https://api.llm.test/v1',
            'hakku.llm.api.key' => 'sk-dummy-key',
        ]);

        Http::fake([
            'http://ollama.test:11434/api/chat' => Http::response(['error' => 'down'], 500),
            'https://api.llm.test/v1/chat/completions' => Http::response([
                'model' => 'gpt-4o-mini',
                'choices' => [[
                    'message' => ['role' => 'assistant', 'content' => 'OK dari API fallback'],
                ]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
            ], 200),
        ]);

        $result = app(LlmManager::class)->chat([
            ['role' => 'user', 'content' => 'balas: OK'],
        ]);

        $this->assertSame('api', $result->provider);
        $this->assertSame('OK dari API fallback', $result->content);
        $this->assertTrue($result->raw['fallback_used'] ?? false);
    }

    public function test_4xx_error_is_not_retried_on_ollama_or_api_driver(): void
    {
        config([
            'hakku.llm.api.base_url' => 'https://api.llm.test/v1',
            'hakku.llm.api.key' => 'sk-bad',
        ]);

        Http::fake([
            'http://ollama.test:11434/api/chat' => Http::response(['error' => 'bad request'], 400),
            'https://api.llm.test/v1/chat/completions' => Http::response(['error' => 'unauthorized'], 401),
        ]);

        try {
            app(OllamaDriver::class)->chat([
                ['role' => 'user', 'content' => 'halo'],
            ]);
            $this->fail('Seharusnya melempar LlmException pada HTTP 400');
        } catch (LlmException $e) {
            $this->assertSame(400, $e->statusCode);
            $this->assertFalse($e->retryable);
        }

        Http::assertSentCount(1);

        try {
            app(ApiDriver::class)->chat([
                ['role' => 'user', 'content' => 'halo'],
            ]);
            $this->fail('Seharusnya melempar LlmException pada HTTP 401');
        } catch (LlmException $e) {
            $this->assertSame(401, $e->statusCode);
            $this->assertFalse($e->retryable);
        }

        Http::assertSentCount(2);
    }

    public function test_invalid_json_triggers_one_repair_and_falls_back_if_still_invalid(): void
    {
        config(['hakku.llm.provider' => 'ollama']);

        Http::fakeSequence('http://ollama.test:11434/api/chat')
            ->push(['model' => 'qwen3:4b', 'message' => ['content' => 'bukan json sama sekali']], 200)
            ->push(['model' => 'qwen3:4b', 'message' => ['content' => '{"repaired":true,"status":"ok"}']], 200);

        $repaired = app(LlmManager::class)->chat([
            ['role' => 'user', 'content' => 'balas json'],
        ], ['json' => true]);

        $this->assertSame('ollama', $repaired->provider);
        $this->assertSame(['repaired' => true, 'status' => 'ok'], $repaired->decodedJson());
        $this->assertTrue($repaired->raw['json_repaired'] ?? false);

        // Sekarang dua kali tetap invalid -> wajib jatuh ke fallback dengan JSON sah
        Http::fakeSequence('http://ollama.test:11434/api/chat')
            ->push(['model' => 'qwen3:4b', 'message' => ['content' => 'rusak 1']], 200)
            ->push(['model' => 'qwen3:4b', 'message' => ['content' => 'rusak 2']], 200);

        $fallback = app(LlmManager::class)->chat([
            ['role' => 'user', 'content' => 'kasus transaksi QRIS gagal terdebet'],
        ], ['json' => true]);

        $this->assertSame('fallback', $fallback->provider);
        $decoded = $fallback->decodedJson();
        $this->assertIsArray($decoded);
        $this->assertSame('transaksi-gagal-terdebet', $decoded['rule_pack_slug'] ?? null);
    }

    public function test_llm_ping_command_succeeds_for_fallback_and_fails_for_unreachable_ollama(): void
    {
        $this->artisan('hakku:llm-ping', ['--provider' => 'fallback'])
            ->expectsOutputToContain('provider      : fallback')
            ->expectsOutputToContain('contentClean  : YA')
            ->assertExitCode(0);

        Http::fake([
            'http://ollama.test:11434/api/chat' => Http::response(['error' => 'offline'], 503),
        ]);

        $this->artisan('hakku:llm-ping', ['--provider' => 'ollama'])
            ->expectsOutputToContain('GAGAL [ollama]')
            ->assertExitCode(1);
    }

    public function test_fast_forward_command_shifts_deadline_and_escalation_sla(): void
    {
        $this->seed(DatabaseSeeder::class);

        $case = DisputeCase::query()->where('case_number', 'HK-2026-0004')->firstOrFail();
        $oldDeadline = $case->deadline_at->copy();
        $oldEscDue = $case->escalations()->whereNotNull('sla_due_at')->firstOrFail()->sla_due_at->copy();

        $this->artisan('hakku:fast-forward', ['case_number' => 'HK-2026-0004', 'hari' => 5])
            ->expectsOutputToContain('SIMULASI WAKTU AKTIF')
            ->assertExitCode(0);

        $case->refresh();
        $this->assertSame($oldDeadline->subDays(5)->timestamp, $case->deadline_at->timestamp);
        $newEscDue = $case->escalations()->whereNotNull('sla_due_at')->firstOrFail()->sla_due_at;
        $this->assertSame($oldEscDue->subDays(5)->timestamp, $newEscDue->timestamp);
    }
}
