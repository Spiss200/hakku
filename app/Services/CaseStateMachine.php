<?php

namespace App\Services;

use App\Exceptions\InvalidTransitionException;
use App\Models\DisputeCase;

class CaseStateMachine
{
    /**
     * Peta transisi status eksplisit.
     * Alur utama: need_evidence -> drafting -> approval -> sent -> escalate_ready -> won/lost
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSITIONS = [
        'need_evidence' => ['drafting'],
        'drafting' => ['need_evidence', 'approval'],
        'approval' => ['drafting', 'sent'],
        'sent' => ['escalate_ready', 'won', 'lost'],
        'escalate_ready' => ['drafting', 'sent', 'won', 'lost'],
        'won' => [],
        'lost' => [],
    ];

    /** @var array<string, string> */
    public const LABELS = [
        'need_evidence' => 'Perlu Bukti',
        'drafting' => 'Penyusunan Draf',
        'approval' => 'Menunggu Persetujuan',
        'sent' => 'Terkirim',
        'escalate_ready' => 'Siap Eskalasi',
        'won' => 'Selesai (Menang)',
        'lost' => 'Ditutup (Kalah)',
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /**
     * @return array<int, string>
     */
    public function allowedFrom(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public function assertTransition(DisputeCase $case, string $to): void
    {
        $from = (string) $case->status;
        if (! $this->canTransition($from, $to)) {
            $fromLabel = self::LABELS[$from] ?? $from;
            $toLabel = self::LABELS[$to] ?? $to;

            throw new InvalidTransitionException(
                "Transisi status ilegal: tidak dapat berpindah dari '{$fromLabel}' ({$from}) ke '{$toLabel}' ({$to}).",
                from: $from,
                to: $to,
            );
        }
    }

    public function transition(DisputeCase $case, string $to): DisputeCase
    {
        $this->assertTransition($case, $to);
        $case->status = $to;

        if (in_array($to, ['won', 'lost'], true) && $case->resolved_at === null) {
            $case->resolved_at = now();
        }

        $case->save();

        return $case;
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }
}
