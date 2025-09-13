<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Showtime extends Model
{
    use HasFactory;

    protected $primaryKey = 'showtimeID';
    
    protected $fillable = [
        'movieID', 'hallID', 'startTime', 'endTime', 'date'
    ];

    protected $casts = [
        'date' => 'date',
        'startTime' => 'datetime:H:i:s',
        'endTime' => 'datetime:H:i:s',
    ];

    // Accessor to check if showtime is in past
    public function getIsPastAttribute()
    {
        $showDateTime = Carbon::parse($this->date->format('Y-m-d') . ' ' . $this->startTime->format('H:i:s'));
        return $showDateTime->isPast();
    }

    // Accessor to check if showtime is in future
    public function getIsFutureAttribute()
    {
        $showDateTime = Carbon::parse($this->date->format('Y-m-d') . ' ' . $this->startTime->format('H:i:s'));
        return $showDateTime->isFuture();
    }

    // Accessor to check if showtime is currently playing
    public function getIsCurrentAttribute()
    {
        $now = Carbon::now();
        $showStartDateTime = Carbon::parse($this->date->format('Y-m-d') . ' ' . $this->startTime->format('H:i:s'));
        $showEndDateTime = Carbon::parse($this->date->format('Y-m-d') . ' ' . $this->endTime->format('H:i:s'));
        
        return $now->between($showStartDateTime, $showEndDateTime);
    }

    // Accessor to get status of the showtime
    public function getStatusAttribute()
    {
        if ($this->is_current) {
            return 'playing';
        } elseif ($this->is_past) {
            return 'ended';
        } else {
            return 'upcoming';
        }
    }

    // Accessor to get cinema through hall relationship
    public function getCinemaIdAttribute()
    {
        return $this->hall ? $this->hall->cinemaID : null;
    }

    public function movie()
    {
        return $this->belongsTo(Movie::class, 'movieID', 'movieID');
    }

    public function cinema()
    {
        return $this->hasOneThrough(
            Cinema::class,
            Hall::class,
            'hallID', // Foreign key on halls table
            'cinemaID', // Foreign key on cinemas table
            'hallID', // Local key on showtimes table
            'cinemaID' // Local key on halls table
        );
    }

    public function hall()
    {
        return $this->belongsTo(Hall::class, 'hallID', 'hallID');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'showtimeID', 'showtimeID');
    }

    public function seatSchedules()
    {
        return $this->hasMany(SeatSchedule::class, 'showtimeID', 'showtimeID');
    }

    public function bookingSeats()
    {
        return $this->hasMany(BookingSeat::class, 'showtimeID', 'showtimeID');
    }

    /**
     * Scope to get showtimes within the allowed range (past 30 days to future 14 days)
     */
    public function scopeWithinRange($query)
    {
        $startDate = Carbon::now()->subDays(30)->toDateString();
        $endDate = Carbon::now()->addDays(14)->toDateString();
        
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope to get today's showtimes
     */
    public function scopeToday($query)
    {
        return $query->where('date', Carbon::now()->toDateString());
    }

    /**
     * Scope to get past showtimes
     */
    public function scopePast($query)
    {
        $now = Carbon::now();
        return $query->where(function ($q) use ($now) {
            $q->where('date', '<', $now->toDateString())
              ->orWhere(function ($subQ) use ($now) {
                  $subQ->where('date', $now->toDateString())
                       ->where('endTime', '<', $now->toTimeString());
              });
        });
    }

    /**
     * Scope to get future showtimes
     */
    public function scopeFuture($query)
    {
        $now = Carbon::now();
        return $query->where(function ($q) use ($now) {
            $q->where('date', '>', $now->toDateString())
              ->orWhere(function ($subQ) use ($now) {
                  $subQ->where('date', $now->toDateString())
                       ->where('startTime', '>', $now->toTimeString());
              });
        });
    }

    /**
     * Scope to get current playing showtimes
     */
    public function scopeCurrent($query)
    {
        $now = Carbon::now();
        return $query->where('date', $now->toDateString())
                    ->where('startTime', '<=', $now->toTimeString())
                    ->where('endTime', '>', $now->toTimeString());
    }

    /**
     * Scope to filter by cinema through hall relationship
     */
    public function scopeByCinema($query, $cinemaId)
    {
        return $query->whereHas('hall', function ($q) use ($cinemaId) {
            $q->where('cinemaID', $cinemaId);
        });
    }

    /**
     * Get the cinema this showtime belongs to
     */
    public function getCinema()
    {
        return $this->hall ? $this->hall->cinema : null;
    }
}