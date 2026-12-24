<?php

namespace App\Services\Verification;

readonly class Verdict
{
    /**
     * @param  array<int, array{code: string, severity: string, message: string, lokasi: string}>  $issues
     * @param  array<int, array{rule_id: string, valid: bool, ref: string|null}>  $citations_checked
     * @param  array<int, array{label: string, valid: bool, evidence_id: int|null}>  $evidence_refs_checked
     */
    public function __construct(
        public bool $passes,
        public array $issues,
        public array $citations_checked,
        public array $evidence_refs_checked,
        public string $checked_at,
        public ?int $complaint_id,
        public int $version,
        public string $content_hash = '',
    ) {}

    /**
     * @return array<int, array{code: string, severity: string, message: string, lokasi: string}>
     */
    public function blockers(): array
    {
        return array_values(array_filter(
            $this->issues,
            static fn (array $issue): bool => ($issue['severity'] ?? '') === 'blocker'
        ));
    }

    /**
     * @return array<int, array{code: string, severity: string, message: string, lokasi: string}>
     */
    public function warnings(): array
    {
        return array_values(array_filter(
            $this->issues,
            static fn (array $issue): bool => ($issue['severity'] ?? '') === 'warning'
        ));
    }

    public function hasBlockerCode(string $code): bool
    {
        foreach ($this->blockers() as $issue) {
            if (($issue['code'] ?? '') === $code) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'passes' => $this->passes,
            'valid' => $this->passes,
            'issues' => $this->issues,
            'citations_checked' => $this->citations_checked,
            'evidence_refs_checked' => $this->evidence_refs_checked,
            'checked_at' => $this->checked_at,
            'complaint_id' => $this->complaint_id,
            'version' => $this->version,
            'content_hash' => $this->content_hash,
        ];
    }
}
