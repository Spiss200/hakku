@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'brass',
    'mono' => false,
    'progressRing' => null,
    'layout' => 'vertical',
    'countTarget' => null,
    'countFormat' => 'int',
    'countPrefix' => '',
    'countSuffix' => '',
    'delta' => null,
    'deltaTone' => 'neutral',
    'period' => null,
    'meta' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

@php
    $barMap = [
        'brass' => 'border-l-accent-bg',
        'emerald' => 'border-l-success-fg',
        'amber' => 'border-l-warning-fg',
        'indigo' => 'border-l-indigo',
        'red' => 'border-l-danger-fg',
        'plum' => 'border-l-plum',
    ];
    $iconMap = [
        'brass' => 'bg-brass3/30 text-accent-fg border-brass/20',
        'emerald' => 'bg-success-muted text-success-fg border-success-fg/20',
        'amber' => 'bg-warning-muted text-warning-fg border-warning-fg/20',
        'indigo' => 'bg-indigo/10 text-indigo border-indigo/20',
        'red' => 'bg-danger-muted text-danger-fg border-danger-fg/20',
        'plum' => 'bg-plum/10 text-plum border-plum/20',
    ];
    $deltaClass = match ($deltaTone) {
        'up' => 'bg-success-muted text-success-fg border-success-fg/25',
        'down' => 'bg-danger-muted text-danger-fg border-danger-fg/25',
        'warn' => 'bg-warning-muted text-warning-fg border-warning-fg/25',
        default => 'bg-bg-inset text-fg-muted border-border-default',
    };
    $leftBar = $barMap[$accent] ?? $barMap['brass'];
    $iconClass = $iconMap[$accent] ?? $iconMap['brass'];
    $hasDelta = $delta !== null && trim((string) $delta) !== '';
    $periodText = $period !== null && trim((string) $period) !== '' ? trim((string) $period) : 'belum ada pembanding';
    $ringPct = $progressRing !== null ? max(0, min(100, (int) $progressRing)) : null;
    $circumference = 2 * M_PI * 15.5;
    $ringDashOffset = $ringPct !== null ? round($circumference * (1 - ($ringPct / 100)), 2) : round($circumference, 2);
@endphp

