<x-app-layout>
    <x-slot name="title">Surat terkirim</x-slot>
    <x-slot name="pageTitle">Surat terkirim</x-slot>
    <x-slot name="pageSubtitle">Daftar surat yang tercatat keluar di mode simulasi beserta status balasannya.</x-slot>

    {{-- Banner SIMULASI --}}
    <div class="mb-5 p-4 rounded-hakku bg-amber/10 border border-amber/35 text-sm text-ink flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <p>
            <span class="font-mono text-[11px] font-bold uppercase px-2 py-0.5 rounded bg-amber text-white mr-1.5">SIMULASI</span>
            Semua pengiriman dan balasan di sini hanya <strong>simulasi percobaan</strong>, bukan surat sungguhan ke penjual, bank, OJK, BPSK, atau LAPS SJK.
        </p>
        <span class="font-mono text-xs text-ink3 shrink-0">{{ $totalCount }} surat</span>
    </div>

    {{-- Filter Kanal --}}
    <div class="flex flex-wrap items-center gap-2 mb-5" aria-label="Filter penerima">
        <x-chip-filter class="min-h-[44px] px-4" :href="route('inbox.index')" :active="$activeChannel === ''" :count="$totalCount">
            Semua
        </x-chip-filter>
        @foreach ($channels as $ch)
            <x-chip-filter
                class="min-h-[44px] px-4"
                :href="route('inbox.index', ['channel' => $ch])"
                :active="$activeChannel === $ch"
                :count="$channelCounts[$ch] ?? 0"
            >
                {{ \App\Models\OutboxMessage::channelLabel($ch) }}
            </x-chip-filter>
        @endforeach
    </div>

    @if ($messages->isEmpty())
        <x-empty-state
            title="Belum ada surat di tujuan ini"
            message="Surat yang sudah kamu setujui dan kirim akan muncul di sini."
            actionLabel="Buka Masalah saya"
            :actionHref="route('cases.index')"
        />
    @else
        <div class="space-y-4">
            @foreach ($messages as $msg)
                @php
                    $tz = (string) config('app.timezone', 'Asia/Jakarta');
                    $sentAt = $msg->sent_at?->copy()->setTimezone($tz);
                    $slaDue = $msg->sla_due_at?->copy()->setTimezone($tz);
                    $case = $msg->disputeCase;
                    $canSimulateReply = $case && in_array($case->status, ['sent', 'escalate_ready'], true) && $msg->reply_status === 'waiting';
                    $replyBadgeClass = match ($msg->reply_status) {
                        'refunded' => 'bg-emerald/10 text-emerald border-emerald/30',
                        'rejected' => 'bg-red/10 text-red border-red/30',
                        default => 'bg-brass3/40 text-brassInk border-brass/35',
                    };
                @endphp
                <article class="surface-l1 p-5 border-l-[3px] {{ ($slaDue && $slaDue->isPast() && $msg->reply_status === 'waiting') ? 'border-l-red' : 'border-l-brass/60' }} hover:border-brass/50 transition-colors duration-150 space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-deep text-brass3">
                                    {{ $case?->case_number ?? '-' }}
                                </span>
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-paper2 border border-line text-ink">
                                    {{ \App\Models\OutboxMessage::channelLabel($msg->channel) }}
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $replyBadgeClass }}">
                                    {{ \App\Models\OutboxMessage::replyLabel($msg->reply_status) }}
                                </span>
                            </div>

                            <h2 class="font-display text-lg font-semibold text-ink">{{ $msg->subject }}</h2>
                            <p class="text-xs text-ink2">
                                Tujuan: <span class="font-medium text-ink">{{ $msg->recipient_name ?: '-' }}</span>
                                · <span class="font-mono">versi {{ $msg->complaint_version }}</span>
                                @if ($msg->recovered_amount !== null)
                                    · Uang kembali: <span class="font-mono font-semibold tabular-nums text-emerald">Rp{{ number_format((int) $msg->recovered_amount, 0, ',', '.') }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="text-left lg:text-right shrink-0 space-y-0.5">
                            <p class="font-mono text-xs text-ink2">
                                Dikirim: {{ $sentAt ? $sentAt->translatedFormat('d M Y H:i').' WIB' : '-' }}
                            </p>
                            @php
                                $isInboxOverdue = $slaDue && $slaDue->isPast() && $msg->reply_status === 'waiting';
                            @endphp
                            <p class="font-mono tabular-nums text-xs {{ $isInboxOverdue ? 'text-red font-semibold' : 'text-ink3' }}">
                                @if ($slaDue)
                                    Balasan ditunggu sampai {{ $slaDue->translatedFormat('d M Y') }}{{ $isInboxOverdue ? ' (Sudah lewat)' : '' }}
                                @else
                                    Selesai
                                @endif
                            </p>
                            @if ($case)
                                <a href="{{ route('cases.show', $case->case_number) }}" class="inline-flex items-center min-h-[44px] text-xs font-semibold text-brass hover:underline">
                                    Buka laporan →
                                </a>
                            @endif
                        </div>
                    </div>

                    <p class="pt-3 border-t border-line2 text-sm text-ink2">
                        {{ $msg->body_summary }}
                    </p>

                    @if ($msg->reply_note)
                        <div class="p-3 rounded-xl bg-paper2/70 border border-line2 text-xs text-ink2">
                            <span class="font-semibold text-ink">Catatan balasan (simulasi):</span> {{ $msg->reply_note }}
                        </div>
                    @endif

                    @if ($canSimulateReply)
                        <div class="pt-3 border-t border-line2 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs text-ink3">Coba simulasikan balasan penerima:</span>
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                                    @csrf
                                    <input type="hidden" name="outcome" value="ok">
                                    <input type="hidden" name="redirect" value="inbox">
                                    <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald text-white text-xs font-semibold hover:opacity-90 transition-colors">
                                        Simulasikan: Dana kembali
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                                    @csrf
                                    <input type="hidden" name="outcome" value="no">
                                    <input type="hidden" name="redirect" value="inbox">
                                    <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl border border-red/35 bg-red/10 text-red text-xs font-semibold hover:bg-red/20 transition-colors">
                                        Simulasikan: Ditolak
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</x-app-layout>
