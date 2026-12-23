<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-slot name="pageTitle">Ringkasan Kasus Konsumen</x-slot>
    <x-slot name="pageSubtitle">Pantau dana pulih, tenggat SLA terdekat, dan verifikasi draf surat.</x-slot>

    {{-- 4 Stat Cards --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6" aria-label="Statistik utama">
        <x-stat-card
            label="Dana Pulih"
            :value="'Rp'.number_format((int) $stats['recovered_amount'], 0, ',', '.')"
            hint="Total klaim berstatus selesai (menang)"
            accent="emerald"
            :mono="true"
        >
            <x-slot name="icon">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card
            label="Kasus Aktif"
            :value="$stats['active_count']"
            :hint="'Dari '.$stats['total_count'].' total kasus Anda'"
            accent="indigo"
        >
            <x-slot name="icon">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card
            label="Deadline ≤ 3 Hari"
            :value="$stats['urgent_count']"
            hint="Perlu perhatian atau eskalasi segera"
            :accent="$stats['urgent_count'] > 0 ? 'red' : 'brass'"
        >
            <x-slot name="icon">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card
            label="Lolos Verifier"
            :value="$stats['verified_percent'].'%'"
            hint="Persentase draf terbaru yang terverifikasi"
            accent="brass"
            :mono="true"
        >
            <x-slot name="icon">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot>
        </x-stat-card>
    </section>

    {{-- Chart SVG Buatan Sendiri + Deadline Terpanas --}}
    <section class="grid grid-cols-1 lg:grid-cols-5 gap-6 mb-6">
        <div class="lg:col-span-3 bg-card border border-line rounded-hakku p-5 shadow-soft min-w-0">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink">Sebaran Status Kasus</h2>
                    <p class="text-xs text-ink3">Visualisasi SVG lokal tanpa pustaka eksternal</p>
                </div>
                <a href="{{ route('cases.index') }}" class="text-xs font-semibold text-brass hover:underline whitespace-nowrap">
                    Lihat semua →
                </a>
            </div>

            @php
                $chartMeta = [
                    'need_evidence' => ['label' => 'Bukti', 'color' => '#B26A05'],
                    'drafting' => ['label' => 'Draf', 'color' => '#2F54C9'],
                    'approval' => ['label' => 'Setuju', 'color' => '#A97E22'],
                    'sent' => ['label' => 'Kirim', 'color' => '#123642'],
                    'escalate_ready' => ['label' => 'Eskalasi', 'color' => '#8E4585'],
                    'won' => ['label' => 'Menang', 'color' => '#177E5B'],
                    'lost' => ['label' => 'Kalah', 'color' => '#C0392B'],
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
                    aria-label="Grafik batang jumlah kasus berdasarkan status"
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
                    <h2 class="font-display text-lg font-semibold text-ink">Deadline Terpanas</h2>
                    <p class="text-xs text-ink3">Jatuh tempo ≤ 3 hari atau sudah lewat</p>
                </div>
                <span class="font-mono text-xs px-2 py-0.5 rounded-full bg-red/10 text-red border border-red/25">
                    {{ $urgentCases->count() }}
                </span>
            </div>

            @if ($urgentCases->isEmpty())
                <x-empty-state
                    title="Tidak ada tenggat mendesak"
                    message="Seluruh kasus aktif masih memiliki waktu SLA yang aman."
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
                                class="block p-3 rounded-xl border border-line2 bg-card2 hover:border-brass/50 hover:bg-paper2/60 transition-colors"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-semibold text-ink">{{ $uc->case_number }}</span>
                                    <span class="font-mono text-[11px] font-semibold {{ $isOverdue ? 'text-red' : 'text-amber' }}">
                                        {{ $dl ? $dl->format('d M Y') : '-' }} {{ $isOverdue ? '(Lewat SLA)' : '' }}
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

    {{-- Aktivitas Agen Terakhir --}}
    <section class="bg-card border border-line rounded-hakku p-5 shadow-soft">
        <div class="flex items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-ink">Aktivitas Agen Terakhir</h2>
                <p class="text-xs text-ink3">Langkah terakhir yang tercatat di <span class="font-mono">tool_log</span> tiap kasus</p>
            </div>
        </div>

        @if (empty($recentActivities))
            <x-empty-state
                title="Belum ada aktivitas agen"
                message="Buka salah satu kasus dan tekan Jalankan Agen untuk memulai analisis."
                actionLabel="Buka Daftar Kasus"
                :actionHref="route('cases.index')"
            />
        @else
            <div class="divide-y divide-line2">
                @foreach ($recentActivities as $act)
                    <a
                        href="{{ route('cases.show', $act['case_number']) }}"
                        class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-card2 -mx-2 px-2 rounded-xl transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-semibold text-ink">{{ $act['case_number'] }}</span>
                                <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-paper2 border border-line text-ink2">{{ $act['tool'] }}</span>
                                <span class="text-xs font-medium {{ $act['ok'] ? 'text-emerald' : 'text-red' }}">
                                    {{ $act['ok'] ? 'OK' : 'BLOK' }}
                                </span>
                            </div>
                            <p class="text-sm text-ink2 mt-1 truncate">{{ $act['hasil_ringkas'] }}</p>
                        </div>
                        <span class="font-mono text-xs text-ink3 shrink-0">{{ $act['ms'] }} ms</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-app-layout>
