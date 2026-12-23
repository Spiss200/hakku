<?php

namespace App\Agents;

use App\Agents\Tools\ToolRegistry;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Services\Verification\VerifierService;
use Illuminate\Support\Facades\Log;
use Throwable;

class HakKuAgent
{
    /** @var array<int, string> */
    public const PLAN = [
        'parse_evidence',
        'mask_sensitive',
        'classify_dispute',
        'load_rule_pack',
        'check_required_proofs',
        'draft_complaint',
        'verify_citations',
        'schedule_deadline',
        'send_via_user',
    ];

    public function __construct(
        private ToolRegistry $tools,
        private VerifierService $verifier,
    ) {}

    public function run(DisputeCase $case, bool $fresh = false): AgentRunResult
    {
        $startedAt = hrtime(true);
        $maxSteps = max(1, (int) config('hakku.agent.max_steps', 12));
        $budgetSeconds = (int) config('hakku.latency_budget_seconds', 30);

        $case->refresh();
        $facts = is_array($case->facts) ? $case->facts : [];

        if ($fresh) {
            unset($facts['missing_proofs'], $facts['agent_stop_reason']);
            $case->tool_log = [];
        }

        $toolLog = [];
        $state = [
            'evidence_map' => [],
            'masked_summary' => (string) ($case->summary ?? ''),
            'rule_pack_slug' => (string) ($case->rule_pack_slug ?? ''),
            'category' => (string) ($case->category ?? ''),
            'rule_pack' => null,
            'draft' => null,
            'verification' => null,
            'complaint' => null,
            'provider' => (string) config('hakku.llm.provider', 'fallback'),
            'missing_proofs' => [],
        ];

        $finalStatus = 'drafting';
        $stoppedByMaxSteps = false;
        $stopReason = '';
        $stepNumber = 0;

        // Loop plan -> tool -> observe dengan batas max_steps
        foreach (self::PLAN as $toolName) {
            if ($stepNumber >= $maxSteps) {
                $stoppedByMaxSteps = true;
                $stopReason = "Batas langkah agen max_steps ({$maxSteps}) tercapai sebelum menjalankan '{$toolName}'.";
                $facts['agent_stop_reason'] = $stopReason;
                $finalStatus = 'drafting';
                break;
            }

            $stepNumber++;
            [$args, $argsRingkas] = $this->buildToolArgs($toolName, $case, $state);

            $stepStart = hrtime(true);
            try {
                $observation = $this->tools->execute($toolName, $args);
            } catch (Throwable $e) {
                $stepMs = max(0, (int) round((hrtime(true) - $stepStart) / 1_000_000));
                $toolLog[] = $this->formatLogEntry(
                    step: $stepNumber,
                    tool: $toolName,
                    argsRingkas: $argsRingkas,
                    hasilRingkas: "Error: {$e->getMessage()}",
                    ms: $stepMs,
                    ok: false,
                    provider: 'internal',
                );
                $stopReason = "Tool '{$toolName}' gagal: {$e->getMessage()}";
                $facts['agent_stop_reason'] = $stopReason;
                $finalStatus = 'drafting';
                break;
            }
            $stepMs = max(0, (int) round((hrtime(true) - $stepStart) / 1_000_000));

            $ok = (bool) ($observation['ok'] ?? false);
            $provider = (string) ($observation['provider'] ?? 'internal');
            $hasilRingkas = (string) ($observation['summary'] ?? ($ok ? 'OK' : 'Gagal'));

            $toolLog[] = $this->formatLogEntry(
                step: $stepNumber,
                tool: $toolName,
                argsRingkas: $argsRingkas,
                hasilRingkas: $hasilRingkas,
                ms: $stepMs,
                ok: $ok,
                provider: $provider,
            );

            // Observe & perbarui state sesuai hasil tool
            if ($toolName === 'parse_evidence') {
                $state['evidence_map'] = $observation['evidence_map'] ?? [];
                $facts['evidence_refs'] = $observation['facts'] ?? [];
                $facts['evidence_map'] = $state['evidence_map'];
            } elseif ($toolName === 'mask_sensitive') {
                $state['masked_summary'] = (string) ($observation['masked_summary'] ?? $state['masked_summary']);
            } elseif ($toolName === 'classify_dispute') {
                if (! empty($observation['rule_pack_slug'])) {
                    $state['rule_pack_slug'] = (string) $observation['rule_pack_slug'];
                    $state['category'] = (string) $observation['category'];
                    $case->rule_pack_slug = $state['rule_pack_slug'];
                    $case->category = $state['category'];
                    $case->save();
                }
            } elseif ($toolName === 'load_rule_pack') {
                if (! $ok || empty($observation['rule_pack'])) {
                    $stopReason = (string) ($observation['error'] ?? 'Rule pack gagal dimuat.');
                    $facts['agent_stop_reason'] = $stopReason;
                    $finalStatus = 'drafting';
                    break;
                }
                $state['rule_pack'] = $observation['rule_pack'];
            } elseif ($toolName === 'check_required_proofs') {
                if (! ($observation['complete'] ?? false)) {
                    $missing = array_values($observation['missing'] ?? []);
                    $state['missing_proofs'] = $missing;
                    $facts['missing_proofs'] = $missing;
                    $stopReason = 'Bukti wajib belum lengkap: '.implode(', ', $missing);
                    $facts['agent_stop_reason'] = $stopReason;
                    $finalStatus = 'need_evidence';
                    break;
                }
                unset($facts['missing_proofs']);
            } elseif ($toolName === 'draft_complaint') {
                $state['draft'] = $observation;
                $state['provider'] = (string) ($observation['provider'] ?? $state['provider']);
                if (! $ok) {
                    $stopReason = 'Penyusunan draf pengaduan gagal atau mengandung penalaran internal.';
                    $facts['agent_stop_reason'] = $stopReason;
                    $finalStatus = 'drafting';
                    break;
                }
            } elseif ($toolName === 'verify_citations') {
                $state['verification'] = $observation;
                if (! ($observation['valid'] ?? false)) {
                    $errors = $observation['errors'] ?? ['Verifikasi gagal.'];
                    $stopReason = 'Verifikasi menolak draf: '.implode(' ', $errors);
                    $facts['agent_stop_reason'] = $stopReason;
                    $finalStatus = ($observation['has_missing_proofs'] ?? false) ? 'need_evidence' : 'drafting';
                    break;
                }

                // Draf lulus verifikasi kandidat -> simpan versi baru secara idempoten (max(version) + 1)
                $draft = $state['draft'];
                $nextVersion = ((int) $case->complaints()->max('version')) + 1;

                /** @var Complaint $complaint */
                $complaint = Complaint::query()->create([
                    'dispute_case_id' => $case->id,
                    'user_id' => $case->user_id,
                    'version' => $nextVersion,
                    'recipient_stage' => $draft['recipient_stage'] ?? ($case->current_stage ?: 'merchant'),
                    'recipient_name' => $draft['recipient_name'] ?? $case->merchant_name,
                    'subject' => $draft['subject'],
                    'body' => $draft['body'],
                    'status' => 'draft',
                    'is_verified' => false,
                    'citations' => $draft['citations'] ?? [],
                    'verification_result' => null,
                    'tool_log' => $toolLog,
                    'llm_provider' => $draft['provider'] ?? $state['provider'],
                    'llm_model' => $draft['model'] ?? null,
                    'latency_ms' => (int) ($draft['latency_ms'] ?? 0),
                ]);

                // Verifikasi independen terhadap baris DB yang sudah tersimpan (terikat complaint_id + version + hash)
                $persistedVerdict = $this->verifier->verify($complaint, persist: true);
                if (! $persistedVerdict->passes) {
                    $errs = array_map(static fn (array $i): string => "[{$i['code']}] {$i['message']}", $persistedVerdict->blockers());
                    $stopReason = 'Verifikasi ulang DB menolak draf: '.implode(' ', $errs);
                    $facts['agent_stop_reason'] = $stopReason;
                    $finalStatus = $persistedVerdict->hasBlockerCode('required_proofs') ? 'need_evidence' : 'drafting';
                    $state['complaint'] = null;
                    break;
                }

                $complaint->status = 'verified';
                $complaint->save();

                $state['complaint'] = $complaint->fresh();
                $case->citations = $draft['citations'] ?? [];
            } elseif ($toolName === 'schedule_deadline') {
                if (! empty($observation['deadline_at'])) {
                    $case->deadline_at = $observation['deadline_at'];
                }
                if (! empty($observation['stage'])) {
                    $case->current_stage = (string) $observation['stage'];
                }
            } elseif ($toolName === 'send_via_user') {
                if ($observation['blocked'] ?? true) {
                    $stopReason = (string) ($observation['reason'] ?? 'Menunggu persetujuan manusia sebelum dikirim.');
                    unset($facts['agent_stop_reason']);
                    $finalStatus = 'approval';
                } else {
                    // Bahkan bila sudah ada approval, agen tetap berhenti di approval agar pengiriman dilakukan lewat aksi manusia.
                    $finalStatus = 'approval';
                    $stopReason = 'Approval manusia tersedia; pengiriman akhir dilakukan melalui aksi pengguna.';
                }
            }
        }

        $totalMs = max(0, (int) round((hrtime(true) - $startedAt) / 1_000_000));
        $exceededBudget = $budgetSeconds > 0 && $totalMs > ($budgetSeconds * 1000);

        if ($exceededBudget) {
            Log::warning('HAKKU HakKuAgent melewati anggaran latensi.', [
                'case_number' => $case->case_number,
                'total_ms' => $totalMs,
                'budget_ms' => $budgetSeconds * 1000,
                'steps' => count($toolLog),
            ]);
        }

        $case->facts = $facts;
        $case->tool_log = $toolLog;
        $case->status = $finalStatus;
        $case->save();

        // Sinkronkan tool_log akhir (termasuk schedule_deadline & send_via_user) ke complaint baru
        $complaint = $state['complaint'];
        if ($complaint instanceof Complaint) {
            $complaint->tool_log = $toolLog;
            $complaint->save();
        }

        $citationCount = is_array($complaint?->citations) ? count($complaint->citations) : 0;

        return new AgentRunResult(
            case: $case->fresh(),
            status: $finalStatus,
            toolLog: $toolLog,
            stepsExecuted: count($toolLog),
            totalMs: $totalMs,
            exceededBudget: $exceededBudget,
            stoppedByMaxSteps: $stoppedByMaxSteps,
            stopReason: $stopReason,
            complaint: $complaint?->fresh(),
            missingProofs: $state['missing_proofs'],
            citationCount: $citationCount,
            provider: $state['provider'],
        );
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array{0: array<string, mixed>, 1: string}
     */
    private function buildToolArgs(string $toolName, DisputeCase $case, array $state): array
    {
        return match ($toolName) {
            'parse_evidence' => [
                ['case' => $case],
                "case={$case->case_number}",
            ],
            'mask_sensitive' => [
                ['case' => $case],
                "case={$case->case_number}, evidence=".count($state['evidence_map']),
            ],
            'classify_dispute' => [
                ['case' => $case],
                "case={$case->case_number}",
            ],
            'load_rule_pack' => [
                ['rule_pack_slug' => $state['rule_pack_slug']],
                "slug={$state['rule_pack_slug']}",
            ],
            'check_required_proofs' => [
                ['case' => $case, 'rule_pack_slug' => $state['rule_pack_slug']],
                "slug={$state['rule_pack_slug']}, bukti=".count($state['evidence_map']),
            ],
            'draft_complaint' => [
                [
                    'case' => $case,
                    'rule_pack' => $state['rule_pack'],
                    'evidence_map' => $state['evidence_map'],
                    'masked_summary' => $state['masked_summary'],
                ],
                "slug={$state['rule_pack_slug']}, bukti=".count($state['evidence_map']),
            ],
            'verify_citations' => [
                [
                    'case' => $case,
                    'version' => (int) ($state['draft']['version'] ?? (((int) $case->complaints()->max('version')) + 1)),
                    'subject' => $state['draft']['subject'] ?? '',
                    'body' => $state['draft']['body'] ?? '',
                    'citations' => $state['draft']['citations'] ?? [],
                    'evidence_refs' => $state['draft']['evidence_refs'] ?? [],
                ],
                'kutipan='.count($state['draft']['citations'] ?? []).', bukti='.count($state['draft']['evidence_refs'] ?? []),
            ],
            'schedule_deadline' => [
                ['case' => $case, 'rule_pack' => $state['rule_pack']],
                "stage={$case->current_stage}, slug={$state['rule_pack_slug']}",
            ],
            'send_via_user' => [
                ['case' => $case, 'complaint' => $state['complaint']],
                'complaint_v='.($state['complaint']?->version ?? '-'),
            ],
            default => [['case' => $case], "case={$case->case_number}"],
        };
    }

    /**
     * Format baku tool_log agar siap dirender UI pada H7.
     *
     * @return array{step: int, tool: string, args_ringkas: string, hasil_ringkas: string, ms: int, ok: bool, provider: string}
     */
    private function formatLogEntry(
        int $step,
        string $tool,
        string $argsRingkas,
        string $hasilRingkas,
        int $ms,
        bool $ok,
        string $provider,
    ): array {
        return [
            'step' => $step,
            'tool' => $tool,
            'args_ringkas' => mb_substr($argsRingkas, 0, 160),
            'hasil_ringkas' => mb_substr($hasilRingkas, 0, 240),
            'ms' => $ms,
            'ok' => $ok,
            'provider' => $provider,
        ];
    }
}
