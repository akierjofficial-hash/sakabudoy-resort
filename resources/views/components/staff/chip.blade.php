@props(['status'])

<span {{ $attributes->class(['staff-status', 'staff-status--'.$status]) }}>{{ $slot }}</span>
