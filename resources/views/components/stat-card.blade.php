@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'brass',
    'mono' => false,
])

@php
    $accentMap = [
        'brass' => 'bg-brass3/35 text-brassInk border-brass/30',
        'emerald' => 'bg-emerald/10 text-emerald border-emerald/25',
        'amber' => 'bg-amber/10 text-amber border-amber/25',
        'indigo' => 'bg-indigo/10 text-indigo border-indigo/25',
        'red' => 'bg-red/10 text-red border-red/25',
    ];
    $pillClass = $accentMap[$accent] ?? $accentMap['brass'];
@endphp

<div {{ $attributes->merge(['class' => 'bg-card border border-line rounded-hakku p-4 sm:p-5 shadow-soft flex flex-col justify-between gap-2 min-w-0']) }}>
    <div class="flex items-start justify-between gap-2">
        <span class="text-xs font-medium uppercase tracking-wider text-ink3">{{ $label }}</span>
        @if (isset($icon))
            <span class="w-8 h-8 rounded-lg border flex items-center justify-center shrink-0 {{ $pillClass }}">
                {{ $icon }}
            </span>
        @endif
    </div>
    <div class="{{ $mono ? 'font-mono' : 'font-display' }} text-2xl sm:text-3xl font-semibold text-ink tracking-tight break-words">
        {{ $value }}
    </div>
    @if ($hint)
        <p class="text-xs text-ink2">{{ $hint }}</p>
    @endif
</div>
