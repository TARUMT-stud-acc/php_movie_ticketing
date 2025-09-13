<?php

namespace App\Services\Commands;

use App\Models\Movie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeleteMovieCommand implements MovieCommandInterface
{
    private int $movieId;
    private array $movieData = [];
    private array $showtimesData = [];

    public function __construct(int $movieId)
    {
        $this->movieId = $movieId;
    }

    public function execute(): mixed
    {

        return DB::transaction(function () {
            try {
                $movie = Movie::with('showtimes')->findOrFail($this->movieId);

                $showtimeIds = $movie->showtimes()->pluck('showtimeID');
                $this->movieData = $movie->toArray();
                $this->showtimesData = $movie->showtimes->toArray();

                if ($showtimeIds->isNotEmpty()) {
                    DB::table('seat_schedules')->whereIn('showtimeID', $showtimeIds)->delete();
                }

                $movie->showtimes()->delete();
                
                $movie->delete();

                Log::info('Movie and all related data deleted successfully', ['movie_id' => $this->movieId]);

                return true;

            } catch (\Exception $e) {
                Log::error('Failed to delete movie', [
                    'movie_id' => $this->movieId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString() 
                ]);
                throw $e;
            }
        });
    }

  
    public function undo(): mixed
    {
        try {
            if (empty($this->movieData)) {
                Log::warning('No movie data to undo deletion.', ['original_movie_id' => $this->movieId]);
                return false;
            }

            return DB::transaction(function () {

                $movie = Movie::create($this->movieData);

                if (!empty($this->showtimesData)) {
                    foreach ($this->showtimesData as $showtimeData) {

                        unset($showtimeData['showtimeID']);
                        $showtimeData['movieID'] = $movie->movieID; 
                        $movie->showtimes()->create($showtimeData);
                    }
                }

                Log::info('Movie deletion undone', ['new_movie_id' => $movie->movieID]);
                return $movie;
            });

        } catch (\Exception $e) {
            Log::error('Failed to undo movie deletion', [
                'original_movie_id' => $this->movieId,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

   
    public function getDescription(): string
    {
        $movieTitle = $this->movieData['movieTitle'] ?? "ID: {$this->movieId}";
        return "Deleted movie '{$movieTitle}' and all its showtimes.";
    }
}
