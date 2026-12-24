@props([
    'evidence',
    'label' => null,
    'caseNumber' => null,
])

@php
    $kindLabels = [
        'receipt' => 'Struk / Nota',
        'chat' => 'Riwayat Chat',
        'photo' => 'Foto Bukti',
        'bank_statement' => 'Mutasi Bank',
        'invoice' => 'Invoice',
        'note' => 'Catatan',
    ];
    $kindLabel = $kindLabels[$evidence->kind] ?? ucfirst((string) $evidence->kind);
@endphp

<div {{ $attributes->merge(['class' => 'bg-card border border-line rounded-hakku p-4 shadow-soft space-y-2.5']) }}>
    <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            @if ($label)
                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded-md bg-emerald/10 text-emerald border border-emerald/30 shrink-0">
                    {{ $label }}
                </span>
            @endif
            <div class="min-w-0">
                <h4 class="text-sm font-semibold text-ink truncate">{{ $evidence->title }}</h4>
                <p class="text-[11px] text-ink3">{{ $kindLabel }}</p>
            </div>
        </div>
        @if ($evidence->file_path && $caseNumber)
            <a
                href="{{ route('evidence.download', [$caseNumber, $evidence]) }}"
                class="inline-flex items-center min-h-[44px] text-xs font-medium px-3 py-2 rounded-lg border border-line bg-card2 text-ink hover:bg-paper2 whitespace-nowrap shrink-0"
            >
                Unduh berkas
            </a>
        @endif
    </div>

    @if ($evidence->masked_text || $evidence->raw_text)
        <div class="p-3 rounded-xl bg-paper2/60 border border-line2 font-mono text-xs text-ink2 break-words whitespace-pre-line">
            {{ $evidence->masked_text ?: $evidence->raw_text }}
        </div>
    @endif

    @if ($evidence->original_filename)
        <p class="text-[11px] text-ink3 font-mono truncate">
            Lampiran privat: {{ $evidence->original_filename }}
        </p>
    @endif
</div>
