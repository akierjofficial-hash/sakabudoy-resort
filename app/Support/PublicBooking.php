<?php

namespace App\Support;

final class PublicBooking
{
    public static function usesMessenger(): bool
    {
        $url = config('resort.messenger_url');

        return config('resort.public_booking_mode') === 'messenger'
            && is_string($url)
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && parse_url($url, PHP_URL_SCHEME) === 'https';
    }
}
