@props([
    'label' => 'Sudah dicek — aman dikirim',
    'compact' => false,
])

<div
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 group']) }}
    role="img"
    aria-label="Segel pemeriksaan: {{ $label }}"
>
    <span class="brass-seal brass-seal-stamp relative inline-flex items-center justify-center rounded-pill shrink-0 text-brassInk {{ $compact ? 'w-10 h-10' : 'w-14 h-14' }}">
        <svg class="{{ $compact ? 'w-5 h-5' : 'w-6 h-6' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9.25" stroke-dasharray="2.2 2" opacity="0.7" />
            <path d="M8.5 12.2l2.3 2.3 4.8-5" />
        </svg>
    </span>
    @if (!$compact)
        <span class="min-w-0 font-mono tabular-nums">
            <span class="block text-label uppercase text-brassInk/80">Segel Pemeriksaan</span>
            <span class="block text-xs font-bold text-emerald leading-tight mt-0.5">{{ $label }}</span>
        </span>
    @endif
</div>
