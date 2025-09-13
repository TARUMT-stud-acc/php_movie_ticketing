<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingSeat extends Model
{
    use HasFactory;

    protected $primaryKey = 'bookingSeatID';
    protected $fillable = ['seatID', 'bookingID', 'showtimeID', 'price'];

    public function seat()
    {
        return $this->belongsTo(Seat::class, 'seatID', 'seatID');
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'bookingID', 'bookingID');
    }

    public function showtime()
    {
        return $this->belongsTo(Showtime::class, 'showtimeID', 'showtimeID');
    }
}