@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'brass',
    'mono' => false,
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

<div {{ $attributes->merge(['class' => 'surface-l1 border-l-[3px] '.$leftBar.' p-4 sm:p-6 flex flex-col justify-between gap-3 min-w-0 transition-transform duration-150 hover:-translate-y-0.5']) }}>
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
</div>
