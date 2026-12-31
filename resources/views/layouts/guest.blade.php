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

        <title>{{ isset($title) && trim((string) $title) !== '' ? trim((string) $title).' — HAKKU' : 'Pendamping Hak Konsumen — HAKKU' }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-paper text-ink antialiased overflow-x-clip">
        <x-bg-ornament variant="auth" />
        <div class="relative z-10 min-h-screen flex flex-col justify-between">
            <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-10 flex items-center">
                <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-bento lg:gap-6 items-stretch">
                    {{-- Panel kiri: ink gelap sama tinggi dengan form kanan (archival frame + watermark H) --}}
                    <section class="lg:col-span-5 surface-l3 surface-l3-ambient surface-l3-sheen archival-frame auth-hero-compact p-6 sm:p-9 text-paper flex flex-col justify-between gap-6 hakku-reveal">
                        <span class="editorial-watermark" aria-hidden="true">H</span>
                        <div class="space-y-4">
                            <a href="/" class="inline-flex items-center gap-3 group min-h-[44px]">
                                <img src="/images/brand/hakku-mark.png" alt="Logo HakKu" width="40" height="40" class="w-10 h-10 object-contain shrink-0 brass-seal-stamp">
                                <span>
                                    <span class="block font-display text-2xl font-semibold tracking-tight text-paper leading-none">HAKKU</span>
                                    <span class="block text-label uppercase text-brass3 mt-1">Berkas Hak Konsumen</span>
                                </span>
                            </a>

                            <div class="space-y-2">
                                <h2 class="font-display text-h2 sm:text-[26px] font-semibold leading-snug text-paper">
                                    Urus pengaduan hak konsumen dengan lebih tenang dan rapi.
                                </h2>
                                <p class="auth-hero-sub text-sm text-paper/85 leading-relaxed hidden sm:block">
                                    Kumpulkan bukti, susun surat dengan rujukan dasar hukum, dan pastikan surat hanya dikirim setelah kamu sendiri yang menyetujuinya.
                                </p>
                            </div>
                        </div>

                        {{-- 3 langkah cara kerja dengan garis penghubung vertikal --}}
                        <ol class="auth-hero-steps hidden lg:block relative space-y-3.5 pt-5 border-t border-brass2/25 text-sm text-paper/90">
                            <li class="relative flex items-start gap-3 hakku-reveal" style="animation-delay: 80ms;">
                                <span class="relative z-10 w-6 h-6 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">1</span>
                                <span class="absolute left-[11px] top-7 bottom-[-14px] w-px bg-brass2/40" aria-hidden="true"></span>
                                <span>Ceritakan masalah dan lampirkan bukti pendukungmu.</span>
                            </li>
                            <li class="relative flex items-start gap-3 hakku-reveal" style="animation-delay: 160ms;">
                                <span class="relative z-10 w-6 h-6 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">2</span>
                                <span class="absolute left-[11px] top-7 bottom-[-14px] w-px bg-brass2/40" aria-hidden="true"></span>
                                <span>AI menyusun surat, sistem mengecek kecocokan bukti &amp; dasar hukum.</span>
                            </li>
                            <li class="relative flex items-start gap-3 hakku-reveal" style="animation-delay: 240ms;">
                                <span class="relative z-10 w-6 h-6 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">3</span>
                                <span>Kamu membaca surat, mencentang persetujuan, lalu mengirim bertahap.</span>
                            </li>
                        </ol>

                        <p class="auth-hero-sub hidden lg:block text-[11px] text-paper/75 leading-relaxed">
                            Prototipe lomba · data dummy · bukan nasihat hukum.
                        </p>
                    </section>

                    {{-- Panel kanan: kartu kertas hangat sama tinggi untuk form --}}
                    <section class="lg:col-span-7 flex flex-col items-center lg:items-stretch">
                        <div class="w-full flex-1 flex flex-col justify-center max-w-lg lg:max-w-none surface-l1 p-6 sm:p-9 lg:p-11 hakku-reveal" style="animation-delay: 60ms;">
                            {{ $slot }}
                        </div>
                    </section>
                </div>
            </main>

            <footer class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-5 pt-2 text-xs text-ink3" x-data="{ disclaimerOpen: false }">
                <div class="flex items-center justify-center lg:justify-start gap-1.5">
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
                <p x-show="disclaimerOpen" x-cloak class="mt-1.5 text-center lg:text-left text-xs text-ink2 leading-relaxed">
                    Prototipe lomba dengan data contoh (dummy). Dasar hukum di dalam aplikasi adalah ringkasan internal, bukan kutipan verbatim undang-undang, dan bukan nasihat hukum.
                </p>
            </footer>
        </div>
    </body>
</html>
