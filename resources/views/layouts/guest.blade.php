<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0C2129">

        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">

        <title>{{ isset($title) && trim((string) $title) !== '' ? trim((string) $title).' — HAKKU' : 'Pendamping Hak Konsumen — HAKKU' }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-paper text-ink antialiased overflow-x-hidden">
        <div class="min-h-screen flex flex-col justify-between">
            <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 flex items-center">
                <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-bento lg:gap-8 items-center">
                    {{-- Panel kiri: ink gelap dengan gradien ambient halus (header ringkas di mobile, panel penuh di desktop) --}}
                    <section class="lg:col-span-5 surface-l3 surface-l3-ambient p-6 sm:p-8 text-paper flex flex-col justify-between gap-6 hakku-reveal">
                        <div class="space-y-5">
                            <a href="/" class="inline-flex items-center gap-3 group min-h-[44px]">
                                <x-brass-seal :compact="true" label="Segel HAKKU" />
                                <span>
                                    <span class="block font-display text-2xl font-semibold tracking-tight text-paper leading-none">HAKKU</span>
                                    <span class="block text-label uppercase text-brass3/85 mt-1">Berkas Hak Konsumen</span>
                                </span>
                            </a>

                            <div class="space-y-2">
                                <h2 class="font-display text-h2 sm:text-[26px] font-semibold leading-snug text-paper">
                                    Urus pengaduan hak konsumen dengan lebih tenang dan rapi.
                                </h2>
                                <p class="text-sm text-paper/75 leading-relaxed hidden sm:block">
                                    Kumpulkan bukti, susun surat dengan rujukan dasar hukum, dan pastikan surat hanya dikirim setelah kamu sendiri yang menyetujuinya.
                                </p>
                            </div>
                        </div>

                        {{-- 3 langkah cara kerja (reveal berurutan di desktop) --}}
                        <ol class="hidden lg:block space-y-3.5 pt-5 border-t border-brass2/25 text-sm text-paper/85">
                            <li class="flex items-start gap-3 hakku-reveal" style="animation-delay: 80ms;">
                                <span class="w-6 h-6 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">1</span>
                                <span>Ceritakan masalah dan lampirkan bukti pendukungmu.</span>
                            </li>
                            <li class="flex items-start gap-3 hakku-reveal" style="animation-delay: 160ms;">
                                <span class="w-6 h-6 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">2</span>
                                <span>AI menyusun surat, sistem mengecek kecocokan bukti &amp; dasar hukum.</span>
                            </li>
                            <li class="flex items-start gap-3 hakku-reveal" style="animation-delay: 240ms;">
                                <span class="w-6 h-6 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">3</span>
                                <span>Kamu membaca surat, mencentang persetujuan, lalu mengirim bertahap.</span>
                            </li>
                        </ol>

                        <p class="hidden lg:block text-[11px] text-paper/55 leading-relaxed">
                            Prototipe lomba · data dummy · bukan nasihat hukum.
                        </p>
                    </section>

                    {{-- Panel kanan: kartu kertas hangat untuk form --}}
                    <section class="lg:col-span-7 flex flex-col items-center lg:items-stretch">
                        <div class="w-full max-w-lg lg:max-w-none surface-l1 p-6 sm:p-8 lg:p-10 hakku-reveal" style="animation-delay: 60ms;">
                            {{ $slot }}
                        </div>
                    </section>
                </div>
            </main>

            <footer class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-6 pt-2 text-xs text-ink3 text-center lg:text-left">
                Prototipe lomba dengan data contoh (dummy). Dasar hukum di dalam aplikasi adalah ringkasan internal, bukan nasihat hukum.
            </footer>
        </div>
    </body>
</html>
