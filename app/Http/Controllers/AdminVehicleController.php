<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesVehicles;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;

/** User Management: manage the vehicles of a user whose type may own vehicles (e.g. Client). */
class AdminVehicleController extends Controller
{
    use ManagesVehicles;

    private function client(User $user): User
    {
        abort_unless($user->ownsVehicles(), 404);   // only users whose type may own vehicles

        return $user;
    }

    private function base(User $user): string
    {
        return route('users.vehicles.index', $user);
    }

    public function index(Request $request, User $user) { return $this->vIndex($request, $this->client($user), $this->base($user)); }

    public function create(User $user) { return $this->vCreate($this->client($user), $this->base($user)); }

    public function store(Request $request, User $user)
    {
        return $this->vStore($request, $this->client($user), $this->base($user));
    }

    public function edit(User $user, Vehicle $vehicle)
    {
        return $this->vEdit($this->client($user), $vehicle, $this->base($user));
    }

    public function update(Request $request, User $user, Vehicle $vehicle)
    {
        return $this->vUpdate($request, $this->client($user), $vehicle, $this->base($user));
    }

    public function destroy(User $user, Vehicle $vehicle)
    {
        return $this->vDestroy($this->client($user), $vehicle, $this->base($user));
    }

    public function restore(User $user, Vehicle $vehicle)
    {
        return $this->vRestore($this->client($user), $vehicle, $this->base($user));
    }
}
