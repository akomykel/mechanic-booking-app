<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    public const STATUSES = ['pending', 'accepted', 'in_progress', 'completed', 'cancelled'];

    /** Statuses that still count as work to do (used for the mechanic's queue). */
    public const ACTIVE_STATUSES = ['pending', 'accepted', 'in_progress'];

    /** Statuses a mechanic may set on a job after accepting it. */
    public const MECHANIC_STATUSES = ['accepted', 'in_progress', 'completed', 'cancelled'];

    public const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];

    public const PRIORITY_HINTS = [
        'low' => 'Can wait - routine check or maintenance',
        'normal' => 'Normal',
        'high' => 'Needed soon - affects daily use',
        'urgent' => "Vehicle can't be driven, or it is a safety issue",
    ];

    public const PRIORITY_COLORS = ['urgent' => '#dc3545', 'high' => '#fd7e14', 'normal' => '#0dcaf0', 'low' => '#6c757d'];

    /** A job that has a start time but no end time is assumed to take this long when checking for clashes. */
    public const DEFAULT_DURATION_MINUTES = 60;

    /** Smaller = more important (used for sorting). */
    public const PRIORITY_RANK = ['urgent' => 0, 'high' => 1, 'normal' => 2, 'low' => 3];

    protected $fillable = [
        'client_id', 'mechanic_id', 'vehicle_id', 'problem', 'priority', 'status', 'created_by',
        'preferred_date', 'preferred_time',
        'accepted_at', 'scheduled_date', 'scheduled_from', 'scheduled_to', 'rescheduled_count',
        'fee', 'night_surcharge', 'fee_note',
        'rating', 'review', 'rated_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'preferred_date' => 'date',
            'scheduled_date' => 'date',
            'fee' => 'decimal:2',
            'night_surcharge' => 'decimal:2',
            'rated_at' => 'datetime',
        ];
    }

    // Relations use withTrashed() so old bookings still show the names of users/vehicles that were deleted later.
    public function client()
    {
        return $this->belongsTo(User::class, 'client_id')->withTrashed();
    }

    public function mechanic()
    {
        return $this->belongsTo(User::class, 'mechanic_id')->withTrashed();
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    /** The logged-in user who created this booking. */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function priorityRank(): int
    {
        return self::PRIORITY_RANK[$this->priority] ?? 2;
    }

    /**
     * "Open" = still pending AND either nobody is assigned yet, or it was
     * requested specifically from this user.
     */
    public function scopeOpenFor($query, User $user)
    {
        return $query->where('status', 'pending')
            ->where(fn ($w) => $w->whereNull('mechanic_id')->orWhere('mechanic_id', $user->id));
    }

    public function isOpenFor(User $user): bool
    {
        return $this->status === 'pending'
            && ($this->mechanic_id === null || (int) $this->mechanic_id === (int) $user->id);
    }

    // ------------------------------------------------ schedule clash checking

    /** "09:30" or "09:30:00" => 570 */
    public static function toMinutes(string $time): int
    {
        $parts = explode(':', $time);

        return ((int) $parts[0]) * 60 + (int) ($parts[1] ?? 0);
    }

    /** 570 => "09:30" */
    public static function hhmm(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** 570 => "9:30 AM" */
    public static function clock(int $minutes): string
    {
        $minutes = (($minutes % 1440) + 1440) % 1440;   // also works for minutes before midnight / after 24:00

        return \Illuminate\Support\Carbon::createFromTime(intdiv($minutes, 60), $minutes % 60)->format('g:i A');
    }

    /**
     * [start, end] of this job's time window, in minutes since midnight of its scheduled day.
     * A window that ends at or before its start crosses midnight (e.g. 11:00 PM - 2:00 AM), so end > 1440.
     */
    public function windowMinutes(): array
    {
        $start = self::toMinutes($this->scheduled_from ?? '00:00');

        if ($this->scheduled_to) {
            $to = self::toMinutes($this->scheduled_to);
            $end = $to > $start ? $to : $to + 1440;
        } else {
            $end = $start + self::DEFAULT_DURATION_MINUTES;
        }

        return [$start, $end];
    }

    /**
     * The mechanic's already-scheduled jobs around a day (accepted / in progress), earliest first.
     * Each gets win_start / win_end in minutes counted from midnight of $date - so a job that started
     * the evening before and runs past midnight has a negative start, and a job tomorrow morning has a start
     * above 1440. That makes overnight jobs clash correctly across the day boundary.
     * $exclude = booking ids to ignore (the job being rescheduled).
     */
    public static function busyFor(int $mechanicId, string $date, array $exclude = [])
    {
        $day = \Illuminate\Support\Carbon::parse($date)->startOfDay();
        $dates = [$day->copy()->subDay()->toDateString(), $day->toDateString(), $day->copy()->addDay()->toDateString()];

        return static::with('client')
            ->where('mechanic_id', $mechanicId)
            ->whereIn('scheduled_date', $dates)
            ->whereIn('status', ['accepted', 'in_progress'])
            ->when($exclude, fn ($q) => $q->whereNotIn('id', $exclude))
            ->get()
            ->each(function ($b) use ($day) {
                [$start, $end] = $b->windowMinutes();
                $shift = (int) round($b->scheduled_date->diffInDays($day, false)) * -1 * 1440;   // job on D-1 => -1440, on D+1 => +1440

                $b->setAttribute('win_start', $start + $shift);
                $b->setAttribute('win_end', $end + $shift);
            })
            ->filter(fn ($b) => $b->win_end > -1440 && $b->win_start < 3 * 1440)
            ->sortBy('win_start')
            ->values();
    }

    /** The mechanic's jobs that overlap the window from startMin up to endMin on that day. */
    public static function conflicts(int $mechanicId, string $date, int $startMin, int $endMin, array $exclude = [])
    {
        return static::busyFor($mechanicId, $date, $exclude)
            ->filter(fn ($b) => $startMin < $b->win_end && $endMin > $b->win_start)
            ->values();
    }

    // ------------------------------------------------ graveyard hours + money

    /** The graveyard period as minute intervals inside one day, e.g. 22:00-05:00 => [[1320,1440],[0,300]]. */
    public static function graveyardIntervals(): array
    {
        $from = self::toMinutes(config('mechanic.graveyard_from', '22:00'));
        $to = self::toMinutes(config('mechanic.graveyard_to', '05:00'));

        return $from > $to ? [[$from, 1440], [0, $to]] : [[$from, $to]];
    }

    /** Does a window (minutes since midnight of its day, end may exceed 1440) touch graveyard hours? */
    public static function touchesGraveyard(int $startMin, int $endMin): bool
    {
        foreach ([0, 1440] as $shift) {          // today's graveyard, and tomorrow's (for windows past midnight)
            foreach (self::graveyardIntervals() as [$gs, $ge]) {
                if ($startMin < $ge + $shift && $endMin > $gs + $shift) {
                    return true;
                }
            }
        }

        return false;
    }

    /** True when this job's scheduled window falls (partly) in graveyard hours. */
    public function isGraveyard(): bool
    {
        if (!$this->scheduled_date || !$this->scheduled_from) {
            return false;
        }

        [$start, $end] = $this->windowMinutes();

        return self::touchesGraveyard($start, $end);
    }

    /** 1500 => "₱1,500.00" */
    public static function money($amount): string
    {
        return config('mechanic.currency', '₱') . number_format((float) $amount, 2);
    }

    /** Service fee + night surcharge, or null when the mechanic has not set a fee yet. */
    public function totalFee(): ?float
    {
        if ($this->fee === null && $this->night_surcharge === null) {
            return null;
        }

        return (float) $this->fee + (float) $this->night_surcharge;
    }

    /** "₱1,800.00 (₱1,500.00 + ₱300.00 night surcharge)" or null. */
    public function feeLabel(): ?string
    {
        $total = $this->totalFee();

        if ($total === null) {
            return null;
        }

        $label = self::money($total);

        if ((float) $this->night_surcharge > 0) {
            $label .= ' (' . self::money($this->fee ?? 0) . ' + ' . self::money($this->night_surcharge) . ' night surcharge)';
        }

        return $label;
    }

    /** "Tue, Dec 2, 2026 · around 2:00 PM" - what the client asked for. */
    public function preferredLabel(): ?string
    {
        if (!$this->preferred_date) {
            return null;
        }

        $label = $this->preferred_date->format('D, M j, Y');

        if ($this->preferred_time) {
            $label .= ' · around ' . \Illuminate\Support\Carbon::parse($this->preferred_time)->format('g:i A');
        }

        return $label;
    }

    /** May this user open the details of this booking? */
    public function canBeViewedBy(User $u): bool
    {
        return $u->hasPermission('bookings.view_all')
            || ($u->hasPermission('bookings.view_own') && (int) $this->client_id === $u->id)
            || ($u->hasPermission('bookings.view_assigned') && $this->mechanic_id !== null && (int) $this->mechanic_id === $u->id)
            || ($u->hasPermission('bookings.view_open') && $this->isOpenFor($u));
    }

    /** "Tue, Dec 2, 2026 - 9:00 AM to 11:00 AM", or null when the mechanic has not scheduled the job yet. */
    public function scheduleLabel(): ?string
    {
        if (!$this->scheduled_date) {
            return null;
        }

        $label = $this->scheduled_date->format('D, M j, Y');

        if ($this->scheduled_from) {
            $label .= ' · ' . \Illuminate\Support\Carbon::parse($this->scheduled_from)->format('g:i A');

            if ($this->scheduled_to) {
                $label .= ' – ' . \Illuminate\Support\Carbon::parse($this->scheduled_to)->format('g:i A');

                if ($this->windowMinutes()[1] > 1440) {
                    $label .= ' (next day)';
                }
            }
        }

        return $label;
    }

    /**
     * Queue position of this booking in its mechanic's list of active work (first come, first served).
     * Returns null when there is no mechanic yet or the job is finished/cancelled.
     *
     * @return array{position: int, ahead: int, total: int}|null
     */
    public function queueInfo(): ?array
    {
        if (!$this->mechanic_id || $this->trashed() || !in_array($this->status, self::ACTIVE_STATUSES, true)) {
            return null;
        }

        $queue = static::where('mechanic_id', $this->mechanic_id)->whereIn('status', self::ACTIVE_STATUSES);

        $ahead = (clone $queue)->where('id', '<', $this->id)->count();

        return ['position' => $ahead + 1, 'ahead' => $ahead, 'total' => (clone $queue)->count()];
    }
}
