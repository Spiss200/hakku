@props([
    'title' => null,
    'subtitle' => null,
])

@php
    $urgentAlertCount = 0;
    $waitingApprovalCount = 0;
    $notifItems = collect();
    $hasTopbarSearch = !request()->routeIs('cases.index');
    if (auth()->check()) {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $deadlineLimit = now($tz)->addDays(3);

        $waitingApprovalCount = \App\Models\DisputeCase::query()
            ->ownedBy(auth()->user())
            ->where('status', 'approval')
            ->count();

        $urgentAlertCount = \App\Models\DisputeCase::query()
            ->ownedBy(auth()->user())
            ->whereNotIn('status', ['won', 'lost'])
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', $deadlineLimit)
            ->count();

        $actionCases = \App\Models\DisputeCase::query()
            ->ownedBy(auth()->user())
            ->where(function ($q) use ($deadlineLimit) {
                $q->whereIn('status', ['approval', 'escalate_ready'])
                    ->orWhere(function ($q2) use ($deadlineLimit) {
                        $q2->whereNotIn('status', ['won', 'lost'])
                            ->whereNotNull('deadline_at')
                            ->where('deadline_at', '<=', $deadlineLimit);
                    });
            })
            ->orderByRaw("CASE status WHEN 'approval' THEN 1 WHEN 'escalate_ready' THEN 2 ELSE 3 END")
            ->orderByRaw('CASE WHEN deadline_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline_at')
            ->limit(12)
            ->get(['id', 'case_number', 'title', 'status', 'deadline_at']);

        $notifItems = $actionCases->map(function ($c) use ($tz) {
            $deadline = $c->deadline_at?->copy()->setTimezone($tz);
            $isOverdue = $deadline && $deadline->isPast() && !in_array($c->status, ['won', 'lost'], true);

            if ($c->status === 'approval') {
                $tag = 'Menunggu persetujuanmu';
                $tone = 'brass';
                $meta = $deadline ? 'Batas '.$deadline->translatedFormat('d M Y') : 'Draf siap ditinjau';
            } elseif ($c->status === 'escalate_ready') {
                $tag = 'Siap naik tingkat';
                $tone = 'terracotta';
                $meta = $deadline ? 'Batas '.$deadline->translatedFormat('d M Y') : 'Tinjau draf lanjutan';
            } elseif ($isOverdue) {
                $tag = 'Lewat batas waktu';
                $tone = 'terracotta';
                $meta = 'Jatuh tempo '.$deadline->translatedFormat('d M Y');
            } else {
                $tag = 'Batas ≤ 3 hari';
                $tone = 'amber';
                $meta = $deadline ? 'Jatuh tempo '.$deadline->translatedFormat('d M Y') : 'Perlu dicek segera';
            }

            return [
                'case_number' => $c->case_number,
                'title' => $c->title,
                'tag' => $tag,
                'tone' => $tone,
                'meta' => $meta,
                'url' => route('cases.show', $c->case_number),
            ];
        });
    }
    $notifCount = $notifItems->count();
@endphp

<header
    data-topbar="true"
    x-data="{
        scrolled: false,
        notifOpen: false,
        toggleNotif() {
            if (this.notifOpen) {
                this.closeNotif(true);
                return;
            }
            this.notifOpen = true;
            this.$nextTick(() => {
                const first = this.$refs.notifPanel?.querySelector('a, button');
                if (first) first.focus();
            });
        },
        closeNotif(returnFocus = true) {
            this.notifOpen = false;
            if (returnFocus) {
                this.$nextTick(() => { this.$refs.notifBtn?.focus(); });
            }
        }
    }"
    x-init="
        const onScroll = () => { scrolled = window.scrollY > 8 };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    "
    @keydown.escape.window="if (notifOpen) closeNotif(true)"
    @click.outside="if (notifOpen) closeNotif(false)"
    :class="scrolled ? 'topbar-scrolled' : ''"
    class="sticky top-0 z-40 bg-paper/85 backdrop-blur-md border-b border-line transition-shadow duration-200"
