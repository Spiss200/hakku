@props([
    'name',
    'title' => 'Panel Detail',
    'subtitle' => null,
])

<div
    x-data="{ open: false }"
    x-on:open-drawer.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-drawer.window="if (!$event.detail || $event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
    role="dialog"
    aria-modal="true"
    aria-label="{{ $title }}"
>
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-deep/55 backdrop-blur-[1px]" @click="open = false"></div>

    <div class="fixed inset-y-0 right-0 flex max-w-full pl-8">
        <div
            x-show="open"
            x-transition:enter="transform transition ease-out duration-200"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-hakku-exit duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="w-screen max-w-2xl bg-card border-l border-line shadow-lift flex flex-col"
        >
            <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 bg-card2">
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-semibold text-ink truncate">{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="text-xs text-ink3 mt-0.5 truncate">{{ $subtitle }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    @click="open = false"
                    class="p-1.5 rounded-lg text-ink3 hover:text-ink hover:bg-paper2"
                    aria-label="Tutup panel"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-5">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
