<?php

namespace App\Agents\Tools;

use App\Models\DisputeCase;
use App\Services\AI\LlmManager;
use App\Services\AI\ThinkingGuard;

class DraftComplaintTool implements AgentTool
{
    public function __construct(
        private LlmManager $llm,
    ) {}

    public function name(): string
    {
        return 'draft_complaint';
    }

    public function description(): string
    {
        return 'Menyusun draf surat pengaduan Bahasa Indonesia menggunakan LLM/fallback, merujuk hanya R1.. dari korpus dan bukti B1..';
    }

    public function handle(array $args): array
    {
        /** @var DisputeCase $case */
        $case = $args['case'];
        /** @var array<string, mixed> $rulePack */
        $rulePack = $args['rule_pack'] ?? [];
        /** @var array<string, array<string, mixed>> $evidenceMap */
        $evidenceMap = $args['evidence_map'] ?? [];
        $maskedSummary = (string) ($args['masked_summary'] ?? $case->summary ?? '');

        $allowedRules = array_map(
            static fn (array $r): string => "[{$r['id']}] {$r['ref']}: {$r['text']}",
            $rulePack['rules'] ?? []
        );
        $allowedEvidence = array_map(
            static fn (array $e): string => "[{$e['label']}] {$e['title']} ({$e['kind']})",
            array_values($evidenceMap)
        );

        $slug = (string) ($rulePack['slug'] ?? $case->rule_pack_slug ?? 'refund-ecommerce');
        $merchant = (string) ($case->merchant_name ?: 'Pihak Merchant / Penyelenggara');
        $amountFormatted = 'Rp'.number_format((int) $case->claim_amount, 0, ',', '.');
        $nextVersion = ((int) $case->complaints()->max('version')) + 1;

        $systemPrompt = implode("\n", [
            'Kamu adalah penyusun draf surat pengaduan konsumen HAKKU dalam Bahasa Indonesia.',
            'Balas HANYA objek JSON valid dengan kunci: subject, body, citations (array {rule_id, ref}), evidence_refs (array string label B1..).',
            'Gunakan HANYA rule_id dari daftar aturan yang diberikan dan label bukti dari daftar bukti yang diberikan.',
            'DILARANG mengarang nomor pasal, DILARANG menulis penalaran internal atau tag <think>.',
            '/no_think',
        ]);

        $userPrompt = implode("\n", [
            "Kasus: {$case->case_number} — {$case->title}",
            "Kategori / Rule Pack: {$slug}",
            "Merchant: {$merchant}",
            "Nilai klaim: {$amountFormatted}",
            "Ringkasan (tersamarkan): {$maskedSummary}",
            'Aturan yang boleh dikutip: '.implode(' | ', $allowedRules),
            'Bukti yang boleh dirujuk: '.implode(' | ', $allowedEvidence),
        ]);

        $result = $this->llm->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ], ['json' => true]);

        $decoded = $result->decodedJson() ?? [];

        $subject = trim((string) ($decoded['subject'] ?? "Pengaduan Konsumen {$case->case_number} — {$case->title}"));
        $rawBody = trim((string) ($decoded['body'] ?? $result->content));
        $strippedBody = ThinkingGuard::extractAndStrip($rawBody)['content'];

        // Ekstrak citations dari output LLM/fallback
        $citations = [];
        if (is_array($decoded['citations'] ?? null)) {
            foreach ($decoded['citations'] as $cit) {
                if (is_array($cit) && ! empty($cit['rule_id'])) {
                    $citations[] = [
                        'rule_id' => strtoupper(trim((string) $cit['rule_id'])),
                        'ref' => trim((string) ($cit['ref'] ?? '')),
                    ];
                }
            }
        }

        // Ekstrak referensi bukti dari output; jika belum ada di mode fallback, lampirkan label B1..Bn dari evidence_map
        $evidenceRefs = [];
        if (is_array($decoded['evidence_refs'] ?? null)) {
            foreach ($decoded['evidence_refs'] as $ref) {
                $evidenceRefs[] = strtoupper(trim((string) $ref));
            }
        }
        $evidenceRefs = array_values(array_unique(array_filter($evidenceRefs)));

        if ($evidenceRefs === [] && $evidenceMap !== []) {
            $evidenceRefs = array_keys($evidenceMap);
        }

        if ($evidenceMap !== [] && ! preg_match('/\[B\d+\]/i', $strippedBody)) {
            $evidenceLines = array_map(
                static fn (string $label): string => "[{$label}] ".($evidenceMap[$label]['title'] ?? $label),
                array_filter($evidenceRefs, static fn (string $label): bool => isset($evidenceMap[$label]))
            );
            if ($evidenceLines !== []) {
                $strippedBody .= "\n\nBukti pendukung terlampir: ".implode('; ', $evidenceLines).'.';
            }
        }

        // Tambahkan konteks nomor kasus & nominal bila mode fallback generik
        if ($result->provider === 'fallback' && ! str_contains($strippedBody, $case->case_number)) {
            $strippedBody = "Perihal: {$case->title} ({$case->case_number}, nilai klaim {$amountFormatted})\nKepada: {$merchant}\n\n".$strippedBody;
        }

        $firstStage = $rulePack['escalation_ladder'][0]['channel'] ?? $case->current_stage ?? 'merchant';

        return [
            'ok' => $strippedBody !== '' && ! ThinkingGuard::hasLeak($strippedBody),
            'version' => $nextVersion,
            'recipient_stage' => (string) ($case->current_stage ?: $firstStage),
            'recipient_name' => $merchant,
            'subject' => $subject,
            'body' => $strippedBody,
            'citations' => $citations,
            'evidence_refs' => $evidenceRefs,
            'provider' => $result->provider,
            'model' => $result->model,
            'latency_ms' => $result->latencyMs,
            'thinking_clean' => ! $result->hasThinkingLeak() && ! ThinkingGuard::hasLeak($strippedBody),
            'summary' => "Draf v{$nextVersion} disusun via {$result->provider} (".count($citations).' kutipan aturan, '.count($evidenceRefs).' rujukan bukti)',
        ];
    }
}
