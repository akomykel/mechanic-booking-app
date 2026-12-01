<?php

namespace App\Support;

use App\Models\User;

/** The address is entered as 4 required parts so mechanic and client addresses can be compared reliably. */
class Address
{
    public const FIELDS = ['street', 'barangay', 'city', 'province'];

    protected static ?array $suggestions = null;

    public static function rules(): array
    {
        return [
            'street' => 'required|string|max:150',
            'barangay' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
        ];
    }

    /** "123 Rizal St., Brgy. Talomo, Davao City, Davao del Sur" */
    public static function compose(?string $street, ?string $barangay, ?string $city, ?string $province): string
    {
        $barangay = trim((string) $barangay);

        if ($barangay !== '' && !preg_match('/^(brgy|bgy|barangay)\b/i', $barangay)) {
            $barangay = 'Brgy. ' . $barangay;
        }

        return implode(', ', array_filter(
            [trim((string) $street), $barangay, trim((string) $city), trim((string) $province)],
            fn ($part) => $part !== ''
        ));
    }

    /** Values already used by other users - offered as suggestions so everybody spells them the same way. */
    public static function suggestions(): array
    {
        return static::$suggestions ??= [
            'barangay' => User::whereNotNull('barangay')->distinct()->orderBy('barangay')->pluck('barangay')->all(),
            'city' => User::whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->all(),
            'province' => User::whereNotNull('province')->distinct()->orderBy('province')->pluck('province')->all(),
        ];
    }
}
