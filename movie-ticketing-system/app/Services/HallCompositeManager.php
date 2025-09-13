<?php

namespace App\Services;

use App\Models\Hall;
use App\Models\Cinema;
use App\Services\Composite\HallComposite;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class HallCompositeManager
{
    private Collection $halls;
    private Collection $cinemas;

    public function __construct()
    {
        $this->halls = collect();
        $this->cinemas = collect();
        $this->loadHalls();
    }

    private function loadHalls(): void
    {
        $halls = Hall::with(['cinema', 'showtimes.movie'])->get();
        
        foreach ($halls as $hall) {
            $this->halls->put($hall->hallID, new HallComposite($hall));
        }
        
        // Group halls by cinema
        $this->cinemas = $halls->groupBy('cinemaID')->map(function ($cinemaHalls) {
            $cinema = $cinemaHalls->first()->cinema;
            return [
                'cinema' => $cinema,
                'halls' => $cinemaHalls->map(function ($hall) {
                    return $this->halls->get($hall->hallID);
                })
            ];
        });
    }

    public function getHall(int $hallId): ?HallComposite
    {
        return $this->halls->get($hallId);
    }

    public function getHallsByCinema(int $cinemaId): Collection
    {
        $cinemaData = $this->cinemas->get($cinemaId);
        return $cinemaData ? $cinemaData['halls'] : collect();
    }

    public function getAllHalls(): Collection
    {
        return $this->halls;
    }

    public function getStatusSummary(int $cinemaId, string $date): array
    {
        $halls = $this->getHallsByCinema($cinemaId);
        
        $summary = [
            'available' => 0,
            'occupied' => 0,
            'maintenance' => 0,
            'cleaning' => 0,
            'total' => $halls->count()
        ];
        
        foreach ($halls as $hall) {
            $status = $hall->getStatus($date);
            if (isset($summary[$status])) {
                $summary[$status]++;
            }
        }
        
        return $summary;
    }

    public function createHall(array $data): HallComposite
    {
        // Check for duplicate name in same cinema
        $exists = Hall::where('cinemaID', $data['cinemaID'])
            ->where('hallName', $data['hallName'])
            ->exists();
            
        if ($exists) {
            throw new \Exception('A hall with this name already exists in this cinema.');
        }
        
        $hall = Hall::create([
            'cinemaID' => $data['cinemaID'],
            'hallName' => $data['hallName'],
            'hallStatus' => $data['hallStatus'] ?? 'available',
            'hallNotes' => $data['hallNotes'] ?? ''
        ]);
        
        $hallComposite = new HallComposite($hall);
        $this->halls->put($hall->hallID, $hallComposite);
        
        // Reload to update cinema groupings
        $this->loadHalls();
        
        return $hallComposite;
    }

    public function updateHall(int $hallId, array $data): bool
    {
        $hallComposite = $this->getHall($hallId);
        
        if (!$hallComposite) {
            return false;
        }
        
        $hall = $hallComposite->getHall();
        
        // Check for duplicate name if name is being changed
        if (isset($data['hallName']) && $data['hallName'] !== $hall->hallName) {
            $exists = Hall::where('cinemaID', $hall->cinemaID)
                ->where('hallName', $data['hallName'])
                ->where('hallID', '!=', $hallId)
                ->exists();
                
            if ($exists) {
                throw new \Exception('A hall with this name already exists in this cinema.');
            }
        }
        
        // Handle status update if provided
        if (isset($data['hallStatus']) && isset($data['date'])) {
            if (!$hallComposite->canChangeStatus($data['date'], $data['hallStatus'])) {
                throw new \Exception('Cannot change to this status for the selected date.');
            }
        }
        
        $hall->update($data);
        
        // Reload the hall composite
        $this->loadHalls();
        
        return true;
    }

    public function deleteHall(int $hallId): bool
    {
        $hallComposite = $this->getHall($hallId);
        
        if (!$hallComposite) {
            return false;
        }
        
        $hall = $hallComposite->getHall();
        
        // Check for future showtimes
        $hasFutureShowtimes = $hall->showtimes()
            ->where('date', '>=', Carbon::now('Asia/Kuala_Lumpur')->toDateString())
            ->exists();
            
        if ($hasFutureShowtimes) {
            throw new \Exception('Cannot delete hall with scheduled showtimes.');
        }
        
        $hall->delete();
        $this->halls->forget($hallId);
        
        // Reload to update cinema groupings
        $this->loadHalls();
        
        return true;
    }

    // FIXED: Replace clear() with proper collection reset
    public function refreshData(): void
    {
        // Instead of clear(), create new collections
        $this->halls = collect();
        $this->cinemas = collect();
        $this->loadHalls();
    }
}