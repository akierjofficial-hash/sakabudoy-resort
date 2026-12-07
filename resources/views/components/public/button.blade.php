@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$variant === 'text' ? 'text-link' : 'button button--'.$variant]) }}>
@else
    <button type="{{ $type }}" {{ $attributes->class(['button button--'.$variant]) }}>
@endif
    <span>{{ $slot }}</span>
    @if ($variant === 'primary')
        <span class="button-arrow"><x-public.icon name="arrow" /></span>
    @elseif ($variant === 'text')
        <x-public.icon name="arrow" />
    @endif
@if ($href)
    </a>
@else
    </button>
@endif
