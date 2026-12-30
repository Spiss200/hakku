<x-app-layout>
    <x-slot name="title">Ringkasan</x-slot>
    <x-slot name="pageTitle">Ringkasan</x-slot>
    <x-slot name="pageSubtitle">Ringkasan dana, batas waktu, dan surat siap kirim.</x-slot>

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
            $nowRef = now($tz);
            $nowDay = $nowRef->copy()->startOfDay();
            $hour = (int) $nowRef->format('G');
            $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
            $firstName = explode(' ', trim((string) (auth()->user()->name ?? 'Pengguna')))[0];

            // Hitung sparkline pemulihan 8 minggu terakhir (non-contoh saja)
            $realWonCases = $cases
                ->where('status', 'won')
                ->reject(fn ($c): bool => (bool) data_get($c->facts, 'is_sample', false));

            $nowWeekStart = $nowRef->copy()->startOfWeek();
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

            // Palet grafik editorial monokrom tenang (tanpa pelangi AI!)
            $chartMeta = [
                'need_evidence' => ['label' => 'Bukti', 'full' => 'Bukti belum lengkap', 'color' => '#B8523B'],
                'drafting' => ['label' => 'Disusun', 'full' => 'Sedang menyusun surat', 'color' => '#365578'],
                'approval' => ['label' => 'Setuju', 'full' => 'Perlu persetujuanmu', 'color' => '#A97E22'],
                'sent' => ['label' => 'Terkirim', 'full' => 'Terkirim', 'color' => '#123642'],
                'escalate_ready' => ['label' => 'Naik', 'full' => 'Siap naik tingkat', 'color' => '#7D2E35'],
                'won' => ['label' => 'Kembali', 'full' => 'Selesai — dana kembali', 'color' => '#2D6E64'],
                'lost' => ['label' => 'Tutup', 'full' => 'Ditutup — tidak berhasil', 'color' => '#6B7F88'],
            ];
            $chartCounts = [];
            $chartAmounts = [];
            foreach (array_keys($chartMeta) as $sk) {
                $chartCounts[$sk] = (int) ($statusCounts[$sk] ?? 0);
                $chartAmounts[$sk] = (int) $cases->where('status', $sk)->sum('claim_amount');
            }
            $rawMax = max(1, (int) max($chartCounts));
            $axisMax = max(3, (int) ceil($rawMax / 3) * 3);
            $rawAmtMax = max(1, (int) max($chartAmounts));
            $avgCount = count($chartCounts) > 0 ? array_sum($chartCounts) / count($chartCounts) : 0;
            $avgFmt = number_format($avgCount, 1, ',', '.');
            $allLatestDraftCount = $cases->filter(fn ($c): bool => $c->complaints->isNotEmpty())->count();
            $verifiedDraftCount = $cases->filter(fn ($c): bool => (bool) ($c->complaints->first()?->is_verified))->count();

            // H17.4 — Perhitungan delta & periode pembanding jujur untuk KPI triad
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

            $stageOrderMap = [
                'need_evidence' => 1,
                'drafting' => 2,
                'approval' => 3,
                'sent' => 4,
                'escalate_ready' => 5,
                'won' => 6,
                'lost' => 7,
            ];
            $categoryColors = ['#0C2129', '#A97E22', '#2D6E64', '#B8523B'];
            $totalClaimAmt = (int) ($stats['total_claim_amount'] ?? $cases->sum('claim_amount'));
            $approvalWaitingCount = (int) ($statusCounts['approval'] ?? 0);
        @endphp

        <div class="space-y-6 sm:space-y-7">
            {{-- Editorial Greeting & Quick Context Bar --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 pb-4 border-b border-hairline">
                <div class="space-y-1">
                    <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-ink3 tabular-nums flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                        <span>{{ $nowRef->translatedFormat('l, d F Y') }}</span>
                        <span aria-hidden="true">·</span>
                        <span
                            class="inline-flex items-center gap-1.5 text-ink2 font-semibold"
                            x-data="hakkuLiveClock(@js($nowRef->format('H:i')), @js($tz))"
                            data-live-clock="true"
                        >
                            <span class="w-1.5 h-1.5 rounded-pill bg-verdigris shrink-0" aria-hidden="true"></span>
                            <time x-text="time">{{ $nowRef->format('H:i') }}</time>
                            <span class="text-ink3 font-normal">WIB</span>
                        </span>
                    </p>
                    <h2 class="font-display text-2xl sm:text-[28px] font-semibold text-ink leading-tight">
                        {{ $greeting }}, {{ $firstName }}.
                    </h2>
                    <p class="text-sm text-ink2">
                        @if ($approvalWaitingCount > 0 || $overdueCount > 0)
                            Ada
                            @if ($approvalWaitingCount > 0)
                                <strong class="text-ink font-semibold">{{ $approvalWaitingCount }} surat menunggu persetujuanmu</strong>
                            @endif
                            @if ($approvalWaitingCount > 0 && $overdueCount > 0)
                                dan
                            @endif
                            @if ($overdueCount > 0)
                                <strong class="text-red font-semibold">{{ $overdueCount }} batas waktu sudah lewat</strong>
                            @endif
                            yang perlu ditinjau hari ini.
                        @else
                            Seluruh berkas berjalan dalam kendali — pantau ringkasan terbaru di bawah.
                        @endif
                    </p>
                </div>
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 text-xs shrink-0 w-full sm:w-auto pt-1 sm:pt-0">
                    <a href="{{ route('inbox.index') }}" class="min-h-[44px] px-3.5 rounded-ctrl border border-line bg-card text-ink2 hover:text-ink hover:bg-paper2 inline-flex items-center justify-center gap-1.5 font-medium transition-colors whitespace-nowrap">
                        Surat terkirim
                    </a>
                    <a href="{{ route('corpus.index') }}" class="min-h-[44px] px-3.5 rounded-ctrl border border-line bg-card text-ink2 hover:text-ink hover:bg-paper2 inline-flex items-center justify-center gap-1.5 font-medium transition-colors whitespace-nowrap">
                        Dasar hukum
                    </a>
                </div>
            </div>

            {{-- BARIS UTAMA: Hero ink gelap (5 col) + 3 KPI monokrom bersih tanpa garis warna kiri (7 col) --}}
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-bento items-start" aria-label="Ringkasan berkas utama">
                {{-- KOLOM KIRI (5 col): Hero ink gelap + Batas waktu terdekat --}}
                <div class="lg:col-span-5 space-y-bento min-w-0">
                    <div class="surface-l3 surface-l3-sheen archival-frame p-5 sm:p-7 text-paper flex flex-col gap-4 sm:gap-5 min-w-0 hakku-reveal" style="animation-delay: 0ms;">
                        <span class="editorial-watermark" aria-hidden="true">H</span>
                        <div class="space-y-2.5 sm:space-y-3">
                            <div class="flex flex-col min-[390px]:flex-row min-[390px]:items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-label uppercase text-brass3 whitespace-nowrap">Uang kembali</p>
                                    <p class="text-xs text-paper/80 mt-1">
                                        @if (($stats['sample_recovered_amount'] ?? 0) > 0)
                                            Di luar Rp{{ number_format((int) $stats['sample_recovered_amount'], 0, ',', '.') }} (contoh)
                                        @else
                                            Total dari masalah asli yang selesai
                                        @endif
                                    </p>
                                </div>
                                <span class="self-start inline-flex items-center gap-1 px-2.5 py-1 rounded-pill text-[11px] font-semibold font-mono tabular-nums whitespace-nowrap shrink-0 {{ $trendDirection === 'up' ? 'bg-emerald/30 text-paper border border-emerald/60' : ($trendDirection === 'down' ? 'bg-red/30 text-paper border border-red/60' : 'bg-deep3 text-brass3 border border-brass2/30') }}">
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
                                class="font-display text-[clamp(1.85rem,9.6vw,3.1rem)] sm:text-[50px] font-semibold text-brass3 tracking-tight tabular-nums leading-[1.08] pt-0.5 whitespace-nowrap"
                            >Rp{{ number_format((int) $stats['recovered_amount'], 0, ',', '.') }}</div>
                        </div>

                        {{-- Grafik Pemulihan 8 Minggu (Unified 8-kolom bar + sparkline SVG — rapi & jujur!) --}}
                        <div class="pt-3.5 border-t border-brass2/25 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 text-[11px] text-paper/80">
                                <span>Pemulihan 8 minggu</span>
                                <span class="font-mono tabular-nums text-brass3 whitespace-nowrap">{{ $weekBuckets[0]['label'] }} – {{ $weekBuckets[7]['label'] }}</span>
                            </div>

                            @php
                                $spChartW = 280;
                                $spChartH = 68;
                                $spPadX = 10;
                                $spBaseY = 48;
                                $spTopY = 10;
                                $spPlotH = $spBaseY - $spTopY;
                                $spSlotW = ($spChartW - $spPadX * 2) / max(1, count($weekBuckets));
                                $spBarW = 14;
                                $spAreaPts = [];
                                $spLinePts = [];
                                foreach ($weekBuckets as $bi => $bkt) {
                                    $bcx = round($spPadX + ($bi * $spSlotW) + ($spSlotW / 2), 1);
                                    $bcy = $bkt['amount'] > 0
                                        ? round($spBaseY - max(10, ($bkt['amount'] / $sparkMax) * $spPlotH), 1)
                                        : $spBaseY;
                                    $spLinePts[] = "{$bcx},{$bcy}";
                                    $spAreaPts[] = "{$bcx},{$bcy}";
                                }
                                $spFirstX = round($spPadX + ($spSlotW / 2), 1);
                                $spLastX = round($spPadX + ((count($weekBuckets) - 1) * $spSlotW) + ($spSlotW / 2), 1);
                                $spAreaPolygon = "{$spFirstX},{$spBaseY} ".implode(' ', $spAreaPts)." {$spLastX},{$spBaseY}";
                            @endphp

                            <div class="rounded-ctrl bg-deep/45 border border-brass2/20 px-3 pt-3 pb-2.5 space-y-2">
                                @if ($activeWeeks === 0)
                                    <svg viewBox="0 0 {{ $spChartW }} {{ $spChartH }}" class="w-full h-[68px] block" role="img" aria-label="Sparkline area pemulihan dana 8 minggu terakhir — belum ada tren">
                                        <line x1="{{ $spPadX }}" y1="{{ $spBaseY }}" x2="{{ $spChartW - $spPadX }}" y2="{{ $spBaseY }}" stroke="rgba(240,212,138,0.28)" stroke-width="1" />
                                        @foreach ($weekBuckets as $bi => $bkt)
                                            @php
                                                $bx = round($spPadX + ($bi * $spSlotW) + (($spSlotW - $spBarW) / 2), 1);
                                                $bcx = round($bx + ($spBarW / 2), 1);
                                            @endphp
                                            <rect x="{{ $bx }}" y="{{ $spBaseY - 4 }}" width="{{ $spBarW }}" height="4" rx="2" fill="rgba(240,212,138,0.14)" />
                                            @if ($bi === 0 || $bi === 3 || $bi === 7)
                                                <text x="{{ $bcx }}" y="{{ $spChartH - 3 }}" text-anchor="middle" font-size="8.5" font-family="IBM Plex Mono, ui-monospace, monospace" fill="rgba(246,241,230,0.52)">{{ $bkt['label'] }}</text>
                                            @endif
                                        @endforeach
                                    </svg>
                                    <p class="text-[11px] text-paper/75 text-center leading-snug">belum ada tren pembanding pada 8 minggu terakhir.</p>
                                @elseif ($activeWeeks === 1)
                                    @php
                                        $singleIdx = collect($weekBuckets)->search(fn (array $b): bool => $b['amount'] > 0);
                                        $singleBucket = $weekBuckets[$singleIdx];
                                        $sBarH = $spPlotH;
                                        $sBarY = $spBaseY - $sBarH;
                                    @endphp
                                    <svg viewBox="0 0 {{ $spChartW }} {{ $spChartH }}" class="w-full h-[68px] block overflow-visible" role="img" aria-label="Sparkline area pemulihan dana 8 minggu terakhir — data 1 minggu">
                                        <defs>
                                            <linearGradient id="hakkuSingleBar" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0%" stop-color="#F0D48A" stop-opacity="0.98" />
                                                <stop offset="100%" stop-color="#A97E22" stop-opacity="0.45" />
                                            </linearGradient>
                                        </defs>
                                        {{-- Guide line puncak & baseline --}}
                                        <line x1="{{ $spPadX }}" y1="{{ $sBarY }}" x2="{{ $spChartW - $spPadX }}" y2="{{ $sBarY }}" stroke="rgba(240,212,138,0.14)" stroke-width="1" stroke-dasharray="3 3" />
                                        <line x1="{{ $spPadX }}" y1="{{ round(($spBaseY + $sBarY) / 2, 1) }}" x2="{{ $spChartW - $spPadX }}" y2="{{ round(($spBaseY + $sBarY) / 2, 1) }}" stroke="rgba(240,212,138,0.09)" stroke-width="1" stroke-dasharray="2 4" />
                                        <line x1="{{ $spPadX }}" y1="{{ $spBaseY }}" x2="{{ $spChartW - $spPadX }}" y2="{{ $spBaseY }}" stroke="rgba(240,212,138,0.34)" stroke-width="1" />

                                        @foreach ($weekBuckets as $bi => $bkt)
                                            @php
                                                $bx = round($spPadX + ($bi * $spSlotW) + (($spSlotW - $spBarW) / 2), 1);
                                                $bcx = round($bx + ($spBarW / 2), 1);
                                                $isHit = $bi === $singleIdx;
                                            @endphp
                                            @if ($isHit)
                                                <rect x="{{ $bx }}" y="{{ $sBarY }}" width="{{ $spBarW }}" height="{{ $sBarH }}" rx="4" fill="url(#hakkuSingleBar)" class="hakku-bar-grow" />
                                                <circle cx="{{ $bcx }}" cy="{{ $sBarY }}" r="3.6" fill="#FFFDF6" stroke="#A97E22" stroke-width="1.6" class="hakku-endpoint-pulse" />
                                                <text x="{{ $bcx }}" y="{{ $spChartH - 3 }}" text-anchor="middle" font-size="8.5" font-weight="600" font-family="IBM Plex Mono, ui-monospace, monospace" fill="#F0D48A">{{ $bkt['label'] }}</text>
                                            @else
                                                <rect x="{{ $bx }}" y="{{ $spBaseY - 4 }}" width="{{ $spBarW }}" height="4" rx="2" fill="rgba(240,212,138,0.16)" />
                                                @if (($bi === 0 && abs($bi - $singleIdx) > 1) || ($bi === 7 && abs($bi - $singleIdx) > 1))
                                                    <text x="{{ $bcx }}" y="{{ $spChartH - 3 }}" text-anchor="middle" font-size="8" font-family="IBM Plex Mono, ui-monospace, monospace" fill="rgba(246,241,230,0.48)">{{ $bkt['label'] }}</text>
                                                @endif
                                            @endif
                                        @endforeach
                                    </svg>
                                    <div class="flex flex-col min-[420px]:flex-row min-[420px]:items-baseline min-[420px]:justify-between gap-1 pt-1 border-t border-brass2/15 text-[11px] font-mono tabular-nums">
                                        <span class="font-sans text-paper/75 leading-snug">belum ada tren pembanding ({{ $singleBucket['label'] }})</span>
                                        <span class="text-brass3 whitespace-nowrap font-semibold">Rp{{ number_format($sparkMaxRaw, 0, ',', '.') }}</span>
                                    </div>
                                @else
                                    <svg viewBox="0 0 {{ $spChartW }} {{ $spChartH }}" class="w-full h-[68px] block overflow-visible" role="img" aria-label="Sparkline area pemulihan dana 8 minggu terakhir">
                                        <defs>
                                            <linearGradient id="hakkuSparkFill" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0%" stop-color="#D9B45B" stop-opacity="0.38" />
                                                <stop offset="100%" stop-color="#D9B45B" stop-opacity="0.02" />
                                            </linearGradient>
                                        </defs>
                                        <line x1="{{ $spPadX }}" y1="{{ $spBaseY }}" x2="{{ $spChartW - $spPadX }}" y2="{{ $spBaseY }}" stroke="rgba(240,212,138,0.32)" stroke-width="1" />
                                        <polygon points="{{ $spAreaPolygon }}" fill="url(#hakkuSparkFill)" />
                                        @foreach ($weekBuckets as $bi => $bkt)
                                            @php
                                                $bx = round($spPadX + ($bi * $spSlotW) + (($spSlotW - $spBarW) / 2), 1);
                                                $bcx = round($bx + ($spBarW / 2), 1);
                                                $bh = $bkt['amount'] > 0 ? max(8, ($bkt['amount'] / $sparkMax) * $spPlotH) : 3;
                                                $by = round($spBaseY - $bh, 1);
                                            @endphp
                                            <rect x="{{ $bx }}" y="{{ $by }}" width="{{ $spBarW }}" height="{{ round($bh, 1) }}" rx="3" fill="{{ $bkt['amount'] > 0 ? 'rgba(240,212,138,0.28)' : 'rgba(240,212,138,0.12)' }}" />
                                            @if ($bi === 0 || $bi === 3 || $bi === 7)
                                                <text x="{{ $bcx }}" y="{{ $spChartH - 3 }}" text-anchor="middle" font-size="8.5" font-family="IBM Plex Mono, ui-monospace, monospace" fill="rgba(246,241,230,0.58)">{{ $bkt['label'] }}</text>
                                            @endif
                                        @endforeach
                                        <polyline pathLength="1" points="{{ implode(' ', $spLinePts) }}" fill="none" stroke="#F0D48A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hakku-spark-draw" />
                                        @foreach ($spLinePts as $ptIdx => $pt)
                                            @php [$cx, $cy] = explode(',', $pt); @endphp
                                            @if ($weekBuckets[$ptIdx]['amount'] > 0 || $ptIdx === 7)
                                                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $ptIdx === 7 ? '3.8' : '2.4' }}" fill="#FFFDF6" stroke="#A97E22" stroke-width="1.4" @if($ptIdx === 7) class="hakku-endpoint-pulse" @endif />
                                            @endif
                                        @endforeach
                                    </svg>
                                    <div class="grid grid-cols-2 gap-3 items-baseline pt-1 border-t border-brass2/15 text-[11px] font-mono tabular-nums">
                                        <span class="text-paper/80 whitespace-nowrap">min Rp{{ number_format($sparkMin, 0, ',', '.') }}</span>
                                        <span class="text-right text-brass3 whitespace-nowrap font-semibold">maks Rp{{ number_format($sparkMaxRaw, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Mini ledger 3 kolom di dalam hero --}}
                        <dl class="grid grid-cols-3 gap-2 pt-3 border-t border-brass2/20 text-[11px]">
                            <div>
                                <dt class="text-paper/70 font-sans">Selesai</dt>
                                <dd class="font-mono tabular-nums text-sm font-semibold text-paper mt-0.5">{{ $realWonCases->count() }}</dd>
                            </div>
                            <div class="text-center">
                                <dt class="text-paper/70 font-sans">Aktif</dt>
                                <dd class="font-mono tabular-nums text-sm font-semibold text-paper mt-0.5">{{ $stats['active_count'] }}</dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-paper/70 font-sans">Diajukan</dt>
                                <dd class="font-mono tabular-nums text-[12px] font-semibold text-brass3 mt-0.5">Rp{{ number_format($totalClaimAmt / 1000000, 1, ',', '.') }}jt</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Batas waktu terdekat (desain bersih tanpa garis warna kiri tebal) --}}
                    <div class="surface-l1 surface-l1-hover p-4 sm:p-6 min-w-0 hakku-reveal" style="animation-delay: 300ms;">
                        <div class="flex items-start justify-between gap-2 mb-4">
                            <div>
                                <p class="text-label uppercase text-ink3">Perlu perhatian</p>
                                <h2 class="font-display text-h2 font-semibold text-ink letterpress mt-1">Batas waktu terdekat</h2>
                                <p class="text-xs text-ink2 mt-0.5">Jatuh tempo 3 hari lagi atau sudah lewat</p>
                            </div>
                            <span class="font-mono tabular-nums text-xs font-semibold px-2.5 py-1 rounded-pill bg-paper2 text-ink border border-line shrink-0">
                                {{ $urgentCases->count() }}
                            </span>
                        </div>

                        @if ($urgentCases->isEmpty())
                            <x-empty-state
                                title="Tidak ada tenggat mendesak"
                                message="Semua laporan yang berjalan masih punya waktu tunggu yang aman."
                            />
                        @else
                            <div class="md:hidden space-y-sp3">
                                @foreach ($urgentCases as $uc)
                                    <x-case-mobile-card :case="$uc" />
                                @endforeach
                            </div>

                            <ul class="hidden md:block divide-y divide-hairline -mx-2">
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
                                            class="active:scale-[0.98] block px-2.5 py-3.5 min-h-[44px] rounded-ctrl hover:bg-card2 transition-colors transition-transform duration-150"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="inline-flex items-center gap-2 min-w-0">
                                                    <span class="w-2 h-2 rounded-pill shrink-0 {{ $isOverdue ? 'bg-red' : 'bg-amber' }}" aria-hidden="true"></span>
                                                    <span class="font-mono text-xs font-semibold text-fg-default tabular-nums shrink-0">{{ $uc->case_number }}</span>
                                                </span>
                                                <span class="inline-flex items-center gap-1.5 min-w-0">
                                                    <span class="px-2 py-0.5 rounded-pill border text-[11px] font-semibold font-mono tabular-nums whitespace-nowrap {{ $isOverdue ? 'bg-danger-muted text-danger-fg border-danger-fg/25' : 'bg-warning-muted text-warning-fg border-warning-fg/25' }}">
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
                                            <p class="text-sm font-medium text-fg-default mt-1.5 pl-4 truncate">{{ $uc->title }}</p>
                                            <div class="mt-2 pl-4 flex items-center justify-between gap-2">
                                                <x-badge-status :status="$uc->status" />
                                                <span class="font-mono text-xs font-semibold text-fg-muted tabular-nums">Rp{{ number_format((int) $uc->claim_amount, 0, ',', '.') }}</span>
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Panel baru: Sebaran nilai per jenis masalah (100% dari DB) --}}
                    <div class="surface-l1 surface-l1-hover p-4 sm:p-6 min-w-0 space-y-4 hakku-scroll-reveal">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-label uppercase text-ink3">Komposisi</p>
                                <h2 class="font-display text-xl font-semibold text-ink mt-1">Sebaran per jenis masalah</h2>
                            </div>
                            <span class="font-mono text-[11px] tabular-nums text-ink3">
                                Rp{{ number_format($totalClaimAmt, 0, ',', '.') }}
                            </span>
                        </div>

                        {{-- Stacked horizontal proportion bar --}}
                        <div class="h-2.5 w-full rounded-pill bg-paper2 overflow-hidden flex gap-[2px]" role="img" aria-label="Proporsi nilai rupiah berdasarkan jenis masalah">
                            @foreach ($categorySummary ?? [] as $ci => $cat)
                                @if ($cat['amount'] > 0)
                                    <span
                                        class="h-full block rounded-pill"
                                        style="width: {{ max(4, $cat['percent']) }}%; background-color: {{ $categoryColors[$ci % count($categoryColors)] }};"
                                        title="{{ $cat['name'] }}: Rp{{ number_format($cat['amount'], 0, ',', '.') }} ({{ $cat['percent'] }}%)"
                                    ></span>
                                @endif
                            @endforeach
                        </div>

                        <ul class="divide-y divide-hairline -mx-2">
                            @foreach ($categorySummary ?? [] as $ci => $cat)
                                <li>
                                    <a
                                        href="{{ route('cases.index', ['category' => $cat['category']]) }}"
                                        class="px-2 py-2.5 min-h-[44px] rounded-ctrl flex items-center justify-between gap-3 text-xs hover:bg-card2 transition-colors"
                                    >
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-2.5 h-2.5 rounded-[3px] shrink-0" style="background-color: {{ $categoryColors[$ci % count($categoryColors)] }};" aria-hidden="true"></span>
                                            <span class="min-w-0">
                                                <span class="font-medium text-ink truncate block">{{ $cat['name'] }}</span>
                                                <span class="text-[11px] text-ink3 font-mono tabular-nums block">{{ $cat['count'] }} berkas · {{ $cat['rules_count'] }} aturan</span>
                                            </span>
                                        </span>
                                        <span class="text-right shrink-0 font-mono tabular-nums">
                                            <span class="block font-semibold text-ink">Rp{{ number_format($cat['amount'], 0, ',', '.') }}</span>
                                            <span class="block text-[10px] text-ink3">{{ $cat['percent'] }}%</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- KOLOM KANAN (7 col): 3 KPI monokrom (1 kolom lega di mobile, 2+1 di >=640px) --}}
                <div class="lg:col-span-7 space-y-bento min-w-0">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-bento items-start">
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
                            class="sm:col-span-2 hakku-reveal"
                            style="animation-delay: 180ms;"
                        />
                    </div>

                    {{-- Panel Grafik SVG responsif dengan toggle mode Jumlah | Nominal Rp --}}
                    <div
                        class="surface-l1 surface-l1-hover p-4 sm:p-6 min-w-0 hakku-reveal"
                        style="animation-delay: 240ms;"
                        x-data="{ activeBar: null, chartMode: 'count' }"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5 mb-3">
                            <div class="min-w-0">
                                <p class="text-label uppercase text-ink3">Sebaran berkas</p>
                                <h2 class="font-display text-xl sm:text-h2 font-semibold text-ink letterpress mt-1">Posisi semua masalah</h2>
                                <p class="text-xs text-ink2 mt-0.5 hidden sm:block">Arahkan atau tekan Tab pada batang untuk melihat total rupiah.</p>
                                <p class="text-xs text-ink2 mt-0.5 sm:hidden">Ketuk batang untuk melihat total rupiah.</p>
                            </div>

                            {{-- Toggle Jumlah | Nominal (mode modern ala Linear/Ramp) --}}
                            <div class="hidden sm:inline-flex items-center p-0.5 rounded-ctrl bg-paper2 border border-hairline text-xs shrink-0 self-start" role="group" aria-label="Mode tampilan grafik">
                                <button
                                    type="button"
                                    @click="chartMode = 'count'; activeBar = null"
                                    class="px-2.5 py-1.5 rounded-[8px] font-medium whitespace-nowrap transition-colors duration-150"
                                    :class="chartMode === 'count' ? 'bg-card text-ink shadow-sm' : 'text-ink3 hover:text-ink'"
                                >Jumlah</button>
                                <button
                                    type="button"
                                    @click="chartMode = 'amount'; activeBar = null"
                                    class="px-2.5 py-1.5 rounded-[8px] font-medium whitespace-nowrap transition-colors duration-150"
                                    :class="chartMode === 'amount' ? 'bg-card text-ink shadow-sm' : 'text-ink3 hover:text-ink'"
                                >Nominal Rp</button>
                            </div>
                        </div>

                        {{-- Tooltip info strip --}}
                        <div class="min-h-[36px] mb-3 flex items-center justify-between gap-2 px-3 py-1.5 rounded-ctrl surface-l2 text-xs transition-opacity duration-120 ease-hakku-standard">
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
                            <a href="{{ route('cases.index') }}" class="text-[11px] font-semibold text-deep2 hover:text-brass whitespace-nowrap shrink-0 hidden sm:inline">
                                Lihat semua →
                            </a>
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

                        {{-- Desktop (>=640px): Mode Jumlah (default) --}}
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
                        <div class="hidden sm:block overflow-x-auto" x-show="chartMode === 'count'">
                            <svg
                                viewBox="0 0 {{ $svgW }} {{ $svgH }}"
                                class="w-full h-56 min-w-[380px] block"
                                role="img"
                                aria-label="Grafik batang jumlah masalah per status dengan garis rata-rata dan tooltip nilai rupiah"
                            >
                                <text
                                    x="12"
                                    y="{{ $padT + ($plotH / 2) }}"
                                    transform="rotate(-90 12 {{ $padT + ($plotH / 2) }})"
                                    text-anchor="middle"
                                    font-size="10.5"
                                    font-family="IBM Plex Sans, system-ui, sans-serif"
                                    font-weight="600"
                                    fill="#6B7F88"
                                >Jumlah laporan</text>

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
                                        stroke-width="{{ $isBaseline ? '1.3' : '1' }}"
                                        stroke-dasharray="{{ $isBaseline ? 'none' : '3 3' }}"
                                    />
                                    <text
                                        x="{{ $padL - 8 }}"
                                        y="{{ $yGrid + 4 }}"
                                        text-anchor="end"
                                        font-size="11"
                                        font-family="IBM Plex Mono, ui-monospace, monospace"
                                        fill="#6B7F88"
                                        class="tabular-nums"
                                    >{{ $tickVal }}</text>
                                @endfor

                                <line
                                    x1="{{ $padL }}"
                                    y1="{{ round($avgY, 1) }}"
                                    x2="{{ $svgW - $padR + 6 }}"
                                    y2="{{ round($avgY, 1) }}"
                                    stroke="#A97E22"
                                    stroke-width="1.2"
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
                                    font-family="IBM Plex Mono, ui-monospace, monospace"
                                    font-weight="600"
                                    fill="#A97E22"
                                >rata-rata ({{ $avgFmt }})</text>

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
                                        <rect x="{{ $x - 4 }}" y="{{ $padT }}" width="{{ $barW + 8 }}" height="{{ $plotH }}" fill="transparent" />
                                        <rect
                                            data-chart-bar="true"
                                            x="{{ round($x, 1) }}"
                                            y="{{ round($y, 1) }}"
                                            width="{{ $barW }}"
                                            height="{{ round($h, 1) }}"
                                            rx="5"
                                            fill="{{ $meta['color'] }}"
                                            fill-opacity="{{ $val > 0 ? '0.94' : '0.28' }}"
                                            class="hakku-bar-grow"
                                            :stroke="activeBar && activeBar.key === '{{ $statusKey }}' ? '#A97E22' : 'none'"
                                            stroke-width="2"
                                        />
                                        <rect x="{{ round($cx - 10, 1) }}" y="{{ round($y - 20, 1) }}" width="20" height="15" rx="4" fill="#FFFDF6" />
                                        <text
                                            x="{{ round($cx, 1) }}"
                                            y="{{ round($y - 9, 1) }}"
                                            text-anchor="middle"
                                            font-size="11"
                                            font-family="IBM Plex Mono, ui-monospace, monospace"
                                            font-weight="600"
                                            fill="#152830"
                                            class="tabular-nums"
                                        >{{ $val }}</text>
                                        <text
                                            x="{{ round($cx, 1) }}"
                                            y="{{ $svgH - 18 }}"
                                            text-anchor="middle"
                                            font-size="11"
                                            font-family="IBM Plex Sans, system-ui, sans-serif"
                                            font-weight="500"
                                            fill="#3D5560"
                                        >{{ $meta['label'] }}</text>
                                    </g>
                                @endforeach
                            </svg>
                        </div>

                        {{-- Desktop (>=640px): Mode Nominal Rp (interaktif dengan toggle) --}}
                        <div class="hidden sm:block overflow-x-auto" x-show="chartMode === 'amount'" x-cloak>
                            <div class="space-y-2.5 py-2">
                                @foreach ($chartMeta as $statusKey => $meta)
                                    @php
                                        $amt = $chartAmounts[$statusKey];
                                        $val = $chartCounts[$statusKey];
                                        $amtFmt = 'Rp'.number_format($amt, 0, ',', '.');
                                        $pct = $amt > 0 ? max(4, (int) round(($amt / $rawAmtMax) * 100)) : 1;
                                        $payload = ['key' => $statusKey, 'full' => $meta['full'], 'count' => $val, 'amountFmt' => $amtFmt];
                                    @endphp
                                    <button
                                        type="button"
                                        class="w-full text-left group flex items-center gap-3 px-2 py-1.5 rounded-ctrl hover:bg-card2 transition-colors"
                                        @mouseenter="activeBar = @js($payload)"
                                        @focus="activeBar = @js($payload)"
                                        @mouseleave="activeBar = null"
                                    >
                                        <span class="w-20 text-xs font-medium text-ink2 shrink-0">{{ $meta['label'] }}</span>
                                        <span class="flex-1 h-2.5 rounded-pill bg-paper2 overflow-hidden">
                                            <span class="block h-full rounded-pill transition-transform duration-200" style="width: {{ $pct }}%; background-color: {{ $meta['color'] }}; opacity: {{ $amt > 0 ? '0.92' : '0.25' }};"></span>
                                        </span>
                                        <span class="w-28 text-right font-mono text-xs font-semibold tabular-nums text-ink shrink-0">{{ $amtFmt }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Panel baru: Berkas terbaru & progres (mini ledger table) --}}
                    <div class="surface-l1 surface-l1-hover overflow-hidden min-w-0 hakku-scroll-reveal">
                        <div class="px-4 sm:px-6 py-4 flex items-center justify-between gap-2 border-b border-hairline">
                            <div>
                                <p class="text-label uppercase text-ink3">Aktivitas berkas</p>
                                <h2 class="font-display text-xl font-semibold text-ink mt-0.5">Berkas terbaru &amp; progres</h2>
                            </div>
                            <a href="{{ route('cases.index') }}" class="text-xs font-semibold text-deep2 hover:text-brass whitespace-nowrap min-h-[44px] inline-flex items-center">
                                Kelola semua →
                            </a>
                        </div>

                        <div class="divide-y divide-hairline">
                            @foreach ($recentCases ?? $cases->take(5) as $rc)
                                @php
                                    $rStep = $stageOrderMap[$rc->status] ?? 1;
                                    $rStage = \App\Services\CaseStateMachine::stageLabel((string) ($rc->current_stage ?: 'merchant'));
                                @endphp
                                <a
                                    href="{{ route('cases.show', $rc->case_number) }}"
                                    class="px-4 sm:px-6 py-3.5 min-h-[44px] flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-card2 transition-colors duration-150"
                                >
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-[11px] font-semibold text-brass tabular-nums shrink-0">{{ $rc->case_number }}</span>
                                            <span class="text-sm font-medium text-ink truncate">{{ $rc->title }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-ink3">
                                            <span>{{ $rc->merchant_name ?: '-' }}</span>
                                            <span>·</span>
                                            <span>{{ $rStage }}</span>
                                            <span class="hidden sm:inline-flex items-center gap-0.5 ml-1" aria-label="Status berkas {{ $rStep }} dari 7">
                                                @for ($s = 1; $s <= 7; $s++)
                                                    <span class="w-2.5 h-1 rounded-pill {{ $s < $rStep ? 'bg-emerald' : ($s === $rStep ? ($rc->status === 'lost' ? 'bg-red' : 'bg-deep') : 'bg-line2') }}"></span>
                                                @endfor
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                        <x-badge-status :status="$rc->status" />
                                        <span class="font-mono text-xs font-semibold text-ink tabular-nums w-24 text-right">Rp{{ number_format((int) $rc->claim_amount, 0, ',', '.') }}</span>
                                    </div>
                                </a>
                            @endforeach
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
                        <span class="px-2.5 py-1 rounded-pill border border-line bg-card2 text-xs font-medium text-ink2 shrink-0 group-open:hidden">Lihat semua</span>
                        <span class="px-2.5 py-1 rounded-pill border border-line bg-card2 text-xs font-medium text-ink2 shrink-0 hidden group-open:inline">Tutup</span>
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
