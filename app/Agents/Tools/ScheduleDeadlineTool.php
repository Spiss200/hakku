<?php

namespace App\Agents\Tools;

use App\Models\DisputeCase;

class ScheduleDeadlineTool implements AgentTool
{
    public function name(): string
    {
        return 'schedule_deadline';
    }

    public function description(): string
    {
        return 'Menghitung dan menjadwalkan deadline_at kasus berdasarkan SLA tahap aktif pada rule pack.';
    }

    public function handle(array $args): array
    {
        /** @var DisputeCase $case */
        $case = $args['case'];
        /** @var array<string, mixed> $rulePack */
        $rulePack = $args['rule_pack'] ?? [];
        $ladder = $rulePack['escalation_ladder'] ?? [];

        $activeStage = (string) ($case->current_stage ?? '');
        $matched = null;

        foreach ($ladder as $step) {
            if (($step['channel'] ?? null) === $activeStage) {
                $matched = $step;
                break;
            }
        }

        if ($matched === null && isset($ladder[0])) {
            $matched = $ladder[0];
            $activeStage = (string) ($matched['channel'] ?? 'merchant');
        }

        $slaDays = (int) ($matched['sla_days'] ?? config('hakku.sla.default_days', 7));
        if ($activeStage === '') {
            $activeStage = 'merchant';
        }

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $deadlineAt = now($tz)->addDays($slaDays);

        return [
            'ok' => true,
            'stage' => $activeStage,
            'sla_days' => $slaDays,
            'timezone' => $tz,
            'deadline_at' => $deadlineAt,
            'deadline_iso' => $deadlineAt->toIso8601String(),
            'provider' => 'internal',
            'summary' => "Deadline tahap '{$activeStage}' dijadwalkan +{$slaDays} hari ({$deadlineAt->toDateString()} {$tz})",
        ];
    }
}
