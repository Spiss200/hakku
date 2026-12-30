<x-app-layout>
    <x-slot name="title">{{ $case->case_number }}</x-slot>
    <x-slot name="pageTitle">{{ $case->case_number }}</x-slot>
    <x-slot name="pageSubtitle">{{ $case->merchant_name ?: 'Penjual belum diisi' }} · Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</x-slot>

    @php
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $deadlineWib = $case->deadline_at?->copy()->setTimezone($tz);
        $verdictData = is_array($latestComplaint?->verification_result) ? $latestComplaint->verification_result : null;
        $verdictIssues = is_array($verdictData['issues'] ?? null) ? $verdictData['issues'] : [];
        $hasUnsentDraft = $latestComplaint && $latestComplaint->sent_at === null;
        $canApprove = in_array($case->status, ['approval', 'escalate_ready'], true) && $hasUnsentDraft && $hasPassingVerdict;
        $canSendOnly = $canApprove && $hasHumanApproval;
        $canReject = in_array($case->status, ['approval', 'escalate_ready'], true) && $hasUnsentDraft;

        $ladderSteps = $rulePack['escalation_ladder'] ?? [];
        $currentStageKey = (string) ($case->current_stage ?: 'merchant');
        $currentStageIdx = -1;
        foreach ($ladderSteps as $i => $stepItem) {
            if (($stepItem['channel'] ?? $stepItem['stage'] ?? null) === $currentStageKey) {
                $currentStageIdx = $i;
                break;
            }
        }
        $activeStepNum = $currentStageIdx >= 0
            ? $currentStageIdx + 1
            : (is_numeric($case->facts['step'] ?? null) ? (int) $case->facts['step'] : 1);
        $stageHeading = \App\Services\CaseStateMachine::stageHeading($currentStageKey, $activeStepNum);
        $stageLabel = \App\Services\CaseStateMachine::stageLabel($currentStageKey);
        $escalationBadgeText = match ($case->status) {
            'won' => "Selesai pada jalur: {$stageLabel}",
            'lost' => "Ditutup pada jalur: {$stageLabel}",
            default => "Jalur eskalasi · {$stageHeading}",
        };
        $statusSentence = \App\Services\CaseStateMachine::sentence((string) $case->status);
        $hasNextStage = isset($ladderSteps[$currentStageIdx + 1]);
        $canEscalate = $case->status === 'sent' && $hasNextStage;

        $needsDraftOpen = in_array($case->status, ['approval', 'escalate_ready', 'drafting'], true) || ($latestComplaint !== null && !in_array($case->status, ['won', 'lost'], true));
        $needsEvidenceOpen = $case->status === 'need_evidence';
        $needsLadderOpen = in_array($case->status, ['sent', 'escalate_ready'], true);
    @endphp

    <div class="space-y-6 pb-20 md:pb-0" x-data="hakkuDraftProgress">
        {{-- Rail progres horizontal 7 tahap (H14.4) --}}
        @php
            $progressStages = [
                ['key' => 'need_evidence', 'label' => 'Bukti'],
                ['key' => 'drafting', 'label' => 'Susun'],
                ['key' => 'approval', 'label' => 'Setuju'],
                ['key' => 'sent', 'label' => 'Kirim'],
                ['key' => 'escalate_ready', 'label' => 'Naik'],
                ['key' => 'won', 'label' => 'Kembali'],
                ['key' => 'lost', 'label' => 'Tutup'],
            ];
            $stageOrder = [
                'need_evidence' => 0,
                'drafting' => 1,
                'approval' => 2,
                'sent' => 3,
                'escalate_ready' => 4,
                'won' => 5,
                'lost' => 6,
            ];
            $activeStagePos = $stageOrder[$case->status] ?? 0;
            $isDeadlineOverdue = $deadlineWib && $deadlineWib->isPast() && !in_array($case->status, ['won', 'lost'], true);
        @endphp

        <nav aria-label="Progres berkas 7 tahap" class="surface-l1 px-4 py-3.5" x-data="{ showAllSteps: false }">
            <div class="flex items-center justify-between gap-2 mb-2.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill bg-deep text-brass3 font-mono text-[11px] font-bold tabular-nums whitespace-nowrap">
                    Status berkas {{ $activeStagePos + 1 }}/7
                </span>
                <span class="hidden sm:inline text-xs font-medium text-ink2">
                    {{ \App\Services\CaseStateMachine::label($case->status) }}
                </span>
                <button
                    type="button"
                    @click="showAllSteps = !showAllSteps"
                    class="sm:hidden min-h-[44px] inline-flex items-center whitespace-nowrap px-2.5 text-xs font-semibold text-brass hover:underline"
                    x-text="showAllSteps ? 'Tutup daftar' : 'Lihat 7 tahap'"
                >Lihat 7 tahap</button>
            </div>

            {{-- Desktop (>=640px) & expanded mobile: daftar 7 tahap lengkap dengan label jelas (tidak terpotong "N...") --}}
            <div class="hidden sm:block hakku-scroll-fade overflow-x-auto">
                <ol class="flex items-center justify-between gap-2 min-w-[540px] px-1">
                    @foreach ($progressStages as $idx => $ps)
                        @php
                            $isCurrent = $ps['key'] === $case->status;
                            $isDone = $idx < $activeStagePos && !($case->status === 'lost' && $ps['key'] === 'won');
                        @endphp
                        <li class="flex-1 flex items-center gap-2 min-w-0" @if($isCurrent) aria-current="step" @endif>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="w-6 h-6 rounded-pill text-[11px] font-mono font-bold tabular-nums flex items-center justify-center border transition-colors duration-180 ease-hakku-standard {{ $isCurrent ? 'hakku-rail-active bg-deep text-brass3 border-brass2' : ($isDone ? 'hakku-rail-step bg-emerald text-white border-emerald' : 'bg-card2 text-ink3 border-line') }}" @if($isDone) style="animation-delay: {{ $idx * 70 }}ms;" @endif>
                                    @if ($isDone)
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        {{ $idx + 1 }}
                                    @endif
                                </span>
                                <span class="text-xs whitespace-nowrap {{ $isCurrent ? 'font-bold text-ink' : ($isDone ? 'font-medium text-emerald' : 'text-ink3') }}">
                                    {{ $ps['label'] }}
                                </span>
                            </div>
                            @if (!$loop->last)
                                <span class="flex-1 h-[2px] rounded-pill origin-left {{ $isDone ? 'hakku-rail-step bg-emerald/60' : 'bg-line2' }}" @if($isDone) style="animation-delay: {{ ($idx * 70) + 35 }}ms;" @endif aria-hidden="true"></span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Mobile ringkas: 7 strip progress + daftar vertikal bila dibuka --}}
            <div class="sm:hidden space-y-2">
                <div class="flex items-center gap-1" role="progressbar" aria-valuenow="{{ $activeStagePos + 1 }}" aria-valuemin="1" aria-valuemax="7" aria-label="Status berkas {{ $activeStagePos + 1 }} dari 7">
                    @foreach ($progressStages as $idx => $ps)
                        @php
                            $isCurrent = $ps['key'] === $case->status;
                            $isDone = $idx < $activeStagePos && !($case->status === 'lost' && $ps['key'] === 'won');
                        @endphp
                        <span class="h-2 flex-1 rounded-pill {{ $isDone ? 'bg-emerald' : ($isCurrent ? ($case->status === 'lost' ? 'bg-red' : 'bg-deep') : 'bg-line2') }}"></span>
                    @endforeach
                </div>
                <ol x-show="showAllSteps" x-cloak class="space-y-1.5 pt-2 border-t border-hairline text-xs">
                    @foreach ($progressStages as $idx => $ps)
                        @php
                            $isCurrent = $ps['key'] === $case->status;
                            $isDone = $idx < $activeStagePos && !($case->status === 'lost' && $ps['key'] === 'won');
                        @endphp
                        <li class="flex items-center gap-2 {{ $isCurrent ? 'font-bold text-ink' : ($isDone ? 'text-emerald' : 'text-ink3') }}">
                            <span class="font-mono tabular-nums w-4">{{ $idx + 1 }}.</span>
                            <span>{{ $ps['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </nav>

        {{-- Ringkasan atas: maks. 2 badge + judul editorial + metadata 3 kolom + 1 CTA utama --}}
        <section class="surface-l1 p-5 sm:p-7 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div class="space-y-2.5 min-w-0 flex-1">
                    {{-- Maksimal 2 badge terlihat di header (Status berkas + Jalur eskalasi) --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge-status :status="$case->status" size="md" />
                        <span class="inline-flex items-center px-3 py-1.5 rounded-pill border border-line bg-paper2/80 text-xs font-medium text-ink2 whitespace-nowrap">
                            {{ $escalationBadgeText }}
                        </span>
                    </div>

                    <h2 class="font-display text-2xl sm:text-h1 font-semibold text-ink letterpress break-words">
                        {{ $case->title }}
                    </h2>

                    <p class="text-body text-ink2 leading-relaxed max-w-2xl">
                        {{ $statusSentence }}
                    </p>
                </div>

                {{-- Satu tombol aksi utama sesuai status (di mobile disembunyikan bila sticky bottom bar aktif agar tidak dobel!) --}}
                @php $hasMobileStickyCta = $canSendOnly || $canApprove || $needsEvidenceOpen || $canEscalate; @endphp
                <div class="{{ $hasMobileStickyCta ? 'hidden md:flex' : 'flex' }} flex-wrap items-center gap-2 shrink-0 lg:pt-1">
                    @if ($canSendOnly)
                        <form method="POST" action="{{ route('cases.send', $case->case_number) }}">
                            @csrf
                            <button type="submit" class="hakku-btn-primary min-h-[44px] px-5 py-2.5 rounded-ctrl bg-emerald text-white text-sm font-semibold hover:opacity-90 shadow-soft">
                                Kirim surat
                            </button>
                        </form>
                    @elseif ($canApprove)
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'approve-modal')"
                            class="hakku-btn-primary min-h-[44px] px-5 py-2.5 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft"
                        >
                            Setujui &amp; Kirim
                        </button>
                    @elseif ($needsEvidenceOpen)
                        <a
                            href="#panel-bukti"
                            @click="document.getElementById('panel-bukti').open = true"
                            class="hakku-btn-primary inline-flex items-center min-h-[44px] px-5 py-2.5 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft"
                        >
                            Lengkapi bukti
                        </a>
                    @elseif ($canEscalate)
                        <form method="POST" action="{{ route('cases.escalate', $case->case_number) }}">
                            @csrf
                            <button type="submit" class="hakku-btn-primary min-h-[44px] px-5 py-2.5 rounded-ctrl bg-plum text-white text-sm font-semibold hover:opacity-90 shadow-soft">
                                Teruskan ke pihak lebih tinggi
                            </button>
                        </form>
                    @elseif (in_array($case->status, ['drafting', 'escalate_ready'], true) || ($case->status === 'approval' && !$hasUnsentDraft))
                        <form method="POST" action="{{ route('cases.run', $case->case_number) }}" @submit="start()">
                            @csrf
                            <button type="submit" :disabled="isDrafting" class="hakku-btn-primary min-h-[44px] px-5 py-2.5 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft disabled:opacity-70">
                                <span x-show="!isDrafting">Susun surat bantuan</span>
                                <span x-show="isDrafting" x-cloak x-text="currentLabel">Menyusun surat…</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Metadata berkas ala dossier resmi (termasuk tanggal transaksi vs tanggal pengaduan H20.2) --}}
            @php
                $txDateObj = $case->transaction_date;
                $cmpDateObj = $case->complaint_date;
                $txDateFallback = !$txDateObj && !empty($case->facts['transaction_date']) ? $case->facts['transaction_date'] : null;
            @endphp
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-4 border-t border-hairline">
                <div>
                    <dt class="text-label uppercase text-ink3">Pihak dituju</dt>
                    <dd class="text-sm font-semibold text-ink mt-1">{{ $case->merchant_name ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-label uppercase text-ink3">Jumlah uang yang diminta</dt>
                    <dd class="font-mono text-base font-bold text-ink tabular-nums mt-1">Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="text-label uppercase text-ink3">Tanggal transaksi / aduan</dt>
                    <dd class="font-mono text-xs text-ink2 tabular-nums mt-1 space-y-0.5">
                        <span class="block">Transaksi: {{ $txDateObj ? $txDateObj->copy()->setTimezone($tz)->translatedFormat('d M Y') : ($txDateFallback ?: '-') }}</span>
                        <span class="block">Pengaduan: {{ $cmpDateObj ? $cmpDateObj->copy()->setTimezone($tz)->translatedFormat('d M Y') : '-' }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-label uppercase text-ink3">Batas balasan</dt>
                    <dd class="font-mono text-sm tabular-nums mt-1 {{ $isDeadlineOverdue ? 'text-red font-semibold' : 'text-ink2' }}">
                        @if ($deadlineWib && !in_array($case->status, ['won', 'lost'], true))
                            Balasan ditunggu sampai {{ $deadlineWib->translatedFormat('d M Y') }}{{ $isDeadlineOverdue ? ' (Sudah lewat)' : '' }}
                        @else
                            {{ $case->status === 'won' ? 'Selesai — dana kembali' : ($case->status === 'lost' ? 'Ditutup' : 'Belum dijadwalkan') }}
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        {{-- U9 — Skeleton shimmer berbentuk surat saat agen sedang menyusun --}}
        <x-draft-skeleton x-show="isDrafting" x-cloak />

        {{-- Hasil akhir bila menang --}}
        @if ($case->status === 'won' && !empty($case->facts['recovered_amount']))
            <section class="bg-emerald/10 border border-emerald/35 rounded-hakku p-4 text-sm text-ink flex flex-wrap items-center justify-between gap-2">
                <p>
                    <span class="font-semibold text-emerald">Selesai — dana kembali</span>
                    @if (!empty($case->facts['simulated_reply']['is_simulated']))
                        <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber/20 text-amber ml-1">Simulasi</span>
                    @endif
                    — uang kembali tercatat:
                </p>
                <span class="font-mono font-bold text-emerald text-base">
                    Rp{{ number_format((int) $case->facts['recovered_amount'], 0, ',', '.') }}
                </span>
            </section>
        @endif

        {{-- Simulasi Balasan Penerima saat status Terkirim --}}
        @if ($case->status === 'sent')
            <section class="bg-card2 border border-amber/35 rounded-hakku p-4 sm:p-5 shadow-soft flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber text-white">SIMULASI</span>
                        <h3 class="text-sm font-semibold text-ink">Coba balasan penerima</h3>
                    </div>
                    <p class="text-xs text-ink2">
                        Hanya percobaan demo, bukan balasan nyata. Pilih hasil untuk melihat langkah berikutnya.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                        @csrf
                        <input type="hidden" name="outcome" value="ok">
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald text-white text-xs font-semibold hover:opacity-90 transition-colors">
                            Dana kembali
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                        @csrf
                        <input type="hidden" name="outcome" value="no">
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl border border-red/35 bg-red/10 text-red text-xs font-semibold hover:bg-red/20 transition-colors">
                            Ditolak
                        </button>
                    </form>
                </div>
            </section>
        @endif

        {{-- Bukti kurang banner bila need_evidence --}}
        @if (!empty($case->facts['missing_proofs']))
            <section class="bg-amber/10 border border-amber/35 rounded-hakku p-4 text-sm text-ink">
                <p class="font-semibold text-amber">Bukti belum lengkap</p>
                <p class="text-xs text-ink2 mt-1">
                    Tambahkan bukti berikut agar surat bisa disusun dan dicek:
                    <span class="font-mono font-semibold text-ink">{{ implode(', ', (array) $case->facts['missing_proofs']) }}</span>
                </p>
            </section>
        @endif

        {{-- H18.6 — Lima kartu menu detail kasus (grid 2 kolom desktop, 1 kolom mobile) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start" data-case-menu-grid="true">
        {{-- Panel utama 1: Surat Pengaduan & Persetujuan --}}
        @if ($latestComplaint)
            <details class="lg:col-span-2 surface-l1 group" @if($needsDraftOpen) open @endif>
                <summary class="px-4 sm:px-5 py-4 cursor-pointer list-none flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5 sm:gap-3 min-h-[44px]">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-brass flex items-center justify-center shrink-0" aria-hidden="true">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h3 class="font-display text-lg font-semibold text-ink whitespace-nowrap">
                                Surat pengaduan
                            </h3>
                            <p class="text-xs mt-0.5 {{ $hasPassingVerdict ? 'text-emerald font-medium' : 'text-red font-medium' }}">
                                {{ $hasPassingVerdict ? 'Sudah dicek — aman dikirim' : 'Belum bisa dikirim — ada yang perlu diperbaiki' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto justify-between sm:justify-end pt-1 sm:pt-0 border-t sm:border-t-0 border-hairline">
                        <span class="px-2.5 py-0.5 rounded-pill font-mono text-[11px] font-semibold tabular-nums border {{ $hasPassingVerdict ? 'bg-success-muted text-success-fg border-success-fg/25' : 'bg-danger-muted text-danger-fg border-danger-fg/25' }}">
                            v{{ $latestComplaint->version }} · {{ $hasPassingVerdict ? 'Aman' : 'Perlu cek' }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-pill border border-line bg-card2 text-xs font-medium text-ink2 group-open:hidden">Buka</span>
                        <span class="hidden items-center px-2.5 py-1 rounded-pill border border-line bg-card2 text-xs font-medium text-ink2 group-open:inline-flex">Tutup</span>
                    </div>
                </summary>

                <div class="px-5 pb-5 pt-2 border-t border-line2 space-y-5">
                    {{-- Status Pemeriksaan Jujur + Segel Kuningan --}}
                    <div class="rounded-ctrl border p-4 {{ $hasPassingVerdict ? 'bg-emerald/10 border-emerald/35' : 'bg-red/10 border-red/35' }}">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start sm:items-center gap-3.5">
                                @if ($hasPassingVerdict)
                                    <x-brass-seal :compact="true" label="Sudah dicek — aman dikirim" />
                                @endif
                                <div>
                                    <p class="text-sm font-semibold {{ $hasPassingVerdict ? 'text-emerald' : 'text-red' }}">
                                        {{ $hasPassingVerdict ? 'Sudah dicek — aman dikirim' : 'Belum bisa dikirim — ada yang perlu diperbaiki' }}
                                    </p>
                                    <p class="text-xs text-ink2 mt-0.5">
                                        @if ($hasPassingVerdict)
                                            Semua dasar hukum, bukti kamu, dan keamanan data pada surat ini sudah diperiksa.
                                        @else
                                            Perbaiki bagian yang bermasalah lalu tekan Cek ulang sebelum mengirim surat.
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('cases.verify', $case->case_number) }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="min-h-[44px] px-4 py-2 rounded-ctrl border border-ink/20 bg-card text-xs font-semibold text-ink hover:bg-paper2 transition-colors duration-150">
                                    Cek ulang
                                </button>
                            </form>
                        </div>

                        @if (!empty($verdictIssues))
                            <ul class="mt-3 pt-3 border-t border-line2 space-y-1.5">
                                @foreach ($verdictIssues as $issue)
                                    <li class="text-xs text-ink flex items-start gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full mt-1.5 shrink-0 {{ ($issue['severity'] ?? '') === 'blocker' ? 'bg-red' : 'bg-amber' }}"></span>
                                        <span>{{ $issue['message'] ?? '' }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Isi Surat dengan chip kutipan --}}
                    <x-letter
                        :subject="$latestComplaint->subject"
                        :body="$latestComplaint->body"
                        :recipientName="$latestComplaint->recipient_name ?: ($case->merchant_name ?: '-')"
                        :recipientStage="$latestComplaint->recipient_stage ?: $currentStageKey"
                        :version="$latestComplaint->version"
                        :rulesMap="$rulesMap"
                        :evidenceMap="$evidenceMap"
                    />

                    {{-- Aksi Surat --}}
                    <div class="bg-card2 border border-line rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="text-xs text-ink2 space-y-0.5">
                            <p class="font-semibold text-ink text-sm">
                                {{ $case->status === 'escalate_ready' ? 'Tinjau & setujui surat naik tingkat' : 'Keputusan kamu' }}
                            </p>
                            <p>
                                Tujuan: <strong class="text-ink">{{ $stageLabel }}</strong> ·
                                Waktu tunggu: <strong class="font-mono text-ink">{{ $activeSlaLabel }}</strong> ·
                                Jumlah: <strong class="font-mono text-ink">Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</strong>
                            </p>
                            @if (!$canApprove && $hasUnsentDraft && !$hasPassingVerdict)
                                <p class="text-red font-medium">
                                    Surat belum bisa dikirim sampai pemeriksaan menyatakan aman.
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a
                                href="{{ route('cases.print', [$case->case_number, $latestComplaint->version]) }}"
                                class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-line bg-card text-xs sm:text-sm font-medium text-ink2 hover:bg-paper2 hover:text-ink transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
                            >
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                Cetak surat
                            </a>
                            @if ($hasUnsentDraft)
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal', 'edit-draft-modal')"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card text-xs sm:text-sm font-semibold text-ink hover:bg-paper2 transition-colors"
                                >
                                    Edit surat
                                </button>
                            @endif

                            @if ($canReject)
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal', 'reject-modal')"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border border-red/35 bg-red/10 text-xs sm:text-sm font-semibold text-red hover:bg-red/20 transition-colors"
                                >
                                    Tolak
                                </button>
                            @endif

                            @if ($canSendOnly)
                                <form method="POST" action="{{ route('cases.send', $case->case_number) }}">
                                    @csrf
                                    <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald text-white text-xs sm:text-sm font-semibold hover:opacity-90 shadow-soft transition-colors">
                                        Kirim surat
                                    </button>
                                </form>
                            @elseif ($canApprove)
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal', 'approve-modal')"
                                    class="min-h-[44px] px-4 py-2 rounded-xl bg-deep text-brass3 text-xs sm:text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors"
                                >
                                    Setujui &amp; Kirim
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </details>
        @else
            <section class="lg:col-span-2 surface-l1 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-brass flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>
                    </span>
                    <div>
                        <h3 class="font-display text-base font-semibold text-ink">Surat pengaduan</h3>
                        <p class="text-sm text-ink2 mt-0.5">
                            Belum ada surat. Lengkapi bukti lalu tekan <strong>Susun surat bantuan</strong>.
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('cases.run', $case->case_number) }}" @submit="start()" class="shrink-0">
                    @csrf
                    <button type="submit" :disabled="isDrafting" class="hakku-btn-primary active:scale-[0.98] min-h-[44px] px-4 py-2 rounded-ctrl border border-line bg-card2 text-sm font-semibold text-ink hover:bg-paper2 disabled:opacity-70">
                        <span x-show="!isDrafting">Susun surat bantuan</span>
                        <span x-show="isDrafting" x-cloak x-text="currentLabel">Menyusun surat…</span>
                    </button>
                </form>
            </section>
        @endif

        {{-- Panel lipat 2: Jalur pengaduan & batas waktu --}}
        <details class="surface-l1 group" @if($needsLadderOpen) open @endif>
            <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-3 min-h-[44px]">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-plum flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19h16M7 15l4-4 3 3 5-6"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="font-display text-base font-semibold text-ink">Jalur pengaduan &amp; batas waktu</h3>
                        <p class="text-xs text-ink3 truncate">Urutan pihak pada jalur eskalasi</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2.5 py-0.5 rounded-pill bg-bg-inset border border-border-default font-mono text-[11px] font-semibold tabular-nums text-fg-muted">
                        {{ count($ladderSteps) }} jalur
                    </span>
                    <span class="text-xs font-medium text-ink3 group-open:hidden">Buka</span>
                    <span class="text-xs font-medium text-ink3 hidden group-open:inline">Tutup</span>
                </div>
            </summary>
            <div class="px-5 pb-5 border-t border-line2 pt-4">
                <x-escalation-ladder
                    :ladder="$rulePack['escalation_ladder'] ?? []"
                    :currentStage="$currentStageKey"
                    :escalations="$case->escalations"
                    class="border-0 shadow-none p-0 bg-transparent"
                />
            </div>
        </details>

        {{-- Panel lipat 3: Kronologi & Bukti --}}
        <details id="panel-bukti" class="surface-l1 group" @if($needsEvidenceOpen) open @endif>
            <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-3 min-h-[44px]">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-indigo flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="font-display text-base font-semibold text-ink">Kronologi &amp; bukti</h3>
                        <p class="text-xs text-ink3 truncate">Cerita kejadian dan dokumen pendukung</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2.5 py-0.5 rounded-pill bg-bg-inset border border-border-default font-mono text-[11px] font-semibold tabular-nums text-fg-muted">
                        {{ $case->evidence->count() }} berkas
                    </span>
                    <span class="text-xs font-medium text-ink3 group-open:hidden">Buka</span>
                    <span class="text-xs font-medium text-ink3 hidden group-open:inline">Tutup</span>
                </div>
            </summary>

            <div class="px-5 pb-5 border-t border-line2 pt-4 space-y-6">
                <div class="p-4 rounded-xl bg-card2 border border-line2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-1">Cerita kejadian</h4>
                    <p class="text-sm text-ink2 leading-relaxed whitespace-pre-line">{{ $case->summary ?: 'Belum ada kronologi.' }}</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-4">
                        @if ($case->evidence->isEmpty())
                            <x-empty-state
                                title="Belum ada bukti terlampir"
                                message="Tambahkan struk, tangkapan chat, foto barang, atau mutasi bank agar surat bisa dicek dengan lengkap."
                            />
                        @else
                            @foreach ($case->evidence->values() as $idx => $ev)
                                <x-evidence-card :evidence="$ev" :label="'B'.($idx + 1)" :caseNumber="$case->case_number" />
                            @endforeach
                        @endif
                    </div>

                    <aside class="bg-card2 border border-line rounded-hakku p-4 h-fit">
                        <h4 class="font-display text-base font-semibold text-ink mb-1">Tambah bukti</h4>
                        <p class="text-xs text-ink3 mb-3">Disimpan privat dan hanya bisa dibuka oleh kamu.</p>

                        <form method="POST" action="{{ route('evidence.store', $case->case_number) }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <div>
                                <label for="ev-kind" class="block text-xs font-medium text-ink2 mb-1">Jenis bukti *</label>
                                <select id="ev-kind" name="kind" required class="w-full min-h-[44px] rounded-xl border-line bg-card text-sm text-ink focus:border-brass focus:ring-brass">
                                    <option value="receipt">Struk / Nota</option>
                                    <option value="chat">Tangkapan chat</option>
                                    <option value="photo">Foto barang</option>
                                    <option value="bank_statement">Mutasi bank</option>
                                    <option value="invoice">Tagihan / Invoice</option>
                                </select>
                            </div>
                            <div>
                                <label for="ev-title" class="block text-xs font-medium text-ink2 mb-1">Nama bukti *</label>
                                <input id="ev-title" name="title" type="text" required placeholder="Contoh: Foto paket rusak" class="w-full min-h-[44px] rounded-xl border-line bg-card text-sm text-ink focus:border-brass focus:ring-brass">
                            </div>
                            <div>
                                <label for="ev-text" class="block text-xs font-medium text-ink2 mb-1">Isi bukti (tempel teksnya)</label>
                                <textarea id="ev-text" name="raw_text" rows="3" placeholder="Tempel teks bukti contoh..." class="w-full rounded-xl border-line bg-card font-mono text-xs text-ink focus:border-brass focus:ring-brass"></textarea>
                            </div>
                            <div>
                                <label for="ev-file" class="block text-xs font-medium text-ink2 mb-1">Berkas (opsional, maks. 5 MB)</label>
                                <input id="ev-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.txt" class="w-full min-h-[44px] text-xs text-ink2 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-deep file:text-brass3">
                            </div>
                            <button type="submit" class="w-full min-h-[44px] py-2.5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                                Simpan bukti
                            </button>
                        </form>
                    </aside>
                </div>
            </div>
        </details>

        {{-- Panel lipat 4: Riwayat persetujuan & versi surat --}}
        <details class="surface-l1 group">
            <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-3 min-h-[44px]">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-emerald flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="font-display text-base font-semibold text-ink">Riwayat persetujuan &amp; versi surat</h3>
                        <p class="text-xs text-ink3 truncate">Catatan keputusan manusia &amp; perubahan versi</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2.5 py-0.5 rounded-pill bg-bg-inset border border-border-default font-mono text-[11px] font-semibold tabular-nums text-fg-muted">
                        {{ $case->approvals->count() }} catatan
                    </span>
                    <span class="text-xs font-medium text-ink3 group-open:hidden">Buka</span>
                    <span class="text-xs font-medium text-ink3 hidden group-open:inline">Tutup</span>
                </div>
            </summary>
            <div class="px-5 pb-5 border-t border-line2 pt-4 space-y-4">
                @if ($case->approvals->isEmpty() && $case->complaints->count() <= 1)
                    <p class="text-xs text-ink3">Belum ada catatan persetujuan atau perubahan versi surat.</p>
                @endif
                @if ($case->approvals->isNotEmpty())
                    <ul class="space-y-2.5">
                        @foreach ($case->approvals->sortByDesc('created_at') as $approval)
                            <li class="p-3 rounded-xl border border-line2 bg-card2 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold uppercase {{ $approval->decision === 'approved' ? 'text-emerald' : 'text-red' }}">
                                        {{ $approval->decision === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                    </span>
                                    <span class="font-mono text-ink3">
                                        {{ $approval->decided_at?->copy()->setTimezone($tz)->translatedFormat('d M Y H:i') }} WIB
                                    </span>
                                </div>
                                @if ($approval->consent_text)
                                    <p class="text-ink2 italic">"{{ $approval->consent_text }}"</p>
                                @endif
                                @if ($approval->notes)
                                    <p class="text-ink2">Catatan: {{ $approval->notes }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($case->complaints->count() > 1)
                    <div class="pt-3 border-t border-line2">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Semua versi surat</h4>
                        <ul class="space-y-1.5 text-xs">
                            @foreach ($case->complaints->sortByDesc('version') as $cmp)
                                <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg bg-paper2/60 border border-line2">
                                    <span class="font-mono font-semibold text-ink">versi {{ $cmp->version }} · {{ \App\Services\CaseStateMachine::stageLabel((string) $cmp->recipient_stage) }}</span>
                                    <span class="{{ $cmp->is_verified ? 'text-emerald' : 'text-ink3' }}">
                                        {{ $cmp->is_verified ? 'Sudah dicek' : 'Belum dicek ulang' }}
                                        @if ($cmp->sent_at)
                                            · dikirim {{ $cmp->sent_at->copy()->setTimezone($tz)->translatedFormat('d M Y') }}
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </details>

        {{-- Panel lipat 5: Lihat detail teknis (kalem/sekunder, TETAP ada & bisa dibuka) --}}
        <details class="rounded-card border border-line2 bg-card2/75 group">
            <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-3 min-h-[44px] text-ink2 hover:text-ink transition-colors duration-150">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-ctrl bg-paper2 border border-line2 text-ink3 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="font-display text-base font-medium text-ink2">Lihat detail teknis</h3>
                        <p class="text-xs text-ink3 truncate">Riwayat kerja AI, provider, versi, kode pemeriksaan</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2.5 py-0.5 rounded-pill bg-paper2 border border-line2 font-mono text-[11px] font-medium tabular-nums text-ink3">
                        {{ count(is_array($case->tool_log) ? $case->tool_log : []) }} langkah
                    </span>
                    <span class="text-xs font-medium text-ink3 group-open:hidden">Buka</span>
                    <span class="text-xs font-medium text-ink3 hidden group-open:inline">Tutup</span>
                </div>
            </summary>

            <div class="px-5 pb-5 border-t border-line2 pt-4 space-y-5">
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 rounded-xl bg-card2 border border-line2 text-xs">
                    <div>
                        <dt class="text-ink3">Nomor laporan</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">{{ $case->case_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink3">Versi surat</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">{{ $latestComplaint ? 'v'.$latestComplaint->version : '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink3">Provider penyusun</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">{{ $latestComplaint?->llm_provider ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink3">Model / latensi</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">
                            {{ $latestComplaint?->llm_model ?? '-' }}
                            @if ($latestComplaint?->latency_ms)
                                ({{ $latestComplaint->latency_ms }} ms)
                            @endif
                        </dd>
                    </div>
                </dl>

                @if (!empty($verdictIssues))
                    <div class="p-4 rounded-xl bg-paper2/60 border border-line2 space-y-2">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-ink3">Kode pemeriksaan surat</h4>
                        <ul class="space-y-1.5">
                            @foreach ($verdictIssues as $issue)
                                <li class="text-xs flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded {{ ($issue['severity'] ?? '') === 'blocker' ? 'bg-red text-white' : 'bg-amber text-white' }}">
                                        {{ $issue['code'] ?? 'issue' }}
                                    </span>
                                    <span class="text-ink2">{{ $issue['message'] ?? '' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <x-agent-log :logs="$case->tool_log ?? []" />

                {{-- H20.3 — URL sumber resmi untuk setiap kutipan yang dipakai surat --}}
                @php
                    $usedRuleIds = [];
                    foreach ((array) ($latestComplaint?->citations ?? $case->citations ?? []) as $cit) {
                        $rid = strtoupper((string) ($cit['rule_id'] ?? ''));
                        if ($rid !== '' && isset($rulesMap[$rid])) {
                            $usedRuleIds[$rid] = $rulesMap[$rid];
                        }
                    }
                @endphp
                @if (!empty($usedRuleIds))
                    <div class="p-4 rounded-xl bg-paper2/60 border border-line2 space-y-2.5">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-ink3">Sumber resmi kutipan surat</h4>
                        <ul class="space-y-2 text-xs">
                            @foreach ($usedRuleIds as $uRule)
                                <li class="p-3 rounded-lg bg-card border border-line2 space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-ink">
                                            <span class="font-mono text-indigo">[{{ $uRule['id'] }}]</span>
                                            {{ $uRule['ref'] }}
                                        </span>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-pill border {{ $uRule['is_verbatim'] ? 'bg-emerald/10 text-emerald border-emerald/30' : 'bg-amber/15 text-amber border-amber/30' }}">
                                            {{ $uRule['is_verbatim'] ? 'Kutipan resmi' : 'Ringkasan internal' }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($uRule['sources'] ?? [] as $src)
                                            <a
                                                href="{{ $src['deep_link'] ?? $src['url'] }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                aria-label="Buka {{ $uRule['ref'] }} di {{ $src['institution'] ?? 'sumber resmi' }} (tab baru)"
                                                class="min-h-[44px] sm:min-h-[32px] inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-line bg-card2 text-[11px] font-medium text-ink hover:border-brass/50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
                                            >
                                                <span>{{ $src['institution'] ?? 'Sumber resmi' }}</span>
                                                <svg class="w-3.5 h-3.5 text-brass shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/></svg>
                                            </a>
                                        @endforeach
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-line2">
                    <p class="text-[11px] text-ink3">
                        Dasar hukum aktif: <span class="font-mono">{{ $rulePack['slug'] ?? '-' }}</span> (status kutipan per aturan ditampilkan pada panel sumber).
                    </p>
                    <form method="POST" action="{{ route('cases.run', $case->case_number) }}" @submit="start()">
                        @csrf
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-ctrl border border-line bg-card2 text-xs font-semibold text-ink hover:bg-paper2 transition-colors duration-150">
                            Susun surat bantuan ulang
                        </button>
                    </form>
                </div>
            </div>
        </details>
        </div>{{-- /case-menu-grid --}}

        {{-- Sticky Bottom Primary Action on Mobile (< 768px) --}}
        @if ($canSendOnly || $canApprove || $needsEvidenceOpen || $canEscalate)
            <div class="md:hidden fixed bottom-0 inset-x-0 z-20 bg-paper/95 border-t border-line px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))]">
                @if ($canSendOnly)
                    <form method="POST" action="{{ route('cases.send', $case->case_number) }}">
                        @csrf
                        <button type="submit" class="w-full min-h-[44px] rounded-ctrl bg-emerald text-white text-sm font-semibold shadow-soft">
                            Kirim surat
                        </button>
                    </form>
                @elseif ($canApprove)
                    <button type="button" @click="$dispatch('open-modal', 'approve-modal')" class="w-full min-h-[44px] rounded-ctrl bg-deep text-brass3 text-sm font-semibold shadow-soft">
                        Setujui &amp; Kirim
                    </button>
                @elseif ($needsEvidenceOpen)
                    <a href="#panel-bukti" @click="document.getElementById('panel-bukti').open = true" class="w-full min-h-[44px] inline-flex items-center justify-center rounded-ctrl bg-deep text-brass3 text-sm font-semibold shadow-soft">
                        Lengkapi bukti
                    </a>
                @elseif ($canEscalate)
                    <form method="POST" action="{{ route('cases.escalate', $case->case_number) }}">
                        @csrf
                        <button type="submit" class="w-full min-h-[44px] rounded-ctrl bg-plum text-white text-sm font-semibold shadow-soft">
                            Teruskan ke pihak lebih tinggi
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

        {{-- Modal Konfirmasi Persetujuan (Checkbox WAJIB) --}}
    @if ($latestComplaint)
        <x-modal name="approve-modal" maxWidth="lg">
            <form
                method="POST"
                action="{{ route('cases.approve', $case->case_number) }}"
                x-data="{ consent: false }"
                class="p-6 space-y-5"
            >
                @csrf
                <input type="hidden" name="complaint_id" value="{{ $latestComplaint->id }}">
                <input type="hidden" name="and_send" value="1">

                <div>
                    <p class="text-[11px] uppercase tracking-wider text-brass font-semibold">Konfirmasi sebelum mengirim</p>
                    <h2 class="font-display text-xl font-semibold text-ink mt-1">
                        Setujui &amp; kirim surat <span class="font-mono text-sm font-normal text-ink3">versi {{ $latestComplaint->version }}</span>
                    </h2>
                    <p class="text-sm text-ink2 mt-1">
                        Pastikan isi surat, jumlah uang yang diminta, dan bukti kamu sudah benar.
                    </p>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-xl bg-card2 border border-line text-xs">
                    <div>
                        <dt class="text-ink3">Tujuan</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $stageLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink3">Waktu tunggu</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">{{ $activeSlaDays }} hari</dd>
                    </div>
                    <div>
                        <dt class="text-ink3">Jumlah diminta</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <label class="flex items-start gap-3 p-4 min-h-[44px] rounded-xl border-2 cursor-pointer transition-colors" :class="consent ? 'border-emerald bg-emerald/10' : 'border-line bg-paper2/60'">
                    <input
                        type="checkbox"
                        name="consent"
                        value="1"
                        x-model="consent"
                        class="mt-0.5 w-4 h-4 rounded border-line text-emerald focus:ring-emerald"
                    >
                    <span class="text-sm font-semibold text-ink leading-snug">
                        Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim.
                    </span>
                </label>

                <div>
                    <label for="approve-notes" class="block text-xs font-medium text-ink2 mb-1">Catatan (opsional)</label>
                    <input id="approve-notes" name="notes" type="text" placeholder="Catatan singkat untuk arsip kamu" class="w-full min-h-[44px] rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass">
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-line2">
                    <span x-show="!consent" class="text-xs text-ink3">Centang kotak persetujuan dulu untuk mengaktifkan tombol kirim.</span>
                    <span x-show="consent" x-cloak class="text-xs text-emerald font-medium">Siap dikirim atas persetujuanmu.</span>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="$dispatch('close-modal', 'approve-modal')" class="min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!consent"
                            :class="consent ? 'bg-emerald text-white hover:opacity-90 cursor-pointer' : 'bg-paper2 text-ink3 border border-line cursor-not-allowed'"
                            class="min-h-[44px] px-5 py-2 rounded-xl text-sm font-semibold shadow-soft transition-colors"
                        >
                            Kirim sekarang
                        </button>
                    </div>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit Surat (versi naik, hasil pemeriksaan lama hangus) --}}
        <x-modal name="edit-draft-modal" maxWidth="2xl">
            <form method="POST" action="{{ route('cases.draft.update', $case->case_number) }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <h2 class="font-display text-xl font-semibold text-ink">Edit surat pengaduan</h2>
                    <p class="text-xs text-amber mt-1 font-medium">
                        Jika disimpan, surat akan menjadi versi {{ $latestComplaint->version + 1 }} dan perlu dicek ulang sebelum dikirim.
                    </p>
                </div>
                <div>
                    <label for="draft-subject" class="block text-xs font-medium text-ink2 mb-1">Judul surat *</label>
                    <input id="draft-subject" name="subject" type="text" required value="{{ $latestComplaint->subject }}" class="w-full min-h-[44px] rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass">
                </div>
                <div>
                    <label for="draft-body" class="block text-xs font-medium text-ink2 mb-1">Isi surat *</label>
                    <textarea id="draft-body" name="body" rows="8" required class="w-full rounded-xl border-line bg-card2 font-mono text-xs text-ink focus:border-brass focus:ring-brass">{{ $latestComplaint->body }}</textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-line2">
                    <button type="button" @click="$dispatch('close-modal', 'edit-draft-modal')" class="min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2">
                        Simpan sebagai versi {{ $latestComplaint->version + 1 }}
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Tolak Surat --}}
        <x-modal name="reject-modal" maxWidth="md">
            <form method="POST" action="{{ route('cases.reject', $case->case_number) }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink">Tolak surat <span class="font-mono text-sm font-normal text-ink3">versi {{ $latestComplaint->version }}</span></h2>
                    <p class="text-xs text-ink2 mt-1">Surat dikembalikan ke tahap sedang menyusun surat agar bisa diperbaiki.</p>
                </div>
                <div>
                    <label for="reject-notes" class="block text-xs font-medium text-ink2 mb-1">Alasan penolakan</label>
                    <textarea id="reject-notes" name="notes" rows="3" placeholder="Bagian mana yang perlu diperbaiki?" class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-line2">
                    <button type="button" @click="$dispatch('close-modal', 'reject-modal')" class="min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-red text-white text-sm font-semibold hover:opacity-90">
                        Tolak surat
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
    <x-source-panel />
</x-app-layout>
