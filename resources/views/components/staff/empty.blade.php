@props(['title', 'icon' => 'bookings', 'compact' => false])

<div {{ $attributes->class(['staff-empty', 'staff-empty--compact' => $compact]) }}>
    <span class="staff-empty-icon"><x-staff.icon :name="$icon" /></span>
    <h3>{{ $title }}</h3>
    <div class="staff-empty-copy">{{ $slot }}</div>
    @isset($actions)<div class="staff-empty-actions">{{ $actions }}</div>@endisset
</div>
