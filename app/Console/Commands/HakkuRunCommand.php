<?php

namespace App\Console\Commands;

use App\Agents\HakKuAgent;
use App\Models\DisputeCase;
use Illuminate\Console\Command;

class HakkuRunCommand extends Command
{
    protected $signature = 'hakku:run
        {case_number : Nomor kasus, mis. HK-2026-0001}
        {--fresh : Reset log langkah sebelumnya sebelum menjalankan ulang}';

    protected $description = 'Menjalankan siklus HakKuAgent (plan -> tool -> observe) untuk satu kasus konsumen';

    public function handle(HakKuAgent $agent): int
    {
        $caseNumber = trim((string) $this->argument('case_number'));
        $fresh = (bool) $this->option('fresh');

        $case = DisputeCase::query()->where('case_number', $caseNumber)->first();
        if (! $case) {
            $this->error("Kasus '{$caseNumber}' tidak ditemukan.");

            return self::FAILURE;
        }

        $result = $agent->run($case, $fresh);

        $rows = array_map(static fn (array $entry): array => [
            $entry['step'],
            $entry['tool'],
            $entry['ms'].' ms',
            $entry['ok'] ? 'OK' : 'BLOK/GAGAL',
            $entry['provider'],
            $entry['hasil_ringkas'],
        ], $result->toolLog);

        $this->line("=== HakKuAgent: {$result->case->case_number} ===");
        $this->table(['Step', 'Tool', 'Durasi', 'Status', 'Provider', 'Hasil Ringkas'], $rows);

        $this->line("Status akhir  : {$result->status}");
        $this->line('Versi draf    : '.($result->complaint ? 'v'.$result->complaint->version : '-'));
        $this->line("Jumlah kutipan: {$result->citationCount}");
        $this->line("Total latency : {$result->totalMs} ms".($result->exceededBudget ? ' (MELEWATI BUDGET!)' : ''));
        $this->line("Provider LLM  : {$result->provider}");

        if ($result->stopReason !== '') {
            $this->line("Catatan akhir : {$result->stopReason}");
        }

        if ($result->stoppedByMaxSteps) {
            $this->error("GAGAL: {$result->stopReason}");

            return self::FAILURE;
        }

        if ($result->exceededBudget) {
            $this->warn('PERINGATAN: total latency melewati batas anggaran.');
        }

        if ($result->status === 'drafting') {
            $this->error("GAGAL: siklus berhenti di status drafting ({$result->stopReason}).");

            return self::FAILURE;
        }

        $this->info("OK: siklus HakKuAgent selesai (status={$result->status}).");

        return self::SUCCESS;
    }
}
