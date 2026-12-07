@props(['prefix', 'startsAt' => null, 'endsAt' => null])

<div class="booking-fields">
    @foreach (['starts_at' => 'Start time', 'ends_at' => 'End time'] as $field => $label)
        @php($value = old($field, $field === 'starts_at' ? $startsAt : $endsAt) ?? request()->query($field))
        <label for="{{ $prefix }}-{{ $field }}">{{ $label }} (Philippine time)
            <input type="datetime-local" id="{{ $prefix }}-{{ $field }}" name="{{ $field }}" value="{{ is_string($value) ? $value : '' }}" required>
        </label>
    @endforeach
</div>
