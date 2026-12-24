<x-app-layout>
    <x-slot name="title">Inbox Terkirim</x-slot>
    <x-slot name="pageTitle">Inbox Surat Terkirim — Sandbox Penerima</x-slot>
    <x-slot name="pageSubtitle">Simulasi surat keluar per kanal dan tanggapan penerima — bukan pengiriman nyata.</x-slot>

    {{-- Banner SIMULASI --}}
    <div class="mb-5 p-4 rounded-hakku bg-amber/10 border border-amber/35 text-sm text-ink flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <p>
            <span class="font-mono text-[11px] font-bold uppercase px-2 py-0.5 rounded bg-amber text-white mr-1.5">SIMULASI</span>
            Seluruh pengiriman dan balasan di halaman ini adalah <strong>sandbox demo lokal</strong>, bukan surat atau balasan nyata dari merchant, bank, OJK, BPSK, atau LAPS SJK.
        </p>
        <span class="font-mono text-xs text-ink3 shrink-0">{{ $totalCount }} surat tercatat</span>
    </div>

    {{-- Filter Kanal --}}
    <div class="flex flex-wrap items-center gap-2 mb-5" aria-label="Filter kanal sandbox">
        <x-chip-filter :href="route('inbox.index')" :active="$activeChannel === ''" :count="$totalCount">
            Semua Kanal
        </x-chip-filter>
        @foreach ($channels as $ch)
            <x-chip-filter
                :href="route('inbox.index', ['channel' => $ch])"
                :active="$activeChannel === $ch"
                :count="$channelCounts[$ch] ?? 0"
            >
                {{ strtoupper($ch) }}
            </x-chip-filter>
        @endforeach
    </div>

    @if ($messages->isEmpty())
        <x-empty-state
            title="Belum ada surat di kanal ini"
            message="Surat pengaduan yang sudah disetujui manusia dan dikirim akan tercatat di outbox sandbox per kanal tujuan."
            actionLabel="Lihat Daftar Kasus"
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
                <article class="bg-card border border-line rounded-hakku p-5 shadow-soft hover:border-brass/50 transition-colors space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-deep text-brass3">
                                    {{ $case?->case_number ?? '-' }}
                                </span>
                                <span class="font-mono text-[11px] font-semibold px-2 py-0.5 rounded bg-paper2 border border-line text-ink uppercase">
                                    Kanal: {{ $msg->channel }}
                                </span>
                                <span class="font-mono text-[11px] text-ink3">v{{ $msg->complaint_version }}</span>
                                <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber/15 text-amber border border-amber/30">
                                    SIMULASI
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $replyBadgeClass }}">
                                    {{ \App\Models\OutboxMessage::replyLabel($msg->reply_status) }}
                                </span>
                            </div>

                            <h2 class="font-display text-lg font-semibold text-ink">{{ $msg->subject }}</h2>
                            <p class="text-xs text-ink2">
                                Tujuan: <span class="font-medium text-ink">{{ $msg->recipient_name ?: '-' }}</span>
                                @if ($msg->recovered_amount !== null)
                                    · Dana pulih: <span class="font-mono font-semibold text-emerald">Rp{{ number_format((int) $msg->recovered_amount, 0, ',', '.') }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="text-left lg:text-right shrink-0 space-y-0.5">
                            <p class="font-mono text-xs text-ink2">
                                Kirim: {{ $sentAt ? $sentAt->format('d M Y H:i').' WIB' : '-' }}
                            </p>
                            <p class="font-mono text-xs {{ $slaDue && $slaDue->isPast() && $msg->reply_status === 'waiting' ? 'text-red font-semibold' : 'text-ink3' }}">
                                SLA: {{ $slaDue ? $slaDue->format('d M Y').' WIB' : 'Selesai' }}
                                @if ($slaDue && $slaDue->isPast() && $msg->reply_status === 'waiting')
                                    (Lewat SLA)
                                @endif
                            </p>
                            @if ($case)
                                <a href="{{ route('cases.show', $case->case_number) }}" class="inline-block pt-1 text-xs font-semibold text-brass hover:underline">
                                    Buka kasus →
                                </a>
                            @endif
                        </div>
                    </div>

                    <p class="pt-3 border-t border-line2 text-sm text-ink2">
                        {{ $msg->body_summary }}
                    </p>

                    @if ($msg->reply_note)
                        <div class="p-3 rounded-xl bg-paper2/70 border border-line2 text-xs text-ink2">
                            <span class="font-semibold text-ink">Catatan Balasan (Simulasi):</span> {{ $msg->reply_note }}
                        </div>
                    @endif

                    @if ($canSimulateReply)
                        <div class="pt-3 border-t border-line2 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs text-ink3">Simulasikan tanggapan penerima untuk keperluan demo:</span>
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                                    @csrf
                                    <input type="hidden" name="outcome" value="ok">
                                    <input type="hidden" name="redirect" value="inbox">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald text-white text-xs font-semibold hover:opacity-90 transition-colors">
                                        Simulasikan balasan: Dana kembali
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                                    @csrf
                                    <input type="hidden" name="outcome" value="no">
                                    <input type="hidden" name="redirect" value="inbox">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-xl border border-red/35 bg-red/10 text-red text-xs font-semibold hover:bg-red/20 transition-colors">
                                        Simulasikan balasan: Ditolak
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
