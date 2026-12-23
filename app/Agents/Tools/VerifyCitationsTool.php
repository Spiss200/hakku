<?php

namespace App\Agents\Tools;

use App\Services\AI\ThinkingGuard;
use App\Services\RulePackService;

class VerifyCitationsTool implements AgentTool
{
    public function __construct(
        private RulePackService $rulePackService,
    ) {}

    public function name(): string
    {
        return 'verify_citations';
    }

    public function description(): string
    {
        return 'Memvalidasi bahwa setiap kutipan R.. ada di korpus RulePackService dan setiap rujukan bukti B.. ada di peta bukti kasus.';
    }

    public function handle(array $args): array
    {
        $slug = (string) ($args['rule_pack_slug'] ?? '');
        $body = (string) ($args['body'] ?? '');
        /** @var array<int, array<string, mixed>> $citations */
        $citations = is_array($args['citations'] ?? null) ? $args['citations'] : [];
        /** @var array<int, string> $evidenceRefs */
        $evidenceRefs = is_array($args['evidence_refs'] ?? null) ? $args['evidence_refs'] : [];
        /** @var array<string, array<string, mixed>> $evidenceMap */
        $evidenceMap = is_array($args['evidence_map'] ?? null) ? $args['evidence_map'] : [];

        $errors = [];
        $checkedRules = [];
        $checkedEvidence = [];

        if (ThinkingGuard::hasLeak($body)) {
            $errors[] = 'Draf masih mengandung tag <think> / penalaran internal.';
        }

        // Kumpulkan semua rule_id dari daftar citations terstruktur + marker [R..] di isi draf
        $ruleIds = [];
        foreach ($citations as $cit) {
            if (is_array($cit) && ! empty($cit['rule_id'])) {
                $ruleIds[] = strtoupper(trim((string) $cit['rule_id']));
            }
        }
        if (preg_match_all('/\[(R\d+)\]/i', $body, $matches)) {
            foreach ($matches[1] as $match) {
                $ruleIds[] = strtoupper($match);
            }
        }
        $ruleIds = array_values(array_unique($ruleIds));

        if ($ruleIds === []) {
            $errors[] = 'Draf tidak mencantumkan satu pun kutipan aturan korpus.';
        }

        foreach ($ruleIds as $ruleId) {
            $exists = $this->rulePackService->hasCitation($slug, $ruleId);
            $checkedRules[] = ['rule_id' => $ruleId, 'valid' => $exists];
            if (! $exists) {
                $errors[] = "Kutipan aturan palsu / tidak ada di korpus '{$slug}': {$ruleId}.";
            }
        }

        // Kumpulkan semua label bukti dari evidence_refs + marker [B..] di isi draf
        $labels = array_map(static fn ($r): string => strtoupper(trim((string) $r)), $evidenceRefs);
        if (preg_match_all('/\[(B\d+)\]/i', $body, $evMatches)) {
            foreach ($evMatches[1] as $match) {
                $labels[] = strtoupper($match);
            }
        }
        $labels = array_values(array_unique(array_filter($labels)));

        if ($labels === []) {
            $errors[] = 'Draf tidak merujuk satu pun bukti kasus (B1..).';
        }

        foreach ($labels as $label) {
            $exists = isset($evidenceMap[$label]);
            $checkedEvidence[] = ['label' => $label, 'valid' => $exists];
            if (! $exists) {
                $errors[] = "Rujukan bukti tidak ditemukan pada kasus: {$label}.";
            }
        }

        $valid = $errors === [];

        return [
            'ok' => $valid,
            'valid' => $valid,
            'checked_rules' => $checkedRules,
            'checked_evidence' => $checkedEvidence,
            'errors' => $errors,
            'provider' => 'internal',
            'summary' => $valid
                ? 'Validasi lulus ('.count($checkedRules).' aturan korpus, '.count($checkedEvidence).' bukti)'
                : 'Draf ditolak: '.implode(' ', $errors),
        ];
    }
}
