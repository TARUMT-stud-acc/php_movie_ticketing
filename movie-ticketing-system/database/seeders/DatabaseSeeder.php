<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            SecurityQuestionsTableSeeder::class,
            UsersTableSeeder::class,
            CinemasTableSeeder::class,
            MoviesTableSeeder::class,
            HallsTableSeeder::class,
            ShowtimesTableSeeder::class,
            SeatsTableSeeder::class,
            SeatSchedulesTableSeeder::class,
            VouchersTableSeeder::class,
            BookingsTableSeeder::class,
            BookingSeatsTableSeeder::class,
            PaymentsTableSeeder::class,
            HashtagsTableSeeder::class,
            PostsTableSeeder::class,
            CommentsTableSeeder::class,
            PostHashtagsTableSeeder::class,
            PostLikesTableSeeder::class,
            CommentLikesTableSeeder::class,
        ]);
    }
}