<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Hall extends Model
{
    use HasFactory;

    protected $primaryKey = 'hallID';
    
    protected $fillable = [
        'cinemaID', 'hallStatus', 'hallNotes', 'hallName'
    ];

    protected $appends = ['real_time_status', 'real_time_notes', 'current_movie', 'current_showtime'];

    public function cinema()
    {
        return $this->belongsTo(Cinema::class, 'cinemaID', 'cinemaID');
    }

    public function showtimes()
    {
        return $this->hasMany(Showtime::class, 'hallID', 'hallID');
    }

    public function seats()
    {
        return $this->hasMany(Seat::class, 'hallID', 'hallID');
    }

    /**
     * Get real-time hall status based on current time and showtimes
     * Enhanced to properly track all statuses: occupied, cleaning, maintenance, available
     */
    public function getRealTimeStatusAttribute()
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        // Check for maintenance status first (highest priority)
        if ($this->hallStatus === 'maintenance') {
            return 'maintenance';
        }

        // Check if there's a show currently playing (occupied status)
        $currentShow = $this->showtimes()
            ->where('date', $today)
            ->whereTime('startTime', '<=', $currentTime)
            ->whereTime('endTime', '>', $currentTime)
            ->with('movie')
            ->first();

        if ($currentShow) {
            return 'occupied';
        }

        // Check if there was a recent show that ended (cleaning status - 30 minutes after show ends)
        $thirtyMinutesAgo = $now->copy()->subMinutes(30)->toTimeString();
        $recentShow = $this->showtimes()
            ->where('date', $today)
            ->whereTime('endTime', '>', $thirtyMinutesAgo)
            ->whereTime('endTime', '<=', $currentTime)
            ->with('movie')
            ->first();

        if ($recentShow) {
            return 'cleaning';
        }

        // Default to available if none of the above conditions are met
        return 'available';
    }

    /**
     * Get real-time hall notes based on current status
     */
    public function getRealTimeNotesAttribute()
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        // Check for maintenance status first
        if ($this->hallStatus === 'maintenance') {
            return 'Under maintenance - not available for bookings';
        }

        // Check if there's a show currently playing
        $currentShow = $this->showtimes()
            ->where('date', $today)
            ->whereTime('startTime', '<=', $currentTime)
            ->whereTime('endTime', '>', $currentTime)
            ->with('movie')
            ->first();

        if ($currentShow) {
            $endTime = Carbon::parse($currentShow->endTime)->format('g:i A');
            return "Currently screening: {$currentShow->movie->movieTitle} until {$endTime}";
        }

        // Check if there was a recent show - cleaning status
        $thirtyMinutesAgo = $now->copy()->subMinutes(30)->toTimeString();
        $recentShow = $this->showtimes()
            ->where('date', $today)
            ->whereTime('endTime', '>', $thirtyMinutesAgo)
            ->whereTime('endTime', '<=', $currentTime)
            ->with('movie')
            ->first();

        if ($recentShow) {
            $endedTime = Carbon::parse($recentShow->endTime)->format('g:i A');
            return "Cleaning after screening: {$recentShow->movie->movieTitle} (ended at {$endedTime})";
        }

        // Check if there's a show starting soon (within next 30 minutes) - preparation
        $thirtyMinutesLater = $now->copy()->addMinutes(30)->toTimeString();
        $upcomingShow = $this->showtimes()
            ->where('date', $today)
            ->whereTime('startTime', '>', $currentTime)
            ->whereTime('startTime', '<=', $thirtyMinutesLater)
            ->with('movie')
            ->first();

        if ($upcomingShow) {
            $startTime = Carbon::parse($upcomingShow->startTime)->format('g:i A');
            return "Preparing for: {$upcomingShow->movie->movieTitle} at {$startTime}";
        }

        // Check if there are any shows scheduled today
        $todayShowCount = $this->showtimes()
            ->where('date', $today)
            ->count();

        if ($todayShowCount > 0) {
            $nextShow = $this->showtimes()
                ->where('date', $today)
                ->whereTime('startTime', '>', $currentTime)
                ->with('movie')
                ->orderBy('startTime')
                ->first();

            if ($nextShow) {
                $startTime = Carbon::parse($nextShow->startTime)->format('g:i A');
                return "Next show: {$nextShow->movie->movieTitle} at {$startTime}";
            } else {
                return 'No more shows scheduled today';
            }
        }

        return 'Available for booking';
    }

    /**
     * Get current movie information
     */
    public function getCurrentMovieAttribute()
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        $currentShow = $this->showtimes()
            ->where('date', $today)
            ->whereTime('startTime', '<=', $currentTime)
            ->whereTime('endTime', '>', $currentTime)
            ->with('movie')
            ->first();

        return $currentShow ? $currentShow->movie : null;
    }

    /**
     * Get current showtime information
     */
    public function getCurrentShowtimeAttribute()
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        return $this->showtimes()
            ->where('date', $today)
            ->whereTime('startTime', '<=', $currentTime)
            ->whereTime('endTime', '>', $currentTime)
            ->with('movie')
            ->first();
    }

    /**
     * Get today's showtimes for this hall
     */
    public function todayShowtimes()
    {
        $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        return $this->showtimes()
            ->where('date', $today)
            ->with('movie')
            ->orderBy('startTime')
            ->get();
    }

    /**
     * Check if hall has any shows today
     */
    public function hasShowsToday()
    {
        $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        return $this->showtimes()
            ->where('date', $today)
            ->exists();
    }

    /**
     * Get next showtime for this hall today
     */
    public function getNextShowtimeAttribute()
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        return $this->showtimes()
            ->where('date', $today)
            ->whereTime('startTime', '>', $currentTime)
            ->with('movie')
            ->orderBy('startTime')
            ->first();
    }

    /**
     * Get status for a specific date (used by composite pattern)
     */
    public function getStatusForDate($date)
    {
        $selectedDate = Carbon::parse($date, 'Asia/Kuala_Lumpur');
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();

        // For today, use real-time status
        if ($date === $today) {
            return $this->real_time_status;
        }

        // For past dates
        if ($selectedDate->isPast()) {
            return 'past-date';
        }

        // For future dates, check maintenance status first
        if ($this->hallStatus === 'maintenance') {
            return 'maintenance';
        }

        // Check if there are showtimes for future dates
        $hasShowtimes = $this->showtimes()
            ->where('date', $date)
            ->exists();

        return $hasShowtimes ? 'occupied' : 'available';
    }

    /**
     * Check if hall can be set to maintenance for emergency (today only)
     */
    public function canSetEmergencyMaintenance()
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        
        // Only allow emergency maintenance for today
        return true; // Admin can set maintenance anytime for emergency
    }

    /**
     * Check if hall can be scheduled for maintenance (future dates)
     */
    public function canScheduleMaintenance($date)
    {
        $selectedDate = Carbon::parse($date, 'Asia/Kuala_Lumpur');
        $now = Carbon::now('Asia/Kuala_Lumpur');
        
        // Can schedule maintenance for today or future dates
        return $selectedDate->greaterThanOrEqualTo($now->startOfDay());
    }
}