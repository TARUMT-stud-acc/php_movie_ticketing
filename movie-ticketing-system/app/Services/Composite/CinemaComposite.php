<?php

namespace App\Services\Composite;

use App\Models\Cinema;
use App\Models\Hall;
use Illuminate\Support\Collection;

class CinemaComposite implements CinemaComponentInterface
{
    private Cinema $cinema;
    private Collection $halls;

    public function __construct(Cinema $cinema)
    {
        $this->cinema = $cinema;
        $this->halls = collect();
        $this->loadHalls();
    }

    private function loadHalls(): void
    {
        $halls = $this->cinema->halls;
        foreach ($halls as $hall) {
            $this->halls->push(new HallLeaf($hall));
        }
    }

    public function getName(): string
    {
        return $this->cinema->cinemaName;
    }

    public function getInfo(): array
    {
        return [
            'id' => $this->cinema->cinemaID,
            'name' => $this->cinema->cinemaName,
            'type' => 'cinema',
            'total_halls' => $this->halls->count(),
            'total_capacity' => $this->getCapacity(),
            'available_halls' => $this->getAvailableHalls(),
            'status_summary' => $this->getStatusSummary(),
            'halls' => $this->halls->map(function ($hall) {
                return $hall->getInfo();
            })->toArray()
        ];
    }

    public function getCapacity(): int
    {
        return $this->halls->sum(function ($hall) {
            return $hall->getCapacity();
        });
    }

    public function isAvailable(): bool
    {
        return $this->halls->some(function ($hall) {
            return $hall->isAvailable();
        });
    }

    public function getStatus(): string
    {
        $availableCount = $this->getAvailableHalls();
        $totalCount = $this->halls->count();
        
        if ($availableCount === 0) {
            return 'fully_occupied';
        } elseif ($availableCount === $totalCount) {
            return 'fully_available';
        } else {
            return 'partially_occupied';
        }
    }

    public function add(CinemaComponentInterface $component): void
    {
        if ($component instanceof HallLeaf) {
            $this->halls->push($component);
        }
    }

    public function remove(CinemaComponentInterface $component): void
    {
        $this->halls = $this->halls->reject(function ($hall) use ($component) {
            return $hall === $component;
        });
    }

    public function getChildren(): array
    {
        return $this->halls->toArray();
    }

    public function getAvailableHalls(): int
    {
        return $this->halls->filter(function ($hall) {
            return $hall->isAvailable();
        })->count();
    }

    public function getStatusSummary(): array
    {
        $summary = [
            'available' => 0,
            'occupied' => 0,
            'maintenance' => 0,
            'cleaning' => 0
        ];

        foreach ($this->halls as $hall) {
            $status = $hall->getStatus();
            if (isset($summary[$status])) {
                $summary[$status]++;
            }
        }

        return $summary;
    }

    public function getHallsByStatus(string $status): Collection
    {
        return $this->halls->filter(function ($hall) use ($status) {
            return $hall->getStatus() === $status;
        });
    }

    public function findHallById(int $hallId): ?HallLeaf
    {
        return $this->halls->first(function ($hall) use ($hallId) {
            return $hall->getInfo()['id'] === $hallId;
        });
    }

    public function getTodayShowtimes(): array
    {
        $today = now('Asia/Kuala_Lumpur')->toDateString();
        $showtimes = [];

        foreach ($this->halls as $hall) {
            $hallShowtimes = $hall->getShowtimesForDate($today);
            if (!empty($hallShowtimes)) {
                $showtimes[$hall->getName()] = $hallShowtimes;
            }
        }

        return $showtimes;
    }
}
