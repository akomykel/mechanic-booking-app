<?php

namespace App\Support;

/**
 * Every feature that can be switched on/off for a user type.
 * To add a new restriction later: add it here, then check it with
 *   $user->hasPermission('your.key')   or   the route middleware  PermissionMiddleware::class . ':your.key'
 */
class Permissions
{
    public const GROUPS = [
        'User Types & Users' => [
            'user_types.manage' => 'Manage User Types (add / edit / delete types and set their access)',
            'users.manage' => 'User Management (add / edit / delete users and manage their vehicles)',
        ],
        'Bookings' => [
            'bookings.view_all' => 'View ALL bookings',
            'bookings.view_own' => 'View their own booking requests (as the client)',
            'bookings.view_assigned' => 'View jobs assigned to them (as the mechanic)',
            'bookings.view_open' => 'View open client requests, nearest first',
            'bookings.accept' => 'Accept open client requests (Accept button)',
            'bookings.update_status' => 'Update the status of jobs assigned to them',
            'bookings.schedule' => 'Set the day and time of jobs assigned to them (schedule, batch scheduling)',
            'bookings.set_fee' => 'Set or adjust the fee of jobs assigned to them (e.g. a night surcharge)',
            'days_off.manage' => 'Set their own days off (those days are blocked on the clients\' calendar)',
            'bookings.create' => 'Create a booking request (for themselves)',
            'bookings.create_for_others' => 'Create a booking on behalf of any client',
            'bookings.edit' => 'Edit any booking',
            'bookings.delete' => 'Delete any booking',
            'bookings.rate' => 'Rate the mechanic after a completed job',
            'bookings.change_mechanic' => 'Change their pending request (switch mechanic, open it to all mechanics, change the preferred date/time)',
        ],
        'Vehicles' => [
            'vehicles.own' => 'Manage their own vehicles ("My Vehicles")',
        ],
    ];

    /** Defaults given to the built-in types. */
    public const DEFAULTS = [
        'super_admin' => '*',   // everything, always
        'admin' => [
            'users.manage',
            'bookings.view_all', 'bookings.create', 'bookings.create_for_others', 'bookings.edit', 'bookings.delete',
        ],
        'mechanic' => [
            'bookings.view_assigned', 'bookings.view_open', 'bookings.accept', 'bookings.update_status', 'bookings.schedule',
            'bookings.set_fee', 'days_off.manage',
        ],
        'client' => [
            'vehicles.own', 'bookings.view_own', 'bookings.create', 'bookings.rate', 'bookings.change_mechanic',
        ],
    ];

    /** key => label, for every permission */
    public static function all(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function defaultsFor(string $slug): array
    {
        $defaults = self::DEFAULTS[$slug] ?? [];

        return $defaults === '*' ? self::keys() : $defaults;
    }
}
