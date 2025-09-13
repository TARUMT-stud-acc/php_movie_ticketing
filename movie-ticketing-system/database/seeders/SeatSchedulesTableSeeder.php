<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SeatSchedulesTableSeeder extends Seeder
{
    public function run()
    {
        // Clear existing seat schedules
        DB::table('seat_schedules')->delete();
        DB::statement('ALTER TABLE seat_schedules AUTO_INCREMENT = 1');

        $today = Carbon::now('Asia/Kuala_Lumpur');
        $startDate = $today->copy()->subDays(30);
        $endDate = $today->copy()->addDays(14);

        $this->command->info("Creating seat schedules from {$startDate->toDateString()} to {$endDate->toDateString()}");

        // Get all showtimes in the date range
        $showtimes = DB::table('showtimes')
            ->join('halls', 'showtimes.hallID', '=', 'halls.hallID')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select('showtimes.*', 'halls.hallID')
            ->get();

        $seatSchedules = [];
        $batchSize = 1000;

        foreach ($showtimes as $showtime) {
            $showtimeDate = Carbon::parse($showtime->date, 'Asia/Kuala_Lumpur');
            
            // Get all seats for this hall
            $seats = DB::table('seats')
                ->where('hallID', $showtime->hallID)
                ->orderBy('seatRow')
                ->orderBy('seatNumber')
                ->get();

            foreach ($seats as $seat) {
                $status = $this->determineSeatStatus($showtimeDate, $today, $seat);
                
                $seatSchedules[] = [
                    'seatID' => $seat->seatID,
                    'showtimeID' => $showtime->showtimeID,
                    'status' => $status,
                    'lockedAt' => null,
                    'lockedBy' => null,
                    'created_at' => now(),
                    'updated_at' => now()
                ];

                // Insert in batches to avoid memory issues
                if (count($seatSchedules) >= $batchSize) {
                    DB::table('seat_schedules')->insert($seatSchedules);
                    $seatSchedules = [];
                }
            }
        }

        // Insert remaining records
        if (!empty($seatSchedules)) {
            DB::table('seat_schedules')->insert($seatSchedules);
        }

        $totalCount = DB::table('seat_schedules')->count();
        $this->command->info("Created {$totalCount} seat schedule records");

        // Show statistics
        $this->showStatistics($today);
    }

    private function determineSeatStatus(Carbon $showtimeDate, Carbon $today, $seat): string
    {
        if ($showtimeDate->isPast() && !$showtimeDate->isToday()) {
            // Past dates: only 'available' and 'reserved' (no 'locked' or 'disabled')
            return $this->getRandomPastStatus();
        } elseif ($showtimeDate->isToday()) {
            // Today: include 'available', 'reserved', and 'disabled' (no 'locked' - real-time only)
            return $this->getRandomCurrentStatus($seat);
        } else {
            // Future dates: only 'available' (allow admin CRUD operations)
            return 'available';
        }
    }

    private function getRandomPastStatus(): string
    {
        $statuses = ['available', 'reserved'];
        $weights = [30, 70]; // 30% available, 70% reserved for past shows
        
        return $this->weightedRandom($statuses, $weights);
    }

    private function getRandomCurrentStatus($seat): string
    {
        // Create varied patterns based on seat position
        $seatRow = $seat->seatRow;
        $seatNumber = (int) preg_replace('/[^0-9]/', '', $seat->seatNumber);
        
        // Premium seats (middle rows C, D, E) have higher reservation rates
        if (in_array($seatRow, ['C', 'D', 'E']) && $seatNumber >= 3 && $seatNumber <= 6) {
            $statuses = ['available', 'reserved', 'disabled'];
            $weights = [25, 70, 5]; // 25% available, 70% reserved, 5% disabled
        }
        // Edge seats and back rows have lower reservation rates
        elseif (in_array($seatRow, ['A', 'B', 'F', 'G']) || $seatNumber <= 2 || $seatNumber >= 7) {
            $statuses = ['available', 'reserved', 'disabled'];
            $weights = [60, 35, 5]; // 60% available, 35% reserved, 5% disabled
        }
        // Regular seats
        else {
            $statuses = ['available', 'reserved', 'disabled'];
            $weights = [45, 50, 5]; // 45% available, 50% reserved, 5% disabled
        }
        
        return $this->weightedRandom($statuses, $weights);
    }

    private function weightedRandom(array $values, array $weights): string
    {
        $totalWeight = array_sum($weights);
        $random = mt_rand(1, $totalWeight);
        
        $cumulativeWeight = 0;
        for ($i = 0; $i < count($values); $i++) {
            $cumulativeWeight += $weights[$i];
            if ($random <= $cumulativeWeight) {
                return $values[$i];
            }
        }
        
        return $values[0]; // Fallback
    }

    private function showStatistics(Carbon $today): void
    {
        // Past dates statistics
        $pastStats = DB::table('seat_schedules')
            ->join('showtimes', 'seat_schedules.showtimeID', '=', 'showtimes.showtimeID')
            ->where('showtimes.date', '<', $today->toDateString())
            ->select('seat_schedules.status', DB::raw('COUNT(*) as count'))
            ->groupBy('seat_schedules.status')
            ->get();

        // Today statistics
        $todayStats = DB::table('seat_schedules')
            ->join('showtimes', 'seat_schedules.showtimeID', '=', 'showtimes.showtimeID')
            ->where('showtimes.date', '=', $today->toDateString())
            ->select('seat_schedules.status', DB::raw('COUNT(*) as count'))
            ->groupBy('seat_schedules.status')
            ->get();

        // Future dates statistics
        $futureStats = DB::table('seat_schedules')
            ->join('showtimes', 'seat_schedules.showtimeID', '=', 'showtimes.showtimeID')
            ->where('showtimes.date', '>', $today->toDateString())
            ->select('seat_schedules.status', DB::raw('COUNT(*) as count'))
            ->groupBy('seat_schedules.status')
            ->get();

        $this->command->info("\n=== SEAT SCHEDULE STATISTICS ===");
        
        $this->command->info("\nPast Dates (History - Read Only):");
        foreach ($pastStats as $stat) {
            $this->command->info("  {$stat->status}: {$stat->count}");
        }

        $this->command->info("\nToday ({$today->toDateString()}) - Real-time Tracking:");
        foreach ($todayStats as $stat) {
            $this->command->info("  {$stat->status}: {$stat->count}");
        }

        $this->command->info("\nFuture Dates - Admin CRUD Enabled:");
        foreach ($futureStats as $stat) {
            $this->command->info("  {$stat->status}: {$stat->count}");
        }

        // Show date distribution
        $dateStats = DB::table('seat_schedules')
            ->join('showtimes', 'seat_schedules.showtimeID', '=', 'showtimes.showtimeID')
            ->select('showtimes.date', DB::raw('COUNT(*) as seat_count'))
            ->groupBy('showtimes.date')
            ->orderBy('showtimes.date')
            ->get();

        $this->command->info("\nDate Distribution:");
        foreach ($dateStats as $dateStat) {
            $dateLabel = $dateStat->date === $today->toDateString() ? " (TODAY)" : 
                        ($dateStat->date < $today->toDateString() ? " (PAST)" : " (FUTURE)");
            $this->command->info("  {$dateStat->date}{$dateLabel}: {$dateStat->seat_count} seats");
        }

        $this->command->info("\n=== DYNAMIC SEEDING COMPLETE ===");
        $this->command->info("Note: Seat schedules are dynamically generated based on current date.");
        $this->command->info("Past dates: Available + Reserved only (read-only)");
        $this->command->info("Today: Available + Reserved + Disabled (real-time tracking enabled)");
        $this->command->info("Future dates: Available only (full admin CRUD enabled)");
    }
}