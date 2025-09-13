<?php
namespace App\Services\States;

use App\Models\Showtime;
use Carbon\Carbon;

class PlayingShowtimeState implements ShowtimeStateInterface
{
    public function getStatus(): string
    {
        return 'playing';
    }

    public function canModify(): bool
    {
        return false; // Cannot modify while playing
    }

    public function canCancel(): bool
    {
        return false; // Cannot cancel while playing
    }

    public function getDisplayColor(): string
    {
        return '#06D6A0'; // Green/Mint
    }

    public function getNextState(Showtime $showtime): ?ShowtimeStateInterface
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $endDateTime = Carbon::parse($showtime->date . ' ' . $showtime->endTime, 'Asia/Kuala_Lumpur');

        // If current time is after end time, move to ended state
        if ($now->greaterThan($endDateTime)) {
            return new EndedShowtimeState();
        }

        return null; // Stay in current state
    }

    public function handleStateChange(Showtime $showtime): void
    {
        // Update movie status to showing
        if ($showtime->movie && $showtime->movie->status !== 'showing') {
            $showtime->movie->update(['status' => 'showing']);
        }

        // Update hall status to occupied
        if ($showtime->hall) {
            $showtime->hall->update([
                'real_time_status' => 'occupied',
                'real_time_notes' => "Currently showing: {$showtime->movie->movieTitle}"
            ]);
        }
    }
}