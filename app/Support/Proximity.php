<?php

namespace App\Support;

use App\Models\User;

/**
 * "How near is this client to this mechanic?"
 *
 *  1) If BOTH users saved map coordinates (Profile -> Map location), the real distance in km is used.
 *  2) Otherwise the structured addresses (street, barangay, city, province) are compared:
 *       same street + barangay -> 1 km    same barangay -> 2 km    same city -> 10 km
 *       same province -> 60 km            different province -> 500 km
 *     (these km values are estimates, only used so both methods can be sorted together)
 *  3) Old accounts without the 4 address parts fall back to comparing the single address text.
 */
class Proximity
{
    private const NOISE = [
        'brgy', 'bgy', 'barangay', 'city', 'municipality', 'mun', 'of', 'purok', 'st', 'street',
        'ave', 'avenue', 'rd', 'road', 'blk', 'block', 'lot', 'no', 'subdivision', 'subd',
        'village', 'zone', 'the',
    ];

    /** Lower-case, no punctuation, no filler words: "Brgy. Talomo" => "talomo", "City of Davao" => "davao". */
    public static function norm(?string $value): string
    {
        if (!$value) {
            return '';
        }

        $value = str_replace(['.', ','], ' ', mb_strtolower($value));
        $noise = implode('|', array_merge(self::NOISE, ['province', 'prov']));
        $value = preg_replace('/\b(' . $noise . ')\b/u', ' ', $value);

        return trim(preg_replace('/\s+/u', ' ', $value));
    }

    /** Same as norm() but also drops house numbers, so "123 Rizal St" and "45 Rizal Street" match. */
    private static function normStreet(?string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/\b\d+[a-z]?\b/u', ' ', self::norm($value))));
    }

    private static function hasParts(User $u): bool
    {
        return $u->street && $u->barangay && $u->city && $u->province;
    }

    /** "Brgy. Talomo, Davao City" => ['talomo', 'davao'] */
    public static function parts(?string $address): array
    {
        if (!$address) {
            return [];
        }

        $address = str_replace('.', '', mb_strtolower($address));
        $noise = implode('|', self::NOISE);
        $parts = [];

        foreach (explode(',', $address) as $part) {
            $part = preg_replace('/\b(' . $noise . ')\b/u', ' ', $part);
            $part = trim(preg_replace('/\s+/u', ' ', $part));

            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return array_values(array_unique($parts));
    }

    private static function tokens(array $parts): array
    {
        $tokens = [];

        foreach ($parts as $part) {
            foreach (explode(' ', $part) as $word) {
                if (mb_strlen($word) >= 4 && !ctype_digit($word)) {
                    $tokens[] = $word;
                }
            }
        }

        return array_values(array_unique($tokens));
    }

    public static function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371; // Earth radius in km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** @return array{km: float, label: string, exact: bool} */
    public static function between(?User $a, ?User $b): array
    {
        if (!$a || !$b) {
            return ['km' => 500.0, 'label' => 'Unknown', 'exact' => false];
        }

        if ($a->latitude !== null && $a->longitude !== null && $b->latitude !== null && $b->longitude !== null) {
            $km = self::haversine($a->latitude, $a->longitude, $b->latitude, $b->longitude);

            return ['km' => $km, 'label' => '≈ ' . number_format($km, 1) . ' km', 'exact' => true];
        }

        if (self::hasParts($a) && self::hasParts($b)) {
            if (self::norm($a->province) !== self::norm($b->province)) {
                return ['km' => 500.0, 'label' => 'Different province', 'exact' => false];
            }
            if (self::norm($a->city) !== self::norm($b->city)) {
                return ['km' => 60.0, 'label' => 'Same province', 'exact' => false];
            }
            if (self::norm($a->barangay) !== self::norm($b->barangay)) {
                return ['km' => 10.0, 'label' => 'Same city', 'exact' => false];
            }
            if (self::normStreet($a->street) !== '' && self::normStreet($a->street) === self::normStreet($b->street)) {
                return ['km' => 1.0, 'label' => 'Same street', 'exact' => false];
            }

            return ['km' => 2.0, 'label' => 'Same barangay', 'exact' => false];
        }

        // Fallback for old accounts without the 4 address parts
        $pa = self::parts($a->address);
        $pb = self::parts($b->address);
        $common = count(array_intersect($pa, $pb));

        if ($common >= 2) {
            return ['km' => 2.0, 'label' => 'Very near (same area)', 'exact' => false];
        }
        if ($common === 1) {
            return ['km' => 10.0, 'label' => 'Same city / area', 'exact' => false];
        }
        if (array_intersect(self::tokens($pa), self::tokens($pb))) {
            return ['km' => 60.0, 'label' => 'Same region / province', 'exact' => false];
        }

        return ['km' => 500.0, 'label' => 'Far / unknown', 'exact' => false];
    }
}
