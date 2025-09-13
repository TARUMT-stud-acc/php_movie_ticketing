<?php

namespace App\Models\state\booking;

use App\Models\Booking;

class CanceledState implements BookingState
{
    public function proceed(Booking $booking): void
    {
        throw new \Exception("Cannot proceed a canceled booking.");
    }

    public function cancel(Booking $booking): void
    {
        // Already canceled, do nothing
    }

    public function complete(Booking $booking): void
    {
        throw new \Exception("Cannot complete a canceled booking.");
    }

    public function getStatus(): string
    {
        return 'canceled';
    }
}
