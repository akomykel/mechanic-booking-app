@php $editing = isset($user); @endphp
<div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">Lastname</label>
        <input name="lastname" value="{{ old('lastname', $user->lastname ?? '') }}" class="form-control" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Firstname</label>
        <input name="firstname" value="{{ old('firstname', $user->firstname ?? '') }}" class="form-control" required></div>
</div>
@include('partials.address-fields')
<div class="mb-3"><label class="form-label">Contact Number</label>
    <input name="contact_number" value="{{ old('contact_number', $user->contact_number ?? '') }}" class="form-control" required></div>
<div class="mb-3"><label class="form-label">Email</label>
    <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="form-control" required></div>
<div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">User Type</label>
        <select name="user_type_id" class="form-select" required>
            <option value="">-- Select user type --</option>
            @foreach($types as $t)
                <option value="{{ $t->id }}" data-slug="{{ $t->slug }}"
                    @selected((string) old('user_type_id', $user->user_type_id ?? '') === (string) $t->id)>
                    {{ $t->name }}{{ $t->status === 'inactive' ? ' (inactive)' : '' }}</option>
            @endforeach
        </select></div>
    <div class="col-md-6 mb-3"><label class="form-label">Status</label>
        <select name="status" class="form-select" required>
            @foreach(\App\Models\User::STATUSES as $st)
                <option value="{{ $st }}" @selected(old('status', $user->status ?? 'active') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <div class="form-text">Inactive users cannot log in.</div></div>
</div>
@if($editing)<p class="text-muted small">Leave the password blank to keep the current password.</p>@endif
<div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" @required(!$editing)></div>
    <div class="col-md-6 mb-3"><label class="form-label">Confirm Password</label>
        <input type="password" name="password_confirmation" class="form-control" @required(!$editing)></div>
</div>

@if(!$editing)
    <div id="vehicle-section" class="border rounded p-3 mb-3 bg-light">
        <h6 class="mb-3">Vehicle Details <small class="text-muted">(Clients only)</small></h6>
        @include('vehicles._fields')
    </div>
    <script>
        (function () {
            const typeSel = document.querySelector('[name=user_type_id]');
            const section = document.getElementById('vehicle-section');
            function toggle() {
                const opt = typeSel.options[typeSel.selectedIndex];
                const isClient = !!opt && opt.dataset.slug === 'client';
                section.style.display = isClient ? '' : 'none';
                // disabled fields are not submitted and do not trigger "required"
                section.querySelectorAll('input, select').forEach(el => el.disabled = !isClient);
            }
            typeSel.addEventListener('change', toggle);
            toggle();
        })();
    </script>
@elseif($user->ownsVehicles())
    <div class="alert alert-info py-2">
        Vehicles of this client are managed separately:
        <a href="{{ route('users.vehicles.index', $user) }}">Manage Vehicles ({{ $user->vehicles()->count() }})</a>
    </div>
@endif
