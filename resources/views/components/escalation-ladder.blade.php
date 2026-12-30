@props([
    'ladder' => [],
    'currentStage' => 'merchant',
    'escalations' => collect(),
])

@php
    $steps = is_array($ladder) ? $ladder : [];
    $activeIndex = -1;
    foreach ($steps as $i => $step) {
        if (($step['channel'] ?? $step['stage'] ?? '') === $currentStage) {
            $activeIndex = $i;
            break;
        }
    }
    $escByStage = collect($escalations)->keyBy('stage');
    $tz = (string) config('app.timezone', 'Asia/Jakarta');
@endphp

<div {{ $attributes->merge(['class' => 'hakku-ladder-container bg-card border border-line rounded-hakku p-4 shadow-soft']) }} data-escalation-ladder="true">
    <h4 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-3">Jalur pengaduan &amp; batas waktu</h4>
    <ol class="hakku-ladder-list flex flex-col gap-2">
        @foreach ($steps as $i => $step)
            @php
                $channel = (string) ($step['channel'] ?? $step['stage'] ?? '-');
                $channelLabel = \App\Services\CaseStateMachine::stageLabel($channel);
                $slaDays = (int) ($step['sla_days'] ?? 7);
                $slaUnit = (string) ($step['sla_unit'] ?? 'calendar');
                $slaLabel = \App\Services\CaseStateMachine::formatSla($slaDays, $slaUnit);
                $slaRef = trim((string) ($step['sla_ref'] ?? ''));
                $slaNote = trim((string) ($step['sla_note'] ?? ''));
                $isActive = $i === $activeIndex;
                $isPassed = $activeIndex > -1 && $i < $activeIndex;
                $esc = $escByStage->get($channel);
            @endphp
            <li class="hakku-ladder-item flex flex-col items-stretch gap-2 min-w-0">
                <div
                    data-ladder-card="true"
                    class="w-full h-full min-w-0 p-3.5 rounded-xl border flex flex-col gap-2 overflow-hidden transition-colors {{ $isActive ? 'bg-deep text-paper border-deep3 shadow-soft' : ($isPassed ? 'bg-emerald/10 border-emerald/30 text-ink' : 'bg-card2 border-line text-ink2') }}"
                >
                    <div class="flex flex-col gap-1.5 min-w-0">
                        <span class="block w-full text-xs font-semibold leading-snug break-words {{ $isActive ? 'text-brass3' : ($isPassed ? 'text-emerald' : 'text-ink') }}">
                            {{ \App\Services\CaseStateMachine::stageHeading($channel, $i + 1) }}
                        </span>
                        <span class="inline-flex self-start max-w-full rounded-md border px-2 py-0.5 font-mono text-[11px] font-medium leading-snug tabular-nums break-words {{ $isActive ? 'bg-deep2 border-brass2/35 text-brass3' : ($isPassed ? 'bg-emerald/10 border-emerald/25 text-emerald' : 'bg-paper2 border-line text-ink2') }}">
                            {{ $slaLabel }}
                        </span>
                    </div>
                    <p class="text-[11px] leading-relaxed break-words {{ $isActive ? 'text-paper/85' : 'text-ink3' }}">
                        @if ($esc && $esc->status === 'sent' && $esc->sla_due_at)
                            Balasan ditunggu sampai {{ $esc->sla_due_at->copy()->setTimezone($tz)->translatedFormat('d M Y') }}
                        @elseif ($esc && $esc->status === 'ready')
                            Siap diajukan — menunggu persetujuanmu sebelum dikirim
                        @elseif ($esc && $esc->status === 'won')
                            Selesai — dana kembali
                        @elseif ($esc && $esc->status === 'rejected')
                            Ditolak — lanjut ke tahap berikutnya
                        @elseif ($esc && $esc->status === 'overdue')
                            Melewati batas waktu tunggu balasan
                        @elseif ($isActive)
                            Tahap yang sedang berjalan ({{ $channelLabel }})
                        @elseif ($isPassed)
                            Tahap sudah dilewati
                        @else
                            Jika belum selesai, lanjut ke {{ $channelLabel }}
                        @endif
                    </p>
                    @if ($slaRef !== '')
                        <p class="mt-auto pt-0.5 text-[10px] font-mono leading-snug break-words {{ $isActive ? 'text-brass3/90' : 'text-ink3' }}" @if($slaNote !== '') title="{{ $slaNote }}" @endif>
                            Dasar: {{ $slaRef }}
                        </p>
                    @endif
                </div>
                @if (!$loop->last)
                    <svg class="hakku-ladder-arrow-down self-center w-4 h-4 text-ink3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                    <svg class="hakku-ladder-arrow-right w-4 h-4 text-ink3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                @endif
            </li>
        @endforeach
    </ol>
</div>
