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
use App\Services\CaseStateMachine;
use App\Services\RulePackService;
use App\Services\Sandbox\OutboxService;
use App\Services\Verification\VerifierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $recoveredAmount = $cases->where('status', 'won')->sum('claim_amount');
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
                ];
            }
        }

        return view('dashboard', [
            'cases' => $cases,
            'stats' => [
                'recovered_amount' => $recoveredAmount,
                'active_count' => $activeCount,
                'urgent_count' => $urgentCases->count(),
                'verified_percent' => $verifiedPercent,
                'total_count' => $cases->count(),
            ],
            'statusCounts' => $statusCounts,
            'urgentCases' => $urgentCases->take(5),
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

        $case = DisputeCase::query()->create([
            'user_id' => $user->id,
            'case_number' => $caseNumber,
            'title' => $data['title'],
            'category' => $data['category'],
            'rule_pack_slug' => $slug,
            'status' => 'need_evidence',
            'merchant_name' => $data['merchant_name'],
            'claim_amount' => (int) $data['claim_amount'],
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
            ->with('success', "Kasus {$case->case_number} berhasil dibuat. Jalankan agen untuk menganalisis bukti dan menyusun draf.");
    }

    public function show(Request $request, string $caseNumber): View
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('view', $case);

        $case->load(['evidence' => fn ($q) => $q->orderBy('id'), 'complaints.approvals', 'approvals', 'escalations']);
        $latestComplaint = $case->complaints->first();
        $rulePack = $case->rule_pack_slug ? $this->rulePackService->find($case->rule_pack_slug) : null;

        // Peta sumber kutipan R.. dan bukti B.. untuk citation-chip di UI
        $rulesMap = [];
        foreach ($rulePack['rules'] ?? [] as $rule) {
            $id = strtoupper((string) ($rule['id'] ?? ''));
            if ($id !== '') {
                $rulesMap[$id] = [
                    'id' => $id,
                    'ref' => (string) ($rule['ref'] ?? ''),
                    'text' => (string) ($rule['text'] ?? ''),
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
                ->where('consent_checked', true)
                ->isNotEmpty()
            : false;

        $activeLadderStep = collect($rulePack['escalation_ladder'] ?? [])
            ->firstWhere('channel', $case->current_stage);
        $activeSlaDays = (int) ($activeLadderStep['sla_days'] ?? config('hakku.sla.default_days', 7));

        return view('cases.show', [
            'case' => $case,
            'latestComplaint' => $latestComplaint,
            'rulePack' => $rulePack,
            'rulesMap' => $rulesMap,
            'evidenceMap' => $evidenceMap,
            'hasPassingVerdict' => $hasPassingVerdict,
            'hasHumanApproval' => $hasHumanApproval,
            'activeSlaDays' => $activeSlaDays,
            'statusLabels' => CaseStateMachine::LABELS,
            'allowedTransitions' => $this->stateMachine->allowedFrom($case->status),
        ]);
    }

    public function run(Request $request, string $caseNumber, HakKuAgent $agent): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('run', $case);

        $result = $agent->run($case, fresh: (bool) $request->boolean('fresh'));

        $message = match ($result->status) {
            'approval' => "Agen selesai ({$result->stepsExecuted} langkah, {$result->totalMs} ms). Draf v{$result->complaint?->version} lolos verifikasi dan menunggu persetujuan Anda.",
            'need_evidence' => 'Agen berhenti: bukti wajib belum lengkap ('.implode(', ', $result->missingProofs).').',
            default => "Agen berhenti pada status penyusunan draf: {$result->stopReason}",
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
            ->with('warning', "Draf diperbarui menjadi v{$complaint->version}. Verdict lama tidak berlaku — wajib verifikasi ulang sebelum menyetujui.");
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
                ->with('success', "Draf v{$latest->version} LOLOS verifikasi independen (".count($verdict->citations_checked).' kutipan, '.count($verdict->evidence_refs_checked).' bukti).');
        }

        if ($case->status === 'approval') {
            $this->stateMachine->transition($case, 'drafting');
        }

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('error', "Draf v{$latest->version} DITOLAK verifier: ".count($verdict->blockers()).' blocker ditemukan.');
    }

    public function approve(ApproveComplaintRequest $request, string $caseNumber): RedirectResponse
    {
        $case = $this->findCase($caseNumber);
        Gate::authorize('approve', $case);

        if (! in_array($case->status, ['approval', 'escalate_ready'], true)) {
            throw new InvalidTransitionException(
                "Persetujuan hanya dapat diberikan saat kasus berstatus 'Menunggu Persetujuan' atau 'Siap Eskalasi' (saat ini: ".CaseStateMachine::label($case->status).').',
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
            ->with('success', "Persetujuan manusia tercatat untuk draf v{$complaint->version}. Anda kini dapat mengirim surat pengaduan.");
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
            ->with('warning', 'Draf ditolak dan dikembalikan ke tahap penyusunan draf.');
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

        if (! VerifierService::hasPassingVerdict($complaint)) {
            throw new InvalidTransitionException(
                "Pengiriman ditolak: draf v{$complaint->version} belum lulus verdict verifier.",
                from: $case->status,
                to: 'sent',
            );
        }

        $hasApproval = Approval::query()
            ->where('dispute_case_id', $case->id)
            ->where('complaint_id', $complaint->id)
            ->where('user_id', $case->user_id)
            ->where('decision', 'approved')
            ->where('consent_checked', true)
            ->exists();

        if (! $hasApproval) {
            throw new InvalidTransitionException(
                "Pengiriman ditolak: draf v{$complaint->version} belum memiliki persetujuan manusia dengan centang izin.",
                from: $case->status,
                to: 'sent',
            );
        }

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

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('success', "Surat pengaduan v{$complaint->version} berhasil dicatat ke sandbox outbox (SIMULASI) untuk {$complaint->recipient_name} (tahap ".strtoupper($stage).", SLA +{$stageSlaDays} hari).");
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
        $existing = DisputeCase::withTrashed()
            ->where('case_number', 'like', $prefix.'%')
            ->pluck('case_number')
            ->map(static fn (string $num): int => (int) substr($num, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($existing + 1), 4, '0', STR_PAD_LEFT);
    }
}
