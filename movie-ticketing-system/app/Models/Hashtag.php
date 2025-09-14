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
        return $this->belongsToMany(
            Post::class,        // Related model
            'post_hashtags',    // Pivot table
            'hashtagID',        // Foreign key in pivot table for this model (hashtags)
            'postID',          // Foreign key in pivot table for related model (posts)
            'id',              // Primary key of this model (hashtags.id)
            'id'               // Primary key of related model (posts.id)
        );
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
