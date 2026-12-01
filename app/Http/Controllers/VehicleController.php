<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesVehicles;
use App\Models\Vehicle;
use Illuminate\Http\Request;

/** "My Vehicles" - a user manages only their own vehicles. */
class VehicleController extends Controller
{
    use ManagesVehicles;

    private function base(): string
    {
        return route('vehicles.index');
    }

    public function index(Request $request) { return $this->vIndex($request, auth()->user(), $this->base()); }

    public function create() { return $this->vCreate(auth()->user(), $this->base()); }

    public function store(Request $request) { return $this->vStore($request, auth()->user(), $this->base()); }

    public function edit(Vehicle $vehicle) { return $this->vEdit(auth()->user(), $vehicle, $this->base()); }

    public function update(Request $request, Vehicle $vehicle)
    {
        return $this->vUpdate($request, auth()->user(), $vehicle, $this->base());
    }

    public function destroy(Vehicle $vehicle) { return $this->vDestroy(auth()->user(), $vehicle, $this->base()); }

    public function restore(Vehicle $vehicle) { return $this->vRestore(auth()->user(), $vehicle, $this->base()); }
}
