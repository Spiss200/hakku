<?php

namespace App\Console\Commands;

use App\Services\AI\LlmManager;
use App\Services\AI\ThinkingGuard;
use Illuminate\Console\Command;
use Throwable;

class HakkuLlmPingCommand extends Command
{
    protected $signature = 'hakku:llm-ping {--provider= : Override provider LLM (ollama|api|fallback)}';

    protected $description = 'Uji konektivitas provider LLM, latensi, eval tokens, dan kebersihan tag <think>';

    public function handle(LlmManager $llm): int
    {
        $providerOption = $this->option('provider');
        $target = is_string($providerOption) && trim($providerOption) !== ''
            ? strtolower(trim($providerOption))
            : $llm->configuredProvider();

        $messages = [
            ['role' => 'system', 'content' => 'Jawab singkat saja.'],
            ['role' => 'user', 'content' => 'balas: OK'],
        ];

        $this->line("Menguji provider: {$target} ...");

        try {
            // Uji langsung driver yang diminta agar kegagalan host mengembalikan exit non-0
            $driver = $llm->driver($target);
            $result = $driver->chat($messages, ['temperature' => 0.0, 'max_tokens' => 32]);
        } catch (Throwable $e) {
            $this->error("GAGAL [{$target}]: {$e->getMessage()}");

            return self::FAILURE;
        }

        $clean = ! $result->hasThinkingLeak() && ! ThinkingGuard::hasLeak($result->content);
        $budgetMs = ((int) config('hakku.latency_budget_seconds', 30)) * 1000;
        $withinBudget = $result->latencyMs <= $budgetMs;

        $this->line("provider      : {$result->provider}");
        $this->line("model         : {$result->model}");
        $this->line("latencyMs     : {$result->latencyMs} ms".($withinBudget ? '' : " (MELEWATI BUDGET {$budgetMs} ms)"));
        $this->line("promptTokens  : {$result->promptTokens}");
        $this->line("evalTokens    : {$result->evalTokens}");
        $this->line('contentClean  : '.($clean ? 'YA (bebas <think>)' : 'TIDAK (ditemukan <think>)'));
        $this->line('thinkingLen   : '.strlen($result->thinking).' chars');
        $this->line('content       : '.mb_substr(str_replace("\n", ' ', $result->content), 0, 120));

        if (! $clean) {
            $this->error('GAGAL: content mengandung bocoran tag <think>.');

            return self::FAILURE;
        }

        if (trim($result->content) === '') {
            $this->error('GAGAL: content kosong.');

            return self::FAILURE;
        }

        $this->info("OK: ping {$result->provider} berhasil.");

        return self::SUCCESS;
    }
}
