<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\CleanupExpiredSeatLocks::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Clean up expired seat locks every minute for real-time responsiveness
        $schedule->command('seats:cleanup-locks')
            ->everyMinute()
            ->withoutOverlapping(2) // Prevent overlapping executions, timeout after 2 minutes
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/seat-cleanup.log'));

        // More comprehensive cleanup every 5 minutes as backup
        $schedule->command('seats:cleanup-locks --dry-run')
            ->everyFiveMinutes()
            ->withoutOverlapping(1)
            ->appendOutputTo(storage_path('logs/seat-cleanup-detailed.log'));

        // Daily comprehensive cleanup with full logging
        $schedule->command('seats:cleanup-locks')
            ->dailyAt('02:00') // Run at 2 AM when traffic is low
            ->withoutOverlapping(10)
            ->emailOutputOnFailure('admin@yourcinema.com') // Replace with actual admin email
            ->appendOutputTo(storage_path('logs/daily-seat-cleanup.log'));

        // Example of other scheduled tasks you might want to add:
        
        // Update movie statuses based on showtimes
        // $schedule->command('movies:update-status')->hourly();
        
        // Generate daily reports
        // $schedule->command('reports:daily')->dailyAt('06:00');
        
        // Clean up old temporary files
        // $schedule->command('cleanup:temp-files')->daily();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}