<?php
namespace App\Services\Composite;

use App\Models\Hall;
use App\Services\ShowtimeStateManager;
use Carbon\Carbon;

class HallLeaf implements CinemaComponentInterface
{
    private Hall $hall;

    public function __construct(Hall $hall)
    {
        $this->hall = $hall;
    }

    public function getName(): string
    {
        return $this->hall->hallName;
    }

    public function getInfo(): array
    {
        return [
            'id' => $this->hall->hallID,
            'name' => $this->hall->hallName,
            'type' => 'hall',
            'cinema_id' => $this->hall->cinemaID,
            'status' => $this->getStatus(),
            'notes' => $this->hall->real_time_notes,
            'capacity' => $this->getCapacity(),
            'is_available' => $this->isAvailable(),
            'current_showtime' => $this->getCurrentShowtime(),
            'today_showtimes_count' => $this->getTodayShowtimesCount()
        ];
    }

    public function getCapacity(): int
    {
        // Assuming each hall has a standard capacity
        // In a real system, this would be calculated from seat count
        return $this->hall->seats()->count() ?: 100; // Default capacity
    }

    public function isAvailable(): bool
    {
        return $this->getStatus() === 'available';
    }

    public function getStatus(): string
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();

        // Check for current showtime
        $currentShowtime = $this->hall->showtimes()
            ->where('date', $today)
            ->where('startTime', '<=', $now->toTimeString())
            ->where('endTime', '>', $now->toTimeString())
            ->first();

        if ($currentShowtime) {
            return 'occupied';
        }

        // Use real-time status from database
        return $this->hall->real_time_status ?? 'available';
    }

    public function add(CinemaComponentInterface $component): void
    {
        throw new \Exception("Cannot add components to a hall leaf");
    }

    public function remove(CinemaComponentInterface $component): void
    {
        throw new \Exception("Cannot remove components from a hall leaf");
    }

    public function getChildren(): array
    {
        return []; // Leaf node has no children
    }

    public function getCurrentShowtime(): ?array
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();

        $showtime = $this->hall->showtimes()
            ->with('movie')
            ->where('date', $today)
            ->where('startTime', '<=', $now->toTimeString())
            ->where('endTime', '>', $now->toTimeString())
            ->first();

        if ($showtime) {
            return [
                'id' => $showtime->showtimeID,
                'movie' => $showtime->movie->movieTitle,
                'start_time' => $showtime->startTime,
                'end_time' => $showtime->endTime,
                'status' => ShowtimeStateManager::getCurrentState($showtime)->getStatus()
            ];
        }

        return null;
    }

    public function getTodayShowtimesCount(): int
    {
        $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        return $this->hall->showtimes()->where('date', $today)->count();
    }

    public function getShowtimesForDate(string $date): array
    {
        $showtimes = $this->hall->showtimes()
            ->with('movie')
            ->where('date', $date)
            ->orderBy('startTime')
            ->get();

        return $showtimes->map(function ($showtime) {
            return [
                'id' => $showtime->showtimeID,
                'movie' => $showtime->movie->movieTitle,
                'start_time' => $showtime->startTime,
                'end_time' => $showtime->endTime,
                'status' => ShowtimeStateManager::getCurrentState($showtime)->getStatus()
            ];
        })->toArray();
    }
}