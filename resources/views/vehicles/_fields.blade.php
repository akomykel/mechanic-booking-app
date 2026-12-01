@php $v = $vehicle ?? null; @endphp
<div class="row">
    <div class="col-md-4 mb-3"><label class="form-label">Vehicle Type</label>
        <select name="vehicle_type" class="form-select" required>
            <option value="">-- Select --</option>
            @foreach(\App\Models\Vehicle::TYPES as $t)
                <option value="{{ $t }}" @selected(old('vehicle_type', $v->vehicle_type ?? '') === $t)>{{ $t }}</option>
            @endforeach
        </select></div>
    <div class="col-md-4 mb-3"><label class="form-label">Year</label>
        <input type="number" name="year" min="1900" max="{{ date('Y') + 1 }}" value="{{ old('year', $v->year ?? '') }}" class="form-control" placeholder="e.g. 2018" required></div>
    <div class="col-md-4 mb-3"><label class="form-label">Plate #</label>
        <input name="plate_number" value="{{ old('plate_number', $v->plate_number ?? '') }}" class="form-control" placeholder="e.g. ABC1234" required></div>
</div>
<div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">Make</label>
        <input name="make" value="{{ old('make', $v->make ?? '') }}" class="form-control" placeholder="e.g. Toyota" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Model</label>
        <input name="model" value="{{ old('model', $v->model ?? '') }}" class="form-control" placeholder="e.g. Vios" required></div>
</div>
