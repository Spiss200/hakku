<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0C2129">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <title>Beranda — HAKKU</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-paper text-ink antialiased overflow-x-hidden">
        <div class="min-h-screen flex flex-col">
            <header class="sticky top-0 z-20 bg-paper/85 backdrop-blur-md border-b border-hairline">
                <div class="w-full max-w-6xl mx-auto px-3 sm:px-6 lg:px-8 min-h-[4.25rem] py-2.5 flex items-center justify-between gap-2 sm:gap-4">
                    <a href="/" class="inline-flex items-center gap-2 sm:gap-3 min-h-[44px] shrink-0">
                        <x-brass-seal :compact="true" label="Segel HAKKU" />
                        <span>
                            <span class="block font-display text-lg sm:text-xl font-semibold tracking-tight text-ink leading-none">HAKKU</span>
                            <span class="block text-label uppercase text-ink3 mt-0.5 hidden sm:block">Berkas Hak Konsumen</span>
                        </span>
                    </a>

                    @if (Route::has('login'))
                        <nav class="flex items-center gap-1.5 sm:gap-2 shrink-0" aria-label="Navigasi utama">
                            @auth
                                <a href="{{ url('/dashboard') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center min-h-[44px] px-4 sm:px-5 py-2 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3">
                                    Ringkasan
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="active:scale-[0.98] inline-flex items-center min-h-[44px] px-3 sm:px-4 py-2 rounded-ctrl border border-line bg-card text-sm font-medium text-ink hover:bg-paper2 transition-colors duration-150">
                                    Masuk
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center min-h-[44px] px-3.5 sm:px-5 py-2 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3">
                                        Daftar
                                    </a>
                                @endif
                            @endauth
                        </nav>
                    @endif
                </div>
            </header>

            <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-section">
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7 space-y-5 hakku-reveal">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-pill bg-brass3/45 border border-brass/35 text-label uppercase text-brassInk">
                            Prototipe lomba · data contoh
                        </span>
                        <h1 class="font-display text-3xl sm:text-5xl font-semibold tracking-tight text-ink letterpress leading-[1.08]">
                            Urus pengaduan hak konsumen dengan lebih tenang dan rapi.
                        </h1>
                        <p class="text-body sm:text-base text-ink2 leading-relaxed max-w-xl">
                            HAKKU membantu kamu mengumpulkan bukti, menyusun surat pengaduan dengan rujukan dasar hukum, mengecek keamanannya, dan memastikan surat hanya dikirim setelah kamu menyetujuinya.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            <a href="{{ route('login') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                                Masuk ke akun demo
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl border border-line bg-card text-ink text-sm font-semibold hover:bg-paper2 transition-colors duration-150">
                                    Daftar akun baru
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- H18.7: SATU kartu pratinjau produk above-the-fold sebelum blok "Cara kerjanya" --}}
                    <aside class="lg:col-span-5 surface-l1 p-5 sm:p-6 space-y-4 hakku-reveal" style="animation-delay: 80ms;" aria-label="Pratinjau pemeriksaan surat contoh">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-label uppercase text-brass">Pratinjau · data contoh</p>
                                <p class="font-mono text-xs font-bold text-ink mt-1 tabular-nums">HK-2026-0001</p>
                                <h2 class="font-display text-lg font-semibold text-ink leading-snug mt-0.5">
                                    Refund paket elektronik rusak
                                </h2>
                            </div>
                            <x-brass-seal :compact="true" label="Sudah dicek — aman dikirim" />
                        </div>

                        <div class="surface-l2 p-3.5 font-mono text-xs text-ink leading-relaxed tabular-nums space-y-1.5">
                            <p>Merujuk <span class="px-1.5 py-0.5 rounded bg-indigo/10 text-indigo font-bold">[R3]</span> dengan lampiran <span class="px-1.5 py-0.5 rounded bg-emerald/10 text-emerald font-bold">[B1]</span> dan <span class="px-1.5 py-0.5 rounded bg-emerald/10 text-emerald font-bold">[B2]</span>.</p>
                            <p class="text-ink2">Jumlah diminta: <strong class="text-ink">Rp1.450.000</strong></p>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-xs pt-2 border-t border-hairline">
                            <span class="font-semibold text-emerald">Sudah dicek — aman dikirim</span>
                            <span class="font-mono text-[11px] text-ink3 tabular-nums">versi 1</span>
                        </div>
                    </aside>
                </section>

                {{-- Blok Cara kerjanya (panel ink gelap + garis vertikal penghubung 1→2→3) --}}
                <section class="surface-l3 surface-l3-ambient p-6 sm:p-8 text-paper space-y-6 hakku-reveal" style="animation-delay: 120ms;">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-label uppercase text-brass3">Alur berkas</p>
                            <h2 class="font-display text-h2 font-semibold text-paper mt-1">Cara kerjanya</h2>
                        </div>
                        <span class="font-mono text-xs tabular-nums px-2.5 py-1 rounded-pill border border-brass2/35 bg-deep3 text-brass3">3 langkah</span>
                    </div>
                    <ol class="relative grid grid-cols-1 md:grid-cols-3 gap-6 text-sm text-paper/90">
                        <li class="relative flex items-start gap-3 hakku-reveal" style="animation-delay: 160ms;">
                            <span class="relative z-10 w-7 h-7 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <span class="md:hidden absolute left-[13px] top-8 bottom-[-24px] w-px bg-brass2/40" aria-hidden="true"></span>
                            <span>Ceritakan masalah dan lampirkan bukti pendukungmu.</span>
                        </li>
                        <li class="relative flex items-start gap-3 hakku-reveal" style="animation-delay: 220ms;">
                            <span class="relative z-10 w-7 h-7 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span class="md:hidden absolute left-[13px] top-8 bottom-[-24px] w-px bg-brass2/40" aria-hidden="true"></span>
                            <span>AI membantu menyusun surat dan sistem mengecek kecocokan bukti serta dasar hukum.</span>
                        </li>
                        <li class="relative flex items-start gap-3 hakku-reveal" style="animation-delay: 280ms;">
                            <span class="relative z-10 w-7 h-7 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span>Kamu membaca surat, mencentang persetujuan, lalu mengirim lewat jalur bertahap.</span>
                        </li>
                    </ol>
                </section>

                <div class="brass-rule" aria-hidden="true"></div>

                <section class="grid grid-cols-1 md:grid-cols-3 gap-bento items-start" aria-label="Keunggulan utama">
                    <div class="surface-l1 surface-l1-hover p-5 space-y-2 border-l-[3px] border-l-emerald">
                        <p class="text-label uppercase text-emerald">Pemeriksaan jujur</p>
                        <h3 class="font-display text-lg font-semibold text-ink">Setiap kutipan dicek ulang</h3>
                        <p class="text-sm text-ink2 leading-relaxed">Sistem memverifikasi rujukan dasar hukum, bukti milikmu, dan menyamarkan data sensitif sebelum disetujui.</p>
                    </div>
                    <div class="surface-l1 surface-l1-hover p-5 space-y-2 border-l-[3px] border-l-brass">
                        <p class="text-label uppercase text-brass">Kendali penuh</p>
                        <h3 class="font-display text-lg font-semibold text-ink">Manusia yang menyetujui</h3>
                        <p class="text-sm text-ink2 leading-relaxed">Surat tidak pernah dikirim otomatis oleh AI. Kamu wajib membaca dan mencentang izin sebelum pengiriman.</p>
                    </div>
                    <div class="surface-l1 surface-l1-hover p-5 space-y-2 border-l-[3px] border-l-indigo">
                        <p class="text-label uppercase text-indigo">Jalur bertahap</p>
                        <h3 class="font-display text-lg font-semibold text-ink">Naik tingkat terukur</h3>
                        <p class="text-sm text-ink2 leading-relaxed">Pantau batas waktu balasan dari penjual hingga platform, bank, OJK, BPSK, atau LAPS SJK dalam satu tempat.</p>
                    </div>
                </section>
            </main>

            <footer class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 border-t border-hairline text-xs text-ink3" x-data="{ disclaimerOpen: false }">
                <div class="flex items-center gap-1.5">
                    <span>Prototipe lomba (data contoh) · <strong>bukan nasihat hukum</strong>.</span>
                    <button
                        type="button"
                        @click="disclaimerOpen = !disclaimerOpen"
                        :aria-expanded="disclaimerOpen.toString()"
                        aria-label="Buka penjelasan lengkap catatan hukum"
                        class="min-w-[44px] min-h-[44px] -my-2 inline-flex items-center justify-center rounded-pill text-ink2 hover:text-brass shrink-0"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>
                        </svg>
                    </button>
                </div>
                <p x-show="disclaimerOpen" x-cloak class="mt-1.5 text-xs text-ink2 leading-relaxed">
                    Prototipe lomba dengan data contoh (dummy). Dasar hukum di dalam aplikasi adalah ringkasan internal, bukan kutipan kata per kata undang-undang, dan bukan nasihat hukum.
                </p>
            </footer>
        </div>
    </body>
</html>
