<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'HAKKU') }} — HAKKU</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="font-sans bg-paper text-ink antialiased overflow-x-hidden"
        x-data="{ sidebarOpen: false }"
        @keydown.escape.window="sidebarOpen = false"
    >
        <div class="min-h-screen flex w-full overflow-x-hidden">
            {{-- Sidebar Desktop --}}
            <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-deep text-paper z-30 border-r border-deep3">
                <x-sidebar />
            </aside>

            {{-- Sidebar Mobile Overlay --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                class="fixed inset-0 z-40 lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Menu navigasi"
            >
                <div class="fixed inset-0 bg-deep/60" @click="sidebarOpen = false"></div>
                <aside class="fixed inset-y-0 left-0 w-72 max-w-[85vw] bg-deep text-paper border-r border-deep3 shadow-lift z-50 flex flex-col">
                    <div class="absolute top-3 right-3">
                        <button
                            type="button"
                            @click="sidebarOpen = false"
                            class="p-2 rounded-lg text-paper/80 hover:text-brass3 hover:bg-deep2"
                            aria-label="Tutup menu"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    <x-sidebar />
                </aside>
            </div>

            {{-- Main Content Column --}}
            <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
                <x-topbar :title="$pageTitle ?? null" :subtitle="$pageSubtitle ?? null">
                    @isset($header)
                        {{ $header }}
                    @endisset
                </x-topbar>

                <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-7xl w-full mx-auto min-w-0">
                    <x-toast />

                    {{ $slot }}
                </main>

                <footer class="px-4 sm:px-6 lg:px-8 py-4 border-t border-line2 bg-paper2/60">
                    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-ink3">
                        <p>
                            <span class="font-semibold text-ink2">Disclaimer:</span>
                            HAKKU adalah prototipe pendamping administratif dengan data dummy. Korpus aturan merupakan <strong>ringkasan</strong>, bukan kutipan verbatim undang-undang, dan <strong>bukan nasihat hukum</strong>.
                        </p>
                        <p class="font-mono text-[11px] text-ink3 shrink-0">
                            WIB (Asia/Jakarta) · AI Mode: {{ strtoupper((string) config('hakku.llm.provider', 'fallback')) }}
                        </p>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
