<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A mechanic's day off. Unlike users, bookings and vehicles this is a SETTING that nothing else points to,
 * so removing one really deletes it (no soft delete).
 */
class MechanicDayOff extends Model
{
    protected $table = 'mechanic_days_off';

    public const WEEKDAYS = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    protected $fillable = ['user_id', 'date', 'weekday', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
