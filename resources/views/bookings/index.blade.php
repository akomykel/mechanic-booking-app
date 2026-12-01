@extends('layouts.app')
@php
    $user = auth()->user();
    $canEdit = $user->hasPermission('bookings.edit');
    $canDelete = $user->hasPermission('bookings.delete');
    $canAccept = $user->hasPermission('bookings.accept');
    $canStatus = $user->hasPermission('bookings.update_status');
    $canRate = $user->hasPermission('bookings.rate');
    $canCreate = $user->hasPermission('bookings.create', 'bookings.create_for_others');
    $isTrash = $tab === 'trash';
    $showAddress = $tab === 'open' || $user->hasPermission('bookings.view_assigned', 'bookings.view_open');
    $showSchedule = !in_array($tab, ['open', 'trash'], true);
    // clients also see their request order while their job has no schedule yet
    $showOrder = $tab === 'mine' && $user->hasPermission('bookings.view_own');
@endphp
@section('title', 'Bookings')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ $user->hasPermission('bookings.view_all') ? 'Booking Management' : 'Booking Requests' }}</h3>
    @if($canCreate)
        <a href="{{ route('bookings.create') }}" class="btn btn-primary">+ New Booking Request</a>
    @endif
</div>

@include('bookings._tabs')

@if($tab === 'open')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <div class="alert alert-info py-2 small mb-0">
            Client requests waiting for a mechanic. Use the <strong>priority</strong>, the <strong>distance</strong> and the
            <strong>route fit</strong> (how close the request is to jobs you already have) to decide what to accept.
            Distances in the table are straight-line; the map and the Details page show the road distance and driving time.
        </div>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('bookings.index', ['tab' => 'open']) }}" class="btn {{ $sort === 'nearest' ? 'btn-primary' : 'btn-outline-primary' }}">Nearest to me</a>
            <a href="{{ route('bookings.index', ['tab' => 'open', 'sort' => 'route']) }}" class="btn {{ $sort === 'route' ? 'btn-primary' : 'btn-outline-primary' }}">Best fit for my route</a>
            <a href="{{ route('bookings.index', ['tab' => 'open', 'sort' => 'priority']) }}" class="btn {{ $sort === 'priority' ? 'btn-primary' : 'btn-outline-primary' }}">Highest priority</a>
        </div>
    </div>
@elseif($isTrash)
    <div class="alert alert-secondary py-2 small">Deleted bookings are only hidden - nothing is erased. Click <strong>Restore</strong> to bring one back.</div>
@endif

@if($tab === 'open')
    <div class="card shadow-sm mb-3"><div class="card-header fw-bold">Map of open requests
        <small class="text-muted fw-normal">- H = you, numbers = requests (red urgent, orange high, blue normal, grey low), grey dots = your own jobs. Click a pin for details.</small></div>
    <div class="card-body">
        @include('partials.map', ['id' => 'openmap', 'points' => $mapPoints, 'missing' => $mapMissing, 'height' => 380])
    </div></div>
