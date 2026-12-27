<x-app-layout>
    <x-slot name="title">Masalah saya</x-slot>
    <x-slot name="pageTitle">Masalah saya</x-slot>
    <x-slot name="pageSubtitle">Cari, saring, dan pantau semua laporan konsumen yang kamu buat.</x-slot>

    @php
        $caseNumbers = $cases->pluck('case_number')->values()->all();
    @endphp

    <div
        x-data="{
            q: @js($filters['q']),
            selected: [],
            allNumbers: @js($caseNumbers),
            matches(text) {
                const needle = this.q.trim().toLowerCase();
                return needle === '' || text.toLowerCase().includes(needle);
            },
            toggleAll(checked) {
                this.selected = checked ? [...this.allNumbers] : [];
            }
        }"
        class="space-y-6 pb-20 md:pb-0"
    >
        {{-- Filter Chips Status --}}
        <div class="flex flex-wrap items-center gap-2">
            <x-chip-filter class="min-h-[44px] px-4" :href="route('cases.index', array_merge($filters, ['status' => '']))" :active="$filters['status'] === ''">
                Semua
            </x-chip-filter>
            @foreach ($statusLabels as $key => $label)
                <x-chip-filter
                    class="min-h-[44px] px-4"
                    :href="route('cases.index', array_merge($filters, ['status' => $key]))"
                    :active="$filters['status'] === $key"
                >
                    {{ $label }}
                </x-chip-filter>
            @endforeach
        </div>

        {{-- Search + Filter Jenis + Sort --}}
        <form method="GET" action="{{ route('cases.index') }}" class="surface-l1 p-4 sm:p-5 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">

            <div class="md:col-span-5">
                <label for="search-q" class="block text-label uppercase text-ink3 mb-1.5">Cari cepat (nomor, judul, penjual)</label>
                <input
                    id="search-q"
                    type="search"
                    name="q"
                    x-model="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Contoh: HK-2026-0001 atau laptop..."
                    class="w-full min-h-[44px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass"
                >
            </div>

            <div class="md:col-span-3">
                <label for="filter-category" class="block text-label uppercase text-ink3 mb-1.5">Jenis masalah</label>
                <select
                    id="filter-category"
                    name="category"
                    class="w-full min-h-[44px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass"
                >
                    <option value="">Semua jenis</option>
                    @foreach ($rulePacks as $pack)
                        <option value="{{ $pack['category'] }}" @selected($filters['category'] === $pack['category'])>
                            {{ $pack['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="filter-sort" class="block text-label uppercase text-ink3 mb-1.5">Urutkan</label>
                <select
                    id="filter-sort"
                    name="sort"
                    class="w-full min-h-[44px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass"
                >
                    <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                    <option value="deadline" @selected($filters['sort'] === 'deadline')>Batas waktu terdekat</option>
                    <option value="amount_desc" @selected($filters['sort'] === 'amount_desc')>Jumlah tertinggi</option>
                    <option value="amount_asc" @selected($filters['sort'] === 'amount_asc')>Jumlah terendah</option>
                </select>
            </div>

            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 rounded-ctrl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors duration-150">
                    Terapkan
                </button>
                <a href="{{ route('cases.index') }}" class="min-h-[44px] inline-flex items-center justify-center px-3 py-2 rounded-ctrl border border-line bg-card2 text-ink2 text-sm hover:bg-paper2 transition-colors duration-150" title="Reset filter">
                    Reset
                </a>
            </div>
        </form>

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
                <button type="button" @click="selected = []" class="min-h-[44px] px-3.5 py-2 rounded-lg border border-deep3 text-xs text-paper/80 hover:text-paper">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-4 py-2 rounded-lg bg-red text-white text-xs font-semibold hover:opacity-90">
                    Arsipkan Terpilih
                </button>
            </div>
        </form>

        {{-- Cases Table --}}
        @if ($cases->isEmpty())
            <x-empty-state
                title="Belum ada masalah yang cocok"
                message="Coba ubah kata pencarian atau laporkan masalah baru kamu."
                actionLabel="Lapor masalah"
                :actionHref="route('cases.create')"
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

            {{-- Desktop Cases Table (>= 768px, sticky header & compact density >= 1024px) --}}
            <div class="hidden md:block surface-l1 overflow-hidden density-compact">
                <div class="overflow-x-auto max-h-[70vh]">
                    <table class="min-w-full text-sm text-left">
                        <thead class="sticky top-0 z-10 bg-bg-inset border-b border-border-default text-label uppercase text-fg-subtle font-sans">
                            <tr>
                                <th class="px-4 py-3 density-cell w-10">
                                    <input
                                        type="checkbox"
                                        @change="toggleAll($event.target.checked)"
                                        :checked="selected.length === allNumbers.length && allNumbers.length > 0"
                                        aria-label="Pilih semua masalah"
                                        class="w-4 h-4 rounded border-border-default text-deep focus:ring-brass"
                                    >
                                </th>
                                <th class="px-4 py-3 density-cell">Masalah</th>
                                <th class="px-4 py-3 density-cell">Status</th>
                                <th class="px-4 py-3 density-cell">Penjual / Pihak</th>
                                <th class="px-4 py-3 density-cell text-right">Jumlah diminta</th>
                                <th class="px-4 py-3 density-cell">Batas waktu</th>
                                <th class="px-4 py-3 density-cell text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cases as $case)
                                @php
                                    $searchBlob = implode(' ', [$case->case_number, $case->title, $case->merchant_name, $case->category]);
                                    $dl = $case->deadline_at?->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'));
                                    $isOverdue = $dl && $dl->isPast() && !in_array($case->status, ['won', 'lost'], true);
                                @endphp
                                <x-table-row
                                    x-show="matches(@js($searchBlob))"
                                    x-bind:class="selected.includes(@js($case->case_number)) ? 'bg-brass3/20' : 'hover:bg-card2'"
                                >
                                    <td class="px-4 py-3.5 density-cell align-top border-l-[3px] {{ $isOverdue ? 'border-l-danger-fg' : 'border-l-transparent' }}">
                                        <input
                                            type="checkbox"
                                            value="{{ $case->case_number }}"
                                            x-model="selected"
                                            aria-label="Pilih masalah {{ $case->case_number }}"
                                            class="w-4 h-4 rounded border-border-default text-deep focus:ring-brass mt-1"
                                        >
                                    </td>
                                    <td class="px-4 py-3.5 density-cell align-top min-w-[240px]">
                                        <a href="{{ route('cases.show', $case->case_number) }}" class="group block">
                                            <span class="font-mono text-xs font-semibold text-brass tabular-nums group-hover:underline">{{ $case->case_number }}</span>
                                            <span class="block font-medium text-fg-default mt-0.5 group-hover:text-deep2">{{ $case->title }}</span>
                                            <span class="block text-xs text-fg-subtle mt-0.5 font-mono tabular-nums">
                                                {{ $case->evidence->count() }} bukti · {{ $case->complaints->count() }} surat
                                            </span>
                                        </a>
                                    </td>
                                    <td class="px-4 py-3.5 density-cell align-top">
                                        <x-badge-status :status="$case->status" />
                                    </td>
                                    <td class="px-4 py-3.5 density-cell align-top text-fg-muted max-w-[200px] truncate">
                                        {{ $case->merchant_name ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 density-cell align-top text-right font-mono font-medium text-fg-default tabular-nums whitespace-nowrap">
                                        Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 density-cell align-top font-mono text-xs tabular-nums whitespace-nowrap {{ $isOverdue ? 'text-danger-fg font-semibold' : 'text-fg-muted' }}">
                                        {{ $dl ? $dl->translatedFormat('d M Y') : '-' }}{{ $isOverdue ? ' (Sudah lewat)' : '' }}
                                    </td>
                                    <td class="px-4 py-3.5 density-cell align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a
                                                href="{{ route('cases.show', $case->case_number) }}"
                                                class="density-control inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-ctrl bg-deep text-brass3 text-xs font-semibold hover:bg-deep2 transition-colors duration-150"
                                            >
                                                Buka
                                            </a>
                                            <form method="POST" action="{{ route('cases.destroy', $case->case_number) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="density-control min-h-[44px] px-3 py-2 rounded-ctrl border border-border-default text-xs text-danger-fg hover:bg-danger-muted transition-colors duration-150"
                                                    aria-label="Arsipkan {{ $case->case_number }}"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </x-table-row>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Sticky Bottom Primary Action (mobile only) --}}
            <div class="md:hidden fixed bottom-0 inset-x-0 z-20 bg-paper/95 border-t border-line px-4 py-3">
                <a href="{{ route('cases.create') }}" class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-ctrl bg-deep text-brass3 text-sm font-semibold shadow-soft">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m7-7H5"/></svg>
                    Lapor masalah baru
                </a>
            </div>
        @endif
    </div>
</x-app-layout>
