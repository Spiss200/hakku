<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0C2129">

        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" href="/images/brand/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="/images/brand/hakku-mark-32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/brand/hakku-mark-16.png">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/images/brand/hakku-mark-180.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta property="og:title" content="HAKKU — Berkas Hak Konsumen">
        <meta property="og:description" content="Pendamping penyusunan pengaduan hak konsumen berbasis bukti, verifikasi deterministik, dan persetujuan manusia.">
        <meta property="og:image" content="{{ url('/images/brand/og.png') }}">
        <meta property="og:type" content="website">

        <title>{{ isset($title) && trim((string) $title) !== '' ? trim((string) $title).' — HAKKU' : 'Ringkasan — HAKKU' }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="font-sans bg-paper text-ink antialiased overflow-x-clip"
        x-data="{
            sidebarOpen: false,
            sidebarCollapsed: (() => {
                try { return localStorage.getItem('hakku.sidebarCollapsed') === '1'; } catch (e) { return false; }
            })(),
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                try { localStorage.setItem('hakku.sidebarCollapsed', this.sidebarCollapsed ? '1' : '0'); } catch (e) {}
            }
        }"
        @keydown.escape.window="sidebarOpen = false"
    >
        <div class="hakku-scroll-progress" aria-hidden="true"></div>
        <x-bg-ornament variant="app" />

        <div class="relative z-10 min-h-screen flex w-full overflow-x-clip">
            {{-- Sidebar Desktop collapsible (256px <-> 72px icon rail) --}}
            <aside
                class="hakku-sidebar-desktop hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 bg-gradient-to-b from-deep via-deep to-deep2 text-paper z-30 border-r border-deep3 lg:w-64"
                :class="sidebarCollapsed ? 'lg:w-[72px]' : 'lg:w-64'"
                data-desktop-sidebar="true"
            >
                <x-sidebar :collapsible="true" />
            </aside>

            {{-- Sidebar Mobile Overlay (slide-in + backdrop blur) --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                class="fixed inset-0 z-50 lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Menu navigasi"
            >
                <div
                    x-show="sidebarOpen"
                    x-transition:enter="transition ease-hakku-standard duration-180"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-hakku-exit duration-120"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-deep/60 backdrop-blur-[2px]"
                    @click="sidebarOpen = false"
                ></div>
                <aside
                    x-show="sidebarOpen"
                    x-transition:enter="transition ease-hakku-entrance duration-240"
                    x-transition:enter-start="-translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-hakku-exit duration-180"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="-translate-x-full"
                    class="fixed inset-y-0 left-0 w-72 max-w-[85vw] bg-gradient-to-b from-deep via-deep to-deep2 text-paper border-r border-deep3 shadow-lift z-50 flex flex-col"
                >
                    <div class="absolute top-3 right-3">
                        <button
                            type="button"
                            @click="sidebarOpen = false"
                            class="p-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-ctrl text-paper/80 hover:text-brass3 hover:bg-deep2 transition-colors duration-150"
                            aria-label="Tutup menu"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    <x-sidebar :collapsible="false" />
                </aside>
            </div>

            {{-- Main Content Column --}}
            <div
                class="hakku-main-desktop flex-1 flex flex-col min-w-0 lg:pl-64"
                :class="sidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-64'"
            >
                <x-topbar :title="$pageTitle ?? null" :subtitle="$pageSubtitle ?? null">
                    @isset($header)
                        {{ $header }}
                    @endisset
                </x-topbar>

                <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 sm:py-8 max-w-7xl w-full mx-auto min-w-0">
                    <x-toast />

                    {{ $slot }}
                </main>

                <footer class="px-4 sm:px-6 lg:px-8 py-3 border-t border-hairline bg-paper2/50" x-data="{ disclaimerOpen: false }">
                    <div class="max-w-7xl mx-auto">
                        <div class="flex items-center justify-between gap-2 text-xs text-ink3">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="truncate">Prototipe lomba (data contoh) · <strong>bukan nasihat hukum</strong>.</span>
                                <button
                                    type="button"
                                    @click="disclaimerOpen = !disclaimerOpen"
                                    :aria-expanded="disclaimerOpen.toString()"
                                    aria-label="Buka penjelasan lengkap catatan hukum"
                                    class="min-w-[44px] min-h-[44px] -my-2.5 inline-flex items-center justify-center rounded-pill text-ink2 hover:text-brass focus-visible:outline-brass shrink-0"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>
                                    </svg>
                                </button>
                            </div>
                            <p class="text-[11px] font-mono tabular-nums text-ink3 shrink-0">WIB</p>
                        </div>
                        <p x-show="disclaimerOpen" x-cloak class="mt-2 pt-2 border-t border-hairline text-xs text-ink2 leading-relaxed">
                            HAKKU adalah prototipe lomba dengan data contoh (dummy). Dasar hukum di aplikasi adalah <strong>ringkasan</strong>, bukan kutipan kata per kata undang-undang, dan <strong>bukan nasihat hukum</strong>.
                        </p>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
