<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SeatsTableSeeder extends Seeder
{
    public function run()
    {
        $rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        $seatsPerRow = 8;
        $regularPrice = 15.00;
        
        // Create seats for all halls
        $halls = DB::table('halls')->get();
        
        foreach ($halls as $hall) {
            $seatCount = 0;
            $seats = [];
            
            foreach ($rows as $row) {
                for ($i = 1; $i <= $seatsPerRow; $i++) {
                    if ($seatCount >= 40) break; // Limit to 40 seats initially
                    
                    $seats[] = [
                        'hallID' => $hall->hallID,
                        'seatNumber' => $row . $i,
                        'seatRow' => $row,
                        'seatStatus' => 'available',
                        'seatPrice' => $regularPrice,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    
                    $seatCount++;
                }
                
                if ($seatCount >= 40) break;
            }
            
            DB::table('seats')->insert($seats);
        }
        
        // Add some disabled and reserved seats for realism
        DB::table('seats')
            ->whereIn('seatNumber', ['A2', 'A5', 'B3', 'B7', 'C1', 'C6', 'D2', 'D7', 'E4'])
            ->update(['seatStatus' => 'disabled']);
            
        // Create seat schedules for all showtimes
        $showtimes = DB::table('showtimes')->get();
        
        foreach ($showtimes as $showtime) {
            $hallID = DB::table('showtimes')
                ->join('halls', 'showtimes.hallID', '=', 'halls.hallID')
                ->where('showtimes.showtimeID', $showtime->showtimeID)
                ->value('halls.hallID');
                
            $seats = DB::table('seats')->where('hallID', $hallID)->get();
            
            $seatSchedules = [];
            foreach ($seats as $seat) {
                $status = 'available';
                
                // Make some seats reserved for realism
                if (in_array($seat->seatNumber, ['A2', 'A5', 'B3', 'B7', 'C1', 'D2', 'D7'])) {
                    $status = 'reserved';
                } elseif (in_array($seat->seatNumber, ['C6', 'E4'])) {
                    $status = 'disabled';
                }
                
                $seatSchedules[] = [
                    'seatID' => $seat->seatID,
                    'showtimeID' => $showtime->showtimeID,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            DB::table('seat_schedules')->insert($seatSchedules);
        }
    }
}