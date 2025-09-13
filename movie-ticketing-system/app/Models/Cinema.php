<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Cinema extends Model
{
    use HasFactory;

    protected $primaryKey = 'cinemaID';
    
    protected $fillable = ['cinemaName'];

    public function halls()
    {
        return $this->hasMany(Hall::class, 'cinemaID', 'cinemaID');
    }

    public function showtimes()
    {
        return $this->hasManyThrough(
            Showtime::class,
            Hall::class,
            'cinemaID',  // Foreign key on halls table
            'hallID',    // Foreign key on showtimes table
            'cinemaID',  // Local key on cinemas table
            'hallID'     // Local key on halls table
        );
    }

    // Get showtimes for a specific date
    public function showtimesByDate($date)
    {
        return $this->showtimes()->where('date', $date);
    }

    // Get showtimes for a specific movie
    public function showtimesByMovie($movieID)
    {
        return $this->showtimes()->where('movieID', $movieID);
    }

    // Get movies showing at this cinema
    public function movies()
    {
        return $this->hasManyThrough(
            Movie::class,
            Showtime::class,
            'cinemaID', // Foreign key on showtimes table
            'movieID',  // Foreign key on movies table
            'cinemaID', // Local key on cinemas table
            'movieID'   // Local key on showtimes table
        )->distinct();
    }

    // Get today's showtimes
    public function todayShowtimes()
    {
        $today = Carbon::now()->toDateString();
        return $this->showtimes()
            ->where('date', $today)
            ->with(['movie', 'hall'])
            ->orderBy('startTime')
            ->get();
    }

    // Get halls with their real-time status
    public function hallsWithStatus()
    {
        return $this->halls()->get()->map(function ($hall) {
            return [
                'hallID' => $hall->hallID,
                'hallName' => $hall->hallName,
                'status' => $hall->real_time_status,
                'notes' => $hall->real_time_notes,
                'todayShowtimes' => $hall->todayShowtimes(),
            ];
        });
    }

    // Get hall status summary for today
    public function getHallStatusSummary()
    {
        $halls = $this->hallsWithStatus();
        
        $summary = [
            'available' => 0,
            'occupied' => 0,
            'cleaning' => 0,
            'maintenance' => 0,
            'total' => $halls->count()
        ];
        
        foreach ($halls as $hall) {
            $summary[$hall['status']]++;
        }
        
        return $summary;
    }

    public function cinema()
    {
        return $this->hasOneThrough(Cinema::class, Hall::class, 'hallID', 'cinemaID', 'hallID', 'cinemaID');
    }
}