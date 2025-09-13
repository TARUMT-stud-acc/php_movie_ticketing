<?php

namespace App\Repositories;

use App\Models\Movie;

class MovieRepository extends BaseRepository
{
    public function __construct(Movie $model)
    {
        parent::__construct($model);
    }

    public function getAvailableMovies()
    {
        return $this->model->where('status', 'active')
            ->orderBy('movieTitle')
            ->get();
    }
}