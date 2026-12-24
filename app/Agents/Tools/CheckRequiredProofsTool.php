<?php

namespace App\Agents\Tools;

use App\Models\DisputeCase;
use App\Services\RulePackService;

class CheckRequiredProofsTool implements AgentTool
{
    public function __construct(
        private RulePackService $rulePackService,
    ) {}

    public function name(): string
    {
        return 'check_required_proofs';
    }

    public function description(): string
    {
        return 'Memeriksa kelengkapan jenis bukti wajib terhadap korpus aturan; jika kurang, kasus berhenti di need_evidence.';
    }

    public function handle(array $args): array
    {
        /** @var DisputeCase $case */
        $case = $args['case'];
        $slug = (string) ($args['rule_pack_slug'] ?? $case->rule_pack_slug ?? '');

        $required = $this->rulePackService->requiredProofs($slug);
        $present = $case->evidence()
            ->pluck('kind')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $missing = array_values(array_diff($required, $present));
        $complete = $missing === [];

        return [
            'ok' => $complete,
            'complete' => $complete,
            'required' => $required,
            'present' => $present,
            'missing' => $missing,
            'provider' => 'internal',
            'summary' => $complete
                ? 'Bukti lengkap ('.implode(', ', $required).')'
                : 'Bukti kurang: '.implode(', ', $missing),
        ];
    }
}
