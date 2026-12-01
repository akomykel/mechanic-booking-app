<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** A short in-app message about a booking (shown under the bell in the menu). */
class BookingNotice extends Notification
{
    public function __construct(public int $bookingId, public string $message)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['booking_id' => $this->bookingId, 'message' => $this->message];
    }
}
