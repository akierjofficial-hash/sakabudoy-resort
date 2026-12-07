@props(['as' => 'h2', 'id' => null, 'title', 'accent' => null, 'intro' => null, 'eyebrow' => null])

<div {{ $attributes->class(['section-heading']) }}>
    @if ($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
    @endif
    <{{ $as }} @if ($id) id="{{ $id }}" @endif>{{ $title }} @if ($accent)<em>{{ $accent }}</em>@endif</{{ $as }}>
    @if ($intro)
        <p>{{ $intro }}</p>
    @endif
</div>
