<?php

namespace App\Agents\Tools;

use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Services\Verification\VerifierService;

class VerifyCitationsTool implements AgentTool
{
    public function __construct(
        private VerifierService $verifier,
    ) {}

    public function name(): string
    {
        return 'verify_citations';
    }

    public function description(): string
    {
        return 'Mendelegasikan verifikasi penuh (kutipan korpus, bukti, sumber klaim, masking, thinking) ke VerifierService independen.';
    }

    public function handle(array $args): array
    {
        $complaint = $args['complaint'] ?? null;
        $case = $args['case'] ?? null;
        $evidenceRefs = is_array($args['evidence_refs'] ?? null) ? $args['evidence_refs'] : [];

        if (! $complaint instanceof Complaint) {
            $candidate = new Complaint([
                'dispute_case_id' => $case instanceof DisputeCase ? $case->id : null,
                'user_id' => $case instanceof DisputeCase ? $case->user_id : null,
                'version' => (int) ($args['version'] ?? 1),
                'subject' => (string) ($args['subject'] ?? ''),
                'body' => (string) ($args['body'] ?? ''),
                'citations' => is_array($args['citations'] ?? null) ? $args['citations'] : [],
            ]);
            if ($case instanceof DisputeCase) {
                $candidate->setRelation('disputeCase', $case);
            }
            $verdict = $this->verifier->verify($candidate, persist: false, extraEvidenceRefs: $evidenceRefs);
        } else {
            $verdict = $this->verifier->verify($complaint, persist: true, extraEvidenceRefs: $evidenceRefs);
        }

        $errors = array_map(
            static fn (array $issue): string => "[{$issue['code']}] {$issue['message']}",
            $verdict->blockers()
        );

        return [
            'ok' => $verdict->passes,
            'valid' => $verdict->passes,
            'verdict' => $verdict->toArray(),
            'checked_rules' => $verdict->citations_checked,
            'checked_evidence' => $verdict->evidence_refs_checked,
            'issues' => $verdict->issues,
            'has_missing_proofs' => $verdict->hasBlockerCode('required_proofs'),
            'errors' => $errors,
            'provider' => 'internal',
            'summary' => $verdict->passes
                ? 'Verifier LOLOS ('.count($verdict->citations_checked).' aturan, '.count($verdict->evidence_refs_checked).' bukti)'
                : 'Verifier MENOLAK: '.implode(' ', $errors),
        ];
    }
}
