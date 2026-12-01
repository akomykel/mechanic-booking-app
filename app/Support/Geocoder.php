<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Turns an address into map coordinates (latitude / longitude) using OpenStreetMap (free)
 * or Google (if a key is configured - see config/maps.php). Needs an internet connection;
 * if anything fails it simply returns null and the app keeps working with address-based distances.
 */
class Geocoder
{
    /**
     * @return array{lat: float, lng: float, precision: string}|null  precision: street | barangay | city
     */
    public static function lookup(?string $street, ?string $barangay, ?string $city, ?string $province, bool $allowCity = false): ?array
    {
        $country = config('maps.country_name');

        $attempts = [
            'street' => [$street, $barangay, $city, $province, $country],
            'barangay' => [$barangay, $city, $province, $country],
        ];

        if ($allowCity) {
            $attempts['city'] = [$city, $province, $country];
        }

        $first = true;

        foreach ($attempts as $precision => $parts) {
            $query = implode(', ', array_filter(array_map(fn ($p) => trim((string) $p), $parts)));

            if ($query === '') {
                continue;
            }

            // the free OpenStreetMap service asks for at most 1 request per second
            if (!$first && !Maps::isGoogle()) {
                usleep(1100000);
            }
            $first = false;

            if ($found = self::query($query)) {
                return $found + ['precision' => $precision];
            }
        }

        return null;
    }

    private static function query(string $query): ?array
    {
        try {
            if (Maps::isGoogle()) {
                $response = Http::timeout(6)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $query,
                    'key' => config('maps.google_key'),
                    'region' => config('maps.country_code'),
                ])->throw()->json();

                $location = $response['results'][0]['geometry']['location'] ?? null;

                return $location ? ['lat' => (float) $location['lat'], 'lng' => (float) $location['lng']] : null;
            }

            $response = Http::timeout(6)
                ->withHeaders(['User-Agent' => (config('app.name') ?: 'MechanicBooking') . ' (local application)'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'format' => 'json',
                    'limit' => 1,
                    'q' => $query,
                    'countrycodes' => config('maps.country_code'),
                ])->throw()->json();

            return isset($response[0]) ? ['lat' => (float) $response[0]['lat'], 'lng' => (float) $response[0]['lon']] : null;
        } catch (\Throwable $e) {
            return null;   // no internet, service busy, bad key ... never break the page
        }
    }

    /**
     * Save coordinates on the user from their address parts.
     * Only street- or barangay-level matches are stored (a city-level guess would make every
     * neighbour look "0 km" away). Skips users who already have coordinates unless $force.
     */
    public static function fillUser(User $user, bool $force = false): bool
    {
        if (!$user->hasCompleteAddress()) {
            return false;
        }

        if (!$force && $user->latitude !== null && $user->longitude !== null) {
            return false;
        }

        $found = self::lookup($user->street, $user->barangay, $user->city, $user->province, false);

        if (!$found) {
            return false;
        }

        $user->forceFill(['latitude' => $found['lat'], 'longitude' => $found['lng']])->save();

        return true;
    }
}
