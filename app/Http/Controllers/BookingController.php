<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Models\UserType;
use App\Models\Vehicle;
use App\Notifications\BookingNotice;
use App\Support\Proximity;
use App\Support\RoutePlanner;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

/**
 * ONE controller, ONE table (bookings), ONE form. What each person can do depends on the
 * permissions of their user type (set under User Types -> Edit).
 * Deleting a booking is a SOFT delete: it is hidden but can be restored from the "Deleted" tab.
 */
class BookingController extends Controller
{
    private const WITH = ['client', 'mechanic', 'vehicle', 'creator'];

    private function me(): User
    {
        return auth()->user();
    }

    /** Send an in-app notification (never to the person who did the action themselves). */
    private function notify(?User $to, Booking $booking, string $message): void
    {
        if ($to && $to->id !== $this->me()->id) {
            $to->notify(new BookingNotice($booking->id, $message));
        }
    }

    /** The tabs of the list page that this user is allowed to see. */
    private function tabsFor(User $u): array
    {
        $tabs = [];

        if ($u->hasPermission('bookings.view_all')) {
            $tabs['all'] = 'All Bookings';
        }
        if ($u->hasPermission('bookings.view_open')) {
            $tabs['open'] = 'Open Requests';
        }

        $own = $u->hasPermission('bookings.view_own');
        $assigned = $u->hasPermission('bookings.view_assigned');

        if ($assigned) {
            $tabs['route'] = 'My Route';
        }
        if ($own || $assigned) {
            $tabs['mine'] = $own && $assigned ? 'My Bookings' : ($assigned ? 'My Jobs' : 'My Requests');
        }

        if ($u->hasPermission('bookings.delete')) {
            $tabs['trash'] = 'Deleted';
        }

        return $tabs;
    }

    /** Is the chosen mechanic off on the client's preferred date? Returns a message or null. */
    private function dayOffProblem($mechanicId, ?string $date): ?string
    {
        if (!$mechanicId || !$date) {
            return null;
        }

        $mechanic = User::find($mechanicId);

        if ($mechanic && $mechanic->isOffOn($date)) {
            return $mechanic->full_name . ' is off on ' . \Illuminate\Support\Carbon::parse($date)->format('D, M j, Y')
                . ' - please choose another date or another mechanic.';
        }

        return null;
    }

    /** One pin for the maps, or null when the user has no saved location. */
    private function point(?User $u, string $label, string $kind, string $title, array $extra = []): ?array
    {
        if (!$u || $u->latitude === null || $u->longitude === null) {
            return null;
        }

        return ['lat' => (float) $u->latitude, 'lng' => (float) $u->longitude, 'label' => $label, 'kind' => $kind, 'title' => $title] + $extra;
    }

    /** The mechanic's committed jobs: accepted or in progress. */
    private function committedJobs(User $user)
    {
        return Booking::with(self::WITH)
            ->where('mechanic_id', $user->id)
            ->whereIn('status', ['accepted', 'in_progress'])
            ->get();
    }

    /**
     * "Does this request fit the route I already have?"  Finds the committed job that is closest to the
     * request's client and says how close it is.
     *
     * @return array{km: float, label: string, exact: bool, job_id: int, fit: string}|null
     */
    private function routeHint(Booking $booking, $committed): ?array
    {
        $best = null;

        foreach ($committed as $job) {
            if ($job->id === $booking->id) {
                continue;
            }

            $p = Proximity::between($booking->client, $job->client);

            if (!$best || $p['km'] < $best['km']) {
                $best = $p + ['job_id' => $job->id];
            }
        }

        if (!$best) {
            return null;
        }

        return $best + ['fit' => $best['km'] <= 2 ? 'near' : ($best['km'] <= 10 ? 'city' : 'far')];
    }

    // ------------------------------------------------------------------ list

