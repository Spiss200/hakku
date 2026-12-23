@props([
    'active' => false,
    'href' => null,
    'count' => null,
])

@php
    $cls = $active
        ? 'bg-deep text-brass3 border-deep shadow-soft'
        : 'bg-card text-ink2 border-line hover:bg-paper2 hover:text-ink';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-medium transition-colors whitespace-nowrap '.$cls]) }}>
        <span>{{ $slot }}</span>
        @if ($count !== null)
            <span class="font-mono text-[11px] {{ $active ? 'text-brass2' : 'text-ink3' }}">{{ $count }}</span>
        @endif
    </a>
@else
    <button type="button" {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-medium transition-colors whitespace-nowrap '.$cls]) }}>
        <span>{{ $slot }}</span>
        @if ($count !== null)
            <span class="font-mono text-[11px] {{ $active ? 'text-brass2' : 'text-ink3' }}">{{ $count }}</span>
        @endif
    </button>
@endif
