<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Sends users without a complete address (street, barangay, city, province) to their profile first. */
class EnsureAddressComplete
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && !$user->hasCompleteAddress() && !$request->routeIs('profile.*', 'logout')) {
            return redirect()->route('profile.edit')
                ->with('error', 'Please complete your address (street, barangay, city and province) to continue.');
        }

        return $next($request);
    }
}