    public function index(Request $request)
    {
        $user = $this->me();
        $tabs = $this->tabsFor($user);
        abort_if(empty($tabs), 403);

        $tab = $request->query('tab');
        if (!isset($tabs[$tab])) {
            $tab = array_key_first($tabs);
        }

        $sort = null;

        if ($tab === 'route') {
            // Suggested order of the mechanic's committed jobs (see App\Support\RoutePlanner)
            $plan = RoutePlanner::plan($user, $this->committedJobs($user));

            // Map: your address (H) and the stops in order (1, 2, 3 ...) joined by a road route
            $mapPoints = array_filter([$this->point($user, 'H', 'mechanic', 'Start: your address', ['route' => true])]);
            $mapMissing = $mapPoints ? [] : ['your own address (save your location in Profile / Settings)'];

            foreach ($plan as $i => $stop) {
                $b = $stop['booking'];
                $n = $i + 1;

                $p = $this->point($b->client, (string) $n, 'stop', "Stop {$n} · #{$b->id} {$b->client->full_name}", [
                    'route' => true,
                    'color' => Booking::PRIORITY_COLORS[$b->priority] ?? null,
                    'html' => '<strong>Stop ' . $n . ' · #' . $b->id . '</strong><br>' . e($b->client->full_name) . '<br>' . e($b->client->address)
                        . '<br><a href="' . route('bookings.show', $b) . '">Details</a>',
                ]);

                if ($p) {
                    $mapPoints[] = $p;
                } else {
                    $mapMissing[] = $b->client->full_name;
                }
            }

            return view('bookings.route', ['plan' => $plan, 'tabs' => $tabs, 'tab' => $tab,
                'mapPoints' => array_values($mapPoints), 'mapMissing' => $mapMissing]);
        }

        if ($tab === 'open') {
            // nearest (default): nearest to me first | priority: most important first | route: best fit for my current jobs first
            $sort = in_array($request->query('sort'), ['priority', 'route'], true) ? $request->query('sort') : 'nearest';
            $committed = $this->committedJobs($user);
            $myOff = $user->hasPermission('days_off.manage')
                ? $user->offDates(now()->toDateString(), now()->addDays(365)->toDateString())
                : [];

            $key = fn ($b) => match ($sort) {
                'priority' => [$b->priorityRank(), $b->proximity['km'], $b->id],
                'route' => [$b->route_hint['km'] ?? 999.0, $b->proximity['km'], $b->priorityRank(), $b->id],
                default => [$b->proximity['km'], $b->priorityRank(), $b->id],
            };

            $rows = Booking::with(self::WITH)->openFor($user)->get()
                ->each(function ($b) use ($user, $committed, $myOff) {
                    $b->setAttribute('i_am_off', $b->preferred_date && in_array($b->preferred_date->toDateString(), $myOff, true));
                    $b->setAttribute('proximity', Proximity::between($user, $b->client));
                    $b->setAttribute('route_hint', $this->routeHint($b, $committed));
                })
                ->sort(fn ($a, $b) => $key($a) <=> $key($b))
                ->values();

            // Map of ALL open requests (coloured by priority) + your own accepted jobs in grey
            $mapPoints = array_filter([$this->point($user, 'H', 'mechanic', 'Your address')]);
            $mapMissing = [];

            foreach ($rows->take(60) as $b) {
                $p = $this->point($b->client, (string) $b->id, 'request', "#{$b->id} {$b->client->full_name}", [
                    'color' => Booking::PRIORITY_COLORS[$b->priority] ?? null,
                    'html' => '<strong>#' . $b->id . ' · ' . e(Booking::PRIORITIES[$b->priority]) . ' priority</strong><br>'
                        . e($b->client->full_name) . '<br>' . e($b->client->address) . '<br>' . e($b->proximity['label'])
                        . '<br><a href="' . route('bookings.show', $b) . '">Details / Accept</a>',
                ]);

                if ($p) {
                    $mapPoints[] = $p;
                } else {
                    $mapMissing[] = '#' . $b->id;
                }
            }

            foreach ($committed as $job) {
                if ($p = $this->point($job->client, (string) $job->id, 'job', "Your job #{$job->id} {$job->client->full_name}", [
                    'html' => '<strong>Your job #' . $job->id . '</strong><br>' . e($job->client->full_name) . '<br>' . e($job->client->address),
                ])) {
                    $mapPoints[] = $p;
                }
            }

            $mapPoints = array_values($mapPoints);

            $perPage = 10;
            $page = LengthAwarePaginator::resolveCurrentPage();
            $bookings = new LengthAwarePaginator(
                $rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } elseif ($tab === 'all') {
            $bookings = Booking::with(self::WITH)->latest()->paginate(10)->withQueryString();
        } elseif ($tab === 'trash') {
            $bookings = Booking::onlyTrashed()->with(self::WITH)->latest('deleted_at')->paginate(10)->withQueryString();
        } else { // mine
            $bookings = Booking::with(self::WITH)->latest()
                ->where(function ($w) use ($user) {
                    if ($user->hasPermission('bookings.view_own')) {
                        $w->orWhere('client_id', $user->id);
                    }
                    if ($user->hasPermission('bookings.view_assigned')) {
                        $w->orWhere('mechanic_id', $user->id);
                    }
                })
                ->paginate(10)->withQueryString();
        }

        return view('bookings.index', [
            'bookings' => $bookings, 'tabs' => $tabs, 'tab' => $tab, 'sort' => $sort,
            'mapPoints' => $mapPoints ?? [], 'mapMissing' => $mapMissing ?? [],
        ]);
    }

    // --------------------------------------------------------------- details

    public function show(Booking $booking)
    {
        $me = $this->me();
        abort_unless($booking->canBeViewedBy($me), 403);

        $booking->load(self::WITH);

        // Distance: from the viewer (if they work on requests), otherwise from the assigned mechanic
        $reference = $me->hasPermission('bookings.view_open', 'bookings.view_assigned') ? $me : $booking->mechanic;
        $proximity = $reference ? Proximity::between($reference, $booking->client) : null;

        $mechanicRating = $booking->mechanic?->ratingSummary();
        $queue = $booking->queueInfo();

        // For a mechanic looking at an open request: does it fit the jobs they already have?
        $routeHint = null;
        $committedCount = 0;
        if ($booking->isOpenFor($me) && $me->hasPermission('bookings.view_open', 'bookings.accept')) {
            $committed = $this->committedJobs($me);
            $committedCount = $committed->count();
            $routeHint = $this->routeHint($booking, $committed);
        }

        // The client may switch mechanic / open the request to everybody while it is still pending
        $canChange = (int) $booking->client_id === $me->id
            && $booking->status === 'pending'
            && $me->hasPermission('bookings.change_mechanic');

        $mechanics = $canChange
            ? User::ofRole('mechanic')->withRating()->withQueue()->where('status', 'active')->orderBy('lastname')->get()
            : collect();

        $canSchedule = $me->hasPermission('bookings.schedule')
            && $booking->mechanic_id !== null && (int) $booking->mechanic_id === $me->id
            && in_array($booking->status, ['accepted', 'in_progress'], true);

        // Map: mechanic -> client with the road route (your other active jobs in grey, when you are looking at an open request)
        $mapPoints = [];
        $mapNotes = [];

        if ($reference) {
            $label = $reference->id === $me->id ? 'You' : $reference->full_name;
            $p = $this->point($reference, 'M', 'mechanic', 'Mechanic: ' . $label, ['route' => true]);
            if ($p) {
                $mapPoints[] = $p;
            } else {
                $mapNotes[] = ($reference->id === $me->id ? 'Your' : $reference->full_name . "'s") . ' map location is not saved yet.';
            }
        }

        $p = $this->point($booking->client, 'C', 'client', 'Client: ' . $booking->client->full_name, ['route' => true]);
        if ($p) {
            $mapPoints[] = $p;
        } else {
            $mapNotes[] = $booking->client->full_name . ' has no saved map location yet.';
        }

        if (isset($committed)) {
            foreach ($committed as $job) {
                if ($jp = $this->point($job->client, (string) $job->id, 'job', "Your job #{$job->id} {$job->client->full_name}")) {
                    $mapPoints[] = $jp;
                }
            }
        }

        $canFee = $me->hasPermission('bookings.set_fee')
            && $booking->mechanic_id !== null && (int) $booking->mechanic_id === $me->id
            && in_array($booking->status, ['accepted', 'in_progress'], true);

        $iAmOff = $booking->preferred_date && $me->hasPermission('days_off.manage') && $me->isOffOn($booking->preferred_date);

        return view('bookings.show', compact(
            'booking', 'proximity', 'mechanicRating', 'queue', 'routeHint', 'committedCount',
            'canChange', 'mechanics', 'canSchedule', 'mapPoints', 'mapNotes', 'canFee', 'iAmOff'
        ));
    }

    // ----------------------------------------------------- the ONE booking form

    private function rules(Request $request, int $clientId, bool $forOthers, bool $creating): array
    {
        // only live (not soft-deleted) users, and for new bookings only ACTIVE ones
        $mechanicRule = Rule::exists('users', 'id')->where(function ($q) use ($creating) {
            $q->where('user_type_id', UserType::idFor('mechanic'))->whereNull('deleted_at');
            if ($creating) {
                $q->where('status', 'active');
            }
        });

        // A mechanic is optional while the request is open, but required once the job is accepted / in progress / done.
        $needsMechanic = $forOthers && !in_array($request->input('status'), ['pending', 'cancelled'], true);

        $rules = [
            'mechanic_id' => [Rule::requiredIf($needsMechanic), 'nullable', $mechanicRule],
            // the vehicle must belong to the chosen client
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where(fn ($q) => $q->where('user_id', $clientId)->whereNull('deleted_at'))],
            'problem' => 'required|string',
            'priority' => ['required', Rule::in(array_keys(Booking::PRIORITIES))],
            'preferred_date' => array_filter(['nullable', 'date_format:Y-m-d', $creating ? 'after_or_equal:today' : null]),
            'preferred_time' => 'nullable|date_format:H:i',
        ];

        if ($forOthers) {
            $rules['client_id'] = ['required', $creating
                ? Rule::exists('users', 'id')->where(fn ($q) => $q->where('user_type_id', UserType::idFor('client'))->where('status', 'active')->whereNull('deleted_at'))
                : Rule::exists('users', 'id')->whereNull('deleted_at')];
            $rules['status'] = 'required|in:' . implode(',', Booking::STATUSES);
        }

        return $rules;
    }

