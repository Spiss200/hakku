<x-guest-layout>
    <x-slot name="title">Terlalu banyak percobaan (429)</x-slot>
    <div class="space-y-4">
        <span class="inline-flex items-center px-2.5 py-1 rounded-pill bg-warning-muted text-warning-fg border border-warning-fg/25 font-mono text-xs font-bold tabular-nums">
            Kode 429
        </span>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress">Terlalu cepat, tunggu sebentar</h1>
        <p class="text-body text-ink2 leading-relaxed">
            Kamu mengirim terlalu banyak permintaan dalam waktu singkat. Beri jeda satu menit lalu coba lagi.
        </p>
        <div class="pt-3 flex flex-wrap items-center gap-3">
            <a href="{{ url('/') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-5 py-2.5 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</x-guest-layout>
