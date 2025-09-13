<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Builder\DashboardDirector;
use App\Services\Builder\CinemaDashboardBuilder;
use App\Services\BuilderDashboard\DashboardBuilderInterface;

class DashboardServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register Dashboard Director as singleton
        $this->app->singleton(DashboardDirector::class, function ($app) {
            return new DashboardDirector();
        });

        // Register Cinema Dashboard Builder
        $this->app->bind(DashboardBuilderInterface::class, CinemaDashboardBuilder::class);
        
        $this->app->bind(CinemaDashboardBuilder::class, function ($app) {
            return new CinemaDashboardBuilder();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}