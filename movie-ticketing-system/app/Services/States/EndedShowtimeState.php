<?php
namespace App\Services\States;

use App\Models\Showtime;
use Carbon\Carbon;

class EndedShowtimeState implements ShowtimeStateInterface
{
    public function getStatus(): string
    {
        return 'ended';
    }

    public function canModify(): bool
    {
        return false; // Cannot modify ended showtime
    }

    public function canCancel(): bool
    {
        return false; // Cannot cancel ended showtime
    }

    public function getDisplayColor(): string
    {
        return '#FF5B66'; // Red
    }

    public function getNextState(Showtime $showtime): ?ShowtimeStateInterface
    {
        return null; // End state, no transitions
    }

    public function handleStateChange(Showtime $showtime): void
    {
        // Update movie status to ended if no more future showtimes
        if ($showtime->movie) {
            $hasFutureShowtimes = $showtime->movie->showtimes()
                ->where(function ($query) {
                    $now = Carbon::now('Asia/Kuala_Lumpur');
                    $query->where('date', '>', $now->toDateString())
                        ->orWhere(function ($q) use ($now) {
                            $q->where('date', $now->toDateString())
                              ->where('startTime', '>', $now->toTimeString());
                        });
                })
                ->exists();

            if (!$hasFutureShowtimes) {
                $showtime->movie->update(['status' => 'ended']);
            }
        }

        // Update hall status back to available (with cleaning interval)
        if ($showtime->hall) {
            $endTime = Carbon::parse($showtime->date . ' ' . $showtime->endTime, 'Asia/Kuala_Lumpur');
            $cleaningEndTime = $endTime->addMinutes(30); // 30 minutes cleaning
            $now = Carbon::now('Asia/Kuala_Lumpur');

            if ($now->lessThan($cleaningEndTime)) {
                $showtime->hall->update([
                    'real_time_status' => 'cleaning',
                    'real_time_notes' => 'Cleaning in progress after show'
                ]);
            } else {
                $showtime->hall->update([
                    'real_time_status' => 'available',
                    'real_time_notes' => 'Available for booking'
                ]);
            }
        }
    }
}
