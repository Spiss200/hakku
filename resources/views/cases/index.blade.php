<x-app-layout>
    <x-slot name="title">Masalah saya</x-slot>
    <x-slot name="pageTitle">Masalah saya</x-slot>
    <x-slot name="pageSubtitle">Cari, saring, dan pantau semua laporan konsumen yang kamu buat.</x-slot>

    @php
        $caseNumbers = $cases->pluck('case_number')->values()->all();
        $activeFilterCount = ($filters['category'] !== '' ? 1 : 0) + ($filters['sort'] !== 'latest' && $filters['sort'] !== '' ? 1 : 0);
        $stageOrderMap = [
            'need_evidence' => 1,
            'drafting' => 2,
            'approval' => 3,
            'sent' => 4,
            'escalate_ready' => 5,
            'won' => 6,
            'lost' => 7,
        ];
    @endphp

    <div
        x-data="{
            q: @js($filters['q']),
            selected: [],
            filterOpen: false,
            allNumbers: @js($caseNumbers),
            matches(text) {
                const needle = this.q.trim().toLowerCase();
                return needle === '' || text.toLowerCase().includes(needle);
            },
            toggleAll(checked) {
                this.selected = checked ? [...this.allNumbers] : [];
            }
        }"
        @keydown.escape.window="filterOpen = false"
        class="space-y-5 pb-24 md:pb-0"
    >
        {{-- Ringkasan metrik singkat di atas daftar agar halaman terasa kaya & terstruktur --}}
        @php
            $tz = (string) config('app.timezone', 'Asia/Jakarta');
            $totalAmountIdx = (int) $cases->sum('claim_amount');
            $approvalIdxCount = $cases->where('status', 'approval')->count();
            $overdueIdxCount = $cases
                ->whereNotIn('status', ['won', 'lost'])
                ->filter(fn ($c): bool => $c->deadline_at !== null && $c->deadline_at->copy()->setTimezone($tz)->isPast())
                ->count();
        @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
            <div class="surface-l1 surface-l1-hover hakku-reveal px-3.5 py-3 sm:px-4 sm:py-3.5 min-w-0 overflow-hidden" style="animation-delay: 0ms;">
                <p class="text-label uppercase text-fg-subtle">Total berkas</p>
                <p class="font-mono text-lg sm:text-xl font-semibold text-fg-default tabular-nums mt-1">{{ $cases->count() }}</p>
            </div>
            <div class="surface-l1 surface-l1-hover hakku-reveal px-3.5 py-3 sm:px-4 sm:py-3.5 min-w-0 overflow-hidden" style="animation-delay: 50ms;">
                <p class="text-label uppercase text-verdigris">Nilai diajukan</p>
                <p class="font-mono text-[clamp(0.84rem,4.1vw,1.25rem)] font-semibold text-fg-default tabular-nums tracking-tight whitespace-nowrap mt-1">Rp{{ number_format($totalAmountIdx, 0, ',', '.') }}</p>
            </div>
            <div class="surface-l1 surface-l1-hover hakku-reveal px-3.5 py-3 sm:px-4 sm:py-3.5 min-w-0 overflow-hidden" style="animation-delay: 100ms;">
                <p class="text-label uppercase text-brass">Perlu setuju</p>
                <p class="font-mono text-lg sm:text-xl font-semibold text-brass tabular-nums mt-1">{{ $approvalIdxCount }}</p>
            </div>
            <div class="surface-l1 surface-l1-hover hakku-reveal px-3.5 py-3 sm:px-4 sm:py-3.5 min-w-0 overflow-hidden" style="animation-delay: 150ms;">
                <p class="text-label uppercase text-burgundy">Melewati batas</p>
                <p class="font-mono text-lg sm:text-xl font-semibold {{ $overdueIdxCount > 0 ? 'text-burgundy' : 'text-fg-default' }} tabular-nums mt-1">{{ $overdueIdxCount }}</p>
            </div>
        </div>

        {{-- Baris filter & pencarian 2 tingkat yang bersih (tanpa chip terpotong di samping search) --}}
        <div class="surface-l1 p-3.5 sm:p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <form method="GET" action="{{ route('cases.index') }}" class="flex-1 min-w-0 max-w-md">
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                    <label for="search-q" class="sr-only">Cari cepat (nomor, judul, penjual)</label>
                    <div class="relative">
                        <svg class="w-4 h-4 text-fg-subtle absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/>
                        </svg>
                        <input
                            id="search-q"
                            type="search"
                            name="q"
                            x-model="q"
                            value="{{ $filters['q'] }}"
                            placeholder="Cari nomor, judul, atau penjual..."
                            class="w-full min-h-[44px] pl-9 pr-3 rounded-ctrl border-border-default bg-bg-inset text-base md:text-sm text-fg-default focus:border-brass focus:ring-brass"
                        >
                    </div>
                </form>

                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                    <span class="font-mono text-xs text-fg-subtle tabular-nums">{{ $cases->count() }} berkas</span>

                    <div class="relative shrink-0" @click.outside="if (window.innerWidth >= 768) filterOpen = false">
                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            :aria-expanded="filterOpen.toString()"
                            aria-controls="cases-filter-panel"
                            class="active:scale-[0.98] min-h-[44px] px-3.5 inline-flex items-center gap-2 rounded-ctrl border border-border-default bg-bg-subtle text-sm font-semibold text-fg-default hover:bg-paper2 transition-colors duration-150 whitespace-nowrap"
                        >
                            <svg class="w-4 h-4 shrink-0 text-fg-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 6h16M7 12h10M10 18h4"/>
                            </svg>
                            <span>Filter</span>
                            @if ($activeFilterCount > 0)
                                <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-pill bg-accent-bg text-accent-fg font-mono text-[11px] font-bold tabular-nums" data-filter-badge="{{ $activeFilterCount }}">
                                    {{ $activeFilterCount }}
                                </span>
                            @endif
                        </button>

                    {{-- Popover desktop (>=768px) --}}
                    <div
                        id="cases-filter-panel"
                        x-show="filterOpen"
                        x-cloak
                        x-transition:enter="transition ease-hakku-entrance duration-180"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="hidden md:block absolute right-0 mt-2 w-80 surface-l1 p-4 z-30 shadow-lift"
                        role="dialog"
                        aria-label="Filter jenis masalah dan urutan"
                    >
                        <form method="GET" action="{{ route('cases.index') }}" class="space-y-3.5">
                            <input type="hidden" name="status" value="{{ $filters['status'] }}">
                            <input type="hidden" name="q" value="{{ $filters['q'] }}">
                            <div>
                                <label for="filter-category-desktop" class="block text-label uppercase text-fg-subtle mb-1.5">Jenis masalah</label>
                                <select
                                    id="filter-category-desktop"
                                    name="category"
                                    class="w-full min-h-[44px] rounded-ctrl border-border-default bg-bg-inset text-sm text-fg-default focus:border-brass focus:ring-brass"
                                >
                                    <option value="">Semua jenis</option>
                                    @foreach ($rulePacks as $pack)
                                        <option value="{{ $pack['category'] }}" @selected($filters['category'] === $pack['category'])>
                                            {{ $pack['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="filter-sort-desktop" class="block text-label uppercase text-fg-subtle mb-1.5">Urutkan</label>
                                <select
                                    id="filter-sort-desktop"
                                    name="sort"
                                    class="w-full min-h-[44px] rounded-ctrl border-border-default bg-bg-inset text-sm text-fg-default focus:border-brass focus:ring-brass"
                                >
                                    <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                                    <option value="deadline" @selected($filters['sort'] === 'deadline')>Batas waktu terdekat</option>
                                    <option value="amount_desc" @selected($filters['sort'] === 'amount_desc')>Jumlah tertinggi</option>
                                    <option value="amount_asc" @selected($filters['sort'] === 'amount_asc')>Jumlah terendah</option>
                                </select>
                            </div>
                            <div class="flex items-center gap-2 pt-2 border-t border-hairline">
                                <button type="submit" class="hakku-btn-primary active:scale-[0.98] flex-1 min-h-[44px] px-4 py-2 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2">
                                    Terapkan
                                </button>
                                <a href="{{ route('cases.index', ['status' => $filters['status']]) }}" class="min-h-[44px] inline-flex items-center justify-center px-3.5 py-2 rounded-ctrl border border-border-default bg-bg-inset text-fg-muted text-sm hover:bg-paper2">
                                    Reset
                                </a>
                            </div>
                        </form>
                    </div>
                    </div>
                </div>
            </div>

            {{-- Status chips satu baris scroll horizontal penuh di bawah baris pencarian --}}
            <div class="pt-2.5 border-t border-hairline min-w-0 hakku-scroll-fade lg:[mask-image:none]">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 pr-6 lg:pr-0 lg:pb-0 lg:flex-wrap" aria-label="Filter status berkas">
                    <x-chip-filter class="min-h-[44px] lg:min-h-[34px] px-3.5 whitespace-nowrap shrink-0" :href="route('cases.index', array_merge($filters, ['status' => '']))" :active="$filters['status'] === ''">
                        Semua
                    </x-chip-filter>
                    @foreach ($statusLabels as $key => $label)
                        <x-chip-filter
                            class="min-h-[44px] lg:min-h-[34px] px-3.5 whitespace-nowrap shrink-0"
                            :href="route('cases.index', array_merge($filters, ['status' => $key]))"
                            :active="$filters['status'] === $key"
                        >
                            {{ $label }}
                        </x-chip-filter>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Bottom sheet Filter mobile (<768px) --}}
        <div
            x-show="filterOpen"
            x-cloak
            class="md:hidden fixed inset-0 z-50 flex items-end"
            role="dialog"
            aria-modal="true"
            aria-label="Filter jenis masalah dan urutan"
        >
            <div class="fixed inset-0 bg-deep/60 backdrop-blur-[1px]" @click="filterOpen = false" x-transition.opacity></div>
            <div
                class="relative w-full surface-l1 rounded-b-none rounded-t-[20px] p-5 space-y-4 z-10 shadow-lift"
                x-show="filterOpen"
                x-transition:enter="transition ease-hakku-entrance duration-240"
                x-transition:enter-start="translate-y-full"
                x-transition:enter-end="translate-y-0"
                x-transition:leave="transition ease-hakku-exit duration-180"
                x-transition:leave-start="translate-y-0"
                x-transition:leave-end="translate-y-full"
            >
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-hairline">
                    <h2 class="font-display text-lg font-semibold text-fg-default">Filter &amp; urutan</h2>
                    <button type="button" @click="filterOpen = false" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-ctrl text-fg-subtle hover:bg-bg-inset" aria-label="Tutup filter">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="GET" action="{{ route('cases.index') }}" class="space-y-4">
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    <div>
                        <label for="filter-category" class="block text-label uppercase text-fg-subtle mb-1.5">Jenis masalah</label>
                        <select
                            id="filter-category"
                            name="category"
                            class="w-full min-h-[46px] rounded-ctrl border-border-default bg-bg-inset text-base text-fg-default focus:border-brass focus:ring-brass"
                        >
                            <option value="">Semua jenis</option>
                            @foreach ($rulePacks as $pack)
                                <option value="{{ $pack['category'] }}" @selected($filters['category'] === $pack['category'])>
                                    {{ $pack['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filter-sort" class="block text-label uppercase text-fg-subtle mb-1.5">Urutkan</label>
                        <select
                            id="filter-sort"
                            name="sort"
                            class="w-full min-h-[46px] rounded-ctrl border-border-default bg-bg-inset text-base text-fg-default focus:border-brass focus:ring-brass"
                        >
                            <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                            <option value="deadline" @selected($filters['sort'] === 'deadline')>Batas waktu terdekat</option>
                            <option value="amount_desc" @selected($filters['sort'] === 'amount_desc')>Jumlah tertinggi</option>
                            <option value="amount_asc" @selected($filters['sort'] === 'amount_asc')>Jumlah terendah</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" class="hakku-btn-primary active:scale-[0.98] flex-1 min-h-[46px] px-4 py-2.5 rounded-ctrl bg-deep text-brass3 text-sm font-semibold">
                            Terapkan
                        </button>
                        <a href="{{ route('cases.index', ['status' => $filters['status']]) }}" class="min-h-[46px] inline-flex items-center justify-center px-4 py-2.5 rounded-ctrl border border-border-default bg-bg-inset text-fg-muted text-sm">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Bulk Delete Bar --}}
        <form method="POST" action="{{ route('cases.bulk-destroy') }}" x-show="selected.length > 0" x-cloak class="px-4 py-3 rounded-hakku bg-deep text-paper flex flex-wrap items-center justify-between gap-3 shadow-soft">
            @csrf
            <template x-for="num in selected" :key="num">
                <input type="hidden" name="case_numbers[]" :value="num">
            </template>
            <p class="text-sm">
                <span class="font-mono font-semibold text-brass3" x-text="selected.length"></span> masalah dipilih
            </p>
            <div class="flex items-center gap-2">
                <button type="button" @click="selected = []" class="min-h-[44px] px-3.5 py-2 rounded-ctrl border border-deep3 text-xs text-paper/85 hover:text-paper">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-4 py-2 rounded-ctrl bg-danger-emphasis text-white text-xs font-semibold hover:opacity-90">
                    Arsipkan Terpilih
                </button>
            </div>
        </form>

        {{-- Cases List --}}
        @if ($cases->isEmpty())
            <x-empty-state
                title="Belum ada masalah yang cocok"
                message="Coba ubah kata pencarian atau filter status di atas."
            />
        @else
            {{-- Mobile Card Stack ala ResourceList (< 768px, jarak 12px) --}}
            <div class="md:hidden space-y-sp3">
                @foreach ($cases as $case)
                    @php
                        $searchBlob = implode(' ', [$case->case_number, $case->title, $case->merchant_name, $case->category]);
                    @endphp
                    <x-case-mobile-card
                        :case="$case"
                        :selectable="true"
                        :deletable="true"
                        x-show="matches(@js($searchBlob))"
                    />
                @endforeach
            </div>

            {{-- Desktop Cases Table (>= 768px, seluruh 7 kolom muat utuh di 1280px tanpa terpotong!) --}}
            <div class="hidden md:block surface-l1 overflow-hidden density-compact">
                <div class="overflow-x-auto max-h-[70vh]" tabindex="0" role="region" aria-label="Tabel daftar masalah saya">
                    <table class="w-full text-sm text-left table-auto">
                        <thead class="sticky top-0 z-10 bg-bg-inset border-b border-border-default text-label uppercase text-fg-subtle font-sans">
                            <tr>
                                <th class="pl-3.5 pr-2 py-3 density-cell w-9">
                                    <input
                                        type="checkbox"
                                        @change="toggleAll($event.target.checked)"
                                        :checked="selected.length === allNumbers.length && allNumbers.length > 0"
                                        aria-label="Pilih semua masalah"
                                        class="w-4 h-4 rounded border-border-default text-deep focus:ring-brass"
                                    >
                                </th>
                                <th class="px-3 py-3 density-cell">Masalah</th>
                                <th class="px-3 py-3 density-cell whitespace-nowrap">Status berkas</th>
                                <th class="px-3 py-3 density-cell">Jalur</th>
                                <th class="px-3 py-3 density-cell text-right whitespace-nowrap">Jumlah</th>
                                <th class="px-3 py-3 density-cell whitespace-nowrap">Batas waktu</th>
                                <th class="pl-2 pr-3.5 py-3 density-cell text-right w-[108px]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cases as $case)
                                @php
                                    $searchBlob = implode(' ', [$case->case_number, $case->title, $case->merchant_name, $case->category]);
                                    $dl = $case->deadline_at?->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'));
                                    $isClosed = in_array($case->status, ['won', 'lost'], true);
                                    $isOverdue = $dl && $dl->isPast() && ! $isClosed;
                                    $statusIdx = $stageOrderMap[$case->status] ?? 1;
                                    $escStageKey = (string) ($case->current_stage ?: 'merchant');
                                    $escStageLabel = \App\Services\CaseStateMachine::stageLabel($escStageKey);
                                    $escStepNum = is_numeric($case->facts['step'] ?? null) ? max(1, (int) $case->facts['step']) : 1;
                                    $escText = match ($case->status) {
                                        'won' => "Selesai pada jalur: {$escStageLabel}",
                                        'lost' => "Ditutup pada jalur: {$escStageLabel}",
                                        default => "Tahap {$escStepNum} · {$escStageLabel}",
                                    };
                                @endphp
                                <x-table-row
                                    x-data="{ rowMenu: false, confirmDel: false }"
                                    @keydown.escape.window="rowMenu = false; confirmDel = false"
                                    x-show="matches(@js($searchBlob))"
                                    x-bind:class="selected.includes(@js($case->case_number)) ? 'bg-brass3/20' : 'hover:bg-card2'"
                                >
                                    <td class="pl-3.5 pr-2 py-3 density-cell align-top">
                                        <input
                                            type="checkbox"
                                            value="{{ $case->case_number }}"
                                            x-model="selected"
                                            aria-label="Pilih masalah {{ $case->case_number }}"
                                            class="w-4 h-4 rounded border-border-default text-deep focus:ring-brass mt-1"
                                        >
                                    </td>
                                    <td class="px-3 py-3 density-cell align-top max-w-[270px]">
                                        <a href="{{ route('cases.show', $case->case_number) }}" class="group block min-w-0">
                                            <span class="font-mono text-[11px] font-bold text-brass tabular-nums group-hover:underline">{{ $case->case_number }}</span>
                                            <span class="block font-semibold text-fg-default leading-snug mt-0.5 group-hover:text-deep2">{{ $case->title }}</span>
                                            <span class="flex items-center gap-1 text-xs text-fg-subtle mt-0.5 min-w-0">
                                                <span class="truncate">{{ $case->merchant_name ?: '-' }}</span>
                                                <span class="shrink-0">· <span class="font-mono tabular-nums">{{ $case->evidence->count() }} bukti</span></span>
                                            </span>
                                        </a>
                                    </td>
                                    <td class="px-3 py-3 density-cell align-top whitespace-nowrap">
                                        <x-badge-status :status="$case->status" />
                                        <span class="block text-[11px] font-mono tabular-nums text-fg-subtle mt-1">
                                            Status berkas {{ $statusIdx }}/7
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 density-cell align-top text-xs text-fg-muted leading-snug max-w-[140px]">
                                        {{ $escText }}
                                    </td>
                                    <td class="px-3 py-3 density-cell align-top text-right font-mono text-[13px] font-semibold text-fg-default tabular-nums whitespace-nowrap">
                                        Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3 density-cell align-top font-mono text-xs tabular-nums whitespace-nowrap {{ $isOverdue ? 'text-danger-fg font-semibold' : 'text-fg-muted' }}">
                                        {{ $dl ? $dl->translatedFormat('d M Y') : '-' }}
                                        @if ($isOverdue)
                                            <span class="block text-[10px] font-sans font-semibold text-danger-fg mt-0.5">(Sudah lewat)</span>
                                        @endif
                                    </td>
                                    <td class="pl-2 pr-3.5 py-3 density-cell align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <div class="inline-flex items-center" data-primary-cta-group="true">
                                                <a
                                                    href="{{ route('cases.show', $case->case_number) }}"
                                                    class="density-control active:scale-[0.98] inline-flex items-center justify-center min-h-[44px] px-3 py-1.5 rounded-ctrl bg-deep text-brass3 text-xs font-semibold hover:bg-deep2 transition-colors duration-150"
                                                >
                                                    Buka
                                                </a>
                                            </div>
                                            <div class="relative" @click.outside="rowMenu = false; confirmDel = false">
                                                <button
                                                    type="button"
                                                    @click="rowMenu = !rowMenu"
                                                    :aria-expanded="rowMenu.toString()"
                                                    aria-label="Menu lainnya {{ $case->case_number }}"
                                                    class="density-control min-h-[44px] min-w-[32px] px-1.5 inline-flex items-center justify-center rounded-ctrl border border-border-default bg-bg-subtle text-fg-subtle hover:text-fg-default hover:bg-paper2 transition-colors duration-120"
                                                >
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                                        <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                                                    </svg>
                                                </button>
                                                <div
                                                    x-show="rowMenu"
                                                    x-cloak
                                                    x-transition.opacity.duration.120ms
                                                    class="absolute right-0 mt-1 w-48 surface-l1 p-2 z-30 shadow-lift text-left"
                                                >
                                                    <template x-if="!confirmDel">
                                                        <button
                                                            type="button"
                                                            @click="confirmDel = true"
                                                            class="w-full min-h-[36px] px-3 py-1.5 rounded-ctrl flex items-center gap-2 text-xs font-semibold text-danger-fg hover:bg-danger-muted"
                                                        >
                                                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m-9 0l1 14h8l1-14"/></svg>
                                                            <span>Hapus berkas</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="confirmDel">
                                                        <div class="space-y-2 p-1">
                                                            <p class="text-[11px] font-medium text-fg-default whitespace-normal">Arsipkan {{ $case->case_number }}?</p>
                                                            <div class="flex items-center gap-1.5">
                                                                <button type="button" @click="confirmDel = false" class="flex-1 min-h-[32px] rounded-ctrl border border-border-default bg-bg-inset text-[11px] text-fg-muted">
                                                                    Batal
                                                                </button>
                                                                <form method="POST" action="{{ route('cases.destroy', $case->case_number) }}" class="flex-1">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="w-full min-h-[32px] rounded-ctrl bg-danger-emphasis text-white text-[11px] font-semibold">
                                                                        Ya, hapus
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </x-table-row>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Sticky Bottom Primary Action (mobile only; tombol header disembunyikan di mobile pada route cases.index) --}}
        <div class="md:hidden fixed bottom-0 inset-x-0 z-20 bg-paper/95 backdrop-blur-sm border-t border-hairline px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))]">
            <a href="{{ route('cases.create') }}" class="hakku-btn-primary active:scale-[0.98] w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-ctrl bg-deep text-brass3 text-sm font-semibold shadow-soft">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m7-7H5"/></svg>
                <span>Lapor masalah</span>
            </a>
        </div>
    </div>
</x-app-layout>
