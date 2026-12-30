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

            <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-10 sm:space-y-12">
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    <div class="lg:col-span-6 space-y-5 hakku-reveal">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-pill bg-brass3/45 border border-brass/35 text-label uppercase text-brassInk">
                            Prototipe lomba · data contoh
                        </span>
                        <h1 class="font-display text-3xl sm:text-[46px] font-semibold tracking-tight text-ink letterpress leading-[1.08]">
                            Urus pengaduan hak konsumen dengan lebih tenang dan rapi.
                        </h1>
                        <p class="text-body sm:text-[15.5px] text-ink2 leading-relaxed max-w-lg">
                            HAKKU membantu kamu mengumpulkan bukti, menyusun surat pengaduan dengan rujukan dasar hukum, mengecek keamanannya, dan memastikan surat hanya dikirim setelah kamu menyetujuinya.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="{{ route('login') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                                Masuk ke akun demo
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl border border-line bg-card text-ink text-sm font-semibold hover:bg-paper2 transition-colors duration-150">
                                    Daftar akun baru
                                </a>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-hairline flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-ink2">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-pill bg-emerald" aria-hidden="true"></span>
                                Rujukan terverifikasi
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-pill bg-brass" aria-hidden="true"></span>
                                Wajib persetujuanmu
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-pill bg-deep2" aria-hidden="true"></span>
                                Tanpa kirim otomatis
                            </span>
                        </div>
                    </div>

                    {{-- Stacked archival dossier preview di above-the-fold --}}
                    <div class="lg:col-span-6 dossier-stack sm:mr-2 hakku-reveal" style="animation-delay: 80ms;">
                        <aside class="dossier-paper p-6 sm:p-7 space-y-4" aria-label="Pratinjau pemeriksaan surat contoh">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-label uppercase text-brass">Pratinjau · data contoh</p>
                                    <p class="font-mono text-xs font-bold text-ink2 tabular-nums">No. HK-2026-0001</p>
                                    <h2 class="font-display text-xl font-semibold text-ink leading-snug">
                                        Refund paket elektronik rusak
                                    </h2>
                                </div>
                                <x-brass-seal :compact="true" label="Sudah dicek — aman dikirim" />
                            </div>

                            <div class="hairline-brass-double" aria-hidden="true"></div>

                            <div class="space-y-2.5 font-mono text-[13px] text-ink leading-[1.7] tabular-nums">
                                <p>
                                    Merujuk dasar hukum <span class="px-1.5 py-0.5 rounded border border-indigo/25 bg-indigo/10 text-indigo font-bold text-[11px]">R3</span>
                                    dengan bukti <span class="px-1.5 py-0.5 rounded border border-emerald/25 bg-emerald/10 text-emerald font-bold text-[11px]">B1</span>
                                    dan <span class="px-1.5 py-0.5 rounded border border-emerald/25 bg-emerald/10 text-emerald font-bold text-[11px]">B2</span>.
                                </p>
                                <div class="surface-l2 px-4 py-3 flex items-baseline justify-between gap-3">
                                    <span class="font-sans text-xs text-ink2">Jumlah uang yang diminta</span>
                                    <strong class="font-mono text-base font-bold text-ink tabular-nums">Rp1.450.000</strong>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 text-xs pt-3 border-t border-hairline">
                                <span class="inline-flex items-center gap-1.5 font-semibold text-emerald">
                                    <span class="w-2 h-2 rounded-pill bg-emerald" aria-hidden="true"></span>
                                    Sudah dicek — aman dikirim
                                </span>
                                <span class="font-mono text-[11px] px-2 py-0.5 rounded-pill bg-paper2 border border-line text-ink2 tabular-nums">versi 1</span>
                            </div>
                        </aside>
                    </div>
                </section>

                {{-- Blok Cara kerjanya (panel ink gelap + bingkai arsip kuningan + watermark H) --}}
                <section class="surface-l3 surface-l3-ambient archival-frame p-6 sm:p-9 text-paper space-y-6 hakku-reveal" style="animation-delay: 120ms;">
                    <span class="editorial-watermark" aria-hidden="true">H</span>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-label uppercase text-brass3">Alur berkas</p>
                            <h2 class="font-display text-2xl font-semibold text-paper mt-1">Cara kerjanya</h2>
                        </div>
                        <span class="font-mono text-xs tabular-nums px-3 py-1 rounded-pill border border-brass2/35 bg-deep3 text-brass3">3 langkah</span>
                    </div>
                    <ol class="relative grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8 text-sm text-paper/90">
                        <li class="relative flex flex-row md:flex-col items-start gap-3.5 md:gap-2 hakku-reveal" style="animation-delay: 160ms;">
                            <span class="font-display text-2xl sm:text-3xl font-semibold text-brass3 leading-none shrink-0 tabular-nums">01</span>
                            <span class="hidden md:block w-full h-px bg-brass2/30 my-1" aria-hidden="true"></span>
                            <span class="leading-relaxed">Ceritakan masalah dan lampirkan bukti pendukungmu.</span>
                        </li>
                        <li class="relative flex flex-row md:flex-col items-start gap-3.5 md:gap-2 hakku-reveal" style="animation-delay: 220ms;">
                            <span class="font-display text-2xl sm:text-3xl font-semibold text-brass3 leading-none shrink-0 tabular-nums">02</span>
                            <span class="hidden md:block w-full h-px bg-brass2/30 my-1" aria-hidden="true"></span>
                            <span class="leading-relaxed">AI membantu menyusun surat dan sistem mengecek kecocokan bukti serta dasar hukum.</span>
                        </li>
                        <li class="relative flex flex-row md:flex-col items-start gap-3.5 md:gap-2 hakku-reveal" style="animation-delay: 280ms;">
                            <span class="font-display text-2xl sm:text-3xl font-semibold text-brass3 leading-none shrink-0 tabular-nums">03</span>
                            <span class="hidden md:block w-full h-px bg-brass2/30 my-1" aria-hidden="true"></span>
                            <span class="leading-relaxed">Kamu membaca surat, mencentang persetujuan, lalu mengirim lewat jalur bertahap.</span>
                        </li>
                    </ol>
                </section>

                <div class="hairline-brass-double" aria-hidden="true"></div>

                <section class="grid grid-cols-1 md:grid-cols-3 gap-bento items-stretch" aria-label="Keunggulan utama">
                    <div class="surface-l1 surface-l1-hover p-6 space-y-2.5">
                        <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-emerald inline-flex items-center justify-center" aria-hidden="true">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-label uppercase text-ink3 pt-1">Pemeriksaan jujur</p>
                        <h3 class="font-display text-xl font-semibold text-ink">Setiap kutipan dicek ulang</h3>
                        <p class="text-sm text-ink2 leading-relaxed">Sistem memverifikasi rujukan dasar hukum, bukti milikmu, dan menyamarkan data sensitif sebelum disetujui.</p>
                    </div>
                    <div class="surface-l1 surface-l1-hover p-6 space-y-2.5">
                        <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-brass inline-flex items-center justify-center" aria-hidden="true">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 11c0 1.657-1.343 3-3 3s-3-1.343-3-3 1.343-3 3-3 3 1.343 3 3z"/><path d="M19 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2m16-10l2 2 4-4"/></svg>
                        </span>
                        <p class="text-label uppercase text-ink3 pt-1">Kendali penuh</p>
                        <h3 class="font-display text-xl font-semibold text-ink">Manusia yang menyetujui</h3>
                        <p class="text-sm text-ink2 leading-relaxed">Surat tidak pernah dikirim otomatis oleh AI. Kamu wajib membaca dan mencentang izin sebelum pengiriman.</p>
                    </div>
                    <div class="surface-l1 surface-l1-hover p-6 space-y-2.5">
                        <span class="w-9 h-9 rounded-ctrl bg-bg-inset border border-border-muted text-deep2 inline-flex items-center justify-center" aria-hidden="true">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8m0 0h-5m5 0v5"/></svg>
                        </span>
                        <p class="text-label uppercase text-ink3 pt-1">Jalur bertahap</p>
                        <h3 class="font-display text-xl font-semibold text-ink">Naik tingkat terukur</h3>
                        <p class="text-sm text-ink2 leading-relaxed">Pantau batas waktu balasan dari penjual hingga platform, bank, OJK, BPSK, atau LAPS SJK dalam satu tempat.</p>
                    </div>
                </section>

                {{-- Cakupan Masalah & Jalur Hukum nyata dari rulepacks/*.json --}}
                @if (!empty($rulePacks))
                    <section class="space-y-6" aria-label="Cakupan masalah yang didukung">
                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                            <div>
                                <p class="text-label uppercase text-brass">Cakupan masalah</p>
                                <h2 class="font-display text-2xl sm:text-3xl font-semibold text-ink mt-1">Empat jalur sengketa konsumen yang siap dipakai</h2>
                                <p class="text-sm text-ink2 mt-1 max-w-2xl">Setiap jalur dilengkapi daftar bukti wajib, ringkasan dasar hukum, dan batas waktu tunggu per pihak.</p>
                            </div>
                            <span class="font-mono text-xs text-ink3 shrink-0">{{ count($rulePacks) }} paket aturan</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-bento">
                            @foreach ($rulePacks as $pack)
                                @php
                                    $ladder = $pack['escalation_ladder'] ?? [];
                                    $slaText = collect($ladder)->map(fn ($s) => \App\Services\CaseStateMachine::stageLabel((string) ($s['channel'] ?? '')).' ('.((int) ($s['sla_days'] ?? 0)).'h)')->implode(' → ');
                                    $firstRule = $pack['rules'][0]['ref'] ?? null;
                                @endphp
                                <article class="surface-l1 surface-l1-hover p-6 flex flex-col justify-between gap-4">
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="font-mono text-[11px] font-semibold text-brass tabular-nums">{{ count($pack['rules'] ?? []) }} aturan · {{ count($pack['required_proofs'] ?? []) }} bukti wajib</span>
                                            <span class="font-mono text-[11px] text-ink3 tabular-nums">SLA tahap 1: {{ (int) ($pack['sla_days'] ?? ($ladder[0]['sla_days'] ?? 7)) }} hari</span>
                                        </div>
                                        <h3 class="font-display text-xl font-semibold text-ink">{{ $pack['name'] }}</h3>
                                        <p class="text-sm text-ink2 leading-relaxed">{{ $pack['description'] ?? '' }}</p>
                                    </div>

                                    <div class="pt-3 border-t border-hairline space-y-1.5 text-xs">
                                        @if ($firstRule)
                                            <p class="text-ink2"><span class="text-ink3">Contoh acuan:</span> <strong class="font-medium text-ink">{{ $firstRule }}</strong></p>
                                        @endif
                                        @if ($slaText !== '')
                                            <p class="font-mono text-[11px] text-ink3 leading-relaxed">{{ $slaText }}</p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- CTA akhir editorial --}}
                <section class="surface-l1 p-7 sm:p-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-1.5 max-w-xl">
                        <p class="text-label uppercase text-brass">Coba langsung</p>
                        <h2 class="font-display text-2xl sm:text-3xl font-semibold text-ink">Siap merapikan berkas pengaduan pertamamu?</h2>
                        <p class="text-sm text-ink2">Masuk menggunakan akun demo yang berisi 8 kasus contoh lengkap atau daftar akun baru.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <a href="{{ route('login') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft">
                            Buka akun demo
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-5 py-3 rounded-ctrl border border-line bg-card2 text-ink text-sm font-semibold hover:bg-paper2 transition-colors">
                                Daftar
                            </a>
                        @endif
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
