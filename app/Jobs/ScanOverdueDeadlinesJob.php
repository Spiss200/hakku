<?php

namespace App\Jobs;

use App\Services\Sandbox\OutboxService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ScanOverdueDeadlinesJob implements ShouldQueue
{
    use Queueable;

    /** @var array<string, mixed>|null */
    public ?array $lastSummary = null;

    public function handle(OutboxService $outboxService): void
    {
        $summary = $outboxService->scanOverdueDeadlines();
        $this->lastSummary = $summary;

        Log::info('HAKKU ScanOverdueDeadlinesJob selesai.', [
            'timezone' => config('app.timezone', 'Asia/Jakarta'),
            'scanned' => $summary['scanned'],
            'escalated' => $summary['escalated'],
            'skipped' => $summary['skipped'],
        ]);
    }
}
