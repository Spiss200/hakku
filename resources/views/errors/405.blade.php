<x-guest-layout>
    <x-slot name="title">Aksi tidak diizinkan (405)</x-slot>
    <div class="space-y-4">
        <span class="inline-flex items-center px-2.5 py-1 rounded-pill bg-warning-muted text-warning-fg border border-warning-fg/25 font-mono text-xs font-bold tabular-nums">
            Kode 405
        </span>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress">Alamat ini tidak bisa dibuka langsung</h1>
        <p class="text-body text-ink2 leading-relaxed">
            Tindakan ini perlu dikirim lewat tombol resmi di dalam aplikasi agar akunmu tetap aman.
        </p>
        <div class="pt-3 flex flex-wrap items-center gap-3">
            <a href="{{ route('login') }}" class="hakku-btn-primary active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-5 py-2.5 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
                Kembali ke halaman Masuk
            </a>
            <a href="{{ url('/') }}" class="active:scale-[0.98] inline-flex items-center justify-center min-h-[46px] px-5 py-2.5 rounded-ctrl border border-line bg-card2 text-ink text-sm font-semibold hover:bg-paper2">
                Beranda
            </a>
        </div>
    </div>
</x-guest-layout>
