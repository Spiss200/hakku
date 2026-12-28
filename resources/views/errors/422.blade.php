<x-guest-layout>
    <x-slot name="title">Permintaan belum sesuai (422)</x-slot>
    <div class="space-y-4">
        <span class="inline-flex items-center px-2.5 py-1 rounded-pill bg-danger-muted text-danger-fg border border-danger-fg/25 font-mono text-xs font-bold tabular-nums">
            Kode 422
        </span>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress">Tindakan belum bisa dijalankan</h1>
        <p class="text-body text-ink2 leading-relaxed">
            Ada syarat yang belum terpenuhi atau urutan berkas belum sesuai. Periksa kembali status laporan sebelum mencoba lagi.
        </p>
        <div class="pt-3 flex flex-wrap items-center gap-3">
            <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-5 py-2.5 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                {{ auth()->check() ? 'Kembali ke Ringkasan' : 'Kembali ke Beranda' }}
            </a>
        </div>
    </div>
</x-guest-layout>
