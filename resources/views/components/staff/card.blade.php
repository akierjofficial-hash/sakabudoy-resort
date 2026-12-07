@props(['as' => 'section', 'href' => null])

<{{ $as }} @if ($href !== null) href="{{ $href }}" @endif {{ $attributes->class('staff-card') }}>
    {{ $slot }}
</{{ $as }}>
