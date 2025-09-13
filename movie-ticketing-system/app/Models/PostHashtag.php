<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostHashtag extends Model
{
    use HasFactory;

    protected $primaryKey = 'postHashtagID';
    protected $fillable = ['postID', 'hashtagID', 'noOfHashTags'];

    public function post()
    {
        return $this->belongsTo(Post::class, 'postID', 'postID');
    }

    public function hashtag()
    {
        return $this->belongsTo(Hashtag::class, 'hashtagID', 'hashtagID');
    }
}