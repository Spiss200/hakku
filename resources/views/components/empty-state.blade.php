@props([
    'title' => 'Belum ada data',
    'message' => 'Data akan muncul di sini setelah Anda memulai.',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'bg-card border border-dashed border-line rounded-hakku p-8 text-center']) }}>
    <div class="w-12 h-12 rounded-full bg-paper2 border border-line mx-auto flex items-center justify-center text-ink3 mb-3">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
        </svg>
    </div>
    <h3 class="font-display text-base font-semibold text-ink">{{ $title }}</h3>
    <p class="text-sm text-ink3 mt-1 max-w-md mx-auto">{{ $message }}</p>
    @if ($actionLabel && $actionHref)
        <div class="mt-4">
            <a href="{{ $actionHref }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-deep text-brass3 text-sm font-medium hover:bg-deep2 transition-colors">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
