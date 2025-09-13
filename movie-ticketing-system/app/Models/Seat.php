<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Seat extends Model
{
    use HasFactory;

    protected $primaryKey = 'seatID';
    protected $fillable = ['hallID', 'seatNumber', 'seatRow', 'seatStatus', 'seatPrice'];

    public function hall()
    {
        return $this->belongsTo(Hall::class, 'hallID', 'hallID');
    }

    public function seatSchedules()
    {
        return $this->hasMany(SeatSchedule::class, 'seatID', 'seatID');
    }

    public function bookingSeats()
    {
        return $this->hasMany(BookingSeat::class, 'seatID', 'seatID');
    }
}