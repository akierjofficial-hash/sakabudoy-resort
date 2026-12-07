@props(['id', 'label', 'errorKey' => null])

<div {{ $attributes->class(['form-field']) }}>
    <label for="{{ $id }}">{{ $label }}</label>
    {{ $slot }}
    @if ($errorKey)
        @error($errorKey)
            <small class="field-error" id="{{ $id }}-error">{{ $message }}</small>
        @enderror
    @endif
</div>
