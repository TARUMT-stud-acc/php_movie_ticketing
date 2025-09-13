<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostLike extends Model
{
    use HasFactory;

    protected $primaryKey = 'postLikeID';
    protected $fillable = ['userID', 'postID', 'postLikeTime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'userID', 'userID');
    }

    public function post()
    {
        return $this->belongsTo(Post::class, 'postID', 'postID');
    }
}