<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HashtagsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $hashtags = [
            ['hashtag' => 'ActionMovies'],
            ['hashtag' => 'ComedyFilms'],
            ['hashtag' => 'SciFi'],
            ['hashtag' => 'Horror'],
            ['hashtag' => 'RomCom'],
            ['hashtag' => 'Drama'],
            ['hashtag' => 'Documentary'],
            ['hashtag' => 'ClassicCinema'],
            ['hashtag' => 'NewReleases'],
            ['hashtag' => 'Marathon'],
            ['hashtag' => 'FilmReview'],
            ['hashtag' => 'MovieNight'],
            ['hashtag' => 'OscarWorthy'],
            ['hashtag' => 'IndieFilm'],
            ['hashtag' => 'Animation'],
            ['hashtag' => 'Fantasy'],
            ['hashtag' => 'Thriller'],
            ['hashtag' => 'FamilyFriendly'],
            ['hashtag' => 'Cinematography'],
            ['hashtag' => 'DirectorSpotlight'],
            ['hashtag' => 'ActorPerformance'],
            ['hashtag' => 'MovieTrivia'],
            ['hashtag' => 'FilmTheory'],
            ['hashtag' => 'BoxOffice'],
            ['hashtag' => 'StreamingNow'],
        ];

        DB::table('hashtags')->insert($hashtags);
    }
}