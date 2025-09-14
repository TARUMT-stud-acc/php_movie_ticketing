<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PostsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $posts = [
            [
                'userID' => 2, // John Doe
                'title' => 'Best Movie of the Year!',
                'content' => 'Just watched the latest action movie and it was absolutely incredible! The special effects were mind-blowing and the storyline kept me on the edge of my seat.',
                'image_path' => 'post_images/action_movie.jpg',
                'noOfLikes' => 24,
                'noOfComments' => 8,
                'createdTime' => Carbon::now()->subDays(2),
                'created_at' => Carbon::now()->subDays(2),
                'updated_at' => Carbon::now()->subDays(2),
            ],
            [
                'userID' => 3, // Jane Smith
                'title' => 'Romantic Comedy Recommendations',
                'content' => 'Looking for some good romantic comedies to watch this weekend. Any recommendations? Preferably something with good chemistry between the leads.',
                'image_path' => null,
                'noOfLikes' => 15,
                'noOfComments' => 12,
                'createdTime' => Carbon::now()->subDays(1),
                'created_at' => Carbon::now()->subDays(1),
                'updated_at' => Carbon::now()->subDays(1),
            ],
            [
                'userID' => 4, // Michael Johnson
                'title' => 'Classic Movies Night',
                'content' => 'Hosting a classic movies night this Friday. Thinking of showing Casablanca and Gone with the Wind. Who\'s interested?',
                'image_path' => 'post_images/classic_movies.jpg',
                'noOfLikes' => 32,
                'noOfComments' => 15,
                'createdTime' => Carbon::now()->subHours(12),
                'created_at' => Carbon::now()->subHours(12),
                'updated_at' => Carbon::now()->subHours(12),
            ],
            [
                'userID' => 5, // Sarah Wilson
                'title' => 'Movie Marathon Success!',
                'content' => 'Just finished a 12-hour movie marathon with friends. We watched the entire Lord of the Rings extended edition. No regrets!',
                'image_path' => 'post_images/marathon.jpg',
                'noOfLikes' => 45,
                'noOfComments' => 20,
                'createdTime' => Carbon::now()->subHours(6),
                'created_at' => Carbon::now()->subHours(6),
                'updated_at' => Carbon::now()->subHours(6),
            ],
            [
                'userID' => 6, // David Brown
                'title' => 'Underrated Sci-Fi Gems',
                'content' => 'What are some underrated sci-fi movies that more people should know about? I feel like there are so many hidden gems out there.',
                'image_path' => null,
                'noOfLikes' => 28,
                'noOfComments' => 18,
                'createdTime' => Carbon::now()->subHours(3),
                'created_at' => Carbon::now()->subHours(3),
                'updated_at' => Carbon::now()->subHours(3),
            ],
            [
                'userID' => 7, // Emily Davis
                'title' => 'Documentary Recommendations',
                'content' => 'Looking for thought-provoking documentaries about climate change and environmental issues. Any suggestions?',
                'image_path' => 'post_images/documentary.jpg',
                'noOfLikes' => 19,
                'noOfComments' => 9,
                'createdTime' => Carbon::now()->subHours(1),
                'created_at' => Carbon::now()->subHours(1),
                'updated_at' => Carbon::now()->subHours(1),
            ],
            [
                'userID' => 8, // Robert Miller
                'title' => 'Best Cinematography I\'ve Seen',
                'content' => 'Just watched a film with absolutely stunning cinematography. The use of color and lighting was masterful. What movies do you think have the best cinematography?',
                'image_path' => 'post_images/cinematography.jpg',
                'noOfLikes' => 37,
                'noOfComments' => 14,
                'createdTime' => Carbon::now()->subMinutes(30),
                'created_at' => Carbon::now()->subMinutes(30),
                'updated_at' => Carbon::now()->subMinutes(30),
            ],
            [
                'userID' => 9, // Linda Anderson
                'title' => 'Family Movie Night Ideas',
                'content' => 'Planning a family movie night with kids aged 8-12. Looking for recommendations that both kids and adults will enjoy.',
                'image_path' => null,
                'noOfLikes' => 22,
                'noOfComments' => 11,
                'createdTime' => Carbon::now()->subMinutes(15),
                'created_at' => Carbon::now()->subMinutes(15),
                'updated_at' => Carbon::now()->subMinutes(15),
            ],
        ];

        DB::table('posts')->insert($posts);
    }
}