@props(['title', 'intro' => null, 'headingId' => 'page-heading'])

<section class="page-hero dark" data-header-theme="dark" aria-labelledby="{{ $headingId }}">
    <div class="shell">
        <nav class="page-breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page">{{ $title }}</li>
            </ol>
        </nav>
        <x-public.heading as="h1" :id="$headingId" :title="$title" :intro="$intro" />
    </div>
</section>
