{{-- U9 — Skeleton berbentuk surat saat agen menyusun surat (tanpa persentase palsu) --}}
<section
    {{ $attributes->merge([
        'class' => 'surface-l1 p-5 sm:p-6 space-y-4 border-l-[3px] border-l-brass',
        'role' => 'status',
        'aria-live' => 'polite',
        'data-draft-skeleton' => 'true',
    ]) }}
>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-hairline">
        <div class="space-y-1">
            <p class="text-label uppercase text-brass">Sedang diproses</p>
            <p class="text-sm font-semibold text-fg-default" x-text="currentLabel">Menyusun surat…</p>
        </div>
        <span class="font-mono text-[11px] text-fg-subtle">
            Memeriksa kutipan… · tanpa persentase palsu
        </span>
    </div>

    {{-- Kerangka berbentuk surat resmi --}}
    <div class="surface-l2 p-5 space-y-4" aria-hidden="true">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-2 flex-1">
                <div class="hakku-skeleton-bar h-3 w-36 rounded-pill"></div>
                <div class="hakku-skeleton-bar h-5 w-3/4 rounded-ctrl"></div>
                <div class="hakku-skeleton-bar h-3 w-48 rounded-pill"></div>
            </div>
            <div class="hakku-skeleton-bar w-11 h-11 rounded-pill shrink-0"></div>
        </div>

        <div class="pt-3 border-t border-hairline space-y-2.5">
            <div class="hakku-skeleton-bar h-3 w-full rounded-pill"></div>
            <div class="hakku-skeleton-bar h-3 w-11/12 rounded-pill"></div>
            <div class="hakku-skeleton-bar h-3 w-10/12 rounded-pill"></div>
            <div class="hakku-skeleton-bar h-3 w-4/5 rounded-pill"></div>
        </div>

        <div class="pt-2 space-y-2.5">
            <div class="hakku-skeleton-bar h-3 w-full rounded-pill"></div>
            <div class="hakku-skeleton-bar h-3 w-2/3 rounded-pill"></div>
        </div>

        <div class="pt-3 border-t border-hairline flex items-center gap-2">
            <div class="hakku-skeleton-bar h-6 w-16 rounded-pill"></div>
            <div class="hakku-skeleton-bar h-6 w-20 rounded-pill"></div>
            <div class="hakku-skeleton-bar h-6 w-16 rounded-pill"></div>
        </div>
    </div>
</section>
