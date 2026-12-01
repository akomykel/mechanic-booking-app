@extends('layouts.app')
@section('title', 'Profile')
@section('content')
<h3 class="mb-3">Profile / Settings</h3>
@unless($user->hasCompleteAddress())
    <div class="alert alert-warning">Your address is incomplete. Please fill in the street, barangay, city and province, then save to continue using the app.</div>
@endunless
<div class="card shadow-sm" style="max-width: 640px;"><div class="card-body">
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PUT')
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Lastname</label>
                <input name="lastname" value="{{ old('lastname', $user->lastname) }}" class="form-control" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Firstname</label>
                <input name="firstname" value="{{ old('firstname', $user->firstname) }}" class="form-control" required></div>
        </div>
        @include('partials.address-fields')
        <div class="mb-3"><label class="form-label">Contact Number</label>
            <input name="contact_number" value="{{ old('contact_number', $user->contact_number) }}" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required></div>
        <hr>
        <h6>Map location <small class="text-muted">(optional - gives exact distances)</small></h6>
        <p class="text-muted small">Your location is found automatically from your address. You can fine-tune it here: <strong>click the map or drag the red pin</strong> to your exact spot.
            When both the mechanic and the client have a location, distances use it and the maps show the road route.</p>
        <div class="row">
            <div class="col-md-6 mb-2"><label class="form-label">Latitude</label>
                <input name="latitude" id="latitude" value="{{ old('latitude', $user->latitude) }}" class="form-control" placeholder="e.g. 7.0731"></div>
            <div class="col-md-6 mb-2"><label class="form-label">Longitude</label>
                <input name="longitude" id="longitude" value="{{ old('longitude', $user->longitude) }}" class="form-control" placeholder="e.g. 125.6128"></div>
        </div>
        @include('partials.mapkit')
        <div id="pickmap" style="height: 300px" class="rounded border mb-2"></div>
        <div class="mb-3 d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="useGps">📍 Use my current location</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="useAddress">🔎 Find from my address</button>
            <button type="button" class="btn btn-sm btn-outline-danger" id="clearLoc">Clear</button>
        </div>
        <hr>
        <p class="text-muted small">Leave the password fields blank to keep your current password.</p>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">New Password</label>
                <input type="password" name="password" class="form-control"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Confirm New Password</label>
                <input type="password" name="password_confirmation" class="form-control"></div>
        </div>
        <button class="btn btn-primary">Save Changes</button>
    </form>
</div></div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const lat = document.getElementById('latitude');
        const lng = document.getElementById('longitude');
        let handle = null;

        const num = (el) => { const v = parseFloat(el.value); return isNaN(v) ? null : v; };
        const sync = () => { if (handle && num(lat) !== null && num(lng) !== null) handle.setPick(num(lat), num(lng)); };

        MapKit.render('pickmap', {
            points: [],
            pick: { lat: num(lat), lng: num(lng), onChange: (a, b) => { lat.value = a.toFixed(7); lng.value = b.toFixed(7); } },
        }).then((h) => { handle = h; });

        lat.addEventListener('change', sync);
        lng.addEventListener('change', sync);

        document.getElementById('useGps').addEventListener('click', () => {
            if (!navigator.geolocation) return alert('Your browser does not support location.');
            navigator.geolocation.getCurrentPosition(
                (p) => { lat.value = p.coords.latitude.toFixed(7); lng.value = p.coords.longitude.toFixed(7); sync(); },
                () => alert('Could not get your location. Allow location access in the browser, or use the other buttons.')
            );
        });

        document.getElementById('useAddress').addEventListener('click', async () => {
            const body = new FormData();
            ['street', 'barangay', 'city', 'province'].forEach((n) => body.append(n, document.querySelector('[name=' + n + ']').value));
            try {
                const res = await fetch(@json(route('profile.geocode')), {
                    method: 'POST', body,
                    headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                });
                const d = await res.json();
                if (!d.found) return alert('The address was not found on the map. Fill in all four address boxes, or click the map to place the pin yourself.');
                lat.value = Number(d.lat).toFixed(7);
                lng.value = Number(d.lng).toFixed(7);
                sync();
                if (d.precision === 'city') alert('Only the city was found, so the pin is approximate. Please drag it to your exact spot.');
            } catch (e) {
                alert('Could not reach the map service. Check your internet connection.');
            }
        });

        document.getElementById('clearLoc').addEventListener('click', () => {
            lat.value = ''; lng.value = '';
            if (handle) handle.clearPick();
        });
    });
</script>
@endsection
