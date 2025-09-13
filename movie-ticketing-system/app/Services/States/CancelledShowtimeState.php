<?php
namespace App\Services\States;

use App\Models\Showtime;

class CancelledShowtimeState implements ShowtimeStateInterface
{
    public function getStatus(): string
    {
        return 'cancelled';
    }

    public function canModify(): bool
    {
        return false;
    }

    public function canCancel(): bool
    {
        return false;
    }

    public function getDisplayColor(): string
    {
        return '#8338EC'; // Purple
    }

    public function getNextState(Showtime $showtime): ?ShowtimeStateInterface
    {
        return null; // Cancelled is final state
    }

    public function handleStateChange(Showtime $showtime): void
    {
        // Update hall status back to available
        if ($showtime->hall) {
            $showtime->hall->update([
                'real_time_status' => 'available',
                'real_time_notes' => 'Available for booking'
            ]);
        }
    }
}