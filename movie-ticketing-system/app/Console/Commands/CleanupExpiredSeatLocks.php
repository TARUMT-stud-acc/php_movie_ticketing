<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Showtime;
use App\Services\Composite\HallComposite;
use Carbon\Carbon;

class CleanupExpiredSeatLocks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'seats:cleanup-locks 
                            {--dry-run : Show what would be cleaned without actually cleaning}
                            {--cinema= : Only clean locks for specific cinema ID}
                            {--date= : Only clean locks for specific date (Y-m-d format)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired seat locks (5-minute timeout)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $cinemaId = $this->option('cinema');
        $date = $this->option('date') ?: Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        
        $this->info("Starting seat lock cleanup for date: {$date}");
        if ($isDryRun) {
            $this->warn("DRY RUN MODE - No actual changes will be made");
        }
        if ($cinemaId) {
            $this->info("Filtering by cinema ID: {$cinemaId}");
        }
        
        try {
            // Get showtimes for today and future dates
            $query = Showtime::where('date', '>=', $date)->with('hall');
            
            if ($cinemaId) {
                $query->where('cinemaID', $cinemaId);
            }
            
            $showtimes = $query->get();
            
            $totalCleaned = 0;
            $totalChecked = 0;
            $cinemaStats = [];
            
            $this->info("Found " . $showtimes->count() . " showtimes to check");
            
            $progressBar = $this->output->createProgressBar($showtimes->count());
            $progressBar->start();
            
            foreach ($showtimes as $showtime) {
                $totalChecked++;
                
                if (!$isDryRun) {
                    $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
                    $cleaned = $hallComposite->cleanupExpiredLocks();
                } else {
                    // Dry run - just count what would be cleaned
                    $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
                    $allSeats = $hallComposite->getAllIndividualSeats();
                    
                    $cleaned = 0;
                    foreach ($allSeats as $seat) {
                        if ($seat->isLocked()) {
                            $lockInfo = $seat->getLockInfo();
                            if ($lockInfo && $lockInfo['remainingMinutes'] <= 0) {
                                $cleaned++;
                            }
                        }
                    }
                }
                
                if ($cleaned > 0) {
                    $cinemaName = $showtime->cinema->cinemaName ?? 'Unknown';
                    if (!isset($cinemaStats[$cinemaName])) {
                        $cinemaStats[$cinemaName] = 0;
                    }
                    $cinemaStats[$cinemaName] += $cleaned;
                }
                
                $totalCleaned += $cleaned;
                $progressBar->advance();
            }
            
            $progressBar->finish();
            $this->newLine();
            
            // Display results
            $this->newLine();
            $this->info("=== CLEANUP RESULTS ===");
            $this->info("Showtimes checked: {$totalChecked}");
            $this->info("Total expired locks cleaned: {$totalCleaned}");
            
            if (!empty($cinemaStats)) {
                $this->info("\nBreakdown by cinema:");
                foreach ($cinemaStats as $cinema => $count) {
                    $this->info("  {$cinema}: {$count} locks cleaned");
                }
            } else {
                $this->info("No expired locks found to clean");
            }
            
            if ($isDryRun) {
                $this->warn("\nDRY RUN COMPLETED - No actual changes were made");
                $this->info("Run without --dry-run flag to perform actual cleanup");
            } else {
                $this->info("\nCleanup completed successfully!");
            }
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("Error during cleanup: " . $e->getMessage());
            
            if ($this->option('verbose')) {
                $this->error("Stack trace:");
                $this->error($e->getTraceAsString());
            }
            
            return Command::FAILURE;
        }
    }
}