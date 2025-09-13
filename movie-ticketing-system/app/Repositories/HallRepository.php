<?php

namespace App\Repositories;

use App\Models\Hall;
use Illuminate\Support\Collection;

class HallRepository extends BaseRepository
{
    public function __construct(Hall $model)
    {
        parent::__construct($model);
    }

    public function getHallsByCinema($cinemaId): Collection
    {
        return $this->model->where('cinemaID', $cinemaId)->get();
    }

    public function findWithCinema($hallId)
    {
        return $this->model->with('cinema')->findOrFail($hallId);
    }

    public function getHallsWithShowtimes($cinemaId, $date)
    {
        return $this->model->where('cinemaID', $cinemaId)
            ->with(['showtimes' => function($query) use ($date) {
                $query->where('date', $date)
                    ->with('movie')
                    ->orderBy('startTime');
            }])
            ->get();
    }
}