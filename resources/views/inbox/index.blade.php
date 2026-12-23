<x-app-layout>
    <x-slot name="title">Inbox Terkirim</x-slot>
    <x-slot name="pageTitle">Inbox Surat Terkirim (Sandbox)</x-slot>
    <x-slot name="pageSubtitle">Seluruh surat pengaduan yang telah disetujui dan dikirim oleh pengguna.</x-slot>

    @if ($messages->isEmpty())
        <x-empty-state
            title="Belum ada surat terkirim"
            message="Surat pengaduan yang sudah Anda setujui dan kirim akan tercatat di sini."
            actionLabel="Lihat Daftar Kasus"
            :actionHref="route('cases.index')"
        />
    @else
        <div class="space-y-4">
            @foreach ($messages as $msg)
                @php
                    $sentAt = $msg->sent_at?->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'));
                @endphp
                <article class="bg-card border border-line rounded-hakku p-5 shadow-soft hover:border-brass/50 transition-colors">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-deep text-brass3">
                                    {{ $msg->disputeCase?->case_number ?? '-' }}
                                </span>
                                <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-paper2 border border-line text-ink2 uppercase">
                                    {{ $msg->recipient_stage }}
                                </span>
                                <span class="font-mono text-[11px] text-ink3">v{{ $msg->version }}</span>
                            </div>
                            <h2 class="font-display text-lg font-semibold text-ink mt-1.5">{{ $msg->subject }}</h2>
                            <p class="text-xs text-ink2 mt-0.5">
                                Tujuan: <span class="font-medium text-ink">{{ $msg->recipient_name ?: '-' }}</span>
                            </p>
                        </div>
                        <div class="text-left sm:text-right shrink-0">
                            <p class="font-mono text-xs text-ink2">{{ $sentAt ? $sentAt->format('d M Y H:i').' WIB' : '-' }}</p>
                            @if ($msg->disputeCase)
                                <a href="{{ route('cases.show', $msg->disputeCase->case_number) }}" class="inline-block mt-1 text-xs font-semibold text-brass hover:underline">
                                    Buka kasus →
                                </a>
                            @endif
                        </div>
                    </div>
                    <p class="mt-3 pt-3 border-t border-line2 text-sm text-ink2 line-clamp-3">
                        {{ $msg->body }}
                    </p>
                </article>
            @endforeach
        </div>
    @endif
</x-app-layout>