    private function formData(?Booking $booking = null): array
    {
        $user = $this->me();
        // Editing is always done "on behalf of" someone, so editing behaves like create_for_others.
        $forOthers = $booking !== null || $user->hasPermission('bookings.create_for_others');

        $activeOrCurrent = fn ($currentId) => fn ($q) => $q->where('status', 'active')->orWhere('id', $currentId);

        $vehicles = Vehicle::orderBy('year', 'desc');
        if (!$forOthers) {
            $vehicles->where('user_id', $user->id);   // without "for others", only their own vehicles
        }

        return [
            'booking' => $booking,
            'forOthers' => $forOthers,
            'clients' => $forOthers
                ? User::ofRole('client')->where($activeOrCurrent($booking?->client_id))->orderBy('lastname')->get()
                : collect(),
            'mechanics' => User::ofRole('mechanic')->withRating()->withQueue()
                ->where($activeOrCurrent($booking?->mechanic_id))->orderBy('lastname')->get(),
            'vehicleOptions' => $vehicles->get()->map(fn ($v) => [
                'id' => $v->id,
                'client' => $v->user_id,
                'label' => $v->full_label . ' - ' . $v->plate_number,
            ])->values()->all(),
            'statuses' => Booking::STATUSES,
        ];
    }

    public function create()
    {
        return view('bookings.form', $this->formData());
    }

