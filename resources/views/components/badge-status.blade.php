@props(['status'])

@php
    $meta = [
        'need_evidence' => ['label' => 'Bukti belum lengkap', 'cls' => 'bg-amber/10 text-amber border-amber/30'],
        'drafting' => ['label' => 'Sedang menyusun surat', 'cls' => 'bg-indigo/10 text-indigo border-indigo/30'],
        'approval' => ['label' => 'Perlu persetujuanmu', 'cls' => 'bg-brass3/45 text-brassInk border-brass/40'],
        'sent' => ['label' => 'Terkirim', 'cls' => 'bg-deep2/10 text-deep2 border-deep2/25'],
        'escalate_ready' => ['label' => 'Siap naik tingkat', 'cls' => 'bg-plum/10 text-plum border-plum/30'],
        'won' => ['label' => 'Selesai — dana kembali', 'cls' => 'bg-emerald/10 text-emerald border-emerald/30'],
        'lost' => ['label' => 'Ditutup — tidak berhasil', 'cls' => 'bg-red/10 text-red border-red/30'],
        'verified' => ['label' => 'Sudah dicek', 'cls' => 'bg-emerald/10 text-emerald border-emerald/30'],
        'draft' => ['label' => 'Surat sementara', 'cls' => 'bg-paper2 text-ink2 border-line'],
    ];
    $info = $meta[$status] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $status)), 'cls' => 'bg-paper2 text-ink2 border-line'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs font-semibold whitespace-nowrap '.$info['cls']]) }}>
    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
    {{ $info['label'] }}
</span>
