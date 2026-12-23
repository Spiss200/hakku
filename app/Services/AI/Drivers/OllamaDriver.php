<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\LlmException;
use App\Services\AI\LlmProvider;
use App\Services\AI\LlmResult;
use App\Services\AI\ThinkingGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OllamaDriver implements LlmProvider
{
    public function name(): string
    {
        return 'ollama';
    }

    public function supportsTools(): bool
    {
        return true;
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $opts
     */
    public function chat(array $messages, array $opts = []): LlmResult
    {
        $host = rtrim((string) config('hakku.llm.ollama.host', 'http://127.0.0.1:11434'), '/');
        $model = (string) config('hakku.llm.ollama.model', 'qwen3:4b');
        $numCtx = (int) ($opts['num_ctx'] ?? config('hakku.llm.ollama.num_ctx', 2048));
        $temperature = (float) ($opts['temperature'] ?? config('hakku.llm.ollama.temperature', 0.3));
        $timeout = (int) config('hakku.llm.ollama.timeout', config('hakku.timeout', 25));
        $maxRetries = max(0, (int) config('hakku.llm.ollama.retry', 1));
        $think = (bool) config('hakku.llm.think', false) && (bool) config('hakku.llm.ollama.think', false);

        // Penjaga #2: setiap pesan system wajib diakhiri /no_think
        $guardedMessages = $this->prepareMessages($messages);

        $options = [
            'num_ctx' => $numCtx,
            'temperature' => $temperature,
        ];
        if (isset($opts['max_tokens']) && (int) $opts['max_tokens'] > 0) {
            $options['num_predict'] = (int) $opts['max_tokens'];
        }

        $payload = [
            'model' => $model,
            'stream' => false,
            'think' => $think, // Penjaga #1: think=false
            'options' => $options,
            'messages' => $guardedMessages,
        ];

        if (! empty($opts['json'])) {
            $payload['format'] = 'json';
        }
        if (! empty($opts['tools']) && is_array($opts['tools'])) {
            $payload['tools'] = $opts['tools'];
        }

        $url = "{$host}/api/chat";
        $startedAt = hrtime(true);
        $lastException = null;
        $attempts = 0;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            $attempts++;
            try {
                $response = Http::timeout($timeout)
                    ->acceptJson()
                    ->asJson()
                    ->post($url, $payload);
            } catch (ConnectionException $e) {
                $lastException = new LlmException(
                    "Koneksi ke Ollama gagal ({$url}): {$e->getMessage()}",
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
                        'Respons Ollama bukan JSON yang valid.',
                        provider: $this->name(),
                        statusCode: $response->status(),
                    );
                }

                $message = $data['message'] ?? [];
                $rawContent = (string) ($message['content'] ?? '');
                $rawThinking = (string) ($message['thinking'] ?? '');
                $toolCalls = is_array($message['tool_calls'] ?? null) ? array_values($message['tool_calls']) : [];

                // Penjaga #3: strip <think>...</think> dari content; simpan pikiran terpisah
                $stripped = ThinkingGuard::extractAndStrip($rawContent, $rawThinking);

                $promptTokens = (int) ($data['prompt_eval_count'] ?? 0);
                $evalTokens = (int) ($data['eval_count'] ?? 0);

                return new LlmResult(
                    content: $stripped['content'],
                    thinking: $stripped['thinking'],
                    toolCalls: $toolCalls,
                    provider: $this->name(),
                    model: (string) ($data['model'] ?? $model),
                    latencyMs: $latencyMs,
                    promptTokens: $promptTokens,
                    evalTokens: $evalTokens,
                    raw: [
                        'attempts' => $attempts,
                        'total_duration' => $data['total_duration'] ?? null,
                        'done_reason' => $data['done_reason'] ?? null,
                    ],
                );
            }

            $status = $response->status();
            $bodySnippet = mb_substr(trim($response->body()), 0, 240);

            // Hanya retry pada 5xx; 4xx langsung gagal tanpa retry
            if ($status >= 500) {
                $lastException = new LlmException(
                    "Ollama mengembalikan HTTP {$status}: {$bodySnippet}",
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
                "Ollama menolak permintaan (HTTP {$status}): {$bodySnippet}",
                provider: $this->name(),
                statusCode: $status,
                retryable: false,
            );
        }

        throw $lastException ?? new LlmException('Gagal memanggil Ollama.', provider: $this->name());
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @return array<int, array<string, mixed>>
     */
    private function prepareMessages(array $messages): array
    {
        $hasSystem = false;
        foreach ($messages as $message) {
            if (($message['role'] ?? null) === 'system') {
                $hasSystem = true;
                break;
            }
        }

        if (! $hasSystem) {
            array_unshift($messages, [
                'role' => 'system',
                'content' => 'Jawab ringkas, faktual, dan dalam Bahasa Indonesia.',
            ]);
        }

        return ThinkingGuard::ensureNoThinkSuffix($messages);
    }
}
