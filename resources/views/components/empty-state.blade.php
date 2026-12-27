@props([
    'title' => 'Belum ada berkas',
    'message' => 'Berkas akan muncul di sini setelah kamu memulai.',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'surface-l1 border-dashed border-line p-6 sm:p-8 text-center']) }}>
    <svg class="w-20 h-16 mx-auto mb-3 text-ink3" viewBox="0 0 96 72" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 22a4 4 0 014-4h20l6 7h38a4 4 0 014 4v30a4 4 0 01-4 4H16a4 4 0 01-4-4V22z" fill="#FBF7EC" stroke="#D8CDB6" />
        <path d="M26 18V12a3 3 0 013-3h38a3 3 0 013 3v13" fill="#FFFDF6" stroke="#152830" opacity="0.55" />
        <line x1="34" y1="35" x2="62" y2="35" stroke="#152830" opacity="0.35" />
        <line x1="34" y1="43" x2="56" y2="43" stroke="#152830" opacity="0.25" />
        <circle cx="66" cy="48" r="8" fill="#F0D48A" stroke="#A97E22" />
        <path d="M63.5 48l1.7 1.7 3.3-3.4" stroke="#2A1F08" />
    </svg>
    <h3 class="font-display text-lg font-semibold text-ink letterpress">{{ $title }}</h3>
    <p class="text-sm text-ink2 mt-1 max-w-md mx-auto leading-relaxed">{{ $message }}</p>
    @if ($actionLabel && $actionHref)
        <div class="mt-4">
            <a href="{{ $actionHref }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors duration-150">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
