<x-app-layout>
    <x-slot name="title">Daftar Kasus</x-slot>
    <x-slot name="pageTitle">Daftar Kasus Sengketa</x-slot>
    <x-slot name="pageSubtitle">Cari, saring, urutkan, dan kelola pengaduan konsumen Anda.</x-slot>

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
        class="space-y-5"
    >
        {{-- Filter Chips Status --}}
        <div class="flex flex-wrap items-center gap-2">
            <x-chip-filter :href="route('cases.index', array_merge($filters, ['status' => '']))" :active="$filters['status'] === ''">
                Semua
            </x-chip-filter>
            @foreach ($statusLabels as $key => $label)
                <x-chip-filter
                    :href="route('cases.index', array_merge($filters, ['status' => $key]))"
                    :active="$filters['status'] === $key"
                >
                    {{ $label }}
                </x-chip-filter>
            @endforeach
        </div>

        {{-- Search + Filter Jenis + Sort --}}
        <form method="GET" action="{{ route('cases.index') }}" class="bg-card border border-line rounded-hakku p-4 shadow-soft grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">

            <div class="md:col-span-5">
                <label for="search-q" class="block text-xs font-medium text-ink2 mb-1">Cari cepat (nomor, judul, merchant)</label>
                <input
                    id="search-q"
                    type="search"
                    name="q"
                    x-model="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Contoh: HK-2026-0001 atau laptop..."
                    class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                >
            </div>

            <div class="md:col-span-3">
                <label for="filter-category" class="block text-xs font-medium text-ink2 mb-1">Jenis sengketa</label>
                <select
                    id="filter-category"
                    name="category"
                    class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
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
                <label for="filter-sort" class="block text-xs font-medium text-ink2 mb-1">Urutkan</label>
                <select
                    id="filter-sort"
                    name="sort"
                    class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                >
                    <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                    <option value="deadline" @selected($filters['sort'] === 'deadline')>Deadline terdekat</option>
                    <option value="amount_desc" @selected($filters['sort'] === 'amount_desc')>Nominal tertinggi</option>
                    <option value="amount_asc" @selected($filters['sort'] === 'amount_asc')>Nominal terendah</option>
                </select>
            </div>

            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                    Terapkan
                </button>
                <a href="{{ route('cases.index') }}" class="px-3 py-2 rounded-xl border border-line bg-card2 text-ink2 text-sm hover:bg-paper2 transition-colors" title="Reset filter">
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
                <span class="font-mono font-semibold text-brass3" x-text="selected.length"></span> kasus dipilih
            </p>
            <div class="flex items-center gap-2">
                <button type="button" @click="selected = []" class="px-3 py-1.5 rounded-lg border border-deep3 text-xs text-paper/80 hover:text-paper">
                    Batal
                </button>
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-red text-white text-xs font-semibold hover:opacity-90">
                    Arsipkan Terpilih
                </button>
            </div>
        </form>

        {{-- Cases Table --}}
        @if ($cases->isEmpty())
            <x-empty-state
                title="Tidak ada kasus yang cocok"
                message="Coba ubah filter atau mulai pengajuan kasus sengketa baru Anda."
                actionLabel="Ajukan Kasus Baru"
                :actionHref="route('cases.create')"
            />
        @else
            <div class="bg-card border border-line rounded-hakku shadow-soft overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left">
                        <thead class="bg-card2 border-b border-line text-[11px] uppercase tracking-wider text-ink3 font-mono">
                            <tr>
                                <th class="px-4 py-3 w-10">
                                    <input
                                        type="checkbox"
                                        @change="toggleAll($event.target.checked)"
                                        :checked="selected.length === allNumbers.length && allNumbers.length > 0"
                                        aria-label="Pilih semua kasus"
                                        class="rounded border-line text-deep focus:ring-brass"
                                    >
                                </th>
                                <th class="px-4 py-3">Kasus</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Merchant</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3">Deadline SLA</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cases as $case)
                                @php
                                    $searchBlob = implode(' ', [$case->case_number, $case->title, $case->merchant_name, $case->category]);
                                    $dl = $case->deadline_at?->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'));
                                @endphp
                                <x-table-row
                                    x-show="matches(@js($searchBlob))"
                                    x-bind:class="selected.includes(@js($case->case_number)) ? 'bg-brass3/20' : 'hover:bg-card2'"
                                >
                                    <td class="px-4 py-3.5 align-top">
                                        <input
                                            type="checkbox"
                                            value="{{ $case->case_number }}"
                                            x-model="selected"
                                            aria-label="Pilih kasus {{ $case->case_number }}"
                                            class="rounded border-line text-deep focus:ring-brass mt-0.5"
                                        >
                                    </td>
                                    <td class="px-4 py-3.5 align-top min-w-[240px]">
                                        <a href="{{ route('cases.show', $case->case_number) }}" class="group block">
                                            <span class="font-mono text-xs font-semibold text-brass group-hover:underline">{{ $case->case_number }}</span>
                                            <span class="block font-medium text-ink mt-0.5 group-hover:text-deep2">{{ $case->title }}</span>
                                            <span class="block text-xs text-ink3 mt-0.5">
                                                {{ $case->evidence->count() }} bukti · {{ $case->complaints->count() }} draf
                                            </span>
                                        </a>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <x-badge-status :status="$case->status" />
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-ink2 max-w-[200px] truncate">
                                        {{ $case->merchant_name ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-right font-mono text-ink whitespace-nowrap">
                                        Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top font-mono text-xs whitespace-nowrap {{ $dl && $dl->isPast() && !in_array($case->status, ['won', 'lost']) ? 'text-red font-semibold' : 'text-ink2' }}">
                                        {{ $dl ? $dl->format('d M Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a
                                                href="{{ route('cases.show', $case->case_number) }}"
                                                class="px-3 py-1.5 rounded-lg bg-deep text-brass3 text-xs font-semibold hover:bg-deep2 transition-colors"
                                            >
                                                Detail
                                            </a>
                                            <form method="POST" action="{{ route('cases.destroy', $case->case_number) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg border border-line text-xs text-red hover:bg-red/10 transition-colors"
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
        @endif
    </div>
</x-app-layout>
