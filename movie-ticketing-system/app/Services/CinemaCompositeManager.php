<?php

namespace App\Services;

use App\Models\Cinema;
use App\Services\Composite\CinemaComposite;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class CinemaCompositeManager
{
    private Collection $cinemas;

    public function __construct()
    {
        $this->cinemas = collect();
        $this->loadCinemas();
    }

    private function loadCinemas(): void
    {
        $cinemas = Cinema::with('halls')->get();
        
        // Clear existing cinemas - Use splice instead of clear
        $this->cinemas = collect();
        
        foreach ($cinemas as $cinema) {
            $this->cinemas->put($cinema->cinemaID, new CinemaComposite($cinema));
        }
    }

    public function getCinema(int $cinemaId): ?CinemaComposite
    {
        return $this->cinemas->get($cinemaId);
    }

    public function getAllCinemas(): Collection
    {
        return $this->cinemas;
    }

    public function getCinemasInfo(): array
    {
        return $this->cinemas->map(function ($cinema) {
            return $cinema->getInfo();
        })->values()->toArray();
    }

    public function getSystemStatus(): array
    {
        $totalCinemas = $this->cinemas->count();
        $totalHalls = $this->cinemas->sum(function ($cinema) {
            return count($cinema->getChildren());
        });
        
        $totalCapacity = $this->cinemas->sum(function ($cinema) {
            return $cinema->getCapacity();
        });

        $statusSummary = [
            'available' => 0,
            'occupied' => 0,
            'maintenance' => 0,
            'cleaning' => 0
        ];

        foreach ($this->cinemas as $cinema) {
            $cinemaSummary = $cinema->getStatusSummary();
            foreach ($statusSummary as $status => $count) {
                $statusSummary[$status] += $cinemaSummary[$status] ?? 0;
            }
        }

        return [
            'total_cinemas' => $totalCinemas,
            'total_halls' => $totalHalls,
            'total_capacity' => $totalCapacity,
            'hall_status_summary' => $statusSummary,
            'system_health' => $this->calculateSystemHealth($statusSummary, $totalHalls),
            'last_updated' => now('Asia/Kuala_Lumpur')
        ];
    }

    private function calculateSystemHealth(array $statusSummary, int $totalHalls): string
    {
        $availablePercentage = $totalHalls > 0 ? ($statusSummary['available'] / $totalHalls) * 100 : 0;
        
        if ($availablePercentage >= 70) {
            return 'excellent';
        } elseif ($availablePercentage >= 50) {
            return 'good';
        } elseif ($availablePercentage >= 30) {
            return 'fair';
        } else {
            return 'poor';
        }
    }

    public function findAvailableHalls(string $date, string $startTime, int $duration): array
    {
        $availableHalls = [];
        
        foreach ($this->cinemas as $cinema) {
            foreach ($cinema->getChildren() as $hall) {
                if ($this->isHallAvailable($hall, $date, $startTime, $duration)) {
                    $availableHalls[] = [
                        'cinema' => $cinema->getName(),
                        'hall' => $hall->getName(),
                        'cinema_id' => $cinema->getInfo()['id'],
                        'hall_id' => $hall->getInfo()['id']
                    ];
                }
            }
        }
        
        return $availableHalls;
    }

    private function isHallAvailable($hall, string $date, string $startTime, int $duration): bool
    {
        // Implementation would check for scheduling conflicts
        $endTime = Carbon::parse($startTime)->addMinutes($duration)->format('H:i:s');
        
        $conflicts = $hall->hall->showtimes()
            ->where('date', $date)
            ->where(function ($query) use ($startTime, $endTime) {
                $query->whereBetween('startTime', [$startTime, $endTime])
                    ->orWhereBetween('endTime', [$startTime, $endTime])
                    ->orWhere(function ($q) use ($startTime, $endTime) {
                        $q->where('startTime', '<=', $startTime)
                          ->where('endTime', '>=', $endTime);
                    });
            })
            ->exists();

        return !$conflicts;
    }

    public function refreshCinemaData(): void
    {
        $this->loadCinemas();
        
        // Clear related caches
        Cache::tags(['cinemas', 'halls'])->flush();
    }
}