<?php

namespace App\Services;

use App\Models\Showtime;
use App\Services\States\ShowtimeStateInterface;
use App\Services\States\UpcomingShowtimeState;
use App\Services\States\PlayingShowtimeState;
use App\Services\States\EndedShowtimeState;
use App\Services\States\CancelledShowtimeState;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ShowtimeStateManager
{
    public static function getCurrentState(Showtime $showtime): ShowtimeStateInterface
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        
        // Check for cancelled status first
        if (isset($showtime->status) && $showtime->status === 'cancelled') {
            return new CancelledShowtimeState();
        }

        // Parse date and time components separately to avoid parsing issues
        $showDate = Carbon::parse($showtime->date, 'Asia/Kuala_Lumpur')->startOfDay();
        
        // Parse start time by combining date and startTime
        $startTimeParts = explode(':', $showtime->startTime);
        $startDateTime = Carbon::parse($showtime->date, 'Asia/Kuala_Lumpur')
            ->setTime((int)$startTimeParts[0], (int)($startTimeParts[1] ?? 0), (int)($startTimeParts[2] ?? 0));
        
        // Parse end time by combining date and endTime
        $endTimeParts = explode(':', $showtime->endTime);
        $endDateTime = Carbon::parse($showtime->date, 'Asia/Kuala_Lumpur')
            ->setTime((int)$endTimeParts[0], (int)($endTimeParts[1] ?? 0), (int)($endTimeParts[2] ?? 0));

        // If end time is earlier than start time, assume it crosses midnight to next day
        if ($endDateTime->lessThan($startDateTime)) {
            $endDateTime->addDay();
        }

        // Determine state based on current time
        if ($now->lessThan($startDateTime)) {
            return new UpcomingShowtimeState();
        } elseif ($now->between($startDateTime, $endDateTime)) {
            return new PlayingShowtimeState();
        } else {
            return new EndedShowtimeState();
        }
    }

    public static function updateShowtimeStates(): int
    {
        $updatedCount = 0;
        
        try {
            // Get all showtimes that might need state updates
            $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
            $showtimes = Showtime::with(['movie', 'hall'])
                ->whereDate('date', '>=', Carbon::now('Asia/Kuala_Lumpur')->subDays(1))
                ->whereDate('date', '<=', $today)
                ->get();

            foreach ($showtimes as $showtime) {
                $currentState = self::getCurrentState($showtime);
                $nextState = $currentState->getNextState($showtime);

                if ($nextState) {
                    // State transition needed
                    $nextState->handleStateChange($showtime);
                    $updatedCount++;
                    
                    Log::info('Showtime state updated', [
                        'showtime_id' => $showtime->showtimeID,
                        'from_state' => $currentState->getStatus(),
                        'to_state' => $nextState->getStatus()
                    ]);
                }
            }

        } catch (\Exception $e) {
            Log::error('Error updating showtime states', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        return $updatedCount;
    }

    public static function getShowtimeInfo(Showtime $showtime): array
    {
        $state = self::getCurrentState($showtime);
        
        return [
            'status' => $state->getStatus(),
            'can_modify' => $state->canModify(),
            'can_cancel' => $state->canCancel(),
            'display_color' => $state->getDisplayColor(),
            'is_upcoming' => $state instanceof UpcomingShowtimeState,
            'is_playing' => $state instanceof PlayingShowtimeState,
            'is_ended' => $state instanceof EndedShowtimeState,
            'is_cancelled' => $state instanceof CancelledShowtimeState,
        ];
    }

    public function getMovieStatusOnDate(\App\Models\Movie $movie, \Carbon\Carbon $selectedDate): string
    {
        $today = \Carbon\Carbon::now('Asia/Kuala_Lumpur')->startOfDay();

        if ($selectedDate->isBefore($today)) {
            return 'Ended';
        }

        if ($selectedDate->isAfter($today)) {
            return 'Upcoming';
        }

        // Logic for today's date
        $now = \Carbon\Carbon::now('Asia/Kuala_Lumpur');
        
        $showtimesToday = $movie->showtimes()->where('date', $today->toDateString())->get();

        if ($showtimesToday->isEmpty()) {
            return 'Ended'; // No showtimes scheduled for today.
        }

        // Check if any showtime is currently running
        $isOnShow = $showtimesToday->some(function ($showtime) use ($now) {
            $startTime = \Carbon\Carbon::parse($showtime->date->format('Y-m-d') . ' ' . $showtime->startTime, 'Asia/Kuala_Lumpur');
            $endTime = \Carbon\Carbon::parse($showtime->date->format('Y-m-d') . ' ' . $showtime->endTime, 'Asia/Kuala_Lumpur');
            return $now->between($startTime, $endTime);
        });

        if ($isOnShow) {
            return 'On Show';
        }

        // Check if there are any upcoming showtimes for the rest of the day
        $hasUpcoming = $showtimesToday->some(function ($showtime) use ($now) {
            $startTime = \Carbon\Carbon::parse($showtime->date->format('Y-m-d') . ' ' . $showtime->startTime, 'Asia/Kuala_Lumpur');
            return $now->isBefore($startTime);
        });

        if ($hasUpcoming) {
            return 'Upcoming';
        }
        
        // If no showtimes are currently on show or upcoming, they must have all ended for the day.
        return 'Ended';
    }

    /**
     * Determines the status of an individual showtime based on the selected date.
     */
    public function getShowtimeStatus(\App\Models\Showtime $showtime, \Carbon\Carbon $selectedDate): string
    {
        $today = \Carbon\Carbon::now('Asia/Kuala_Lumpur')->startOfDay();

        if ($selectedDate->isBefore($today)) {
            return 'Ended';
        }

        if ($selectedDate->isAfter($today)) {
            return 'Upcoming';
        }

        // Real-time logic for today's date
        $now = \Carbon\Carbon::now('Asia/Kuala_Lumpur');
        $startTime = \Carbon\Carbon::parse($showtime->date->format('Y-m-d') . ' ' . $showtime->startTime, 'Asia/Kuala_Lumpur');
        $endTime = \Carbon\Carbon::parse($showtime->date->format('Y-m-d') . ' ' . $showtime->endTime, 'Asia/Kuala_Lumpur');

        if ($now->between($startTime, $endTime)) {
            return 'On Show';
        }

        if ($now->isBefore($startTime)) {
            return 'Upcoming';
        }

        return 'Ended';
    }

    /**
     * Get showtimes for a specific cinema through hall relationships
     */
    public static function getShowtimesByCinema(int $cinemaId, string $date = null): \Illuminate\Database\Eloquent\Collection
    {
        $query = Showtime::with(['movie', 'hall'])
            ->whereHas('hall', function ($q) use ($cinemaId) {
                $q->where('cinemaID', $cinemaId);
            });

        if ($date) {
            $query->where('date', $date);
        }

        return $query->orderBy('date')->orderBy('startTime')->get();
    }

    /**
     * Get current running showtimes for a specific cinema
     */
    public static function getCurrentShowtimesByCinema(int $cinemaId): \Illuminate\Database\Eloquent\Collection
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        return Showtime::with(['movie', 'hall'])
            ->whereHas('hall', function ($q) use ($cinemaId) {
                $q->where('cinemaID', $cinemaId);
            })
            ->where('date', $today)
            ->where('startTime', '<=', $currentTime)
            ->where('endTime', '>', $currentTime)
            ->orderBy('endTime')
            ->get();
    }

    /**
     * Get upcoming showtimes for a specific cinema
     */
    public static function getUpcomingShowtimesByCinema(int $cinemaId, string $date = null): \Illuminate\Database\Eloquent\Collection
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $targetDate = $date ? Carbon::parse($date) : $now;
        
        $query = Showtime::with(['movie', 'hall'])
            ->whereHas('hall', function ($q) use ($cinemaId) {
                $q->where('cinemaID', $cinemaId);
            });

        if ($targetDate->isToday()) {
            $query->where('date', $targetDate->toDateString())
                  ->where('startTime', '>', $now->toTimeString());
        } else {
            $query->where('date', $targetDate->toDateString());
        }

        return $query->orderBy('startTime')->get();
    }
}