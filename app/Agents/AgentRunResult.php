<?php

namespace App\Agents;

use App\Models\Complaint;
use App\Models\DisputeCase;

readonly class AgentRunResult
{
    /**
     * @param  array<int, array<string, mixed>>  $toolLog
     * @param  array<int, string>  $missingProofs
     */
    public function __construct(
        public DisputeCase $case,
        public string $status,
        public array $toolLog,
        public int $stepsExecuted,
        public int $totalMs,
        public bool $exceededBudget,
        public bool $stoppedByMaxSteps = false,
        public string $stopReason = '',
        public ?Complaint $complaint = null,
        public array $missingProofs = [],
        public int $citationCount = 0,
        public string $provider = 'fallback',
    ) {}
}
