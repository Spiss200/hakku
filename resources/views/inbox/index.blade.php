<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Inbox Surat Terkirim</h2></x-slot>
    <div class="py-8 max-w-5xl mx-auto px-4">
        <div class="bg-white border rounded-xl divide-y">
            @forelse ($messages as $msg)
                <div class="p-4">
                    <p class="font-medium">{{ $msg->subject }}</p>
                    <p class="text-xs text-gray-500">Tujuan: {{ $msg->recipient_name }} · {{ $msg->sent_at?->toDateTimeString() }}</p>
                </div>
            @empty
                <p class="p-6 text-sm text-gray-500">Belum ada surat pengaduan yang dikirim.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
