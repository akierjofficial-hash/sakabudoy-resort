<?php

namespace App\Support;

final class PublicBooking
{
    public static function usesMessenger(): bool
    {
        return config('resort.public_booking_mode') === 'messenger' && self::messengerUrl() !== null;
    }

    public static function messengerUrl(): ?string
    {
        $url = config('resort.messenger_url');

        return is_string($url)
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : null;
    }
}
