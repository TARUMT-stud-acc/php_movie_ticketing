<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeatSchedule extends Model
{
    use HasFactory;

    protected $primaryKey = 'seatScheduleID';
    protected $fillable = ['seatID', 'showtimeID', 'status', 'lockedAt', 'lockedBy'];

    public function seat()
    {
        return $this->belongsTo(Seat::class, 'seatID', 'seatID');
    }

    public function showtime()
    {
        return $this->belongsTo(Showtime::class, 'showtimeID', 'showtimeID');
    }

    public function lockedByUser()
    {
        return $this->belongsTo(User::class, 'lockedBy', 'userID');
    }
}