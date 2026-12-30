@props([
    'case',
    'selectable' => false,
    'deletable' => false,
])

@php
    $tz = (string) config('app.timezone', 'Asia/Jakarta');
    $nowDay = now($tz)->startOfDay();
    $dl = $case->deadline_at?->copy()->setTimezone($tz);
    $dlDay = $dl?->copy()->startOfDay();
    $isClosed = in_array($case->status, ['won', 'lost'], true);
    $isOverdue = $dl !== null && $dl->isPast() && ! $isClosed;
    $daysDiff = $dlDay !== null ? (int) $nowDay->diffInDays($dlDay, false) : null;
    $isSoon = ! $isOverdue && ! $isClosed && $daysDiff !== null && $daysDiff <= 3;

    // Rail kiri kartu mengikuti urgensi
    $railClass = match (true) {
        $isOverdue => 'border-l-danger-fg',
        $isSoon => 'border-l-warning-fg',
        $case->status === 'won' => 'border-l-success-fg',
        $case->status === 'lost' => 'border-l-fg-subtle',
        default => 'border-l-accent-bg',
    };

    // Sumbu 1: Status berkas (7 tahap)
    $stageOrder = [
        'need_evidence' => 1,
        'drafting' => 2,
        'approval' => 3,
        'sent' => 4,
        'escalate_ready' => 5,
        'won' => 6,
        'lost' => 7,
    ];
    $totalStages = 7;
    $stepNum = $stageOrder[$case->status] ?? 1;

    // Sumbu 2: Jalur eskalasi (dari data kasus / fakta)
    $escStageKey = (string) ($case->current_stage ?: 'merchant');
    $escStageLabel = \App\Services\CaseStateMachine::stageLabel($escStageKey);
    $escStepNum = is_numeric($case->facts['step'] ?? null) ? max(1, (int) $case->facts['step']) : 1;
    $escSummary = match ($case->status) {
        'won' => "Selesai pada jalur: {$escStageLabel}",
        'lost' => "Ditutup pada jalur: {$escStageLabel}",
        default => "Jalur eskalasi: Tahap {$escStepNum} · {$escStageLabel}",
    };

    // Chip tenggat dengan ikon jam (pendek 1 baris + tanggal di sebelahnya)
    $deadlineChipClass = match (true) {
        $isOverdue => 'bg-danger-muted text-danger-fg border-danger-fg/30',
        $isSoon => 'bg-warning-muted text-warning-fg border-warning-fg/30',
        $case->status === 'won' => 'bg-success-muted text-success-fg border-success-fg/30',
        default => 'bg-bg-inset text-fg-muted border-border-default',
    };

    $deadlineLabel = null;
    if ($dl !== null && ! $isClosed) {
        if ($isOverdue) {
            $lateDays = max(1, abs((int) $daysDiff));
            $deadlineLabel = "Lewat {$lateDays} hari";
        } elseif ($daysDiff === 0) {
            $deadlineLabel = 'Hari ini';
        } else {
            $deadlineLabel = "Sisa {$daysDiff} hari";
        }
    } elseif ($case->status === 'won') {
        $deadlineLabel = 'Selesai';
    } elseif ($case->status === 'lost') {
        $deadlineLabel = 'Ditutup';
    }

    // Label tombol aksi eksplisit sesuai status (tanpa tombol Hapus di grup ini)
    $actionLabel = match ($case->status) {
        'need_evidence' => 'Lengkapi bukti',
        'approval' => 'Setujui',
        'escalate_ready', 'drafting' => 'Tinjau',
        default => 'Buka',
    };
    $actionBtnClass = match ($case->status) {
        'approval' => 'bg-accent-bg text-accent-fg hover:bg-brass3',
        'need_evidence' => 'bg-warning-emphasis text-white hover:opacity-90',
        'escalate_ready' => 'bg-plum text-white hover:opacity-90',
        default => 'bg-deep text-brass3 hover:bg-deep2',
    };
@endphp

<article
    @if ($deletable) x-data="{ menuOpen: false, confirmDelete: false }" @keydown.escape.window="menuOpen = false; confirmDelete = false" @endif
    {{ $attributes->merge([
        'class' => 'relative surface-l1 surface-l1-hover active:scale-[0.98] border-l-[3px] '.$railClass.' p-sp4 flex flex-col gap-sp3 min-w-0',
        'data-mobile-case-card' => 'true',
    ]) }}
