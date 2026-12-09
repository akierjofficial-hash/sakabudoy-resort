@extends('layouts.staff')

@section('heading', $listing->exists ? 'Edit listing' : 'Add listing')
@section('page-actions')
    <x-staff.button variant="ghost" :href="route('staff.listing-rates.index')">Back to Listings &amp; Rates</x-staff.button>
@endsection

@section('booking-content')
    <x-staff.card>
        <form class="booking-form" method="post" enctype="multipart/form-data" data-listing-form
            action="{{ $listing->exists ? route('staff.listing-rates.details', $listing) : route('staff.listing-rates.store') }}">
            @csrf
            @if ($listing->exists)
                @method('PATCH')
                <input type="hidden" name="photo_version" value="{{ old('photo_version', $listing->photoVersion()) }}">
            @endif
            <x-staff.field for-id="listing-name" label="Listing name">
                <input id="listing-name" name="name" required maxlength="255" value="{{ old('name', $listing->name) }}">
            </x-staff.field>
            <x-staff.field for-id="listing-category" label="Category">
                <select id="listing-category" name="category">
                    @foreach (\App\Models\ListingRate::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $listing->category) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-staff.field>
            <x-staff.field for-id="listing-description" label="Public description">
                <textarea id="listing-description" name="description" rows="4" maxlength="3000">{{ old('description', $listing->description) }}</textarea>
            </x-staff.field>
            <x-staff.field for-id="listing-capacity" label="Guest capacity">
                <input id="listing-capacity" name="capacity" placeholder="e.g. 2 or 8-10"
                    aria-describedby="capacity-hint" value="{{ old('capacity', $listing->capacityDisplay()) }}">
            </x-staff.field>
            <small id="capacity-hint">For cottages, leave this blank for no fixed guest limit. For a range, the higher number sets the booking limit.</small>
            <x-staff.field for-id="listing-price-on-request" label="Pricing for cottages and tables" data-cottage-pricing>
                <select id="listing-price-on-request" name="price_on_request" aria-describedby="listing-pricing-hint">
                    <option value="0" @selected(!old('price_on_request', $listing->price_on_request))>Fixed price</option>
                    <option value="1" @selected(old('price_on_request', $listing->price_on_request))>Price on request via Messenger</option>
                </select>
                <small id="listing-pricing-hint">Guests will message the resort for pricing and availability.</small>
            </x-staff.field>
            <x-staff.field for-id="listing-regular-rate" label="Regular price (₱)" data-regular-pricing>
                <input id="listing-regular-rate" name="regular_rate" type="number" min="0" max="99999999.99"
                    step="0.01" inputmode="decimal" value="{{ old('regular_rate', $listing->regular_rate) }}">
            </x-staff.field>
            @if ($listing->exists)
                <x-staff.field for-id="listing-status" label="Listing status">
                    <select id="listing-status" name="status">
                        @foreach (\App\Models\ListingRate::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $listing->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-staff.field>
                <h2>Photos</h2>
                <p>Select multiple photos at once, up to 12 per listing and 10 MB per photo. The first photo is the cover.</p>
                @foreach ($listing->photos ?? [] as $index => $photo)
                    <fieldset class="booking-fields listing-photo-fields">
                        <legend>Photo {{ $loop->iteration }}{{ $loop->first ? ' · Cover' : '' }}</legend>
                        <img src="{{ asset($photo['path']) }}" alt="{{ $photo['alt'] }}" width="160" loading="lazy">
                        <x-staff.field :for-id="'photo-order-'.$index" label="Order">
                            <input id="photo-order-{{ $index }}" name="photos[{{ $index }}][order]" type="number" min="1" max="12" value="{{ old('photos.'.$index.'.order', $index + 1) }}" required>
                        </x-staff.field>
                        <x-staff.field :for-id="'photo-alt-'.$index" label="Alt text (optional)">
                            <input id="photo-alt-{{ $index }}" name="photos[{{ $index }}][alt]" value="{{ old('photos.'.$index.'.alt', $photo['alt']) }}" maxlength="180">
                        </x-staff.field>
                        <x-staff.field :for-id="'photo-caption-'.$index" label="Caption (optional)">
                            <input id="photo-caption-{{ $index }}" name="photos[{{ $index }}][caption]" value="{{ old('photos.'.$index.'.caption', $photo['caption']) }}" maxlength="180">
                        </x-staff.field>
                        <label class="listing-photo-remove"><input type="checkbox" name="photos[{{ $index }}][remove]" value="1" @checked(old('photos.'.$index.'.remove'))> Remove photo</label>
                    </fieldset>
                @endforeach
                <x-staff.field for-id="listing-image" label="Upload photos (JPEG, PNG, WebP)">
                    <input id="listing-image" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                </x-staff.field>
                <small>The text below applies to all newly selected photos. You can edit each photo after saving.</small>
                <div class="booking-fields">
                    <x-staff.field for-id="listing-image-alt" label="New photo alt text (optional)">
                        <input id="listing-image-alt" name="image_alt" maxlength="180" value="{{ old('image_alt') }}">
                    </x-staff.field>
                    <x-staff.field for-id="listing-image-caption" label="New photo caption (optional)">
                        <input id="listing-image-caption" name="image_caption" maxlength="180" value="{{ old('image_caption') }}">
                    </x-staff.field>
                </div>
            @endif
            <x-staff.button type="submit">{{ $listing->exists ? 'Save listing' : 'Create draft' }}</x-staff.button>
        </form>
        @if ($listing->exists && $listing->status === 'draft' && !$listing->was_published)
            <details class="booking-action">
                <summary>Delete draft</summary>
                <form class="booking-form" method="post" action="{{ route('staff.listing-rates.destroy', $listing) }}">
                    @csrf
                    @method('DELETE')
                    <x-staff.button type="submit" variant="ghost">Permanently delete draft</x-staff.button>
                </form>
            </details>
        @endif
    </x-staff.card>
@endsection
