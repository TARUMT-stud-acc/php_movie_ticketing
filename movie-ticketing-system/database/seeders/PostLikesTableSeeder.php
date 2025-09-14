<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PostLikesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $postLikes = [
            // Post 1: 24 likes
            ['userID' => 3, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(10)],
            ['userID' => 4, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(15)],
            ['userID' => 5, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(20)],
            ['userID' => 6, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(25)],
            ['userID' => 7, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(30)],
            ['userID' => 8, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(35)],
            ['userID' => 9, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(40)],
            ['userID' => 10, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(45)],
            ['userID' => 11, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(50)],
            ['userID' => 12, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addMinutes(55)],
            ['userID' => 13, 'postID' => 1, 'postLikeTime' => Carbon::now()->subDays(2)->addHours(1)],
            // Add more users for the remaining 13 likes...

            // Post 2: 15 likes
            ['userID' => 2, 'postID' => 2, 'postLikeTime' => Carbon::now()->subDays(1)->addMinutes(5)],
            ['userID' => 4, 'postID' => 2, 'postLikeTime' => Carbon::now()->subDays(1)->addMinutes(10)],
            ['userID' => 5, 'postID' => 2, 'postLikeTime' => Carbon::now()->subDays(1)->addMinutes(15)],
            ['userID' => 6, 'postID' => 2, 'postLikeTime' => Carbon::now()->subDays(1)->addMinutes(20)],
            ['userID' => 7, 'postID' => 2, 'postLikeTime' => Carbon::now()->subDays(1)->addMinutes(25)],
            ['userID' => 8, 'postID' => 2, 'postLikeTime' => Carbon::now()->subDays(1)->addMinutes(30)],
            ['userID' => 9, 'postID' => 2, 'postLikeTime' => Carbon::now()->subDays(1)->addMinutes(35)],
            // Add more users for the remaining 8 likes...

            // Post 3: 32 likes
            ['userID' => 2, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(5)],
            ['userID' => 3, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(10)],
            ['userID' => 5, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(15)],
            ['userID' => 6, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(20)],
            ['userID' => 7, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(25)],
            ['userID' => 8, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(30)],
            ['userID' => 9, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(35)],
            ['userID' => 10, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(40)],
            ['userID' => 11, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(45)],
            ['userID' => 12, 'postID' => 3, 'postLikeTime' => Carbon::now()->subHours(12)->addMinutes(50)],
            // Add more users for the remaining 22 likes...

            // Post 4: 45 likes
            ['userID' => 2, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(5)],
            ['userID' => 3, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(10)],
            ['userID' => 4, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(15)],
            ['userID' => 6, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(20)],
            ['userID' => 7, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(25)],
            ['userID' => 8, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(30)],
            ['userID' => 9, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(35)],
            ['userID' => 10, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(40)],
            ['userID' => 11, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(45)],
            ['userID' => 12, 'postID' => 4, 'postLikeTime' => Carbon::now()->subHours(6)->addMinutes(50)],
            // Add more users for the remaining 35 likes...

            // Post 5: 28 likes
            ['userID' => 2, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(5)],
            ['userID' => 3, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(10)],
            ['userID' => 4, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(15)],
            ['userID' => 7, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(20)],
            ['userID' => 8, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(25)],
            ['userID' => 9, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(30)],
            ['userID' => 10, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(35)],
            ['userID' => 11, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(40)],
            ['userID' => 12, 'postID' => 5, 'postLikeTime' => Carbon::now()->subHours(3)->addMinutes(45)],
            // Add more users for the remaining 19 likes...

            // Post 6: 19 likes
            ['userID' => 2, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(5)],
            ['userID' => 3, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(10)],
            ['userID' => 4, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(15)],
            ['userID' => 5, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(20)],
            ['userID' => 8, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(25)],
            ['userID' => 9, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(30)],
            ['userID' => 10, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(35)],
            ['userID' => 11, 'postID' => 6, 'postLikeTime' => Carbon::now()->subHours(1)->addMinutes(40)],
            // Add more users for the remaining 11 likes...

            // Post 7: 37 likes
            ['userID' => 2, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(5)],
            ['userID' => 3, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(10)],
            ['userID' => 4, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(15)],
            ['userID' => 5, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(20)],
            ['userID' => 6, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(25)],
            ['userID' => 8, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(30)],
            ['userID' => 9, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(35)],
            ['userID' => 10, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(40)],
            ['userID' => 11, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(45)],
            ['userID' => 12, 'postID' => 7, 'postLikeTime' => Carbon::now()->subMinutes(30)->addMinutes(50)],
            // Add more users for the remaining 27 likes...

            // Post 8: 22 likes
            ['userID' => 2, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(5)],
            ['userID' => 3, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(10)],
            ['userID' => 4, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(15)],
            ['userID' => 5, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(20)],
            ['userID' => 6, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(25)],
            ['userID' => 7, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(30)],
            ['userID' => 10, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(35)],
            ['userID' => 11, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(40)],
            ['userID' => 12, 'postID' => 8, 'postLikeTime' => Carbon::now()->subMinutes(15)->addMinutes(45)],
            // Add more users for the remaining 13 likes...
        ];

        // Add created_at and updated_at timestamps
        foreach ($postLikes as &$like) {
            $like['created_at'] = $like['postLikeTime'];
            $like['updated_at'] = $like['postLikeTime'];
        }

        DB::table('post_likes')->insert($postLikes);
    }
}