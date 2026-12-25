<?php

namespace App\Services\Sandbox;

use App\Agents\Tools\DraftComplaintTool;
use App\Exceptions\InvalidTransitionException;
use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Escalation;
use App\Models\OutboxMessage;
use App\Services\CaseStateMachine;
use App\Services\RulePackService;
use App\Services\Verification\VerifierService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OutboxService
{
    public function __construct(
        private RulePackService $rulePackService,
        private CaseStateMachine $stateMachine,
        private DraftComplaintTool $draftTool,
        private VerifierService $verifier,
    ) {}

    /**
     * Penjaga HITL di lapisan service (bukan hanya controller).
     * Jalur apa pun (HTTP, job, CLI) WAJIB tertahan bila verdict versi ini belum LOLOS
     * atau belum ada record approval manusia dengan centang izin.
     */
    public function assertReadyToSend(DisputeCase $case, Complaint $complaint): void
    {
        if (! VerifierService::hasPassingVerdict($complaint)) {
            throw new InvalidTransitionException(
                "Pengiriman ditolak: draf v{$complaint->version} belum lulus verdict verifier.",
                from: (string) $case->status,
                to: 'sent',
            );
        }

        $hasApproval = Approval::query()
            ->where('dispute_case_id', $case->id)
            ->where('complaint_id', $complaint->id)
            ->where('user_id', $case->user_id)
            ->where('decision', 'approved')
            ->where('source', Approval::SOURCE_HUMAN)
            ->where('consent_checked', true)
            ->exists();

        if (! $hasApproval) {
            throw new InvalidTransitionException(
                "Pengiriman ditolak: draf v{$complaint->version} belum memiliki persetujuan manusia asli dengan centang izin (approval sumber sample tidak dapat dipakai mengirim).",
                from: (string) $case->status,
                to: 'sent',
            );
        }
    }

    /**
     * Catat surat keluar ke sandbox outbox (SIMULASI, bukan pengiriman sungguhan).
     * Idempoten per (dispute_case_id, complaint_id, channel).
     * Dijaga langsung oleh assertReadyToSend() agar jalur HTTP/CLI/job tidak bisa mem-bypass HITL.
     */
    public function recordSent(
        DisputeCase $case,
        Complaint $complaint,
        ?CarbonInterface $sentAt = null,
        ?CarbonInterface $slaDueAt = null,
    ): OutboxMessage {
        $this->assertReadyToSend($case, $complaint);

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $sent = ($sentAt ? $sentAt->copy() : now($tz))->setTimezone($tz);

        $channel = strtolower(trim((string) ($complaint->recipient_stage ?: $case->current_stage ?: 'merchant')));
        if (! in_array($channel, OutboxMessage::CHANNELS, true)) {
            $channel = 'merchant';
        }

        $sla = $slaDueAt
            ? $slaDueAt->copy()->setTimezone($tz)
            : ($case->deadline_at
                ? $case->deadline_at->copy()->setTimezone($tz)
                : $sent->copy()->addDays($this->slaDaysForStage($case, $channel)));

        $summary = mb_substr(trim((string) preg_replace('/\s+/', ' ', (string) $complaint->body)), 0, 320);

        return OutboxMessage::query()->updateOrCreate(
            [
                'dispute_case_id' => $case->id,
                'complaint_id' => $complaint->id,
                'channel' => $channel,
            ],
            [
                'user_id' => $case->user_id,
                'recipient_name' => $complaint->recipient_name ?: ($case->merchant_name ?: strtoupper($channel)),
                'complaint_version' => (int) $complaint->version,
                'subject' => (string) $complaint->subject,
                'body_summary' => $summary,
                'sla_due_at' => $sla,
                'sent_at' => $sent,
                'reply_status' => 'waiting',
                'is_simulated' => true,
            ]
        );
    }

    /**
     * Simulasi balasan penerima: 'ok'/'refunded' (dana kembali) atau 'no'/'rejected' (ditolak).
     *
     * @return array{
     *   outcome: string,
     *   status: string,
     *   recovered_amount: int|null,
     *   next_stage: string|null,
     *   draft: Complaint|null,
     *   escalation: Escalation|null,
     *   outbox: OutboxMessage|null,
     *   message: string
     * }
     */
    public function simulateReply(DisputeCase $case, string $outcome, ?string $note = null): array
    {
        $normalized = match (strtolower(trim($outcome))) {
            'ok', 'refund', 'refunded', 'dana_kembali' => 'refunded',
            'no', 'reject', 'rejected', 'ditolak' => 'rejected',
            default => throw new InvalidTransitionException(
                "Hasil balasan simulasi tidak dikenal: '{$outcome}'. Gunakan 'ok' (dana kembali) atau 'no' (ditolak).",
                from: (string) $case->status,
                to: (string) $case->status,
            ),
        };

        if (! in_array($case->status, ['sent', 'escalate_ready'], true)) {
            throw new InvalidTransitionException(
                'Simulasi balasan hanya dapat dilakukan pada kasus berstatus Terkirim atau Siap Eskalasi (saat ini: '.CaseStateMachine::label($case->status).').',
                from: (string) $case->status,
                to: $normalized === 'refunded' ? 'won' : 'escalate_ready',
            );
        }

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $now = now($tz);

        return DB::transaction(function () use ($case, $normalized, $note, $now): array {
            $outbox = $case->outboxMessages()
                ->where('reply_status', 'waiting')
                ->orderByDesc('sent_at')
                ->orderByDesc('id')
                ->first()
                ?? $case->outboxMessages()->orderByDesc('sent_at')->orderByDesc('id')->first();

            $facts = is_array($case->facts) ? $case->facts : [];

            if ($normalized === 'refunded') {
                $recoveredAmount = (int) $case->claim_amount;
                $replyNote = trim((string) ($note ?: 'SIMULASI: Penerima menyetujui pengembalian dana penuh.'));

                if ($outbox) {
                    $outbox->reply_status = 'refunded';
                    $outbox->replied_at = $now;
                    $outbox->reply_note = $replyNote;
                    $outbox->is_simulated = true;
                    $outbox->recovered_amount = $recoveredAmount;
                    $outbox->save();
                }

                // Tutup eskalasi aktif
                $case->escalations()
                    ->whereNotIn('status', ['won', 'lost', 'closed'])
                    ->update([
                        'status' => 'won',
                        'replied_at' => $now,
                        'reply_summary' => $replyNote,
                    ]);

                $facts['recovered_amount'] = $recoveredAmount;
                $facts['simulated_reply'] = [
                    'outcome' => 'refunded',
                    'is_simulated' => true,
                    'note' => $replyNote,
                    'replied_at' => $now->toIso8601String(),
                ];

                $case->facts = $facts;
                $case->deadline_at = null;
                $case->resolved_at = $now;
                $this->stateMachine->transition($case, 'won');

                return [
                    'outcome' => 'refunded',
                    'status' => 'won',
                    'recovered_amount' => $recoveredAmount,
                    'next_stage' => null,
                    'draft' => null,
                    'escalation' => null,
                    'outbox' => $outbox?->fresh(),
                    'message' => "SIMULASI balasan 'dana kembali' tercatat. Laporan {$case->case_number} selesai — dana kembali Rp".number_format($recoveredAmount, 0, ',', '.').'.',
                ];
            }

            // outcome === 'rejected'
            $replyNote = trim((string) ($note ?: 'SIMULASI: Penerima menolak pengaduan. Siapkan eskalasi tahap berikutnya.'));

            if ($outbox) {
                $outbox->reply_status = 'rejected';
                $outbox->replied_at = $now;
                $outbox->reply_note = $replyNote;
                $outbox->is_simulated = true;
                $outbox->save();
            }

            // Tandai eskalasi tahap saat ini sebagai ditolak
            $case->escalations()
                ->where('stage', $case->current_stage ?: 'merchant')
                ->whereNotIn('status', ['won', 'lost', 'closed'])
                ->update([
                    'status' => 'rejected',
                    'replied_at' => $now,
                    'reply_summary' => $replyNote,
                ]);

            $facts['simulated_reply'] = [
                'outcome' => 'rejected',
                'is_simulated' => true,
                'note' => $replyNote,
                'replied_at' => $now->toIso8601String(),
            ];
            $case->facts = $facts;
            $case->save();

            $escResult = $this->prepareEscalation($case->fresh(), $replyNote, prepareDraft: true);

            return [
                'outcome' => 'rejected',
                'status' => $escResult['case']->status,
                'recovered_amount' => null,
                'next_stage' => $escResult['next_stage'],
                'draft' => $escResult['draft'],
                'escalation' => $escResult['escalation'],
                'outbox' => $outbox?->fresh(),
                'message' => $escResult['message'],
            ];
        });
    }

    /**
     * Siapkan tahap eskalasi berikutnya + draf baru (idempoten).
     * INVARIAN HITL: TIDAK mengirim dan TIDAK membuat record approvals.
     *
     * @return array{
     *   created: bool,
     *   case: DisputeCase,
     *   next_stage: string|null,
     *   escalation: Escalation|null,
     *   draft: Complaint|null,
     *   message: string
     * }
     */
    public function prepareEscalation(DisputeCase $case, string $reason, bool $prepareDraft = true): array
    {
        if (! in_array($case->status, ['sent', 'escalate_ready'], true)) {
            throw new InvalidTransitionException(
                'Eskalasi hanya diperbolehkan dari status Terkirim atau Siap Eskalasi (saat ini: '.CaseStateMachine::label($case->status).').',
                from: (string) $case->status,
                to: 'escalate_ready',
            );
        }

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $now = now($tz);

        // Idempotensi ketat: bila kasus sudah berstatus escalate_ready dan tahap aktif sudah
        // memiliki eskalasi 'ready' (belum dikirim), jangan lompat lagi ke tahap berikutnya.
        if ($case->status === 'escalate_ready') {
            $readyAtCurrent = $case->escalations()
                ->where('stage', $case->current_stage)
                ->where('status', 'ready')
                ->first();

            if ($readyAtCurrent) {
                $draftAtCurrent = $case->complaints()
                    ->where('recipient_stage', $case->current_stage)
                    ->whereIn('status', ['draft', 'verified'])
                    ->whereNull('sent_at')
                    ->orderByDesc('version')
                    ->first();

                if (! $prepareDraft || $draftAtCurrent) {
                    return [
                        'created' => false,
                        'case' => $case->fresh(),
                        'next_stage' => $case->current_stage,
                        'escalation' => $readyAtCurrent,
                        'draft' => $draftAtCurrent,
                        'message' => 'Eskalasi tahap '.strtoupper((string) $case->current_stage)." untuk {$case->case_number} sudah siap (idempoten).",
                    ];
                }
            }
        }

        $nextStep = $this->nextLadderStep($case);

        // Jika sudah di tahap puncak ladder, cukup tandai escalate_ready (idempoten, tidak gagal)
        if ($nextStep === null) {
            $alreadyReady = $case->status === 'escalate_ready';
            if (! $alreadyReady) {
                $this->stateMachine->transition($case, 'escalate_ready');
            }

            return [
                'created' => ! $alreadyReady,
                'case' => $case->fresh(),
                'next_stage' => null,
                'escalation' => $case->escalations()->orderByDesc('level')->first(),
                'draft' => null,
                'message' => "SIMULASI: Kasus {$case->case_number} sudah pada tahap eskalasi tertinggi ({$case->current_stage}); ditandai siap eskalasi.",
            ];
        }

        $nextStage = (string) ($nextStep['channel'] ?? $nextStep['stage'] ?? 'bpsk');
        $nextSlaDays = (int) ($nextStep['sla_days'] ?? 14);

        // Idempotensi: cek apakah eskalasi tahap berikutnya sudah disiapkan (status ready)
        $existingEscalation = $case->escalations()
            ->where('stage', $nextStage)
            ->where('status', 'ready')
            ->first();

        $existingDraft = $case->complaints()
            ->where('recipient_stage', $nextStage)
            ->whereIn('status', ['draft', 'verified'])
            ->whereNull('sent_at')
            ->orderByDesc('version')
            ->first();

        if ($existingEscalation && (! $prepareDraft || $existingDraft)) {
            if ($case->status === 'sent') {
                $this->stateMachine->transition($case, 'escalate_ready');
            }

            return [
                'created' => false,
                'case' => $case->fresh(),
                'next_stage' => $nextStage,
                'escalation' => $existingEscalation,
                'draft' => $existingDraft,
                'message' => "Eskalasi tahap ".strtoupper($nextStage)." untuk {$case->case_number} sudah disiapkan sebelumnya (idempoten).",
            ];
        }

        $slaDueAt = $now->copy()->addDays($nextSlaDays);

        // Tandai eskalasi tahap lama yang masih 'sent' menjadi 'overdue' bila belum dibalas
        $case->escalations()
            ->where('stage', $case->current_stage ?: 'merchant')
            ->where('status', 'sent')
            ->update([
                'status' => 'overdue',
                'reply_summary' => $reason,
            ]);

        $escalation = $existingEscalation;
        if (! $escalation) {
            $nextLevel = ((int) $case->escalations()->max('level')) + 1;
            $escalation = Escalation::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $case->user_id,
                'stage' => $nextStage,
                'level' => $nextLevel,
                'recipient_name' => $this->stageLabel($nextStage),
                'status' => 'ready',
                'sla_due_at' => $slaDueAt,
                'metadata' => [
                    'prepared_reason' => $reason,
                    'previous_stage' => $case->current_stage,
                    'prepared_at' => $now->toIso8601String(),
                    'is_simulated' => true,
                ],
            ]);
        }

        $case->current_stage = $nextStage;
        $case->deadline_at = $slaDueAt;
        if ($case->status === 'sent') {
            $this->stateMachine->transition($case, 'escalate_ready');
        } else {
            $case->save();
        }

        $draft = $existingDraft;
        if ($prepareDraft && ! $draft) {
            $draft = $this->prepareNextStageDraft($case->fresh(), $nextStage, $nextSlaDays, $reason);
        }

        return [
            'created' => true,
            'case' => $case->fresh(),
            'next_stage' => $nextStage,
            'escalation' => $escalation,
            'draft' => $draft,
            'message' => 'Siap naik tingkat ke '.CaseStateMachine::stageLabel($nextStage)." (batas waktu +{$nextSlaDays} hari)"
                .($draft ? " beserta surat pengaduan versi {$draft->version} (belum dikirim — perlu persetujuanmu)." : '.'),
        ];
    }

    /**
     * Pindai seluruh kasus berstatus 'sent' dengan deadline_at sudah lewat (zona waktu Asia/Jakarta).
     * Idempoten: pemindaian ulang tidak menggandakan eskalasi atau draf.
     *
     * @return array{scanned: int, escalated: int, skipped: int, details: array<int, array<string, mixed>>}
     */
    public function scanOverdueDeadlines(?CarbonInterface $now = null): array
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $cutoff = ($now ? $now->copy() : now($tz))->setTimezone($tz);

        $overdueCases = DisputeCase::query()
            ->where('status', 'sent')
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', $cutoff)
            ->orderBy('deadline_at')
            ->get();

        $escalated = 0;
        $skipped = 0;
        $details = [];

        foreach ($overdueCases as $case) {
            $result = $this->prepareEscalation(
                $case,
                reason: "Batas waktu SLA lewat pada {$case->deadline_at?->copy()->setTimezone($tz)->toDateTimeString()} WIB.",
                prepareDraft: true,
            );

            if ($result['created']) {
                $escalated++;
            } else {
                $skipped++;
            }

            $details[] = [
                'case_number' => $case->case_number,
                'created' => $result['created'],
                'next_stage' => $result['next_stage'],
                'draft_version' => $result['draft']?->version,
                'status' => $result['case']->status,
                'sent' => false,
            ];
        }

        return [
            'scanned' => $overdueCases->count(),
            'escalated' => $escalated,
            'skipped' => $skipped,
            'details' => $details,
        ];
    }

    /**
     * Susun draf tahap eskalasi berikutnya (versi naik, status bukan sent, tanpa approval).
     */
    private function prepareNextStageDraft(
        DisputeCase $case,
        string $nextStage,
        int $slaDays,
        string $reason,
    ): Complaint {
        $rulePack = $case->rule_pack_slug ? $this->rulePackService->find($case->rule_pack_slug) : null;
        $evidences = $case->evidence()->where('user_id', $case->user_id)->orderBy('id')->get();
        $evidenceMap = [];
        foreach ($evidences->values() as $idx => $ev) {
            $label = 'B'.($idx + 1);
            $evidenceMap[$label] = [
                'label' => $label,
                'evidence_id' => $ev->id,
                'kind' => $ev->kind,
                'title' => $ev->title,
                'excerpt' => mb_substr(trim((string) ($ev->masked_text ?: $ev->raw_text ?: '')), 0, 160),
            ];
        }

        $draftPayload = $this->draftTool->handle([
            'case' => $case,
            'rule_pack' => $rulePack ?? [],
            'evidence_map' => $evidenceMap,
            'masked_summary' => (string) ($case->summary ?? ''),
        ]);

        $nextVersion = ((int) $case->complaints()->max('version')) + 1;
        $recipientLabel = $this->stageLabel($nextStage);
        $subject = "Eskalasi {$case->case_number} ke {$recipientLabel} — {$case->title}";
        $body = trim((string) ($draftPayload['body'] ?? ''));

        $prefix = "Pengajuan eskalasi resmi ke tahap {$recipientLabel} (batas tanggapan SLA {$slaDays} hari) karena penyelesaian pada tahap sebelumnya belum tercapai.";
        if (! str_contains($body, 'Pengajuan eskalasi resmi')) {
            $body = $prefix."\n\n".$body;
        }

        $complaint = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $case->user_id,
            'version' => $nextVersion,
            'recipient_stage' => $nextStage,
            'recipient_name' => $recipientLabel,
            'subject' => $subject,
            'body' => $body,
            'status' => 'draft',
            'is_verified' => false,
            'citations' => $draftPayload['citations'] ?? ($case->citations ?? []),
            'verification_result' => null,
            'llm_provider' => (string) ($draftPayload['provider'] ?? 'fallback'),
            'llm_model' => (string) ($draftPayload['model'] ?? 'deterministic-template'),
            'latency_ms' => (int) ($draftPayload['latency_ms'] ?? 0),
            'sent_at' => null,
        ]);

        // Jalankan verifier independen agar verdict jujur langsung tersedia;
        // pengiriman TETAP terkunci sampai manusia menyetujui + mencentang izin.
        $verdict = $this->verifier->verify($complaint, persist: true);
        if ($verdict->passes) {
            $complaint->status = 'verified';
            $complaint->save();
        }

        return $complaint->fresh();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextLadderStep(DisputeCase $case): ?array
    {
        $pack = $case->rule_pack_slug ? $this->rulePackService->find($case->rule_pack_slug) : null;
        $ladder = $pack['escalation_ladder'] ?? config('hakku.sla.escalation_ladder', []);

        $currentIndex = -1;
        foreach ($ladder as $idx => $step) {
            if (($step['channel'] ?? $step['stage'] ?? null) === $case->current_stage) {
                $currentIndex = $idx;
                break;
            }
        }

        $next = $ladder[$currentIndex + 1] ?? null;

        return is_array($next) ? $next : null;
    }

    private function slaDaysForStage(DisputeCase $case, string $stage): int
    {
        $pack = $case->rule_pack_slug ? $this->rulePackService->find($case->rule_pack_slug) : null;
        foreach ($pack['escalation_ladder'] ?? [] as $step) {
            if (($step['channel'] ?? $step['stage'] ?? null) === $stage) {
                return (int) ($step['sla_days'] ?? 7);
            }
        }

        return (int) config('hakku.sla.default_days', 7);
    }

    private function stageLabel(string $stage): string
    {
        return match (strtolower($stage)) {
            'merchant' => 'Penjual (Simulasi)',
            'platform' => 'Platform (Simulasi)',
            'bank' => 'Bank (Simulasi)',
            'ojk' => 'OJK (Simulasi)',
            'bpsk' => 'BPSK (Simulasi)',
            'laps' => 'LAPS SJK (Simulasi)',
            default => strtoupper($stage).' (Simulasi)',
        };
    }
}
