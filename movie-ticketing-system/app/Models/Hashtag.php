<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Hashtag extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'hashtag',
    ];

    /**
     * Get the posts that belong to the hashtag.
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_hashtags', 'hashtagID', 'postID');
    }

    /**
     * Get the post count for the hashtag.
     */
    public function getPostCountAttribute()
    {
        return $this->posts()->count();
    }

    /**
     * Scope to get popular hashtags.
     */
    public function scopePopular($query, $limit = 10)
    {
        return $query->withCount('posts')
                    ->orderBy('posts_count', 'desc')
                    ->orderBy('hashtag', 'asc')
                    ->limit($limit);
    }
}
