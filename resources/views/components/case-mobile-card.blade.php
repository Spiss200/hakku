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

    // Urutan 7 tahap untuk rail progres mini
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

    // Chip tenggat dengan ikon jam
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

    // Label tombol aksi eksplisit sesuai status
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
    {{ $attributes->merge([
        'class' => 'relative surface-l1 surface-l1-hover border-l-[3px] '.$railClass.' p-sp4 flex flex-col gap-sp3 min-w-0',
        'data-mobile-case-card' => 'true',
    ]) }}
>
    {{-- Baris 1: Ikon jenis berkas (20px) + JUDUL MASALAH (clamp 2 baris, 15px semibold) --}}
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
                <h3 class="text-[15px] font-semibold leading-snug text-fg-default line-clamp-2 break-words">
                    {{ $case->title }}
                </h3>
            </a>
        </div>

        @if ($selectable)
            <input
                type="checkbox"
                value="{{ $case->case_number }}"
                x-model="selected"
                aria-label="Pilih masalah {{ $case->case_number }}"
                class="relative z-10 w-5 h-5 rounded border-border-default text-deep focus:ring-brass shrink-0 mt-1"
            >
        @endif
    </div>

    {{-- Baris 2: Nomor kasus (mono 11px) · nama pihak --}}
    <p class="text-xs text-fg-muted flex items-center gap-1.5 min-w-0">
        <span class="font-mono text-[11px] font-bold text-brass tabular-nums shrink-0">{{ $case->case_number }}</span>
        <span aria-hidden="true" class="text-fg-subtle shrink-0">·</span>
        <span class="truncate">{{ $case->merchant_name ?: 'Pihak belum diisi' }}</span>
    </p>

    {{-- Baris 3: Rail progres mini 7 tahap + label "Tahap {n} dari {total}" --}}
    <div class="space-y-1">
        <div class="flex items-center gap-1" role="progressbar" aria-valuenow="{{ $stepNum }}" aria-valuemin="1" aria-valuemax="{{ $totalStages }}" aria-label="Tahap {{ $stepNum }} dari {{ $totalStages }}">
            @for ($seg = 1; $seg <= $totalStages; $seg++)
                <span class="h-1.5 flex-1 rounded-pill {{ $seg < $stepNum ? 'bg-success-fg' : ($seg === $stepNum ? ($case->status === 'lost' ? 'bg-danger-fg' : 'bg-deep') : 'bg-border-muted') }}"></span>
            @endfor
        </div>
        <div class="flex items-center justify-between gap-2 text-[11px] text-fg-subtle">
            <span class="font-mono tabular-nums">Tahap {{ $stepNum }} dari {{ $totalStages }}</span>
            <span>{{ \App\Services\CaseStateMachine::label($case->status) }}</span>
        </div>
    </div>

    {{-- Baris 4: Chip tenggat berikon jam ("Lewat {n} hari" / "Sisa {n} hari") + tanggal --}}
    @if ($deadlineLabel !== null)
        <div class="flex flex-wrap items-center gap-sp2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill border text-[11px] font-semibold font-mono tabular-nums {{ $deadlineChipClass }}">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>{{ $deadlineLabel }}</span>
                @if ($dl)
                    <span class="opacity-80">· {{ $dl->translatedFormat('d M Y') }}</span>
                @endif
                @if ($isOverdue)
                    <span>(Sudah lewat)</span>
                @endif
            </span>
        </div>
    @endif

    {{-- Baris 5: Nominal (mono tabular, kiri) + tombol aksi eksplisit (kanan) --}}
    <div class="pt-sp2 border-t border-hairline flex items-center justify-between gap-sp2">
        <span class="font-mono text-sm font-bold text-fg-default tabular-nums shrink-0">
            Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
        </span>

        <div class="relative z-10 flex items-center gap-sp2 shrink-0">
            <a
                href="{{ route('cases.show', $case->case_number) }}"
                class="min-h-[44px] px-4 py-2 inline-flex items-center justify-center rounded-ctrl text-xs font-semibold shadow-soft transition-colors duration-150 whitespace-nowrap {{ $actionBtnClass }}"
            >
                {{ $actionLabel }}
            </a>
            @if ($deletable)
                <form method="POST" action="{{ route('cases.destroy', $case->case_number) }}">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="min-h-[44px] min-w-[44px] px-3 inline-flex items-center justify-center rounded-ctrl border border-border-default bg-bg-subtle text-xs font-medium text-danger-fg hover:bg-danger-muted transition-colors duration-150"
                        aria-label="Arsipkan {{ $case->case_number }}"
                    >
                        Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>
