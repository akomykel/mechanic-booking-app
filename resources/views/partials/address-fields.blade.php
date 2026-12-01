@php
    $a = $user ?? null;
    $suggest = \App\Support\Address::suggestions();
@endphp
<h6 class="mb-2">Address <small class="text-muted">(all 4 parts are required)</small></h6>
<div class="row">
    <div class="col-12 mb-3"><label class="form-label">Street / House No.</label>
        <input name="street" value="{{ old('street', $a->street ?? '') }}" class="form-control" maxlength="150"
               placeholder="e.g. 123 Rizal Street" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Barangay</label>
        <input name="barangay" list="dl-barangay" value="{{ old('barangay', $a->barangay ?? '') }}" class="form-control" maxlength="100"
               placeholder="e.g. Talomo" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">City / Municipality</label>
        <input name="city" list="dl-city" value="{{ old('city', $a->city ?? '') }}" class="form-control" maxlength="100"
               placeholder="e.g. Davao City" required></div>
    <div class="col-12 mb-3"><label class="form-label">Province</label>
        <input name="province" list="dl-province" value="{{ old('province', $a->province ?? '') }}" class="form-control" maxlength="100"
               placeholder="e.g. Davao del Sur" required>
        <div class="form-text">Used to match mechanics and clients who are near each other. Please pick a suggestion when one appears so everybody spells places the same way.</div></div>
</div>
<datalist id="dl-barangay">@foreach($suggest['barangay'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-city">@foreach($suggest['city'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-province">@foreach($suggest['province'] as $v)<option value="{{ $v }}">@endforeach</datalist>
