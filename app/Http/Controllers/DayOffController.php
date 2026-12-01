<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\MechanicDayOff;
use App\Notifications\BookingNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\CarbonPeriod;

/**
 * "My Days Off": a mechanic blocks specific dates (or a weekday every week).
 * Those days are greyed out on the client's calendar and cannot be scheduled or accepted.
 * Removing a day off deletes it for good (it is a setting, nothing else refers to it).
 */
class DayOffController extends Controller
{
    private const BUSY_STATUSES = ['accepted', 'in_progress'];

    public function index()
    {
        $user = auth()->user();

        $weekly = $user->daysOff()->whereNotNull('weekday')->pluck('weekday')->map(fn ($w) => (int) $w)->all();

        $dates = $user->daysOff()->whereNotNull('date')
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')->get();

        return view('days-off.index', compact('weekly', 'dates'));
    }

    /** Save the "every week" days off (e.g. every Sunday). */
    public function weekly(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'weekdays' => 'nullable|array',
            'weekdays.*' => 'integer|between:0,6',
        ]);

        $new = array_values(array_unique(array_map('intval', $data['weekdays'] ?? [])));
        $current = $user->daysOff()->whereNotNull('weekday')->pluck('weekday')->map(fn ($w) => (int) $w)->all();
        $added = array_values(array_diff($new, $current));

        // you cannot take a weekday off while you still have scheduled jobs on it
        if ($added) {
            $clashes = Booking::where('mechanic_id', $user->id)
                ->whereIn('status', self::BUSY_STATUSES)
                ->whereDate('scheduled_date', '>=', now()->toDateString())
                ->get()
                ->filter(fn ($b) => in_array($b->scheduled_date->dayOfWeek, $added, true));

            if ($clashes->isNotEmpty()) {
                return back()->with('error', 'You still have scheduled jobs on ' . $this->describe($clashes)
                    . '. Reschedule them first, then set the day off.');
            }
        }

        $user->daysOff()->whereNotNull('weekday')->whereNotIn('weekday', $new ?: [-1])->delete();

        foreach ($added as $weekday) {
            $user->daysOff()->create(['weekday' => $weekday]);
        }

        return back()->with('success', 'Weekly days off saved.');
    }

    /** Add one day off, or a range of days (e.g. a vacation). */
    public function store(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'from' => 'required|date_format:Y-m-d|after_or_equal:today',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'reason' => 'nullable|string|max:150',
        ]);

        $from = Carbon::parse($data['from']);
        $to = Carbon::parse($data['to'] ?? $data['from']);

        if ($from->diffInDays($to) > 60) {
            return back()->withInput()->with('error', 'Please add at most 60 days at a time.');
        }

        $dates = collect(CarbonPeriod::create($from, $to))->map(fn ($d) => $d->toDateString())->all();

        // you cannot take a day off while you still have scheduled jobs on it
        $clashes = Booking::where('mechanic_id', $user->id)
            ->whereIn('status', self::BUSY_STATUSES)
            ->whereIn('scheduled_date', $dates)
            ->get();

        if ($clashes->isNotEmpty()) {
            return back()->withInput()->with('error', 'You still have scheduled jobs on ' . $this->describe($clashes)
                . '. Reschedule them first, then set the day off.');
        }

        $toAdd = array_values(array_diff($dates, $user->offDates($from, $to)));   // skip days that are already off

        foreach ($toAdd as $date) {
            $user->daysOff()->create(['date' => $date, 'reason' => $data['reason'] ?? null]);
        }

        // clients who asked THIS mechanic for one of these days are told right away
        Booking::with('client')
            ->where('mechanic_id', $user->id)->where('status', 'pending')
            ->whereIn('preferred_date', $toAdd)
            ->get()
            ->each(fn ($b) => $b->client->notify(new BookingNotice($b->id,
                "{$user->full_name} is off on " . $b->preferred_date->format('D, M j') . ", the date you preferred for request #{$b->id}. "
                . 'Please choose another date or switch mechanic.')));

        return back()->with('success', count($toAdd) . ' day(s) off added. They are now blocked on the clients\' calendar.');
    }

    public function destroy(MechanicDayOff $dayOff)
    {
        abort_unless($dayOff->user_id === auth()->id(), 403);

        $dayOff->delete();

        return back()->with('success', 'Day off removed. Clients can book that day again.');
    }

    private function describe($bookings): string
    {
        return $bookings->take(5)
            ->map(fn ($b) => $b->scheduled_date->format('M j') . ' (job #' . $b->id . ')')
            ->implode(', ');
    }
}
