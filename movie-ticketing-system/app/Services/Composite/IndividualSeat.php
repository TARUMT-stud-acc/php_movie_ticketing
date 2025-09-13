<?php

namespace App\Services\Composite;

use App\Models\Seat;
use App\Models\SeatSchedule;
use Carbon\Carbon;

class IndividualSeat extends SeatComponent

{
    private $seat;
    private $seatSchedule;
    private $lockTimeout = 5; // 5 minutes

    public function __construct(Seat $seat, SeatSchedule $seatSchedule = null)
    {
        $this->seat = $seat;
        $this->seatSchedule = $seatSchedule;
        parent::__construct($seat->seatID, $seat->seatNumber);
    }

    public function getStatus(): string
    {
        // Check for real-time status from seat schedule first
        if ($this->seatSchedule) {
            $status = $this->seatSchedule->status;
            
            // Check if locked seat has expired (5 minutes timeout)
            if ($status === 'locked' && $this->seatSchedule->lockedAt) {
                $lockedTime = Carbon::parse($this->seatSchedule->lockedAt);
                $now = Carbon::now('Asia/Kuala_Lumpur');
                
                if ($now->diffInMinutes($lockedTime) >= $this->lockTimeout) {
                    // Auto-unlock expired seat
                    $this->seatSchedule->update([
                        'status' => 'available',
                        'lockedAt' => null,
                        'lockedBy' => null
                    ]);
                    return 'available';
                }
            }
            
            return $status;
        }
        
        // Fallback to seat's default status
        return $this->seat->seatStatus;
    }

    public function setStatus(string $status): void
    {
        if ($this->seatSchedule) {
            $updateData = ['status' => $status];
            
            if ($status === 'locked') {
                $updateData['lockedAt'] = Carbon::now('Asia/Kuala_Lumpur');
                // lockedBy should be set separately when user locks the seat
            } elseif ($status === 'available') {
                $updateData['lockedAt'] = null;
                $updateData['lockedBy'] = null;
            }
            
            $this->seatSchedule->update($updateData);
        } else {
            $this->seat->update(['seatStatus' => $status]);
        }
    }

    public function getPrice(): float
    {
        return (float) $this->seat->seatPrice;
    }

    public function setPrice(float $price): void
    {
        $this->seat->update(['seatPrice' => $price]);
    }

    public function isAvailable(): bool
    {
        return $this->getStatus() === 'available';
    }

    public function isLocked(): bool
    {
        return $this->getStatus() === 'locked';
    }

    public function isReserved(): bool
    {
        return $this->getStatus() === 'reserved';
    }

    public function isDisabled(): bool
    {
        return $this->getStatus() === 'disabled';
    }

    public function canBeSelected(): bool
    {
        $status = $this->getStatus();
        return in_array($status, ['available', 'disabled']);
    }

    public function lockSeat(int $userId = null): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        if ($this->seatSchedule) {
            $this->seatSchedule->update([
                'status' => 'locked',
                'lockedAt' => Carbon::now('Asia/Kuala_Lumpur'),
                'lockedBy' => $userId
            ]);
            return true;
        }

        return false;
    }

    public function unlockSeat(): bool
    {
        if (!$this->isLocked()) {
            return false;
        }

        if ($this->seatSchedule) {
            $this->seatSchedule->update([
                'status' => 'available',
                'lockedAt' => null,
                'lockedBy' => null
            ]);
            return true;
        }

        return false;
    }

    public function reserveSeat(): bool
    {
        if (!in_array($this->getStatus(), ['locked', 'available'])) {
            return false;
        }

        $this->setStatus('reserved');
        return true;
    }

    public function getSeatInfo(): array
    {
        return [
            'seatID' => $this->seat->seatID,
            'seatNumber' => $this->seat->seatNumber,
            'seatRow' => $this->seat->seatRow,
            'status' => $this->getStatus(),
            'price' => $this->getPrice(),
            'canBeSelected' => $this->canBeSelected(),
            'type' => $this->getType(),
            'lockInfo' => $this->getLockInfo()
        ];
    }

    public function getLockInfo(): ?array
    {
        if ($this->seatSchedule && $this->isLocked()) {
            $lockedTime = Carbon::parse($this->seatSchedule->lockedAt);
            $now = Carbon::now('Asia/Kuala_Lumpur');
            $remainingMinutes = max(0, $this->lockTimeout - $now->diffInMinutes($lockedTime));
            
            return [
                'lockedAt' => $this->seatSchedule->lockedAt,
                'lockedBy' => $this->seatSchedule->lockedBy,
                'remainingMinutes' => $remainingMinutes,
                'expiresAt' => $lockedTime->addMinutes($this->lockTimeout)
            ];
        }
        
        return null;
    }

    public function getType(): string
    {
        return 'individual';
    }

    public function getSeat(): Seat
    {
        return $this->seat;
    }

    public function getSeatSchedule(): ?SeatSchedule
    {
        return $this->seatSchedule;
    }
}