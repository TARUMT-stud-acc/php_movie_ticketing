<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MoviesTableSeeder extends Seeder
{
    public function run()
    {
        // Safely delete existing movies
        DB::table('movies')->delete();
        
        // Reset auto-increment counter
        DB::statement('ALTER TABLE movies AUTO_INCREMENT = 1');

        $movies = [
            // Setapak Central Cinema Movies (1-5)
            [
                'movieTitle' => 'Avengers: Endgame',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 181,
                'ratings' => 'PG-13',
                'category' => 'Superhero',
                'moviePoster' => '/Image/movie1.jpg',
                'description' => 'After the devastating events of Avengers: Infinity War, the universe is in ruins.',
                'status' => 'upcoming', // Will be calculated in real-time
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Spider-Man: No Way Home',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 148,
                'ratings' => 'PG-13',
                'category' => 'Superhero',
                'moviePoster' => '/Image/movie2.jpg',
                'description' => 'With Spider-Man\'s identity now revealed, Peter asks Doctor Strange for help.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Top Gun: Maverick',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 131,
                'ratings' => 'PG-13',
                'category' => 'Action',
                'moviePoster' => '/Image/movie3.jpg',
                'description' => 'After more than thirty years of service as one of the Navy\'s top aviators.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Barbie',
                'genre' => 'Comedy',
                'language' => 'English',
                'duration' => 114,
                'ratings' => 'PG-13',
                'category' => 'Comedy',
                'moviePoster' => '/Image/movie4.jpg',
                'description' => 'Barbie suffers a crisis that leads her to question her world and her existence.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Dune: Part Two',
                'genre' => 'Sci-Fi',
                'language' => 'English',
                'duration' => 166,
                'ratings' => 'PG-13',
                'category' => 'Sci-Fi',
                'moviePoster' => '/Image/movie5.jpg',
                'description' => 'Paul Atreides unites with Chani and the Fremen while seeking revenge.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Sunway Pyramid Cinema Movies (6-9)
            [
                'movieTitle' => 'Oppenheimer',
                'genre' => 'Drama',
                'language' => 'English',
                'duration' => 180,
                'ratings' => 'R',
                'category' => 'Drama',
                'moviePoster' => '/Image/movie6.jpg',
                'description' => 'The story of American scientist J. Robert Oppenheimer.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'The Flash',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 144,
                'ratings' => 'PG-13',
                'category' => 'Superhero',
                'moviePoster' => '/Image/movie7.jpg',
                'description' => 'Barry Allen uses his super speed to change the past.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Elemental',
                'genre' => 'Animation',
                'language' => 'English',
                'duration' => 102,
                'ratings' => 'PG',
                'category' => 'Animation',
                'moviePoster' => '/Image/movie8.jpg',
                'description' => 'In a city where fire, water, land, and air residents live together.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Mid Valley Cinema Movies (9-12) - Fixed numbering
            [
                'movieTitle' => 'Mission Impossible',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 163,
                'ratings' => 'PG-13',
                'category' => 'Action',
                'moviePoster' => '/Image/movie9.jpg',
                'description' => 'Ethan Hunt and his IMF team must track down a dangerous weapon.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Transformers',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 127,
                'ratings' => 'PG-13',
                'category' => 'Action',
                'moviePoster' => '/Image/movie10.jpg',
                'description' => 'An ancient struggle between two Cybertronian races.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Fast X',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 141,
                'ratings' => 'PG-13',
                'category' => 'Action',
                'moviePoster' => '/Image/movie11.jpg',
                'description' => 'Dom Toretto and his family are targeted by the vengeful son.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'The Little Mermaid',
                'genre' => 'Animation',
                'language' => 'English',
                'duration' => 135,
                'ratings' => 'PG',
                'category' => 'Animation',
                'moviePoster' => '/Image/movie12.jpg',
                'description' => 'A mermaid princess makes a Faustian bargain.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Pavilion KL Cinema Movies (13-16)
            [
                'movieTitle' => 'John Wick 4',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 169,
                'ratings' => 'R',
                'category' => 'Action',
                'moviePoster' => '/Image/movie13.jpg',
                'description' => 'John Wick uncovers a path to defeating The High Table.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Guardians of the Galaxy Vol. 3',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 150,
                'ratings' => 'PG-13',
                'category' => 'Superhero',
                'moviePoster' => '/Image/movie14.jpg',
                'description' => 'Still reeling from the loss of Gamora, Peter Quill rallies his team.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Ant-Man and the Wasp: Quantumania',
                'genre' => 'Action',
                'language' => 'English',
                'duration' => 125,
                'ratings' => 'PG-13',
                'category' => 'Superhero',
                'moviePoster' => '/Image/movie15.jpg',
                'description' => 'Scott Lang and Hope Van Dyne are dragged into the Quantum Realm.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'movieTitle' => 'Super Mario Bros',
                'genre' => 'Animation',
                'language' => 'English',
                'duration' => 92,
                'ratings' => 'PG',
                'category' => 'Animation',
                'moviePoster' => '/Image/movie16.jpg',
                'description' => 'The story of The Super Mario Bros. on their journey.',
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('movies')->insert($movies);
        
        $this->command->info('Created ' . count($movies) . ' movies with real-time status calculation.');
    }
}