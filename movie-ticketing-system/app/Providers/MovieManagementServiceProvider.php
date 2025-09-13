<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Commands\MovieCommandInvoker;
use App\Services\CinemaCompositeManager;
use App\Services\HallCompositeManager;
use App\Services\ShowtimeStateManager;

class MovieManagementServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Command Pattern Services
        $this->app->singleton(MovieCommandInvoker::class, function ($app) {
            return new MovieCommandInvoker();
        });

        // Composite Pattern Services for Cinema
        $this->app->singleton(CinemaCompositeManager::class, function ($app) {
            return new CinemaCompositeManager();
        });
        
        // Composite Pattern Services for Hall
        $this->app->singleton(HallCompositeManager::class, function ($app) {
            return new HallCompositeManager();
        });

        // State Pattern Services
        $this->app->singleton(ShowtimeStateManager::class, function ($app) {
            return new ShowtimeStateManager();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\UpdateShowtimeStates::class,
            ]);
        }

        // Schedule automatic showtime state updates
        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);
            
            // Update showtime states every minute
            $schedule->command('showtimes:update-states')
                    ->everyMinute()
                    ->withoutOverlapping()
                    ->runInBackground();
        });
    }
}