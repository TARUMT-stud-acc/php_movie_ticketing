<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HallsTableSeeder extends Seeder
{
    public function run()
    {
        // Safely delete existing halls without truncating
        DB::table('halls')->delete();
        
        // Reset auto-increment counter
        DB::statement('ALTER TABLE halls AUTO_INCREMENT = 1');
        
        $halls = [];
        $now = Carbon::now();
        
        // Create halls for all 4 cinemas (6 halls each = 24 total)
        $cinemas = [1, 2, 3, 4]; // Cinema IDs
        
        foreach ($cinemas as $cinemaID) {
            for ($i = 1; $i <= 6; $i++) {
                $halls[] = [
                    'cinemaID' => $cinemaID,
                    'hallName' => "Hall $i",
                    'hallStatus' => 'available', // Default status, overridden by real-time calculation
                    'hallNotes' => 'Available for booking',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insert all halls
        DB::table('halls')->insert($halls);
        
    }
}