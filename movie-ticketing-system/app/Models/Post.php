<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $primaryKey = 'postID';
    
    protected $fillable = [
        'userID', 'postTitle', 'postContent', 'noOfLikes', 'noOfComments', 'createdTime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'userID', 'userID');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'postID', 'postID');
    }

    public function postHashtags()
    {
        return $this->hasMany(PostHashtag::class, 'postID', 'postID');
    }

    public function postLikes()
    {
        return $this->hasMany(PostLike::class, 'postID', 'postID');
    }

    public function hashtags()
    {
        return $this->belongsToMany(Hashtag::class, 'post_hashtags', 'postID', 'hashtagID');
    }
}