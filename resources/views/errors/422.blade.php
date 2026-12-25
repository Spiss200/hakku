<x-app-layout>
    <x-slot name="title">Tidak bisa diproses</x-slot>
    <x-slot name="pageTitle">Aksi belum bisa dilakukan</x-slot>

    <div class="max-w-xl mx-auto py-12">
        <div class="bg-card border border-red/30 rounded-hakku p-8 shadow-soft text-center">
            <span class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-red/10 text-red font-mono text-lg font-bold mb-4">
                422
            </span>
            <h2 class="font-display text-xl font-semibold text-ink">Perubahan belum bisa disimpan</h2>
            <p class="text-sm text-ink2 mt-2">{{ $message ?? 'Tahap laporan belum sesuai atau pemeriksaan surat belum lengkap.' }}</p>
            <div class="mt-6 flex items-center justify-center gap-3">
                <a href="{{ url()->previous() }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink hover:bg-paper2">
                    Kembali
                </a>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2">
                    Ke Ringkasan
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
