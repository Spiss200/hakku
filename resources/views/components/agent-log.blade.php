@props(['logs' => []])

@php
    $entries = is_array($logs) ? $logs : [];
@endphp

@if ($entries === [])
    <x-empty-state
        title="Belum ada log agen"
        message="Jalankan HakKuAgent untuk melihat urutan plan → tool → observe beserta durasi tiap langkah."
    />
@else
    <div class="bg-card border border-line rounded-hakku overflow-hidden shadow-soft">
        <div class="px-4 py-3 bg-card2 border-b border-line flex items-center justify-between gap-2">
            <h4 class="text-sm font-semibold text-ink">Jejak Eksekusi Agen</h4>
            <span class="font-mono text-xs text-ink3">{{ count($entries) }} langkah · format baku H4</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-paper2/60 text-ink3 uppercase tracking-wider font-mono text-[10px]">
                    <tr>
                        <th class="px-3 py-2.5">Step</th>
                        <th class="px-3 py-2.5">Tool</th>
                        <th class="px-3 py-2.5">Hasil Ringkas</th>
                        <th class="px-3 py-2.5">Provider</th>
                        <th class="px-3 py-2.5 text-right">Durasi</th>
                        <th class="px-3 py-2.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line2">
                    @foreach ($entries as $entry)
                        <tr class="hover:bg-card2">
                            <td class="px-3 py-2.5 font-mono text-ink3">{{ $entry['step'] ?? '-' }}</td>
                            <td class="px-3 py-2.5 font-mono font-semibold text-ink whitespace-nowrap">{{ $entry['tool'] ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-ink2 min-w-[200px]">
                                {{ $entry['hasil_ringkas'] ?? '-' }}
                                @if (!empty($entry['args_ringkas']))
                                    <span class="block font-mono text-[10px] text-ink3 mt-0.5">{{ $entry['args_ringkas'] }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 font-mono text-ink3 whitespace-nowrap">{{ $entry['provider'] ?? '-' }}</td>
                            <td class="px-3 py-2.5 font-mono text-ink2 text-right whitespace-nowrap">{{ (int) ($entry['ms'] ?? 0) }} ms</td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                @if (!empty($entry['ok']))
                                    <span class="px-2 py-0.5 rounded-full bg-emerald/10 text-emerald border border-emerald/25 font-semibold text-[10px]">OK</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-red/10 text-red border border-red/25 font-semibold text-[10px]">BLOK</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
