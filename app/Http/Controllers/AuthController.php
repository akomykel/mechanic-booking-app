<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserType;
use App\Models\Vehicle;
use App\Support\Address;
use App\Support\Geocoder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (!$user->isActive() || !$user->userType || !$user->userType->isActive()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => 'Your account is inactive. Please contact the administrator.'])
                    ->onlyInput('email');
            }

            $request->session()->regenerate();
            return redirect()->route('dashboard');
        }

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    // Public registration always creates a CLIENT account (with the first vehicle and a complete address).
    public function register(Request $request)
    {
        if (!UserType::system('client')->isActive()) {
            return back()->withErrors(['email' => 'Registration is currently closed.']);
        }

        $data = $request->validate([
            'lastname' => 'required|string|max:100',
            'firstname' => 'required|string|max:100',
            'contact_number' => 'required|string|max:30',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
        ] + Address::rules() + Vehicle::rules(), [
            'email.unique' => 'This email is already used (it may belong to a deleted account - ask an administrator to restore it).',
        ] + Vehicle::messages());

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'lastname' => $data['lastname'],
                'firstname' => $data['firstname'],
                'street' => $data['street'],
                'barangay' => $data['barangay'],
                'city' => $data['city'],
                'province' => $data['province'],
                'contact_number' => $data['contact_number'],
                'email' => $data['email'],
                'password' => $data['password'],
                'user_type_id' => UserType::idFor('client'),
                'status' => 'active',
            ]);

            // The client's first vehicle is registered together with the account.
            $user->vehicles()->create([
                'vehicle_type' => $data['vehicle_type'],
                'year' => $data['year'],
                'make' => $data['make'],
                'model' => $data['model'],
                'plate_number' => $data['plate_number'],
            ]);

            return $user;
        });

        Geocoder::fillUser($user);   // finds the map location from the address (silently skipped if offline)

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
