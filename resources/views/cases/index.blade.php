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
            {{-- Mobile Card Stack (< 768px) --}}
            <div class="md:hidden space-y-3">
                @foreach ($cases as $case)
                    @php
                        $searchBlob = implode(' ', [$case->case_number, $case->title, $case->merchant_name, $case->category]);
                        $dl = $case->deadline_at?->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'));
                        $isOverdue = $dl && $dl->isPast() && !in_array($case->status, ['won', 'lost'], true);
                    @endphp
                    <article
                        x-show="matches(@js($searchBlob))"
                        class="surface-l1 p-4 border-l-[3px] {{ $isOverdue ? 'border-l-red' : 'border-l-brass/60' }} space-y-3"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-mono text-xs font-semibold text-brass tabular-nums">{{ $case->case_number }}</span>
                                <h2 class="font-display text-base font-semibold text-ink leading-snug mt-0.5">{{ $case->title }}</h2>
                            </div>
                            <input
                                type="checkbox"
                                value="{{ $case->case_number }}"
                                x-model="selected"
                                aria-label="Pilih masalah {{ $case->case_number }}"
                                class="w-5 h-5 rounded border-line text-deep focus:ring-brass shrink-0 mt-0.5"
                            >
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-badge-status :status="$case->status" />
                            <span class="font-mono text-sm font-semibold text-ink tabular-nums">
                                Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="text-xs text-ink2 space-y-0.5 pt-2 border-t border-hairline">
                            <p class="truncate">Pihak: <span class="font-medium text-ink">{{ $case->merchant_name ?: '-' }}</span></p>
                            <p class="font-mono tabular-nums {{ $isOverdue ? 'text-red font-semibold' : 'text-ink3' }}">
                                Batas: {{ $dl ? $dl->translatedFormat('d M Y') : '-' }}{{ $isOverdue ? ' (Sudah lewat)' : '' }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <a href="{{ route('cases.show', $case->case_number) }}" class="flex-1 min-h-[44px] inline-flex items-center justify-center rounded-ctrl bg-deep text-brass3 text-xs font-semibold hover:bg-deep2 transition-colors duration-150">
                                Buka berkas
                            </a>
                            <form method="POST" action="{{ route('cases.destroy', $case->case_number) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] px-3.5 rounded-ctrl border border-line text-xs font-medium text-red hover:bg-red/10 transition-colors duration-150" aria-label="Arsipkan {{ $case->case_number }}">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Desktop Cases Table (>= 768px) --}}
            <div class="hidden md:block surface-l1 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left">
                        <thead class="bg-card2 border-b border-line text-label uppercase text-ink3 font-sans">
                            <tr>
                                <th class="px-4 py-3.5 w-10">
                                    <input
                                        type="checkbox"
                                        @change="toggleAll($event.target.checked)"
                                        :checked="selected.length === allNumbers.length && allNumbers.length > 0"
                                        aria-label="Pilih semua masalah"
                                        class="w-4 h-4 rounded border-line text-deep focus:ring-brass"
                                    >
                                </th>
                                <th class="px-4 py-3.5">Masalah</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5">Penjual / Pihak</th>
                                <th class="px-4 py-3.5 text-right">Jumlah diminta</th>
                                <th class="px-4 py-3.5">Batas waktu</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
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
                                    <td class="px-4 py-3.5 align-top border-l-[3px] {{ $isOverdue ? 'border-l-red' : 'border-l-transparent' }}">
                                        <input
                                            type="checkbox"
                                            value="{{ $case->case_number }}"
                                            x-model="selected"
                                            aria-label="Pilih masalah {{ $case->case_number }}"
                                            class="w-4 h-4 rounded border-line text-deep focus:ring-brass mt-1"
                                        >
                                    </td>
                                    <td class="px-4 py-3.5 align-top min-w-[240px]">
                                        <a href="{{ route('cases.show', $case->case_number) }}" class="group block">
                                            <span class="font-mono text-xs font-semibold text-brass tabular-nums group-hover:underline">{{ $case->case_number }}</span>
                                            <span class="block font-medium text-ink mt-0.5 group-hover:text-deep2">{{ $case->title }}</span>
                                            <span class="block text-xs text-ink3 mt-0.5 font-mono tabular-nums">
                                                {{ $case->evidence->count() }} bukti · {{ $case->complaints->count() }} surat
                                            </span>
                                        </a>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <x-badge-status :status="$case->status" />
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-ink2 max-w-[200px] truncate">
                                        {{ $case->merchant_name ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-right font-mono font-medium text-ink tabular-nums whitespace-nowrap">
                                        Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top font-mono text-xs tabular-nums whitespace-nowrap {{ $isOverdue ? 'text-red font-semibold' : 'text-ink2' }}">
                                        {{ $dl ? $dl->translatedFormat('d M Y') : '-' }}{{ $isOverdue ? ' (Sudah lewat)' : '' }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a
                                                href="{{ route('cases.show', $case->case_number) }}"
                                                class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-ctrl bg-deep text-brass3 text-xs font-semibold hover:bg-deep2 transition-colors duration-150"
                                            >
                                                Buka
                                            </a>
                                            <form method="POST" action="{{ route('cases.destroy', $case->case_number) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="min-h-[44px] px-3 py-2 rounded-ctrl border border-line text-xs text-red hover:bg-red/10 transition-colors duration-150"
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
