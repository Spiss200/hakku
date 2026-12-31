<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Surat {{ $case->case_number }} versi {{ $complaint->version }} — HAKKU</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 2cm;
        }
        @media print {
            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 11.5pt !important;
                line-height: 1.55 !important;
            }
            .no-print {
                display: none !important;
            }
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: none !important;
                background: #ffffff !important;
            }
            * {
                animation: none !important;
                transition: none !important;
            }
            a {
                color: #000000 !important;
                text-decoration: none !important;
            }
        }
    </style>
</head>
<body class="bg-paper text-ink antialiased min-h-screen py-6 px-4 sm:px-6 print:p-0 print:bg-white">
    @php
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $printedDate = now($tz)->translatedFormat('d F Y');
        $recipientStageLabel = \App\Services\CaseStateMachine::stageLabel((string) ($complaint->recipient_stage ?: $case->current_stage));
        $txDate = $case->transaction_date?->copy()->setTimezone($tz)->translatedFormat('d F Y')
            ?? ($case->facts['transaction_date'] ?? null);
        $cmpDate = $case->complaint_date?->copy()->setTimezone($tz)->translatedFormat('d F Y');
    @endphp

    {{-- Toolbar atas (disembunyikan saat @media print) --}}
    <div class="no-print max-w-[21cm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
        <a
            href="{{ route('cases.show', $case->case_number) }}"
            class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl border border-line bg-card text-sm font-medium text-ink hover:bg-paper2 transition-colors"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Kembali ke detail kasus
        </a>

        <button
            type="button"
            onclick="window.print()"
            class="inline-flex items-center gap-2 min-h-[44px] px-5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak / unduh surat
        </button>
    </div>

    {{-- Lembar Surat Resmi A4 (TANPA cap/stempel/klaim pengesahan lembaga) --}}
    <main class="print-sheet max-w-[21cm] mx-auto bg-white border border-line shadow-soft p-8 sm:p-12 text-black font-sans text-[11.5pt] leading-[1.6] space-y-6">
        {{-- Kop Surat --}}
        <header class="border-b-2 border-black pb-4 flex items-start justify-between gap-4">
            <div class="flex items-start gap-3 min-w-0">
                <img
                    src="/images/brand/hakku-mark.png"
                    alt="Logo HakKu"
                    width="44"
                    height="44"
                    class="w-11 h-11 object-contain shrink-0 print:grayscale print:contrast-125"
                >
                <div class="space-y-0.5 min-w-0">
                    <p class="font-display text-xl font-bold tracking-tight text-black">HAKKU — Draf Surat Pengaduan Konsumen</p>
                    <p class="text-[9.5pt] text-black/80">Prototipe aplikasi pendamping hak konsumen · bukan nasihat hukum</p>
                </div>
            </div>
            <div class="text-right font-mono text-[9.5pt] shrink-0">
                <p class="font-semibold">{{ $case->case_number }}</p>
                <p>Versi {{ $complaint->version }}</p>
            </div>
        </header>

        {{-- Meta Surat --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-[10.5pt]">
            <dl class="space-y-1">
                <div class="flex gap-2">
                    <dt class="w-36 text-black/75 shrink-0">Tanggal surat</dt>
                    <dd class="font-mono">: {{ $printedDate }} (WIB)</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-36 text-black/75 shrink-0">Nomor laporan</dt>
                    <dd class="font-mono font-semibold">: {{ $case->case_number }}</dd>
                </div>
                @if ($txDate)
                    <div class="flex gap-2">
                        <dt class="w-36 text-black/75 shrink-0">Tanggal transaksi</dt>
                        <dd class="font-mono">: {{ $txDate }}</dd>
                    </div>
                @endif
                @if ($cmpDate)
                    <div class="flex gap-2">
                        <dt class="w-36 text-black/75 shrink-0">Tanggal pengaduan</dt>
                        <dd class="font-mono">: {{ $cmpDate }}</dd>
                    </div>
                @endif
            </dl>
            <dl class="space-y-1">
                <div class="flex gap-2">
                    <dt class="w-36 text-black/75 shrink-0">Pihak dituju</dt>
                    <dd class="font-semibold">: {{ $complaint->recipient_name ?: ($case->merchant_name ?: '-') }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-36 text-black/75 shrink-0">Saluran</dt>
                    <dd>: {{ $recipientStageLabel }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-36 text-black/75 shrink-0">Nominal tuntutan</dt>
                    <dd class="font-mono font-semibold">: Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </section>

        {{-- Perihal --}}
        <section class="pt-1">
            <p class="font-semibold">Perihal: {{ $complaint->subject }}</p>
        </section>

        {{-- Badan Surat --}}
        <section class="font-mono text-[10.5pt] leading-[1.7] whitespace-pre-line border-t border-b border-black/25 py-5">
            {{ $complaint->body }}
        </section>

        {{-- Daftar Rujukan Pasal (URL dicetak sebagai teks biasa, BUKAN tautan aktif) --}}
        <section class="space-y-2">
            <h2 class="text-[11pt] font-bold uppercase tracking-wide border-b border-black/30 pb-1">Daftar Rujukan Peraturan</h2>
            @if (count($citedRules) === 0)
                <p class="text-[10pt] text-black/80">Tidak ada rujukan pasal tercatat pada versi surat ini.</p>
            @else
                <ol class="list-decimal list-inside space-y-2.5 text-[10pt]">
                    @foreach ($citedRules as $rule)
                        <li class="leading-snug">
                            <span class="font-mono font-semibold">[{{ $rule['id'] }}]</span>
                            <span class="font-semibold">{{ $rule['regulation'] ?? '' }} — {{ $rule['article'] ?? ($rule['ref'] ?? '') }}</span>
                            <span class="text-black/75">({{ ($rule['is_verbatim'] ?? false) ? 'Kutipan resmi' : 'Ringkasan internal' }})</span>
                            <div class="pl-5 mt-0.5 text-[9.5pt] text-black/85">
                                {{ $rule['text'] ?? '' }}
                            </div>
                            @if (!empty($rule['source_primary']['url']))
                                <div class="pl-5 mt-0.5 font-mono text-[8.5pt] text-black/75 break-all">
                                    Sumber utama ({{ $rule['source_primary']['institution'] ?? 'Resmi' }}): {{ $rule['source_primary']['url'] }}
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- Daftar Bukti Pendukung --}}
        <section class="space-y-2">
            <h2 class="text-[11pt] font-bold uppercase tracking-wide border-b border-black/30 pb-1">Daftar Bukti Pendukung</h2>
            @if ($evidences->isEmpty())
                <p class="text-[10pt] text-black/80">Belum ada bukti yang dilampirkan.</p>
            @else
                <ol class="space-y-1 text-[10pt]">
                    @foreach ($evidences->values() as $idx => $ev)
                        <li>
                            <span class="font-mono font-semibold">[B{{ $idx + 1 }}]</span>
                            <span class="font-medium">{{ $ev->title }}</span>
                            <span class="text-black/75">({{ $ev->kind }})</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- Ruang Tinjauan KOSONG (wajib kosong, tanpa cap/stempel/klaim pengesahan) --}}
        <section class="pt-2 space-y-3 break-inside-avoid">
            <div class="border border-black p-4 space-y-3">
                <h2 class="text-[10.5pt] font-bold uppercase tracking-wide">Ruang Tinjauan (Diisi Manual)</h2>
                <p class="text-[10pt] italic">Draf ini belum ditinjau oleh penasihat hukum berlisensi.</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-4 text-[10pt]">
                    <div>
                        <p class="text-black/80 mb-8">Nama</p>
                        <div class="border-b border-black h-4"></div>
                    </div>
                    <div>
                        <p class="text-black/80 mb-8">Tanda tangan</p>
                        <div class="border-b border-black h-4"></div>
                    </div>
                    <div>
                        <p class="text-black/80 mb-8">Tanggal</p>
                        <div class="border-b border-black h-4"></div>
                    </div>
                </div>
            </div>

            <p class="text-[8.5pt] text-black/75 leading-relaxed">
                Catatan prototipe: dokumen ini dibuat otomatis menggunakan data contoh (dummy) sebagai bagian dari prototipe lomba HAKKU. Dokumen ini tidak memiliki kekuatan hukum mengikat sampai diperiksa, dilengkapi, dan dikirim sendiri oleh pengguna.
            </p>
        </section>
    </main>
</body>
</html>
