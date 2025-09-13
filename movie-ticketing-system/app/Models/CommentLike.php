<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentLike extends Model
{
    use HasFactory;

    protected $primaryKey = 'commentLikesID';
    protected $fillable = ['userID', 'commentID', 'commentLikeTime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'userID', 'userID');
    }

    public function comment()
    {
        return $this->belongsTo(Comment::class, 'commentID', 'commentID');
    }
}