<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard HAKKU</h2>
    </x-slot>
    <div class="py-8 max-w-6xl mx-auto px-4 space-y-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-xl border">Dana Pulih: Rp{{ number_format($stats['recovered_amount'], 0, ',', '.') }}</div>
            <div class="bg-white p-4 rounded-xl border">Kasus Aktif: {{ $stats['active_count'] }}</div>
            <div class="bg-white p-4 rounded-xl border">Deadline ≤ 3 hari: {{ $stats['urgent_count'] }}</div>
            <div class="bg-white p-4 rounded-xl border">Lolos Verifier: {{ $stats['verified_percent'] }}%</div>
        </div>
        <div class="bg-white p-6 rounded-xl border">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold">Kasus Anda ({{ $cases->count() }})</h3>
                <a href="{{ route('cases.create') }}" class="px-3 py-1.5 rounded bg-gray-900 text-white text-sm">Ajukan Kasus Baru</a>
            </div>
            <ul class="divide-y">
                @forelse ($cases as $case)
                    <li class="py-3 flex justify-between items-center">
                        <a href="{{ route('cases.show', $case->case_number) }}" class="text-sm font-medium hover:underline">{{ $case->case_number }} — {{ $case->title }}</a>
                        <span class="text-xs px-2 py-0.5 rounded bg-gray-100">{{ $case->status }}</span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-gray-500">Belum ada kasus.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
