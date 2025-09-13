<?php

namespace App\Services\Composite;

class SeatRow extends SeatComponent
{
    private $seats = [];
    private $rowLetter;

    public function __construct(string $rowLetter)
    {
        $this->rowLetter = $rowLetter;
        parent::__construct("row_{$rowLetter}", "Row {$rowLetter}");
    }

    public function add(SeatComponent $component): void
    {
        $this->seats[] = $component;
    }

    public function remove(SeatComponent $component): void
    {
        $key = array_search($component, $this->seats, true);
        if ($key !== false) {
            unset($this->seats[$key]);
            $this->seats = array_values($this->seats); // Reindex array
        }
    }

    public function getChild(int $index): ?SeatComponent
    {
        return $this->seats[$index] ?? null;
    }

    public function getChildren(): array
    {
        return $this->seats;
    }

    public function getStatus(): string
    {
        if (empty($this->seats)) {
            return 'empty';
        }

        $statuses = array_map(fn($seat) => $seat->getStatus(), $this->seats);
        $uniqueStatuses = array_unique($statuses);

        if (count($uniqueStatuses) === 1) {
            return $uniqueStatuses[0];
        }

        return 'mixed';
    }

    public function setStatus(string $status): void
    {
        foreach ($this->seats as $seat) {
            if ($seat->canBeSelected()) {
                $seat->setStatus($status);
            }
        }
    }

    public function getPrice(): float
    {
        if (empty($this->seats)) {
            return 0.0;
        }

        $prices = array_map(fn($seat) => $seat->getPrice(), $this->seats);
        return array_sum($prices) / count($prices); // Average price
    }

    public function setPrice(float $price): void
    {
        foreach ($this->seats as $seat) {
            $seat->setPrice($price);
        }
    }

    public function isAvailable(): bool
    {
        return !empty($this->seats) && 
               count(array_filter($this->seats, fn($seat) => $seat->isAvailable())) === count($this->seats);
    }

    public function isLocked(): bool
    {
        return !empty($this->seats) && 
               count(array_filter($this->seats, fn($seat) => $seat->isLocked())) === count($this->seats);
    }

    public function isReserved(): bool
    {
        return !empty($this->seats) && 
               count(array_filter($this->seats, fn($seat) => $seat->isReserved())) === count($this->seats);
    }

    public function isDisabled(): bool
    {
        return !empty($this->seats) && 
               count(array_filter($this->seats, fn($seat) => $seat->isDisabled())) === count($this->seats);
    }

    public function canBeSelected(): bool
    {
        return !empty(array_filter($this->seats, fn($seat) => $seat->canBeSelected()));
    }

    public function getSeatInfo(): array
    {
        $availableSeats = count(array_filter($this->seats, fn($seat) => $seat->isAvailable()));
        $reservedSeats = count(array_filter($this->seats, fn($seat) => $seat->isReserved()));
        $lockedSeats = count(array_filter($this->seats, fn($seat) => $seat->isLocked()));
        $disabledSeats = count(array_filter($this->seats, fn($seat) => $seat->isDisabled()));

        return [
            'rowLetter' => $this->rowLetter,
            'totalSeats' => count($this->seats),
            'availableSeats' => $availableSeats,
            'reservedSeats' => $reservedSeats,
            'lockedSeats' => $lockedSeats,
            'disabledSeats' => $disabledSeats,
            'averagePrice' => $this->getPrice(),
            'type' => $this->getType(),
            'seats' => array_map(fn($seat) => $seat->getSeatInfo(), $this->seats)
        ];
    }

    public function getType(): string
    {
        return 'row';
    }

    public function getRowLetter(): string
    {
        return $this->rowLetter;
    }

    public function getSeatByNumber(string $seatNumber): ?IndividualSeat
    {
        foreach ($this->seats as $seat) {
            if ($seat instanceof IndividualSeat && $seat->getName() === $seatNumber) {
                return $seat;
            }
        }
        return null;
    }

    public function getAvailableSeats(): array
    {
        return array_filter($this->seats, fn($seat) => $seat->isAvailable());
    }

    public function getReservedSeats(): array
    {
        return array_filter($this->seats, fn($seat) => $seat->isReserved());
    }

    public function getLockedSeats(): array
    {
        return array_filter($this->seats, fn($seat) => $seat->isLocked());
    }

    public function getDisabledSeats(): array
    {
        return array_filter($this->seats, fn($seat) => $seat->isDisabled());
    }
}