    public function store(Request $request)
    {
        $user = $this->me();
        $forOthers = $user->hasPermission('bookings.create_for_others');

        // Without "create for others" the booking is always for the logged-in user (cannot be tampered with).
        $clientId = $forOthers ? (int) $request->input('client_id') : $user->id;

        $data = $request->validate($this->rules($request, $clientId, $forOthers, true));

        $data['mechanic_id'] = $data['mechanic_id'] ?? null;

        // the client's calendar already greys out the mechanic's days off - this is the server-side check
        if ($problem = $this->dayOffProblem($data['mechanic_id'], $data['preferred_date'] ?? null)) {
            return back()->withInput()->withErrors(['preferred_date' => $problem]);
        }

        $data['client_id'] = $clientId;
        $data['status'] = $forOthers ? $data['status'] : 'pending';
        $data['created_by'] = $user->id;                 // who created the booking

        if ($data['mechanic_id'] && !in_array($data['status'], ['pending', 'cancelled'], true)) {
            $data['accepted_at'] = now();
        }

        $booking = Booking::create($data)->load(['client', 'mechanic']);

        $message = 'Booking request saved.';

        if ($booking->mechanic_id && $booking->status === 'pending') {
            $message .= ' ' . $this->queueSentence($booking, $booking->queueInfo())
                . ' Open the request details if you want to switch mechanic or open it to all mechanics.';

            $this->notify($booking->mechanic, $booking,
                "New request #{$booking->id} ({$booking->priority} priority) from {$booking->client->full_name} was sent to you.");
        }

        return redirect()->route('bookings.index')->with('success', $message);
    }

