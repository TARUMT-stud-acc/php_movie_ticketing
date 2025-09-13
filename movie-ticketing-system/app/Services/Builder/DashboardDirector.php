<?php

namespace App\Services\Builder;

class DashboardDirector
{
    /**
     * Build a complete cinema dashboard with all components
     */
    public function buildCinemaDashboard(
        DashboardBuilderInterface $builder, 
        int $cinemaId
    ): CinemaDashboard {
        return $builder->reset()
            ->setCinema($cinemaId)
            ->buildCinemaInfo()
            ->buildTotalShows()
            ->buildRunningShows()
            ->buildHallStatus()
            ->getResult();
    }

    /**
     * Build a minimal dashboard with only basic info
     */
    public function buildMinimalDashboard(
        DashboardBuilderInterface $builder, 
        int $cinemaId
    ): CinemaDashboard {
        return $builder->reset()
            ->setCinema($cinemaId)
            ->buildCinemaInfo()
            ->buildTotalShows()
            ->getResult();
    }

    /**
     * Build dashboard with only running shows and hall status
     */
    public function buildOperationalDashboard(
        DashboardBuilderInterface $builder, 
        int $cinemaId
    ): CinemaDashboard {
        return $builder->reset()
            ->setCinema($cinemaId)
            ->buildCinemaInfo()
            ->buildRunningShows()
            ->buildHallStatus()
            ->getResult();
    }

    /**
     * Build dashboard for monitoring (all components)
     */
    public function buildMonitoringDashboard(
        DashboardBuilderInterface $builder, 
        int $cinemaId
    ): CinemaDashboard {
        return $this->buildCinemaDashboard($builder, $cinemaId);
    }
}