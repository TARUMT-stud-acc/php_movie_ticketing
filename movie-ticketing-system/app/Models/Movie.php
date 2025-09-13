<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Movie extends Model
{
    use HasFactory;

    protected $primaryKey = 'movieID';
    
    protected $fillable = [
        'movieTitle', 'genre', 'language', 'duration',
        'ratings', 'category', 'moviePoster', 'description', 'status'
    ];

    // Accessor for dynamic status calculation
    public function getStatusAttribute()
    {
        $now = Carbon::now();
        
        // Check if movie has any current showtimes (playing right now)
        $currentShowtimes = $this->showtimes()
            ->where('date', $now->toDateString())
            ->where('startTime', '<=', $now->toTimeString())
            ->whereRaw('ADDTIME(showtimes.startTime, SEC_TO_TIME(? * 60)) >= ?', [
                $this->duration, 
                $now->toTimeString()
            ])
            ->exists();
        
        if ($currentShowtimes) {
            return 'on show';
        }
        
        // Check if movie has any future showtimes
        $futureShowtimes = $this->showtimes()
            ->where(function($query) use ($now) {
                $query->where('date', '>', $now->toDateString())
                      ->orWhere(function($q) use ($now) {
                          $q->where('date', $now->toDateString())
                            ->where('startTime', '>', $now->toTimeString());
                      });
            })
            ->exists();
        
        if ($futureShowtimes) {
            return 'coming soon';
        }
        
        // Otherwise, it's ended
        return 'ended';
    }

    public function showtimes()
    {
        return $this->hasMany(Showtime::class, 'movieID', 'movieID');
    }

    // Helper method to get showtimes for a specific cinema
    public function showtimesByCinema($cinemaID)
    {
        return $this->showtimes()->where('cinemaID', $cinemaID);
    }

    // Helper method to get showtimes for a specific date
    public function showtimesByDate($date)
    {
        return $this->showtimes()->where('date', $date);
    }
}