    /** What we tell the client about the order - and why it can change. */
    private function queueSentence(Booking $booking, array $queue): string
    {
        $ahead = $queue['ahead'] === 0 ? 'nobody is ahead of you' : $queue['ahead'] . ' request(s) ahead of you';

        return "Your request is #{$queue['position']} in {$booking->mechanic->full_name}'s order ({$ahead}). "
            . 'The mechanic will set a day and time for it - jobs close to each other are grouped to save travel, so the order may change. '
            . "You'll get a notification as soon as it is scheduled.";
    }

    public function edit(Booking $booking)
    {
        return view('bookings.form', $this->formData($booking));
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate($this->rules($request, (int) $request->input('client_id'), true, false));

        $data['mechanic_id'] = $data['mechanic_id'] ?? null;

        if ($problem = $this->dayOffProblem($data['mechanic_id'], $data['preferred_date'] ?? null)) {
            return back()->withInput()->withErrors(['preferred_date' => $problem]);
        }

        if ($data['mechanic_id'] && !in_array($data['status'], ['pending', 'cancelled'], true) && !$booking->accepted_at) {
            $data['accepted_at'] = now();
        }

        $booking->update($data);   // created_by is intentionally left unchanged

        return redirect()->route('bookings.index')->with('success', 'Booking updated.');
    }

    /** Soft delete: hidden from the lists, but kept in the database and restorable from the "Deleted" tab. */
    public function destroy(Booking $booking)
    {
        $booking->delete();

        return redirect()->route('bookings.index')->with('success', 'Booking deleted. You can restore it from the "Deleted" tab.');
    }

    public function restore(Booking $booking)
    {
        $booking->restore();

        return redirect()->route('bookings.index', ['tab' => 'trash'])->with('success', 'Booking #' . $booking->id . ' restored.');
    }

    // ------------------------------------------------------ mechanic actions

    /** ACCEPT an open request (from the list row or from the details page). */
    public function accept(Booking $booking)
    {
        $user = $this->me();

        // the client asked for a specific day - a mechanic who is off that day cannot take the job
        if ($booking->preferred_date && $user->isOffOn($booking->preferred_date)) {
            return back()->with('error', 'This request is for ' . $booking->preferred_date->format('D, M j, Y') . ', which is your day off.');
        }

        // One atomic UPDATE, so if two mechanics click at the same moment only the first one wins.
        $accepted = Booking::where('id', $booking->id)
            ->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('mechanic_id')->orWhere('mechanic_id', $user->id))
            ->update([
                'mechanic_id' => $user->id,
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

        if (!$accepted) {
            return back()->with('error', 'Sorry, this request is no longer available (it may have been accepted by someone else, or the client changed it).');
        }

        $this->notify($booking->client, $booking,
            "{$user->full_name} accepted your request #{$booking->id}. A day and time will be set soon.");

        return back()->with('success', 'You accepted request #' . $booking->id . '. You can now see the client\'s contact number - and set a schedule for it.');
    }

    /** Update the status of a job assigned to the logged-in user. */
    public function updateStatus(Request $request, Booking $booking)
    {
        abort_unless($booking->mechanic_id !== null && (int) $booking->mechanic_id === $this->me()->id, 403);

        if ($booking->rating !== null) {
            return back()->with('error', 'This job has already been rated by the client, so its status can no longer be changed.');
        }

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', Booking::MECHANIC_STATUSES),
        ]);

        $changed = $booking->status !== $data['status'];
        $booking->update($data);

        if ($changed) {
            $text = ucfirst(str_replace('_', ' ', $data['status']));
            $this->notify($booking->client, $booking,
                "Your request #{$booking->id} is now: {$text}." . ($data['status'] === 'completed' ? ' Please rate the service!' : ''));
        }

