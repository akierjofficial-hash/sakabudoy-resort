@extends('layouts.resort')

@section('title', trim($__env->yieldContent('heading')).' | '.config('resort.name'))

@section('content')
    <x-public.page-banner heading-id="booking-heading" :title="trim($__env->yieldContent('heading'))" :intro="trim($__env->yieldContent('intro'))" />
    <section class="booking-page light" data-header-theme="light" aria-labelledby="booking-heading">
        <div class="shell">
            <div class="booking-layout">
                <x-public.booking-feedback />
                @yield('booking-content')
            </div>
        </div>
    </section>
@endsection
