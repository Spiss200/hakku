<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Korpus Aturan Konsumen</h2></x-slot>
    <div class="py-8 max-w-5xl mx-auto px-4 space-y-4">
        @foreach ($rulePacks as $pack)
            <div class="bg-white border rounded-xl p-5">
                <h3 class="font-semibold">{{ $pack['name'] }} ({{ $pack['slug'] }})</h3>
                <p class="text-xs text-gray-500">Ringkasan aturan — bukan kutipan verbatim undang-undang.</p>
            </div>
        @endforeach
    </div>
</x-app-layout>
