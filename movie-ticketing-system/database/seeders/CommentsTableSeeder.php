<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CommentsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $comments = [
            // Comments for Post 1 (Best Movie of the Year!)
            [
                'userID' => 3, // Jane Smith
                'postID' => 1,
                'parent_comment_id' => null,
                'content' => 'I totally agree! The action sequences were incredible.',
                'commentnoOfLikes' => 5,
                'commentTime' => Carbon::now()->subDays(2)->addMinutes(30),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subDays(2)->addMinutes(30),
                'updated_at' => Carbon::now()->subDays(2)->addMinutes(30),
            ],
            [
                'userID' => 4, // Michael Johnson
                'postID' => 1,
                'parent_comment_id' => null,
                'content' => 'Which theater did you watch it in? I heard the IMAX experience is amazing for this one.',
                'commentnoOfLikes' => 3,
                'commentTime' => Carbon::now()->subDays(2)->addHours(1),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subDays(2)->addHours(1),
                'updated_at' => Carbon::now()->subDays(2)->addHours(1),
            ],
            [
                'userID' => 2, // John Doe (OP)
                'postID' => 1,
                'parent_comment_id' => 2, // Reply to Michael
                'content' => 'I watched it at the downtown IMAX. Definitely worth the premium!',
                'commentnoOfLikes' => 2,
                'commentTime' => Carbon::now()->subDays(2)->addHours(2),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subDays(2)->addHours(2),
                'updated_at' => Carbon::now()->subDays(2)->addHours(2),
            ],

            // Comments for Post 2 (Romantic Comedy Recommendations)
            [
                'userID' => 5, // Sarah Wilson
                'postID' => 2,
                'parent_comment_id' => null,
                'content' => 'You should check out "Always Be My Maybe" on Netflix! It\'s hilarious and heartwarming.',
                'commentnoOfLikes' => 4,
                'commentTime' => Carbon::now()->subDays(1)->addMinutes(15),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subDays(1)->addMinutes(15),
                'updated_at' => Carbon::now()->subDays(1)->addMinutes(15),
            ],
            [
                'userID' => 6, // David Brown
                'postID' => 2,
                'parent_comment_id' => null,
                'content' => 'I recently enjoyed "Palm Springs" - great chemistry between the leads!',
                'commentnoOfLikes' => 3,
                'commentTime' => Carbon::now()->subDays(1)->addMinutes(45),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subDays(1)->addMinutes(45),
                'updated_at' => Carbon::now()->subDays(1)->addMinutes(45),
            ],

            // Comments for Post 3 (Classic Movies Night)
            [
                'userID' => 7, // Emily Davis
                'postID' => 3,
                'parent_comment_id' => null,
                'content' => 'Those are great choices! Can I suggest adding "Citizen Kane" to the lineup?',
                'commentnoOfLikes' => 6,
                'commentTime' => Carbon::now()->subHours(11),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subHours(11),
                'updated_at' => Carbon::now()->subHours(11),
            ],
            [
                'userID' => 8, // Robert Miller
                'postID' => 3,
                'parent_comment_id' => null,
                'content' => 'I\'d love to join! Should I bring any snacks?',
                'commentnoOfLikes' => 2,
                'commentTime' => Carbon::now()->subHours(10),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subHours(10),
                'updated_at' => Carbon::now()->subHours(10),
            ],

            // Comments for Post 4 (Movie Marathon Success!)
            [
                'userID' => 9, // Linda Anderson
                'postID' => 4,
                'parent_comment_id' => null,
                'content' => 'That\'s impressive! How many bathroom breaks did you take?',
                'commentnoOfLikes' => 7,
                'commentTime' => Carbon::now()->subHours(5),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subHours(5),
                'updated_at' => Carbon::now()->subHours(5),
            ],
            [
                'userID' => 5, // Sarah Wilson (OP)
                'postID' => 4,
                'parent_comment_id' => 8, // Reply to Linda
                'content' => 'We planned strategic breaks between movies! Essential for any marathon.',
                'commentnoOfLikes' => 4,
                'commentTime' => Carbon::now()->subHours(4),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subHours(4),
                'updated_at' => Carbon::now()->subHours(4),
            ],

            // Comments for Post 5 (Underrated Sci-Fi Gems)
            [
                'userID' => 10, // James Taylor
                'postID' => 5,
                'parent_comment_id' => null,
                'content' => 'Check out "Coherence" - mind-bending and made on a tiny budget!',
                'commentnoOfLikes' => 5,
                'commentTime' => Carbon::now()->subHours(2),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subHours(2),
                'updated_at' => Carbon::now()->subHours(2),
            ],
            [
                'userID' => 11, // Patricia Thomas
                'postID' => 5,
                'parent_comment_id' => null,
                'content' => '"Primer" is another great one if you like complex time travel stories.',
                'commentnoOfLikes' => 3,
                'commentTime' => Carbon::now()->subHours(1),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subHours(1),
                'updated_at' => Carbon::now()->subHours(1),
            ],

            // Comments for Post 6 (Documentary Recommendations)
            [
                'userID' => 12, // William Jackson
                'postID' => 6,
                'parent_comment_id' => null,
                'content' => '"Chasing Ice" is a powerful documentary about climate change.',
                'commentnoOfLikes' => 4,
                'commentTime' => Carbon::now()->subMinutes(50),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subMinutes(50),
                'updated_at' => Carbon::now()->subMinutes(50),
            ],

            // Comments for Post 7 (Best Cinematography)
            [
                'userID' => 13, // Another customer
                'postID' => 7,
                'parent_comment_id' => null,
                'content' => '"The Revenant" has some of the most beautiful natural lighting I\'ve ever seen.',
                'commentnoOfLikes' => 6,
                'commentTime' => Carbon::now()->subMinutes(25),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subMinutes(25),
                'updated_at' => Carbon::now()->subMinutes(25),
            ],

            // Comments for Post 8 (Family Movie Night Ideas)
            [
                'userID' => 3, // Jane Smith
                'postID' => 8,
                'parent_comment_id' => null,
                'content' => 'My family loves "The Incredibles" - fun for all ages!',
                'commentnoOfLikes' => 3,
                'commentTime' => Carbon::now()->subMinutes(10),
                'is_deleted' => false,
                'created_at' => Carbon::now()->subMinutes(10),
                'updated_at' => Carbon::now()->subMinutes(10),
            ],
        ];

        DB::table('comments')->insert($comments);
    }
}