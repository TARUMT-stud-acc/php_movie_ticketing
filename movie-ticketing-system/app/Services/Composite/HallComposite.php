<?php

namespace App\Services\Composite;

use App\Models\Hall;
use App\Models\Seat;
use App\Models\SeatSchedule;
use App\Models\Showtime;
use App\Services\ShowtimeStateManager;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class HallComposite implements HallComponentInterface
{
    private Hall $hall;
    private Collection $showtimes;
    private $rows = [];
    private $showtimeId;
    private $maxSeats = 60;
    private $seatsPerRow = 8;

    public function __construct(Hall $hall, int $showtimeId = null)
    {
        $this->hall = $hall;
        $this->showtimeId = $showtimeId;
        $this->showtimes = collect();
        $this->loadShowtimes();
        
        // Only load seats if showtimeId is provided (for seat management)
        if ($showtimeId !== null) {
            $this->loadSeats();
        }
    }

    // ==================== HALL MANAGEMENT METHODS ====================

    private function loadShowtimes(): void
    {
        $this->showtimes = $this->hall->showtimes()
            ->with('movie')
            ->orderBy('date')
            ->orderBy('startTime')
            ->get();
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
            'cinema_id' => $this->hall->cinemaID,
            'status' => $this->hall->hallStatus,
            'notes' => $this->hall->hallNotes,
            'real_time_status' => $this->hall->real_time_status,
            'real_time_notes' => $this->hall->real_time_notes,
            'showtimes_count' => $this->showtimes->count(),
        ];
    }

    public function getStatus(string $date): string
    {
        $selectedDate = Carbon::parse($date);
        $now = Carbon::now('Asia/Kuala_Lumpur');
        
        // For today, use real-time status
        if ($date === $now->toDateString()) {
            return $this->calculateRealTimeStatus();
        }
        
        // For past dates
        if ($selectedDate->isPast()) {
            return 'past-date';
        }
        
        // For future dates, check maintenance status first
        if ($this->hall->hallStatus === 'maintenance') {
            return 'maintenance';
        }
        
        // Check if there are showtimes
        $hasShowtimes = $this->showtimes
            ->where('date', $date)
            ->isNotEmpty();
            
        return $hasShowtimes ? 'occupied' : 'available';
    }

    private function calculateRealTimeStatus(): string
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        // Check for maintenance status
        if ($this->hall->hallStatus === 'maintenance') {
            return 'maintenance';
        }

        // Check if there's a show currently playing
        $currentShow = $this->showtimes
            ->where('date', $today)
            ->filter(function ($showtime) use ($currentTime) {
                return $showtime->startTime <= $currentTime && 
                       $showtime->endTime > $currentTime;
            })
            ->first();

        if ($currentShow) {
            return 'occupied';
        }

        // Check if in cleaning period (30 minutes after show)
        $recentShow = $this->showtimes
            ->where('date', $today)
            ->filter(function ($showtime) use ($now) {
                $endTime = Carbon::parse($showtime->date . ' ' . $showtime->endTime, 'Asia/Kuala_Lumpur');
                $cleaningEnd = $endTime->copy()->addMinutes(30);
                return $now->between($endTime, $cleaningEnd);
            })
            ->first();

        if ($recentShow) {
            return 'cleaning';
        }

        return 'available';
    }

    public function isAvailable(string $date): bool
    {
        return $this->getStatus($date) === 'available';
    }

    public function getShowtimes(string $date): array
    {
        return $this->showtimes
            ->where('date', $date)
            ->map(function ($showtime) {
                return [
                    'id' => $showtime->showtimeID,
                    'movie' => $showtime->movie->movieTitle,
                    'movie_id' => $showtime->movieID,
                    'start_time' => $showtime->startTime,
                    'end_time' => $showtime->endTime,
                    'duration' => $showtime->movie->duration,
                    'state' => ShowtimeStateManager::getCurrentState($showtime)->getStatus()
                ];
            })
            ->values()
            ->toArray();
    }

    public function updateStatus(string $status): void
    {
        $this->hall->update(['hallStatus' => $status]);
        $this->hall->refresh();
    }

    public function canChangeStatus(string $date, string $newStatus): bool
    {
        $selectedDate = Carbon::parse($date);
        $now = Carbon::now('Asia/Kuala_Lumpur');
        
        // Cannot change status for past dates
        if ($selectedDate->isPast() && $date !== $now->toDateString()) {
            return false;
        }
        
        // For today, only allow maintenance status change
        if ($date === $now->toDateString()) {
            return $newStatus === 'maintenance' || 
                   ($this->hall->hallStatus === 'maintenance' && $newStatus === 'available');
        }
        
        // For future dates, allow maintenance and available status changes
        if ($selectedDate->isFuture()) {
            return $newStatus === 'maintenance' || 
                   ($this->hall->hallStatus === 'maintenance' && $newStatus === 'available');
        }
        
        return false;
    }

    public function hasTimeConflict(string $date, string $startTime, string $endTime, ?int $excludeShowtimeId = null): bool
    {
        $query = $this->showtimes->where('date', $date);
        
        if ($excludeShowtimeId) {
            $query = $query->where('showtimeID', '!=', $excludeShowtimeId);
        }
        
        return $query->filter(function ($showtime) use ($startTime, $endTime) {
            return ($showtime->startTime < $endTime && $showtime->endTime > $startTime);
        })->isNotEmpty();
    }

    public function updateShowtime(int $showtimeId, string $newStartTime): bool
    {
        $showtime = $this->showtimes->where('showtimeID', $showtimeId)->first();
        
        if (!$showtime) {
            return false;
        }
        
        // Calculate new end time based on movie duration
        $startTime = Carbon::createFromFormat('H:i', $newStartTime);
        $endTime = $startTime->copy()->addMinutes($showtime->movie->duration);
        
        // Check for conflicts
        if ($this->hasTimeConflict($showtime->date, $newStartTime . ':00', $endTime->format('H:i:s'), $showtimeId)) {
            return false;
        }
        
        $showtime->update([
            'startTime' => $newStartTime . ':00',
            'endTime' => $endTime->format('H:i:s')
        ]);
        
        $this->loadShowtimes(); // Reload showtimes
        return true;
    }

    // ==================== SEAT MANAGEMENT METHODS ====================

    private function loadSeats(): void
    {
        $seats = $this->hall->seats()->orderBy('seatRow')->orderBy('seatNumber')->get();
        $this->rows = [];

        foreach ($seats as $seat) {
            $rowLetter = $seat->seatRow;
            
            // Create row if it doesn't exist
            if (!isset($this->rows[$rowLetter])) {
                $this->rows[$rowLetter] = new SeatRow($rowLetter);
            }

            // Get seat schedule if showtime is specified
            $seatSchedule = null;
            if ($this->showtimeId) {
                $seatSchedule = SeatSchedule::where('seatID', $seat->seatID)
                    ->where('showtimeID', $this->showtimeId)
                    ->first();
            }

            // Create individual seat and add to row
            $individualSeat = new IndividualSeat($seat, $seatSchedule);
            $this->rows[$rowLetter]->add($individualSeat);
        }

        // Sort rows alphabetically
        ksort($this->rows);
    }

    public function add(SeatComponent $component): void
    {
        if ($component instanceof SeatRow) {
            $this->rows[$component->getRowLetter()] = $component;
        }
    }

    public function remove(SeatComponent $component): void
    {
        if ($component instanceof SeatRow) {
            unset($this->rows[$component->getRowLetter()]);
        }
    }

    public function getChild(int $index): ?SeatComponent
    {
        $rows = array_values($this->rows);
        return $rows[$index] ?? null;
    }

    public function getChildren(): array
    {
        return array_values($this->rows);
    }

    public function getRows(): array
    {
        return $this->rows;
    }

    public function getSeatStatus(): string
    {
        if (empty($this->rows)) {
            return 'empty';
        }

        $allSeats = $this->getAllIndividualSeats();
        $statuses = array_map(fn($seat) => $seat->getStatus(), $allSeats);
        $uniqueStatuses = array_unique($statuses);

        if (count($uniqueStatuses) === 1) {
            return $uniqueStatuses[0];
        }

        return 'mixed';
    }

    public function setSeatStatus(string $status): void
    {
        foreach ($this->rows as $row) {
            $row->setStatus($status);
        }
    }

    public function getSeatPrice(): float
    {
        $allSeats = $this->getAllIndividualSeats();
        if (empty($allSeats)) {
            return 0.0;
        }

        $totalPrice = array_sum(array_map(fn($seat) => $seat->getPrice(), $allSeats));
        return $totalPrice / count($allSeats);
    }

    public function setSeatPrice(float $price): void
    {
        foreach ($this->rows as $row) {
            $row->setPrice($price);
        }
    }

    public function isSeatAvailable(): bool
    {
        $allSeats = $this->getAllIndividualSeats();
        return !empty($allSeats) && 
               count(array_filter($allSeats, fn($seat) => $seat->isAvailable())) === count($allSeats);
    }

    public function isSeatLocked(): bool
    {
        $allSeats = $this->getAllIndividualSeats();
        return !empty($allSeats) && 
               count(array_filter($allSeats, fn($seat) => $seat->isLocked())) === count($allSeats);
    }

    public function isSeatReserved(): bool
    {
        $allSeats = $this->getAllIndividualSeats();
        return !empty($allSeats) && 
               count(array_filter($allSeats, fn($seat) => $seat->isReserved())) === count($allSeats);
    }

    public function isSeatDisabled(): bool
    {
        $allSeats = $this->getAllIndividualSeats();
        return !empty($allSeats) && 
               count(array_filter($allSeats, fn($seat) => $seat->isDisabled())) === count($allSeats);
    }

    public function canSeatBeSelected(): bool
    {
        $allSeats = $this->getAllIndividualSeats();
        return !empty(array_filter($allSeats, fn($seat) => $seat->canBeSelected()));
    }

    public function getSeatInfo(): array
    {
        $allSeats = $this->getAllIndividualSeats();
        $availableSeats = count(array_filter($allSeats, fn($seat) => $seat->isAvailable()));
        $reservedSeats = count(array_filter($allSeats, fn($seat) => $seat->isReserved()));
        $lockedSeats = count(array_filter($allSeats, fn($seat) => $seat->isLocked()));
        $disabledSeats = count(array_filter($allSeats, fn($seat) => $seat->isDisabled()));

        return [
            'hallID' => $this->hall->hallID,
            'hallName' => $this->hall->hallName,
            'showtimeID' => $this->showtimeId,
            'totalSeats' => count($allSeats),
            'totalRows' => count($this->rows),
            'availableSeats' => $availableSeats,
            'reservedSeats' => $reservedSeats,
            'lockedSeats' => $lockedSeats,
            'disabledSeats' => $disabledSeats,
            'averagePrice' => $this->getSeatPrice(),
            'type' => $this->getSeatType(),
            'maxSeats' => $this->maxSeats,
            'canAddSeats' => count($allSeats) < $this->maxSeats,
            'availableSlotsToAdd' => max(0, $this->maxSeats - count($allSeats)),
            'rows' => array_map(fn($row) => $row->getSeatInfo(), array_values($this->rows))
        ];
    }

    public function getSeatType(): string
    {
        return 'hall';
    }

    public function getAllIndividualSeats(): array
    {
        $allSeats = [];
        foreach ($this->rows as $row) {
            $allSeats = array_merge($allSeats, $row->getChildren());
        }
        return $allSeats;
    }

    public function getSeatByNumber(string $seatNumber): ?IndividualSeat
    {
        foreach ($this->rows as $row) {
            $seat = $row->getSeatByNumber($seatNumber);
            if ($seat) {
                return $seat;
            }
        }
        return null;
    }

    public function addSeats(int $numberOfSeats): array
    {
        $currentTotalSeats = count($this->getAllIndividualSeats());
        $maxAddable = $this->maxSeats - $currentTotalSeats;

        if ($numberOfSeats > $maxAddable) {
            throw new \Exception("Cannot add {$numberOfSeats} seats. Maximum addable: {$maxAddable}");
        }

        $newSeats = [];
        $rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        
        // Find the next available seat position
        $existingSeats = $this->getAllIndividualSeats();
        $seatPositions = [];
        
        // Map existing seats to their positions
        foreach ($existingSeats as $seat) {
            $seatData = $seat->getSeat();
            $rowIndex = ord($seatData->seatRow) - ord('A');
            $seatIndex = (int)substr($seatData->seatNumber, 1);
            $position = ($rowIndex * $this->seatsPerRow) + ($seatIndex - 1);
            $seatPositions[] = $position;
        }
        
        sort($seatPositions);
        
        // Find gaps or add at the end
        $nextPosition = 0;
        foreach ($seatPositions as $pos) {
            if ($nextPosition < $pos) {
                break;
            }
            $nextPosition = $pos + 1;
        }
        
        for ($i = 0; $i < $numberOfSeats; $i++) {
            $seatPosition = $nextPosition + $i;
            $rowIndex = intval($seatPosition / $this->seatsPerRow);
            $seatIndex = ($seatPosition % $this->seatsPerRow) + 1;

            if ($rowIndex >= count($rows)) {
                break; // Cannot add more seats beyond row G
            }

            $rowLetter = $rows[$rowIndex];
            $seatNumber = $rowLetter . $seatIndex;

            // Check if seat already exists
            $existingSeat = Seat::where('hallID', $this->hall->hallID)
                ->where('seatNumber', $seatNumber)
                ->first();
                
            if ($existingSeat) {
                continue; // Skip if seat already exists
            }

            // Create seat in database
            $seat = Seat::create([
                'hallID' => $this->hall->hallID,
                'seatNumber' => $seatNumber,
                'seatRow' => $rowLetter,
                'seatStatus' => 'available',
                'seatPrice' => 15.00 // Default price
            ]);

            // Create seat schedule if showtime is specified
            if ($this->showtimeId) {
                SeatSchedule::create([
                    'seatID' => $seat->seatID,
                    'showtimeID' => $this->showtimeId,
                    'status' => 'available'
                ]);
            }

            $newSeats[] = $seat;
        }

        // Reload seats to update the structure
        $this->loadSeats();

        return $newSeats;
    }

    public function deleteSeats(int $numberOfSeats): array
    {
        $allSeats = $this->getAllIndividualSeats();
        $totalSeats = count($allSeats);

        if ($numberOfSeats > $totalSeats) {
            throw new \Exception("Cannot delete {$numberOfSeats} seats. Total available: {$totalSeats}");
        }

        // Sort seats by position (last seats first for deletion)
        usort($allSeats, function($a, $b) {
            $aRow = ord($a->getSeat()->seatRow);
            $bRow = ord($b->getSeat()->seatRow);
            if ($aRow === $bRow) {
                return (int)substr($a->getSeat()->seatNumber, 1) <=> (int)substr($b->getSeat()->seatNumber, 1);
            }
            return $aRow <=> $bRow;
        });

        $deletedSeats = [];
        $seatsToDelete = array_slice(array_reverse($allSeats), 0, $numberOfSeats);

        foreach ($seatsToDelete as $seatComponent) {
            $seat = $seatComponent->getSeat();
            
            // Delete seat schedule first if exists
            if ($this->showtimeId) {
                SeatSchedule::where('seatID', $seat->seatID)
                    ->where('showtimeID', $this->showtimeId)
                    ->delete();
            }

            // Delete the seat
            $deletedSeats[] = $seat->toArray();
            $seat->delete();
        }

        // Reload seats to update the structure
        $this->loadSeats();

        return $deletedSeats;
    }

    public function updateSeatStatus(string $seatNumber, string $status, string $reason = null): bool
    {
        $seat = $this->getSeatByNumber($seatNumber);
        if (!$seat) {
            return false;
        }

        // Check if status change is allowed
        if (!$seat->canBeSelected() && !in_array($status, ['available', 'disabled'])) {
            return false;
        }

        $seat->setStatus($status);
        return true;
    }

    public function lockSeats(array $seatNumbers, int $userId = null): array
    {
        $results = [];
        foreach ($seatNumbers as $seatNumber) {
            $seat = $this->getSeatByNumber($seatNumber);
            if ($seat) {
                $results[$seatNumber] = $seat->lockSeat($userId);
            } else {
                $results[$seatNumber] = false;
            }
        }
        return $results;
    }

    public function unlockSeats(array $seatNumbers): array
    {
        $results = [];
        foreach ($seatNumbers as $seatNumber) {
            $seat = $this->getSeatByNumber($seatNumber);
            if ($seat) {
                $results[$seatNumber] = $seat->unlockSeat();
            } else {
                $results[$seatNumber] = false;
            }
        }
        return $results;
    }

    public function reserveSeats(array $seatNumbers): array
    {
        $results = [];
        foreach ($seatNumbers as $seatNumber) {
            $seat = $this->getSeatByNumber($seatNumber);
            if ($seat) {
                $results[$seatNumber] = $seat->reserveSeat();
            } else {
                $results[$seatNumber] = false;
            }
        }
        return $results;
    }

    public function cleanupExpiredLocks(): int
    {
        $cleanedCount = 0;
        $allSeats = $this->getAllIndividualSeats();
        
        foreach ($allSeats as $seat) {
            if ($seat->isLocked()) {
                $lockInfo = $seat->getLockInfo();
                if ($lockInfo && $lockInfo['remainingMinutes'] <= 0) {
                    $seat->unlockSeat();
                    $cleanedCount++;
                }
            }
        }
        
        return $cleanedCount;
    }

    // ==================== COMMON METHODS ====================

    public function getHall(): Hall
    {
        return $this->hall;
    }

    public function getShowtimeId(): ?int
    {
        return $this->showtimeId;
    }
}