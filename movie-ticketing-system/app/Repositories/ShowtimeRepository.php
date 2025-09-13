<?php

namespace App\Repositories;

use App\Models\Showtime;
use Carbon\Carbon;

class ShowtimeRepository extends BaseRepository
{
    public function __construct(Showtime $model)
    {
        parent::__construct($model);
    }

    public function getShowtimesByDateGroupedByHall($date, $halls)
    {
        $dateShowtimes = [];
        
        foreach ($halls as $hall) {
            $showtimes = $this->model->where('hallID', $hall->hallID)
                ->where('date', $date)
                ->with('movie')
                ->orderBy('startTime')
                ->get();
            
            if ($showtimes->count() > 0) {
                $dateShowtimes[$hall->hallID] = $showtimes;
            }
        }
        
        return $dateShowtimes;
    }

    public function getCurrentShowtime($hallId, $date)
    {
        return $this->model->where('hallID', $hallId)
            ->where('date', $date)
            ->where('startTime', '<=', Carbon::now()->toTimeString())
            ->where('endTime', '>', Carbon::now()->toTimeString())
            ->with('movie')
            ->first();
    }

    public function hasFutureShowtimes($hallId)
    {
        return $this->model->where('hallID', $hallId)
            ->where('date', '>=', Carbon::now()->toDateString())
            ->exists();
    }

    public function hasTimeConflict($hallId, $date, $startTime, $endTime)
    {
        return $this->model->where('hallID', $hallId)
            ->where('date', $date)
            ->where(function($query) use ($startTime, $endTime) {
                $query->whereBetween('startTime', [$startTime, $endTime])
                    ->orWhereBetween('endTime', [$startTime, $endTime])
                    ->orWhere(function($q) use ($startTime, $endTime) {
                        $q->where('startTime', '<=', $startTime)
                          ->where('endTime', '>=', $endTime);
                    });
            })
            ->exists();
    }
}
