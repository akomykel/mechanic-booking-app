<?php

namespace App\Http\Controllers;

use App\Models\Booking;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = auth()->user()->notifications()->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function readAll()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    /** Mark one as read and jump to the booking it is about. */
    public function open(string $id)
    {
        $user = auth()->user();
        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();

        $booking = Booking::find($notification->data['booking_id'] ?? 0);

        if ($booking && $booking->canBeViewedBy($user)) {
            return redirect()->route('bookings.show', $booking);
        }

        return redirect()->route('notifications.index');
    }
}
