<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;

/** Shared vehicle CRUD logic used by the "My Vehicles" and admin "Manage Vehicles" controllers. */
trait ManagesVehicles
{
    protected function vIndex(Request $request, User $owner, string $base)
    {
        $trashed = $request->boolean('trashed');

        $query = $owner->vehicles()->withCount('bookings')->latest();
        if ($trashed) {
            $query->onlyTrashed();
        }

        $vehicles = $query->get();
        $trashedCount = $owner->vehicles()->onlyTrashed()->count();

        return view('vehicles.index', compact('vehicles', 'owner', 'base', 'trashed', 'trashedCount'));
    }

    protected function vCreate(User $owner, string $base)
    {
        return view('vehicles.create', compact('owner', 'base'));
    }

    protected function vStore(Request $request, User $owner, string $base)
    {
        $owner->vehicles()->create($request->validate(Vehicle::rules(), Vehicle::messages()));

        return redirect($base)->with('success', 'Vehicle added.');
    }

    protected function vEdit(User $owner, Vehicle $vehicle, string $base)
    {
        abort_unless($vehicle->user_id === $owner->id, 404);

        return view('vehicles.edit', compact('owner', 'vehicle', 'base'));
    }

    protected function vUpdate(Request $request, User $owner, Vehicle $vehicle, string $base)
    {
        abort_unless($vehicle->user_id === $owner->id, 404);

        $vehicle->update($request->validate(Vehicle::rules($vehicle->id), Vehicle::messages()));

        return redirect($base)->with('success', 'Vehicle updated.');
    }

    protected function vDestroy(User $owner, Vehicle $vehicle, string $base)
    {
        abort_unless($vehicle->user_id === $owner->id, 404);

        if ($vehicle->bookings()->whereIn('status', Booking::ACTIVE_STATUSES)->exists()) {
            return back()->with('error', 'This vehicle has an active booking (pending, accepted or in progress) and cannot be deleted yet.');
        }

        $vehicle->delete();   // soft delete - old bookings keep showing the vehicle

        return redirect($base)->with('success', 'Vehicle deleted. You can restore it from the "Deleted" list.');
    }

    protected function vRestore(User $owner, Vehicle $vehicle, string $base)
    {
        abort_unless($vehicle->user_id === $owner->id, 404);

        $vehicle->restore();

        return redirect($base)->with('success', 'Vehicle restored.');
    }
}
