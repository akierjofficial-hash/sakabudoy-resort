@props(['href' => null, 'variant' => 'primary', 'icon' => null, 'type' => 'button'])

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class(['staff-button', 'staff-button--'.$variant]) }}>
        @if ($icon)<x-staff.icon :name="$icon" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['staff-button', 'staff-button--'.$variant]) }}>
        @if ($icon)<x-staff.icon :name="$icon" />@endif
        {{ $slot }}
    </button>
@endif
