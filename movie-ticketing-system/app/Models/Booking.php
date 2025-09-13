<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\state\booking\PendingState;
use App\Models\state\booking\CanceledState;
use App\Models\state\booking\SucceededState;
use App\Models\state\booking\BookingState;


class Booking extends Model
{
    use HasFactory;

    protected $primaryKey = 'bookingID';

    protected $fillable = [
        'showtimeID',
        'userID',
        'bookingDate',
        'status',
        'totalAmount',
        // Add compatibility fields
        'showtime_id', 'user_id', 'total_price', 'adult_count', 'child_count'
    ];
    public function getState(): BookingState
    {
        return match ($this->status) {
            'pending' => new PendingState(),
            'canceled' => new CanceledState(),
            'succeed' => new SucceededState(),
            default => throw new \Exception("Unknown booking status: {$this->status}")
        };
    }

    public function setState(BookingState $state): void
    {
        $this->status = $state->getStatus();
        $this->save();
    }

    public function showtime()
    {
        return $this->belongsTo(Showtime::class, 'showtimeID', 'showtimeID');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userID', 'userID');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'bookingID', 'bookingID');
    }

    public function bookingSeats()
    {
        return $this->hasMany(BookingSeat::class, 'bookingID', 'bookingID');
    }
    
    // Accessor methods for compatibility
    public function getIdAttribute()
    {
        return $this->bookingID;
    }
    
    public function getTotalPriceAttribute()
    {
        return $this->totalAmount;
    }
    
    public function getCreatedAtAttribute($value)
    {
        return $this->bookingDate ? \Carbon\Carbon::parse($this->bookingDate) : $value;
    }
}