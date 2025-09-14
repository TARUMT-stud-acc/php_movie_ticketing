<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CommentLikesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $commentLikes = [
            // Likes for Comment 1 (5 likes)
            ['userID' => 4, 'commentID' => 1, 'commentLikeTime' => Carbon::now()->subDays(2)->addMinutes(35)],
            ['userID' => 5, 'commentID' => 1, 'commentLikeTime' => Carbon::now()->subDays(2)->addMinutes(40)],
            ['userID' => 6, 'commentID' => 1, 'commentLikeTime' => Carbon::now()->subDays(2)->addMinutes(45)],
            ['userID' => 7, 'commentID' => 1, 'commentLikeTime' => Carbon::now()->subDays(2)->addMinutes(50)],
            ['userID' => 8, 'commentID' => 1, 'commentLikeTime' => Carbon::now()->subDays(2)->addMinutes(55)],

            // Likes for Comment 2 (3 likes)
            ['userID' => 2, 'commentID' => 2, 'commentLikeTime' => Carbon::now()->subDays(2)->addHours(1)->addMinutes(5)],
            ['userID' => 3, 'commentID' => 2, 'commentLikeTime' => Carbon::now()->subDays(2)->addHours(1)->addMinutes(10)],
            ['userID' => 9, 'commentID' => 2, 'commentLikeTime' => Carbon::now()->subDays(2)->addHours(1)->addMinutes(15)],

            // Likes for Comment 3 (2 likes)
            ['userID' => 4, 'commentID' => 3, 'commentLikeTime' => Carbon::now()->subDays(2)->addHours(2)->addMinutes(5)],
            ['userID' => 10, 'commentID' => 3, 'commentLikeTime' => Carbon::now()->subDays(2)->addHours(2)->addMinutes(10)],

            // Likes for Comment 4 (4 likes)
            ['userID' => 2, 'commentID' => 4, 'commentLikeTime' => Carbon::now()->subDays(1)->addMinutes(20)],
            ['userID' => 6, 'commentID' => 4, 'commentLikeTime' => Carbon::now()->subDays(1)->addMinutes(25)],
            ['userID' => 8, 'commentID' => 4, 'commentLikeTime' => Carbon::now()->subDays(1)->addMinutes(30)],
            ['userID' => 11, 'commentID' => 4, 'commentLikeTime' => Carbon::now()->subDays(1)->addMinutes(35)],

            // Likes for Comment 5 (3 likes)
            ['userID' => 3, 'commentID' => 5, 'commentLikeTime' => Carbon::now()->subDays(1)->addMinutes(50)],
            ['userID' => 7, 'commentID' => 5, 'commentLikeTime' => Carbon::now()->subDays(1)->addMinutes(55)],
            ['userID' => 12, 'commentID' => 5, 'commentLikeTime' => Carbon::now()->subDays(1)->addHours(1)],

            // Likes for Comment 6 (6 likes)
            ['userID' => 5, 'commentID' => 6, 'commentLikeTime' => Carbon::now()->subHours(11)->addMinutes(5)],
            ['userID' => 6, 'commentID' => 6, 'commentLikeTime' => Carbon::now()->subHours(11)->addMinutes(10)],
            ['userID' => 7, 'commentID' => 6, 'commentLikeTime' => Carbon::now()->subHours(11)->addMinutes(15)],
            ['userID' => 8, 'commentID' => 6, 'commentLikeTime' => Carbon::now()->subHours(11)->addMinutes(20)],
            ['userID' => 9, 'commentID' => 6, 'commentLikeTime' => Carbon::now()->subHours(11)->addMinutes(25)],
            ['userID' => 10, 'commentID' => 6, 'commentLikeTime' => Carbon::now()->subHours(11)->addMinutes(30)],

            // Likes for Comment 7 (2 likes)
            ['userID' => 4, 'commentID' => 7, 'commentLikeTime' => Carbon::now()->subHours(10)->addMinutes(5)],
            ['userID' => 11, 'commentID' => 7, 'commentLikeTime' => Carbon::now()->subHours(10)->addMinutes(10)],

            // Likes for Comment 8 (7 likes)
            ['userID' => 3, 'commentID' => 8, 'commentLikeTime' => Carbon::now()->subHours(5)->addMinutes(5)],
            ['userID' => 5, 'commentID' => 8, 'commentLikeTime' => Carbon::now()->subHours(5)->addMinutes(10)],
            ['userID' => 6, 'commentID' => 8, 'commentLikeTime' => Carbon::now()->subHours(5)->addMinutes(15)],
            ['userID' => 7, 'commentID' => 8, 'commentLikeTime' => Carbon::now()->subHours(5)->addMinutes(20)],
            ['userID' => 9, 'commentID' => 8, 'commentLikeTime' => Carbon::now()->subHours(5)->addMinutes(25)],
            ['userID' => 12, 'commentID' => 8, 'commentLikeTime' => Carbon::now()->subHours(5)->addMinutes(30)],
            ['userID' => 13, 'commentID' => 8, 'commentLikeTime' => Carbon::now()->subHours(5)->addMinutes(35)],

            // Likes for Comment 9 (4 likes)
            ['userID' => 2, 'commentID' => 9, 'commentLikeTime' => Carbon::now()->subHours(4)->addMinutes(5)],
            ['userID' => 4, 'commentID' => 9, 'commentLikeTime' => Carbon::now()->subHours(4)->addMinutes(10)],
            ['userID' => 8, 'commentID' => 9, 'commentLikeTime' => Carbon::now()->subHours(4)->addMinutes(15)],
            ['userID' => 10, 'commentID' => 9, 'commentLikeTime' => Carbon::now()->subHours(4)->addMinutes(20)],

            // Likes for Comment 10 (5 likes)
            ['userID' => 3, 'commentID' => 10, 'commentLikeTime' => Carbon::now()->subHours(2)->addMinutes(5)],
            ['userID' => 5, 'commentID' => 10, 'commentLikeTime' => Carbon::now()->subHours(2)->addMinutes(10)],
            ['userID' => 7, 'commentID' => 10, 'commentLikeTime' => Carbon::now()->subHours(2)->addMinutes(15)],
            ['userID' => 9, 'commentID' => 10, 'commentLikeTime' => Carbon::now()->subHours(2)->addMinutes(20)],
            ['userID' => 11, 'commentID' => 10, 'commentLikeTime' => Carbon::now()->subHours(2)->addMinutes(25)],

            // Likes for Comment 11 (3 likes)
            ['userID' => 4, 'commentID' => 11, 'commentLikeTime' => Carbon::now()->subHours(1)->addMinutes(5)],
            ['userID' => 6, 'commentID' => 11, 'commentLikeTime' => Carbon::now()->subHours(1)->addMinutes(10)],
            ['userID' => 12, 'commentID' => 11, 'commentLikeTime' => Carbon::now()->subHours(1)->addMinutes(15)],

            // Likes for Comment 12 (4 likes)
            ['userID' => 2, 'commentID' => 12, 'commentLikeTime' => Carbon::now()->subMinutes(50)->addMinutes(5)],
            ['userID' => 5, 'commentID' => 12, 'commentLikeTime' => Carbon::now()->subMinutes(50)->addMinutes(10)],
            ['userID' => 8, 'commentID' => 12, 'commentLikeTime' => Carbon::now()->subMinutes(50)->addMinutes(15)],
            ['userID' => 13, 'commentID' => 12, 'commentLikeTime' => Carbon::now()->subMinutes(50)->addMinutes(20)],

            // Likes for Comment 13 (6 likes)
            ['userID' => 3, 'commentID' => 13, 'commentLikeTime' => Carbon::now()->subMinutes(25)->addMinutes(5)],
            ['userID' => 4, 'commentID' => 13, 'commentLikeTime' => Carbon::now()->subMinutes(25)->addMinutes(10)],
            ['userID' => 6, 'commentID' => 13, 'commentLikeTime' => Carbon::now()->subMinutes(25)->addMinutes(15)],
            ['userID' => 9, 'commentID' => 13, 'commentLikeTime' => Carbon::now()->subMinutes(25)->addMinutes(20)],
            ['userID' => 10, 'commentID' => 13, 'commentLikeTime' => Carbon::now()->subMinutes(25)->addMinutes(25)],
            ['userID' => 12, 'commentID' => 13, 'commentLikeTime' => Carbon::now()->subMinutes(25)->addMinutes(30)],

            // Likes for Comment 14 (3 likes)
            ['userID' => 5, 'commentID' => 14, 'commentLikeTime' => Carbon::now()->subMinutes(10)->addMinutes(5)],
            ['userID' => 7, 'commentID' => 14, 'commentLikeTime' => Carbon::now()->subMinutes(10)->addMinutes(10)],
            ['userID' => 11, 'commentID' => 14, 'commentLikeTime' => Carbon::now()->subMinutes(10)->addMinutes(15)],
        ];

        // Add created_at and updated_at timestamps
        foreach ($commentLikes as &$like) {
            $like['created_at'] = $like['commentLikeTime'];
            $like['updated_at'] = $like['commentLikeTime'];
        }

        DB::table('comment_likes')->insert($commentLikes);
    }
}