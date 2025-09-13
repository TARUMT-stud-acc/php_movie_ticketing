<?php

namespace App\Services\Commands;

use App\Models\Movie;
use App\Models\Showtime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CreateMovieCommand implements MovieCommandInterface
{
    private array $movieData;
    private array $showtimeData;
    private ?Movie $createdMovie = null;
    private ?Showtime $createdShowtime = null;

    public function __construct(array $movieData, array $showtimeData)
    {
        $this->movieData = $movieData;
        $this->showtimeData = $showtimeData;
    }

    public function execute(): mixed
    {
        try {
            DB::beginTransaction();

            // Set movie status to upcoming by default
            $this->movieData['status'] = 'upcoming';

            // Create movie
            $this->createdMovie = Movie::create($this->movieData);

            // Calculate end time based on duration
            $startTime = Carbon::parse($this->showtimeData['startTime']);
            $endTime = $startTime->copy()->addMinutes($this->movieData['duration']);

            // Check for time conflicts
            $conflict = Showtime::where('hallID', $this->showtimeData['hallID'])
                ->where('date', $this->showtimeData['date'])
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->whereBetween('startTime', [$startTime->format('H:i:s'), $endTime->format('H:i:s')])
                        ->orWhereBetween('endTime', [$startTime->format('H:i:s'), $endTime->format('H:i:s')])
                        ->orWhere(function ($q) use ($startTime, $endTime) {
                            $q->where('startTime', '<=', $startTime->format('H:i:s'))
                              ->where('endTime', '>=', $endTime->format('H:i:s'));
                        });
                })
                ->exists();

            if ($conflict) {
                throw new \Exception('Time slot conflicts with existing showtime');
            }

            // Create showtime
            $this->createdShowtime = Showtime::create([
                'movieID' => $this->createdMovie->movieID,
                'cinemaID' => $this->showtimeData['cinemaID'],
                'hallID' => $this->showtimeData['hallID'],
                'date' => $this->showtimeData['date'],
                'startTime' => $startTime->format('H:i:s'),
                'endTime' => $endTime->format('H:i:s'),
            ]);

            DB::commit();

            Log::info('Movie and showtime created successfully', [
                'movie_id' => $this->createdMovie->movieID,
                'showtime_id' => $this->createdShowtime->showtimeID
            ]);

            return [
                'movie' => $this->createdMovie,
                'showtime' => $this->createdShowtime
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create movie and showtime', [
                'error' => $e->getMessage(),
                'movie_data' => $this->movieData,
                'showtime_data' => $this->showtimeData
            ]);
            throw $e;
        }
    }

    public function undo(): mixed
    {
        try {
            DB::beginTransaction();

            if ($this->createdShowtime) {
                $this->createdShowtime->delete();
            }

            if ($this->createdMovie) {
                $this->createdMovie->delete();
            }

            DB::commit();

            Log::info('Movie and showtime creation undone');

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to undo movie creation', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getDescription(): string
    {
        return "Create movie: " . ($this->movieData['movieTitle'] ?? 'Unknown');
    }
}