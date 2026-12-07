<x-public.button variant="text" :href="'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode(rtrim(config('resort.address'), '.'))" {{ $attributes }}>
    Directions by address
</x-public.button>
