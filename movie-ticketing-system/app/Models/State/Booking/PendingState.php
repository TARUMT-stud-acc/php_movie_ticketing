<?php

namespace App\Models\state\booking;

use App\Models\Booking;

class PendingState implements BookingState
{
    public function proceed(Booking $booking): void
    {
        // Move to succeeded (e.g. after successful payment)
        $booking->setState(new SucceededState());
    }

    public function cancel(Booking $booking): void
    {
        // Move to canceled
        $booking->setState(new CanceledState());
    }

    public function complete(Booking $booking): void
    {
        // Direct completion is not allowed from pending
        throw new \Exception("Cannot complete a pending booking without proceeding.");
    }

    public function getStatus(): string
    {
        return 'pending';
    }
}

