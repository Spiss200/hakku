<x-app-layout>
    <x-slot name="title">Korpus Aturan</x-slot>
    <x-slot name="pageTitle">Korpus Aturan Perlindungan Konsumen</x-slot>
    <x-slot name="pageSubtitle">Seluruh isi aturan di bawah adalah ringkasan internal, bukan kutipan verbatim undang-undang.</x-slot>

    <div class="mb-5 p-4 rounded-hakku bg-amber/10 border border-amber/35 text-sm text-ink">
        <span class="font-semibold text-amber">Catatan Penting:</span>
        Teks aturan pada setiap rule pack berstatus <span class="font-mono text-xs">text_is_summary: true</span> — merupakan <strong>ringkasan, bukan kutipan verbatim</strong> pasal regulasi. Verifier memvalidasi draf terhadap korpus internal ini dan aplikasi <strong>bukan nasihat hukum</strong>.
    </div>

    <div class="space-y-6">
        @foreach ($rulePacks as $pack)
            <section class="bg-card border border-line rounded-hakku shadow-soft overflow-hidden">
                <header class="px-5 py-4 bg-card2 border-b border-line flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-deep text-brass3">{{ $pack['slug'] }}</span>
                            <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-paper2 border border-line text-ink2">{{ $pack['category'] }}</span>
                            <span class="text-[11px] font-medium px-2 py-0.5 rounded bg-amber/15 text-amber border border-amber/30">
                                Ringkasan, bukan kutipan verbatim
                            </span>
                        </div>
                        <h2 class="font-display text-xl font-semibold text-ink mt-1">{{ $pack['name'] }}</h2>
                        <p class="text-sm text-ink2 mt-0.5">{{ $pack['description'] ?? '' }}</p>
                    </div>
                </header>

                <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-2.5">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3">Daftar Aturan</h3>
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
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Bukti Wajib</h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($pack['required_proofs'] ?? [] as $proof)
                                    <span class="font-mono text-xs px-2.5 py-1 rounded-lg bg-emerald/10 text-emerald border border-emerald/25">{{ $proof }}</span>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Tangga Eskalasi &amp; SLA</h3>
                            <ol class="space-y-2">
                                @foreach ($pack['escalation_ladder'] ?? [] as $idx => $step)
                                    <li class="flex items-center justify-between px-3 py-2 rounded-xl bg-paper2/60 border border-line2 text-xs">
                                        <span class="font-mono font-semibold text-ink uppercase">{{ $idx + 1 }}. {{ $step['channel'] }}</span>
                                        <span class="font-mono text-ink2">SLA {{ $step['sla_days'] }} hari</span>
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
