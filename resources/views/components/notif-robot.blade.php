{{-- H23.3 — Robot stempel kosong: SVG line-art tinta #0C2129 + aksen kuningan, <= 96px, tanpa emoji/raster --}}
<div class="px-5 py-7 flex flex-col items-center justify-center text-center gap-3" data-notif-empty="true">
    <svg
        class="w-20 h-20 text-deep"
        viewBox="0 0 88 88"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        role="img"
        aria-label="Robot stempel tersenyum"
    >
        {{-- Antena segel kuningan --}}
        <line x1="44" y1="15" x2="44" y2="23" stroke="#0C2129" stroke-width="2" stroke-linecap="round"/>
        <circle cx="44" cy="11.5" r="3.5" fill="#D9B45B" stroke="#0C2129" stroke-width="1.6"/>

        {{-- Lengan kiri (diam memegang stempel) --}}
        <path d="M22 50L15 55V62" stroke="#0C2129" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <rect x="11" y="61" width="8" height="4" rx="1.5" fill="#C79A3B" stroke="#0C2129" stroke-width="1.4"/>

        {{-- Lengan kanan (melambai sekali saat panel dibuka) --}}
        <g :class="notifOpen ? 'hakku-robot-wave' : ''" style="transform-origin: 66px 50px;">
            <path d="M66 50L74 42L77 35" stroke="#0C2129" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="77" cy="33" r="2.6" stroke="#C79A3B" stroke-width="1.6" fill="#F6F1E6"/>
        </g>

        {{-- Kepala robot garis tinta --}}
        <rect x="22" y="23" width="44" height="32" rx="9" fill="#F6F1E6" stroke="#0C2129" stroke-width="2"/>
        <rect x="26" y="27" width="36" height="24" rx="6" stroke="#C79A3B" stroke-width="1.2" opacity="0.65"/>

        {{-- Mata berkedip (~4s opacity) --}}
        <g class="hakku-robot-blink">
            <circle cx="35.5" cy="36.5" r="2.3" fill="#0C2129"/>
            <circle cx="52.5" cy="36.5" r="2.3" fill="#0C2129"/>
        </g>

        {{-- Senyum stroke-dashoffset sekali saat dibuka --}}
        <path
            :class="notifOpen ? 'hakku-robot-smile' : ''"
            d="M35 44.5C38 47.8 50 47.8 53 44.5"
            stroke="#0C2129"
            stroke-width="2"
            stroke-linecap="round"
            stroke-dasharray="24"
            stroke-dashoffset="0"
        />

        {{-- Badan stempel (stamp base) --}}
        <rect x="30" y="55" width="28" height="14" rx="4" fill="#F6F1E6" stroke="#0C2129" stroke-width="2"/>
        <line x1="37" y1="62" x2="51" y2="62" stroke="#C79A3B" stroke-width="2" stroke-linecap="round"/>
        <rect x="26" y="69" width="36" height="6" rx="2.5" fill="#D9B45B" fill-opacity="0.28" stroke="#0C2129" stroke-width="2"/>
    </svg>

    <p class="text-xs leading-relaxed text-ink2 max-w-[240px]">
        Semua tenang. Tidak ada yang menunggu keputusanmu.
    </p>
</div>
