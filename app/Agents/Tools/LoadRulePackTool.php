<?php

namespace App\Agents\Tools;

use App\Services\RulePackService;

class LoadRulePackTool implements AgentTool
{
    public function __construct(
        private RulePackService $rulePackService,
    ) {}

    public function name(): string
    {
        return 'load_rule_pack';
    }

    public function description(): string
    {
        return 'Memuat korpus aturan resmi langsung dari RulePackService tanpa mengarang aturan.';
    }

    public function handle(array $args): array
    {
        $slug = (string) ($args['rule_pack_slug'] ?? '');
        $pack = $this->rulePackService->find($slug);

        if ($pack === null) {
            return [
                'ok' => false,
                'rule_pack' => null,
                'rule_count' => 0,
                'provider' => 'internal',
                'error' => "Rule pack '{$slug}' tidak ditemukan di korpus.",
                'summary' => "Gagal: rule pack '{$slug}' tidak ada di korpus",
            ];
        }

        $ruleCount = count($pack['rules'] ?? []);
        $firstStage = $pack['escalation_ladder'][0] ?? ['channel' => 'merchant', 'sla_days' => 7];

        return [
            'ok' => true,
            'rule_pack' => $pack,
            'rule_count' => $ruleCount,
            'required_proofs' => array_values($pack['required_proofs'] ?? []),
            'provider' => 'internal',
            'summary' => "Memuat {$pack['slug']} ({$ruleCount} aturan, SLA tahap awal {$firstStage['sla_days']} hari)",
        ];
    }
}
