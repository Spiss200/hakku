<?php

namespace App\Console\Commands;

use App\Models\DisputeCase;
use Illuminate\Console\Command;

class HakkuFastForwardCommand extends Command
{
    protected $signature = 'hakku:fast-forward
        {case_number : Nomor kasus, mis. HK-2026-0002}
        {hari : Jumlah hari yang dimajukan (bilangan bulat positif)}';

    protected $description = 'SIMULASI WAKTU DEMO: memundurkan deadline_at dan sla_due_at kasus agar skenario eskalasi dapat diuji';

    public function handle(): int
    {
        $caseNumber = trim((string) $this->argument('case_number'));
        $rawDays = $this->argument('hari');

        if (! ctype_digit((string) $rawDays) || (int) $rawDays <= 0) {
            $this->error('Parameter {hari} harus berupa bilangan bulat positif (> 0).');

            return self::FAILURE;
        }

        $days = (int) $rawDays;

        $case = DisputeCase::query()->where('case_number', $caseNumber)->first();
        if (! $case) {
            $this->error("Kasus dengan nomor '{$caseNumber}' tidak ditemukan.");

            return self::FAILURE;
        }

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $oldDeadline = $case->deadline_at?->copy()->setTimezone($tz)->toIso8601String() ?? '(belum diset)';
        $newDeadline = ($case->deadline_at ? $case->deadline_at->copy()->setTimezone($tz) : now($tz))->subDays($days);

        $case->deadline_at = $newDeadline;
        $case->save();

        $updatedEscalations = 0;
        $escalations = $case->escalations()
            ->whereNotNull('sla_due_at')
            ->whereNotIn('status', ['closed', 'won', 'lost'])
            ->get();

        foreach ($escalations as $escalation) {
            $escalation->sla_due_at = $escalation->sla_due_at->copy()->setTimezone($tz)->subDays($days);
            $escalation->save();
            $updatedEscalations++;
        }

        $this->warn("SIMULASI WAKTU AKTIF (hanya untuk demo/pengujian — tidak mengubah waktu sistem).");
        $this->line("Zona waktu : {$tz}");
        $this->line("Kasus      : {$case->case_number} (status: {$case->status})");
        $this->line("Dimajukan  : {$days} hari (deadline/SLA dimundurkan {$days} hari)");
        $this->line("Deadline   : {$oldDeadline} -> {$newDeadline->toIso8601String()}");
        $this->line("Escalation : {$updatedEscalations} tahap SLA diperbarui");

        return self::SUCCESS;
    }
}