@endif

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover mb-0 align-middle table-stack">
    <thead class="table-light">
        <tr>
            <th>#</th>
            @if($tab === 'open')<th>Distance</th><th>Route fit</th>@endif
            <th>Priority</th>
            <th>Mechanic Name</th><th>Client Name</th>
            @if($showAddress)<th>Client Address</th>@endif
            <th>Vehicle</th><th>Plate #</th><th>Problem</th><th>Status</th><th>Preferred</th>
            @if($showSchedule)<th>Schedule</th><th>Fee</th>@endif
            <th>Rating</th><th>Created By</th><th>{{ $isTrash ? 'Deleted on' : 'Date' }}</th><th style="min-width: 230px">Actions</th>
        </tr>
    </thead>
    <tbody>
    @forelse($bookings as $b)
        @php
            $isMyJob = $b->mechanic_id !== null && (int) $b->mechanic_id === $user->id;
            $isMyRequest = (int) $b->client_id === $user->id;
            $q = ($showOrder && !$b->scheduled_date) ? $b->queueInfo() : null;
            $hint = $b->route_hint ?? null;
        @endphp
        <tr>
            <td>{{ $b->id }}</td>
            @if($tab === 'open')
                <td><span class="badge {{ $b->proximity['exact'] ? 'bg-primary' : 'bg-info text-dark' }}">{{ $b->proximity['label'] }}</span>
                    @if($b->proximity['exact'])<small class="d-block text-muted">straight-line</small>@endif</td>
                <td>
                    @if($hint)
                        <span class="badge {{ ['near' => 'bg-success', 'city' => 'bg-primary', 'far' => 'bg-secondary'][$hint['fit']] }}">
                            {{ ['near' => 'On your route', 'city' => 'Same city', 'far' => 'Far from your jobs'][$hint['fit']] }}</span>
                        <small class="text-muted d-block">near job #{{ $hint['job_id'] }} · {{ $hint['label'] }}</small>
                    @else
                        <small class="text-muted">no active jobs yet</small>
                    @endif
                </td>
            @endif
            <td>@include('partials.priority', ['value' => $b->priority])</td>
            <td>
                @if($b->mechanic)
                    {{ $b->mechanic->full_name }}@if($b->status === 'pending') <small class="text-muted">(requested)</small>@endif
                @else
                    <span class="text-muted">Unassigned</span>
                @endif
            </td>
            <td>{{ $b->client->full_name }}</td>
            @if($showAddress)<td style="max-width: 200px">{{ $b->client->address }}</td>@endif
            <td>{{ $b->vehicle->full_label }}</td>
            <td>{{ $b->vehicle->plate_number }}</td>
            <td style="max-width: 200px">{{ \Illuminate\Support\Str::limit($b->problem, 60) }}</td>
            <td><span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $b->status)) }}</span></td>
            <td>
                @if($b->preferredLabel())
                    <small>{{ $b->preferredLabel() }}</small>
                    @if($b->i_am_off ?? false)<span class="badge bg-danger d-block mt-1">Your day off</span>@endif
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            @if($showSchedule)
                <td>
                    @if($b->scheduleLabel())
                        <span class="badge bg-success">Scheduled</span>
                        <small class="d-block">{{ $b->scheduleLabel() }}</small>
                        @if($b->isGraveyard())<span class="badge bg-dark">🌙 graveyard</span>@endif
                        @if($b->rescheduled_count > 0)<small class="text-muted">rescheduled {{ $b->rescheduled_count }}×</small>@endif
                    @elseif($q)
                        <small class="text-muted">Not scheduled yet<br>request order #{{ $q['position'] }} (may change)</small>
                    @elseif(in_array($b->status, ['accepted', 'in_progress'], true))
                        <small class="text-muted">Not scheduled yet</small>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td>@if($b->feeLabel())<small>{{ $b->feeLabel() }}</small>@else<span class="text-muted">—</span>@endif</td>
            @endif
            <td>@if($b->rating) @include('partials.stars', ['value' => $b->rating]) @else <span class="text-muted">—</span> @endif</td>
            <td>{{ $b->creator?->full_name ?? '—' }}</td>
            <td>{{ ($isTrash ? $b->deleted_at : $b->created_at)->format('M d, Y') }}</td>
            <td>
                <div class="d-flex flex-wrap gap-1">
                @if($isTrash)
                    <form method="POST" action="{{ route('bookings.restore', $b) }}" onsubmit="return confirm('Restore this booking?')">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-success">Restore</button>
                    </form>
                @else
                    <a href="{{ route('bookings.show', $b) }}" class="btn btn-sm btn-outline-primary">Details</a>

                    @if($canAccept && $b->isOpenFor($user) && ($b->i_am_off ?? false))
                        <button class="btn btn-sm btn-secondary" disabled title="This request is for a day you are off">Accept</button>
                    @elseif($canAccept && $b->isOpenFor($user))
                        <form method="POST" action="{{ route('bookings.accept', $b) }}" onsubmit="return confirm('Accept this request?')">
                            @csrf
                            <button class="btn btn-sm btn-success">Accept</button>
                        </form>
                    @endif

                    @if($canStatus && $isMyJob && $b->status !== 'pending' && !$b->rating)
                        <form method="POST" action="{{ route('bookings.status', $b) }}" class="d-flex gap-1">
                            @csrf @method('PATCH')
                            <select name="status" class="form-select form-select-sm" style="width: auto">
                                @foreach(\App\Models\Booking::MECHANIC_STATUSES as $s)
                                    <option value="{{ $s }}" @selected($b->status === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-primary">Save</button>
                        </form>
                    @endif

                    @if($canRate && $isMyRequest && $b->status === 'completed' && $b->mechanic_id && !$b->rating)
                        <a href="{{ route('bookings.show', $b) }}#rate" class="btn btn-sm btn-warning">Rate mechanic</a>
                    @endif

                    @if($canEdit)
                        <a href="{{ route('bookings.edit', $b) }}" class="btn btn-sm btn-warning">Edit</a>
                    @endif
                    @if($canDelete)
                        <form method="POST" action="{{ route('bookings.destroy', $b) }}" onsubmit="return confirm('Delete this booking? You can restore it later from the Deleted tab.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    @endif
                @endif
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="18" class="text-center text-muted py-4">
            {{ $tab === 'open' ? 'No open requests right now.' : ($isTrash ? 'No deleted bookings.' : 'No booking requests yet.') }}</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $bookings->links('pagination::bootstrap-5') }}</div>
@endsection
