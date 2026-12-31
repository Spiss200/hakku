<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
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
        <title>Beranda — HAKKU</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $marqueeItems = [
            'UU 8/1999 Perlindungan Konsumen',
            'PP 80/2019 PMSE',
            'POJK 22/2023 Sektor Keuangan',
            'PBI 23/6 Sistem Pembayaran',
            'Verifikasi Independen',
            'Persetujuan Wajib Manusia',
            'Eskalasi Bertahap Terukur',
            'Tanpa Kirim Otomatis',
        ];
        $packTabs = collect($rulePacks ?? [])->values()->all();
        $firstPackSlug = $packTabs[0]['slug'] ?? '';
    @endphp
    <body class="font-sans bg-paper text-ink antialiased overflow-x-hidden">
        <div class="hakku-scroll-progress" aria-hidden="true"></div>
        <x-bg-ornament variant="landing" />
        <div class="relative z-10 min-h-screen flex flex-col">
            {{-- Header sticky frosted --}}
            <header class="sticky top-0 z-30 bg-paper/85 backdrop-blur-md border-b border-hairline">
                <div class="w-full max-w-6xl mx-auto px-3 sm:px-6 lg:px-8 min-h-[4.25rem] py-2.5 flex items-center justify-between gap-2 sm:gap-4">
                    <a href="/" class="inline-flex items-center gap-2 sm:gap-3 min-h-[44px] shrink-0 group">
                        <x-brass-seal :compact="true" label="Segel HAKKU" />
                        <span>
                            <span class="block font-display text-lg sm:text-xl font-semibold tracking-tight text-ink leading-none">HAKKU</span>
                            <span class="block text-label uppercase text-ink3 mt-0.5 hidden sm:block">Berkas Hak Konsumen</span>
                        </span>
                    </a>

                    <nav class="hidden md:flex items-center gap-6 text-xs font-medium text-ink2" aria-label="Tautan bagian">
                        <a href="#simulasi" class="hakku-link-underline hover:text-ink py-2">Simulasi alur</a>
                        <a href="#cakupan" class="hakku-link-underline hover:text-ink py-2">Dasar hukum</a>
                        <a href="#perbandingan" class="hakku-link-underline hover:text-ink py-2">Mengapa HAKKU</a>
                        <a href="#faq" class="hakku-link-underline hover:text-ink py-2">Tanya jawab</a>
                    </nav>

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

            <main class="flex-1">
                {{-- HERO SECTION dengan drafting grid arsip + stacked floating dossier --}}
                <div class="relative overflow-hidden">
                    <div class="absolute inset-0 hakku-drafting-grid pointer-events-none" aria-hidden="true"></div>
                    <div class="relative w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 pb-10 sm:pb-14">
                        <section class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                            <div class="lg:col-span-6 space-y-6 hakku-reveal">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-pill bg-card/90 border border-brass/35 shadow-sm">
                                    <span class="w-1.5 h-1.5 rounded-pill bg-terracotta" aria-hidden="true"></span>
                                    <span class="text-label uppercase text-brassInk">Prototipe lomba · data contoh</span>
                                </div>

                                <h1 class="hakku-headline-reveal font-display text-[32px] min-[360px]:text-[36px] sm:text-[52px] font-semibold tracking-[-0.025em] text-ink letterpress leading-[1.08]">
                                    Urus pengaduan hak konsumen dengan lebih tenang <span class="italic font-medium text-verdigris">dan rapi.</span>
                                </h1>

                                <p class="text-body sm:text-[16px] text-ink2 leading-relaxed max-w-lg">
                                    HAKKU membantu kamu mengumpulkan bukti, menyusun surat pengaduan dengan rujukan dasar hukum, mengecek keamanannya secara mandiri, dan memastikan surat hanya dikirim setelah kamu menyetujuinya.
                                </p>

                                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3 pt-1">
                                    <a href="{{ route('login') }}" class="hakku-btn-primary active:scale-[0.98] w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[46px] px-6 py-3 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft">
                                        <span>Masuk ke akun demo</span>
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6l6 6-6 6"/></svg>
                                    </a>
                                    @if (Route::has('register'))
                                        <a href="{{ route('register') }}" class="active:scale-[0.98] w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 rounded-ctrl border border-line bg-card text-ink text-sm font-semibold hover:bg-paper2 transition-colors duration-150">
                                            Daftar akun baru
                                        </a>
                                    @endif
                                </div>

                                <div class="pt-4 border-t border-hairline flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-ink2">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-pill bg-verdigris" aria-hidden="true"></span>
                                        Rujukan terverifikasi
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-pill bg-brass" aria-hidden="true"></span>
                                        Wajib persetujuanmu
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-pill bg-burgundy" aria-hidden="true"></span>
                                        Tanpa kirim otomatis
                                    </span>
                                </div>
                            </div>

                            {{-- Stacked archival dossier preview + float halus + sudut registrasi fine-press --}}
                            <div class="lg:col-span-6 hakku-reveal" style="animation-delay: 100ms;">
                                <div class="corner-ticks hakku-gentle-float">
                                    <div class="dossier-stack sm:mr-2">
                                        <aside class="dossier-paper p-6 sm:p-7 space-y-4" aria-label="Pratinjau pemeriksaan surat contoh">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0 space-y-1">
                                                    <p class="text-label uppercase text-brass">Pratinjau · data contoh</p>
                                                    <p class="font-mono text-xs font-semibold text-ink2 tabular-nums">No. HK-2026-0001</p>
                                                    <h2 class="font-display text-xl font-semibold text-ink leading-snug">
                                                        Refund paket elektronik rusak
                                                    </h2>
                                                </div>
                                                <span class="hakku-seal-orbit rounded-pill shrink-0">
                                                    <x-brass-seal :compact="true" label="Sudah dicek — aman dikirim" />
                                                </span>
                                            </div>

                                            <div class="hairline-brass-double" aria-hidden="true"></div>

                                            <div class="space-y-3 font-mono text-[13px] text-ink leading-[1.7] tabular-nums">
                                                <p>
                                                    Merujuk dasar hukum <span class="px-1.5 py-0.5 rounded border border-ink-blue/25 bg-ink-blue/10 text-ink-blue font-semibold text-[11px]">R3</span>
                                                    dengan bukti <span class="px-1.5 py-0.5 rounded border border-verdigris/25 bg-verdigris/10 text-verdigris font-semibold text-[11px]">B1</span>
                                                    dan <span class="px-1.5 py-0.5 rounded border border-verdigris/25 bg-verdigris/10 text-verdigris font-semibold text-[11px]">B2</span>.
                                                </p>

                                                <div class="surface-l2 px-4 py-3 flex items-baseline justify-between gap-3">
                                                    <span class="font-sans text-xs text-ink2">Jumlah uang yang diminta</span>
                                                    <strong class="font-mono text-base font-bold text-ink tabular-nums">Rp1.450.000</strong>
                                                </div>

                                                <div class="grid grid-cols-3 gap-2 pt-0.5 text-[10.5px]">
                                                    <div class="px-2.5 py-1.5 rounded-ctrl bg-verdigris/10 text-verdigris font-sans font-semibold text-center">Kutipan sah</div>
                                                    <div class="px-2.5 py-1.5 rounded-ctrl bg-brass3/40 text-brassInk font-sans font-semibold text-center">Data tersamar</div>
                                                    <div class="px-2.5 py-1.5 rounded-ctrl bg-paper2 text-ink2 font-sans font-semibold text-center">Izin wajib</div>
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
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                {{-- TRUST MARQUEE EDITORIAL + tombol Jeda/Jalan (WCAG 2.2.2) --}}
                <section class="border-y border-hairline bg-card/65 py-3.5" x-data="{ paused: false }" aria-label="Standar dan acuan utama HAKKU">
                    <div class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-3">
                        <div class="hakku-marquee-viewport flex-1 min-w-0">
                            <div class="hakku-marquee-track" :data-paused="paused.toString()">
                                @for ($dup = 0; $dup < 2; $dup++)
                                    <div class="flex items-center gap-9 shrink-0" @if($dup === 1) aria-hidden="true" @endif>
                                        @foreach ($marqueeItems as $mItem)
                                            <span class="inline-flex items-center gap-2.5 whitespace-nowrap font-mono text-[11.5px] uppercase tracking-[0.08em] text-ink2">
                                                <span class="w-1.5 h-1.5 rotate-45 bg-brass/70 shrink-0" aria-hidden="true"></span>
                                                {{ $mItem }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endfor
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="paused = !paused"
                            :aria-label="paused ? 'Jalankan pita teks berjalan' : 'Jeda pita teks berjalan'"
                            class="min-w-[44px] min-h-[44px] sm:min-w-[34px] sm:min-h-[34px] px-2.5 rounded-ctrl border border-line bg-paper text-[11px] font-medium text-ink2 hover:text-ink hover:bg-paper2 shrink-0 transition-colors"
                            x-text="paused ? 'Putar' : 'Jeda'"
                        >Jeda</button>
                    </div>
                </section>

                <div class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-16 sm:space-y-20">
                    {{-- STRIP ARSITEKTUR NYATA (bukan angka pengguna palsu) --}}
                    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 hakku-scroll-reveal" aria-label="Ringkasan arsitektur sistem">
                        <div class="surface-l1 p-5 sm:p-6 space-y-1">
                            <p class="font-display text-3xl sm:text-4xl font-semibold text-ink tabular-nums" x-data="hakkuCountUp({{ count($packTabs) ?: 4 }}, 'int')" x-text="display || '{{ count($packTabs) ?: 4 }}'">{{ count($packTabs) ?: 4 }}</p>
                            <p class="text-label uppercase text-verdigris pt-1">Paket aturan</p>
                            <p class="text-xs text-ink2">E-commerce, bank, langganan, garansi.</p>
                        </div>
                        <div class="surface-l1 p-5 sm:p-6 space-y-1">
                            <p class="font-display text-3xl sm:text-4xl font-semibold text-ink tabular-nums" x-data="hakkuCountUp(7, 'int')" x-text="display || '7'">7</p>
                            <p class="text-label uppercase text-ink-blue pt-1">Tahap berkas</p>
                            <p class="text-xs text-ink2">Transisi status diawasi ketat.</p>
                        </div>
                        <div class="surface-l1 p-5 sm:p-6 space-y-1">
                            <p class="font-display text-3xl sm:text-4xl font-semibold text-ink tabular-nums" x-data="hakkuCountUp(9, 'int')" x-text="display || '9'">9</p>
                            <p class="text-label uppercase text-brass pt-1">Alat agen</p>
                            <p class="text-xs text-ink2">Tercatat transparan langkah demi langkah.</p>
                        </div>
                        <div class="surface-l1 p-5 sm:p-6 space-y-1">
                            <p class="font-display text-3xl sm:text-4xl font-semibold text-burgundy tabular-nums" x-data="hakkuCountUp(100, 'int', '', '%')" x-text="display || '100%'">100%</p>
                            <p class="text-label uppercase text-burgundy pt-1">Izin manusia</p>
                            <p class="text-xs text-ink2">Tidak ada surat terkirim tanpa centangmu.</p>
                        </div>
                    </section>

                    {{-- INTERACTIVE LIVE SHOWCASE: Simulasi Alur 4 Langkah --}}
                    <section id="simulasi" class="space-y-6 hakku-scroll-reveal" x-data="{ step: 1 }">
                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                            <div class="space-y-1.5">
                                <p class="text-label uppercase text-terracotta">Simulasi interaktif</p>
                                <h2 class="font-display text-3xl sm:text-[36px] font-semibold text-ink leading-tight">
                                    Lihat perjalanan satu berkas dari awal hingga selesai
                                </h2>
                                <p class="text-sm text-ink2 max-w-2xl">Pilih tiap tab untuk melihat bagaimana bukti, pemeriksaan independen, persetujuan manusia, dan eskalasi bekerja sama.</p>
                            </div>
                        </div>

                        <div class="surface-l1 overflow-hidden">
                            <div class="p-2.5 sm:p-3 bg-card2 border-b border-hairline flex overflow-x-auto gap-2" role="tablist" aria-label="Tahap simulasi alur HAKKU">
                                @php
                                    $simSteps = [
                                        1 => ['num' => '01', 'label' => 'Kumpul bukti', 'tone' => 'verdigris'],
                                        2 => ['num' => '02', 'label' => 'Surat & cek', 'tone' => 'ink-blue'],
                                        3 => ['num' => '03', 'label' => 'Izin manusia', 'tone' => 'brass'],
                                        4 => ['num' => '04', 'label' => 'Naik tingkat', 'tone' => 'burgundy'],
                                    ];
                                @endphp
                                @foreach ($simSteps as $sNum => $sMeta)
                                    <button
                                        type="button"
                                        role="tab"
                                        :aria-selected="(step === {{ $sNum }}).toString()"
                                        @click="step = {{ $sNum }}"
                                        class="min-h-[44px] px-4 py-2 rounded-ctrl inline-flex items-center gap-2 text-xs sm:text-sm font-medium whitespace-nowrap shrink-0 transition-colors duration-180"
                                        :class="step === {{ $sNum }} ? 'bg-deep text-brass3 shadow-soft' : 'text-ink2 hover:bg-paper2 hover:text-ink'"
                                    >
                                        <span class="font-mono text-[11px] opacity-80 tabular-nums">{{ $sMeta['num'] }}</span>
                                        <span>{{ $sMeta['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            <div class="p-6 sm:p-8 min-h-[260px]">
                                {{-- Tab 1 --}}
                                <div x-show="step === 1" x-transition:enter="transition ease-hakku-entrance duration-240" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                                    <div class="lg:col-span-6 space-y-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill bg-verdigris/10 text-verdigris text-[11px] font-semibold">Langkah 01 · Bukti terkunci</span>
                                        <h3 class="font-display text-2xl font-semibold text-ink">Setiap fakta terikat ke sumber bukti asli</h3>
                                        <p class="text-sm text-ink2 leading-relaxed">Sistem membaca faktur, resi, atau tangkapan layar percakapan, lalu menyamarkan nomor rekening, kartu, atau kode rahasia pada teks kerja — berkas aslimu tetap aman.</p>
                                    </div>
                                    <div class="lg:col-span-6 space-y-2.5 font-mono text-xs tabular-nums">
                                        <div class="surface-l2 p-3.5 flex items-center justify-between gap-2">
                                            <span><strong class="text-verdigris">[B1]</strong> Invoice #INV-FKT-90121</span>
                                            <span class="px-2 py-0.5 rounded-pill bg-verdigris/10 text-verdigris font-sans font-semibold text-[10px]">Terbaca</span>
                                        </div>
                                        <div class="surface-l2 p-3.5 flex items-center justify-between gap-2">
                                            <span><strong class="text-verdigris">[B2]</strong> Foto paket &amp; segel rusak</span>
                                            <span class="px-2 py-0.5 rounded-pill bg-verdigris/10 text-verdigris font-sans font-semibold text-[10px]">Tersimpan</span>
                                        </div>
                                        <div class="surface-l2 p-3.5 flex items-center justify-between gap-2">
                                            <span><strong class="text-terracotta">[MASK]</strong> No. kartu **** **** **** 4242</span>
                                            <span class="px-2 py-0.5 rounded-pill bg-terracotta/10 text-terracotta font-sans font-semibold text-[10px]">Disamarkan</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab 2 --}}
                                <div x-show="step === 2" x-cloak x-transition:enter="transition ease-hakku-entrance duration-240" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                                    <div class="lg:col-span-6 space-y-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill bg-ink-blue/10 text-ink-blue text-[11px] font-semibold">Langkah 02 · Pemeriksaan independen</span>
                                        <h3 class="font-display text-2xl font-semibold text-ink">AI menyusun surat, pemeriksa terpisah memverifikasinya</h3>
                                        <p class="text-sm text-ink2 leading-relaxed">Bila AI mengarang rujukan pasal palsu seperti <span class="font-mono">R99</span> atau menyebut nominal tanpa dasar bukti, pemeriksa independen langsung memblokir surat sebelum bisa disetujui.</p>
                                    </div>
                                    <div class="lg:col-span-6 space-y-2.5 text-xs">
                                        <div class="p-3.5 rounded-ctrl border border-emerald/30 bg-emerald/10 flex items-center justify-between gap-2">
                                            <span class="font-medium text-ink">Rujukan <strong class="font-mono">R3</strong> ada di paket aturan resmi</span>
                                            <span class="font-mono font-bold text-emerald">LOLOS</span>
                                        </div>
                                        <div class="p-3.5 rounded-ctrl border border-emerald/30 bg-emerald/10 flex items-center justify-between gap-2">
                                            <span class="font-medium text-ink">Bukti <strong class="font-mono">B1, B2</strong> benar milik berkas ini</span>
                                            <span class="font-mono font-bold text-emerald">LOLOS</span>
                                        </div>
                                        <div class="p-3.5 rounded-ctrl border border-burgundy/30 bg-burgundy/10 flex items-center justify-between gap-2">
                                            <span class="font-medium text-ink">Contoh kutipan palsu <strong class="font-mono">R99</strong></span>
                                            <span class="font-mono font-bold text-burgundy">DITOLAK</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab 3 --}}
                                <div x-show="step === 3" x-cloak x-transition:enter="transition ease-hakku-entrance duration-240" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                                    <div class="lg:col-span-6 space-y-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill bg-brass3/45 text-brassInk text-[11px] font-semibold">Langkah 03 · Kendali penuh manusia</span>
                                        <h3 class="font-display text-2xl font-semibold text-ink">Tidak pernah terkirim tanpa tanda centangmu</h3>
                                        <p class="text-sm text-ink2 leading-relaxed">Agen dilarang keras menulis catatan persetujuan atau mengirim surat sendiri. Kamu membaca draf, mencentang kotak izin, lalu barulah tombol kirim aktif.</p>
                                    </div>
                                    <div class="lg:col-span-6 surface-l2 p-5 space-y-3.5">
                                        <div class="flex items-center gap-3">
                                            <span class="w-10 h-10 rounded-pill wax-seal-burgundy text-brass3 flex items-center justify-center shrink-0" aria-hidden="true">
                                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                            <div class="text-xs">
                                                <p class="font-semibold text-ink">Gerbang persetujuan manusia</p>
                                                <p class="text-ink2">Terkait versi surat &amp; sidik isi</p>
                                            </div>
                                        </div>
                                        <div class="p-3 rounded-ctrl border border-brass/35 bg-card text-xs font-medium text-ink">
                                            "Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim."
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab 4 --}}
                                <div x-show="step === 4" x-cloak x-transition:enter="transition ease-hakku-entrance duration-240" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                                    <div class="lg:col-span-6 space-y-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill bg-burgundy/10 text-burgundy text-[11px] font-semibold">Langkah 04 · Jalur bertahap</span>
                                        <h3 class="font-display text-2xl font-semibold text-ink">Ditolak atau lewat batas waktu? Surat berikutnya disiapkan</h3>
                                        <p class="text-sm text-ink2 leading-relaxed">Penjadwal memantau batas waktu tunggu. Jika belum dibalas atau ditolak, draf tahap berikutnya (Platform, OJK, BPSK, atau LAPS SJK) disiapkan — dan tetap menunggu persetujuanmu.</p>
                                    </div>
                                    <div class="lg:col-span-6 space-y-2.5">
                                        <div class="surface-l2 px-4 py-3 flex items-center justify-between text-xs">
                                            <span class="font-semibold text-ink">1. Hubungi Penjual / Bank</span>
                                            <span class="font-mono text-ink3 tabular-nums">7–10 hari</span>
                                        </div>
                                        <div class="surface-l2 px-4 py-3 flex items-center justify-between text-xs border-brass/40">
                                            <span class="font-semibold text-ink">2. Teruskan ke Platform / OJK</span>
                                            <span class="font-mono text-brass tabular-nums">14–20 hari</span>
                                        </div>
                                        <div class="surface-l2 px-4 py-3 flex items-center justify-between text-xs">
                                            <span class="font-semibold text-ink">3. Ajukan ke BPSK / LAPS SJK</span>
                                            <span class="font-mono text-burgundy tabular-nums">30–60 hari</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- CARA KERJANYA — Panel ink gelap berbingkai emas ganda --}}
                    <section class="surface-l3 surface-l3-ambient surface-l3-sheen archival-frame p-6 sm:p-10 text-paper space-y-7 hakku-scroll-reveal">
                        <span class="editorial-watermark" aria-hidden="true">H</span>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-label uppercase text-brass3">Alur berkas</p>
                                <h2 class="font-display text-2xl sm:text-3xl font-semibold text-paper mt-1">Tiga langkah sederhana</h2>
                            </div>
                            <span class="font-mono text-xs tabular-nums px-3 py-1 rounded-pill border border-brass2/35 bg-deep3 text-brass3">3 langkah</span>
                        </div>
                        <ol class="relative grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8 text-sm text-paper/90">
                            <li class="flex flex-row md:flex-col items-start gap-3.5 md:gap-2.5">
                                <span class="font-display text-3xl font-semibold text-brass3 leading-none shrink-0 tabular-nums">01</span>
                                <span class="hidden md:block w-full h-px bg-brass2/30 my-1" aria-hidden="true"></span>
                                <span class="leading-relaxed">Ceritakan masalah dan lampirkan bukti pendukungmu dengan data sensitif terlindungi.</span>
                            </li>
                            <li class="flex flex-row md:flex-col items-start gap-3.5 md:gap-2.5">
                                <span class="font-display text-3xl font-semibold text-brass3 leading-none shrink-0 tabular-nums">02</span>
                                <span class="hidden md:block w-full h-px bg-brass2/30 my-1" aria-hidden="true"></span>
                                <span class="leading-relaxed">AI menyusun surat dan pemeriksa independen memvalidasi rujukan hukum serta bukti.</span>
                            </li>
                            <li class="flex flex-row md:flex-col items-start gap-3.5 md:gap-2.5">
                                <span class="font-display text-3xl font-semibold text-brass3 leading-none shrink-0 tabular-nums">03</span>
                                <span class="hidden md:block w-full h-px bg-brass2/30 my-1" aria-hidden="true"></span>
                                <span class="leading-relaxed">Kamu membaca surat, mencentang persetujuan, lalu mengirim lewat jalur bertahap.</span>
                            </li>
                        </ol>
                    </section>

                    {{-- BROADSHEET COMPARISON: AI Chat Biasa vs HAKKU --}}
                    <section id="perbandingan" class="space-y-6 hakku-scroll-reveal">
                        <div class="space-y-1.5">
                            <p class="text-label uppercase text-ink-blue">Mengapa berbeda</p>
                            <h2 class="font-display text-3xl sm:text-[36px] font-semibold text-ink leading-tight">
                                Bukan sekadar obrolan AI biasa
                            </h2>
                        </div>

                        <div class="surface-l1 overflow-hidden">
                            <div class="grid grid-cols-12 bg-card2 border-b border-hairline px-5 py-3 text-label uppercase text-ink3">
                                <div class="col-span-4">Aspek</div>
                                <div class="col-span-4">Chat AI biasa</div>
                                <div class="col-span-4 text-deep2">HAKKU</div>
                            </div>
                            @php
                                $comparisons = [
                                    ['Dasar hukum', 'Rawan mengarang pasal tanpa cek', 'Dicek ulang terhadap ringkasan korpus internal'],
                                    ['Rujukan bukti', 'Sering umum dan tidak terikat', 'Wajib merujuk bukti milik berkas (B1, B2…)'],
                                    ['Privasi data', 'Data sensitif sering ikut terkirim', 'Nomor kartu/rekening disamarkan otomatis'],
                                    ['Pengiriman surat', 'Tidak ada kontrol versi & izin', 'Wajib centang persetujuan per versi draf'],
                                    ['Tindak lanjut', 'Berhenti setelah satu teks jawaban', 'Pantau batas waktu & siapkan eskalasi bertahap'],
                                ];
                            @endphp
                            <div class="divide-y divide-hairline">
                                @foreach ($comparisons as $row)
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2 md:gap-4 px-5 py-4 text-sm items-start">
                                        <div class="md:col-span-4 font-semibold text-ink">{{ $row[0] }}</div>
                                        <div class="md:col-span-4 text-ink3 flex items-start gap-2">
                                            <span class="w-1.5 h-1.5 rounded-pill bg-terracotta/70 mt-2 shrink-0" aria-hidden="true"></span>
                                            <span>{{ $row[1] }}</span>
                                        </div>
                                        <div class="md:col-span-4 text-ink font-medium flex items-start gap-2">
                                            <span class="w-1.5 h-1.5 rounded-pill bg-verdigris mt-2 shrink-0" aria-hidden="true"></span>
                                            <span>{{ $row[2] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>

                    {{-- INTERACTIVE RULE PACK EXPLORER (4 paket nyata dari rulepacks/*.json) --}}
                    @if (!empty($packTabs))
                        <section id="cakupan" class="space-y-6 hakku-scroll-reveal" x-data="{ activePack: @js($firstPackSlug) }">
                            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                                <div class="space-y-1.5">
                                    <p class="text-label uppercase text-brass">Penjelajah dasar hukum</p>
                                    <h2 class="font-display text-3xl sm:text-[36px] font-semibold text-ink leading-tight">
                                        Empat jalur sengketa konsumen yang siap dipakai
                                    </h2>
                                    <p class="text-sm text-ink2 max-w-2xl">Pilih jenis masalah untuk melihat bukti wajib, ringkasan aturan, dan jalur eskalasi beserta batas waktunya.</p>
                                </div>
                                <span class="font-mono text-xs text-ink3 shrink-0">{{ count($packTabs) }} paket aturan</span>
                            </div>

                            <div class="flex overflow-x-auto gap-2 pb-1" role="tablist" aria-label="Pilih paket aturan">
                                @foreach ($packTabs as $pack)
                                    <button
                                        type="button"
                                        role="tab"
                                        @click="activePack = @js($pack['slug'])"
                                        :aria-selected="(activePack === @js($pack['slug'])).toString()"
                                        class="min-h-[44px] px-4 py-2 rounded-pill border text-xs sm:text-sm font-medium whitespace-nowrap shrink-0 transition-colors duration-150"
                                        :class="activePack === @js($pack['slug']) ? 'bg-deep text-brass3 border-deep shadow-soft' : 'bg-card text-ink2 border-line hover:bg-paper2 hover:text-ink'"
                                    >
                                        {{ $pack['name'] }}
                                    </button>
                                @endforeach
                            </div>

                            @foreach ($packTabs as $pack)
                                @php
                                    $ladder = $pack['escalation_ladder'] ?? [];
                                @endphp
                                <article
                                    x-show="activePack === @js($pack['slug'])"
                                    @if(!$loop->first) x-cloak @endif
                                    x-transition:enter="transition ease-hakku-entrance duration-240"
                                    x-transition:enter-start="opacity-0 translate-y-2"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    class="surface-l1 p-6 sm:p-8 space-y-6"
                                >
                                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 pb-5 border-b border-hairline">
                                        @php
                                            $wVerbatim = collect($pack['rules'] ?? [])->where('is_verbatim', true)->count();
                                            $wSummary = count($pack['rules'] ?? []) - $wVerbatim;
                                        @endphp
                                        <div class="space-y-1.5">
                                            <span class="font-mono text-[11px] font-semibold text-verdigris tabular-nums">
                                                {{ $wVerbatim }} kutipan resmi{{ $wSummary > 0 ? " · {$wSummary} ringkasan internal" : '' }} · {{ count($pack['required_proofs'] ?? []) }} bukti wajib
                                            </span>
                                            <h3 class="font-display text-2xl font-semibold text-ink">{{ $pack['name'] }}</h3>
                                            <p class="text-sm text-ink2 max-w-2xl">{{ $pack['description'] ?? '' }}</p>
                                        </div>
                                        <span class="self-start px-3 py-1 rounded-pill bg-amber/10 border border-amber/30 text-[11px] font-medium text-amber whitespace-nowrap">
                                            Bukan nasihat hukum
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                                        <div class="lg:col-span-7 space-y-2.5">
                                            <p class="text-label uppercase text-ink3">Contoh acuan dalam paket ini (tekan untuk sumber resmi)</p>
                                            @foreach (array_slice($pack['rules'] ?? [], 0, 3) as $rule)
                                                @php
                                                    $wrSources = [];
                                                    foreach (['source_primary' => 'Sumber utama', 'source_check_1' => 'Pembanding 1', 'source_check_2' => 'Pembanding 2'] as $sk => $rLabel) {
                                                        if (is_array($rule[$sk] ?? null)) {
                                                            $wrSources[] = array_merge($rule[$sk], ['role_label' => $rLabel]);
                                                        }
                                                    }
                                                    $wPayload = [
                                                        'id' => (string) ($rule['id'] ?? ''),
                                                        'regulation' => (string) ($rule['regulation'] ?? ''),
                                                        'article' => (string) ($rule['article'] ?? ''),
                                                        'ref' => (string) ($rule['ref'] ?? ''),
                                                        'text' => (string) ($rule['text'] ?? ''),
                                                        'highlight_phrase' => (string) ($rule['highlight_phrase'] ?? ''),
                                                        'is_verbatim' => (bool) ($rule['is_verbatim'] ?? false),
                                                        'accessed_at' => (string) ($rule['accessed_at'] ?? ''),
                                                        'source_discrepancy' => (string) ($rule['source_discrepancy'] ?? ''),
                                                        'sources' => $wrSources,
                                                    ];
                                                @endphp
                                                <button
                                                    type="button"
                                                    @click="$dispatch('open-source-panel', @js($wPayload))"
                                                    class="w-full text-left surface-l2 p-4 space-y-1.5 hover:border-brass/50 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
                                                >
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-mono text-[11px] font-semibold px-2 py-0.5 rounded bg-ink-blue/10 text-ink-blue">{{ $rule['id'] }}</span>
                                                        <span class="text-xs font-semibold text-ink">{{ $rule['ref'] }}</span>
                                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-pill border {{ ($rule['is_verbatim'] ?? false) ? 'bg-emerald/10 text-emerald border-emerald/30' : 'bg-amber/15 text-amber border-amber/30' }}">
                                                            {{ ($rule['is_verbatim'] ?? false) ? 'Kutipan resmi' : 'Ringkasan internal' }}
                                                        </span>
                                                    </div>
                                                    <p class="text-xs text-ink2 leading-relaxed">{{ $rule['text'] }}</p>
                                                </button>
                                            @endforeach
                                        </div>

                                        <div class="lg:col-span-5 space-y-5">
                                            <div class="space-y-2">
                                                <p class="text-label uppercase text-ink3">Bukti wajib</p>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($pack['required_proofs'] ?? [] as $proof)
                                                        <span class="font-mono text-[11px] px-2.5 py-1 rounded-ctrl bg-verdigris/10 text-verdigris border border-verdigris/25">{{ $proof }}</span>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <div class="space-y-2">
                                                <p class="text-label uppercase text-ink3">Jalur eskalasi &amp; batas waktu</p>
                                                <ol class="space-y-2">
                                                    @foreach ($ladder as $li => $ls)
                                                        <li class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-ctrl bg-paper2/70 border border-line2 text-xs">
                                                            <span class="font-medium text-ink">{{ $li + 1 }}. {{ \App\Services\CaseStateMachine::stageLabel((string) ($ls['channel'] ?? '')) }}</span>
                                                            <span class="font-mono tabular-nums font-semibold text-ink2">{{ \App\Services\RulePackService::formatSlaStep($ls) }}</span>
                                                        </li>
                                                    @endforeach
                                                </ol>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </section>
                    @endif

                    {{-- 3 KEUNGGULAN UTAMA dengan spotlight pointer hover --}}
                    <section class="grid grid-cols-1 md:grid-cols-3 gap-bento items-stretch hakku-scroll-reveal" aria-label="Keunggulan utama">
                        <div class="surface-l1 surface-l1-hover hakku-spotlight p-6 space-y-3" x-data="hakkuSpotlight" @pointermove="onMove">
                            <span class="w-10 h-10 rounded-ctrl bg-verdigris/10 border border-verdigris/25 text-verdigris inline-flex items-center justify-center" aria-hidden="true">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <p class="text-label uppercase text-verdigris">Pemeriksaan jujur</p>
                            <h3 class="font-display text-xl font-semibold text-ink">Setiap kutipan dicek ulang</h3>
                            <p class="text-sm text-ink2 leading-relaxed">Sistem memverifikasi rujukan dasar hukum, bukti milikmu, dan menyamarkan data sensitif sebelum disetujui.</p>
                        </div>
                        <div class="surface-l1 surface-l1-hover hakku-spotlight p-6 space-y-3" x-data="hakkuSpotlight" @pointermove="onMove">
                            <span class="w-10 h-10 rounded-ctrl bg-brass3/40 border border-brass/30 text-brassInk inline-flex items-center justify-center" aria-hidden="true">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 11c0 1.657-1.343 3-3 3s-3-1.343-3-3 1.343-3 3-3 3 1.343 3 3z"/><path d="M19 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2m16-10l2 2 4-4"/></svg>
                            </span>
                            <p class="text-label uppercase text-brass">Kendali penuh</p>
                            <h3 class="font-display text-xl font-semibold text-ink">Manusia yang menyetujui</h3>
                            <p class="text-sm text-ink2 leading-relaxed">Surat tidak pernah dikirim otomatis oleh AI. Kamu wajib membaca dan mencentang izin sebelum pengiriman.</p>
                        </div>
                        <div class="surface-l1 surface-l1-hover hakku-spotlight p-6 space-y-3" x-data="hakkuSpotlight" @pointermove="onMove">
                            <span class="w-10 h-10 rounded-ctrl bg-terracotta/10 border border-terracotta/25 text-terracotta inline-flex items-center justify-center" aria-hidden="true">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8m0 0h-5m5 0v5"/></svg>
                            </span>
                            <p class="text-label uppercase text-terracotta">Jalur bertahap</p>
                            <h3 class="font-display text-xl font-semibold text-ink">Naik tingkat terukur</h3>
                            <p class="text-sm text-ink2 leading-relaxed">Pantau batas waktu balasan dari penjual hingga platform, bank, OJK, BPSK, atau LAPS SJK dalam satu tempat.</p>
                        </div>
                    </section>

                    {{-- FAQ ACCORDION --}}
                    <section id="faq" class="grid grid-cols-1 lg:grid-cols-12 gap-8 hakku-scroll-reveal" x-data="{ openFaq: 0 }">
                        <div class="lg:col-span-4 space-y-2">
                            <p class="text-label uppercase text-burgundy">Tanya jawab</p>
                            <h2 class="font-display text-3xl font-semibold text-ink leading-tight">Yang sering ditanyakan</h2>
                            <p class="text-sm text-ink2">Jawaban jujur seputar keamanan, batasan hukum, dan cara kerja prototipe HAKKU.</p>
                        </div>
                        <div class="lg:col-span-8 surface-l1 divide-y divide-hairline overflow-hidden">
                            @php
                                $faqs = [
                                    ['Apakah AI bisa mengirim surat pengaduan sendiri?', 'Tidak. Agen dilarang membuat catatan persetujuan atau mengirim surat tanpa tindakan manusia. Setiap versi surat wajib dicentang oleh pemilik berkas sebelum tombol kirim aktif.'],
                                    ['Apakah teks aturan di HAKKU merupakan nasihat hukum?', 'Bukan. HAKKU adalah prototipe lomba dengan data contoh (dummy). Seluruh teks aturan adalah ringkasan internal untuk membantu penyusunan draf, bukan kutipan kata per kata undang-undang maupun nasihat hukum.'],
                                    ['Bagaimana jika model AI sedang tidak tersedia?', 'Aplikasi dirancang dengan rantai cadangan deterministik (fallback) sehingga penyusunan draf tetap berjalan aman dan tetap melewati pemeriksaan independen yang sama.'],
                                    ['Apakah berkas bukti saya bisa diakses pengguna lain?', 'Tidak. Setiap berkas bukti disimpan di penyimpanan privat terpisah dan hanya bisa diunduh lewat otorisasi pemilik kasus. Nomor sensitif pada teks kerja juga disamarkan otomatis.'],
                                ];
                            @endphp
                            @foreach ($faqs as $fi => $faq)
                                <div>
                                    <button
                                        type="button"
                                        @click="openFaq = openFaq === {{ $fi }} ? -1 : {{ $fi }}"
                                        :aria-expanded="(openFaq === {{ $fi }}).toString()"
                                        class="w-full min-h-[56px] px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-card2 transition-colors"
                                    >
                                        <span class="font-display text-base sm:text-lg font-semibold text-ink">{{ $faq[0] }}</span>
                                        <span class="w-7 h-7 rounded-pill border border-line bg-paper flex items-center justify-center shrink-0 text-ink2 font-mono text-sm" x-text="openFaq === {{ $fi }} ? '−' : '+'">+</span>
                                    </button>
                                    <div x-show="openFaq === {{ $fi }}" @if($fi !== 0) x-cloak @endif class="px-6 pb-5 text-sm text-ink2 leading-relaxed">
                                        {{ $faq[1] }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- FINALE CTA PANEL (Dark Ink + Wax Seal + Brass Double Frame) --}}
                    <section class="surface-l3 surface-l3-ambient surface-l3-sheen archival-frame p-8 sm:p-12 text-paper flex flex-col lg:flex-row lg:items-center justify-between gap-8 hakku-scroll-reveal">
                        <span class="editorial-watermark" aria-hidden="true">H</span>
                        <div class="flex items-start gap-5 max-w-2xl">
                            <span class="hidden sm:flex w-14 h-14 rounded-pill wax-seal-burgundy text-brass3 items-center justify-center shrink-0 mt-1" aria-hidden="true">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9.5 12.2l1.8 1.8 3.5-3.6"/></svg>
                            </span>
                            <div class="space-y-2">
                                <p class="text-label uppercase text-brass3">Coba langsung</p>
                                <h2 class="font-display text-3xl sm:text-4xl font-semibold text-paper leading-tight">
                                    Siap merapikan berkas pengaduan pertamamu?
                                </h2>
                                <p class="text-sm sm:text-base text-paper/85 leading-relaxed">
                                    Masuk menggunakan akun demo yang berisi 8 kasus contoh lengkap atau daftar akun baru secara instan.
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                            <a href="{{ route('login') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[48px] px-7 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                                Buka akun demo
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="active:scale-[0.98] inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-ctrl border border-brass2/40 bg-deep2 text-paper text-sm font-semibold hover:bg-deep3 transition-colors">
                                    Daftar gratis
                                </a>
                            @endif
                        </div>
                    </section>
                </div>
            </main>

            <footer class="w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 border-t border-hairline text-xs text-ink3" x-data="{ disclaimerOpen: false }">
                <div class="flex flex-wrap items-center justify-between gap-2">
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
                    <span class="font-mono text-[11px] text-ink3">HAKKU · Asia/Jakarta (WIB)</span>
                </div>
                <p x-show="disclaimerOpen" x-cloak class="mt-1.5 text-xs text-ink2 leading-relaxed">
                    Prototipe lomba dengan data contoh (dummy). Dasar hukum di dalam aplikasi adalah ringkasan internal, bukan kutipan kata per kata undang-undang, dan bukan nasihat hukum.
                </p>
            </footer>
        </div>
        <x-source-panel />
    </body>
</html>
