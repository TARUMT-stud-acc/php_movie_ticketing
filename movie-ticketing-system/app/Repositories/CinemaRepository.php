<?php

namespace App\Repositories;

use App\Models\Cinema;

class CinemaRepository extends BaseRepository
{
    public function __construct(Cinema $model)
    {
        parent::__construct($model);
    }

    public function getCinemaWithHalls($cinemaId)
    {
        return $this->model->with('halls')->findOrFail($cinemaId);
    }
}