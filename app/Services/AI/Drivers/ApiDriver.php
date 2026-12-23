<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\LlmException;
use App\Services\AI\LlmProvider;
use App\Services\AI\LlmResult;
use App\Services\AI\ThinkingGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ApiDriver implements LlmProvider
{
    public function name(): string
    {
        return 'api';
    }

    public function supportsTools(): bool
    {
        return true;
    }

    public function isConfigured(): bool
    {
        $baseUrl = trim((string) config('hakku.llm.api.base_url', ''));
        $apiKey = trim((string) config('hakku.llm.api.key', ''));

        return $baseUrl !== '' && $apiKey !== '';
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $opts
     */
    public function chat(array $messages, array $opts = []): LlmResult
    {
        $baseUrl = rtrim(trim((string) config('hakku.llm.api.base_url', '')), '/');
        $apiKey = trim((string) config('hakku.llm.api.key', ''));
        $model = trim((string) config('hakku.llm.api.model', ''));
        $temperature = (float) ($opts['temperature'] ?? config('hakku.llm.api.temperature', 0.3));
        $timeout = (int) config('hakku.llm.api.timeout', config('hakku.timeout', 25));
        $maxRetries = max(0, (int) config('hakku.llm.api.retry', 1));

        if ($baseUrl === '' || $apiKey === '') {
            throw new LlmException(
                'Konfigurasi API LLM belum lengkap (HAKKU_API_BASE_URL / HAKKU_API_KEY kosong).',
                provider: $this->name(),
                retryable: false,
            );
        }

        $guardedMessages = ThinkingGuard::ensureNoThinkSuffix($messages);

        $payload = [
            'model' => $model !== '' ? $model : 'gpt-4o-mini',
            'messages' => $guardedMessages,
            'temperature' => $temperature,
        ];

        if (isset($opts['max_tokens']) && (int) $opts['max_tokens'] > 0) {
            $payload['max_tokens'] = (int) $opts['max_tokens'];
        }
        if (! empty($opts['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }
        if (! empty($opts['tools']) && is_array($opts['tools'])) {
            $payload['tools'] = $opts['tools'];
        }

        $url = "{$baseUrl}/chat/completions";
        $startedAt = hrtime(true);
        $lastException = null;
        $attempts = 0;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            $attempts++;
            try {
                $response = Http::timeout($timeout)
                    ->withToken($apiKey)
                    ->acceptJson()
                    ->asJson()
                    ->post($url, $payload);
            } catch (ConnectionException $e) {
                $lastException = new LlmException(
                    "Koneksi ke API LLM gagal ({$url}): {$e->getMessage()}",
                    provider: $this->name(),
                    retryable: true,
                    previous: $e,
                );
                if ($attempt < $maxRetries) {
                    continue;
                }
                throw $lastException;
            }

            if ($response->successful()) {
                $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
                $data = $response->json();

                if (! is_array($data)) {
                    throw new LlmException(
                        'Respons API LLM bukan JSON yang valid.',
                        provider: $this->name(),
                        statusCode: $response->status(),
                    );
                }

                $message = $data['choices'][0]['message'] ?? [];
                $rawContent = (string) ($message['content'] ?? '');
                $rawThinking = (string) ($message['reasoning_content'] ?? $message['thinking'] ?? '');
                $toolCalls = is_array($message['tool_calls'] ?? null) ? array_values($message['tool_calls']) : [];

                $stripped = ThinkingGuard::extractAndStrip($rawContent, $rawThinking);

                $usage = is_array($data['usage'] ?? null) ? $data['usage'] : [];
                $promptTokens = (int) ($usage['prompt_tokens'] ?? 0);
                $evalTokens = (int) ($usage['completion_tokens'] ?? 0);

                return new LlmResult(
                    content: $stripped['content'],
                    thinking: $stripped['thinking'],
                    toolCalls: $toolCalls,
                    provider: $this->name(),
                    model: (string) ($data['model'] ?? $payload['model']),
                    latencyMs: $latencyMs,
                    promptTokens: $promptTokens,
                    evalTokens: $evalTokens,
                    raw: [
                        'attempts' => $attempts,
                        'finish_reason' => $data['choices'][0]['finish_reason'] ?? null,
                        'usage' => $usage,
                    ],
                );
            }

            $status = $response->status();
            $bodySnippet = mb_substr(trim($response->body()), 0, 240);

            if ($status >= 500) {
                $lastException = new LlmException(
                    "API LLM mengembalikan HTTP {$status}: {$bodySnippet}",
                    provider: $this->name(),
                    statusCode: $status,
                    retryable: true,
                );
                if ($attempt < $maxRetries) {
                    continue;
                }
                throw $lastException;
            }

            throw new LlmException(
                "API LLM menolak permintaan (HTTP {$status}): {$bodySnippet}",
                provider: $this->name(),
                statusCode: $status,
                retryable: false,
            );
        }

        throw $lastException ?? new LlmException('Gagal memanggil API LLM.', provider: $this->name());
    }
}
