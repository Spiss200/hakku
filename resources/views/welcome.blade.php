<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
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
            <header class="sticky top-0 z-20 bg-paper/95 border-b border-hairline">
                <div class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 min-h-[4.25rem] py-2.5 flex items-center justify-between gap-4">
                    <a href="/" class="inline-flex items-center gap-3 min-h-[44px]">
                        <x-brass-seal :compact="true" label="Segel HAKKU" />
                        <span>
                            <span class="block font-display text-xl font-semibold tracking-tight text-ink leading-none">HAKKU</span>
                            <span class="block text-label uppercase text-ink3 mt-0.5 hidden sm:block">Berkas Hak Konsumen</span>
                        </span>
                    </a>

                    @if (Route::has('login'))
                        <nav class="flex items-center gap-2" aria-label="Navigasi utama">
                            @auth
                                <a href="{{ url('/dashboard') }}" class="inline-flex items-center min-h-[44px] px-5 py-2 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 transition-colors duration-150">
                                    Ringkasan
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-ctrl border border-line bg-card text-sm font-medium text-ink hover:bg-paper2 transition-colors duration-150">
                                    Masuk
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="inline-flex items-center min-h-[44px] px-5 py-2 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 transition-colors duration-150">
                                        Daftar
                                    </a>
                                @endif
                            @endauth
                        </nav>
                    @endif
                </div>
            </header>

            <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16 space-y-section">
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
                            <a href="{{ route('login') }}" class="hakku-btn-primary inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                                Masuk ke akun demo
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl border border-line bg-card text-ink text-sm font-semibold hover:bg-paper2 transition-colors duration-150">
                                    Daftar akun baru
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Panel ink gelap: 3 langkah cara kerja dengan ambient halus --}}
                    <div class="lg:col-span-5 surface-l3 surface-l3-ambient p-6 sm:p-8 text-paper space-y-5 hakku-reveal" style="animation-delay: 80ms;">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-label uppercase text-brass3/85">Alur berkas</p>
                                <h2 class="font-display text-h2 font-semibold text-paper mt-1">Cara kerjanya</h2>
                            </div>
                            <span class="font-mono text-xs tabular-nums px-2.5 py-1 rounded-pill border border-brass2/30 bg-deep3 text-brass3">3 langkah</span>
                        </div>
                        <ol class="space-y-4 text-sm text-paper/85">
                            <li class="flex items-start gap-3 hakku-reveal" style="animation-delay: 120ms;">
                                <span class="w-7 h-7 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">1</span>
                                <span>Ceritakan masalah dan lampirkan bukti pendukungmu.</span>
                            </li>
                            <li class="flex items-start gap-3 hakku-reveal" style="animation-delay: 200ms;">
                                <span class="w-7 h-7 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">2</span>
                                <span>AI membantu menyusun surat dan sistem mengecek kecocokan bukti serta dasar hukum.</span>
                            </li>
                            <li class="flex items-start gap-3 hakku-reveal" style="animation-delay: 280ms;">
                                <span class="w-7 h-7 rounded-pill bg-brass2 text-brassInk font-mono text-xs font-bold tabular-nums flex items-center justify-center shrink-0 mt-0.5">3</span>
                                <span>Kamu membaca surat, mencentang persetujuan, lalu mengirim lewat jalur bertahap.</span>
                            </li>
                        </ol>
                    </div>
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

            <footer class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 border-t border-hairline text-xs text-ink3">
                Prototipe lomba dengan data contoh (dummy). Dasar hukum di dalam aplikasi adalah ringkasan internal, bukan nasihat hukum.
            </footer>
        </div>
    </body>
</html>
