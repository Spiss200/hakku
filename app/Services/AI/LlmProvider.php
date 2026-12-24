<?php

namespace App\Services\AI;

interface LlmProvider
{
    /**
     * Kirim pesan ke LLM dan kembalikan hasil terstruktur.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $opts  Mendukung: json (bool), num_ctx, temperature, tools, max_tokens
     */
    public function chat(array $messages, array $opts = []): LlmResult;

    public function name(): string;

    public function supportsTools(): bool;
}
