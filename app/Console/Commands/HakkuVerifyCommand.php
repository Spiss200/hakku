<?php

namespace App\Console\Commands;

use App\Models\DisputeCase;
use App\Services\Verification\VerifierService;
use Illuminate\Console\Command;

class HakkuVerifyCommand extends Command
{
    protected $signature = 'hakku:verify
        {case_number : Nomor kasus, mis. HK-2026-0001}
        {--draft-version= : Nomor versi draf tertentu (default: versi terbaru; menghindari bentrok flag global --version)}';

    protected $description = 'Menjalankan VerifierService independen di luar agen terhadap draf pengaduan kasus';

    public function handle(VerifierService $verifier): int
    {
        $caseNumber = trim((string) $this->argument('case_number'));
        $versionOpt = $this->option('draft-version');

        $case = DisputeCase::query()->where('case_number', $caseNumber)->first();
        if (! $case) {
            $this->error("Kasus '{$caseNumber}' tidak ditemukan.");

            return self::FAILURE;
        }

        $query = $case->complaints();
        if ($versionOpt !== null && $versionOpt !== '') {
            $query->where('version', (int) $versionOpt);
        } else {
            $query->orderByDesc('version');
        }

        $complaint = $query->first();
        if (! $complaint) {
            $this->error("Draf pengaduan untuk kasus '{$caseNumber}' tidak ditemukan.");

            return self::FAILURE;
        }

        $verdict = $verifier->verify($complaint, persist: true);

        $this->line("=== Verifier Independen: {$case->case_number} (draf v{$verdict->version}) ===");
        $this->line('Verdict        : '.($verdict->passes ? 'LOLOS' : 'DITOLAK (BLOCKER)'));
        $this->line('Checked At     : '.$verdict->checked_at);
        $this->line('Kutipan dicek  : '.count($verdict->citations_checked));
        $this->line('Bukti dicek    : '.count($verdict->evidence_refs_checked));
        $this->line('Jumlah issue   : '.count($verdict->issues).' (blocker: '.count($verdict->blockers()).', warning: '.count($verdict->warnings()).')');

        if ($verdict->issues !== []) {
            $rows = array_map(static fn (array $issue): array => [
                $issue['code'],
                strtoupper($issue['severity']),
                $issue['lokasi'],
                $issue['message'],
            ], $verdict->issues);

            $this->table(['Code', 'Severity', 'Lokasi', 'Pesan'], $rows);
        }

        if (! $verdict->passes) {
            $this->error('GAGAL: ditemukan blocker verifikasi pada draf v'.$verdict->version.'.');

            return self::FAILURE;
        }

        $this->info('OK: draf v'.$verdict->version.' lolos seluruh pemeriksaan verifier.');

        return self::SUCCESS;
    }
}
