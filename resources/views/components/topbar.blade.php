@props([
    'title' => null,
    'subtitle' => null,
])

@php
    $urgentAlertCount = 0;
    $waitingApprovalCount = 0;
    $hasTopbarSearch = !request()->routeIs('cases.index');
    if (auth()->check()) {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $urgentAlertCount = \App\Models\DisputeCase::query()
            ->ownedBy(auth()->user())
            ->whereNotIn('status', ['won', 'lost'])
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', now($tz)->addDays(3))
            ->count();
        $waitingApprovalCount = \App\Models\DisputeCase::query()
            ->ownedBy(auth()->user())
            ->where('status', 'approval')
            ->count();
    }
@endphp

<header
    data-topbar="true"
    x-data="{ scrolled: false }"
    x-init="
        const onScroll = () => { scrolled = window.scrollY > 8 };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    "
    :class="scrolled ? 'topbar-scrolled' : ''"
    class="sticky top-0 z-40 bg-paper/85 backdrop-blur-md border-b border-line transition-shadow duration-200"
>
    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 min-h-[4rem] sm:min-h-[4.25rem] py-2 sm:py-2.5 flex items-center justify-between gap-2 sm:gap-3">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
            {{-- Toggle Drawer Mobile (<1024px) --}}
            <button
                type="button"
                @click="sidebarOpen = true"
                class="lg:hidden p-2.5 -ml-0.5 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-ctrl border border-line bg-card text-ink hover:bg-paper2 transition-colors duration-150 shrink-0"
                aria-label="Buka menu navigasi"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            {{-- Toggle Collapse/Expand Sidebar Desktop (>=1024px) --}}
            <button
                type="button"
                @click="toggleSidebar()"
                :aria-expanded="(!sidebarCollapsed).toString()"
                :aria-label="sidebarCollapsed ? 'Perluas menu kiri' : 'Ciutkan menu kiri'"
                :title="sidebarCollapsed ? 'Perluas menu kiri' : 'Ciutkan menu kiri'"
                data-sidebar-toggle="true"
                class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-ctrl border border-hairline bg-card/80 text-ink2 hover:text-ink hover:bg-paper2 hover:border-line transition-colors duration-150 shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                    <path d="M9 4v16"/>
                    <path x-show="!sidebarCollapsed" d="M15 10l-2 2 2 2"/>
                    <path x-show="sidebarCollapsed" x-cloak d="M13 10l2 2-2 2"/>
                </svg>
            </button>

            <div class="min-w-0">
                @if (!$slot->isEmpty())
                    {{ $slot }}
                @else
                    <h1 class="font-display text-lg min-[360px]:text-xl sm:text-2xl lg:text-[26px] font-semibold text-ink letterpress truncate leading-tight">
                        {{ $title ?? 'HAKKU' }}
                    </h1>
                    @if ($subtitle)
                        <p class="text-xs text-ink3 truncate hidden {{ $hasTopbarSearch ? '2xl:block' : 'sm:block' }} mt-0.5">{{ $subtitle }}</p>
                    @endif
                @endif
            </div>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            {{-- Pintasan cari cepat (desktop) --}}
            @if (!request()->routeIs('cases.index'))
                <a
                    href="{{ route('cases.index') }}"
                    class="hidden md:inline-flex items-center gap-2 min-h-[38px] w-44 xl:w-52 px-3 rounded-ctrl border border-line bg-card/80 text-xs text-ink3 hover:text-ink hover:border-brass/45 transition-colors duration-150"
                    aria-label="Cari masalah saya"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/>
                    </svg>
                    <span class="truncate">Cari nomor atau judul…</span>
                </a>
            @endif

            {{-- Status pill ringkas (desktop >= xl) --}}
            @if ($waitingApprovalCount > 0)
                <a
                    href="{{ route('cases.index', ['status' => 'approval']) }}"
                    class="hidden xl:inline-flex items-center gap-1.5 min-h-[38px] px-3 rounded-pill bg-brass3/40 border border-brass/35 text-[11px] font-semibold text-brassInk hover:bg-brass3/65 transition-colors whitespace-nowrap"
                >
                    <span class="w-1.5 h-1.5 rounded-pill bg-brass" aria-hidden="true"></span>
                    <span>{{ $waitingApprovalCount }} perlu setuju</span>
                </a>
            @endif

            {{-- Lonceng batas waktu mendesak (mobile & desktop) --}}
            <a
                href="{{ route('cases.index', ['sort' => 'deadline']) }}"
                aria-label="Lihat batas waktu mendesak{{ $urgentAlertCount > 0 ? ' ('.$urgentAlertCount.' berkas)' : '' }}"
                title="Batas waktu mendesak"
                class="relative min-w-[44px] min-h-[44px] sm:min-w-[38px] sm:min-h-[38px] inline-flex items-center justify-center rounded-ctrl border border-line bg-card/85 text-ink2 hover:text-ink hover:bg-paper2 transition-colors duration-150 shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                @if ($urgentAlertCount > 0)
                    <span class="absolute top-2 right-2 sm:top-1.5 sm:right-1.5 w-2 h-2 rounded-pill bg-terracotta ring-2 ring-card" aria-hidden="true"></span>
                @endif
            </a>

            <span class="hidden sm:block w-px h-5 bg-line mx-0.5" aria-hidden="true"></span>

            {{-- Tombol utama: ringkas ikon "+" di mobile (<640px) agar judul tidak terpotong --}}
            <a
                href="{{ route('cases.create') }}"
                class="hakku-btn-primary active:scale-[0.98] {{ request()->routeIs('cases.index') ? 'hidden md:inline-flex' : 'inline-flex' }} items-center justify-center gap-1.5 w-11 h-11 sm:w-auto sm:h-auto sm:px-4 sm:py-2.5 sm:min-h-[40px] rounded-ctrl bg-deep text-brass3 hover:bg-deep2 text-xs sm:text-sm font-semibold shadow-soft whitespace-nowrap shrink-0"
                title="Lapor masalah"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 5v14m7-7H5"/>
                </svg>
                <span class="sr-only sm:not-sr-only"><span>Lapor masalah</span></span>
            </a>
        </div>
    </div>
</header>
