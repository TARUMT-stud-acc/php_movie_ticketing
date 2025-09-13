<?php

namespace App\Services\States;

use App\Models\Showtime;
use Carbon\Carbon;

class UpcomingShowtimeState implements ShowtimeStateInterface
{
    public function getStatus(): string
    {
        return 'upcoming';
    }

    public function canModify(): bool
    {
        return true;
    }

    public function canCancel(): bool
    {
        return true;
    }

    public function getDisplayColor(): string
    {
        return '#3A86FF'; // Blue
    }

    public function getNextState(Showtime $showtime): ?ShowtimeStateInterface
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $showDateTime = Carbon::parse($showtime->date . ' ' . $showtime->startTime, 'Asia/Kuala_Lumpur');

        // If current time is at or after start time, move to playing state
        if ($now->greaterThanOrEqualTo($showDateTime)) {
            return new PlayingShowtimeState();
        }

        return null; // Stay in current state
    }

    public function handleStateChange(Showtime $showtime): void
    {
        // Update movie status to upcoming if not already
        if ($showtime->movie && $showtime->movie->status !== 'upcoming') {
            // Only update if movie has no current playing showtimes
            $hasPlayingShowtimes = $showtime->movie->showtimes()
                ->whereDate('date', now('Asia/Kuala_Lumpur')->toDateString())
                ->where('startTime', '<=', now('Asia/Kuala_Lumpur')->toTimeString())
                ->where('endTime', '>', now('Asia/Kuala_Lumpur')->toTimeString())
                ->exists();

            if (!$hasPlayingShowtimes) {
                $showtime->movie->update(['status' => 'upcoming']);
            }
        }
    }
}