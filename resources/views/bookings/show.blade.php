@extends('layouts.app')
@section('title', 'Booking #' . $booking->id)
@section('content')
@php
    $me = auth()->user();
    $isMyRequest = (int) $booking->client_id === $me->id;
    $isMyJob = $booking->mechanic_id !== null && (int) $booking->mechanic_id === $me->id;
    $canAccept = $me->hasPermission('bookings.accept') && $booking->isOpenFor($me);
    $canStatus = $me->hasPermission('bookings.update_status') && $isMyJob && $booking->status !== 'pending' && !$booking->rating;
    $canRate = $me->hasPermission('bookings.rate') && $isMyRequest && $booking->status === 'completed' && $booking->mechanic_id && !$booking->rating;
    // the client's phone number is shared only with the client, the assigned mechanic and people who see all bookings
    $showContact = $isMyRequest || $isMyJob || $me->hasPermission('bookings.view_all');
    $schedule = $booking->scheduleLabel();
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Booking #{{ $booking->id }}
        <span class="badge bg-secondary fs-6 align-middle">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
        <span class="align-middle">@include('partials.priority', ['value' => $booking->priority])</span>
    </h3>
    <a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Back to list</a>
</div>

@if($canAccept)
    <div class="alert alert-success">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>This request is open. Do you want to take this job?</span>
            @if($iAmOff)
                <span class="badge bg-danger fs-6">The client wants {{ $booking->preferred_date->format('D, M j') }} - your day off</span>
            @else
                <form method="POST" action="{{ route('bookings.accept', $booking) }}" onsubmit="return confirm('Accept this request?')">
                    @csrf
                    <button class="btn btn-success">✔ ACCEPT this request</button>
                </form>
            @endif
        </div>

        {{-- Does it fit the jobs the mechanic already has? --}}
        <hr class="my-2">
        @if($routeHint)
            @if($routeHint['fit'] === 'near')
                <strong>✔ Fits your route:</strong> the client is close to your job #{{ $routeHint['job_id'] }} ({{ $routeHint['label'] }}) - easy to do together.
            @elseif($routeHint['fit'] === 'city')
                <strong>Same city:</strong> the nearest of your {{ $committedCount }} active {{ \Illuminate\Support\Str::plural('job', $committedCount) }} is #{{ $routeHint['job_id'] }} ({{ $routeHint['label'] }}).
            @else
                <strong>⚠ Far from your current jobs:</strong> the nearest one is #{{ $routeHint['job_id'] }} ({{ $routeHint['label'] }}). It would need its own trip.
            @endif
        @else
            <span class="text-muted">You have no accepted jobs yet, so any location works with your route.</span>
        @endif
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100"><div class="card-header fw-bold">Request Details</div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Vehicle</dt>
                <dd class="col-sm-8">{{ $booking->vehicle->full_label }}</dd>

                <dt class="col-sm-4">Plate #</dt>
                <dd class="col-sm-8">{{ $booking->vehicle->plate_number }}</dd>

                <dt class="col-sm-4">Priority</dt>
                <dd class="col-sm-8">@include('partials.priority', ['value' => $booking->priority])
                    <small class="text-muted">{{ \App\Models\Booking::PRIORITY_HINTS[$booking->priority] ?? '' }}</small></dd>

                <dt class="col-sm-4">Preferred</dt>
                <dd class="col-sm-8">{{ $booking->preferredLabel() ?? 'No preference' }}
                    @if($iAmOff)<span class="badge bg-danger">your day off</span>@endif</dd>

                @if($booking->feeLabel())
                    <dt class="col-sm-4">Fee</dt>
                    <dd class="col-sm-8"><strong>{{ $booking->feeLabel() }}</strong>
                        @if($booking->fee_note)<small class="text-muted d-block">{{ $booking->fee_note }}</small>@endif</dd>
                @endif

                <dt class="col-sm-4">Problem</dt>
                <dd class="col-sm-8">{!! nl2br(e($booking->problem)) !!}</dd>

                <dt class="col-sm-4">Created by</dt>
                <dd class="col-sm-8">{{ $booking->creator?->full_name ?? '—' }}</dd>

                <dt class="col-sm-4">Requested on</dt>
                <dd class="col-sm-8">{{ $booking->created_at->format('M d, Y h:i A') }}</dd>

                @if($booking->accepted_at)
                    <dt class="col-sm-4">Accepted on</dt>
                    <dd class="col-sm-8">{{ $booking->accepted_at->format('M d, Y h:i A') }}</dd>
                @endif

                @if($schedule)
                    <dt class="col-sm-4">Scheduled for</dt>
                    <dd class="col-sm-8"><strong>{{ $schedule }}</strong>
                        @if($booking->isGraveyard())<span class="badge bg-dark">🌙 graveyard hours</span>@endif
                        @if($booking->rescheduled_count > 0)<small class="text-muted">(rescheduled {{ $booking->rescheduled_count }}×)</small>@endif</dd>
                @endif
            </dl>

            @if($canStatus)
                <hr>
                <form method="POST" action="{{ route('bookings.status', $booking) }}" class="d-flex gap-2 align-items-center">
                    @csrf @method('PATCH')
                    <label class="mb-0 fw-bold">Update status:</label>
                    <select name="status" class="form-select w-auto">
                        @foreach(\App\Models\Booking::MECHANIC_STATUSES as $s)
                            <option value="{{ $s }}" @selected($booking->status === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary">Save</button>
                </form>
            @endif
        </div></div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-3"><div class="card-header fw-bold">Client</div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Name</dt><dd class="col-sm-8">{{ $booking->client->full_name }}</dd>
                <dt class="col-sm-4">Address</dt><dd class="col-sm-8">{{ $booking->client->address }}</dd>
                @if($proximity)
                    <dt class="col-sm-4">Distance</dt>
                    <dd class="col-sm-8"><span class="badge {{ $proximity['exact'] ? 'bg-primary' : 'bg-info text-dark' }}">{{ $proximity['label'] }}</span>
                        @if($proximity['exact'])<small class="text-muted">straight-line - see the map for the road distance</small>@endif</dd>
                @endif
                <dt class="col-sm-4">Contact #</dt>
                <dd class="col-sm-8">
                    @if($showContact){{ $booking->client->contact_number }}
                    @else<span class="text-muted">Shown after you accept the request</span>@endif
                </dd>
            </dl>
        </div></div>

        <div class="card shadow-sm"><div class="card-header fw-bold">Mechanic</div>
        <div class="card-body">
            @if($booking->mechanic)
                <p class="mb-1"><strong>{{ $booking->mechanic->full_name }}</strong>
                    @if($booking->status === 'pending')<small class="text-muted">(requested, not yet accepted)</small>@endif</p>
                <p class="mb-0">
                    @if($mechanicRating && $mechanicRating['count'])
                        @include('partials.stars', ['value' => $mechanicRating['avg']])
                        {{ number_format($mechanicRating['avg'], 1) }} / 5
                        <span class="text-muted">({{ $mechanicRating['count'] }} {{ \Illuminate\Support\Str::plural('rating', $mechanicRating['count']) }})</span>
                    @else
                        <span class="text-muted">No ratings yet</span>
                    @endif
                </p>
            @else
                <span class="text-muted">Not assigned yet - waiting for a mechanic to accept.</span>
            @endif
        </div></div>
    </div>
</div>

{{-- Map: road route + distance + driving time --}}
<div class="card shadow-sm mt-3"><div class="card-header fw-bold">Map &amp; road distance</div>
<div class="card-body">
    @foreach($mapNotes as $note)<div class="small text-muted mb-1">{{ $note }}</div>@endforeach
    @include('partials.map', ['id' => 'detailmap', 'points' => $mapPoints, 'height' => 320])
</div></div>

{{-- Schedule: what the CLIENT sees, and the form the MECHANIC uses --}}
@if($isMyRequest && $booking->mechanic_id && in_array($booking->status, ['pending', 'accepted', 'in_progress'], true))
    <div class="card shadow-sm mt-3 {{ $schedule ? 'border-success' : 'border-primary' }}"><div class="card-header fw-bold">When will it be done?</div>
    <div class="card-body">
        @if($schedule)
            <p class="mb-1 fs-5">📅 <strong>{{ $schedule }}</strong></p>
            @if($booking->isGraveyard() && !($booking->night_surcharge > 0))
                <p class="small mb-1">🌙 This is graveyard time - the mechanic may add a night surcharge to the fee.</p>
            @endif
            <p class="text-muted small mb-0">Set by {{ $booking->mechanic->full_name }}.
                @if($booking->rescheduled_count > 0) It was rescheduled {{ $booking->rescheduled_count }} time(s). @endif
                You are notified whenever it changes.</p>
        @elseif($booking->status === 'pending')
            <p class="mb-1">{{ $booking->mechanic->full_name }} has not accepted your request yet.</p>
            <p class="mb-0 text-muted small">Once accepted, the mechanic sets a day and time. Meanwhile your place in that mechanic's order is
                <strong>#{{ $queue['position'] }}</strong> ({{ $queue['ahead'] === 0 ? 'nobody ahead of you' : $queue['ahead'] . ' ahead of you' }}) -
                it can change because jobs close to each other are grouped to save travel.</p>
        @elseif($booking->status === 'in_progress')
            <p class="mb-0">🔧 {{ $booking->mechanic->full_name }} is working on your vehicle now.</p>
        @else
            <p class="mb-1">Accepted - <strong>not scheduled yet</strong>. {{ $booking->mechanic->full_name }} will set a day and time soon and you will be notified.</p>
            <p class="mb-0 text-muted small">Request order: #{{ $queue['position'] }} (may change as nearby jobs are grouped).</p>
        @endif

        @if($canChange)
            <hr>
            <p class="fw-bold mb-2">Want to keep waiting, switch, or let anyone take it?</p>
            <form method="POST" action="{{ route('bookings.reassign', $booking) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-8">
                    <select name="mechanic_id" class="form-select">
                        <option value="">Open to ALL mechanics (first to accept gets it)</option>
                        @foreach($mechanics as $m)
                            <option value="{{ $m->id }}" @selected((int) $booking->mechanic_id === $m->id)>
                                {{ $m->full_name }} -
                                {{ $m->rating_count ? '★ ' . number_format($m->avg_rating, 1) : 'no ratings' }} -
                                {{ $m->queue_count }} active {{ \Illuminate\Support\Str::plural('job', $m->queue_count) }}{{ (int) $booking->mechanic_id === $m->id ? ' (current)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><button class="btn btn-primary w-100">Apply change</button></div>
            </form>
            <div class="form-text">To keep waiting for {{ $booking->mechanic->full_name }}, you don't need to do anything.</div>
        @endif
    </div></div>
@elseif($canChange)
    {{-- pending, no mechanic yet: the client may still pick one --}}
    <div class="card shadow-sm mt-3"><div class="card-header fw-bold">Your request is open to all mechanics</div>
    <div class="card-body">
        <p class="mb-2">The first mechanic to accept it gets the job. Prefer a specific mechanic? Pick one:</p>
        <form method="POST" action="{{ route('bookings.reassign', $booking) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-8">
                <select name="mechanic_id" class="form-select" required>
                    <option value="">-- Choose a mechanic --</option>
                    @foreach($mechanics as $m)
                        <option value="{{ $m->id }}">{{ $m->full_name }} -
                            {{ $m->rating_count ? '★ ' . number_format($m->avg_rating, 1) : 'no ratings' }} -
                            {{ $m->queue_count }} active {{ \Illuminate\Support\Str::plural('job', $m->queue_count) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"><button class="btn btn-primary w-100">Request this mechanic</button></div>
        </form>
    </div></div>
@endif

@if($canFee)
    <div class="card shadow-sm mt-3 border-warning"><div class="card-header fw-bold">Fee / payment</div>
    <div class="card-body">
        @if($booking->isGraveyard())
            <div class="alert alert-dark py-2 small">🌙 This job is in <strong>graveyard hours</strong> - consider adding a night surcharge.</div>
        @endif
        <form method="POST" action="{{ route('bookings.fee', $booking) }}" class="row g-2">
            @csrf
            <div class="col-md-4"><label class="form-label">Service fee ({{ config('mechanic.currency') }})</label>
                <input type="number" step="0.01" min="0" name="fee" value="{{ old('fee', $booking->fee) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Night surcharge ({{ config('mechanic.currency') }})</label>
                <input type="number" step="0.01" min="0" name="night_surcharge" value="{{ old('night_surcharge', $booking->night_surcharge) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Note <small class="text-muted">(optional)</small></label>
                <input name="fee_note" maxlength="255" value="{{ old('fee_note', $booking->fee_note) }}" class="form-control" placeholder="e.g. parts not included"></div>
            <div class="col-12">
                <button class="btn btn-warning">Save fee</button>
                <small class="text-muted">The client is notified when the fee is set or changed. You can adjust it until the job is completed. This records the agreed amount - it does not collect payment.</small>
            </div>
        </form>
    </div></div>
@endif

@if($canChange)
    <div class="card shadow-sm mt-3"><div class="card-header fw-bold">Preferred date &amp; time</div>
    <div class="card-body">
        <form method="POST" action="{{ route('bookings.preferred', $booking) }}">
            @csrf
            @include('partials.preferred', ['booking' => $booking, 'mechanicId' => $booking->mechanic_id])
            <button class="btn btn-primary mt-3">Save preferred date &amp; time</button>
        </form>
    </div></div>
@endif

@if($canSchedule)
    @include('partials.schedule-slots')
    <div class="card shadow-sm mt-3 border-primary"><div class="card-header fw-bold">Set the day &amp; time for this job</div>
    <div class="card-body">
        <form method="POST" action="{{ route('bookings.schedule', $booking) }}" class="row g-2 align-items-end"
              data-schedule-form data-availability="{{ route('bookings.availability') }}" data-exclude="{{ $booking->id }}"
              data-graveyard="{{ json_encode(\App\Models\Booking::graveyardIntervals()) }}"
              data-from="{{ old('scheduled_from', $booking->scheduled_from ? substr($booking->scheduled_from, 0, 5) : '') }}"
              data-to="{{ old('scheduled_to', $booking->scheduled_to ? substr($booking->scheduled_to, 0, 5) : '') }}">
            @csrf
            <div class="col-md-3"><label class="form-label">Day</label>
                <input type="date" name="scheduled_date" min="{{ now()->toDateString() }}" value="{{ old('scheduled_date', $booking->scheduled_date?->toDateString()) }}" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">From</label>
                <select name="scheduled_from" class="form-select" required></select></div>
            <div class="col-md-3"><label class="form-label">Until</label>
                <select name="scheduled_to" class="form-select" required></select></div>
            <div class="col-md-3"><button class="btn btn-primary w-100" data-save disabled>Save</button></div>
            <div class="col-12 small text-muted" data-busy></div>
            <div class="col-12 small fw-bold" data-night></div>
        </form>
        @if($schedule)
            <form method="POST" action="{{ route('bookings.schedule', $booking) }}" class="mt-2">
                @csrf <input type="hidden" name="clear" value="1">
                <button class="btn btn-sm btn-outline-danger">Clear schedule</button>
            </form>
        @endif
        <div class="form-text">You are open 24 hours: pick any start time, and an end time after midnight if the job runs overnight (up to 12 hours). Times when you already have another job - or a day off - cannot be chosen. The client is notified when you set or change the schedule.
            <a href="{{ route('bookings.index', ['tab' => 'route']) }}">My Route</a> shows which jobs are close together.</div>
    </div></div>
@endif

{{-- Rating --}}
@if($booking->rating)
    <div class="card shadow-sm mt-3"><div class="card-header fw-bold">Client's rating of the mechanic</div>
    <div class="card-body">
        @include('partials.stars', ['value' => $booking->rating])
        <strong>{{ $booking->rating }} / 5</strong>
        <span class="text-muted small">- rated {{ $booking->rated_at?->format('M d, Y') }}</span>
        @if($booking->review)<p class="mb-0 mt-2">“{{ $booking->review }}”</p>@endif
    </div></div>
@elseif($canRate)
    <div class="card shadow-sm mt-3 border-warning" id="rate"><div class="card-header fw-bold">Rate your mechanic</div>
    <div class="card-body">
        <form method="POST" action="{{ route('bookings.rate', $booking) }}" style="max-width: 520px;">
            @csrf
            <div class="mb-3"><label class="form-label">How was {{ $booking->mechanic->full_name }}'s service?</label>
                <select name="rating" class="form-select" required>
                    <option value="">-- Select a rating --</option>
                    <option value="5">★★★★★ - Excellent</option>
                    <option value="4">★★★★☆ - Good</option>
                    <option value="3">★★★☆☆ - Okay</option>
                    <option value="2">★★☆☆☆ - Poor</option>
                    <option value="1">★☆☆☆☆ - Very poor</option>
                </select></div>
            <div class="mb-3"><label class="form-label">Comment (optional)</label>
                <textarea name="review" rows="3" maxlength="500" class="form-control">{{ old('review') }}</textarea></div>
            <button class="btn btn-warning">Submit rating</button>
            <div class="form-text">A rating can be submitted only once.</div>
        </form>
    </div></div>
@endif
@endsection
