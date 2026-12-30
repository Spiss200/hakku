<?php

namespace App\Http\Controllers;

use App\Agents\HakKuAgent;
use App\Exceptions\InvalidTransitionException;
use App\Http\Requests\ApproveComplaintRequest;
use App\Http\Requests\StoreDisputeCaseRequest;
use App\Http\Requests\UpdateDraftRequest;
use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Escalation;
use App\Models\Evidence;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\CaseStateMachine;
use App\Services\RulePackService;
use App\Services\Sandbox\OutboxService;
use App\Services\Verification\VerifierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DisputeCaseController extends Controller
{
    public function __construct(
        private RulePackService $rulePackService,
        private CaseStateMachine $stateMachine,
        private VerifierService $verifier,
        private OutboxService $outboxService,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $cases = DisputeCase::query()
            ->ownedBy($user)
            ->with(['complaints', 'evidence', 'escalations'])
            ->latest('updated_at')
            ->get();

        $wonCases = $cases->where('status', 'won');
        $recoveredAmount = $wonCases
            ->reject(fn (DisputeCase $c): bool => (bool) data_get($c->facts, 'is_sample', false))
            ->sum('claim_amount');
        $sampleRecoveredAmount = $wonCases
            ->filter(fn (DisputeCase $c): bool => (bool) data_get($c->facts, 'is_sample', false))
            ->sum('claim_amount');
        $activeCount = $cases->whereNotIn('status', ['won', 'lost'])->count();
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $urgentThreshold = now($tz)->addDays(3);

        $urgentCases = $cases
            ->whereNotIn('status', ['won', 'lost'])
            ->filter(fn (DisputeCase $c): bool => $c->deadline_at !== null && $c->deadline_at->copy()->setTimezone($tz)->lte($urgentThreshold))
            ->sortBy('deadline_at')
            ->values();

        $allLatestComplaints = $cases
            ->map(fn (DisputeCase $c): ?Complaint => $c->complaints->first())
            ->filter();
        $verifiedCount = $allLatestComplaints->filter(fn (Complaint $cmp): bool => $cmp->is_verified)->count();
        $verifiedPercent = $allLatestComplaints->count() > 0
            ? (int) round(($verifiedCount / $allLatestComplaints->count()) * 100)
            : 0;

        $statusCounts = collect(array_keys(CaseStateMachine::TRANSITIONS))
            ->mapWithKeys(fn (string $status): array => [
                $status => $cases->where('status', $status)->count(),
            ])
            ->all();

        $recentActivities = [];
        foreach ($cases->take(5) as $case) {
            $log = is_array($case->tool_log) ? $case->tool_log : [];
            $last = end($log);
            if (is_array($last)) {
                $recentActivities[] = [
                    'case_number' => $case->case_number,
                    'title' => $case->title,
                    'tool' => $last['tool'] ?? '-',
                    'hasil_ringkas' => $last['hasil_ringkas'] ?? '-',
                    'ok' => (bool) ($last['ok'] ?? false),
                    'ms' => (int) ($last['ms'] ?? 0),
                    'at' => $case->updated_at?->copy()->setTimezone($tz)->translatedFormat('d M Y, H:i'),
                ];
            }
        }

        $rulePacks = $this->rulePackService->all();
        $totalClaimAmount = (int) $cases->sum('claim_amount');
        $categorySummary = [];
        foreach ($rulePacks as $pack) {
            $cat = (string) ($pack['category'] ?? '');
            $matching = $cases->where('category', $cat);
            $amt = (int) $matching->sum('claim_amount');
            $categorySummary[] = [
                'category' => $cat,
                'slug' => (string) ($pack['slug'] ?? ''),
                'name' => (string) ($pack['name'] ?? $cat),
                'count' => $matching->count(),
                'amount' => $amt,
                'percent' => $totalClaimAmount > 0 ? (int) round(($amt / $totalClaimAmount) * 100) : 0,
                'rules_count' => count($pack['rules'] ?? []),
                'sla_days' => (int) ($pack['sla_days'] ?? ($pack['escalation_ladder'][0]['sla_days'] ?? 7)),
            ];
        }
        usort($categorySummary, fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        return view('dashboard', [
            'cases' => $cases,
            'stats' => [
                'recovered_amount' => $recoveredAmount,
                'sample_recovered_amount' => $sampleRecoveredAmount,
                'active_count' => $activeCount,
                'urgent_count' => $urgentCases->count(),
                'verified_percent' => $verifiedPercent,
                'total_count' => $cases->count(),
                'total_claim_amount' => $totalClaimAmount,
            ],
            'statusCounts' => $statusCounts,
            'urgentCases' => $urgentCases->take(5),
            'recentCases' => $cases->take(5),
            'categorySummary' => $categorySummary,
            'recentActivities' => $recentActivities,
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $category = trim((string) $request->query('category', ''));
        $sort = trim((string) $request->query('sort', 'latest'));

        $query = DisputeCase::query()
            ->ownedBy($user)
            ->with(['evidence', 'complaints']);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('case_number', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('merchant_name', 'like', $like);
            });
        }

        if ($status !== '' && array_key_exists($status, CaseStateMachine::TRANSITIONS)) {
            $query->where('status', $status);
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        match ($sort) {
            'deadline' => $query->orderByRaw('deadline_at IS NULL ASC')->orderBy('deadline_at'),
            'amount_desc' => $query->orderByDesc('claim_amount'),
            'amount_asc' => $query->orderBy('claim_amount'),
            default => $query->latest('updated_at'),
        };

        $cases = $query->get();

        return view('cases.index', [
            'cases' => $cases,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'category' => $category,
                'sort' => $sort,
            ],
            'rulePacks' => $this->rulePackService->all(),
            'statusLabels' => CaseStateMachine::LABELS,
        ]);
    }

    public function create(): View
    {
        return view('cases.create', [
            'rulePacks' => $this->rulePackService->all(),
        ]);
    }

    public function store(StoreDisputeCaseRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $pack = $this->rulePackService->forCategory($data['category']);
        $slug = $pack['slug'] ?? null;
        $firstStage = $pack['escalation_ladder'][0]['channel'] ?? 'merchant';
        $slaDays = (int) ($pack['escalation_ladder'][0]['sla_days'] ?? config('hakku.sla.default_days', 7));

        $caseNumber = $this->generateCaseNumber();

        $facts = ['issue' => $data['title']];
        if (! empty($data['order_ref'])) {
            $facts['order_id'] = $data['order_ref'];
        }
        if (! empty($data['transaction_date'])) {
            $facts['transaction_date'] = $data['transaction_date'];
        }
        $complaintDate = ! empty($data['complaint_date'])
            ? $data['complaint_date']
            : now((string) config('app.timezone', 'Asia/Jakarta'))->toDateString();

        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => $caseNumber,
            'title' => $data['title'],
            'category' => $data['category'],
            'rule_pack_slug' => $slug,
            'status' => 'need_evidence',
            'merchant_name' => $data['merchant_name'],
            'claim_amount' => (int) $data['claim_amount'],
            'transaction_date' => $data['transaction_date'] ?? null,
            'complaint_date' => $complaintDate,
            'currency' => 'IDR',
            'summary' => $data['summary'],
            'facts' => $facts,
            'current_stage' => $firstStage,
            'deadline_at' => now((string) config('app.timezone', 'Asia/Jakarta'))->addDays($slaDays),
        ]);

        // Bukti utama dari form tunggal
        if (! empty($data['evidence_kind']) && (! empty($data['evidence_title']) || $request->hasFile('evidence_file') || ! empty($data['evidence_text']))) {
            $filePath = null;
            $originalName = null;
            $mime = null;

            if ($request->hasFile('evidence_file')) {
                $file = $request->file('evidence_file');
                $originalName = $file->getClientOriginalName();
                $mime = $file->getClientMimeType();
                $hashedName = Str::random(40).'.'.($file->extension() ?: 'bin');
                $filePath = $file->storeAs("evidence/{$case->id}", $hashedName, 'local');
            }

            Evidence::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $user->id,
                'kind' => $data['evidence_kind'],
                'title' => $data['evidence_title'] ?: "Bukti {$data['evidence_kind']}",
                'original_filename' => $originalName,
                'mime_type' => $mime,
                'file_path' => $filePath,
                'raw_text' => $data['evidence_text'] ?? null,
                'masked_text' => $data['evidence_text'] ?? null,
            ]);
        }

        // Bukti tambahan array (opsional)
        foreach ($data['evidences'] ?? [] as $ev) {
            Evidence::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $user->id,
                'kind' => $ev['kind'],
                'title' => $ev['title'],
                'raw_text' => $ev['raw_text'] ?? null,
                'masked_text' => $ev['raw_text'] ?? null,
            ]);
        }

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('success', "Laporan {$case->case_number} berhasil dibuat. Tekan 'Susun surat bantuan' untuk mulai mengecek bukti dan menyiapkan surat.");
    }

    public function show(Request $request, string $caseNumber): View
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('view', $case);

        $case->load(['evidence' => fn ($q) => $q->orderBy('id'), 'complaints.approvals', 'approvals', 'escalations']);
        $latestComplaint = $case->complaints->first();
        $rulePack = $case->rule_pack_slug ? $this->rulePackService->find($case->rule_pack_slug) : null;

        // Peta sumber kutipan R.. dan bukti B.. untuk citation-chip & panel provenans H20.3
        $rulesMap = [];
        foreach ($rulePack['rules'] ?? [] as $rule) {
            $id = strtoupper((string) ($rule['id'] ?? ''));
            if ($id !== '') {
                $sources = [];
                foreach (['source_primary' => 'Sumber utama', 'source_check_1' => 'Pembanding 1', 'source_check_2' => 'Pembanding 2'] as $sKey => $roleLabel) {
                    if (is_array($rule[$sKey] ?? null)) {
                        $sources[] = array_merge($rule[$sKey], ['role_label' => $roleLabel]);
                    }
                }

                $rulesMap[$id] = [
                    'id' => $id,
                    'regulation' => (string) ($rule['regulation'] ?? ''),
                    'article' => (string) ($rule['article'] ?? ''),
                    'ref' => (string) ($rule['ref'] ?? ''),
                    'text' => (string) ($rule['text'] ?? ''),
                    'highlight_phrase' => (string) ($rule['highlight_phrase'] ?? ''),
                    'is_verbatim' => (bool) ($rule['is_verbatim'] ?? false),
                    'accessed_at' => (string) ($rule['accessed_at'] ?? ''),
                    'source_discrepancy' => (string) ($rule['source_discrepancy'] ?? ''),
                    'sources' => $sources,
                ];
            }
        }

        $evidenceMap = [];
        foreach ($case->evidence->values() as $idx => $ev) {
            $label = 'B'.($idx + 1);
            $evidenceMap[$label] = [
                'label' => $label,
                'id' => $ev->id,
                'kind' => $ev->kind,
                'title' => $ev->title,
                'excerpt' => mb_substr((string) ($ev->masked_text ?: $ev->raw_text ?: 'Berkas terlampir.'), 0, 220),
            ];
        }

        $hasPassingVerdict = $latestComplaint ? VerifierService::hasPassingVerdict($latestComplaint) : false;
        $hasHumanApproval = $latestComplaint
            ? $latestComplaint->approvals
                ->where('user_id', $case->user_id)
                ->where('decision', 'approved')
                ->where('source', Approval::SOURCE_HUMAN)
                ->where('consent_checked', true)
                ->isNotEmpty()
            : false;

        $activeLadderStep = collect($rulePack['escalation_ladder'] ?? [])
            ->firstWhere('channel', $case->current_stage);
        $activeSlaDays = (int) ($activeLadderStep['sla_days'] ?? config('hakku.sla.default_days', 7));
        $activeSlaUnit = (string) ($activeLadderStep['sla_unit'] ?? 'calendar');
        $activeSlaLabel = CaseStateMachine::formatSla($activeSlaDays, $activeSlaUnit);

        return view('cases.show', [
            'case' => $case,
            'latestComplaint' => $latestComplaint,
            'rulePack' => $rulePack,
            'rulesMap' => $rulesMap,
            'evidenceMap' => $evidenceMap,
            'hasPassingVerdict' => $hasPassingVerdict,
            'hasHumanApproval' => $hasHumanApproval,
            'activeSlaDays' => $activeSlaDays,
            'activeSlaUnit' => $activeSlaUnit,
            'activeSlaLabel' => $activeSlaLabel,
            'statusLabels' => CaseStateMachine::LABELS,
            'allowedTransitions' => $this->stateMachine->allowedFrom($case->status),
        ]);
    }

    /**
     * H20.5 — Tampilan surat siap cetak A4 (hanya pemilik; 403 untuk bukan pemilik).
     */
    public function print(Request $request, string $caseNumber, int $version): View
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('view', $case);

        $case->load(['evidence' => fn ($q) => $q->orderBy('id'), 'complaints']);
        $complaint = $case->complaints->firstWhere('version', $version);
        abort_if(! $complaint, 404, 'Versi surat pengaduan tidak ditemukan.');

        $rulePack = $case->rule_pack_slug ? $this->rulePackService->find($case->rule_pack_slug) : null;
        $rulesById = [];
        foreach ($rulePack['rules'] ?? [] as $rule) {
            $rid = strtoupper((string) ($rule['id'] ?? ''));
            if ($rid !== '') {
                $rulesById[$rid] = $rule;
            }
        }

        $citedRules = [];
        $seen = [];
        foreach ((array) ($complaint->citations ?? []) as $cit) {
            $rid = strtoupper((string) ($cit['rule_id'] ?? ''));
            if ($rid !== '' && isset($rulesById[$rid]) && ! isset($seen[$rid])) {
                $seen[$rid] = true;
                $citedRules[] = $rulesById[$rid];
            }
        }
        // Tangkap juga chip [R..] di badan surat bila belum ada di array citations
        if (preg_match_all('/\[(R\d+)\]/i', (string) $complaint->body, $matches)) {
            foreach ($matches[1] as $m) {
                $rid = strtoupper($m);
                if (isset($rulesById[$rid]) && ! isset($seen[$rid])) {
                    $seen[$rid] = true;
                    $citedRules[] = $rulesById[$rid];
                }
            }
        }

        return view('cases.print', [
            'case' => $case,
            'complaint' => $complaint,
            'rulePack' => $rulePack,
            'citedRules' => $citedRules,
            'evidences' => $case->evidence,
        ]);
    }

    public function run(Request $request, string $caseNumber, HakKuAgent $agent): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('run', $case);

        $result = $agent->run($case, fresh: (bool) $request->boolean('fresh'));

        $message = match ($result->status) {
            'approval' => "Selesai dalam {$result->stepsExecuted} langkah ({$result->totalMs} ms). Surat pengaduan sudah dicek dan perlu persetujuanmu.",
            'need_evidence' => 'Belum bisa lanjut: bukti masih kurang ('.implode(', ', $result->missingProofs).').',
            default => "Penyusunan surat berhenti sementara: {$result->stopReason}",
        };

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with($result->status === 'approval' ? 'success' : 'warning', $message);
    }

    public function updateDraft(UpdateDraftRequest $request, string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('update', $case);

        $latest = $case->complaints()->first();
        $nextVersion = ((int) $case->complaints()->max('version')) + 1;
        $data = $request->validated();

        $complaint = Complaint::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $case->user_id,
            'version' => $nextVersion,
            'recipient_stage' => $latest?->recipient_stage ?? ($case->current_stage ?: 'merchant'),
            'recipient_name' => $latest?->recipient_name ?? $case->merchant_name,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'status' => 'draft',
            'is_verified' => false,
            'citations' => $latest?->citations ?? ($case->citations ?? []),
            'verification_result' => null,
            'llm_provider' => 'human-edit',
            'llm_model' => 'manual',
        ]);

        if ($case->status === 'approval') {
            $this->stateMachine->transition($case, 'drafting');
        }

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('warning', "Surat pengaduan diperbarui menjadi versi {$complaint->version}. Hasil pemeriksaan sebelumnya otomatis batal — tekan 'Cek ulang' sebelum menyetujui.");
    }

    public function verifyDraft(Request $request, string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('update', $case);

        $latest = $case->complaints()->first();
        if (! $latest) {
            throw new InvalidTransitionException('Belum ada draf pengaduan untuk diverifikasi.', $case->status, $case->status);
        }

        $verdict = $this->verifier->verify($latest, persist: true);

        if ($verdict->passes) {
            $latest->status = 'verified';
            $latest->save();

            if ($case->status === 'drafting') {
                $this->stateMachine->transition($case, 'approval');
            }

            return redirect()
                ->route('cases.show', $case->case_number)
                ->with('success', "Surat pengaduan versi {$latest->version}: Sudah dicek — aman dikirim (".count($verdict->citations_checked).' dasar hukum, '.count($verdict->evidence_refs_checked).' bukti).');
        }

        if ($case->status === 'approval') {
            $this->stateMachine->transition($case, 'drafting');
        }

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('error', "Surat pengaduan versi {$latest->version}: Belum bisa dikirim — ada yang perlu diperbaiki (".count($verdict->blockers()).' hal perlu dicek).');
    }

    public function approve(ApproveComplaintRequest $request, string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('approve', $case);

        if (! in_array($case->status, ['approval', 'escalate_ready'], true)) {
            throw new InvalidTransitionException(
                "Persetujuan hanya dapat diberikan saat laporan berstatus 'Perlu persetujuanmu' atau 'Siap naik tingkat' (saat ini: ".CaseStateMachine::label($case->status).').',
                from: $case->status,
                to: 'sent',
            );
        }

        $complaintId = $request->validated('complaint_id');
        $complaint = $complaintId
            ? $case->complaints()->where('id', (int) $complaintId)->first()
            : $case->complaints()->first();

        if (! $complaint) {
            throw new InvalidTransitionException('Draf pengaduan untuk disetujui tidak ditemukan.', $case->status, 'sent');
        }

        if ($complaint->sent_at !== null) {
            throw new InvalidTransitionException(
                "Draf v{$complaint->version} sudah dikirim sebelumnya. Susun draf tahap berikutnya terlebih dahulu.",
                from: $case->status,
                to: 'sent',
            );
        }

        if (! VerifierService::hasPassingVerdict($complaint)) {
            throw new InvalidTransitionException(
                "Draf v{$complaint->version} belum lulus verifikasi independen. Jalankan verifikasi ulang terlebih dahulu.",
                from: $case->status,
                to: 'sent',
            );
        }

        // Approval HANYA dibuat lewat aksi manusia via HTTP
        Approval::query()->create([
            'dispute_case_id' => $case->id,
            'complaint_id' => $complaint->id,
            'user_id' => $request->user()->id,
            'decision' => 'approved',
            'source' => Approval::SOURCE_HUMAN,
            'consent_checked' => true,
            'consent_text' => ApproveComplaintRequest::CONSENT_TEXT,
            'notes' => $request->validated('notes'),
            'decided_at' => now((string) config('app.timezone', 'Asia/Jakarta')),
        ]);

        // Jika tombol "Setujui & Kirim" ditekan sekaligus dalam satu aksi manusia
        if ($request->boolean('and_send')) {
            return $this->performSend($case, $complaint);
        }

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('success', "Persetujuanmu tercatat untuk surat pengaduan versi {$complaint->version}. Kamu sekarang bisa mengirim surat ini.");
    }

    public function reject(Request $request, string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('reject', $case);

        $this->stateMachine->assertTransition($case, 'drafting');

        $complaint = $case->complaints()->first();
        if ($complaint) {
            Approval::query()->create([
                'dispute_case_id' => $case->id,
                'complaint_id' => $complaint->id,
                'user_id' => $request->user()->id,
                'decision' => 'rejected',
                'source' => Approval::SOURCE_HUMAN,
                'consent_checked' => false,
                'consent_text' => null,
                'notes' => trim((string) $request->input('notes', 'Ditolak oleh pengguna untuk diperbaiki.')),
                'decided_at' => now(),
            ]);
            $complaint->status = 'draft';
            $complaint->save();
        }

        $this->stateMachine->transition($case, 'drafting');

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('warning', 'Surat dikembalikan ke tahap sedang menyusun surat agar bisa diperbaiki.');
    }

    public function send(Request $request, string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('send', $case);

        // Cek state machine dulu agar transisi ilegal (mis. need_evidence -> sent) selalu 422
        $this->stateMachine->assertTransition($case, 'sent');

        $complaint = $case->complaints()->first();
        if (! $complaint) {
            throw new InvalidTransitionException('Belum ada draf pengaduan untuk dikirim.', $case->status, 'sent');
        }

        return $this->performSend($case, $complaint);
    }

    private function performSend(DisputeCase $case, Complaint $complaint): RedirectResponse
    {
        $this->stateMachine->assertTransition($case, 'sent');

        // Penjaga HITL terpusat di lapisan service (verdict LOLOS + approval manusia untuk versi ini)
        $this->outboxService->assertReadyToSend($case, $complaint);

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $sentAt = now($tz);
        $stage = strtolower((string) ($complaint->recipient_stage ?: $case->current_stage ?: 'merchant'));
        $stageSlaDays = $this->slaDaysForStage($case, $stage);
        $slaDueAt = $sentAt->copy()->addDays($stageSlaDays);

        $complaint->status = 'sent';
        $complaint->sent_at = $sentAt;
        $complaint->save();

        // Sinkronkan tahap aktif, step, dan reset deadline SLA sesuai tahap yang dikirim (Asia/Jakarta)
        $facts = is_array($case->facts) ? $case->facts : [];
        $currentStep = ((int) ($facts['step'] ?? 0)) + 1;
        $facts['step'] = $currentStep;

        $case->facts = $facts;
        $case->current_stage = $stage;
        $case->deadline_at = $slaDueAt;
        $this->stateMachine->transition($case, 'sent');

        $existingEscalation = $case->escalations()
            ->where('stage', $stage)
            ->where('status', 'ready')
            ->orderByDesc('level')
            ->first();

        if ($existingEscalation) {
            $existingEscalation->recipient_name = $complaint->recipient_name ?: $existingEscalation->recipient_name;
            $existingEscalation->status = 'sent';
            $existingEscalation->sla_due_at = $slaDueAt;
            $existingEscalation->sent_at = $sentAt;
            $existingEscalation->save();
        } else {
            $nextLevel = ((int) $case->escalations()->max('level')) + 1;
            Escalation::query()->create([
                'dispute_case_id' => $case->id,
                'user_id' => $case->user_id,
                'stage' => $stage,
                'level' => $nextLevel,
                'recipient_name' => $complaint->recipient_name ?: $case->merchant_name,
                'status' => 'sent',
                'sla_due_at' => $slaDueAt,
                'sent_at' => $sentAt,
            ]);
        }

        // Catat ke sandbox outbox (simulasi, bukan kirim sungguhan)
        $this->outboxService->recordSent($case, $complaint, $sentAt, $slaDueAt);

        $stageHuman = CaseStateMachine::stageLabel($stage);

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('success', "Surat pengaduan versi {$complaint->version} tercatat terkirim (simulasi) ke {$complaint->recipient_name} ({$stageHuman}, balasan ditunggu sampai {$slaDueAt->translatedFormat('d M Y')}).");
    }

    public function escalate(Request $request, string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('escalate', $case);

        // Cegah melompati anak tangga ladder: eskalasi manual hanya boleh dari status 'sent'
        if ($case->status !== 'sent') {
            throw new InvalidTransitionException(
                'Eskalasi tahap berikutnya hanya diperbolehkan setelah surat tahap saat ini berstatus Terkirim (saat ini: '.CaseStateMachine::label($case->status).'). Tidak dapat melompati anak tangga eskalasi.',
                from: $case->status,
                to: 'escalate_ready',
            );
        }

        $nextStep = $this->outboxService->nextLadderStep($case);
        if ($nextStep === null) {
            throw new InvalidTransitionException(
                'Kasus sudah berada pada tahap eskalasi tertinggi dalam korpus aturan.',
                from: $case->status,
                to: 'escalate_ready',
            );
        }

        $result = $this->outboxService->prepareEscalation(
            $case,
            reason: 'Pengajuan eskalasi manual oleh pengguna.',
            prepareDraft: true,
        );

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('success', $result['message']);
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

    public function seedSamples(Request $request): RedirectResponse
    {
        $user = $request->user();
        $tz = (string) config('app.timezone', 'Asia/Jakarta');

        $samples = [
            [
                'title' => '[Contoh] Refund laptop rusak saat paket dibuka',
                'category' => 'refund_ecommerce',
                'rule_pack_slug' => 'refund-ecommerce',
                'status' => 'approval',
                'merchant_name' => 'Toko Elektronika Contoh (Fiktif)',
                'claim_amount' => 3500000,
                'current_stage' => 'merchant',
                'deadline_at' => now($tz)->addDays(5),
                'summary' => 'Data contoh: laptop diterima dengan layar retak dan penjual menolak pengembalian dana.',
                'facts' => [
                    'order_id' => 'CONTOH-INV-01',
                    'issue' => 'Barang rusak saat diterima',
                    'is_sample' => true,
                ],
                'citations' => [
                    ['rule_id' => 'R3', 'ref' => 'UU 8/1999 Pasal 4 huruf h'],
                    ['rule_id' => 'R4', 'ref' => 'UU 8/1999 Pasal 19'],
                ],
                'evidence' => [
                    ['kind' => 'receipt', 'title' => 'Nota Pembelian Contoh', 'raw_text' => 'CONTOH-INV-01 Rp3.500.000'],
                    ['kind' => 'photo', 'title' => 'Foto Layar Retak Contoh', 'raw_text' => 'Foto kondisi sudut layar retak.'],
                    ['kind' => 'chat', 'title' => 'Chat Penjual Contoh', 'raw_text' => 'Penjual menolak retur barang.'],
                ],
                'with_complaint' => true,
            ],
            [
                'title' => '[Contoh] Saldo terdebet ganda saat bayar QRIS',
                'category' => 'failed_debit',
                'rule_pack_slug' => 'transaksi-gagal-terdebet',
                'status' => 'sent',
                'merchant_name' => 'Bank Sinar Contoh (Fiktif)',
                'claim_amount' => 125000,
                'current_stage' => 'bank',
                'deadline_at' => now($tz)->addDays(2),
                'summary' => 'Data contoh: transaksi QRIS sempat timeout lalu terpotong dua kali di rekening.',
                'facts' => [
                    'reference_no' => 'CONTOH-QR-02',
                    'issue' => 'Saldo terdebet ganda',
                    'step' => 1,
                    'is_sample' => true,
                ],
                'citations' => [
                    ['rule_id' => 'R3', 'ref' => 'POJK 22/2023 tentang Pelindungan Konsumen dan Masyarakat di Sektor Jasa Keuangan'],
                    ['rule_id' => 'R4', 'ref' => 'PBI 23/6/PBI/2021 tentang Penyedia Jasa Pembayaran'],
                ],
                'evidence' => [
                    ['kind' => 'bank_statement', 'title' => 'Mutasi Rekening Contoh', 'raw_text' => 'Rekening ****1234 terdebet dua kali Rp125.000.'],
                    ['kind' => 'receipt', 'title' => 'Struk QRIS Contoh', 'raw_text' => 'Ref CONTOH-QR-02 status berhasil.'],
                    ['kind' => 'chat', 'title' => 'Tiket Pengaduan Bank Contoh', 'raw_text' => 'Laporan sudah diterima layanan pelanggan.'],
                ],
                'with_sent_complaint' => true,
            ],
            [
                'title' => '[Contoh] Pesanan sepatu belum dikirim lewat batas waktu',
                'category' => 'refund_ecommerce',
                'rule_pack_slug' => 'refund-ecommerce',
                'status' => 'need_evidence',
                'merchant_name' => 'Toko Sepatu Contoh (Fiktif)',
                'claim_amount' => 480000,
                'current_stage' => 'merchant',
                'deadline_at' => now($tz)->addDays(6),
                'summary' => 'Data contoh: pesanan belum dikirim 7 hari. Foto bukti belum ditambahkan sehingga perlu dilengkapi.',
                'facts' => [
                    'order_id' => 'CONTOH-ORD-03',
                    'issue' => 'Barang belum dikirim',
                    'is_sample' => true,
                ],
                'citations' => [
                    ['rule_id' => 'R5', 'ref' => 'PP 80/2019 tentang PMSE'],
                ],
                'evidence' => [
                    ['kind' => 'receipt', 'title' => 'Bukti Bayar Contoh', 'raw_text' => 'CONTOH-ORD-03 Rp480.000'],
                    ['kind' => 'chat', 'title' => 'Chat Penjual Contoh', 'raw_text' => 'Penjual belum memberikan nomor resi aktif.'],
                ],
            ],
        ];

        $createdCount = DB::transaction(function () use ($user, $tz, $samples): int {
            // Kunci baris user agar double-submit paralel tidak menggandakan kasus contoh
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $alreadyHasSamples = DisputeCase::withTrashed()
                ->where('user_id', $lockedUser->id)
                ->where(function ($q): void {
                    $q->where('facts->is_sample', true)
                        ->orWhere('title', 'like', '[Contoh]%');
                })
                ->exists();

            if ($alreadyHasSamples) {
                return 0;
            }

            $created = 0;
            $sentAtFixture = now($tz)->subDays(2);

            foreach ($samples as $sample) {
                $evidenceItems = $sample['evidence'];
                $withComplaint = ! empty($sample['with_complaint']);
                $withSentComplaint = ! empty($sample['with_sent_complaint']);
                unset($sample['evidence'], $sample['with_complaint'], $sample['with_sent_complaint']);

                $case = DisputeCase::query()->create(array_merge($sample, [
                    'user_id' => $lockedUser->id,
                    'case_number' => $this->generateCaseNumber(),
                    'currency' => 'IDR',
                ]));

                $evTitles = [];
                foreach ($evidenceItems as $idx => $ev) {
                    Evidence::query()->create([
                        'dispute_case_id' => $case->id,
                        'user_id' => $lockedUser->id,
                        'kind' => $ev['kind'],
                        'title' => $ev['title'],
                        'raw_text' => $ev['raw_text'],
                        'masked_text' => $ev['raw_text'],
                        'is_verified' => true,
                    ]);
                    $evTitles[] = '[B'.($idx + 1).'] '.$ev['title'];
                }

                if ($withComplaint || $withSentComplaint) {
                    $amountFmt = 'Rp'.number_format((int) $case->claim_amount, 0, ',', '.');
                    $refCode = (string) ($case->facts['order_id'] ?? $case->facts['reference_no'] ?? $case->case_number);
                    $ruleRefs = implode(' dan ', array_map(
                        static fn (array $c): string => "[{$c['rule_id']}]",
                        $case->citations ?? []
                    ));
                    $complaint = Complaint::query()->create([
                        'dispute_case_id' => $case->id,
                        'user_id' => $lockedUser->id,
                        'version' => 1,
                        'recipient_stage' => $case->current_stage,
                        'recipient_name' => $case->merchant_name,
                        'subject' => "Pengaduan {$refCode} — {$case->title}",
                        'body' => "Dengan hormat, saya menyampaikan pengaduan atas {$refCode} senilai {$amountFmt} merujuk {$ruleRefs}. Bukti pendukung terlampir: ".implode('; ', $evTitles).'.',
                        'status' => $withSentComplaint ? 'sent' : 'verified',
                        'citations' => $case->citations,
                        'llm_provider' => 'fallback',
                        'llm_model' => 'sample-template',
                        'latency_ms' => 10,
                        'sent_at' => $withSentComplaint ? $sentAtFixture : null,
                    ]);

                    $this->verifier->verify($complaint, persist: true);

                    if ($withSentComplaint) {
                        // Data contoh TIDAK boleh memalsukan persetujuan manusia: source='sample', consent_checked=false.
                        Approval::query()->create([
                            'dispute_case_id' => $case->id,
                            'complaint_id' => $complaint->id,
                            'user_id' => $lockedUser->id,
                            'decision' => 'approved',
                            'source' => Approval::SOURCE_SAMPLE,
                            'consent_checked' => false,
                            'consent_text' => null,
                            'notes' => 'Fixture data contoh — bukan persetujuan manusia.',
                            'decided_at' => $sentAtFixture,
                        ]);

                        Escalation::query()->create([
                            'dispute_case_id' => $case->id,
                            'user_id' => $lockedUser->id,
                            'stage' => $case->current_stage,
                            'level' => 1,
                            'recipient_name' => $case->merchant_name,
                            'status' => 'sent',
                            'sla_due_at' => $case->deadline_at,
                            'sent_at' => $sentAtFixture,
                            'metadata' => [
                                'is_sample' => true,
                                'is_simulated' => true,
                            ],
                        ]);

                        // Buat fixture OutboxMessage langsung (bukan lewat gerbang kirim nyata recordSent()).
                        $channel = in_array($complaint->recipient_stage, OutboxMessage::CHANNELS, true)
                            ? $complaint->recipient_stage
                            : 'merchant';
                        OutboxMessage::query()->create([
                            'dispute_case_id' => $case->id,
                            'complaint_id' => $complaint->id,
                            'user_id' => $lockedUser->id,
                            'channel' => $channel,
                            'recipient_name' => $complaint->recipient_name ?: $case->merchant_name,
                            'complaint_version' => (int) $complaint->version,
                            'subject' => (string) $complaint->subject,
                            'body_summary' => mb_substr(trim((string) preg_replace('/\s+/', ' ', (string) $complaint->body)), 0, 320),
                            'sla_due_at' => $case->deadline_at,
                            'sent_at' => $sentAtFixture,
                            'reply_status' => 'waiting',
                            'is_simulated' => true,
                        ]);
                    }
                }

                $created++;
            }

            return $created;
        });

        if ($createdCount === 0) {
            return redirect()
                ->route('dashboard')
                ->with('warning', 'Laporan contoh sudah pernah disalin ke akunmu.');
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "{$createdCount} laporan contoh (data fiktif) berhasil disalin ke akunmu untuk dicoba.");
    }

    public function destroy(string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('delete', $case);

        $case->delete();

        return redirect()
            ->route('cases.index')
            ->with('undo_case', $case->case_number)
            ->with('success', "Kasus {$case->case_number} dipindahkan ke arsip sementara.");
    }

    public function restore(string $caseNumber): RedirectResponse
    {
        $case = DisputeCase::withTrashed()->where('case_number', $caseNumber)->firstOrFail();
        Gate::authorize('restore', $case);

        $case->restore();

        return redirect()
            ->route('cases.index')
            ->with('success', "Kasus {$case->case_number} berhasil dipulihkan.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $numbers = array_filter((array) $request->input('case_numbers', []));
        if ($numbers === []) {
            return redirect()->route('cases.index')->with('warning', 'Tidak ada kasus yang dipilih.');
        }

        $cases = DisputeCase::query()
            ->ownedBy($request->user())
            ->whereIn('case_number', $numbers)
            ->get();

        foreach ($cases as $case) {
            Gate::authorize('delete', $case);
            $case->delete();
        }

        return redirect()
            ->route('cases.index')
            ->with('success', count($cases).' kasus berhasil dihapus sementara.');
    }

    private function findCase(string $caseNumber): DisputeCase
    {
        return DisputeCase::query()->where('case_number', $caseNumber)->firstOrFail();
    }

    private function generateCaseNumber(): string
    {
        $year = now((string) config('app.timezone', 'Asia/Jakarta'))->format('Y');
        $prefix = "HK-{$year}-";

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::select('SELECT pg_advisory_xact_lock(?)', [crc32("hakku-case-number-{$year}")]);
        }

        $existing = DisputeCase::withTrashed()
            ->where('case_number', 'like', $prefix.'%')
            ->pluck('case_number')
            ->map(static fn (string $num): int => (int) substr($num, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($existing + 1), 4, '0', STR_PAD_LEFT);
    }
}