@if ($layout === 'wide')
    <div {{ $attributes->merge(['class' => 'surface-l1 surface-l1-hover border-l-[3px] '.$leftBar.' p-sp4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 min-w-0 h-auto']) }}>
        <div class="flex items-center gap-4 min-w-0">
            @if ($ringPct !== null)
                <div class="relative w-16 h-16 shrink-0 flex items-center justify-center" data-progress-ring="{{ $ringPct }}">
                    <svg class="w-16 h-16 hakku-progress-ring" viewBox="0 0 36 36" role="img" aria-label="Progress ring {{ $label }} {{ $ringPct }} persen">
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="#E7DECB" stroke-width="2.8" />
                        <circle
                            cx="18"
                            cy="18"
                            r="15.5"
                            fill="none"
                            stroke="#177E5B"
                            stroke-width="2.8"
                            stroke-linecap="round"
                            stroke-dasharray="{{ round($circumference, 2) }}"
                            stroke-dashoffset="{{ $ringDashOffset }}"
                            class="hakku-progress-ring-arc"
                        />
                    </svg>
                    <span class="absolute font-mono text-xs font-bold text-fg-default tabular-nums">{{ $ringPct }}%</span>
                </div>
            @elseif (isset($icon))
                <span class="w-11 h-11 rounded-ctrl border flex items-center justify-center shrink-0 {{ $iconClass }}">
                    {{ $icon }}
                </span>
            @endif

            <div class="min-w-0 space-y-1">
                <span class="block text-label uppercase text-fg-subtle">{{ $label }}</span>
                <div class="flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
                    @if ($countTarget !== null)
                        <span
                            x-data="hakkuCountUp({{ (int) $countTarget }}, @js($countFormat), @js($countPrefix), @js($countSuffix))"
                            x-text="display || @js((string) $value)"
                            data-count-target="{{ (int) $countTarget }}"
                            class="{{ $mono ? 'font-mono' : 'font-display' }} text-[30px] sm:text-[34px] leading-none font-semibold text-fg-default tracking-tight tabular-nums"
                        >{{ $value }}</span>
                    @else
                        <span class="{{ $mono ? 'font-mono' : 'font-display' }} text-[30px] sm:text-[34px] leading-none font-semibold text-fg-default tracking-tight tabular-nums">
                            {{ $value }}
                        </span>
                    @endif

                    {{-- H17.4 — KPI triad: delta + periode pembanding yang jujur --}}
                    <span class="inline-flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px]" data-kpi-triad="true">
                        @if ($hasDelta)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-pill border font-mono tabular-nums font-semibold {{ $deltaClass }}">
                                {{ $delta }}
                            </span>
                        @endif
                        <span class="text-fg-subtle font-sans">{{ $periodText }}</span>
                    </span>
                </div>
                @if ($hint)
                    <p class="text-xs text-fg-muted leading-relaxed">{{ $hint }}</p>
                @endif
            </div>
        </div>

        @if ($meta || ($actionLabel && $actionHref))
            <div class="pt-3 sm:pt-0 sm:pl-4 border-t sm:border-t-0 sm:border-l border-hairline flex sm:flex-col items-center sm:items-end justify-between gap-2 text-xs shrink-0">
                @if ($meta)
                    <span class="font-mono tabular-nums text-fg-subtle whitespace-nowrap">{{ $meta }}</span>
                @endif
                @if ($actionLabel && $actionHref)
                    <a href="{{ $actionHref }}" class="min-h-[44px] min-w-[44px] -my-2 sm:my-0 inline-flex items-center justify-end font-semibold text-brass hover:underline whitespace-nowrap shrink-0">
                        {{ $actionLabel }} →
                    </a>
                @endif
            </div>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'surface-l1 surface-l1-hover border-l-[3px] '.$leftBar.' p-sp4 sm:p-5 flex flex-col gap-3 min-w-0 h-auto']) }}>
        <div class="flex items-start justify-between gap-sp2">
            <span class="text-label uppercase text-fg-subtle leading-snug pt-0.5">{{ $label }}</span>
            @if (isset($icon) && $ringPct === null)
                <span class="w-8 h-8 rounded-ctrl border flex items-center justify-center shrink-0 {{ $iconClass }}">
                    {{ $icon }}
                </span>
            @endif
        </div>

        <div class="flex items-center justify-between gap-3">
            @if ($countTarget !== null)
                <div
                    x-data="hakkuCountUp({{ (int) $countTarget }}, @js($countFormat), @js($countPrefix), @js($countSuffix))"
                    x-text="display || @js((string) $value)"
                    data-count-target="{{ (int) $countTarget }}"
                    class="{{ $mono ? 'font-mono' : 'font-display' }} text-[32px] sm:text-[36px] leading-none font-semibold text-fg-default tracking-tight tabular-nums break-words"
                >{{ $value }}</div>
            @else
                <div class="{{ $mono ? 'font-mono' : 'font-display' }} text-[32px] sm:text-[36px] leading-none font-semibold text-fg-default tracking-tight tabular-nums break-words">
                    {{ $value }}
                </div>
            @endif

            @if ($ringPct !== null)
                <div class="relative w-14 h-14 shrink-0 flex items-center justify-center" data-progress-ring="{{ $ringPct }}">
                    <svg class="w-14 h-14 hakku-progress-ring" viewBox="0 0 36 36" role="img" aria-label="Progress ring {{ $label }} {{ $ringPct }} persen">
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="#E7DECB" stroke-width="3" />
                        <circle
                            cx="18"
                            cy="18"
                            r="15.5"
                            fill="none"
                            stroke="#177E5B"
                            stroke-width="3"
                            stroke-linecap="round"
                            stroke-dasharray="{{ round($circumference, 2) }}"
                            stroke-dashoffset="{{ $ringDashOffset }}"
                            class="hakku-progress-ring-arc"
                        />
                    </svg>
                    <span class="sr-only">{{ $ringPct }}%</span>
                </div>
            @endif
        </div>

        {{-- H17.4 — KPI triad: delta + periode pembanding yang jujur --}}
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px]" data-kpi-triad="true">
            @if ($hasDelta)
                <span class="inline-flex items-center px-2 py-0.5 rounded-pill border font-mono tabular-nums font-semibold {{ $deltaClass }}">
                    {{ $delta }}
                </span>
            @endif
            <span class="text-fg-subtle font-sans">{{ $periodText }}</span>
        </div>

        @if ($hint)
            <p class="text-xs text-fg-muted leading-relaxed">{{ $hint }}</p>
        @endif

        @if ($meta || ($actionLabel && $actionHref))
            <div class="pt-sp2 border-t border-hairline flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-[11px]">
                @if ($meta)
                    <span class="font-mono tabular-nums text-fg-subtle">{{ $meta }}</span>
                @endif
                @if ($actionLabel && $actionHref)
                    <a href="{{ $actionHref }}" class="min-h-[44px] min-w-[44px] -my-2 inline-flex items-center justify-end font-semibold text-brass hover:underline whitespace-nowrap shrink-0">
                        {{ $actionLabel }} →
                    </a>
                @endif
            </div>
        @endif
    </div>
@endif
