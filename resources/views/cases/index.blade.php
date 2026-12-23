<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Daftar Kasus</h2></x-slot>
    <div class="py-8 max-w-6xl mx-auto px-4 space-y-4">
        @if (session('success')) <div class="p-3 bg-emerald-50 border border-emerald-200 rounded">{{ session('success') }}</div> @endif
        @if (session('warning')) <div class="p-3 bg-amber-50 border border-amber-200 rounded">{{ session('warning') }}</div> @endif
        <a href="{{ route('cases.create') }}" class="inline-block px-4 py-2 bg-gray-900 text-white rounded text-sm">Kasus Baru</a>
        <div class="bg-white border rounded-xl overflow-hidden">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left"><th class="p-3">Nomor</th><th class="p-3">Judul</th><th class="p-3">Status</th><th class="p-3">Klaim</th></tr></thead>
                <tbody>
                    @forelse ($cases as $case)
                        <tr class="border-b">
                            <td class="p-3 font-mono"><a href="{{ route('cases.show', $case->case_number) }}">{{ $case->case_number }}</a></td>
                            <td class="p-3">{{ $case->title }}</td>
                            <td class="p-3">{{ $statusLabels[$case->status] ?? $case->status }}</td>
                            <td class="p-3 font-mono">Rp{{ number_format($case->claim_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-4 text-gray-500">Belum ada kasus.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
