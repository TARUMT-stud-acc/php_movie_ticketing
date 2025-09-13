<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hashtag extends Model
{
    use HasFactory;

    protected $primaryKey = 'hashtagID';
    protected $fillable = ['hashtagName'];

    public function posts()
    {
        return $this->belongsToMany(Post::class, 'post_hashtags', 'hashtagID', 'postID');
    }

    public function postHashtags()
    {
        return $this->hasMany(PostHashtag::class, 'hashtagID', 'hashtagID');
    }
}