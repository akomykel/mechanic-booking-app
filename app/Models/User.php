<?php

namespace App\Models;

use App\Support\Address;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    public const STATUSES = ['active', 'inactive'];

    protected $fillable = [
        'lastname', 'firstname', 'address', 'street', 'barangay', 'city', 'province',
        'contact_number', 'latitude', 'longitude',
        'email', 'password', 'user_type_id', 'status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // The single "address" text is always built from the 4 required parts.
        static::saving(function (User $user) {
            if ($user->street && $user->barangay && $user->city && $user->province) {
                $user->address = Address::compose($user->street, $user->barangay, $user->city, $user->province);
            }
        });
    }

    public function userType()
    {
        return $this->belongsTo(UserType::class)->withTrashed();
    }

    /** Shows "(inactive)" after the name of a soft-deleted user (visible in old bookings). */
    public function getFullNameAttribute(): string
    {
        return $this->firstname . ' ' . $this->lastname . ($this->trashed() ? ' (inactive)' : '');
    }

    public function hasCompleteAddress(): bool
    {
        return filled($this->street) && filled($this->barangay) && filled($this->city) && filled($this->province);
    }

    /** The code of the user's type (super_admin, admin, mechanic, client, or a custom one). */
    public function getRoleAttribute(): ?string
    {
        return $this->userType?->slug;
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->userType?->name ?? '-';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Does the user's type allow ANY of these permissions? (Super Admin: always yes.) */
    public function hasPermission(string ...$permissions): bool
    {
        $type = $this->userType;

        if (!$type) {
            return false;
        }

        if ($type->slug === 'super_admin') {
            return true;
        }

        return $type->grants(...$permissions);
    }

    /** Can this user own vehicles? (used when an admin manages another user's vehicles) */
    public function ownsVehicles(): bool
    {
        return $this->role !== 'super_admin' && (bool) $this->userType?->grants('vehicles.own');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** User::ofRole('client')->get() */
    public function scopeOfRole($query, string ...$slugs)
    {
        return $query->whereHas('userType', fn ($t) => $t->whereIn('slug', $slugs));
    }

    /** Adds avg_rating and rating_count (ratings received as a mechanic). */
    public function scopeWithRating($query)
    {
        return $query
            ->withAvg(['mechanicBookings as avg_rating' => fn ($b) => $b->whereNotNull('rating')], 'rating')
            ->withCount(['mechanicBookings as rating_count' => fn ($b) => $b->whereNotNull('rating')]);
    }

    /** Adds queue_count = how many active requests/jobs this mechanic currently has. */
    public function scopeWithQueue($query)
    {
        return $query->withCount([
            'mechanicBookings as queue_count' => fn ($b) => $b->whereIn('status', Booking::ACTIVE_STATUSES),
        ]);
    }

    /** @return array{avg: ?float, count: int} */
    public function ratingSummary(): array
    {
        $row = $this->mechanicBookings()->whereNotNull('rating')
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as rating_count')->first();

        return [
            'avg' => $row && $row->avg_rating !== null ? round((float) $row->avg_rating, 1) : null,
            'count' => (int) ($row->rating_count ?? 0),
        ];
    }

    public function daysOff()
    {
        return $this->hasMany(MechanicDayOff::class);
    }

    /** Is this user off on that day? (a specific day off, or a weekly one such as every Sunday) */
    public function isOffOn($date): bool
    {
        $day = \Illuminate\Support\Carbon::parse($date);

        return $this->daysOff()
            ->where(fn ($q) => $q->whereDate('date', $day->toDateString())->orWhere('weekday', $day->dayOfWeek))
            ->exists();
    }

    /** The reason given for that day off (or null). */
    public function dayOffReason($date): ?string
    {
        $day = \Illuminate\Support\Carbon::parse($date);

        return $this->daysOff()
            ->where(fn ($q) => $q->whereDate('date', $day->toDateString())->orWhere('weekday', $day->dayOfWeek))
            ->value('reason');
    }

    /** All days off between two dates (weekly ones expanded), as 'Y-m-d' strings. */
    public function offDates($from, $to): array
    {
        $rows = $this->daysOff()->get();
        $weekly = $rows->whereNotNull('weekday')->pluck('weekday')->map(fn ($w) => (int) $w)->all();
        $dates = $rows->whereNotNull('date')->map(fn ($r) => $r->date->toDateString())->all();

        $out = [];
        for ($d = \Illuminate\Support\Carbon::parse($from)->startOfDay(), $end = \Illuminate\Support\Carbon::parse($to); $d->lte($end); $d->addDay()) {
            if (in_array($d->dayOfWeek, $weekly, true) || in_array($d->toDateString(), $dates, true)) {
                $out[] = $d->toDateString();
            }
        }

        return $out;
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
    }

    public function clientBookings()
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    public function mechanicBookings()
    {
        return $this->hasMany(Booking::class, 'mechanic_id');
    }
}
