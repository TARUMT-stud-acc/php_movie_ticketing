<?php 

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ShowtimesTableSeeder extends Seeder
{
    public function run()
    {
        // Safely delete existing showtimes without truncating
        DB::table('showtimes')->delete();
        
        // Reset auto-increment counter
        DB::statement('ALTER TABLE showtimes AUTO_INCREMENT = 1');
        
        $showtimes = [];
        
        // Get all movies with their durations
        $movies = DB::table('movies')->get()->keyBy('movieID');
        
        if ($movies->isEmpty()) {
            $this->command->error('No movies found! Please run MoviesTableSeeder first.');
            return;
        }

        // Define date range: past 30 days to future 30 days (dynamic based on current date)
        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now()->addDays(30);
        
        $this->command->info("Creating dynamic showtimes from {$startDate->toDateString()} to {$endDate->toDateString()}");
        
        // Generate showtimes for each day in the range
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            // Create showtimes for all dates (past, present, and future)
            $showtimes = array_merge($showtimes, $this->generateShowtimesForDate($date, $movies));
        }
        
        // Insert showtimes in batches to avoid memory issues
        $chunks = array_chunk($showtimes, 500);
        foreach ($chunks as $chunk) {
            DB::table('showtimes')->insert($chunk);
        }
        
        $totalPastDays = Carbon::now()->diffInDays($startDate) + 1;
        $totalFutureDays = $endDate->diffInDays(Carbon::now());
        $totalDays = $totalPastDays + $totalFutureDays;
        
        $this->command->info('Created ' . count($showtimes) . ' showtimes for ' . $totalDays . ' days total:');
        $this->command->info('- Past ' . $totalPastDays . ' days (including today)');
        $this->command->info('- Future ' . $totalFutureDays . ' days');
    }
    
    /**
     * Generate varied showtimes for a specific date to ensure all 4 hall statuses
     */
    private function generateShowtimesForDate(Carbon $date, $movies)
    {
        $showtimes = [];
        $dateString = $date->toDateString();
        $currentTime = Carbon::now();
        
        // Create diverse scheduling to ensure variety in hall statuses
        
        // Setapak Central Cinema (hallIDs: 1-6) - Movies 1-5
        $showtimes = array_merge($showtimes, [
            // Hall 1 - Avengers: Endgame - Multiple shows
            $this->createShowtime(1, 1, '10:00:00', $movies[1]->duration, $dateString),
            $this->createShowtime(1, 1, '14:15:00', $movies[1]->duration, $dateString),
            $this->createShowtime(1, 1, '18:30:00', $movies[1]->duration, $dateString),

            // Hall 2 - Top Gun: Maverick
            $this->createShowtime(3, 2, '11:30:00', $movies[3]->duration, $dateString),
            $this->createShowtime(3, 2, '16:00:00', $movies[3]->duration, $dateString),
            $this->createShowtime(3, 2, '20:15:00', $movies[3]->duration, $dateString),

            // Hall 3 - Spider-Man: No Way Home  
            $this->createShowtime(2, 3, '12:00:00', $movies[2]->duration, $dateString),
            $this->createShowtime(2, 3, '15:30:00', $movies[2]->duration, $dateString),
            $this->createShowtime(2, 3, '19:00:00', $movies[2]->duration, $dateString),

            // Hall 4 - Barbie
            $this->createShowtime(4, 4, '13:00:00', $movies[4]->duration, $dateString),
            $this->createShowtime(4, 4, '17:00:00', $movies[4]->duration, $dateString),
            $this->createShowtime(4, 4, '21:00:00', $movies[4]->duration, $dateString),

            // Hall 5 - Dune: Part Two
            $this->createShowtime(5, 5, '14:30:00', $movies[5]->duration, $dateString),
            $this->createShowtime(5, 5, '18:45:00', $movies[5]->duration, $dateString),

            // Hall 6 - Mixed movies
            $this->createShowtime(1, 6, '10:30:00', $movies[1]->duration, $dateString),
            $this->createShowtime(4, 6, '15:45:00', $movies[4]->duration, $dateString),
        ]);

        // Sunway Pyramid Cinema (hallIDs: 7-12) - Movies 6-9
        $showtimes = array_merge($showtimes, [
            // Hall 1 (hallID: 7) - Oppenheimer
            $this->createShowtime(6, 7, '10:00:00', $movies[6]->duration, $dateString),
            $this->createShowtime(6, 7, '14:30:00', $movies[6]->duration, $dateString),
            $this->createShowtime(6, 7, '19:00:00', $movies[6]->duration, $dateString),

            // Hall 2 (hallID: 8) - The Flash
            $this->createShowtime(7, 8, '11:15:00', $movies[7]->duration, $dateString),
            $this->createShowtime(7, 8, '15:45:00', $movies[7]->duration, $dateString),
            $this->createShowtime(7, 8, '20:30:00', $movies[7]->duration, $dateString),

            // Hall 3 (hallID: 9) - Elemental
            $this->createShowtime(8, 9, '12:30:00', $movies[8]->duration, $dateString),
            $this->createShowtime(8, 9, '16:15:00', $movies[8]->duration, $dateString),
            $this->createShowtime(8, 9, '19:45:00', $movies[8]->duration, $dateString),

            // Hall 4 (hallID: 10) - Mixed
            $this->createShowtime(4, 10, '13:15:00', $movies[4]->duration, $dateString),
            $this->createShowtime(6, 10, '17:30:00', $movies[6]->duration, $dateString),

            // Hall 5 (hallID: 11) - Mixed  
            $this->createShowtime(7, 11, '11:45:00', $movies[7]->duration, $dateString),
            $this->createShowtime(8, 11, '18:15:00', $movies[8]->duration, $dateString),

            // Hall 6 (hallID: 12) - Varied schedule
            $this->createShowtime(6, 12, '14:00:00', $movies[6]->duration, $dateString),
        ]);

        // Mid Valley Cinema (hallIDs: 13-18) - Movies 10-13
        $showtimes = array_merge($showtimes, [
            // Hall 1 (hallID: 13) - Mission Impossible
            $this->createShowtime(10, 13, '10:15:00', $movies[10]->duration, $dateString),
            $this->createShowtime(10, 13, '14:00:00', $movies[10]->duration, $dateString),
            $this->createShowtime(10, 13, '18:15:00', $movies[10]->duration, $dateString),

            // Hall 2 (hallID: 14) - Transformers
            $this->createShowtime(11, 14, '12:00:00', $movies[11]->duration, $dateString),
            $this->createShowtime(11, 14, '16:30:00', $movies[11]->duration, $dateString),
            $this->createShowtime(11, 14, '20:45:00', $movies[11]->duration, $dateString),

            // Hall 3 (hallID: 15) - Fast X
            $this->createShowtime(12, 15, '11:30:00', $movies[12]->duration, $dateString),
            $this->createShowtime(12, 15, '15:15:00', $movies[12]->duration, $dateString),
            $this->createShowtime(12, 15, '19:30:00', $movies[12]->duration, $dateString),

            // Hall 4 (hallID: 16) - The Little Mermaid
            $this->createShowtime(13, 16, '13:45:00', $movies[13]->duration, $dateString),
            $this->createShowtime(13, 16, '17:15:00', $movies[13]->duration, $dateString),

            // Hall 5 (hallID: 17) - Mixed
            $this->createShowtime(10, 17, '12:30:00', $movies[10]->duration, $dateString),
            $this->createShowtime(12, 17, '18:00:00', $movies[12]->duration, $dateString),

            // Hall 6 (hallID: 18) - Light schedule for variety
            $this->createShowtime(11, 18, '15:00:00', $movies[11]->duration, $dateString),
        ]);

        // Pavilion KL Cinema (hallIDs: 19-24) - Movies 14-16 + extras
        $showtimes = array_merge($showtimes, [
            // Hall 1 (hallID: 19) - John Wick 4
            $this->createShowtime(14, 19, '10:30:00', $movies[14]->duration, $dateString),
            $this->createShowtime(14, 19, '14:15:00', $movies[14]->duration, $dateString),
            $this->createShowtime(14, 19, '18:45:00', $movies[14]->duration, $dateString),

            // Hall 2 (hallID: 20) - Guardians of the Galaxy Vol. 3
            $this->createShowtime(15, 20, '11:00:00', $movies[15]->duration, $dateString),
            $this->createShowtime(15, 20, '15:30:00', $movies[15]->duration, $dateString),
            $this->createShowtime(15, 20, '20:00:00', $movies[15]->duration, $dateString),

            // Hall 3 (hallID: 21) - Ant-Man and the Wasp: Quantumania
            $this->createShowtime(16, 21, '12:15:00', $movies[16]->duration, $dateString),
            $this->createShowtime(16, 21, '16:45:00', $movies[16]->duration, $dateString),
            $this->createShowtime(16, 21, '21:15:00', $movies[16]->duration, $dateString),

            // Hall 4 (hallID: 22) - Mixed popular movies
            $this->createShowtime(2, 22, '13:30:00', $movies[2]->duration, $dateString),
            $this->createShowtime(3, 22, '17:45:00', $movies[3]->duration, $dateString),

            // Hall 5 (hallID: 23) - Limited schedule
            $this->createShowtime(1, 23, '14:45:00', $movies[1]->duration, $dateString),

            // Hall 6 (hallID: 24) - Very light schedule for maintenance/cleaning variety
            $this->createShowtime(15, 24, '16:00:00', $movies[15]->duration, $dateString),
        ]);

        return $showtimes;
    }

    /**
     * Create a showtime array with calculated end time
     */
    private function createShowtime($movieID, $hallID, $startTime, $duration, $date)
    {
        $start = Carbon::createFromTimeString($startTime);
        $end = $start->copy()->addMinutes($duration);
        
        return [
            'movieID' => $movieID,
            'hallID' => $hallID,
            'startTime' => $startTime,
            'endTime' => $end->format('H:i:s'),
            'date' => $date,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}