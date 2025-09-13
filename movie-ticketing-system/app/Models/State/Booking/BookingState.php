<?php

namespace App\Models\state\booking;

use App\Models\Booking;

interface BookingState
{
    public function proceed(Booking $booking): void;
    public function cancel(Booking $booking): void;
    public function complete(Booking $booking): void;
    public function getStatus(): string;
}
