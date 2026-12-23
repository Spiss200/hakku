<?php

namespace App\Services\AI;

class ThinkingGuard
{
    public static function suffix(): string
    {
        $configured = (string) config('hakku.llm.no_think_suffix', '/no_think');

        return trim($configured) !== '' ? trim($configured) : '/no_think';
    }

    /**
     * Penjaga #2: Pastikan setiap pesan dengan role=system diakhiri suffix /no_think.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @return array<int, array<string, mixed>>
     */
    public static function ensureNoThinkSuffix(array $messages, ?string $suffix = null): array
    {
        $tag = trim($suffix ?? self::suffix());

        return array_map(static function (array $message) use ($tag): array {
            if (($message['role'] ?? null) !== 'system') {
                return $message;
            }

            $content = rtrim((string) ($message['content'] ?? ''));
            if ($tag !== '' && ! str_ends_with($content, $tag)) {
                $content = $content === '' ? $tag : "{$content} {$tag}";
            }

            $message['content'] = $content;

            return $message;
        }, $messages);
    }

    /**
     * Penjaga #3: Ekstrak dan bersihkan seluruh blok <think>...</think> dari content.
     * Pikiran disimpan di field thinking, TIDAK boleh bocor ke content.
     *
     * @return array{content: string, thinking: string}
     */
    public static function extractAndStrip(string $content, string $existingThinking = ''): array
    {
        $thoughts = [];
        if (trim($existingThinking) !== '') {
            $thoughts[] = trim($existingThinking);
        }

        // Tangkap semua blok <think>...</think> lengkap (multi-baris, case-insensitive)
        $cleaned = preg_replace_callback(
            '/<think\b[^>]*>(.*?)<\/think\s*>/is',
            static function (array $matches) use (&$thoughts): string {
                $thought = trim($matches[1]);
                if ($thought !== '') {
                    $thoughts[] = $thought;
                }

                return '';
            },
            $content
        ) ?? $content;

        // Tangkap kasus nyata qwen3: penalaran diikuti </think> penutup TANPA pembuka <think>.
        // Ambil substring setelah </think> TERAKHIR sebagai content; sisanya ke field thinking.
        if (preg_match_all('/<\/think\s*>/i', $cleaned, $closeMatches, PREG_OFFSET_CAPTURE) > 0) {
            $last = end($closeMatches[0]);
            $lastTag = $last[0];
            $lastOffset = $last[1];

            $orphanThought = substr($cleaned, 0, $lastOffset);
            $orphanThought = preg_replace('/<\/?think\b[^>]*>/i', '', $orphanThought) ?? $orphanThought;
            $orphanThought = trim($orphanThought);
            if ($orphanThought !== '') {
                $thoughts[] = $orphanThought;
            }

            $cleaned = substr($cleaned, $lastOffset + strlen($lastTag));
        }

        // Tangkap blok <think> yang tidak tertutup agar tidak bocor ke content
        $cleaned = preg_replace_callback(
            '/<think\b[^>]*>(.*)$/is',
            static function (array $matches) use (&$thoughts): string {
                $thought = trim($matches[1]);
                if ($thought !== '') {
                    $thoughts[] = $thought;
                }

                return '';
            },
            $cleaned
        ) ?? $cleaned;

        // Hapus sisa tag penutup liar bila ada
        $cleaned = preg_replace('/<\/?think\b[^>]*>/i', '', $cleaned) ?? $cleaned;

        // Rapikan spasi berlebih setelah pembersihan tag
        $cleaned = preg_replace("/\n{3,}/", "\n\n", trim($cleaned)) ?? trim($cleaned);

        return [
            'content' => $cleaned,
            'thinking' => implode("\n\n", $thoughts),
        ];
    }

    public static function hasLeak(string $content): bool
    {
        return stripos($content, '<think') !== false
            || stripos($content, '</think') !== false;
    }
}
