<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PostHashtagsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $postHashtags = [
            // Post 1: Best Movie of the Year! - Action movie
            ['postID' => 1, 'hashtagID' => 1],  // ActionMovies
            ['postID' => 1, 'hashtagID' => 9],  // NewReleases
            ['postID' => 1, 'hashtagID' => 24], // BoxOffice
            
            // Post 2: Romantic Comedy Recommendations
            ['postID' => 2, 'hashtagID' => 5],  // RomCom
            ['postID' => 2, 'hashtagID' => 2],  // ComedyFilms
            ['postID' => 2, 'hashtagID' => 25], // StreamingNow
            
            // Post 3: Classic Movies Night
            ['postID' => 3, 'hashtagID' => 8],  // ClassicCinema
            ['postID' => 3, 'hashtagID' => 6],  // Drama
            ['postID' => 3, 'hashtagID' => 12], // MovieNight
            
            // Post 4: Movie Marathon Success! - Lord of the Rings
            ['postID' => 4, 'hashtagID' => 10], // Marathon
            ['postID' => 4, 'hashtagID' => 16], // Fantasy
            ['postID' => 4, 'hashtagID' => 9],  // NewReleases
            
            // Post 5: Underrated Sci-Fi Gems
            ['postID' => 5, 'hashtagID' => 3],  // SciFi
            ['postID' => 5, 'hashtagID' => 14], // IndieFilm
            ['postID' => 5, 'hashtagID' => 11], // FilmReview
            
            // Post 6: Documentary Recommendations
            ['postID' => 6, 'hashtagID' => 7],  // Documentary
            ['postID' => 6, 'hashtagID' => 11], // FilmReview
            ['postID' => 6, 'hashtagID' => 25], // StreamingNow
            
            // Post 7: Best Cinematography I've Seen
            ['postID' => 7, 'hashtagID' => 19], // Cinematography
            ['postID' => 7, 'hashtagID' => 13], // OscarWorthy
            ['postID' => 7, 'hashtagID' => 20], // DirectorSpotlight
            
            // Post 8: Family Movie Night Ideas
            ['postID' => 8, 'hashtagID' => 18], // FamilyFriendly
            ['postID' => 8, 'hashtagID' => 15], // Animation
            ['postID' => 8, 'hashtagID' => 2],  // ComedyFilms
        ];

        DB::table('post_hashtags')->insert($postHashtags);
    }
}