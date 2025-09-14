<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'userID';
    
    protected $fillable = [
        'securityQuestionID', 'email', 'phoneNo', 'firstName', 
        'lastName', 'loyaltyPoints', 'securityAnswer', 'password',
        // Add new fields for our customer system
        'name', 'phone', 'user_type', 'security_question', 'security_answer'
    ];

    protected $hidden = [
        'password', 'remember_token', 'securityAnswer'
    ];

    public function securityQuestion()
    {
        return $this->belongsTo(SecurityQuestion::class, 'securityQuestionID', 'securityQuestionID');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'userID', 'userID');
    }

    public function postLikes()
    {
        return $this->hasMany(PostLike::class, 'userID', 'userID');
    }

    public function commentLikes()
    {
        return $this->hasMany(CommentLike::class, 'userID', 'userID');
    }

    public function lockedSeats()
    {
        return $this->hasMany(SeatSchedule::class, 'lockedBy', 'userID');
    }
    
    // Accessor methods to make our new system work with existing database
    public function getIdAttribute()
    {
        return $this->userID;
    }
    
    public function getNameAttribute($value)
    {
        // Use 'name' field if exists, otherwise combine firstName and lastName
        return $value ?? trim(($this->firstName ?? '') . ' ' . ($this->lastName ?? ''));
    }
    
    public function getPhoneAttribute($value)
    {
        // Use 'phone' field if exists, otherwise use phoneNo
        return $value ?? $this->phoneNo;
    }
    
    public function getUserTypeAttribute($value)
    {
        // Default to customer if not set
        return $value ?? 'customer';
    }
    
    // Mutator methods for saving
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        // Also split into firstName and lastName for compatibility
        $parts = explode(' ', trim($value), 2);
        $this->attributes['firstName'] = $parts[0] ?? '';
        $this->attributes['lastName'] = $parts[1] ?? '';
    }
    
    public function setPhoneAttribute($value)
    {
        $this->attributes['phone'] = $value;
        $this->attributes['phoneNo'] = $value; // For compatibility
    }
    
    public function getInitialsAttribute()
    {
        $name = $this->name ?? '';
        $parts = explode(' ', trim($name));
        $initials = '';
        
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        
        return $initials ?: 'U';
    }

        /**
     * Get the posts for the user.
     */
    public function posts()
    {
        return $this->hasMany(Post::class, 'userID', 'userID');
    }

    /**
     * Get the comments for the user.
     */
    public function comments()
    {
        return $this->hasMany(Comment::class, 'userID', 'userID');
    }

    /**
     * Get the likes for the user.
     */
    public function likes()
    {
        return $this->hasMany(PostLike::class, 'userID', 'userID');
    }
}