<?php

namespace App\Agents\Tools;

use App\Models\DisputeCase;

class ParseEvidenceTool implements AgentTool
{
    public function name(): string
    {
        return 'parse_evidence';
    }

    public function description(): string
    {
        return 'Mengurai bukti kasus menjadi fakta terstruktur yang dikunci ke ID evidence, label B1..Bn, dan kutipan/region sumber.';
    }

    public function handle(array $args): array
    {
        /** @var DisputeCase $case */
        $case = $args['case'];
        $evidences = $case->evidence()->orderBy('id')->get();

        $evidenceMap = [];
        $facts = [];

        foreach ($evidences->values() as $idx => $evidence) {
            $label = 'B'.($idx + 1);
            $raw = (string) ($evidence->raw_text ?? '');
            $excerpt = mb_substr(trim($raw), 0, 160);
            $region = 'raw_text:0-'.mb_strlen($excerpt);

            $evidenceMap[$label] = [
                'label' => $label,
                'evidence_id' => $evidence->id,
                'kind' => $evidence->kind,
                'title' => $evidence->title,
                'excerpt' => $excerpt,
                'region' => $region,
            ];

            $facts[] = [
                'source_label' => $label,
                'evidence_id' => $evidence->id,
                'kind' => $evidence->kind,
                'title' => $evidence->title,
                'quote' => $excerpt,
                'region' => $region,
            ];
        }

        return [
            'ok' => true,
            'count' => count($evidenceMap),
            'evidence_map' => $evidenceMap,
            'facts' => $facts,
            'provider' => 'internal',
            'summary' => count($evidenceMap).' bukti diurai dan dikunci ke label '.(count($evidenceMap) > 0 ? 'B1..B'.count($evidenceMap) : '(kosong)'),
        ];
    }
}
