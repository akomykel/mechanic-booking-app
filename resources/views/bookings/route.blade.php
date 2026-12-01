@extends('layouts.app')
@php
    $user = auth()->user();
    $canSchedule = $user->hasPermission('bookings.schedule');
@endphp
@section('title', 'My Route')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Booking Requests</h3>
</div>

@include('bookings._tabs')

<div class="alert alert-info small">
    <strong>Your accepted jobs in a sensible order</strong> - so jobs that are close to each other are done together instead of zig-zagging across town.
    The job <em>in progress</em> is first, then jobs you already scheduled, then the rest nearest-next (urgent ones first).
    Jobs that are close together form a <strong>batch</strong>: schedule a whole batch <em>back-to-back</em> in one click, or set each job's time yourself.
    Times when you already have another job are greyed out, so two jobs can never overlap.
    Clients see the schedule you set (and are notified), not a queue number.
</div>

@include('partials.schedule-slots')

<div class="card shadow-sm mb-3"><div class="card-header fw-bold">Map - your route in order (H = your address)</div>
<div class="card-body">
    @include('partials.map', ['id' => 'routemap', 'points' => $mapPoints, 'missing' => $mapMissing, 'height' => 380])
</div></div>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table mb-0 align-middle table-stack">
    <thead class="table-light">
        <tr><th>Stop</th><th>Client &amp; address</th><th>From previous stop</th><th>Priority</th><th>Vehicle / problem</th><th>Status</th><th style="min-width: 260px">Schedule</th><th></th></tr>
    </thead>
    <tbody>
    @php $lastBatch = null; @endphp
    @forelse($plan as $i => $stop)
        @php
            $b = $stop['booking'];
            $batchStops = collect($plan)->where('batch', $stop['batch']);
            $batchIds = $batchStops->filter(fn ($s) => $s['booking']->status === 'accepted')->map(fn ($s) => $s['booking']->id)->values();
        @endphp

        @if($stop['batch'] !== $lastBatch)
            @php $lastBatch = $stop['batch']; @endphp
            <tr class="table-secondary">
                <td colspan="8">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <strong>Batch {{ $stop['batch'] }}
                            <small class="text-muted">- {{ $batchStops->count() }} {{ \Illuminate\Support\Str::plural('job', $batchStops->count()) }} close together</small></strong>

                        @if($canSchedule && $batchIds->count() > 1)
                            <form method="POST" action="{{ route('bookings.schedule_batch') }}" class="d-flex flex-wrap gap-1 align-items-center"
                                  data-schedule-form data-mode="batch" data-count="{{ $batchIds->count() }}"
                                  data-graveyard="{{ json_encode(\App\Models\Booking::graveyardIntervals()) }}"
                                  data-availability="{{ route('bookings.availability') }}" data-exclude="{{ $batchIds->implode(',') }}">
                                @csrf
                                @foreach($batchIds as $id)<input type="hidden" name="booking_ids[]" value="{{ $id }}">@endforeach
                                <small>Do the {{ $batchIds->count() }} accepted jobs back-to-back:</small>
                                <input type="date" name="scheduled_date" min="{{ now()->toDateString() }}" class="form-control form-control-sm w-auto" required>
                                <select name="scheduled_from" class="form-select form-select-sm w-auto" required></select>
                                <select name="duration" class="form-select form-select-sm w-auto">
                                    @foreach([30, 45, 60, 90, 120] as $min)<option value="{{ $min }}" @selected($min === 60)>{{ $min }} min each</option>@endforeach
                                </select>
                                <button class="btn btn-sm btn-success" data-save disabled>Schedule batch</button>
                                <div class="w-100 small text-muted" data-busy></div>
                                <div class="w-100 small fw-bold" data-night></div>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endif

        <tr>
            <td><span class="badge bg-dark">{{ $i + 1 }}</span>
                <small class="d-block text-muted">{{ ['ongoing' => 'in progress', 'scheduled' => 'scheduled', 'suggested' => 'suggested'][$stop['kind']] }}</small></td>
            <td>
                <strong>{{ $b->client->full_name }}</strong> <small class="text-muted">· #{{ $b->id }}</small><br>
                <small>{{ $b->client->address }}</small>
            </td>
            <td>
                <span class="badge {{ $stop['leg']['exact'] ? 'bg-primary' : 'bg-info text-dark' }}">{{ $stop['leg']['label'] }}</span>
                @if($stop['first'])<small class="d-block text-muted">from your address</small>@endif
            </td>
            <td>@include('partials.priority', ['value' => $b->priority])</td>
            <td style="max-width: 220px">{{ $b->vehicle->full_label }}<br>
                <small class="text-muted">{{ \Illuminate\Support\Str::limit($b->problem, 60) }}</small></td>
            <td><span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $b->status)) }}</span>
                @if($b->feeLabel())<small class="d-block text-muted">{{ $b->feeLabel() }}</small>@endif</td>
            <td>
                @if($b->scheduleLabel())
                    <span class="badge bg-success">Scheduled</span> <small>{{ $b->scheduleLabel() }}</small>
                    @if($b->isGraveyard())<span class="badge bg-dark">🌙</span>@endif
                    @if($b->rescheduled_count > 0)<small class="text-muted d-block">rescheduled {{ $b->rescheduled_count }}×</small>@endif
                @else
                    <span class="text-muted small">Not scheduled yet</span>
                @endif

                @if($canSchedule)
                    <details class="mt-1">
                        <summary class="small text-primary" style="cursor: pointer">{{ $b->scheduleLabel() ? 'Change / clear' : 'Set day & time' }}</summary>
                        <form method="POST" action="{{ route('bookings.schedule', $b) }}" class="d-flex flex-wrap gap-1 mt-1"
                              data-schedule-form data-availability="{{ route('bookings.availability') }}" data-exclude="{{ $b->id }}"
                              data-graveyard="{{ json_encode(\App\Models\Booking::graveyardIntervals()) }}"
                              data-from="{{ $b->scheduled_from ? substr($b->scheduled_from, 0, 5) : '' }}"
                              data-to="{{ $b->scheduled_to ? substr($b->scheduled_to, 0, 5) : '' }}">
                            @csrf
                            <input type="date" name="scheduled_date" min="{{ now()->toDateString() }}" value="{{ $b->scheduled_date?->toDateString() }}" class="form-control form-control-sm w-auto" required>
                            <select name="scheduled_from" class="form-select form-select-sm w-auto" required></select>
                            <select name="scheduled_to" class="form-select form-select-sm w-auto" required></select>
                            <button class="btn btn-sm btn-primary" data-save disabled>Save</button>
                            <div class="w-100 small text-muted" data-busy></div>
                                <div class="w-100 small fw-bold" data-night></div>
                        </form>
                        @if($b->scheduleLabel())
                            <form method="POST" action="{{ route('bookings.schedule', $b) }}" class="mt-1">
                                @csrf <input type="hidden" name="clear" value="1">
                                <button class="btn btn-sm btn-outline-danger">Clear schedule</button>
                            </form>
                        @endif
                    </details>
                @endif
            </td>
            <td><a href="{{ route('bookings.show', $b) }}" class="btn btn-sm btn-outline-primary">Details</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-4">No accepted jobs yet. Accept requests from <a href="{{ route('bookings.index', ['tab' => 'open']) }}">Open Requests</a> and your route will appear here.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
