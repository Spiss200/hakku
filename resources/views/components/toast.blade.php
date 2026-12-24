@php
    $flashType = null;
    $flashMessage = null;
    foreach (['success', 'warning', 'error'] as $t) {
        if (session()->has($t)) {
            $flashType = $t;
            $flashMessage = session($t);
            break;
        }
    }
    $undoCase = session('undo_case');
    $styles = [
        'success' => 'bg-emerald/10 border-emerald/35 text-ink',
        'warning' => 'bg-amber/10 border-amber/35 text-ink',
        'error' => 'bg-red/10 border-red/35 text-ink',
    ];
    $dotColors = [
        'success' => 'bg-emerald',
        'warning' => 'bg-amber',
        'error' => 'bg-red',
    ];
@endphp

@if ($flashMessage)
    <div
        x-data="{ show: true }"
        x-show="show"
        x-transition
        role="status"
        aria-live="polite"
        class="mb-5 px-4 py-3 rounded-hakku border shadow-soft flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $styles[$flashType] ?? $styles['success'] }}"
    >
        <div class="flex items-start sm:items-center gap-2.5 min-w-0">
            <span class="w-2.5 h-2.5 rounded-full shrink-0 mt-1 sm:mt-0 {{ $dotColors[$flashType] ?? 'bg-emerald' }}"></span>
            <p class="text-sm font-medium break-words">{{ $flashMessage }}</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if ($undoCase)
                <form method="POST" action="{{ route('cases.restore', $undoCase) }}">
                    @csrf
                    <button type="submit" class="min-h-[44px] px-3.5 py-2 rounded-lg bg-deep text-brass3 text-xs font-semibold hover:bg-deep2 transition-colors">
                        Urungkan
                    </button>
                </form>
            @endif
            <button type="button" @click="show = false" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center p-2 text-ink3 hover:text-ink rounded" aria-label="Tutup pemberitahuan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-5 px-4 py-3 rounded-hakku border border-red/35 bg-red/10 text-ink shadow-soft">
        <p class="text-sm font-semibold text-red mb-1">Periksa kembali input Anda:</p>
        <ul class="list-disc list-inside text-xs text-ink2 space-y-0.5">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif
