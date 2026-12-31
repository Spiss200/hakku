@props([
    'collapsible' => false,
])

@php
    $navGroups = [
        [
            'heading' => 'Utama',
            'items' => [
                ['route' => 'dashboard', 'pattern' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'home'],
                ['route' => 'cases.index', 'pattern' => 'cases.index', 'label' => 'Masalah saya', 'icon' => 'folder'],
                ['route' => 'cases.create', 'pattern' => 'cases.create', 'label' => 'Lapor masalah', 'icon' => 'plus'],
            ],
        ],
        [
            'heading' => 'Arsip & Acuan',
            'items' => [
                ['route' => 'inbox.index', 'pattern' => 'inbox.*', 'label' => 'Surat terkirim', 'icon' => 'inbox'],
                ['route' => 'corpus.index', 'pattern' => 'corpus.*', 'label' => 'Dasar hukum', 'icon' => 'book'],
            ],
        ],
    ];
    $isCollapsedExpr = $collapsible ? 'sidebarCollapsed' : 'false';
@endphp

<div class="flex flex-col h-full">
    {{-- Brand --}}
    <div
        class="pt-5 pb-4 border-b border-deep3 flex items-center"
        :class="{{ $isCollapsedExpr }} ? 'px-3 justify-center' : 'px-5 justify-between gap-2'"
    >
        <a
            href="{{ route('dashboard') }}"
            class="flex items-center gap-3 group min-h-[44px] min-w-0"
            title="HAKKU — Ringkasan"
        >
            <img
                src="/images/brand/hakku-mark.png"
                alt="Logo HakKu"
                width="36"
                height="36"
                class="w-9 h-9 object-contain shrink-0 transition-transform duration-200 group-hover:scale-[1.04]"
            >
            <span class="min-w-0" x-show="!({{ $isCollapsedExpr }})">
                <span class="block font-display text-xl font-semibold tracking-tight text-paper leading-none">HAKKU</span>
                <span class="block text-[11px] text-brass3/90 mt-1 truncate">Berkas Hak Konsumen</span>
            </span>
        </a>
    </div>

    {{-- Grouped Navigation with brass left rail & tooltips in icon-rail mode --}}
    <nav class="flex-1 py-5 space-y-5 overflow-y-auto overflow-x-visible" :class="{{ $isCollapsedExpr }} ? 'px-2.5' : 'px-3'" aria-label="Menu utama">
        @foreach ($navGroups as $group)
            <div class="space-y-1.5 {{ !$loop->first ? 'pt-5 border-t border-deep3/80' : '' }}">
                <p
                    class="px-3.5 text-label uppercase text-paper/70"
                    x-show="!({{ $isCollapsedExpr }})"
                >
                    {{ $group['heading'] }}
                </p>
                @foreach ($group['items'] as $item)
                    @php $active = request()->routeIs($item['pattern']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @if($active) aria-current="page" @endif
                        :title="{{ $isCollapsedExpr }} ? @js($item['label']) : ''"
                        aria-label="{{ $item['label'] }}"
                        class="hakku-nav-link relative flex items-center min-h-[44px] rounded-ctrl text-sm font-medium transition-colors duration-180 ease-hakku-standard {{ $active ? 'bg-deep2/90 text-brass3 border border-brass2/25 shadow-[inset_0_1px_0_rgba(240,212,138,0.12)]' : 'border border-transparent text-paper/80 hover:bg-deep2/60 hover:text-paper' }}"
                        :class="{{ $isCollapsedExpr }} ? 'justify-center px-0' : 'gap-3 px-3.5 py-2.5'"
                    >
                        <span class="hakku-nav-rail absolute left-0 top-2 bottom-2 w-[3px] rounded-pill bg-brass2" aria-hidden="true"></span>
                        @switch($item['icon'])
                            @case('home')
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6.5h-5V21H4a1 1 0 01-1-1v-9.5z"/></svg>
                                @break
                            @case('folder')
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                                @break
                            @case('plus')
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m7-7H5"/></svg>
                                @break
                            @case('inbox')
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                @break
                            @case('book')
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                @break
                        @endswitch
                        <span class="truncate" x-show="!({{ $isCollapsedExpr }})">{{ $item['label'] }}</span>
                        @if ($collapsible)
                            <span
                                x-show="sidebarCollapsed"
                                x-cloak
                                class="hakku-rail-tooltip absolute left-full ml-3 px-2.5 py-1.5 rounded-ctrl bg-deep border border-brass2/35 text-xs font-medium text-paper whitespace-nowrap shadow-lift z-50"
                                aria-hidden="true"
                            >{{ $item['label'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    {{-- User Footer --}}
    <div class="border-t border-deep3 bg-deep2/40" :class="{{ $isCollapsedExpr }} ? 'p-2.5 space-y-2' : 'p-4'">
        <div class="flex items-center gap-3" :class="{{ $isCollapsedExpr }} ? 'justify-center mb-0' : 'mb-3'">
            <a
                href="{{ route('profile.edit') }}"
                title="{{ auth()->user()->name }} — Profil"
                class="w-9 h-9 rounded-pill bg-deep3 border border-brass2/40 text-brass3 flex items-center justify-center font-semibold text-sm shrink-0 hover:border-brass3 transition-colors duration-150"
            >
                {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}
            </a>
            <div class="min-w-0" x-show="!({{ $isCollapsedExpr }})">
                <p class="text-sm font-medium text-paper truncate">{{ auth()->user()->name }}</p>
                <p class="text-[11px] text-paper/75 truncate font-mono">{{ auth()->user()->email }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2" x-show="!({{ $isCollapsedExpr }})">
            <a href="{{ route('profile.edit') }}" class="flex-1 text-center text-xs px-2.5 py-2 min-h-[44px] flex items-center justify-center rounded-ctrl bg-deep3/80 text-paper/90 hover:text-brass3 hover:bg-deep3 transition-colors duration-150">
                Profil
            </a>
            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                @csrf
                <button type="submit" class="w-full text-xs px-2.5 py-2 min-h-[44px] rounded-ctrl border border-deep3 text-paper/80 hover:border-brass2/50 hover:text-brass3 transition-colors duration-150">
                    Keluar
                </button>
            </form>
        </div>

        @if ($collapsible)
            <form method="POST" action="{{ route('logout') }}" x-show="sidebarCollapsed" x-cloak class="flex justify-center">
                @csrf
                <button
                    type="submit"
                    title="Keluar"
                    aria-label="Keluar"
                    class="w-10 h-10 rounded-ctrl border border-deep3 text-paper/80 hover:border-brass2/50 hover:text-brass3 inline-flex items-center justify-center transition-colors duration-150"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
                    </svg>
                </button>
            </form>
        @endif
    </div>
</div>
