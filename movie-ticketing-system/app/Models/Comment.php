<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;

    protected $primaryKey = 'commentID';
    protected $fillable = ['userID', 'postID', 'commentContent', 'commentnoOfLikes', 'commentTime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'userID', 'userID');
    }

    public function post()
    {
        return $this->belongsTo(Post::class, 'postID', 'postID');
    }

    public function commentLikes()
    {
        return $this->hasMany(CommentLike::class, 'commentID', 'commentID');
    }
}