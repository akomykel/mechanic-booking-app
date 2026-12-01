<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isSuper = $user->hasRole('super_admin');
        $stats = [];
        $rating = null;

        if ($user->hasPermission('users.manage')) {
            $stats['Total Users'] = User::count();
            $stats['Mechanics'] = User::ofRole('mechanic')->count();
            $stats['Clients'] = User::ofRole('client')->count();
        }

        if ($user->hasPermission('bookings.view_all')) {
            $stats['Total Bookings'] = Booking::count();
            $stats['Pending Bookings'] = Booking::where('status', 'pending')->count();
        }

        if ($user->hasPermission('bookings.view_open')) {
            $stats['Open Requests'] = Booking::openFor($user)->count();
            $stats['Urgent Open'] = Booking::openFor($user)->where('priority', 'urgent')->count();
        }

        // Personal numbers (not shown for the Super Admin, who is not a mechanic/client)
        if (!$isSuper && $user->hasPermission('bookings.view_assigned')) {
            $stats['In My Queue'] = $user->mechanicBookings()->whereIn('status', Booking::ACTIVE_STATUSES)->count();
            $stats['Need Scheduling'] = $user->mechanicBookings()->where('status', 'accepted')->whereNull('scheduled_date')->count();
            $stats['My Jobs'] = $user->mechanicBookings()->count();
            $stats['In Progress'] = $user->mechanicBookings()->where('status', 'in_progress')->count();
            $stats['Completed Jobs'] = $user->mechanicBookings()->where('status', 'completed')->count();
            $rating = $user->ratingSummary();
        }

        if (!$isSuper && $user->hasPermission('bookings.view_own')) {
            $stats['My Requests'] = $user->clientBookings()->count();
            $stats['Pending'] = $user->clientBookings()->where('status', 'pending')->count();
            $stats['Completed'] = $user->clientBookings()->where('status', 'completed')->count();
        }

        if (!$isSuper && $user->hasPermission('vehicles.own')) {
            $stats['My Vehicles'] = $user->vehicles()->count();
        }

        return view('dashboard', compact('user', 'stats', 'rating'));
    }
}
