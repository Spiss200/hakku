<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">{{ $case->case_number }} — {{ $case->title }}</h2></x-slot>
    <div class="py-8 max-w-5xl mx-auto px-4 space-y-6">
        @if (session('success')) <div class="p-3 bg-emerald-50 border border-emerald-200 rounded">{{ session('success') }}</div> @endif
        @if (session('warning')) <div class="p-3 bg-amber-50 border border-amber-200 rounded">{{ session('warning') }}</div> @endif
        @if (session('error')) <div class="p-3 bg-red-50 border border-red-200 rounded">{{ session('error') }}</div> @endif

        <div class="bg-white border rounded-xl p-6 space-y-2">
            <p class="text-sm">Status: <strong>{{ $statusLabels[$case->status] ?? $case->status }}</strong></p>
            <p class="text-sm">Merchant: {{ $case->merchant_name }} · Klaim: Rp{{ number_format($case->claim_amount, 0, ',', '.') }}</p>
            <p class="text-sm text-gray-700">{{ $case->summary }}</p>
            <form action="{{ route('cases.run', $case->case_number) }}" method="POST" class="pt-3">
                @csrf
                <button type="submit" class="px-4 py-2 bg-gray-900 text-white rounded text-sm">Jalankan Agen</button>
            </form>
        </div>

        @if ($latestComplaint)
            <div class="bg-white border rounded-xl p-6 space-y-3">
                <h3 class="font-semibold">Draf v{{ $latestComplaint->version }} — Verdict: {{ $hasPassingVerdict ? 'LOLOS' : 'DITOLAK / BELUM DIVERIFIKASI' }}</h3>
                <p class="font-medium">{{ $latestComplaint->subject }}</p>
                <p class="text-sm whitespace-pre-line">{{ $latestComplaint->body }}</p>
                <form action="{{ route('cases.approve', $case->case_number) }}" method="POST" class="space-y-2 pt-3 border-t">
                    @csrf
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="consent" value="1">
                        <span>AI menyusun, saya yang menyetujui dan mengirim.</span>
                    </label>
                    <button type="submit" class="px-4 py-2 bg-emerald-700 text-white rounded text-sm">Setujui</button>
                </form>
            </div>
        @endif

        <div class="bg-white border rounded-xl p-6">
            <h3 class="font-semibold mb-2">Bukti ({{ $case->evidence->count() }})</h3>
            <ul class="space-y-1 text-sm">
                @foreach ($case->evidence as $ev)
                    <li>
                        {{ $ev->title }} ({{ $ev->kind }})
                        @if ($ev->file_path)
                            — <a href="{{ route('evidence.download', [$case->case_number, $ev->id]) }}" class="underline">Unduh</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
