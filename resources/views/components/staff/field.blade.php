@props(['forId', 'label', 'icon' => null])

<div {{ $attributes->class('staff-field') }}>
    <label for="{{ $forId }}">{{ $label }}</label>
    <div @class(['staff-control', 'staff-control--'.$icon => $icon])>
        @if ($icon)<x-staff.icon :name="$icon" />@endif
        {{ $slot }}
    </div>
</div>
