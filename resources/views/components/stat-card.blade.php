@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'brass',
    'mono' => false,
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
        'brass' => 'bg-brass3/30 text-accent-fg',
        'emerald' => 'bg-success-muted text-success-fg',
        'amber' => 'bg-warning-muted text-warning-fg',
        'indigo' => 'bg-indigo/10 text-indigo',
        'red' => 'bg-danger-muted text-danger-fg',
        'plum' => 'bg-plum/10 text-plum',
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
@endphp

<div {{ $attributes->merge(['class' => 'surface-l1 surface-l1-hover border-l-[3px] '.$leftBar.' p-sp4 sm:p-5 flex flex-col gap-2.5 min-w-0 h-auto']) }}>
    <div class="flex items-start justify-between gap-sp2">
        <span class="text-label uppercase text-fg-subtle leading-snug">{{ $label }}</span>
        @if (isset($icon))
            <span class="w-8 h-8 rounded-ctrl flex items-center justify-center shrink-0 {{ $iconClass }}">
                {{ $icon }}
            </span>
        @endif
    </div>

    @if ($countTarget !== null)
        <div
            x-data="hakkuCountUp({{ (int) $countTarget }}, @js($countFormat), @js($countPrefix), @js($countSuffix))"
            x-text="display || @js((string) $value)"
            data-count-target="{{ (int) $countTarget }}"
            class="{{ $mono ? 'font-mono' : 'font-display' }} text-[32px] leading-none font-semibold text-fg-default tracking-tight tabular-nums break-words"
        >{{ $value }}</div>
    @else
        <div class="{{ $mono ? 'font-mono' : 'font-display' }} text-[32px] leading-none font-semibold text-fg-default tracking-tight tabular-nums break-words">
            {{ $value }}
        </div>
    @endif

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
        <div class="pt-sp2 border-t border-hairline flex items-center justify-between gap-sp2 text-[11px]">
            @if ($meta)
                <span class="font-mono tabular-nums text-fg-subtle truncate">{{ $meta }}</span>
            @endif
            @if ($actionLabel && $actionHref)
                <a href="{{ $actionHref }}" class="font-semibold text-brass hover:underline whitespace-nowrap shrink-0">
                    {{ $actionLabel }} →
                </a>
            @endif
        </div>
    @endif
</div>
