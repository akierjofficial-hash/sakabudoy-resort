@extends('layouts.staff')

@section('heading', 'Bookable spaces')

@section('subtitle', 'Manage the spaces and capacities available for reservations.')

@section('booking-content')
    <x-staff.card aria-labelledby="space-list-heading">
        <h2 id="space-list-heading">Space inventory</h2>
        @if ($spaces->isEmpty())
            <x-staff.empty compact title="No spaces have been added" icon="spaces"><p>Add a published listing below to open it for reservations.</p></x-staff.empty>
        @else
            <x-staff.table caption="Active and inactive bookable spaces">
                <x-slot:head>
                    <th scope="col">Space</th><th scope="col">Type</th><th scope="col">Capacity</th><th scope="col">Status</th><th scope="col">Actions</th>
                </x-slot:head>
                    @foreach ($spaces as $space)
                        <x-staff.row>
                            <td role="cell"><strong>{{ $space->name }}</strong></td>
                            <td role="cell">{{ ucfirst($space->type) }}</td>
                            <td role="cell"><span class="staff-cell-label">Capacity</span>{{ $space->capacityLabel() }}</td>
                            <td role="cell"><x-staff.chip :status="$space->is_active ? 'active' : 'inactive'">{{ $space->is_active ? 'Active' : 'Inactive' }}</x-staff.chip></td>
                            <td role="cell"><a class="text-link" href="{{ route('staff.spaces.edit', $space) }}">Manage space<span class="staff-sr-only"> {{ $space->name }}</span></a></td>
                        </x-staff.row>
                    @endforeach
                </x-staff.table>
            <x-booking-pagination :bookings="$spaces" />
        @endif
    </x-staff.card>

    <x-staff.card class="booking-action" aria-labelledby="add-space-heading">
        <h2 id="add-space-heading">Add a space</h2>
        @if ($listings->isEmpty())
        <p>No new published listings to add. Manage existing spaces in the inventory above, or publish a new listing in Listings &amp; Rates.</p>
        <x-staff.button variant="ghost" :href="route('staff.listing-rates.index')">Open Listings &amp; Rates</x-staff.button>
        @else
        <p>Add one record for each space guests can reserve independently.</p>
        @if ($listings->contains(fn ($listing) => $listing->category !== 'cottage' && $listing->capacity === null))
            <p>Some listings need a maximum guest capacity before they can be selected. <a href="{{ route('staff.listing-rates.index') }}">Edit Listings &amp; Rates</a></p>
        @endif
        <form class="booking-form" method="post" action="{{ route('staff.spaces.store') }}" data-staff-action>
            @csrf
            <div class="booking-fields">
                <x-staff.field for-id="new-space-listing" label="Select listing" icon="chevron">
                    <select id="new-space-listing" name="listing_key" required>
                        <option value="">Choose a published listing</option>
                        @foreach ($listings as $listing)
                            <option value="{{ $listing->key }}" @disabled($listing->capacity === null && $listing->category !== 'cottage') @selected($listing->key === old('listing_key'))>{{ $listing->name }} · {{ $listing->capacity === null ? ($listing->category === 'cottage' ? 'No fixed guest limit' : 'Capacity needed') : $listing->capacity.' '.\Illuminate\Support\Str::plural('guest', $listing->capacity) }}</option>
                        @endforeach
                    </select>
                </x-staff.field>
            </div>
            <details @if(old('name')) open @endif>
                <summary>Use a different space name</summary>
                <x-staff.field for-id="new-space-name" label="Individual space name">
                    <input id="new-space-name" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="255" placeholder="e.g. Room 2">
                </x-staff.field>
            </details>
            <x-staff.button type="submit">Add space</x-staff.button>
        </form>
        @endif
    </x-staff.card>
@endsection
