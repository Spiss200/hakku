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
        'need_evidence' => 'Bukti belum lengkap',
        'drafting' => 'Sedang menyusun surat',
        'approval' => 'Perlu persetujuanmu',
        'sent' => 'Terkirim',
        'escalate_ready' => 'Siap naik tingkat',
        'won' => 'Selesai — dana kembali',
        'lost' => 'Ditutup — tidak berhasil',
    ];

    /** @var array<string, string> */
    public const STAGE_LABELS = [
        'merchant' => 'Penjual',
        'platform' => 'Platform',
        'bank' => 'Bank',
        'ojk' => 'OJK',
        'bpsk' => 'BPSK',
        'laps' => 'LAPS SJK',
    ];

    /** @var array<string, string> */
    public const STATUS_SENTENCES = [
        'need_evidence' => 'Lengkapi bukti yang kurang dulu supaya surat bisa disusun.',
        'drafting' => 'Surat perlu disusun atau diperbaiki sebelum bisa dicek dan dikirim.',
        'approval' => 'Surat sudah disiapkan. Baca isinya lalu setujui jika sudah sesuai.',
        'sent' => 'Surat sudah tercatat terkirim di simulasi. Kita menunggu balasan sampai batas waktu.',
        'escalate_ready' => 'Sudah waktunya naik tingkat. Tinjau surat untuk tahap berikutnya sebelum dikirim.',
        'won' => 'Masalah ini selesai dan uang kamu tercatat kembali.',
        'lost' => 'Laporan ini sudah ditutup dan belum berhasil dikembalikan.',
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

    public static function stageLabel(string $stage): string
    {
        $key = strtolower(trim($stage));

        return self::STAGE_LABELS[$key] ?? strtoupper($stage);
    }

    public static function stageHeading(string $stage, ?int $step = null): string
    {
        $key = strtolower(trim($stage));
        $name = self::stageLabel($key);
        $verbName = in_array($key, ['ojk', 'bpsk', 'laps'], true) ? $name : mb_strtolower($name);
        $num = $step ?? match ($key) {
            'merchant' => 1,
            'platform' => 2,
            'bank' => 1,
            'ojk' => 2,
            'bpsk' => 3,
            'laps' => 3,
            default => 1,
        };

        return "Tahap {$num}: Hubungi {$verbName}";
    }

    public static function sentence(string $status): string
    {
        return self::STATUS_SENTENCES[$status] ?? 'Pantau perkembangan laporan kamu di halaman ini.';
    }

    public static function slaUnitLabel(?string $unit): string
    {
        return $unit === 'business' ? 'hari kerja' : 'hari kalender';
    }

    public static function formatSla(int $days, ?string $unit = 'calendar'): string
    {
        return $days.' '.self::slaUnitLabel($unit);
    }
}
