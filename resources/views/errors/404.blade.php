<x-guest-layout>
    <x-slot name="title">Halaman tidak ditemukan (404)</x-slot>
    <div class="space-y-4">
        <span class="inline-flex items-center px-2.5 py-1 rounded-pill bg-warning-muted text-warning-fg border border-warning-fg/25 font-mono text-xs font-bold tabular-nums">
            Kode 404
        </span>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress">Halaman tidak ditemukan</h1>
        <p class="text-body text-ink2 leading-relaxed">
            Alamat yang kamu buka mungkin sudah dipindahkan, dihapus, atau salah ketik. Kembali ke beranda untuk melanjutkan.
        </p>
        <div class="pt-3 flex flex-wrap items-center gap-3">
            <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-5 py-2.5 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                {{ auth()->check() ? 'Kembali ke Ringkasan' : 'Kembali ke Beranda' }}
            </a>
        </div>
    </div>
</x-guest-layout>
