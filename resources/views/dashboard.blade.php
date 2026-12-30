<x-app-layout>
    <x-slot name="title">Ringkasan</x-slot>
    <x-slot name="pageTitle">Ringkasan</x-slot>
    <x-slot name="pageSubtitle">Pantau uang yang kembali, batas waktu balasan, dan surat yang siap kamu kirim.</x-slot>

    @if ($cases->isEmpty())
        {{-- Empty state ramah dengan ilustrasi berkas SVG untuk akun baru (H12.4 + H14.5) --}}
        <section class="surface-l1 p-8 sm:p-12 text-center max-w-2xl mx-auto my-6 hakku-reveal">
            <svg class="w-28 h-auto mx-auto mb-5" viewBox="0 0 120 92" fill="none" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="20" y="10" width="76" height="62" rx="8" fill="#FBF7EC" stroke="#D8CDB6" />
                <path d="M12 28a6 6 0 016-6h26l8 9h50a6 6 0 016 6v39a6 6 0 01-6 6H18a6 6 0 01-6-6V28z" fill="#FFFDF6" stroke="#152830" />
                <line x1="28" y1="48" x2="66" y2="48" stroke="#152830" opacity="0.32" />
                <line x1="28" y1="58" x2="58" y2="58" stroke="#152830" opacity="0.22" />
                <circle cx="84" cy="60" r="11" fill="#F0D48A" stroke="#A97E22" />
                <path d="M79.5 60l3 3 6-6" stroke="#2A1F08" />
            </svg>
            <p class="text-label uppercase text-brass">Berkas masih kosong</p>
            <h2 class="font-display text-2xl sm:text-h1 font-semibold text-ink letterpress mt-1.5">Belum ada masalah yang dilaporkan</h2>
            <p class="text-body text-ink2 mt-2.5 max-w-md mx-auto leading-relaxed">
                Mulai laporkan masalah belanja, bank, atau garansi kamu — atau coba dulu dengan 3 contoh fiktif supaya langsung melihat cara kerjanya.
            </p>
            <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3">
                <form method="POST" action="{{ route('cases.samples') }}" class="w-full sm:w-auto">
                    @csrf
                    <button
                        type="submit"
                        class="hakku-btn-primary active:scale-[0.98] w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 min-h-[44px] rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft"
                    >
                        Salin 3 kasus contoh
                    </button>
                </form>
                <a
                    href="{{ route('cases.create') }}"
                    class="active:scale-[0.98] w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 min-h-[44px] rounded-ctrl border border-line bg-card2 text-ink text-sm font-semibold hover:bg-paper2 transition-colors duration-150"
                >
                    Lapor masalah
                </a>
            </div>
            <p class="mt-4 text-xs text-ink3">
                Kasus contoh berisi data fiktif, ditandai <span class="font-mono">[Contoh]</span>, dan hanya muncul di akunmu sendiri.
            </p>
        </section>
    @else
        @php
            $tz = (string) config('app.timezone', 'Asia/Jakarta');
            $nowDay = now($tz)->startOfDay();

            // Hitung sparkline pemulihan 8 minggu terakhir (non-contoh saja)
            $realWonCases = $cases
                ->where('status', 'won')
                ->reject(fn ($c): bool => (bool) data_get($c->facts, 'is_sample', false));

            $nowWeekStart = now($tz)->startOfWeek();
            $weekBuckets = [];
            for ($w = 7; $w >= 0; $w--) {
                $wStart = $nowWeekStart->copy()->subWeeks($w);
                $wEnd = $wStart->copy()->endOfWeek();
                $sum = (int) $realWonCases
                    ->filter(function ($c) use ($tz, $wStart, $wEnd): bool {
                        $dt = ($c->resolved_at ?? $c->updated_at)?->copy()->setTimezone($tz);
                        return $dt !== null && $dt->between($wStart, $wEnd);
                    })
                    ->sum('claim_amount');
                $weekBuckets[] = [
                    'label' => $wStart->translatedFormat('d M'),
                    'amount' => $sum,
                ];
            }

            $activeWeeks = collect($weekBuckets)->filter(fn (array $b): bool => $b['amount'] > 0)->count();
            $sparkMin = (int) collect($weekBuckets)->min('amount');
            $sparkMaxRaw = (int) collect($weekBuckets)->max('amount');
            $sparkMax = max(1, $sparkMaxRaw);
            $sparkW = 240;
            $sparkH = 48;
            $sparkPadX = 6;
            $sparkPadY = 6;
            $sparkCount = count($weekBuckets);
            $sparkPoints = [];
            foreach ($weekBuckets as $idx => $b) {
                $px = $sparkPadX + ($idx / max(1, $sparkCount - 1)) * ($sparkW - $sparkPadX * 2);
                $py = $sparkPadY + ($sparkH - $sparkPadY * 2) * (1 - ($b['amount'] / $sparkMax));
                $sparkPoints[] = round($px, 1).','.round($py, 1);
            }
            $sparkPolyline = implode(' ', $sparkPoints);
            $sparkArea = "{$sparkPadX},".($sparkH - $sparkPadY).' '.$sparkPolyline.' '.($sparkW - $sparkPadX).','.($sparkH - $sparkPadY);

            $prevFourSum = (int) collect(array_slice($weekBuckets, 0, 4))->sum('amount');
            $lastFourSum = (int) collect(array_slice($weekBuckets, 4, 4))->sum('amount');
            if ($activeWeeks < 2) {
                $trendDirection = 'insufficient';
                $trendText = $activeWeeks === 0 ? 'Belum ada tren' : 'Baru 1 minggu';
            } elseif ($prevFourSum > 0) {
                $trendPct = (int) round((($lastFourSum - $prevFourSum) / $prevFourSum) * 100);
                $trendDirection = $trendPct > 0 ? 'up' : ($trendPct < 0 ? 'down' : 'flat');
                $trendText = match ($trendDirection) {
                    'up' => "Naik {$trendPct}%",
                    'down' => 'Turun '.abs($trendPct).'%',
                    default => 'Stabil 0%',
                };
            } else {
                $trendDirection = 'up';
                $trendText = 'Mulai naik';
            }

            // Data grafik batang jumlah & nominal per status (palet editorial terkurasi: ink-teal, kuningan, emerald, danger)
            $chartMeta = [
                'need_evidence' => ['label' => 'Bukti', 'full' => 'Bukti belum lengkap', 'color' => '#3D5560'],
                'drafting' => ['label' => 'Disusun', 'full' => 'Sedang menyusun surat', 'color' => '#1B4A56'],
                'approval' => ['label' => 'Setuju', 'full' => 'Perlu persetujuanmu', 'color' => '#A97E22'],
                'sent' => ['label' => 'Terkirim', 'full' => 'Terkirim', 'color' => '#123642'],
                'escalate_ready' => ['label' => 'Naik', 'full' => 'Siap naik tingkat', 'color' => '#8A6728'],
                'won' => ['label' => 'Kembali', 'full' => 'Selesai — dana kembali', 'color' => '#177E5B'],
                'lost' => ['label' => 'Tutup', 'full' => 'Ditutup — tidak berhasil', 'color' => '#B03A2E'],
            ];
            $chartCounts = [];
            $chartAmounts = [];
            foreach (array_keys($chartMeta) as $sk) {
                $chartCounts[$sk] = (int) ($statusCounts[$sk] ?? 0);
                $chartAmounts[$sk] = (int) $cases->where('status', $sk)->sum('claim_amount');
            }
            $rawMax = max(1, (int) max($chartCounts));
            $axisMax = max(3, (int) ceil($rawMax / 3) * 3);
            $avgCount = count($chartCounts) > 0 ? array_sum($chartCounts) / count($chartCounts) : 0;
            $avgFmt = number_format($avgCount, 1, ',', '.');
            $allLatestDraftCount = $cases->filter(fn ($c): bool => $c->complaints->isNotEmpty())->count();
            $verifiedDraftCount = $cases->filter(fn ($c): bool => (bool) ($c->complaints->first()?->is_verified))->count();

            // H17.4 — Perhitungan delta & periode pembanding jujur untuk KPI triad
            $nowRef = now($tz);
            $last7Start = $nowRef->copy()->subDays(7);
            $prev7Start = $nowRef->copy()->subDays(14);
            $activeLast7 = $cases->whereNotIn('status', ['won', 'lost'])
                ->filter(fn ($c): bool => $c->created_at !== null && $c->created_at->copy()->setTimezone($tz)->gte($last7Start))
                ->count();
            $activePrev7 = $cases->whereNotIn('status', ['won', 'lost'])
                ->filter(fn ($c): bool => $c->created_at !== null && $c->created_at->copy()->setTimezone($tz)->between($prev7Start, $last7Start))
                ->count();
            $activeDelta = $activePrev7 > 0 ? (($activeLast7 - $activePrev7) >= 0 ? '+'.($activeLast7 - $activePrev7) : (string) ($activeLast7 - $activePrev7)).' kasus' : null;
            $activePeriod = $activePrev7 > 0 ? 'vs 7 hari sebelumnya' : 'belum ada pembanding';
            $activeDeltaTone = $activePrev7 > 0 ? ($activeLast7 > $activePrev7 ? 'warn' : 'up') : 'neutral';

            $overdueCount = $urgentCases->filter(fn ($c): bool => $c->deadline_at !== null && $c->deadline_at->copy()->setTimezone($tz)->isPast())->count();
            $urgentDelta = $overdueCount > 0 ? "{$overdueCount} lewat" : ($stats['urgent_count'] > 0 ? '0 lewat' : null);
            $urgentPeriod = $stats['urgent_count'] > 0 ? 'jendela 3 hari ke depan' : 'belum ada pembanding';
            $urgentDeltaTone = $overdueCount > 0 ? 'down' : 'neutral';

            $verifiedDelta = $allLatestDraftCount > 0 ? "{$verifiedDraftCount}/{$allLatestDraftCount} lolos" : null;
            $verifiedPeriod = $allLatestDraftCount > 0 ? 'dari surat versi terbaru' : 'belum ada pembanding';
            $verifiedDeltaTone = $allLatestDraftCount > 0 && $verifiedDraftCount === $allLatestDraftCount ? 'up' : 'neutral';
        @endphp

        <div class="space-y-section">
            {{-- BENTO ASIMETRIS (items-start, tinggi kartu mengikuti isi, tanpa void besar) --}}
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-bento items-start" aria-label="Ringkasan berkas utama">
                {{-- KOLOM KIRI (5 col): Hero ink gelap + Batas waktu terdekat --}}
                <div class="lg:col-span-5 space-y-bento min-w-0">
                    {{-- L3 HERO: satu kartu ink gelap berbingkai arsip kuningan + watermark halus --}}
                    <div class="surface-l3 archival-frame lg:-mt-1 p-6 sm:p-8 text-paper flex flex-col gap-5 min-w-0 hakku-reveal" style="animation-delay: 0ms;">
                        <span class="editorial-watermark" aria-hidden="true">H</span>
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-label uppercase text-brass3">Uang kembali</p>
                                    <p class="text-xs text-paper/80 mt-1">
                                        @if (($stats['sample_recovered_amount'] ?? 0) > 0)
                                            Di luar Rp{{ number_format((int) $stats['sample_recovered_amount'], 0, ',', '.') }} (contoh)
                                        @else
                                            Total dari masalah asli yang selesai
                                        @endif
                                    </p>
                                </div>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-pill text-[11px] font-semibold font-mono tabular-nums whitespace-nowrap shrink-0 {{ $trendDirection === 'up' ? 'bg-emerald/30 text-paper border border-emerald/60' : ($trendDirection === 'down' ? 'bg-red/30 text-paper border border-red/60' : 'bg-deep3 text-brass3 border border-brass2/30') }}">
                                    @if ($trendDirection === 'up')
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>
                                    @elseif ($trendDirection === 'down')
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7l10 10M17 9v8H9"/></svg>
                                    @else
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                                    @endif
                                    {{ $trendText }}
                                </span>
                            </div>

                            <div
                                x-data="hakkuCountUp({{ (int) $stats['recovered_amount'] }}, 'rupiah')"
                                x-text="display || @js('Rp'.number_format((int) $stats['recovered_amount'], 0, ',', '.'))"
                                data-count-target="{{ (int) $stats['recovered_amount'] }}"
                                class="font-display text-display-sm sm:text-[50px] font-semibold text-brass3 tracking-tight tabular-nums leading-[1.05] pt-1 break-words"
                            >Rp{{ number_format((int) $stats['recovered_amount'], 0, ',', '.') }}</div>
                        </div>

                        {{-- Sparkline pemulihan 8 minggu (komposisi rapat & jujur tanpa void) --}}
                        <div class="pt-3.5 border-t border-brass2/25 space-y-2">
                            <div class="flex items-center justify-between gap-2 text-[11px] text-paper/80">
                                <span>Pemulihan 8 minggu</span>
                                <span class="font-mono tabular-nums text-brass3 whitespace-nowrap">{{ $weekBuckets[0]['label'] }} – {{ $weekBuckets[7]['label'] }}</span>
                            </div>

                            @if ($activeWeeks === 0)
                                <div class="rounded-ctrl border border-dashed border-brass2/30 bg-deep/40 px-3 py-2.5 text-center">
                                    <svg viewBox="0 0 {{ $sparkW }} 20" class="w-full h-5" role="img" aria-label="Sparkline area pemulihan dana 8 minggu terakhir — belum ada tren">
                                        <line x1="{{ $sparkPadX }}" y1="10" x2="{{ $sparkW - $sparkPadX }}" y2="10" stroke="rgba(240,212,138,0.35)" stroke-width="1.4" stroke-dasharray="4 4" />
                                    </svg>
                                    <p class="text-[11px] text-paper/80 mt-0.5">belum ada tren pembanding pada 8 minggu terakhir.</p>
                                </div>
                            @elseif ($activeWeeks === 1)
                                @php
                                    $singleIdx = collect($weekBuckets)->search(fn (array $b): bool => $b['amount'] > 0);
                                    $singleBucket = $weekBuckets[$singleIdx];
                                    [$sx, $sy] = explode(',', $sparkPoints[$singleIdx]);
                                @endphp
                                <div class="rounded-ctrl bg-deep/45 border border-brass2/20 px-3.5 py-2.5 space-y-1.5">
                                    <svg viewBox="0 0 {{ $sparkW }} 26" class="w-full h-6 overflow-visible" role="img" aria-label="Sparkline area pemulihan dana 8 minggu terakhir — data 1 minggu">
                                        <line x1="{{ $sparkPadX }}" y1="18" x2="{{ $sparkW - $sparkPadX }}" y2="18" stroke="rgba(240,212,138,0.28)" stroke-width="1" stroke-dasharray="3 3" />
                                        <circle cx="{{ $sx }}" cy="13" r="4" fill="#F0D48A" stroke="#0C2129" stroke-width="1.5" />
                                    </svg>
                                    <div class="grid grid-cols-2 gap-3 items-baseline text-[11px] font-mono tabular-nums">
                                        <span class="font-sans text-paper/80">belum ada tren pembanding ({{ $singleBucket['label'] }})</span>
                                        <span class="text-right text-brass3 whitespace-nowrap">maks Rp{{ number_format($sparkMaxRaw, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @else
                                <svg viewBox="0 0 {{ $sparkW }} {{ $sparkH }}" class="w-full h-12 overflow-visible" role="img" aria-label="Sparkline area pemulihan dana 8 minggu terakhir">
                                    <defs>
                                        <linearGradient id="hakkuSparkFill" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#D9B45B" stop-opacity="0.40" />
                                            <stop offset="100%" stop-color="#D9B45B" stop-opacity="0.02" />
                                        </linearGradient>
                                    </defs>
                                    <line x1="{{ $sparkPadX }}" y1="{{ $sparkH - $sparkPadY }}" x2="{{ $sparkW - $sparkPadX }}" y2="{{ $sparkH - $sparkPadY }}" stroke="rgba(240,212,138,0.28)" stroke-width="1" />
                                    <polygon points="{{ $sparkArea }}" fill="url(#hakkuSparkFill)" />
                                    <polyline pathLength="1" points="{{ $sparkPolyline }}" fill="none" stroke="#F0D48A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hakku-spark-draw" />
                                    @foreach ($sparkPoints as $ptIdx => $pt)
                                        @php [$cx, $cy] = explode(',', $pt); @endphp
                                        @if ($weekBuckets[$ptIdx]['amount'] > 0 || $ptIdx === 7)
                                            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $ptIdx === 7 ? '3.8' : '2.2' }}" fill="#F0D48A" stroke="#0C2129" stroke-width="1.3" @if($ptIdx === 7) class="hakku-endpoint-pulse" @endif />
                                        @endif
                                    @endforeach
                                </svg>
                                <div class="grid grid-cols-2 gap-3 items-baseline text-[11px] font-mono tabular-nums">
                                    <span class="text-paper/80 whitespace-nowrap">min Rp{{ number_format($sparkMin, 0, ',', '.') }}</span>
                                    <span class="text-right text-brass3 whitespace-nowrap">maks Rp{{ number_format($sparkMaxRaw, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>

                        {{-- Mini ledger di dalam hero: konteks ringkas yang berbobot --}}
                        <dl class="grid grid-cols-2 gap-3 pt-3 border-t border-brass2/20 text-[11px]">
                            <div>
                                <dt class="text-paper/70 font-sans">Masalah selesai</dt>
                                <dd class="font-mono tabular-nums text-sm font-semibold text-paper mt-0.5">{{ $realWonCases->count() }} berkas</dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-paper/70 font-sans">Total berkas aktif</dt>
                                <dd class="font-mono tabular-nums text-sm font-semibold text-paper mt-0.5">{{ $stats['active_count'] }} berkas</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Batas waktu terdekat (tinggi mengikuti isi; urutan masuk 300ms) --}}
                    <div class="surface-l1 surface-l1-hover p-4 sm:p-6 min-w-0 hakku-reveal" style="animation-delay: 300ms;">
                        <div class="flex items-start justify-between gap-2 mb-4">
                            <div>
                                <p class="text-label uppercase text-ink3">Perlu perhatian</p>
                                <h2 class="font-display text-h2 font-semibold text-ink letterpress mt-1">Batas waktu terdekat</h2>
                                <p class="text-xs text-ink2 mt-0.5">Jatuh tempo 3 hari lagi atau sudah lewat</p>
                            </div>
                            <span class="font-mono tabular-nums text-xs font-semibold px-2.5 py-1 rounded-pill bg-red/10 text-red border border-red/25 shrink-0">
                                {{ $urgentCases->count() }}
                            </span>
                        </div>

                        @if ($urgentCases->isEmpty())
                            <x-empty-state
                                title="Tidak ada tenggat mendesak"
                                message="Semua laporan yang berjalan masih punya waktu tunggu yang aman."
                            />
                        @else
                            {{-- Mobile (<768px): Kartu ala ResourceList --}}
                            <div class="md:hidden space-y-sp3">
                                @foreach ($urgentCases as $uc)
                                    <x-case-mobile-card :case="$uc" />
                                @endforeach
                            </div>

                            {{-- Desktop (>=768px): Daftar tenggat ringkas (pill pendek 1 baris + tanggal di sampingnya) --}}
                            <ul class="hidden md:block space-y-2.5">
                                @foreach ($urgentCases as $uc)
                                    @php
                                        $dl = $uc->deadline_at?->copy()->setTimezone($tz);
                                        $dlDay = $dl?->copy()->startOfDay();
                                        $isOverdue = $dl && $dl->isPast();
                                        $diffDays = $dlDay ? (int) $nowDay->diffInDays($dlDay, false) : null;
                                        $shortDue = $dl === null
                                            ? '-'
                                            : ($isOverdue
                                                ? 'Lewat '.max(1, abs((int) $diffDays)).' hari'
                                                : ($diffDays === 0 ? 'Hari ini' : "Sisa {$diffDays} hari"));
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ route('cases.show', $uc->case_number) }}"
                                            class="active:scale-[0.98] block p-3.5 min-h-[44px] surface-l2 border-l-[3px] {{ $isOverdue ? 'border-l-danger-fg' : 'border-l-warning-fg' }} hover:border-brass/60 hover:bg-paper2/70 transition-colors transition-transform duration-150"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-mono text-xs font-semibold text-fg-default tabular-nums shrink-0">{{ $uc->case_number }}</span>
                                                <span class="inline-flex items-center gap-1.5 min-w-0">
                                                    <span class="px-2 py-0.5 rounded-pill border text-[11px] font-semibold font-mono tabular-nums whitespace-nowrap {{ $isOverdue ? 'bg-danger-muted text-danger-fg border-danger-fg/30' : 'bg-warning-muted text-warning-fg border-warning-fg/30' }}">
                                                        {{ $shortDue }}
                                                    </span>
                                                    @if ($dl)
                                                        <span class="font-mono tabular-nums text-[11px] text-fg-subtle whitespace-nowrap">{{ $dl->translatedFormat('d M Y') }}</span>
                                                    @endif
                                                    @if ($isOverdue)
                                                        <span class="sr-only">(Sudah lewat)</span>
                                                    @endif
                                                </span>
                                            </div>
                                            <p class="text-sm font-medium text-fg-default mt-1.5 truncate">{{ $uc->title }}</p>
                                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                                <x-badge-status :status="$uc->status" />
                                                <span class="font-mono text-xs font-semibold text-fg-muted tabular-nums">Rp{{ number_format((int) $uc->claim_amount, 0, ',', '.') }}</span>
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                {{-- KOLOM KANAN (7 col): 2 tile lega di atas + 1 tile lebar progress ring di bawah (0 elipsis!) --}}
                <div class="lg:col-span-7 space-y-bento min-w-0">
                    <div class="grid grid-cols-2 gap-bento items-start">
                        <x-stat-card
                            label="Sedang berjalan"
                            :value="$stats['active_count']"
                            :countTarget="(int) $stats['active_count']"
                            countFormat="int"
                            :delta="$activeDelta"
                            :deltaTone="$activeDeltaTone"
                            :period="$activePeriod"
                            :hint="'Dari '.$stats['total_count'].' total masalah'"
                            :meta="($statusCounts['approval'] ?? 0).' perlu persetujuan'"
                            actionLabel="Lihat"
                            :actionHref="route('cases.index')"
                            accent="indigo"
                            class="hakku-reveal"
                            style="animation-delay: 60ms;"
                        >
                            <x-slot name="icon">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                            </x-slot>
                        </x-stat-card>

                        <x-stat-card
                            label="Batas ≤ 3 hari"
                            :value="$stats['urgent_count']"
                            :countTarget="(int) $stats['urgent_count']"
                            countFormat="int"
                            :delta="$urgentDelta"
                            :deltaTone="$urgentDeltaTone"
                            :period="$urgentPeriod"
                            hint="Segera cek atau teruskan"
                            :meta="($statusCounts['escalate_ready'] ?? 0).' siap naik tingkat'"
                            actionLabel="Cek"
                            :actionHref="route('cases.index', ['sort' => 'deadline'])"
                            :accent="$stats['urgent_count'] > 0 ? 'red' : 'amber'"
                            class="hakku-reveal"
                            style="animation-delay: 120ms;"
                        >
                            <x-slot name="icon">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            </x-slot>
                        </x-stat-card>

                        <x-stat-card
                            layout="wide"
                            label="Surat siap kirim"
                            :value="$stats['verified_percent'].'%'"
                            :countTarget="(int) $stats['verified_percent']"
                            countFormat="int"
                            countSuffix="%"
                            :progressRing="(int) $stats['verified_percent']"
                            :delta="$verifiedDelta"
                            :deltaTone="$verifiedDeltaTone"
                            :period="$verifiedPeriod"
                            hint="Persentase surat yang sudah dicek dan aman dikirim"
                            :meta="$verifiedDraftCount.'/'.$allLatestDraftCount.' surat lolos'"
                            actionLabel="Inbox"
                            :actionHref="route('inbox.index')"
                            accent="emerald"
                            :mono="true"
                            class="col-span-2 hakku-reveal"
                            style="animation-delay: 180ms;"
                        />
                    </div>

                    {{-- Panel Grafik SVG responsif (H18.3: horizontal di <640px, vertikal di >=640px; keduanya data-chart-bar="true") --}}
                    <div
                        class="surface-l1 surface-l1-hover p-4 sm:p-6 min-w-0 hakku-reveal"
                        style="animation-delay: 240ms;"
                        x-data="{ activeBar: null }"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                            <div>
                                <p class="text-label uppercase text-ink3">Sebaran berkas</p>
                                <h2 class="font-display text-h2 font-semibold text-ink letterpress mt-1">Posisi semua masalah</h2>
                                <p class="text-xs text-ink2 mt-0.5 hidden sm:block">Arahkan atau tekan Tab pada batang untuk melihat total rupiah.</p>
                                <p class="text-xs text-ink2 mt-0.5 sm:hidden">Ketuk batang untuk melihat total rupiah.</p>
                            </div>
                            <a href="{{ route('cases.index') }}" class="text-xs font-semibold text-brass hover:underline whitespace-nowrap min-h-[44px] inline-flex items-center px-2">
                                Lihat semua →
                            </a>
                        </div>

                        {{-- Tooltip keyboard, hover, dan ketuk (120ms transition) --}}
                        <div class="min-h-[34px] mb-3 flex items-center justify-between gap-2 px-3 py-1.5 rounded-ctrl surface-l2 text-xs transition-opacity duration-120 ease-hakku-standard">
                            <span x-show="activeBar === null" class="text-ink3">Rata-rata <strong class="font-mono tabular-nums text-ink">{{ $avgFmt }}</strong> laporan per tahap · Total <strong class="font-mono tabular-nums text-ink">{{ $cases->count() }}</strong> berkas.</span>
                            <span
                                x-show="activeBar !== null"
                                x-cloak
                                x-transition:enter="transition ease-hakku-standard duration-120"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-ink"
                            >
                                <strong x-text="activeBar ? activeBar.full : ''"></strong>
                                <span class="font-mono tabular-nums text-ink2"><span x-text="activeBar ? activeBar.count : 0"></span> berkas</span>
                                <span class="font-mono tabular-nums font-semibold text-deep2" x-text="activeBar ? activeBar.amountFmt : ''"></span>
                            </span>
                        </div>

                        {{-- Mobile (<640px): Grafik Batang Horizontal dengan nama tahap lengkap --}}
                        <div class="sm:hidden space-y-2" role="list" aria-label="Grafik batang horizontal jumlah masalah per status">
                            @foreach ($chartMeta as $statusKey => $meta)
                                @php
                                    $val = $chartCounts[$statusKey];
                                    $amt = $chartAmounts[$statusKey];
                                    $amtFmt = 'Rp'.number_format($amt, 0, ',', '.');
                                    $pctW = $val > 0 ? max(8, (int) round(($val / $axisMax) * 100)) : 3;
                                    $payload = [
                                        'key' => $statusKey,
                                        'full' => $meta['full'],
                                        'count' => $val,
                                        'amountFmt' => $amtFmt,
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    role="listitem"
                                    @click="activeBar = @js($payload)"
                                    class="w-full min-h-[44px] text-left p-2.5 rounded-ctrl surface-l2 active:scale-[0.98] transition-transform duration-120 space-y-1.5"
                                    :class="activeBar && activeBar.key === '{{ $statusKey }}' ? 'ring-2 ring-brass' : ''"
                                >
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-medium text-fg-default">{{ $meta['full'] }}</span>
                                        <span class="font-mono tabular-nums font-bold text-fg-default shrink-0">{{ $val }}</span>
                                    </div>
                                    <svg viewBox="0 0 200 10" class="w-full h-2.5 block" aria-hidden="true">
                                        <rect x="0" y="0" width="200" height="10" rx="5" fill="#E7DECB" />
                                        <rect
                                            data-chart-bar="true"
                                            x="0"
                                            y="0"
                                            width="{{ (int) round(($pctW / 100) * 200) }}"
                                            height="10"
                                            rx="5"
                                            fill="{{ $meta['color'] }}"
                                            fill-opacity="{{ $val > 0 ? '0.94' : '0.32' }}"
                                            class="hakku-h-bar"
                                        />
                                    </svg>
                                </button>
                            @endforeach
                        </div>

                        {{-- Desktop (>=640px): Grafik Batang Vertikal (label rata-rata di margin kanan, bebas tabrakan!) --}}
                        @php
                            $svgW = 660;
                            $svgH = 224;
                            $padL = 48;
                            $padR = 114;
                            $padT = 28;
                            $padB = 42;
                            $plotW = $svgW - $padL - $padR;
                            $plotH = $svgH - $padT - $padB;
                            $slotW = $plotW / max(1, count($chartMeta));
                            $barW = 42;
                            $avgY = $padT + $plotH * (1 - ($avgCount / $axisMax));
                        @endphp
                        <div class="hidden sm:block overflow-x-auto">
                            <svg
                                viewBox="0 0 {{ $svgW }} {{ $svgH }}"
                                class="w-full h-56 min-w-[380px] block"
                                role="img"
                                aria-label="Grafik batang jumlah masalah per status dengan garis rata-rata dan tooltip nilai rupiah"
                            >
                                {{-- Judul sumbu Y --}}
                                <text
                                    x="12"
                                    y="{{ $padT + ($plotH / 2) }}"
                                    transform="rotate(-90 12 {{ $padT + ($plotH / 2) }})"
                                    text-anchor="middle"
                                    font-size="10.5"
                                    font-family="Public Sans, IBM Plex Sans, system-ui, sans-serif"
                                    font-weight="700"
                                    fill="#6B7F88"
                                >Jumlah laporan</text>

                                {{-- 3 gridline halus berlabel nilai + baseline tegas --}}
                                @for ($g = 0; $g <= 3; $g++)
                                    @php
                                        $tickVal = (int) round(($axisMax / 3) * (3 - $g));
                                        $yGrid = $padT + ($plotH / 3) * $g;
                                        $isBaseline = $g === 3;
                                    @endphp
                                    <line
                                        x1="{{ $padL }}"
                                        y1="{{ $yGrid }}"
                                        x2="{{ $svgW - $padR }}"
                                        y2="{{ $yGrid }}"
                                        stroke="{{ $isBaseline ? '#152830' : '#E7DECB' }}"
                                        stroke-width="{{ $isBaseline ? '1.5' : '1' }}"
                                        stroke-dasharray="{{ $isBaseline ? 'none' : '3 3' }}"
                                    />
                                    <text
                                        x="{{ $padL - 8 }}"
                                        y="{{ $yGrid + 4 }}"
                                        text-anchor="end"
                                        font-size="11"
                                        font-family="Courier Prime, IBM Plex Mono, Courier New, monospace"
                                        fill="#6B7F88"
                                        class="tabular-nums"
                                    >{{ $tickVal }}</text>
                                @endfor

                                {{-- Garis referensi rata-rata putus-putus (label di luar kanan plot agar tidak menimpa batang/angka) --}}
                                <line
                                    x1="{{ $padL }}"
                                    y1="{{ round($avgY, 1) }}"
                                    x2="{{ $svgW - $padR + 6 }}"
                                    y2="{{ round($avgY, 1) }}"
                                    stroke="#A97E22"
                                    stroke-width="1.3"
                                    stroke-dasharray="5 4"
                                />
                                <rect
                                    x="{{ $svgW - $padR + 8 }}"
                                    y="{{ round($avgY - 11, 1) }}"
                                    width="102"
                                    height="22"
                                    rx="11"
                                    fill="#FBF7EC"
                                    stroke="#D9B45B"
                                    stroke-width="1"
                                />
                                <text
                                    x="{{ $svgW - $padR + 59 }}"
                                    y="{{ round($avgY + 3.5, 1) }}"
                                    text-anchor="middle"
                                    font-size="10"
                                    font-family="Courier Prime, IBM Plex Mono, Courier New, monospace"
                                    font-weight="700"
                                    fill="#A97E22"
                                >rata-rata ({{ $avgFmt }})</text>

                                {{-- Batang fokus keyboard: selalu tampil penuh dengan atau tanpa animasi --}}
                                @php $i = 0; @endphp
                                @foreach ($chartMeta as $statusKey => $meta)
                                    @php
                                        $val = $chartCounts[$statusKey];
                                        $amt = $chartAmounts[$statusKey];
                                        $amtFmt = 'Rp'.number_format($amt, 0, ',', '.');
                                        $h = $val > 0 ? max(12, ($val / $axisMax) * $plotH) : 4;
                                        $cx = $padL + $i * $slotW + ($slotW / 2);
                                        $x = $cx - ($barW / 2);
                                        $y = $padT + $plotH - $h;
                                        $payload = [
                                            'key' => $statusKey,
                                            'full' => $meta['full'],
                                            'count' => $val,
                                            'amountFmt' => $amtFmt,
                                        ];
                                        $i++;
                                    @endphp
                                    <g
                                        tabindex="0"
                                        role="button"
                                        aria-label="{{ $meta['full'] }}: {{ $val }} laporan, total {{ $amtFmt }}"
                                        class="cursor-pointer focus:outline-none"
                                        @mouseenter="activeBar = @js($payload)"
                                        @mouseleave="activeBar = null"
                                        @focus="activeBar = @js($payload)"
                                        @blur="activeBar = null"
                                        @keydown.enter.prevent="activeBar = @js($payload)"
                                        @keydown.space.prevent="activeBar = @js($payload)"
                                    >
                                        <rect
                                            x="{{ $x - 4 }}"
                                            y="{{ $padT }}"
                                            width="{{ $barW + 8 }}"
                                            height="{{ $plotH }}"
                                            fill="transparent"
                                        />
                                        <rect
                                            data-chart-bar="true"
                                            x="{{ round($x, 1) }}"
                                            y="{{ round($y, 1) }}"
                                            width="{{ $barW }}"
                                            height="{{ round($h, 1) }}"
                                            rx="6"
                                            fill="{{ $meta['color'] }}"
                                            fill-opacity="{{ $val > 0 ? '0.94' : '0.28' }}"
                                            class="hakku-bar-grow"
                                            :stroke="activeBar && activeBar.key === '{{ $statusKey }}' ? '#A97E22' : 'none'"
                                            stroke-width="2"
                                        />
                                        <rect
                                            x="{{ round($cx - 10, 1) }}"
                                            y="{{ round($y - 20, 1) }}"
                                            width="20"
                                            height="15"
                                            rx="4"
                                            fill="#FFFDF6"
                                        />
                                        <text
                                            x="{{ round($cx, 1) }}"
                                            y="{{ round($y - 9, 1) }}"
                                            text-anchor="middle"
                                            font-size="11.5"
                                            font-family="Courier Prime, IBM Plex Mono, Courier New, monospace"
                                            font-weight="700"
                                            fill="#152830"
                                            class="tabular-nums"
                                        >{{ $val }}</text>
                                        <text
                                            x="{{ round($cx, 1) }}"
                                            y="{{ $svgH - 18 }}"
                                            text-anchor="middle"
                                            font-size="11"
                                            font-family="Public Sans, IBM Plex Sans, system-ui, sans-serif"
                                            font-weight="600"
                                            fill="#3D5560"
                                        >{{ $meta['label'] }}</text>
                                    </g>
                                @endforeach
                            </svg>
                        </div>
                    </div>
                </div>
            </section>

            <div class="brass-rule" aria-hidden="true"></div>

            {{-- Riwayat kerja AI terbaru (1–2 baris preview nyata + panel lipat penuh) --}}
            <details class="surface-l1 group hakku-reveal" style="animation-delay: 360ms;">
                <summary class="px-4 sm:px-6 py-4 cursor-pointer list-none min-h-[44px] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="text-label uppercase text-ink3">Lapisan teknis</p>
                            <h2 class="font-display text-lg font-semibold text-ink letterpress mt-0.5">Riwayat kerja AI terbaru</h2>
                            <p class="text-xs text-ink3">Langkah terakhir yang dikerjakan asisten pada laporanmu</p>
                        </div>
                        <span class="text-xs font-semibold text-ink3 shrink-0 group-open:hidden">Lihat semua</span>
                        <span class="text-xs font-semibold text-ink3 shrink-0 hidden group-open:inline">Tutup</span>
                    </div>

                    @if (!empty($recentActivities))
                        <div class="space-y-1.5 pt-2 border-t border-hairline group-open:hidden">
                            @foreach (array_slice($recentActivities, 0, 2) as $preview)
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="min-w-0 truncate text-ink2">
                                        <span class="font-mono font-semibold text-ink tabular-nums">{{ $preview['case_number'] }}</span>
                                        · <span class="font-mono text-[11px] text-ink3">{{ $preview['tool'] }}</span>
                                        — {{ $preview['hasil_ringkas'] }}
                                    </span>
                                    <span class="font-mono text-[11px] text-ink3 tabular-nums shrink-0">{{ $preview['at'] ?? ($preview['ms'].' ms') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </summary>

                <div class="px-4 sm:px-6 pb-5 border-t border-hairline pt-3">
                    @if (empty($recentActivities))
                        <x-empty-state
                            title="Belum ada aktivitas asisten"
                            message="Buka salah satu laporan lalu tekan Susun surat bantuan untuk memulai."
                            actionLabel="Buka Masalah saya"
                            :actionHref="route('cases.index')"
                        />
                    @else
                        <div class="divide-y divide-hairline">
                            @foreach ($recentActivities as $act)
                                <a
                                    href="{{ route('cases.show', $act['case_number']) }}"
                                    class="py-3 min-h-[44px] flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-card2 -mx-2 px-2 rounded-ctrl transition-colors duration-150"
                                >
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono text-xs font-semibold text-ink tabular-nums">{{ $act['case_number'] }}</span>
                                            <span class="font-mono text-[11px] px-2 py-0.5 rounded-ctrl bg-paper2 border border-line text-ink2">{{ $act['tool'] }}</span>
                                            <span class="text-xs font-semibold {{ $act['ok'] ? 'text-emerald' : 'text-red' }}">
                                                {{ $act['ok'] ? 'OK' : 'Tertahan' }}
                                            </span>
                                            @if (!empty($act['at']))
                                                <span class="font-mono text-[11px] text-ink3 tabular-nums">{{ $act['at'] }} WIB</span>
                                            @endif
                                        </div>
                                        <p class="text-sm text-ink2 mt-1 truncate">{{ $act['hasil_ringkas'] }}</p>
                                    </div>
                                    <span class="font-mono text-xs text-ink3 tabular-nums shrink-0">{{ $act['ms'] }} ms</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </details>
        </div>
    @endif
</x-app-layout>
