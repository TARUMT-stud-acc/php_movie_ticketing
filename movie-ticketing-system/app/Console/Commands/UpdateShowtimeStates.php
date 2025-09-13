<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ShowtimeStateManager;

class UpdateShowtimeStates extends Command
{
    protected $signature = 'showtimes:update-states';
    protected $description = 'Update showtime states based on current time';

    public function handle()
    {
        $this->info('Updating showtime states...');
        
        $updatedCount = ShowtimeStateManager::updateShowtimeStates();
        
        $this->info("Updated {$updatedCount} showtime states.");
        
        return 0;
    }
}