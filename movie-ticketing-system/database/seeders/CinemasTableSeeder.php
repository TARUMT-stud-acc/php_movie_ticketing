<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CinemasTableSeeder extends Seeder
{
    public function run()
    {
        DB::table('cinemas')->insert([
            [
                'cinemaName' => 'Setapak Central Cinema',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'cinemaName' => 'Sunway Pyramid Cinema',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'cinemaName' => 'Mid Valley Cinema',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'cinemaName' => 'Pavilion KL Cinema',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}