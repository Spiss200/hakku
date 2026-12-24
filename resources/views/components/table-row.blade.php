@props(['selected' => false])

<tr {{ $attributes->merge(['class' => 'border-b border-line2 transition-colors '.($selected ? 'bg-brass3/20' : 'hover:bg-card2')]) }}>
    {{ $slot }}
</tr>
