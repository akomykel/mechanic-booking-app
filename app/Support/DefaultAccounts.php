<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserType;
use App\Models\Vehicle;

/**
 * The default test accounts - one for each user type, plus a few extra mechanics and clients living in
 * different places so the nearest-first list, queue, schedule and day-off features can be tried right away.
 * All passwords are "password". The README lists them.
 *
 * Used by: the "create default accounts" migration (runs on every migrate / migrate:fresh), the database seeder
 * and `php artisan accounts:reset`.
 * The coordinates are APPROXIMATE sample locations so the maps work without looking addresses up.
 */
class DefaultAccounts
{
    public const PASSWORD = 'password';

    /** @return array<int, array<string, mixed>> */
    public static function accounts(): array
    {
        return [
            [
                'email' => 'superadmin@example.com', 'type' => 'super_admin', 'firstname' => 'Super', 'lastname' => 'Admin',
                'phone' => '09170000001', 'address' => ['Admin Office', 'Poblacion District', 'Davao City', 'Davao del Sur'],
                'coords' => null, 'vehicle' => null,
            ],
            [
                'email' => 'admin@example.com', 'type' => 'admin', 'firstname' => 'Regular', 'lastname' => 'Admin',
                'phone' => '09170000002', 'address' => ['Admin Office', 'Poblacion District', 'Davao City', 'Davao del Sur'],
                'coords' => null, 'vehicle' => null,
            ],
            [
                'email' => 'mechanic@example.com', 'type' => 'mechanic', 'firstname' => 'Juan', 'lastname' => 'Dela Cruz',
                'phone' => '09170000003', 'address' => ['12 Mechanic Lane', 'Talomo', 'Davao City', 'Davao del Sur'],
                'coords' => [7.0505, 125.5475], 'vehicle' => null,
            ],
            [
                'email' => 'mechanic2@example.com', 'type' => 'mechanic', 'firstname' => 'Pedro', 'lastname' => 'Reyes',
                'phone' => '09170000004', 'address' => ['8 Garage Road', 'Toril', 'Davao City', 'Davao del Sur'],
                'coords' => [7.0150, 125.4980], 'vehicle' => null,
            ],
            [
                'email' => 'client@example.com', 'type' => 'client', 'firstname' => 'Maria', 'lastname' => 'Santos',
                'phone' => '09170000005', 'address' => ['34 Client Street', 'Buhangin', 'Davao City', 'Davao del Sur'],
                'coords' => [7.1090, 125.6130], 'vehicle' => ['Sedan', 2018, 'Toyota', 'Vios', 'ABC1234'],
            ],
            [
                'email' => 'client2@example.com', 'type' => 'client', 'firstname' => 'Ana', 'lastname' => 'Garcia',
                'phone' => '09170000006', 'address' => ['56 Rizal Street', 'Talomo', 'Davao City', 'Davao del Sur'],
                'coords' => [7.0520, 125.5500], 'vehicle' => ['SUV', 2019, 'Toyota', 'Fortuner', 'DEF5678'],
            ],
            [
                'email' => 'client3@example.com', 'type' => 'client', 'firstname' => 'Jose', 'lastname' => 'Ramos',
                'phone' => '09170000007', 'address' => ['21 Mabini Street', 'Toril', 'Davao City', 'Davao del Sur'],
                'coords' => [7.0170, 125.5010], 'vehicle' => ['Van', 2015, 'Mitsubishi', 'L300', 'GHI9012'],
            ],
            [
                'email' => 'client5@example.com', 'type' => 'client', 'firstname' => 'Luis', 'lastname' => 'Mendoza',
                'phone' => '09170000009', 'address' => ['90 Bonifacio Street', 'Talomo', 'Davao City', 'Davao del Sur'],
                'coords' => [7.0535, 125.5525], 'vehicle' => ['Hatchback', 2017, 'Honda', 'Jazz', 'MNO7890'],
            ],
            [
                'email' => 'client4@example.com', 'type' => 'client', 'firstname' => 'Rosa', 'lastname' => 'Villanueva',
                'phone' => '09170000008', 'address' => ['77 Colon Street', 'Sambag', 'Cebu City', 'Cebu'],
                'coords' => [10.3157, 123.8854], 'vehicle' => ['Motorcycle', 2021, 'Honda', 'Click 125', 'JKL3456'],
            ],
        ];
    }

    /**
     * Make sure the four built-in user types and the default accounts exist.
     *   normal  : creates what is missing, restores default accounts that were deleted, never changes anything else
     *   $reset  : also puts every default account back to its original details and password
     *   $permissions : also puts the built-in types back to their default access
     *
     * @return array{created: int, restored: int, reset: int}
     */
    public static function seed(bool $reset = false, bool $permissions = false): array
    {
        UserType::forgetCache();   // the tables may have just been rebuilt

        $stats = ['created' => 0, 'restored' => 0, 'reset' => 0];

        // 1) the four built-in user types
        foreach (UserType::SYSTEM as $slug => $name) {
            $existing = UserType::withTrashed()->where('slug', $slug)->first();

            if ($existing && $existing->trashed()) {
                $existing->restore();
            }

            $type = UserType::system($slug);

            if ($reset && $type->status !== 'active') {
                $type->forceFill(['status' => 'active'])->save();
            }

            // give the default access only when nothing was ticked yet (so your own changes are never overwritten)
            if ($permissions || !$type->permissions()->exists()) {
                $type->applyDefaultPermissions();
            }
        }

        // 2) the accounts (and the vehicles of the clients)
        foreach (self::accounts() as $a) {
            $attributes = [
                'lastname' => $a['lastname'],
                'firstname' => $a['firstname'],
                'street' => $a['address'][0],
                'barangay' => $a['address'][1],
                'city' => $a['address'][2],
                'province' => $a['address'][3],
                'contact_number' => $a['phone'],
                'latitude' => $a['coords'][0] ?? null,
                'longitude' => $a['coords'][1] ?? null,
                'user_type_id' => UserType::idFor($a['type']),
                'status' => 'active',
            ];

            $user = User::withTrashed()->where('email', $a['email'])->first();

            if (!$user) {
                $user = User::create($attributes + ['email' => $a['email'], 'password' => self::PASSWORD]);
                $stats['created']++;
            } else {
                if ($user->trashed()) {
                    $user->restore();
                    $stats['restored']++;
                }

                if ($reset) {
                    $user->forceFill($attributes + ['password' => self::PASSWORD])->save();
                    $stats['reset']++;
                }
            }

            if ($a['vehicle']) {
                self::ensureVehicle($user, $a['vehicle'], $reset);
            }
        }

        return $stats;
    }

    private static function ensureVehicle(User $owner, array $vehicle, bool $reset): void
    {
        [$type, $year, $make, $model, $plate] = $vehicle;
        $plate = strtoupper($plate);

        $row = Vehicle::withTrashed()->where('plate_number', $plate)->first();

        $attributes = ['user_id' => $owner->id, 'vehicle_type' => $type, 'year' => $year, 'make' => $make, 'model' => $model];

        if (!$row) {
            Vehicle::create($attributes + ['plate_number' => $plate]);

            return;
        }

        if ($row->trashed()) {
            $row->restore();
        }

        if ($reset) {
            $row->forceFill($attributes)->save();
        }
    }
}
