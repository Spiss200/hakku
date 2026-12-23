<x-app-layout>
    <div class="max-w-2xl mx-auto py-16 px-6">
        <div class="bg-white border border-red-200 rounded-xl p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-red-700">HTTP 422 — Tindakan Ditolak</p>
            <h1 class="mt-2 text-xl font-bold text-gray-900">Aksi tidak dapat diproses</h1>
            <p class="mt-3 text-sm text-gray-700">{{ $message ?? 'Transisi status atau prasyarat verifikasi belum terpenuhi.' }}</p>
            <div class="mt-6">
                <a href="{{ url()->previous() ?: route('dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-gray-900 text-white text-sm">Kembali</a>
            </div>
        </div>
    </div>
</x-app-layout>
