<?php

namespace App\Services\Builder;

interface DashboardBuilderInterface
{
    public function reset(): self;
    public function setCinema(int $cinemaId): self;
    public function buildTotalShows(): self;
    public function buildRunningShows(): self;
    public function buildHallStatus(): self;
    public function buildCinemaInfo(): self;
    public function getResult(): CinemaDashboard;
}