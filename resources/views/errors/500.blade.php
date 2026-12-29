<x-guest-layout>
    <x-slot name="title">Terjadi gangguan (500)</x-slot>
    <div class="space-y-4">
        <span class="inline-flex items-center px-2.5 py-1 rounded-pill bg-danger-muted text-danger-fg border border-danger-fg/25 font-mono text-xs font-bold tabular-nums">
            Kode 500
        </span>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress">Terjadi gangguan di sistem</h1>
        <p class="text-body text-ink2 leading-relaxed">
            Maaf, permintaanmu belum bisa diproses saat ini. Silakan kembali ke beranda dan coba beberapa saat lagi.
        </p>
        <div class="pt-3 flex flex-wrap items-center gap-3">
            <a href="{{ url('/') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-5 py-2.5 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</x-guest-layout>
