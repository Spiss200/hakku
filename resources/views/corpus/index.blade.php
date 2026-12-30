<x-app-layout>
    <x-slot name="title">Dasar hukum</x-slot>
    <x-slot name="pageTitle">Dasar hukum</x-slot>
    <x-slot name="pageSubtitle">Pilar keadilan, ringkasan aturan perlindungan konsumen, dan jalur pengaduan resmi.</x-slot>

    @php
        $totalRulesCorpus = collect($rulePacks)->sum(fn ($p): int => count($p['rules'] ?? []));
        $verbatimRulesCorpus = collect($rulePacks)->sum(fn ($p): int => collect($p['rules'] ?? [])->where('is_verbatim', true)->count());
        $summaryRulesCorpus = $totalRulesCorpus - $verbatimRulesCorpus;
        $totalProofsCorpus = collect($rulePacks)->sum(fn ($p): int => count($p['required_proofs'] ?? []));

        $pancasilaItems = [
            ['num' => '1', 'title' => 'Ketuhanan Yang Maha Esa', 'note' => 'Landasan moral kejujuran dan itikad baik dalam bertransaksi.', 'highlight' => false],
            ['num' => '2', 'title' => 'Kemanusiaan yang Adil dan Beradab', 'note' => 'Menghormati hak dan martabat setiap konsumen tanpa diskriminasi.', 'highlight' => false],
            ['num' => '3', 'title' => 'Persatuan Indonesia', 'note' => 'Kepastian hukum yang setara di seluruh wilayah Indonesia.', 'highlight' => false],
            ['num' => '4', 'title' => 'Kerakyatan yang Dipimpin oleh Hikmat Kebijaksanaan dalam Permusyawaratan/Perwakilan', 'note' => 'Mengutamakan penyelesaian bermusyawarah sebelum naik ke jalur sengketa.', 'highlight' => false],
            ['num' => '5', 'title' => 'Keadilan Sosial bagi Seluruh Rakyat Indonesia', 'note' => 'Roh perlindungan konsumen: akses keadilan yang adil, transparan, dan berpihak pada yang dirugikan.', 'highlight' => true],
        ];

        $legalRefs = [
            ['code' => 'UU 8/1999', 'title' => 'Perlindungan Konsumen', 'scope' => 'Hak dasar konsumen, klausul baku, dan tanggung jawab pelaku usaha.', 'tone' => 'ink-blue'],
            ['code' => 'PP 80/2019', 'title' => 'Perdagangan Melalui Sistem Elektronik', 'scope' => 'Kewajiban transparansi, bukti transaksi, dan penanganan keluhan e-commerce.', 'tone' => 'verdigris'],
            ['code' => 'POJK 22/2023', 'title' => 'Pelindungan Konsumen Sektor Keuangan', 'scope' => 'Layanan pengaduan berjenjang bank/lembaga keuangan serta akses LAPS SJK.', 'tone' => 'brass'],
            ['code' => 'PBI 23/6/2021', 'title' => 'Penyedia Jasa Pembayaran', 'scope' => 'Penanganan transaksi gagal terdebet dan perlindungan dana pengguna pembayaran.', 'tone' => 'burgundy'],
        ];

        $glossary = [
            ['term' => 'Pengaduan Tertulis / Somasi', 'desc' => 'Surat resmi berisi kronologi fakta, dasar hukum, bukti lampiran, dan tuntutan penyelesaian dengan batas waktu balasan yang jelas.'],
            ['term' => 'BPSK (Badan Penyelesaian Sengketa Konsumen)', 'desc' => 'Lembaga di tingkat kota/kabupaten yang membantu menyelesaikan sengketa antara konsumen dan pelaku usaha di luar pengadilan (mediasi, konsiliasi, atau arbitrase).'],
            ['term' => 'OJK (Otoritas Jasa Keuangan)', 'desc' => 'Lembaga pengawas sektor jasa keuangan yang menyediakan layanan penerimaan dan pemantauan pengaduan konsumen bank/keuangan.'],
            ['term' => 'LAPS SJK', 'desc' => 'Lembaga Alternatif Penyelesaian Sengketa Sektor Jasa Keuangan — jalur independen di luar pengadilan untuk sengketa keuangan dan perbankan.'],
            ['term' => 'SLA / Batas Waktu Tunggu', 'desc' => 'Perkiraan hari kerja atau hari kalender yang dipakai HAKKU untuk memantau balasan pihak tujuan sebelum menyiapkan surat tingkat berikutnya.'],
        ];
    @endphp

    <div class="space-y-6" x-data="{ activePack: 'all', openGlossary: 0 }">
        {{-- MASTHEAD HUKUM — Ink Gelap + Timbangan Keadilan Animasi --}}
        <section class="surface-l3 surface-l3-sheen archival-frame p-6 sm:p-8 lg:p-9 text-paper hakku-reveal">
            <span class="editorial-watermark" aria-hidden="true">§</span>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-8 space-y-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-pill bg-deep3/90 border border-brass2/35 text-label uppercase text-brass3">
                            <span class="w-1.5 h-1.5 rounded-pill bg-brass2" aria-hidden="true"></span>
                            Ruang Dasar Hukum
                        </span>
                        <span class="text-[11px] font-mono text-paper/75">Indonesia · Acuan Internal HAKKU</span>
                    </div>

                    <h2 class="font-display text-2xl sm:text-[34px] font-semibold leading-[1.12] tracking-tight text-paper">
                        Pilar Keadilan &amp; <span class="italic font-medium text-brass3">Perlindungan Konsumen</span>
                    </h2>

                    <p class="text-sm sm:text-[15px] text-paper/85 leading-relaxed max-w-2xl">
                        Berlandaskan semangat <strong class="text-brass3 font-semibold">Sila ke-5 Pancasila</strong> — <em>“Keadilan sosial bagi seluruh rakyat Indonesia”</em> — setiap surat yang disusun HAKKU wajib berpijak pada bukti nyata, itikad baik, dan ringkasan aturan yang dapat ditelusuri.
                    </p>

                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-2 text-xs font-mono text-paper/80 tabular-nums">
                        <span><strong class="text-brass3">{{ count($rulePacks) }}</strong> jenis masalah</span>
                        <span aria-hidden="true">·</span>
                        <span><strong class="text-brass3">{{ $verbatimRulesCorpus }}</strong> kutipan resmi</span>
                        <span aria-hidden="true">·</span>
                        <span><strong class="text-brass3">{{ $summaryRulesCorpus }}</strong> ringkasan internal</span>
                        <span aria-hidden="true">·</span>
                        <span><strong class="text-brass3">{{ $totalProofsCorpus }}</strong> bukti wajib</span>
                    </div>
                </div>

                {{-- Ilustrasi Timbangan Keadilan (Scales of Justice) fine-line inline SVG berayun halus --}}
                <div class="lg:col-span-4 flex justify-center lg:justify-end">
                    <div class="relative w-44 h-44 sm:w-48 sm:h-48 flex items-center justify-center">
                        {{-- Cincin orbit ganda --}}
                        <svg viewBox="0 0 200 200" class="absolute inset-0 w-full h-full hakku-guilloche-spin opacity-60" fill="none" aria-hidden="true">
                            <circle cx="100" cy="100" r="94" stroke="#D9B45B" stroke-width="0.9" stroke-dasharray="3 6" />
                            <circle cx="100" cy="100" r="80" stroke="rgba(240,212,138,0.28)" stroke-width="0.8" />
                        </svg>
                        <svg viewBox="0 0 180 180" class="relative w-36 h-36 sm:w-40 sm:h-40" role="img" aria-label="Ilustrasi timbangan keadilan">
                            {{-- Tiang utama & alas --}}
                            <path d="M90 30 V138" stroke="#F0D48A" stroke-width="2.4" stroke-linecap="round" />
                            <path d="M62 146 H118 M70 138 H110 L118 146 H62 Z" fill="rgba(217,180,91,0.16)" stroke="#F0D48A" stroke-width="1.8" stroke-linejoin="round" />
                            {{-- Bintang kecil simbol Pancasila di puncak --}}
                            <polygon points="90,14 93,22 101,22 95,27 97,35 90,30 83,35 85,27 79,22 87,22" fill="#F0D48A" />
                            {{-- Lengan timbangan berayun pelan --}}
                            <g class="hakku-scales-beam">
                                <path d="M36 52 H144" stroke="#F0D48A" stroke-width="2.4" stroke-linecap="round" />
                                <circle cx="90" cy="52" r="4.5" fill="#0C2129" stroke="#F0D48A" stroke-width="2" />
                                <circle cx="36" cy="52" r="2.8" fill="#F0D48A" />
                                <circle cx="144" cy="52" r="2.8" fill="#F0D48A" />
                            </g>
                            {{-- Piringan kiri --}}
                            <g class="hakku-scales-pan hakku-scales-pan-left">
                                <path d="M36 54 L20 98 M36 54 L52 98" stroke="#D9B45B" stroke-width="1.3" stroke-opacity="0.85" />
                                <path d="M16 98 H56 C52 110 20 110 16 98 Z" fill="rgba(240,212,138,0.22)" stroke="#F0D48A" stroke-width="1.7" />
                            </g>
                            {{-- Piringan kanan --}}
                            <g class="hakku-scales-pan hakku-scales-pan-right">
                                <path d="M144 54 L128 98 M144 54 L160 98" stroke="#D9B45B" stroke-width="1.3" stroke-opacity="0.85" />
                                <path d="M124 98 H164 C160 110 128 110 124 98 Z" fill="rgba(240,212,138,0.22)" stroke="#F0D48A" stroke-width="1.7" />
                            </g>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        {{-- RINGKASAN 3 METRIK --}}
        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="surface-l1 surface-l1-hover hakku-reveal px-3 py-3 sm:px-4 sm:py-3.5 min-w-0" style="animation-delay: 0ms;">
                <p class="text-[9.5px] sm:text-label font-extrabold uppercase tracking-[0.1em] sm:tracking-[0.14em] text-verdigris leading-tight">Jenis</p>
                <p class="font-mono text-lg sm:text-xl font-semibold text-ink tabular-nums mt-1">{{ count($rulePacks) }}</p>
            </div>
            <div class="surface-l1 surface-l1-hover hakku-reveal px-3 py-3 sm:px-4 sm:py-3.5 min-w-0" style="animation-delay: 60ms;">
                <p class="text-[9.5px] sm:text-label font-extrabold uppercase tracking-[0.1em] sm:tracking-[0.14em] text-ink-blue leading-tight">Aturan</p>
                <p class="font-mono text-lg sm:text-xl font-semibold text-ink tabular-nums mt-1">{{ $totalRulesCorpus }}</p>
            </div>
            <div class="surface-l1 surface-l1-hover hakku-reveal px-3 py-3 sm:px-4 sm:py-3.5 min-w-0" style="animation-delay: 120ms;">
                <p class="text-[9.5px] sm:text-label font-extrabold uppercase tracking-[0.1em] sm:tracking-[0.14em] text-terracotta leading-tight">Bukti wajib</p>
                <p class="font-mono text-lg sm:text-xl font-semibold text-ink tabular-nums mt-1">{{ $totalProofsCorpus }}</p>
            </div>
        </div>

        {{-- CATATAN KEJUJURAN --}}
        <div class="p-4 rounded-hakku bg-amber/10 border border-amber/35 text-sm text-ink flex items-start gap-3">
            <svg class="w-5 h-5 text-amber shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/>
            </svg>
            <p>
                <span class="font-semibold text-amber">Catatan transparansi hukum:</span>
                Setiap aturan diberi label jelas: <strong>Kutipan resmi</strong> (dicocokkan pada 3 dokumen resmi pemerintah) atau <strong>Ringkasan internal</strong> (belum dikutip utuh dari 3 sumber). Semua tautan dan teks disimpan statis (tanpa panggilan langsung ke situs pemerintah saat halaman dibuka). Aplikasi ini <strong>bukan nasihat hukum</strong>.
            </p>
        </div>

        {{-- PANCASILA — 5 Nilai Dasar Moral & Keadilan --}}
        <section class="surface-l1 p-5 sm:p-7 space-y-5 hakku-scroll-reveal" aria-label="Pancasila sebagai landasan nilai keadilan">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div class="space-y-1">
                    <p class="text-label uppercase text-burgundy">Nilai kebangsaan &amp; etika hukum</p>
                    <h2 class="font-display text-xl sm:text-2xl font-semibold text-ink">Pancasila &amp; Semangat Keadilan Konsumen</h2>
                    <p class="text-xs sm:text-sm text-ink2 max-w-2xl">Lima sila menjadi kompas moral agar penyelesaian sengketa tetap jujur, beradab, mengutamakan musyawarah, dan adil bagi semua pihak.</p>
                </div>
                {{-- Medallion bintang emas tipis simbolik --}}
                <span class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-pill bg-burgundy/10 border border-burgundy/25 text-xs font-semibold text-burgundy shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2.5l2.6 5.6 6.2.8-4.5 4.3 1.1 6.1L12 16.4l-5.4 2.9 1.1-6.1-4.5-4.3 6.2-.8L12 2.5z"/>
                    </svg>
                    <span>5 Sila</span>
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach ($pancasilaItems as $sila)
                    <article class="p-4 rounded-ctrl border transition-colors {{ $sila['highlight'] ? 'bg-deep text-paper border-brass2/45 shadow-soft' : 'surface-l2 border-line2 hover:border-brass/40' }} flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="w-7 h-7 rounded-pill font-mono text-xs font-bold tabular-nums flex items-center justify-center {{ $sila['highlight'] ? 'bg-brass2 text-brassInk' : 'bg-paper border border-line text-ink' }}">
                                {{ $sila['num'] }}
                            </span>
                            @if ($sila['highlight'])
                                <span class="text-[10px] font-mono uppercase tracking-wider px-2 py-0.5 rounded-pill bg-brass2/20 text-brass3 border border-brass2/30">Fokus utama</span>
                            @endif
                        </div>
                        <h3 class="font-display text-sm font-semibold leading-snug {{ $sila['highlight'] ? 'text-brass3' : 'text-ink' }}">
                            {{ $sila['title'] }}
                        </h3>
                        <p class="text-[11.5px] leading-relaxed {{ $sila['highlight'] ? 'text-paper/85' : 'text-ink2' }}">
                            {{ $sila['note'] }}
                        </p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- PETA REGULASI UTAMA YANG DIRUJUK HAKKU --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 hakku-scroll-reveal" aria-label="Peta regulasi utama">
            @foreach ($legalRefs as $ref)
                @php
                    $badgeTone = match ($ref['tone']) {
                        'verdigris' => 'bg-verdigris/10 text-verdigris border-verdigris/25',
                        'brass' => 'bg-brass3/40 text-brassInk border-brass/35',
                        'burgundy' => 'bg-burgundy/10 text-burgundy border-burgundy/25',
                        default => 'bg-ink-blue/10 text-ink-blue border-ink-blue/25',
                    };
                @endphp
                <article class="surface-l1 surface-l1-hover hakku-spotlight p-4 sm:p-5 space-y-2" x-data="hakkuSpotlight" @pointermove="onMove">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-pill border font-mono text-[11px] font-semibold {{ $badgeTone }}">
                        {{ $ref['code'] }}
                    </span>
                    <h3 class="font-display text-base font-semibold text-ink leading-snug">{{ $ref['title'] }}</h3>
                    <p class="text-xs text-ink2 leading-relaxed">{{ $ref['scope'] }}</p>
                </article>
            @endforeach
        </section>

        {{-- FILTER PAKET ATURAN --}}
        <div class="flex items-center gap-2 overflow-x-auto pb-1 hakku-scroll-fade lg:[mask-image:none]" role="tablist" aria-label="Filter paket aturan">
            <button
                type="button"
                role="tab"
                @click="activePack = 'all'"
                :aria-selected="(activePack === 'all').toString()"
                class="min-h-[44px] lg:min-h-[36px] px-4 rounded-pill border text-xs font-semibold whitespace-nowrap shrink-0 transition-colors"
                :class="activePack === 'all' ? 'bg-deep text-brass3 border-deep shadow-soft' : 'bg-card text-ink2 border-line hover:bg-paper2'"
            >
                Semua paket ({{ count($rulePacks) }})
            </button>
            @foreach ($rulePacks as $pack)
                <button
                    type="button"
                    role="tab"
                    @click="activePack = @js($pack['slug'])"
                    :aria-selected="(activePack === @js($pack['slug'])).toString()"
                    class="min-h-[44px] lg:min-h-[36px] px-4 rounded-pill border text-xs font-medium whitespace-nowrap shrink-0 transition-colors"
                    :class="activePack === @js($pack['slug']) ? 'bg-deep text-brass3 border-deep shadow-soft' : 'bg-card text-ink2 border-line hover:bg-paper2'"
                >
                    {{ $pack['name'] }}
                </button>
            @endforeach
        </div>

        {{-- DAFTAR PAKET ATURAN (Semua terlihat default!) --}}
        <div class="space-y-6">
            @foreach ($rulePacks as $pack)
                @php
                    $verbatimCount = collect($pack['rules'] ?? [])->where('is_verbatim', true)->count();
                    $summaryCount = count($pack['rules'] ?? []) - $verbatimCount;
                @endphp
                <section
                    class="surface-l1 overflow-hidden hakku-scroll-reveal"
                    x-show="activePack === 'all' || activePack === @js($pack['slug'])"
                    x-transition:enter="transition ease-hakku-entrance duration-240"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                >
                    <header class="px-5 sm:px-6 py-5 bg-gradient-to-b from-card2 to-card space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-emerald/10 text-emerald border border-emerald/30">
                                    {{ $verbatimCount }} kutipan resmi
                                </span>
                                @if ($summaryCount > 0)
                                    <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-amber/15 text-amber border border-amber/30">
                                        {{ $summaryCount }} ringkasan internal
                                    </span>
                                @endif
                            </div>
                            <span class="font-mono text-[11px] text-ink3 tabular-nums">
                                {{ count($pack['rules'] ?? []) }} aturan · {{ count($pack['required_proofs'] ?? []) }} bukti wajib
                            </span>
                        </div>
                        <h2 class="font-display text-xl sm:text-[22px] font-semibold text-ink">{{ $pack['name'] }}</h2>
                        <p class="text-sm text-ink2 max-w-3xl">{{ $pack['description'] ?? '' }}</p>
                        <div class="hairline-brass-double pt-1" aria-hidden="true"></div>
                    </header>

                    <div class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="lg:col-span-2 space-y-2.5">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3">Daftar aturan (tekan untuk detail &amp; sumber resmi)</h3>
                            @foreach ($pack['rules'] ?? [] as $rule)
                                @php
                                    $rSources = [];
                                    foreach (['source_primary' => 'Sumber utama', 'source_check_1' => 'Pembanding 1', 'source_check_2' => 'Pembanding 2'] as $sk => $rLabel) {
                                        if (is_array($rule[$sk] ?? null)) {
                                            $rSources[] = array_merge($rule[$sk], ['role_label' => $rLabel]);
                                        }
                                    }
                                    $panelPayload = [
                                        'id' => (string) ($rule['id'] ?? ''),
                                        'regulation' => (string) ($rule['regulation'] ?? ''),
                                        'article' => (string) ($rule['article'] ?? ''),
                                        'ref' => (string) ($rule['ref'] ?? ''),
                                        'text' => (string) ($rule['text'] ?? ''),
                                        'highlight_phrase' => (string) ($rule['highlight_phrase'] ?? ''),
                                        'is_verbatim' => (bool) ($rule['is_verbatim'] ?? false),
                                        'accessed_at' => (string) ($rule['accessed_at'] ?? ''),
                                        'source_discrepancy' => (string) ($rule['source_discrepancy'] ?? ''),
                                        'sources' => $rSources,
                                    ];
                                    $rText = (string) ($rule['text'] ?? '');
                                    $rPhrase = trim((string) ($rule['highlight_phrase'] ?? ''));
                                    $rPos = $rPhrase !== '' ? mb_stripos($rText, $rPhrase) : false;
                                @endphp
                                <article class="p-3.5 rounded-xl border border-line2 bg-card2 space-y-2 hover:border-brass/45 transition-colors">
                                    <button
                                        type="button"
                                        @click="$dispatch('open-source-panel', @js($panelPayload))"
                                        class="w-full text-left space-y-1.5 min-h-[44px] focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass rounded-lg"
                                    >
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-ink-blue/10 text-ink-blue border border-ink-blue/25">
                                                {{ $rule['id'] }}
                                            </span>
                                            <span class="text-xs font-semibold text-ink">{{ $rule['ref'] }}</span>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-pill border {{ ($rule['is_verbatim'] ?? false) ? 'bg-emerald/10 text-emerald border-emerald/30' : 'bg-amber/15 text-amber border-amber/30' }}">
                                                {{ ($rule['is_verbatim'] ?? false) ? 'Kutipan resmi' : 'Ringkasan internal' }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-ink2 leading-relaxed">
                                            @if ($rPos !== false)
                                                {{ mb_substr($rText, 0, $rPos) }}<mark class="hakku-mark">{{ mb_substr($rText, $rPos, mb_strlen($rPhrase)) }}</mark>{{ mb_substr($rText, $rPos + mb_strlen($rPhrase)) }}
                                            @else
                                                {{ $rText }}
                                            @endif
                                        </p>
                                    </button>
                                    @if (!empty($rSources))
                                        <div class="flex flex-wrap items-center gap-2 pt-1.5 border-t border-hairline">
                                            @foreach ($rSources as $src)
                                                <a
                                                    href="{{ $src['deep_link'] ?? $src['url'] }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    aria-label="Buka {{ $rule['ref'] }} di {{ $src['institution'] ?? 'sumber resmi' }} (tab baru)"
                                                    class="min-h-[44px] sm:min-h-[32px] inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-line bg-card text-[11px] font-medium text-ink2 hover:text-ink hover:border-brass/50 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
                                                >
                                                    <span>{{ $src['institution'] ?? 'Sumber resmi' }}</span>
                                                    <svg class="w-3.5 h-3.5 text-brass shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/></svg>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>

                        <div class="space-y-4">
                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Bukti yang diperlukan</h3>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($pack['required_proofs'] ?? [] as $proof)
                                        <span class="font-mono text-xs px-2.5 py-1 rounded-lg bg-verdigris/10 text-verdigris border border-verdigris/25">{{ $proof }}</span>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Jalur pengaduan &amp; batas waktu</h3>
                                <ol class="space-y-2">
                                    @foreach ($pack['escalation_ladder'] ?? [] as $idx => $step)
                                        <li class="px-3 py-2.5 rounded-xl bg-paper2/60 border border-line2 text-xs space-y-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-semibold text-ink">{{ \App\Services\CaseStateMachine::stageHeading($step['channel'], $idx + 1) }}</span>
                                                <span class="font-mono tabular-nums text-ink2 shrink-0">{{ \App\Services\RulePackService::formatSlaStep($step) }}</span>
                                            </div>
                                            @if (!empty($step['sla_ref']))
                                                <p class="text-[11px] font-mono text-ink3">{{ $step['sla_ref'] }}</p>
                                            @endif
                                            @if (!empty($step['sla_note']))
                                                <p class="text-[11px] text-ink2 leading-snug">{{ $step['sla_note'] }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        </div>
                    </div>
                </section>
            @endforeach
        </div>

        {{-- GLOSARIUM ISTILAH HUKUM KONSUMEN --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 hakku-scroll-reveal" aria-label="Glosarium istilah hukum konsumen">
            <div class="lg:col-span-4 space-y-2">
                <p class="text-label uppercase text-verdigris">Kamus ringkas</p>
                <h2 class="font-display text-2xl font-semibold text-ink">Istilah hukum yang sering muncul</h2>
                <p class="text-sm text-ink2 leading-relaxed">Penjelasan sederhana berbahasa sehari-hari agar kamu lebih nyaman membaca surat pengaduan.</p>
            </div>
            <div class="lg:col-span-8 surface-l1 divide-y divide-hairline overflow-hidden">
                @foreach ($glossary as $gi => $gItem)
                    <div>
                        <button
                            type="button"
                            @click="openGlossary = openGlossary === {{ $gi }} ? -1 : {{ $gi }}"
                            :aria-expanded="(openGlossary === {{ $gi }}).toString()"
                            class="w-full min-h-[52px] px-5 py-3.5 flex items-center justify-between gap-3 text-left hover:bg-card2 transition-colors"
                        >
                            <span class="font-display text-base font-semibold text-ink">{{ $gItem['term'] }}</span>
                            <span class="w-7 h-7 rounded-pill border border-line bg-paper flex items-center justify-center shrink-0 font-mono text-sm text-ink2" x-text="openGlossary === {{ $gi }} ? '−' : '+'">+</span>
                        </button>
                        <div x-show="openGlossary === {{ $gi }}" @if($gi !== 0) x-cloak @endif class="px-5 pb-4 text-sm text-ink2 leading-relaxed">
                            {{ $gItem['desc'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        <x-source-panel />
    </div>
</x-app-layout>
