<x-app-layout>
    <x-slot name="title">Ringkasan</x-slot>
    <x-slot name="pageTitle">Ringkasan</x-slot>
    <x-slot name="pageSubtitle">Pantau uang yang kembali, batas waktu balasan, dan surat yang siap kamu kirim.</x-slot>

    @if ($cases->isEmpty())
        {{-- Empty state ramah untuk akun baru (H12.4) --}}
        <section class="bg-card border border-line rounded-hakku p-8 sm:p-10 shadow-soft text-center max-w-2xl mx-auto my-6">
            <div class="w-14 h-14 rounded-2xl bg-brass3/40 border border-brass/30 text-brassInk mx-auto flex items-center justify-center mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <h2 class="font-display text-2xl font-semibold text-ink">Belum ada masalah yang dilaporkan</h2>
            <p class="text-sm text-ink2 mt-2 max-w-md mx-auto leading-relaxed">
                Mulai laporkan masalah belanja, bank, atau garansi kamu — atau coba dulu dengan 3 contoh fiktif supaya langsung melihat cara kerjanya.
            </p>
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                <form method="POST" action="{{ route('cases.samples') }}" class="w-full sm:w-auto">
                    @csrf
                    <button
                        type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors"
                    >
                        Salin 3 kasus contoh
                    </button>
                </form>
                <a
                    href="{{ route('cases.create') }}"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-xl border border-line bg-card2 text-ink text-sm font-semibold hover:bg-paper2 transition-colors"
                >
                    Lapor masalah
                </a>
            </div>
            <p class="mt-4 text-xs text-ink3">
                Kasus contoh berisi data fiktif, ditandai <span class="font-mono">[Contoh]</span>, dan hanya muncul di akunmu sendiri.
            </p>
        </section>
    @else
        {{-- 4 Stat Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6" aria-label="Statistik utama">
            <x-stat-card
                label="Uang kembali"
                :value="'Rp'.number_format((int) $stats['recovered_amount'], 0, ',', '.')"
                :hint="($stats['sample_recovered_amount'] ?? 0) > 0 ? 'Tidak termasuk Rp'.number_format((int) $stats['sample_recovered_amount'], 0, ',', '.').' (contoh)' : 'Total dari masalah asli yang sudah selesai'"
                accent="emerald"
                :mono="true"
            >
                <x-slot name="icon">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </x-slot>
            </x-stat-card>

            <x-stat-card
                label="Sedang berjalan"
                :value="$stats['active_count']"
                :hint="'Dari '.$stats['total_count'].' total masalah kamu'"
                accent="indigo"
            >
                <x-slot name="icon">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                </x-slot>
            </x-stat-card>

            <x-stat-card
                label="Batas ≤ 3 hari"
                :value="$stats['urgent_count']"
                hint="Segera cek atau teruskan ke pihak lebih tinggi"
                :accent="$stats['urgent_count'] > 0 ? 'red' : 'brass'"
            >
                <x-slot name="icon">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </x-slot>
            </x-stat-card>

            <x-stat-card
                label="Surat siap kirim"
                :value="$stats['verified_percent'].'%'"
                hint="Persentase surat yang sudah dicek dan aman"
                accent="brass"
                :mono="true"
            >
                <x-slot name="icon">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </x-slot>
            </x-stat-card>
        </section>

        {{-- Chart SVG Buatan Sendiri + Batas Waktu Terdekat --}}
        <section class="grid grid-cols-1 lg:grid-cols-5 gap-6 mb-6">
            <div class="lg:col-span-3 bg-card border border-line rounded-hakku p-5 shadow-soft min-w-0">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink">Posisi semua masalah</h2>
                        <p class="text-xs text-ink3">Jumlah laporan di setiap tahap saat ini</p>
                    </div>
                    <a href="{{ route('cases.index') }}" class="text-xs font-semibold text-brass hover:underline whitespace-nowrap min-h-[44px] inline-flex items-center px-2">
                        Lihat semua →
                    </a>
                </div>

                @php
                    $chartMeta = [
                        'need_evidence' => ['label' => 'Bukti', 'color' => '#B26A05'],
                        'drafting' => ['label' => 'Disusun', 'color' => '#2F54C9'],
                        'approval' => ['label' => 'Setuju', 'color' => '#A97E22'],
                        'sent' => ['label' => 'Terkirim', 'color' => '#123642'],
                        'escalate_ready' => ['label' => 'Naik', 'color' => '#8E4585'],
                        'won' => ['label' => 'Kembali', 'color' => '#177E5B'],
                        'lost' => ['label' => 'Tutup', 'color' => '#C0392B'],
                    ];
                    $maxCount = max(1, (int) collect($statusCounts)->max());
                    $barWidth = 44;
                    $gap = 28;
                    $chartHeight = 140;
                    $svgWidth = count($chartMeta) * ($barWidth + $gap) + 24;
                @endphp

                <div class="overflow-x-auto">
                    <svg
                        viewBox="0 0 {{ $svgWidth }} 190"
                        class="w-full h-48 min-w-[340px]"
                        role="img"
                        aria-label="Grafik batang jumlah masalah berdasarkan status"
                    >
                        @for ($g = 0; $g <= 3; $g++)
                            @php $yGrid = 16 + ($chartHeight / 3) * $g; @endphp
                            <line x1="8" y1="{{ $yGrid }}" x2="{{ $svgWidth - 8 }}" y2="{{ $yGrid }}" stroke="#E7DECB" stroke-dasharray="3 3" />
                        @endfor

                        @php $i = 0; @endphp
                        @foreach ($chartMeta as $statusKey => $meta)
                            @php
                                $val = (int) ($statusCounts[$statusKey] ?? 0);
                                $h = $val > 0 ? max(8, ($val / $maxCount) * $chartHeight) : 3;
                                $x = 20 + $i * ($barWidth + $gap);
                                $y = 16 + $chartHeight - $h;
                                $i++;
                            @endphp
                            <g>
                                <rect
                                    x="{{ $x }}"
                                    y="{{ $y }}"
                                    width="{{ $barWidth }}"
                                    height="{{ $h }}"
                                    rx="8"
                                    fill="{{ $meta['color'] }}"
                                    opacity="{{ $val > 0 ? '0.92' : '0.2' }}"
                                />
                                <text
                                    x="{{ $x + $barWidth / 2 }}"
                                    y="{{ $y - 5 }}"
                                    text-anchor="middle"
                                    font-size="11"
                                    font-family="JetBrains Mono, monospace"
                                    font-weight="600"
                                    fill="#152830"
                                >{{ $val }}</text>
                                <text
                                    x="{{ $x + $barWidth / 2 }}"
                                    y="176"
                                    text-anchor="middle"
                                    font-size="11"
                                    font-family="Plus Jakarta Sans, sans-serif"
                                    fill="#3D5560"
                                >{{ $meta['label'] }}</text>
                            </g>
                        @endforeach
                    </svg>
                </div>
            </div>

            <div class="lg:col-span-2 bg-card border border-line rounded-hakku p-5 shadow-soft min-w-0">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink">Batas waktu terdekat</h2>
                        <p class="text-xs text-ink3">Jatuh tempo 3 hari lagi atau sudah lewat</p>
                    </div>
                    <span class="font-mono text-xs px-2.5 py-0.5 rounded-full bg-red/10 text-red border border-red/25">
                        {{ $urgentCases->count() }}
                    </span>
                </div>

                @if ($urgentCases->isEmpty())
                    <x-empty-state
                        title="Tidak ada tenggat mendesak"
                        message="Semua laporan yang berjalan masih punya waktu tunggu yang aman."
                    />
                @else
                    <ul class="space-y-2.5">
                        @foreach ($urgentCases as $uc)
                            @php
                                $dl = $uc->deadline_at?->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'));
                                $isOverdue = $dl && $dl->isPast();
                            @endphp
                            <li>
                                <a
                                    href="{{ route('cases.show', $uc->case_number) }}"
                                    class="block p-3.5 min-h-[44px] rounded-xl border border-line2 bg-card2 hover:border-brass/50 hover:bg-paper2/60 transition-colors"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-xs font-semibold text-ink">{{ $uc->case_number }}</span>
                                        <span class="font-mono text-[11px] font-semibold {{ $isOverdue ? 'text-red' : 'text-amber' }}">
                                            @if ($dl)
                                                Balasan ditunggu sampai {{ $dl->translatedFormat('d M Y') }}{{ $isOverdue ? ' (Sudah lewat)' : '' }}
                                            @else
                                                -
                                            @endif
                                        </span>
                                    </div>
                                    <p class="text-sm font-medium text-ink mt-1 truncate">{{ $uc->title }}</p>
                                    <div class="mt-2 flex items-center justify-between gap-2">
                                        <x-badge-status :status="$uc->status" />
                                        <span class="font-mono text-xs text-ink2">Rp{{ number_format((int) $uc->claim_amount, 0, ',', '.') }}</span>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        {{-- Riwayat kerja AI (lipat agar dashboard tetap ringan) --}}
        <details class="bg-card border border-line rounded-hakku shadow-soft group">
            <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-2 min-h-[44px]">
                <div>
                    <h2 class="font-display text-base font-semibold text-ink">Riwayat kerja AI terbaru</h2>
                    <p class="text-xs text-ink3">Langkah terakhir yang dikerjakan asisten pada laporanmu</p>
                </div>
                <span class="text-xs font-medium text-ink3 group-open:hidden">Buka detail</span>
                <span class="text-xs font-medium text-ink3 hidden group-open:inline">Tutup</span>
            </summary>

            <div class="px-5 pb-5 border-t border-line2 pt-3">
                @if (empty($recentActivities))
                    <x-empty-state
                        title="Belum ada aktivitas asisten"
                        message="Buka salah satu laporan lalu tekan Susun surat bantuan untuk memulai."
                        actionLabel="Buka Masalah saya"
                        :actionHref="route('cases.index')"
                    />
                @else
                    <div class="divide-y divide-line2">
                        @foreach ($recentActivities as $act)
                            <a
                                href="{{ route('cases.show', $act['case_number']) }}"
                                class="py-3 min-h-[44px] flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-card2 -mx-2 px-2 rounded-xl transition-colors"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-mono text-xs font-semibold text-ink">{{ $act['case_number'] }}</span>
                                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-paper2 border border-line text-ink2">{{ $act['tool'] }}</span>
                                        <span class="text-xs font-medium {{ $act['ok'] ? 'text-emerald' : 'text-red' }}">
                                            {{ $act['ok'] ? 'OK' : 'Tertahan' }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-ink2 mt-1 truncate">{{ $act['hasil_ringkas'] }}</p>
                                </div>
                                <span class="font-mono text-xs text-ink3 shrink-0">{{ $act['ms'] }} ms</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </details>
    @endif
</x-app-layout>
