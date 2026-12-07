<header class="staff-heading">
    <div class="staff-heading-copy">
        <h1>{{ $title }}</h1>
        <p class="staff-subtitle">{{ $subtitle }}</p>
    </div>
    @if (trim((string) $actions) !== '')
        <div class="booking-toolbar staff-page-actions">{{ $actions }}</div>
    @endif
</header>
