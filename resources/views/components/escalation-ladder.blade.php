@props([
    'ladder' => [],
    'currentStage' => 'merchant',
    'escalations' => collect(),
])

@php
    $steps = is_array($ladder) ? $ladder : [];
    $activeIndex = -1;
    foreach ($steps as $i => $step) {
        if (($step['channel'] ?? $step['stage'] ?? '') === $currentStage) {
            $activeIndex = $i;
            break;
        }
    }
    $escByStage = collect($escalations)->keyBy('stage');
@endphp

<div {{ $attributes->merge(['class' => 'bg-card border border-line rounded-hakku p-4 shadow-soft']) }}>
    <h4 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-3">Tangga Eskalasi &amp; SLA</h4>
    <ol class="flex flex-col sm:flex-row sm:items-center gap-3">
        @foreach ($steps as $i => $step)
            @php
                $channel = (string) ($step['channel'] ?? $step['stage'] ?? '-');
                $slaDays = (int) ($step['sla_days'] ?? 7);
                $isActive = $i === $activeIndex;
                $isPassed = $activeIndex > -1 && $i < $activeIndex;
                $esc = $escByStage->get($channel);
            @endphp
            <li class="flex-1 flex items-center gap-2 min-w-0">
                <div class="w-full p-3 rounded-xl border transition-colors {{ $isActive ? 'bg-deep text-paper border-deep3 shadow-soft' : ($isPassed ? 'bg-emerald/10 border-emerald/30 text-ink' : 'bg-card2 border-line text-ink2') }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold uppercase {{ $isActive ? 'text-brass3' : ($isPassed ? 'text-emerald' : 'text-ink') }}">
                            {{ $i + 1 }}. {{ $channel }}
                        </span>
                        <span class="font-mono text-[11px] {{ $isActive ? 'text-paper/80' : 'text-ink3' }}">
                            SLA {{ $slaDays }}h
                        </span>
                    </div>
                    <p class="text-[11px] mt-1 {{ $isActive ? 'text-paper/85' : 'text-ink3' }}">
                        @if ($esc)
                            Status: {{ ucfirst($esc->status) }}
                            @if ($esc->sla_due_at)
                                · s.d. {{ $esc->sla_due_at->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y') }}
                            @endif
                        @elseif ($isActive)
                            Tahap aktif saat ini
                        @elseif ($isPassed)
                            Tahap sudah dilalui
                        @else
                            Tahap lanjutan bila SLA lewat
                        @endif
                    </p>
                </div>
                @if (!$loop->last)
                    <svg class="hidden sm:block w-4 h-4 text-ink3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                @endif
            </li>
        @endforeach
    </ol>
</div>
