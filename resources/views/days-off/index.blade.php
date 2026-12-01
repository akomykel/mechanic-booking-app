@extends('layouts.app')
@section('title', 'My Days Off')
@section('content')
<h3 class="mb-3">My Days Off</h3>

<div class="alert alert-info small">
    On your days off <strong>clients cannot pick that day</strong> - it is greyed out on their calendar when they choose you - and you cannot be scheduled or accept
    requests for that day. You are otherwise open 24 hours, so there are no fixed working hours to set.
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm mb-3"><div class="card-header fw-bold">Every week</div>
        <div class="card-body">
            <form method="POST" action="{{ route('days-off.weekly') }}">
                @csrf @method('PUT')
                <div class="row row-cols-2 g-1 mb-3">
                    @foreach(\App\Models\MechanicDayOff::WEEKDAYS as $n => $name)
                        <div class="col"><div class="form-check">
                            <input class="form-check-input" type="checkbox" name="weekdays[]" value="{{ $n }}" id="wd{{ $n }}" @checked(in_array($n, $weekly, true))>
                            <label class="form-check-label" for="wd{{ $n }}">{{ $name }}</label>
                        </div></div>
                    @endforeach
                </div>
                <button class="btn btn-primary">Save weekly days off</button>
                <div class="form-text">For example tick Sunday to be off every Sunday.</div>
            </form>
        </div></div>

        <div class="card shadow-sm"><div class="card-header fw-bold">Add a specific day or a range (e.g. vacation)</div>
        <div class="card-body">
            <form method="POST" action="{{ route('days-off.store') }}" class="row g-2">
                @csrf
                <div class="col-6"><label class="form-label">From</label>
                    <input type="date" name="from" min="{{ now()->toDateString() }}" value="{{ old('from') }}" class="form-control" required></div>
                <div class="col-6"><label class="form-label">To <small class="text-muted">(optional)</small></label>
                    <input type="date" name="to" min="{{ now()->toDateString() }}" value="{{ old('to') }}" class="form-control"></div>
                <div class="col-12"><label class="form-label">Reason <small class="text-muted">(optional, only you see it)</small></label>
                    <input name="reason" maxlength="150" value="{{ old('reason') }}" class="form-control" placeholder="e.g. family trip"></div>
                <div class="col-12"><button class="btn btn-primary">Add day(s) off</button></div>
            </form>
            <div class="form-text mt-2">A day can't be taken off while you still have a scheduled job on it - reschedule that job first.</div>
        </div></div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm"><div class="card-header fw-bold">Upcoming specific days off</div>
        <div class="list-group list-group-flush">
            @forelse($dates as $d)
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <strong>{{ $d->date->format('D, M j, Y') }}</strong>
                        @if($d->reason)<small class="text-muted d-block">{{ $d->reason }}</small>@endif
                    </div>
                    <form method="POST" action="{{ route('days-off.destroy', $d) }}" onsubmit="return confirm('Remove this day off? Clients will be able to pick that day again.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </div>
            @empty
                <div class="list-group-item text-center text-muted py-4">No specific days off.</div>
            @endforelse
        </div></div>
    </div>
</div>
@endsection
