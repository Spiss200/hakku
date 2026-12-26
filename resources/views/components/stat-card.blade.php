@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'brass',
    'mono' => false,
    'meta' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

@php
    $barMap = [
        'brass' => 'border-l-brass',
        'emerald' => 'border-l-emerald',
        'amber' => 'border-l-amber',
        'indigo' => 'border-l-indigo',
        'red' => 'border-l-red',
        'plum' => 'border-l-plum',
    ];
    $iconMap = [
        'brass' => 'bg-brass3/30 text-brassInk',
        'emerald' => 'bg-emerald/10 text-emerald',
        'amber' => 'bg-amber/10 text-amber',
        'indigo' => 'bg-indigo/10 text-indigo',
        'red' => 'bg-red/10 text-red',
        'plum' => 'bg-plum/10 text-plum',
    ];
    $leftBar = $barMap[$accent] ?? $barMap['brass'];
    $iconClass = $iconMap[$accent] ?? $iconMap['brass'];
@endphp

<div {{ $attributes->merge(['class' => 'surface-l1 surface-l1-hover border-l-[3px] '.$leftBar.' p-4 sm:p-5 flex flex-col gap-2.5 min-w-0 h-auto']) }}>
    <div class="flex items-start justify-between gap-2">
        <span class="text-label uppercase text-ink3 leading-snug">{{ $label }}</span>
        @if (isset($icon))
            <span class="w-8 h-8 rounded-ctrl flex items-center justify-center shrink-0 {{ $iconClass }}">
                {{ $icon }}
            </span>
        @endif
    </div>

    <div class="{{ $mono ? 'font-mono' : 'font-display' }} text-[32px] leading-none font-semibold text-ink tracking-tight tabular-nums break-words">
        {{ $value }}
    </div>

    @if ($hint)
        <p class="text-xs text-ink2 leading-relaxed">{{ $hint }}</p>
    @endif

    @if ($meta || ($actionLabel && $actionHref))
        <div class="pt-2 border-t border-hairline flex items-center justify-between gap-2 text-[11px]">
            @if ($meta)
                <span class="font-mono tabular-nums text-ink3 truncate">{{ $meta }}</span>
            @endif
            @if ($actionLabel && $actionHref)
                <a href="{{ $actionHref }}" class="font-semibold text-brass hover:underline whitespace-nowrap shrink-0">
                    {{ $actionLabel }} →
                </a>
            @endif
        </div>
    @endif
</div>
