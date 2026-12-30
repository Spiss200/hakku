@props([
    'title' => null,
    'subtitle' => null,
])

<header class="sticky top-0 z-20 bg-paper/85 backdrop-blur-md border-b border-hairline">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 min-h-[4.25rem] py-2.5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <button
                type="button"
                @click="sidebarOpen = true"
                class="lg:hidden p-2.5 -ml-1 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-ctrl border border-line bg-card text-ink hover:bg-paper2 transition-colors duration-150"
                aria-label="Buka menu navigasi"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="min-w-0">
                @if (!$slot->isEmpty())
                    {{ $slot }}
                @else
                    <h1 class="font-display text-xl sm:text-2xl lg:text-[26px] font-semibold text-ink letterpress truncate leading-tight">
                        {{ $title ?? 'HAKKU' }}
                    </h1>
                    @if ($subtitle)
                        <p class="text-xs text-ink3 truncate hidden sm:block mt-0.5">{{ $subtitle }}</p>
                    @endif
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ route('cases.create') }}"
                class="hakku-btn-primary active:scale-[0.98] {{ request()->routeIs('cases.index') ? 'hidden md:inline-flex' : 'inline-flex' }} items-center gap-1.5 px-4 py-2.5 min-h-[44px] rounded-ctrl bg-deep text-brass3 hover:bg-deep2 text-xs sm:text-sm font-semibold shadow-soft whitespace-nowrap"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 5v14m7-7H5"/>
                </svg>
                <span>Lapor masalah</span>
            </a>
        </div>
    </div>
</header>
