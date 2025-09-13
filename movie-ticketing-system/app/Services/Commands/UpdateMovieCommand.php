<?php
namespace App\Services\Commands;

use App\Models\Movie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateMovieCommand implements MovieCommandInterface
{
    private int $movieId;
    private array $newData;
    private array $originalData = [];
    private ?Movie $movie = null;

    public function __construct(int $movieId, array $newData)
    {
        $this->movieId = $movieId;
        $this->newData = $newData;
    }

    public function execute(): mixed
    {
        try {
            DB::beginTransaction();

            $this->movie = Movie::findOrFail($this->movieId);
            
            // Store original data for undo
            $this->originalData = $this->movie->toArray();

            // Update movie
            $this->movie->update($this->newData);

            DB::commit();

            Log::info('Movie updated successfully', [
                'movie_id' => $this->movieId,
                'changes' => $this->newData
            ]);

            return $this->movie->fresh();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update movie', [
                'movie_id' => $this->movieId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function undo(): mixed
    {
        try {
            if ($this->movie && !empty($this->originalData)) {
                DB::beginTransaction();
                
                $this->movie->update($this->originalData);
                
                DB::commit();

                Log::info('Movie update undone', ['movie_id' => $this->movieId]);
                
                return $this->movie->fresh();
            }
            return false;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to undo movie update', [
                'movie_id' => $this->movieId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function getDescription(): string
    {
        return "Update movie ID: {$this->movieId}";
    }
}