>
    <div class="relative max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 min-h-[4rem] sm:min-h-[4.25rem] py-2 sm:py-2.5 flex items-center justify-between gap-2 sm:gap-3">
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

            {{-- Lonceng dropdown notifikasi nyata (mobile & desktop) --}}
            <button
                type="button"
                x-ref="notifBtn"
                data-notif-toggle="true"
                @click="toggleNotif()"
                aria-haspopup="true"
                aria-expanded="false"
                :aria-expanded="notifOpen.toString()"
                aria-label="Notifikasi ({{ $notifCount }} menunggu)"
                title="Notifikasi ({{ $notifCount }} menunggu)"
                class="relative min-w-[44px] min-h-[44px] sm:min-w-[38px] sm:min-h-[38px] inline-flex items-center justify-center rounded-ctrl border border-line bg-card/85 text-ink2 hover:text-ink hover:bg-paper2 transition-colors duration-150 shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                @if ($notifCount > 0)
                    <span data-notif-dot="true" class="absolute top-2 right-2 sm:top-1.5 sm:right-1.5 w-2 h-2 rounded-pill bg-terracotta ring-2 ring-card" aria-hidden="true"></span>
                @endif
            </button>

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

        {{-- Panel dropdown notifikasi (absolute di bawah topbar, rata kanan, aman 12px di 320/390, z-50) --}}
        <div
            x-show="notifOpen"
            x-cloak
            x-ref="notifPanel"
            x-transition:enter="transition ease-hakku-entrance duration-180"
            x-transition:enter-start="opacity-0 -translate-y-1.5 scale-[0.98]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-hakku-exit duration-120"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]"
            data-notif-panel="true"
            role="dialog"
            aria-label="Notifikasi"
            class="absolute right-3 sm:right-6 lg:right-8 top-full mt-2 w-[min(92vw,360px)] z-50 rounded-hakku border border-line bg-card shadow-lift overflow-hidden"
        >
            <div class="px-4 py-3 border-b border-hairline bg-card2/80 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-display text-sm font-semibold text-ink">Notifikasi</p>
                    <p class="text-[11px] text-ink3 tabular-nums">
                        {{ $notifCount > 0 ? $notifCount.' berkas menunggu tindakan' : 'Tidak ada antrean mendesak' }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="closeNotif(true)"
                    class="min-w-[44px] min-h-[44px] -my-2 -mr-2 inline-flex items-center justify-center rounded-ctrl text-ink3 hover:text-ink hover:bg-paper2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
                    aria-label="Tutup notifikasi"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            @if ($notifItems->isEmpty())
                <x-notif-robot />
            @else
                <ul class="max-h-[min(56vh,360px)] overflow-y-auto divide-y divide-hairline">
                    @foreach ($notifItems as $item)
                        @php
                            $dotTone = match ($item['tone']) {
                                'brass' => 'bg-brass',
                                'terracotta' => 'bg-terracotta',
                                default => 'bg-amber',
                            };
                            $tagTone = match ($item['tone']) {
                                'brass' => 'text-brassInk bg-brass3/45 border-brass/35',
                                'terracotta' => 'text-terracotta bg-terracotta/10 border-terracotta/30',
                                default => 'text-amber bg-amber/10 border-amber/30',
                            };
                        @endphp
                        <li>
                            <a
                                href="{{ $item['url'] }}"
                                @click="closeNotif(false)"
                                class="flex items-start gap-3 px-4 py-3 min-h-[44px] hover:bg-paper2/75 transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-brass"
                            >
                                <span class="mt-1.5 w-2 h-2 rounded-pill shrink-0 {{ $dotTone }}" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1 space-y-1">
                                    <span class="flex flex-wrap items-center justify-between gap-1.5">
                                        <span class="font-mono text-[11px] font-semibold text-ink tabular-nums">{{ $item['case_number'] }}</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-pill border text-[10px] font-semibold leading-tight {{ $tagTone }}">{{ $item['tag'] }}</span>
                                    </span>
                                    <span class="block text-xs font-medium text-ink2 line-clamp-2 leading-snug">{{ $item['title'] }}</span>
                                    <span class="block font-mono text-[10px] text-ink3 tabular-nums">{{ $item['meta'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="border-t border-hairline bg-card2/70">
                <a
                    href="{{ route('cases.index') }}"
                    @click="closeNotif(false)"
                    class="flex items-center justify-between px-4 py-2.5 min-h-[44px] text-xs font-semibold text-ink hover:text-brass hover:bg-paper2/75 transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-brass"
                >
                    <span>Lihat semua masalah</span>
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</header>
