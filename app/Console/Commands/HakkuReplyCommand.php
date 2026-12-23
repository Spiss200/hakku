<?php

namespace App\Console\Commands;

use App\Exceptions\InvalidTransitionException;
use App\Models\DisputeCase;
use App\Services\Sandbox\OutboxService;
use Illuminate\Console\Command;

class HakkuReplyCommand extends Command
{
    protected $signature = 'hakku:reply
        {case_number : Nomor kasus, mis. HK-2026-0002}
        {outcome : Hasil balasan simulasi: ok (dana kembali) atau no (ditolak)}
        {--note= : Catatan balasan simulasi (opsional)}';

    protected $description = 'SIMULASI BALASAN SANDBOX: menirukan balasan penerima (dana kembali / ditolak) untuk demo';

    public function handle(OutboxService $outboxService): int
    {
        $caseNumber = trim((string) $this->argument('case_number'));
        $outcome = strtolower(trim((string) $this->argument('outcome')));
        $note = $this->option('note');

        if (! in_array($outcome, ['ok', 'no'], true)) {
            $this->error("Argumen hasil harus 'ok' (dana kembali) atau 'no' (ditolak).");

            return self::FAILURE;
        }

        $case = DisputeCase::query()->where('case_number', $caseNumber)->first();
        if (! $case) {
            $this->error("Kasus '{$caseNumber}' tidak ditemukan.");

            return self::FAILURE;
        }

        try {
            $result = $outboxService->simulateReply($case, $outcome, is_string($note) ? $note : null);
        } catch (InvalidTransitionException $e) {
            $this->error("DITOLAK (422): {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->warn('SIMULASI SANDBOX — bukan balasan nyata dari penerima.');
        $this->line("Kasus        : {$case->case_number}");
        $this->line("Balasan      : ".($result['outcome'] === 'refunded' ? 'Dana Kembali (ok)' : 'Ditolak (no)'));
        $this->line("Status akhir : {$result['status']}");

        if ($result['recovered_amount'] !== null) {
            $this->line('Dana pulih   : Rp'.number_format((int) $result['recovered_amount'], 0, ',', '.'));
        }
        if ($result['next_stage']) {
            $this->line('Tahap berikut: '.strtoupper($result['next_stage']));
        }
        if ($result['draft']) {
            $this->line("Draf baru    : v{$result['draft']->version} (BELUM dikirim — butuh approval manusia)");
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
