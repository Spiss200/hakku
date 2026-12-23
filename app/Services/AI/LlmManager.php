<?php

namespace App\Services\AI;

use App\Services\AI\Drivers\ApiDriver;
use App\Services\AI\Drivers\FallbackDriver;
use App\Services\AI\Drivers\OllamaDriver;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class LlmManager implements LlmProvider
{
    private ?LlmProvider $overrideDriver = null;

    public function __construct(
        private OllamaDriver $ollamaDriver,
        private ApiDriver $apiDriver,
        private FallbackDriver $fallbackDriver,
    ) {}

    public function name(): string
    {
        if ($this->overrideDriver !== null) {
            return $this->overrideDriver->name();
        }

        return $this->configuredProvider();
    }

    public function supportsTools(): bool
    {
        return $this->driver()->supportsTools();
    }

    public function configuredProvider(): string
    {
        $configured = (string) config('hakku.llm.provider', config('hakku.provider', 'fallback'));

        return strtolower(trim($configured)) ?: 'fallback';
    }

    /**
     * Override driver saat runtime (berguna untuk pengujian).
     */
    public function useDriver(?LlmProvider $driver): static
    {
        $this->overrideDriver = $driver;

        return $this;
    }

    /**
     * Ambil satu driver spesifik tanpa rantai fallback (mis. untuk hakku:llm-ping).
     */
    public function driver(?string $name = null): LlmProvider
    {
        if ($name === null && $this->overrideDriver !== null) {
            return $this->overrideDriver;
        }

        $target = strtolower(trim($name ?? $this->configuredProvider()));

        return match ($target) {
            'ollama' => $this->ollamaDriver,
            'api' => $this->apiDriver,
            'fallback' => $this->fallbackDriver,
            default => throw new InvalidArgumentException("Provider LLM tidak dikenal: '{$target}'. Pilihan: ollama, api, fallback."),
        };
    }

    /**
     * Panggil LLM dengan rantai fallback, penjaga thinking, validasi/perbaikan JSON, dan cek anggaran latensi.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $opts
     */
    public function chat(array $messages, array $opts = [], ?string $provider = null): LlmResult
    {
        $guardedMessages = ThinkingGuard::ensureNoThinkSuffix($messages);
        $startedAt = hrtime(true);
        $fallbackReasons = [];

        if ($provider === null && $this->overrideDriver !== null) {
            $chain = [$this->overrideDriver];
        } else {
            $primaryName = strtolower(trim($provider ?? $this->configuredProvider()));
            $chain = $this->buildFallbackChain($primaryName);
        }

        $primaryLabel = $chain[0]->name();

        foreach ($chain as $driver) {
            try {
                $result = $driver->chat($guardedMessages, $opts);
                $result = $this->enforceThinkingClean($result);

                if (! empty($opts['json'])) {
                    $result = $this->ensureValidJson($driver, $guardedMessages, $opts, $result, $fallbackReasons);
                    if ($result === null) {
                        continue;
                    }
                }

                $totalLatencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
                $result = $this->finalizeResult(
                    $result,
                    $primaryLabel,
                    $fallbackReasons,
                    $totalLatencyMs
                );
                $this->checkLatencyBudget($result);

                return $result;
            } catch (Throwable $e) {
                $reason = "{$driver->name()}: {$e->getMessage()}";
                $fallbackReasons[] = $reason;
                Log::warning('HAKKU LLM provider gagal, lanjut ke fallback berikutnya.', [
                    'provider' => $driver->name(),
                    'reason' => $e->getMessage(),
                ]);
            }
        }

        // Pengaman terakhir: selalu jatuhkan ke FallbackDriver
        $result = $this->fallbackDriver->chat($guardedMessages, $opts);
        $result = $this->enforceThinkingClean($result);
        $totalLatencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $result = $this->finalizeResult($result, $primaryLabel, $fallbackReasons, $totalLatencyMs);
        $this->checkLatencyBudget($result);

        return $result;
    }

    /**
     * @return array<int, LlmProvider>
     */
    private function buildFallbackChain(string $primaryName): array
    {
        $chain = [];
        $chain[] = $this->driver($primaryName);

        if ($primaryName === 'ollama' && $this->apiDriver->isConfigured()) {
            $chain[] = $this->apiDriver;
        }

        if ($primaryName !== 'fallback') {
            $chain[] = $this->fallbackDriver;
        }

        return $chain;
    }

    private function enforceThinkingClean(LlmResult $result): LlmResult
    {
        $stripped = ThinkingGuard::extractAndStrip($result->content, $result->thinking);
        if ($stripped['content'] === $result->content && $stripped['thinking'] === $result->thinking) {
            return $result;
        }

        return new LlmResult(
            content: $stripped['content'],
            thinking: $stripped['thinking'],
            toolCalls: $result->toolCalls,
            provider: $result->provider,
            model: $result->model,
            latencyMs: $result->latencyMs,
            promptTokens: $result->promptTokens,
            evalTokens: $result->evalTokens,
            raw: $result->raw,
        );
    }

    /**
     * Validasi JSON saat opts.json=true; jika gagal, lakukan 1x perbaikan ke driver yang sama.
     * Kembalikan null agar loop lanjut ke driver fallback berikutnya bila tetap gagal.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $opts
     * @param  array<int, string>  $fallbackReasons
     */
    private function ensureValidJson(
        LlmProvider $driver,
        array $messages,
        array $opts,
        LlmResult $result,
        array &$fallbackReasons,
    ): ?LlmResult {
        if ($result->decodedJson() !== null) {
            $cleanJson = LlmResult::stripJsonFence($result->content);
            if ($cleanJson !== $result->content) {
                return new LlmResult(
                    content: $cleanJson,
                    thinking: $result->thinking,
                    toolCalls: $result->toolCalls,
                    provider: $result->provider,
                    model: $result->model,
                    latencyMs: $result->latencyMs,
                    promptTokens: $result->promptTokens,
                    evalTokens: $result->evalTokens,
                    raw: $result->raw,
                );
            }

            return $result;
        }

        // Driver fallback tidak perlu perbaikan; bila rusak anggap gagal
        if ($driver->name() === 'fallback') {
            $fallbackReasons[] = 'fallback: output JSON tidak valid';

            return null;
        }

        Log::warning('HAKKU LLM mengembalikan JSON tidak valid, mencoba 1x perbaikan.', [
            'provider' => $driver->name(),
        ]);

        $repairMessages = array_merge($messages, [
            ['role' => 'assistant', 'content' => $result->content],
            [
                'role' => 'user',
                'content' => 'Respons sebelumnya bukan JSON valid. Balas HANYA objek JSON valid tanpa teks tambahan atau markdown.',
            ],
        ]);

        try {
            $repaired = $this->enforceThinkingClean($driver->chat($repairMessages, $opts));
            if ($repaired->decodedJson() !== null) {
                $raw = $repaired->raw;
                $raw['json_repaired'] = true;

                return new LlmResult(
                    content: LlmResult::stripJsonFence($repaired->content),
                    thinking: trim($result->thinking."\n\n".$repaired->thinking),
                    toolCalls: $repaired->toolCalls,
                    provider: $repaired->provider,
                    model: $repaired->model,
                    latencyMs: $result->latencyMs + $repaired->latencyMs,
                    promptTokens: $result->promptTokens + $repaired->promptTokens,
                    evalTokens: $result->evalTokens + $repaired->evalTokens,
                    raw: $raw,
                );
            }
        } catch (Throwable $e) {
            $fallbackReasons[] = "{$driver->name()} (perbaikan JSON): {$e->getMessage()}";

            return null;
        }

        $fallbackReasons[] = "{$driver->name()}: output JSON tetap tidak valid setelah 1x perbaikan";
        Log::warning('HAKKU LLM JSON tetap tidak valid setelah 1x perbaikan, jatuh ke fallback.', [
            'provider' => $driver->name(),
        ]);

        return null;
    }

    /**
     * @param  array<int, string>  $fallbackReasons
     */
    private function finalizeResult(
        LlmResult $result,
        string $primaryProvider,
        array $fallbackReasons,
        int $totalLatencyMs,
    ): LlmResult {
        $raw = $result->raw;
        $raw['primary_provider'] = $primaryProvider;
        $raw['fallback_used'] = $result->provider !== $primaryProvider || count($fallbackReasons) > 0;
        if ($fallbackReasons !== []) {
            $raw['fallback_reasons'] = $fallbackReasons;
        }

        return new LlmResult(
            content: $result->content,
            thinking: $result->thinking,
            toolCalls: $result->toolCalls,
            provider: $result->provider,
            model: $result->model,
            latencyMs: max($result->latencyMs, $totalLatencyMs),
            promptTokens: $result->promptTokens,
            evalTokens: $result->evalTokens,
            raw: $raw,
        );
    }

    private function checkLatencyBudget(LlmResult $result): void
    {
        $budgetSeconds = (int) config('hakku.latency_budget_seconds', 30);
        $budgetMs = $budgetSeconds * 1000;

        if ($budgetSeconds > 0 && $result->latencyMs > $budgetMs) {
            Log::warning('HAKKU LLM melewati anggaran latensi.', [
                'provider' => $result->provider,
                'model' => $result->model,
                'latency_ms' => $result->latencyMs,
                'budget_ms' => $budgetMs,
            ]);
        }
    }
}
