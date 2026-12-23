<?php

namespace App\Services\AI;

readonly class LlmResult
{
    /**
     * @param  array<int, array<string, mixed>>  $toolCalls
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $content,
        public string $thinking,
        public array $toolCalls,
        public string $provider,
        public string $model,
        public int $latencyMs,
        public int $promptTokens = 0,
        public int $evalTokens = 0,
        public array $raw = [],
    ) {}

    public function hasThinkingLeak(): bool
    {
        return stripos($this->content, '<think') !== false
            || stripos($this->content, '</think') !== false;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decodedJson(): ?array
    {
        $cleaned = self::stripJsonFence($this->content);
        $decoded = json_decode($cleaned, true);

        return (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
            ? $decoded
            : null;
    }

    public static function stripJsonFence(string $text): string
    {
        $trimmed = trim($text);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $m)) {
            return trim($m[1]);
        }

        return $trimmed;
    }
}
