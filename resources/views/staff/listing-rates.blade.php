@extends('layouts.staff')

@section('heading', 'Listings & Rates')
@section('subtitle', 'Manage listings, regular rates, and promotions.')
@section('page-actions')
    <x-staff.button variant="ghost" :href="route('staff.listing-rates.index', $archived ? [] : ['archived' => 1])">
        {{ $archived ? 'Current listings' : 'Archived listings' }}
    </x-staff.button>
    <x-staff.button icon="plus" :href="route('staff.listing-rates.create')">Add listing</x-staff.button>
@endsection

@section('booking-content')
    @php($today = now(\App\Support\BookingWindow::TIMEZONE)->toDateString())
    @forelse ($groups as $group => $items)
        <h2 class="page-subheading">{{ \App\Models\ListingRate::CATEGORIES[$group] }}</h2>
        <div class="listing-grid">
            @foreach ($items as $rate)
                @php($useOld = old('listing_key') === $rate->key)
                <x-staff.card as="article" class="listing-card">
                    <header class="listing-card-header">
                        <div>
                            <h3>{{ $rate->name }}</h3>
                            <x-staff.chip :status="$rate->status === 'published' ? 'active' : $rate->status">
                                {{ \App\Models\ListingRate::STATUSES[$rate->status] }}
                            </x-staff.chip>
                        </div>
                        <x-staff.button variant="ghost" icon="edit" :href="route('staff.listing-rates.edit', $rate)">Edit listing</x-staff.button>
                    </header>
                    @if ($rate->price_on_request)
                        <p><strong>Price on request via Messenger</strong></p>
                    @else
                    <div class="listing-pricing">
                        <div>
                            <h4>Regular rate</h4>
                            @if ($rate->regular_rate !== null)
                                <p><strong>₱{{ number_format((float) $rate->regular_rate, 2) }}</strong> {{ $rate->rate_unit }}</p>
                                @if (!$rate->published)<p>Price hidden from guests</p>@endif
                            @else
                                <p>Contact us for the rate</p>
                            @endif
                        </div>
                        <div>
                            <h4>Promotion</h4>
                            @if ($rate->promo_rate !== null)
                                @php($promoStatus = $today < $rate->promo_starts_on ? 'Scheduled' : ($today > $rate->promo_ends_on ? 'Ended' : 'In date range'))
                                <p><strong>₱{{ number_format((float) $rate->promo_rate, 2) }}</strong> · {{ $promoStatus }}</p>
                                <p>{{ \Illuminate\Support\Carbon::parse($rate->promo_starts_on)->format('M j, Y') }} to {{ \Illuminate\Support\Carbon::parse($rate->promo_ends_on)->format('M j, Y') }}</p>
                            @else
                                <p>No promotion set</p>
                            @endif
                        </div>
                    </div>

                    <div class="listing-editors">
                        <details class="listing-editor" @if ($useOld && old('section') === 'price') open @endif>
                            <summary class="staff-button staff-button--ghost">Edit regular rate</summary>
                            <form class="booking-form" method="post" action="{{ route('staff.listing-rates.update', $rate) }}" data-staff-action>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="listing_key" value="{{ $rate->key }}">
                                <input type="hidden" name="section" value="price">
                                <div class="booking-fields">
                                    <x-staff.field :for-id="$rate->key.'-regular_rate'" label="Regular rate (₱)">
                                        <input id="{{ $rate->key }}-regular_rate" name="regular_rate" type="number" min="0" max="99999999.99" step="0.01"
                                            value="{{ $useOld ? old('regular_rate', $rate->regular_rate) : $rate->regular_rate }}">
                                    </x-staff.field>
                                    <x-staff.field :for-id="$rate->key.'-published'" label="Show price to guests">
                                        <select id="{{ $rate->key }}-published" name="published">
                                            <option value="1" @selected($useOld ? old('published', $rate->published) : $rate->published)>Show price</option>
                                            <option value="0" @selected(!($useOld ? old('published', $rate->published) : $rate->published))>Hide price</option>
                                        </select>
                                    </x-staff.field>
                                </div>
                                <x-staff.button type="submit">Save regular rate</x-staff.button>
                            </form>
                        </details>
                        <details class="listing-editor" @if ($useOld && in_array(old('section'), ['promo', 'remove-promo'], true)) open @endif>
                            <summary class="staff-button staff-button--accent"><x-staff.icon name="calendar" />{{ $rate->promo_rate === null ? 'Add promo' : 'Edit promo' }}</summary>
                            <form class="booking-form" method="post" action="{{ route('staff.listing-rates.update', $rate) }}" data-staff-action>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="listing_key" value="{{ $rate->key }}">
                                <input type="hidden" name="section" value="promo">
                                <p>Both dates are included, in Philippine time.</p>
                                <x-staff.field :for-id="$rate->key.'-promo_rate'" label="Promo rate (₱)">
                                    <input id="{{ $rate->key }}-promo_rate" name="promo_rate" type="number" min="0" max="99999999.99" step="0.01" required
                                        value="{{ $useOld ? old('promo_rate', $rate->promo_rate) : $rate->promo_rate }}">
                                </x-staff.field>
                                <div class="booking-fields">
                                    @foreach (['promo_starts_on' => 'Promo starts', 'promo_ends_on' => 'Promo ends'] as $field => $label)
                                        <x-staff.field :for-id="$rate->key.'-'.$field" :$label>
                                            <input id="{{ $rate->key }}-{{ $field }}" name="{{ $field }}" type="date" required
                                                value="{{ $useOld ? old($field, $rate->$field) : $rate->$field }}">
                                        </x-staff.field>
                                    @endforeach
                                </div>
                                <x-staff.button type="submit">Save promo</x-staff.button>
                            </form>
                            @if ($rate->promo_rate !== null)
                                <form class="listing-remove-promo" method="post" action="{{ route('staff.listing-rates.update', $rate) }}" data-staff-action>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="listing_key" value="{{ $rate->key }}">
                                    <input type="hidden" name="section" value="remove-promo">
                                    <x-staff.button type="submit" variant="ghost">Remove promo</x-staff.button>
                                </form>
                            @endif
                        </details>
                    </div>
                    <dialog class="pricing-dialog" aria-labelledby="editor-title-{{ $rate->key }}">
                        <header>
                            <div><p>{{ $rate->name }}</p><h3 id="editor-title-{{ $rate->key }}" data-editor-title></h3></div>
                            <form method="dialog"><button class="editor-close" aria-label="Close editor"><x-staff.icon name="close" /></button></form>
                        </header>
                        <div data-editor-body></div>
                    </dialog>
                    @endif
                </x-staff.card>
            @endforeach
        </div>
    @empty
        <x-staff.card>
            <x-staff.empty :title="$archived ? 'No archived listings' : 'No listings yet'">
                <p>{{ $archived ? 'Archived listings will appear here.' : 'Add a room, cottage, or event listing to get started.' }}</p>
            </x-staff.empty>
        </x-staff.card>
    @endforelse
    @unless ($archived)
        <x-staff.card class="admission-editor" aria-labelledby="admission-rate-heading">
            <h2 id="admission-rate-heading">Entrance &amp; pool rates</h2>
            <p>Per-person fees shown on the Facilities page.</p>
            <div class="admission-forms">
            @foreach ($admissionRates as $fee)
                <form class="booking-form admission-form" aria-labelledby="title-{{ $fee->code }}" method="post" action="{{ route('staff.listing-rates.admission', $fee->code) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="fee_code" value="{{ $fee->code }}">
                    <h3 id="title-{{ $fee->code }}">{{ $fee->label }}</h3>
                        <div class="booking-fields">
                            @foreach (['adult' => 'Adult (₱)', 'child' => 'Child (₱)'] as $field => $label)
                                <x-staff.field :for-id="$fee->code.'-'.$field" :label="$label">
                                    <input id="{{ $fee->code }}-{{ $field }}" name="{{ $field }}" type="number" min="0" max="99999999.99" step="0.01" required
                                        value="{{ old('fee_code') === $fee->code ? old($field) : $fee->$field }}">
                                </x-staff.field>
                            @endforeach
                        </div>
                    <x-staff.button type="submit" variant="ghost" aria-label="Save {{ strtolower($fee->label) }} rates">Save rates</x-staff.button>
                </form>
            @endforeach
            </div>
        </x-staff.card>
    @endunless
@endsection
