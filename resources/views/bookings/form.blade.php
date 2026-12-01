@extends('layouts.app')
@section('title', $booking ? 'Edit Booking' : 'Booking Request Form')
@section('content')
<h3 class="mb-3">{{ $booking ? 'Edit Booking #' . $booking->id : 'Booking Request Form' }}</h3>

@if(!$forOthers && empty($vehicleOptions))
    <div class="alert alert-warning">
        You have no registered vehicle yet. <a href="{{ route('vehicles.create') }}">Add a vehicle</a> before requesting a booking.
    </div>
@else
<div class="card shadow-sm" style="max-width: 720px;"><div class="card-body">
    <form method="POST" action="{{ $booking ? route('bookings.update', $booking) : route('bookings.store') }}">
        @csrf
        @if($booking) @method('PUT') @endif

        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Client</label>
                @if($forOthers)
                    <select name="client_id" id="client_id" class="form-select" required>
                        <option value="">-- Select client --</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $booking?->client_id) == $c->id)>
                                #{{ $c->id }} - {{ $c->full_name }}</option>
                        @endforeach
                    </select>
                @else
                    {{-- Without "create for others", the booking is always for the logged-in user --}}
                    <input type="hidden" id="client_id" value="{{ auth()->id() }}">
                    <input class="form-control" value="{{ auth()->id() }} - {{ auth()->user()->full_name }}" readonly>
                @endif
            </div>
            <div class="col-md-6 mb-3"><label class="form-label">Mechanic <small class="text-muted">(optional)</small></label>
                <select name="mechanic_id" class="form-select">
                    <option value="">-- Any available mechanic --</option>
                    @foreach($mechanics as $m)
                        <option value="{{ $m->id }}" @selected(old('mechanic_id', $booking?->mechanic_id) == $m->id)>
                            {{ $m->full_name }} -
                            {{ $m->rating_count ? '★ ' . number_format($m->avg_rating, 1) . ' (' . $m->rating_count . ')' : 'no ratings yet' }}
                            - {{ $m->queue_count }} active {{ \Illuminate\Support\Str::plural('job', $m->queue_count) }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Leave blank so any mechanic can accept the request, or pick a preferred mechanic.
                    If you pick one, you will be told your place in that mechanic's order, the mechanic will schedule a day and time for you, and you can still switch mechanic later.</div>
            </div>
        </div>

        <div class="mb-3"><label class="form-label">Vehicle <small class="text-muted">(registered vehicles of the client)</small></label>
            <select name="vehicle_id" id="vehicle_id" class="form-select" required></select>
            @unless($forOthers)
                <div class="form-text">Need another vehicle? <a href="{{ route('vehicles.create') }}">Add one</a>.</div>
            @endunless
        </div>

        <div class="mb-3"><label class="form-label">Problem</label>
            <textarea name="problem" rows="4" class="form-control" placeholder="Describe the problem with the vehicle" required>{{ old('problem', $booking?->problem) }}</textarea></div>

        <div class="mb-3">
            @include('partials.preferred', ['booking' => $booking, 'mechanicSelector' => '[name=mechanic_id]'])
        </div>

        <div class="mb-3"><label class="form-label">Priority</label>
            <select name="priority" class="form-select" required>
                @foreach(\App\Models\Booking::PRIORITIES as $key => $label)
                    <option value="{{ $key }}" @selected(old('priority', $booking?->priority ?? 'normal') === $key)>
                        {{ $label }} - {{ \App\Models\Booking::PRIORITY_HINTS[$key] }}</option>
                @endforeach
            </select>
            <div class="form-text">Helps the mechanic decide whether to accept the job. Choose <em>Urgent</em> only if the vehicle can't be driven or it is a safety issue.</div></div>

        @if($forOthers)
            <div class="mb-3"><label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" @selected(old('status', $booking?->status ?? 'pending') === $s)>
                            {{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                    @endforeach
                </select>
                <div class="form-text">A mechanic must be selected unless the status is Pending or Cancelled.</div></div>
        @endif

        @if($booking)
            <p class="text-muted small">
                Created by <strong>{{ $booking->creator?->full_name ?? 'unknown' }}</strong>
                on {{ $booking->created_at->format('M d, Y h:i A') }}
            </p>
        @else
            <p class="text-muted small">This booking will be recorded as created by you ({{ auth()->user()->full_name }}).</p>
        @endif

        <button class="btn btn-primary">{{ $booking ? 'Update' : 'Submit Request' }}</button>
        <a href="{{ route('bookings.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div></div>

<script>
    (function () {
        const vehicles = @json($vehicleOptions);
        let selected = @json((string) old('vehicle_id', $booking?->vehicle_id));
        const clientEl = document.getElementById('client_id');
        const vehicleSel = document.getElementById('vehicle_id');

        function render() {
            const cid = clientEl.value;
            vehicleSel.innerHTML = '';
            vehicleSel.add(new Option(cid ? '-- Select vehicle --' : '-- Select a client first --', ''));
            vehicles.filter(v => String(v.client) === cid).forEach(v => {
                vehicleSel.add(new Option(v.label, v.id, false, String(v.id) === selected));
            });
        }
        clientEl.addEventListener('change', () => { selected = ''; render(); });
        render();
    })();
</script>
@endif
@endsection
