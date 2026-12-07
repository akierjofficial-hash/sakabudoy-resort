@props(['as' => 'tr'])

<{{ $as }} {{ $attributes->class('staff-row') }} @if ($as === 'tr') role="row" @endif>
    {{ $slot }}
</{{ $as }}>
