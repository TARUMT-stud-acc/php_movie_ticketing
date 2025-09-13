<?php

namespace App\Services\Builder;

class CinemaDashboard
{
    private array $totalShows = [];
    private array $runningShows = [];
    private array $hallStatus = [];
    private array $cinemaInfo = [];

    public function setTotalShows(array $totalShows): void
    {
        $this->totalShows = $totalShows;
    }

    public function getTotalShows(): array
    {
        return $this->totalShows;
    }

    public function setRunningShows(array $runningShows): void
    {
        $this->runningShows = $runningShows;
    }

    public function getRunningShows(): array
    {
        return $this->runningShows;
    }

    public function setHallStatus(array $hallStatus): void
    {
        $this->hallStatus = $hallStatus;
    }

    public function getHallStatus(): array
    {
        return $this->hallStatus;
    }

    public function setCinemaInfo(array $cinemaInfo): void
    {
        $this->cinemaInfo = $cinemaInfo;
    }

    public function getCinemaInfo(): array
    {
        return $this->cinemaInfo;
    }

    public function getCinema(): array
    {
        return $this->cinemaInfo;
    }

    public function toArray(): array
    {
        return [
            'totalShows' => $this->totalShows,
            'runningShows' => $this->runningShows,
            'hallStatus' => $this->hallStatus,
            'cinema' => $this->cinemaInfo
        ];
    }

    public function isEmpty(): bool
    {
        return empty($this->totalShows) && 
               empty($this->runningShows) && 
               empty($this->hallStatus) && 
               empty($this->cinemaInfo);
    }

    public function hasRunningShows(): bool
    {
        return !empty($this->runningShows);
    }

    public function getTotalShowCount(): int
    {
        return $this->totalShows['totalCount'] ?? 0;
    }

    public function getHallStatusSummary(): array
    {
        $summary = [
            'available' => 0,
            'occupied' => 0,
            'cleaning' => 0,
            'maintenance' => 0,
            'total' => count($this->hallStatus)
        ];

        foreach ($this->hallStatus as $hall) {
            $status = $hall['status'] ?? 'available';
            if (isset($summary[$status])) {
                $summary[$status]++;
            }
        }

        return $summary;
    }
}