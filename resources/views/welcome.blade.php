<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>HAKKU — Pendamping Hak Konsumen</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-paper text-ink antialiased overflow-x-hidden">
        <div class="min-h-screen flex flex-col">
            <header class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between gap-4">
                <a href="/" class="inline-flex items-center gap-3 min-h-[44px]">
                    <span class="w-10 h-10 rounded-hakku bg-deep text-brass2 flex items-center justify-center font-display font-bold text-lg shadow-soft border border-deep3">
                        H
                    </span>
                    <span class="font-display text-xl font-semibold tracking-tight text-ink">HAKKU</span>
                </a>

                @if (Route::has('login'))
                    <nav class="flex items-center gap-2">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                                Ringkasan
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card text-sm font-medium text-ink hover:bg-paper2 transition-colors">
                                Masuk
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                                    Daftar
                                </a>
                            @endif
                        @endauth
                    </nav>
                @endif
            </header>

            <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-10 sm:py-16 flex flex-col justify-center">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7 space-y-5">
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-brass3/45 border border-brass/35 text-xs font-semibold text-brassInk">
                            Prototipe lomba · data contoh
                        </span>
                        <h1 class="font-display text-3xl sm:text-5xl font-semibold tracking-tight text-ink leading-tight">
                            Urus pengaduan hak konsumen dengan lebih tenang dan rapi.
                        </h1>
                        <p class="text-base text-ink2 leading-relaxed max-w-xl">
                            HAKKU membantu kamu mengumpulkan bukti, menyusun surat pengaduan dengan rujukan dasar hukum, mengecek keamanannya, dan memastikan surat hanya dikirim setelah kamu menyetujuinya.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-[44px] px-6 py-3 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
                                Masuk ke akun demo
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center min-h-[44px] px-6 py-3 rounded-xl border border-line bg-card text-ink text-sm font-semibold hover:bg-paper2 transition-colors">
                                    Daftar akun baru
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="lg:col-span-5 bg-card border border-line rounded-hakku p-6 shadow-soft space-y-4">
                        <h2 class="font-display text-lg font-semibold text-ink">Cara kerjanya</h2>
                        <ol class="space-y-3 text-sm text-ink2">
                            <li class="flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-deep text-brass3 font-mono text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                                <span>Ceritakan masalah dan lampirkan bukti pendukungmu.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-deep text-brass3 font-mono text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                                <span>AI membantu menyusun surat dan sistem mengecek kecocokan bukti serta dasar hukum.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-deep text-brass3 font-mono text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                                <span>Kamu membaca surat, mencentang persetujuan, lalu mengirim lewat jalur bertahap.</span>
                            </li>
                        </ol>
                    </div>
                </div>
            </main>

            <footer class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-6 border-t border-line2 text-xs text-ink3">
                Prototipe lomba dengan data contoh (dummy). Dasar hukum di dalam aplikasi adalah ringkasan internal, bukan nasihat hukum.
            </footer>
        </div>
    </body>
</html>
