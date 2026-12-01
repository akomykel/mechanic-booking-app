<?php

namespace App\Support;

class Maps
{
    public static function isGoogle(): bool
    {
        return config('maps.provider') === 'google' && filled(config('maps.google_key'));
    }

    public static function provider(): string
    {
        return self::isGoogle() ? 'google' : 'osm';
    }

    /** What the browser-side map script (public/js/mapkit.js) needs to know. */
    public static function jsConfig(): array
    {
        return [
            'provider' => self::provider(),
            'googleKey' => self::isGoogle() ? config('maps.google_key') : '',
            'center' => config('maps.center'),
        ];
    }
}
