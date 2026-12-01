{{--
    Preferred date (calendar with the mechanic's days off greyed out) + preferred time.
    Vars: $booking (optional), $mechanicSelector (CSS selector of the mechanic <select>) OR $mechanicId (fixed mechanic)
--}}
@once
    <script src="{{ asset('js/preferred-date.js') }}"></script>
@endonce
<div data-preferred
     data-url="{{ route('mechanics.days_off', '__ID__') }}"
     @if(!empty($mechanicSelector)) data-mechanic="{{ $mechanicSelector }}" @endif
     data-mechanic-id="{{ $mechanicId ?? '' }}"
     data-graveyard="{{ json_encode(\App\Models\Booking::graveyardIntervals()) }}">

    <label class="form-label">Preferred date <small class="text-muted">(optional)</small></label>
    <input type="text" name="preferred_date" autocomplete="off" class="form-control d-none"
           value="{{ old('preferred_date', ($booking ?? null)?->preferred_date?->toDateString()) }}">
    <div class="small fw-bold mt-1" data-selected></div>
    <button type="button" class="btn btn-sm btn-link p-0" data-clear>Clear date</button>
    <div class="form-text text-danger" data-note></div>

    <label class="form-label mt-3">Preferred time <small class="text-muted">(optional)</small></label>
    <input type="time" name="preferred_time" class="form-control w-auto"
           value="{{ old('preferred_time', ($booking ?? null)?->preferred_time ? substr($booking->preferred_time, 0, 5) : '') }}">
    <div class="form-text" data-night></div>
    <div class="form-text">This is only what you would like - the mechanic confirms the final day and time. Work at night (graveyard hours) may cost extra.</div>
</div>
