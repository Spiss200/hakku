@props([
    'title' => null,
    'subtitle' => null,
])

<header class="sticky top-0 z-20 bg-paper/90 backdrop-blur border-b border-line">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 min-h-[4rem] py-2 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <button
                type="button"
                @click="sidebarOpen = true"
                class="lg:hidden p-2.5 -ml-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl border border-line bg-card text-ink hover:bg-paper2"
                aria-label="Buka menu navigasi"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="min-w-0">
                @if (!$slot->isEmpty())
                    {{ $slot }}
                @else
                    <h1 class="font-display text-lg sm:text-xl font-semibold text-ink truncate">
                        {{ $title ?? 'HAKKU' }}
                    </h1>
                    @if ($subtitle)
                        <p class="text-xs text-ink3 truncate hidden sm:block">{{ $subtitle }}</p>
                    @endif
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ route('cases.create') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 min-h-[44px] rounded-xl bg-deep text-brass3 hover:bg-deep2 text-xs sm:text-sm font-medium shadow-soft transition-colors whitespace-nowrap"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Lapor masalah</span>
            </a>
        </div>
    </div>
</header>
