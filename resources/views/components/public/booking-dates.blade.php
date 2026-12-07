@props(['prefix'])

<div class="form-field">
    <x-booking-times :prefix="$prefix" />
    @foreach (['starts_at', 'ends_at'] as $field)
        @error($field)
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endforeach
</div>
