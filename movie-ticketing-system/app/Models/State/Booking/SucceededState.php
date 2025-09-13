<?php

namespace App\Models\state\booking;

use App\Models\Booking;

class SucceededState implements BookingState
{
    public function proceed(Booking $booking): void
    {
        // Already succeeded, no further proceeding
    }

    public function cancel(Booking $booking): void
    {
        throw new \Exception("Cannot cancel a succeeded booking.");
    }

    public function complete(Booking $booking): void
    {
        // Already completed
    }

    public function getStatus(): string
    {
        return 'Completed';
    }
}
