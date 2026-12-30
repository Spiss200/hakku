@props([
    'code',
    'type' => 'rule',
    'source' => null,
])

@php
    $isRule = $type === 'rule';
    $chipClass = $source
        ? ($isRule
            ? 'bg-indigo/10 text-indigo border-indigo/30 hover:bg-indigo/20'
            : 'bg-emerald/10 text-emerald border-emerald/30 hover:bg-emerald/20')
        : 'bg-red/10 text-red border-red/35 hover:bg-red/20';
    $isVerbatim = $isRule && is_array($source) && ($source['is_verbatim'] ?? false) === true;
@endphp

<span
    x-data="{ show: false }"
    class="relative inline-block align-baseline"
    @mouseenter="show = true"
    @mouseleave="show = false"
    @keydown.escape="show = false"
>
    <button
        type="button"
        data-inline-citation="true"
        @focus="show = true"
        @blur="show = false"
        @click="@if($isRule && $source) $dispatch('open-source-panel', @js($source)); show = false; @else show = !show; @endif"
        class="relative inline-flex items-center px-1.5 py-0.5 rounded-md border font-mono text-[11px] font-semibold leading-none transition-colors before:content-[''] before:absolute before:-inset-x-2 before:-inset-y-3 sm:before:hidden focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass {{ $chipClass }}"
        aria-label="{{ $isRule ? 'Dasar hukum' : 'Bukti kamu' }} {{ $code }}{{ $isRule && $source ? ' — tekan untuk buka sumber resmi' : '' }}"
    >
        {{ $code }}
    </button>

    <span
        x-show="show"
        x-cloak
        x-transition.opacity.duration.120ms
        role="tooltip"
        class="absolute z-40 bottom-full left-1/2 -translate-x-1/2 mb-2 w-72 max-w-[82vw] p-3 rounded-xl bg-deep text-paper border border-deep3 shadow-lift text-left text-xs leading-relaxed pointer-events-none"
    >
        @if ($source)
            @if ($isRule)
                <span class="block font-mono text-[10px] uppercase tracking-wider text-brass2 mb-1">
                    Dasar hukum · {{ $source['id'] ?? $code }} · {{ $isVerbatim ? 'Kutipan resmi' : 'Ringkasan internal' }}
                </span>
                <span class="block font-semibold text-brass3 mb-1">{{ $source['ref'] ?? '-' }}</span>
                <span class="block text-paper/90">{{ \Illuminate\Support\Str::limit($source['text'] ?? '-', 180) }}</span>
                <span class="block text-[10px] text-brass3/85 mt-1.5">Tekan untuk membuka pasal lengkap, sorotan, dan 3 sumber resmi.</span>
            @else
                <span class="block font-mono text-[10px] uppercase tracking-wider text-brass2 mb-1">
                    Bukti kamu · {{ $source['label'] ?? $code }}
                </span>
                <span class="block font-semibold text-brass3 mb-1">{{ $source['title'] ?? '-' }}</span>
                <span class="block text-paper/90 font-mono text-[11px] break-words">{{ $source['excerpt'] ?? '-' }}</span>
            @endif
        @else
            <span class="block font-semibold text-red/90">Sumber tidak ditemukan</span>
            <span class="block text-paper/80 mt-0.5">Kode <span class="font-mono">{{ $code }}</span> tidak ada pada dasar hukum atau bukti laporan ini.</span>
        @endif
    </span>
</span>
