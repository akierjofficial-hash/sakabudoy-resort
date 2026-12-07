@props(['caption'])

<table {{ $attributes->class('staff-table') }} role="table">
    <caption class="staff-sr-only">{{ $caption }}</caption>
    <thead role="rowgroup"><tr role="row">{{ $head }}</tr></thead>
    <tbody role="rowgroup">{{ $slot }}</tbody>
</table>
