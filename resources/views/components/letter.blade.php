@props([
    'subject' => '',
    'body' => '',
    'recipientName' => '-',
    'recipientStage' => 'merchant',
    'version' => 1,
    'rulesMap' => [],
    'evidenceMap' => [],
])

@php
    $lines = preg_split("/\r\n|\n|\r/", (string) $body) ?: [];
    $stageHuman = \App\Services\CaseStateMachine::stageLabel((string) $recipientStage);
@endphp

<div class="dossier-stack my-1 sm:mr-1.5">
    <article {{ $attributes->merge(['class' => 'dossier-paper overflow-hidden']) }}>
        {{-- Kop Surat Resmi Berkas Perkara --}}
        <header class="px-5 sm:px-8 pt-6 pb-5 bg-gradient-to-b from-card2 to-card space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0 space-y-1">
                    <p class="text-label uppercase text-brass">
                        Surat pengaduan · Tujuan: {{ $stageHuman }}
                    </p>
                    <h3 class="font-display text-lg sm:text-[22px] font-semibold text-ink leading-snug break-words">
                        {{ $subject }}
                    </h3>
                </div>
                <span class="font-mono tabular-nums text-[11px] font-semibold px-2.5 py-1 rounded-pill bg-paper2 border border-line text-ink2 self-start shrink-0">
                    versi {{ $version }}
                </span>
            </div>

            <div class="hairline-brass-double" aria-hidden="true"></div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-xs">
                <div class="flex items-baseline gap-2 min-w-0">
                    <dt class="font-mono uppercase text-[10px] tracking-wider text-ink3 shrink-0">Kepada</dt>
                    <dd class="font-semibold text-ink truncate">{{ $recipientName }}</dd>
                </div>
                <div class="flex items-baseline gap-2 min-w-0 sm:justify-end">
                    <dt class="font-mono uppercase text-[10px] tracking-wider text-ink3 shrink-0">Saluran</dt>
                    <dd class="font-medium text-ink2">{{ $stageHuman }}</dd>
                </div>
            </dl>
        </header>

        {{-- Isi Surat (escaped penuh, chip kutipan [R..] & [B..] tanpa HTML injection) --}}
        <div class="px-5 sm:px-8 py-6 sm:py-7 text-[13.5px] sm:text-sm leading-[1.8] text-ink space-y-3.5 font-mono tabular-nums border-t border-hairline" data-letter-body="true">
            @foreach ($lines as $line)
                @if (trim($line) === '')
                    <div class="h-1.5"></div>
                @else
                    @php
                        $tokens = preg_split('/(\[(?:R|B)\d+\])/i', $line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
                    @endphp
                    <p class="break-words">
                        @foreach ($tokens as $token)
                            @if (preg_match('/^\[(R\d+)\]$/i', $token, $rm))
                                @php $code = strtoupper($rm[1]); @endphp
                                <x-citation-chip :code="$code" type="rule" :source="$rulesMap[$code] ?? null" />
                            @elseif (preg_match('/^\[(B\d+)\]$/i', $token, $bm))
                                @php $code = strtoupper($bm[1]); @endphp
                                <x-citation-chip :code="$code" type="evidence" :source="$evidenceMap[$code] ?? null" />
                            @else
                                {{ $token }}
                            @endif
                        @endforeach
                    </p>
                @endif
            @endforeach
        </div>

        {{-- Legenda chip --}}
        <footer class="px-5 sm:px-8 py-3.5 bg-paper2/55 border-t border-line2 flex flex-wrap items-center justify-between gap-2 text-xs text-ink2">
            <span class="font-medium">R = dasar hukum, B = bukti kamu.</span>
            <span class="text-ink3">Arahkan atau tekan label berwarna untuk melihat sumbernya.</span>
        </footer>
    </article>
</div>
