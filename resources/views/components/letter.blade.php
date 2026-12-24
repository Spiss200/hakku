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
@endphp

<article {{ $attributes->merge(['class' => 'bg-card border border-line rounded-hakku shadow-soft overflow-hidden']) }}>
    {{-- Kop Surat --}}
    <header class="px-5 py-4 bg-card2 border-b border-line flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="min-w-0">
            <p class="text-[11px] font-mono uppercase tracking-wider text-ink3">
                Draf Surat Pengaduan · Kanal {{ strtoupper((string) $recipientStage) }}
            </p>
            <h3 class="font-display text-base sm:text-lg font-semibold text-ink mt-0.5 break-words">
                {{ $subject }}
            </h3>
            <p class="text-xs text-ink2 mt-0.5">
                Kepada: <span class="font-medium text-ink">{{ $recipientName }}</span>
            </p>
        </div>
        <span class="font-mono text-xs px-2.5 py-1 rounded-full bg-paper2 border border-line text-ink2 self-start shrink-0">
            v{{ $version }}
        </span>
    </header>

    {{-- Isi Surat (escaped penuh, chip kutipan [R..] & [B..] tanpa HTML injection) --}}
    <div class="px-5 py-5 text-sm leading-relaxed text-ink space-y-3 font-sans">
        @foreach ($lines as $line)
            @if (trim($line) === '')
                <div class="h-1"></div>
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
    <footer class="px-5 py-3 bg-paper2/60 border-t border-line2 flex flex-wrap items-center gap-3 text-[11px] text-ink3">
        <span>Arahkan / fokus tombol untuk melihat sumber:</span>
        <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-indigo/10 text-indigo border border-indigo/30 font-mono">R1</span> Aturan korpus</span>
        <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-emerald/10 text-emerald border border-emerald/30 font-mono">B1</span> Bukti kasus</span>
        <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-red/10 text-red border border-red/35 font-mono">R99</span> Tidak valid</span>
    </footer>
</article>
