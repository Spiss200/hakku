@props([
    'id',
    'name',
    'autocomplete' => 'current-password',
    'required' => true,
    'model' => null,
])

<div x-data="{ shown: false }" class="relative mt-1.5">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        :type="shown ? 'text' : 'password'"
        type="password"
        autocomplete="{{ $autocomplete }}"
        @if($required) required @endif
        @if($model) x-model="{{ $model }}" @endif
        {{ $attributes->merge([
            'class' => 'block w-full min-h-[46px] pr-12 rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass',
        ]) }}
    >
    <button
        type="button"
        @click="shown = !shown"
        :aria-pressed="shown.toString()"
        :aria-label="shown ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
        aria-label="Lihat kata sandi"
        data-password-toggle="true"
        class="absolute inset-y-0 right-0 min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-r-ctrl text-ink3 hover:text-ink focus-visible:outline-brass transition-colors duration-120"
    >
        <svg x-show="!shown" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
        </svg>
        <svg x-show="shown" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M17.94 17.94A10.94 10.94 0 0112 19c-6.5 0-10-7-10-7a18.5 18.5 0 015.06-5.94M9.9 4.24A10.5 10.5 0 0112 4c6.5 0 10 7 10 7a18.5 18.5 0 01-2.16 3.19M1 1l22 22"/><path d="M9.5 9.5a3 3 0 004 4"/>
        </svg>
    </button>
</div>