        return back()->with('success', 'Booking status updated.');
    }

    // ----------------------------------------------------------- scheduling

    private function scheduleRules(): array
    {
        return [
            'scheduled_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'scheduled_from' => 'required|date_format:H:i',
            'scheduled_to' => 'required|date_format:H:i',   // an end at/before the start means the job runs past midnight
        ];
    }

    /**
     * Why can't the mechanic take this window? Returns a message, or null when the window is free.
     * $exclude = ids of the job(s) being (re)scheduled, which must not clash with their own old time.
     */
    private function scheduleProblem(int $mechanicId, string $date, int $startMin, int $endMin, array $exclude): ?string
    {
        if (User::find($mechanicId)?->isOffOn($date)) {
            return \Illuminate\Support\Carbon::parse($date)->format('D, M j') . ' is marked as your day off. Remove the day off first, or pick another day.';
        }

        if (\Illuminate\Support\Carbon::parse($date . ' ' . Booking::hhmm($startMin))->isPast()) {
            return Booking::clock($startMin) . ' on ' . \Illuminate\Support\Carbon::parse($date)->format('M j') . ' has already passed.';
        }

        $clash = Booking::conflicts($mechanicId, $date, $startMin, $endMin, $exclude)->first();

        if ($clash) {
            return 'That time is not available - you already have job #' . $clash->id . ' (' . $clash->client->full_name . ') from '
                . Booking::clock($clash->win_start) . ' to ' . Booking::clock($clash->win_end) . ' on that day.';
        }

        return null;
    }

    /** The slot picker on the schedule forms asks this: which times is the logged-in mechanic already busy on a day? */
    public function availability(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'exclude' => 'nullable|string',
        ]);

        $exclude = array_values(array_filter(array_map('intval', explode(',', (string) ($data['exclude'] ?? '')))));

        $me = $this->me();
        $off = $me->isOffOn($data['date']);

        // minutes are counted from midnight of the chosen day (negative = started the evening before, above 1440 = tomorrow)
        $busy = Booking::busyFor($me->id, $data['date'], $exclude)->map(fn ($b) => [
            's' => (int) $b->win_start,
            'e' => (int) $b->win_end,
            'label' => '#' . $b->id . ' ' . $b->client->full_name,
        ])->values();

        return response()->json([
            'busy' => $busy,
            'day_off' => $off,
            'day_off_reason' => $off ? $me->dayOffReason($data['date']) : null,
            'now_minutes' => $data['date'] === now()->toDateString() ? now()->hour * 60 + now()->minute : null,
        ]);
    }

    /** Set (array) or clear (null) the schedule of one job, count reschedules, and tell the client. */
    private function applySchedule(Booking $booking, ?array $data): void
    {
        $old = $booking->scheduleLabel();

        $booking->fill([
            'scheduled_date' => $data['scheduled_date'] ?? null,
            'scheduled_from' => $data['scheduled_from'] ?? null,
            'scheduled_to' => $data['scheduled_to'] ?? null,
        ]);

        $new = $booking->scheduleLabel();

        if ($old !== null && $new !== null && $old !== $new) {
            $booking->rescheduled_count = $booking->rescheduled_count + 1;
        }

        $booking->save();

        $booking->loadMissing('client');

        $night = $booking->isGraveyard() ? ' 🌙 (graveyard hours - a night surcharge may apply)' : '';

        $this->notify($booking->client, $booking, match (true) {
            $new === null => "The schedule of your request #{$booking->id} was cleared. The mechanic will set a new time.",
            $old === null => "Your request #{$booking->id} is scheduled for {$new}.{$night}",
            default => "Your request #{$booking->id} was rescheduled to {$new}.{$night}",
        });
    }

    private function ownJob(Booking $booking): void
    {
        abort_unless($booking->mechanic_id !== null && (int) $booking->mechanic_id === $this->me()->id, 403);
    }

    /** The mechanic sets (or clears) the day/time window of ONE job. */
    public function schedule(Request $request, Booking $booking)
    {
        $this->ownJob($booking);

        if (!in_array($booking->status, ['accepted', 'in_progress'], true)) {
            return back()->with('error', 'Only accepted or in-progress jobs can be scheduled.');
        }

        if ($request->boolean('clear')) {
            $this->applySchedule($booking, null);

            return back()->with('success', 'Schedule cleared. The client was notified.');
        }

        $data = $request->validate($this->scheduleRules());

        $start = Booking::toMinutes($data['scheduled_from']);
        $to = Booking::toMinutes($data['scheduled_to']);
        $end = $to > $start ? $to : $to + 1440;   // an end at/before the start = the job runs past midnight

        if ($end - $start > 720) {
            return back()->withInput()->withErrors(['scheduled_to' => 'A job can be at most 12 hours long.']);
        }

        $problem = $this->scheduleProblem($this->me()->id, $data['scheduled_date'], $start, $end, [$booking->id]);

        if ($problem) {
            return back()->withInput()->withErrors(['scheduled_from' => $problem]);
        }

        $this->applySchedule($booking, $data);

        $message = 'Schedule saved. The client was notified.';

        if (Booking::touchesGraveyard($start, $end) && $this->me()->hasPermission('bookings.set_fee')) {
            $message .= ' 🌙 This is graveyard time - you can add a night surcharge in the Fee box.';
        }

        return back()->with('success', $message);
    }

    /**
     * Schedule a batch of nearby jobs BACK-TO-BACK: the first starts at the chosen time and each next job
     * starts when the previous one ends (same order as on My Route). All or nothing - if any job would clash
     * with another appointment, nothing is changed.
     */
    public function scheduleBatch(Request $request)
    {
        $data = $request->validate([
            'booking_ids' => 'required|array|min:1',
            'booking_ids.*' => 'integer',
            'scheduled_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'scheduled_from' => 'required|date_format:H:i',
            'duration' => 'required|integer|in:30,45,60,90,120',
        ]);

        $me = $this->me();
        $ids = array_values(array_unique(array_map('intval', $data['booking_ids'])));

        $jobs = Booking::with('client')
            ->whereIn('id', $ids)
            ->where('mechanic_id', $me->id)
            ->where('status', 'accepted')
            ->get()
            ->sortBy(fn ($j) => array_search($j->id, $ids))
            ->values();

        if ($jobs->isEmpty()) {
            return back()->with('error', 'None of those jobs can be scheduled (only your accepted jobs can).');
        }

        if ($me->isOffOn($data['scheduled_date'])) {
            return back()->withInput()->withErrors(['scheduled_from' => 'That day is marked as your day off.']);
        }

        $start = Booking::toMinutes($data['scheduled_from']);
        $windows = [];
        $problems = [];

        foreach ($jobs as $job) {
            $end = $start + (int) $data['duration'];

            if ($end > 24 * 60) {
                $problems[] = "Job #{$job->id} would run past midnight - choose an earlier start or fewer minutes per job.";
                break;
            }

            if ($problem = $this->scheduleProblem($me->id, $data['scheduled_date'], $start, $end, $ids)) {
                $problems[] = "Job #{$job->id} ({$job->client->full_name}) at " . Booking::clock($start) . ' - ' . $problem;
            }

            $windows[$job->id] = [$start, $end];
            $start = $end;
        }

        if ($problems) {
            return back()->withInput()->withErrors(['scheduled_from' => implode(' ', $problems)]);
        }

        foreach ($jobs as $job) {
            [$from, $to] = $windows[$job->id];

            $this->applySchedule($job, [
                'scheduled_date' => $data['scheduled_date'],
                'scheduled_from' => Booking::hhmm($from),
                'scheduled_to' => Booking::hhmm($to),
            ]);
        }

        return back()->with('success', $jobs->count() . ' job(s) scheduled back-to-back from ' . Booking::clock(Booking::toMinutes($data['scheduled_from']))
            . " ({$data['duration']} min each). The clients were notified.");
    }

    // ------------------------------------------------------- client actions

    /**
     * While the request is still pending the client may keep waiting, switch to another mechanic,
     * or open the request to all mechanics (mechanic_id = empty).
     */
    public function reassign(Request $request, Booking $booking)
    {
        abort_unless((int) $booking->client_id === $this->me()->id, 403);

        if ($booking->status !== 'pending') {
            return back()->with('error', 'This request has already been accepted, so the mechanic can no longer be changed.');
        }

        $data = $request->validate([
            'mechanic_id' => ['nullable', Rule::exists('users', 'id')->where(
                fn ($q) => $q->where('user_type_id', UserType::idFor('mechanic'))->where('status', 'active')->whereNull('deleted_at')
            )],
        ]);

        $new = $data['mechanic_id'] ?? null;
        $same = $new === null ? $booking->mechanic_id === null : (int) $new === (int) $booking->mechanic_id;

        if ($same) {
            return back()->with('success', 'No change - your request stays as it is.');
        }

        if ($new !== null && ($problem = $this->dayOffProblem($new, $booking->preferred_date?->toDateString()))) {
            return back()->with('error', $problem);
        }

        $previous = $booking->mechanic;

        // conditional update: it only applies if no mechanic accepted it in the meantime
        $changed = Booking::where('id', $booking->id)->where('status', 'pending')->update(['mechanic_id' => $new]);

        if (!$changed) {
            return back()->with('error', 'A mechanic accepted your request just now, so it could not be changed.');
        }

        $booking = $booking->fresh(['mechanic', 'client']);

        $this->notify($previous, $booking, "{$booking->client->full_name} withdrew request #{$booking->id} from you.");

        if ($new === null) {
            return back()->with('success', 'Your request is now open to ALL mechanics - the first one to accept it gets the job.');
        }

        $this->notify($booking->mechanic, $booking,
            "New request #{$booking->id} ({$booking->priority} priority) from {$booking->client->full_name} was sent to you.");

        return back()->with('success', 'Your request was sent to ' . $booking->mechanic->full_name . '. '
            . $this->queueSentence($booking, $booking->queueInfo()));
    }

    /** The client changes the preferred date/time of a request that is still pending. */
    public function setPreferred(Request $request, Booking $booking)
    {
        abort_unless((int) $booking->client_id === $this->me()->id, 403);

        if ($booking->status !== 'pending') {
            return back()->with('error', 'This request has already been accepted - ask the mechanic about a different day.');
        }

        $data = $request->validate([
            'preferred_date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'preferred_time' => 'nullable|date_format:H:i',
        ]);

        if ($problem = $this->dayOffProblem($booking->mechanic_id, $data['preferred_date'] ?? null)) {
            return back()->withInput()->withErrors(['preferred_date' => $problem]);
        }

        $booking->update([
            'preferred_date' => $data['preferred_date'] ?? null,
            'preferred_time' => $data['preferred_time'] ?? null,
        ]);

        $this->notify($booking->mechanic, $booking->loadMissing('client'),
            "{$booking->client->full_name} changed the preferred date of request #{$booking->id} to " . ($booking->preferredLabel() ?? 'no preference') . '.');

        return back()->with('success', 'Your preferred date and time were updated.');
    }

    /** Which days is this mechanic off? (feeds the client's calendar - greyed-out days) */
    public function mechanicDaysOff(User $user)
    {
        abort_unless($user->role === 'mechanic', 404);

        return response()->json([
            'dates' => $user->offDates(now()->toDateString(), now()->addDays(365)->toDateString()),
        ]);
    }

    // ------------------------------------------------------------------- fee

    /** The mechanic adds or adjusts the fee of an accepted job (service fee + optional night surcharge). */
    public function setFee(Request $request, Booking $booking)
    {
        $this->ownJob($booking);

        if (!in_array($booking->status, ['accepted', 'in_progress'], true)) {
            return back()->with('error', 'The fee can be set while the job is accepted or in progress.');
        }

        $data = $request->validate([
            'fee' => 'nullable|numeric|min:0|max:9999999',
            'night_surcharge' => 'nullable|numeric|min:0|max:9999999',
            'fee_note' => 'nullable|string|max:255',
        ]);

        $old = $booking->feeLabel();

        $booking->update([
            'fee' => $data['fee'] ?? null,
            'night_surcharge' => $data['night_surcharge'] ?? null,
            'fee_note' => $data['fee_note'] ?? null,
        ]);

        $new = $booking->feeLabel();

        if ($old !== $new) {
            $booking->loadMissing('client');

            $this->notify($booking->client, $booking, $new
                ? "The fee for your request #{$booking->id} was " . ($old ? 'updated' : 'set') . ": {$new}." . ($booking->fee_note ? " Note: {$booking->fee_note}" : '')
                : "The fee for your request #{$booking->id} was removed.");
        }

        return back()->with('success', 'Fee saved. The client was notified.');
    }

    /** The client rates the mechanic once the job is completed. */
    public function rate(Request $request, Booking $booking)
    {
        abort_unless((int) $booking->client_id === $this->me()->id, 403);

        if ($booking->status !== 'completed' || !$booking->mechanic_id) {
            return back()->with('error', 'You can rate the mechanic only after the job is completed.');
        }

        if ($booking->rating !== null) {
            return back()->with('error', 'You have already rated this job.');
        }

        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'review' => 'nullable|string|max:500',
        ]);

        $booking->update($data + ['rated_at' => now()]);

        return back()->with('success', 'Thank you! Your rating was submitted.');
    }
}