>
    {{-- Baris 1: Ikon jenis berkas (20px) + JUDUL MASALAH (clamp 2 baris, 15px semibold) + menu ⋯ --}}
    <div class="flex items-start gap-sp3 min-w-0">
        <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-fg-muted flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
            @switch($case->category)
                @case('failed_debit')
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
                    @break
                @case('auto_renew_subscription')
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 00-15.5-6.4L3 8m0 0V3m0 5h5M3 12a9 9 0 0015.5 6.4L21 16m0 0v5m0-5h-5"/></svg>
                    @break
                @case('warranty_claim')
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9.5 12.2l1.8 1.8 3.5-3.6"/></svg>
                    @break
                @default
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l1 12H5L6 7z"/><path d="M9 7a3 3 0 016 0"/></svg>
            @endswitch
        </span>

        <div class="min-w-0 flex-1">
            <a href="{{ route('cases.show', $case->case_number) }}" class="block focus:outline-none after:content-[''] after:absolute after:inset-0 after:rounded-card">
                <h3 class="text-[15px] font-semibold leading-snug text-fg-default line-clamp-2 [overflow-wrap:anywhere]">
                    {{ $case->title }}
                </h3>
            </a>
        </div>

        <div class="relative z-20 flex items-center gap-1 shrink-0">
            @if ($selectable)
                <input
                    type="checkbox"
                    value="{{ $case->case_number }}"
                    x-model="selected"
                    aria-label="Pilih masalah {{ $case->case_number }}"
                    class="w-5 h-5 rounded border-border-default text-deep focus:ring-brass shrink-0"
                >
            @endif

            @if ($deletable)
                <div class="relative" @click.outside="menuOpen = false">
                    <button
                        type="button"
                        @click="menuOpen = !menuOpen"
                        :aria-expanded="menuOpen.toString()"
                        aria-label="Menu lainnya {{ $case->case_number }}"
                        class="min-w-[44px] min-h-[44px] -mr-2 -my-2 inline-flex items-center justify-center rounded-ctrl text-fg-subtle hover:text-fg-default hover:bg-bg-inset transition-colors duration-120"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                        </svg>
                    </button>
                    <div
                        x-show="menuOpen"
                        x-cloak
                        x-transition.opacity.duration.120ms
                        class="absolute right-0 mt-1 w-44 surface-l1 p-1.5 z-30 shadow-lift"
                    >
                        <button
                            type="button"
                            @click="menuOpen = false; confirmDelete = true"
                            class="w-full min-h-[44px] px-3 py-2 rounded-ctrl flex items-center gap-2 text-xs font-semibold text-danger-fg hover:bg-danger-muted transition-colors duration-120"
                        >
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m-9 0l1 14h8l1-14"/></svg>
                            <span>Hapus berkas</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Baris 2: Nomor kasus (mono 11px) · nama pihak --}}
    <p class="text-xs text-fg-muted flex items-center gap-1.5 min-w-0">
        <span class="font-mono text-[11px] font-bold text-brass tabular-nums shrink-0">{{ $case->case_number }}</span>
        <span aria-hidden="true" class="text-fg-subtle shrink-0">·</span>
        <span class="truncate">{{ $case->merchant_name ?: 'Pihak belum diisi' }}</span>
    </p>

    {{-- Baris 3: Mini segmented progress 7 strip BERLABEL "Status berkas" + sumbu "Jalur eskalasi" --}}
    <div class="space-y-1.5">
        <div class="flex items-center gap-1" role="progressbar" aria-valuenow="{{ $stepNum }}" aria-valuemin="1" aria-valuemax="{{ $totalStages }}" aria-label="Status berkas: {{ $stepNum }} dari {{ $totalStages }}">
            @for ($seg = 1; $seg <= $totalStages; $seg++)
                <span class="h-1.5 flex-1 rounded-pill {{ $seg < $stepNum ? 'bg-success-fg' : ($seg === $stepNum ? ($case->status === 'lost' ? 'bg-danger-fg' : 'bg-deep') : 'bg-border-muted') }}"></span>
            @endfor
        </div>
        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-[11px]">
            <span class="font-mono tabular-nums text-fg-muted">
                <span class="font-sans font-semibold text-fg-default">Status berkas</span> {{ $stepNum }}/{{ $totalStages }} · {{ \App\Services\CaseStateMachine::label($case->status) }}
            </span>
            <span class="text-fg-subtle font-sans">{{ $escSummary }}</span>
        </div>
    </div>

    {{-- Baris 4: Chip tenggat pendek 1 baris + tanggal di sebelahnya --}}
    @if ($deadlineLabel !== null)
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-pill border text-[11px] font-semibold font-mono tabular-nums whitespace-nowrap {{ $deadlineChipClass }}">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>{{ $deadlineLabel }}</span>
            </span>
            @if ($dl)
                <span class="font-mono tabular-nums text-[11px] text-fg-subtle whitespace-nowrap">{{ $dl->translatedFormat('d M Y') }}</span>
            @endif
            @if ($isOverdue)
                <span class="sr-only">(Sudah lewat)</span>
            @endif
        </div>
    @endif

    {{-- Baris 5: Nominal (mono tabular, kiri) + SATU tombol aksi eksplisit (kanan; tanpa Hapus) --}}
    <div class="pt-sp2 border-t border-hairline flex items-center justify-between gap-sp2">
        <span class="font-mono text-sm font-bold text-fg-default tabular-nums shrink-0">
            Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
        </span>

        <div class="relative z-10 flex items-center shrink-0" data-primary-cta-group="true">
            <a
                href="{{ route('cases.show', $case->case_number) }}"
                class="hakku-btn-primary active:scale-[0.98] min-h-[44px] px-4 py-2 inline-flex items-center justify-center rounded-ctrl text-xs font-semibold shadow-soft whitespace-nowrap {{ $actionBtnClass }}"
            >
                {{ $actionLabel }}
            </a>
        </div>
    </div>

    {{-- Konfirmasi hapus di dalam kartu (bukan di grup CTA utama) --}}
    @if ($deletable)
        <div
            x-show="confirmDelete"
            x-cloak
            class="relative z-20 p-3 rounded-ctrl bg-danger-muted border border-danger-fg/30 flex flex-wrap items-center justify-between gap-2 text-xs"
            role="alertdialog"
            aria-label="Konfirmasi arsipkan {{ $case->case_number }}"
        >
            <span class="font-medium text-fg-default">Arsipkan {{ $case->case_number }}?</span>
            <div class="flex items-center gap-2">
                <button type="button" @click="confirmDelete = false" class="min-h-[44px] px-3 rounded-ctrl border border-border-default bg-bg-subtle text-fg-muted font-medium">
                    Batal
                </button>
                <form method="POST" action="{{ route('cases.destroy', $case->case_number) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="min-h-[44px] px-3 rounded-ctrl bg-danger-emphasis text-white font-semibold hover:opacity-90">
                        Ya, hapus
                    </button>
                </form>
            </div>
        </div>
    @endif
</article>
