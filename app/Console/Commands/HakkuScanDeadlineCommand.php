<?php

namespace App\Console\Commands;

use App\Jobs\ScanOverdueDeadlinesJob;
use App\Services\Sandbox\OutboxService;
use Illuminate\Console\Command;

class HakkuScanDeadlineCommand extends Command
{
    protected $signature = 'hakku:scan-deadline
        {--queue : Antrekan ScanOverdueDeadlinesJob ke queue database alih-alih menjalankan langsung}';

    protected $description = 'Memindai kasus sent yang lewat SLA (Asia/Jakarta) lalu menyiapkan eskalasi & draf baru tanpa mengirim';

    public function handle(OutboxService $outboxService): int
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');

        if ($this->option('queue')) {
            ScanOverdueDeadlinesJob::dispatch();
            $this->info("ScanOverdueDeadlinesJob telah dimasukkan ke antrean queue (timezone: {$tz}).");

            return self::SUCCESS;
        }

        $summary = $outboxService->scanOverdueDeadlines();

        $this->line("=== Scan Deadline SLA ({$tz}) ===");
        $this->line("Dipindai    : {$summary['scanned']} kasus sent lewat deadline");
        $this->line("Dieskalasi  : {$summary['escalated']} kasus disiapkan");
        $this->line("Dilewati    : {$summary['skipped']} kasus (sudah siap / idempoten)");

        if ($summary['details'] !== []) {
            $rows = array_map(static fn (array $d): array => [
                $d['case_number'],
                $d['created'] ? 'DISIAPKAN' : 'SUDAH ADA',
                strtoupper((string) ($d['next_stage'] ?? '-')),
                $d['draft_version'] ? 'v'.$d['draft_version'] : '-',
                $d['status'],
                $d['sent'] ? 'YA' : 'TIDAK (menunggu approval)',
            ], $summary['details']);

            $this->table(['Kasus', 'Aksi', 'Tahap Berikut', 'Draf', 'Status', 'Terkirim?'], $rows);
        }

        $this->info('OK: pemindaian selesai. Tidak ada surat yang dikirim otomatis (approval manusia tetap wajib).');

        return self::SUCCESS;
    }
}
