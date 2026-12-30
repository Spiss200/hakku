@props([
    'variant' => 'app',
])

{{-- Lapisan latar belakang artistik global: guilloche rosette + sapuan warna kertas halus (0 CDN, pointer-events-none) --}}
<div class="fixed inset-0 pointer-events-none overflow-hidden z-0" aria-hidden="true">
    {{-- Sapuan warna watercolor kertas (kuningan, verdigris, terracotta) --}}
    @if ($variant === 'landing')
        <div class="hakku-orb hakku-orb-brass absolute -top-28 -left-24 w-[34rem] h-[34rem] rounded-pill"></div>
        <div class="hakku-orb hakku-orb-verdigris absolute top-16 -right-32 w-[30rem] h-[30rem] rounded-pill"></div>
        <div class="hakku-orb hakku-orb-terracotta absolute bottom-0 left-1/3 w-[26rem] h-[26rem] rounded-pill"></div>
    @else
        <div class="hakku-orb hakku-orb-brass absolute -top-36 right-[-10rem] w-[30rem] h-[30rem] rounded-pill opacity-70"></div>
        <div class="hakku-orb hakku-orb-verdigris absolute bottom-[-10rem] left-[12%] w-[28rem] h-[28rem] rounded-pill opacity-60"></div>
    @endif

    {{-- Rosette guilloche SVG raksasa (halus di pojok pada mobile agar teks tetap super bersih!) --}}
    <svg
        viewBox="0 0 400 400"
        class="hakku-guilloche-spin absolute {{ $variant === 'landing' ? '-right-32 -top-10 md:top-28 md:-right-24 w-[20rem] h-[20rem] md:w-[34rem] md:h-[34rem] opacity-[0.07] md:opacity-[0.26]' : '-right-28 -bottom-24 md:-right-32 md:-bottom-32 w-[18rem] h-[18rem] md:w-[28rem] md:h-[28rem] opacity-[0.06] md:opacity-[0.18]' }}"
        fill="none"
        stroke="#152830"
        stroke-width="0.65"
    >
        <circle cx="200" cy="200" r="185" stroke-dasharray="3 5" />
        <circle cx="200" cy="200" r="165" />
        <circle cx="200" cy="200" r="142" stroke="#A97E22" stroke-dasharray="8 4" />
        <circle cx="200" cy="200" r="118" />
        <circle cx="200" cy="200" r="92" stroke="#2D6E64" stroke-dasharray="2 4" />
        <ellipse cx="200" cy="200" rx="170" ry="68" transform="rotate(0 200 200)" />
        <ellipse cx="200" cy="200" rx="170" ry="68" transform="rotate(30 200 200)" stroke="#A97E22" />
        <ellipse cx="200" cy="200" rx="170" ry="68" transform="rotate(60 200 200)" />
        <ellipse cx="200" cy="200" rx="170" ry="68" transform="rotate(90 200 200)" stroke="#2D6E64" />
        <ellipse cx="200" cy="200" rx="170" ry="68" transform="rotate(120 200 200)" />
        <ellipse cx="200" cy="200" rx="170" ry="68" transform="rotate(150 200 200)" stroke="#A97E22" />
        <line x1="200" y1="8" x2="200" y2="392" stroke-opacity="0.35" />
        <line x1="8" y1="200" x2="392" y2="200" stroke-opacity="0.35" />
    </svg>

    {{-- Topographic contour arcs di sudut kiri bawah --}}
    <svg
        viewBox="0 0 360 260"
        class="hidden md:block absolute -left-16 bottom-0 w-[24rem] h-auto opacity-[0.16]"
        fill="none"
        stroke="#2D6E64"
        stroke-width="0.9"
    >
        <path d="M-20 240 C 60 180, 120 210, 180 140 S 290 90, 380 40" />
        <path d="M-20 210 C 70 150, 130 180, 195 110 S 300 60, 380 12" stroke="#A97E22" />
        <path d="M-20 180 C 80 120, 145 150, 210 82 S 310 35, 380 -10" />
        <path d="M-20 270 C 50 210, 110 240, 165 170 S 280 120, 380 72" stroke="#152830" />
    </svg>
</div>
