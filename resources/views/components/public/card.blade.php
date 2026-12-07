@props(['as' => 'div', 'photo' => false, 'icon' => null])

<{{ $as }} {{ $attributes->class(['card', 'card--photo' => $photo]) }}>
    @if ($icon)
        <span class="card-icon"><x-public.icon :name="$icon" /></span>
    @endif
    {{ $slot }}
</{{ $as }}>
