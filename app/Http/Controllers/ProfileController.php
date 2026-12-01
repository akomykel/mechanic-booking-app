<?php

namespace App\Http\Controllers;

use App\Support\Address;
use App\Support\Geocoder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'lastname' => 'required|string|max:100',
            'firstname' => 'required|string|max:100',
            'contact_number' => 'required|string|max:30',
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|min:8|confirmed',
        ] + Address::rules());

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        // Keep the map location in step with the address: if the address changed (and the user did not
        // pick a new spot themselves), or there is no location yet, look it up automatically.
        $addressChanged = $user->wasChanged(Address::FIELDS);
        $pinChanged = $user->wasChanged(['latitude', 'longitude']);

        if (($addressChanged && !$pinChanged) || $user->latitude === null) {
            Geocoder::fillUser($user, $addressChanged);
        }

        return redirect()->route('profile.edit')->with('success', 'Profile updated successfully.');
    }

    /** "Find from my address" button on the profile page. */
    public function geocode(Request $request)
    {
        $data = $request->validate(Address::rules());

        $found = Geocoder::lookup($data['street'], $data['barangay'], $data['city'], $data['province'], true);

        return response()->json($found ? ['found' => true] + $found : ['found' => false]);
    }
}
