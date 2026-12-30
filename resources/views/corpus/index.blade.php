<x-app-layout>
    <x-slot name="title">Dasar hukum</x-slot>
    <x-slot name="pageTitle">Dasar hukum</x-slot>
    <x-slot name="pageSubtitle">Ringkasan aturan perlindungan konsumen yang dipakai untuk mengecek setiap surat.</x-slot>

    @php
        $totalRulesCorpus = collect($rulePacks)->sum(fn ($p): int => count($p['rules'] ?? []));
        $totalProofsCorpus = collect($rulePacks)->sum(fn ($p): int => count($p['required_proofs'] ?? []));
    @endphp
    <div class="grid grid-cols-3 gap-2 sm:gap-3 mb-5">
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

    <div class="mb-5 p-4 rounded-hakku bg-amber/10 border border-amber/35 text-sm text-ink">
        <span class="font-semibold text-amber">Catatan penting:</span>
        Semua teks aturan di bawah ini adalah <strong>ringkasan, bukan kutipan verbatim</strong> pasal undang-undang. Pemeriksaan mencocokkan surat terhadap ringkasan internal ini dan aplikasi <strong>bukan nasihat hukum</strong>.
    </div>

    <div class="space-y-6">
        @foreach ($rulePacks as $pack)
            <section class="surface-l1 overflow-hidden">
                <header class="px-5 sm:px-6 py-5 bg-gradient-to-b from-card2 to-card space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-amber/15 text-amber border border-amber/30">
                            Ringkasan, bukan kutipan verbatim
                        </span>
                    </div>
                    <h2 class="font-display text-xl sm:text-[22px] font-semibold text-ink">{{ $pack['name'] }}</h2>
                    <p class="text-sm text-ink2 max-w-3xl">{{ $pack['description'] ?? '' }}</p>
                    <div class="hairline-brass-double pt-1" aria-hidden="true"></div>
                </header>

                <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-2.5">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3">Daftar aturan</h3>
                        @foreach ($pack['rules'] ?? [] as $rule)
                            <div class="p-3.5 rounded-xl border border-line2 bg-card2">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-indigo/10 text-indigo border border-indigo/30">
                                        {{ $rule['id'] }}
                                    </span>
                                    <span class="text-xs font-semibold text-ink">{{ $rule['ref'] }}</span>
                                </div>
                                <p class="text-sm text-ink2 leading-relaxed">{{ $rule['text'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-4">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Bukti yang diperlukan</h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($pack['required_proofs'] ?? [] as $proof)
                                    <span class="font-mono text-xs px-2.5 py-1 rounded-lg bg-emerald/10 text-emerald border border-emerald/25">{{ $proof }}</span>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Jalur pengaduan &amp; batas waktu</h3>
                            <ol class="space-y-2">
                                @foreach ($pack['escalation_ladder'] ?? [] as $idx => $step)
                                    <li class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl bg-paper2/60 border border-line2 text-xs">
                                        <span class="font-semibold text-ink">{{ \App\Services\CaseStateMachine::stageHeading($step['channel'], $idx + 1) }}</span>
                                        <span class="font-mono tabular-nums text-ink2 shrink-0">{{ $step['sla_days'] }} hari</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</x-app-layout>
