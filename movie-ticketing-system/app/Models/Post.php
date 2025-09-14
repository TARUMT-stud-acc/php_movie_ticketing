<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Log;
use App\Events\PostCreated;
use App\Events\PostUpdated;
use App\Events\PostDeleted;

class Post extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     * 
     * SECURITY: Only allow specific fields to prevent mass assignment vulnerabilities
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'content',
        'image_path',
        'userID',
    ];

    /**
     * The attributes that should NOT be mass assignable
     * 
     * SECURITY: Protect sensitive fields from mass assignment
     *
     * @var array<int, string>
     */
    protected $guarded = [
        'id',
        'noOfLikes',
        'noOfComments',
        'created_at',
        'updated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'noOfLikes' => 'integer',
        'noOfComments' => 'integer',
    ];

    /**
     * Get the comments for the post.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'postID', 'id')->whereNull('parent_comment_id');
    }

    /**
     * Get all comments including replies for the post.
     */
    public function allComments(): HasMany
    {
        return $this->hasMany(Comment::class, 'postID', 'id');
    }

    /**
     * Get the author of the post.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userID', 'userID');
    }

    /**
     * Get the hashtags for the post.
     */
    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(
            Hashtag::class,      // Related model
            'post_hashtags',     // Pivot table
            'postID',           // Foreign key in pivot table for this model (posts)
            'hashtagID',        // Foreign key in pivot table for related model (hashtags)
            'id',               // Primary key of this model (posts.id)
            'id'                // Primary key of related model (hashtags.id)
        );
    }

    /**
     * Get the likes for the post.
     */
    public function likes(): HasMany
    {
        return $this->hasMany(PostLike::class, 'postID', 'id');
    }

    /**
     * Get the post images as an array with proper URLs.
     */
    public function getImagesAttribute()
    {
        if (empty($this->image_path)) {
            return [];
        }

        $separators = [',', '|', ';'];
        $images = [];

        foreach ($separators as $separator) {
            if (strpos($this->image_path, $separator) !== false) {
                $images = array_filter(
                    array_map('trim', explode($separator, $this->image_path)),
                    function ($path) {
                        return !empty($path) && $path !== 'null';
                    }
                );
                break;
            }
        }

        if (empty($images) && !empty($this->image_path)) {
            $images = [$this->image_path];
        }

        // Convert file paths to URLs
        $imageUrls = [];
        foreach ($images as $imagePath) {
            if (strpos($imagePath, 'resources/image/forum/') === 0) {
                // New format: resources/image/forum/filename.ext
                $filename = basename($imagePath);
                $imageUrls[] = url('/image/forum/' . $filename);
            } elseif (strpos($imagePath, 'storage/') === 0 || strpos($imagePath, 'forum/') === 0) {
                // Legacy format: storage path or relative path
                $imageUrls[] = asset('storage/' . ltrim($imagePath, 'storage/'));
            } else {
                // Fallback: assume it's already a complete URL or path
                $imageUrls[] = $imagePath;
            }
        }

        return array_values($imageUrls);
    }

    /**
     * Get the like count for the post.
     */
    public function getLikeCountAttribute()
    {
        return $this->noOfLikes ?? 0;
    }

    /**
     * Get the comment count for the post.
     */
    public function getCommentCountAttribute()
    {
        return $this->noOfComments ?? 0;
    }

    /**
     * Check if the current user has liked this post.
     */
    public function isLikedBy($userId)
    {
        $isLiked = $this->likes()->where('userID', $userId)->exists();
        
        // Debug logging
        Log::info('Checking if post is liked by user', [
            'post_id' => $this->id,
            'user_id' => $userId,
            'is_liked' => $isLiked,
            'total_likes' => $this->likes()->count()
        ]);
        
        return $isLiked;
    }

    /**
     * Scope to filter posts by search term.
     */
    public function scopeSearch($query, $searchTerm)
    {
        if (empty($searchTerm)) {
            return $query;
        }

        return $query->where(function ($q) use ($searchTerm) {
            $q->where('title', 'like', "%{$searchTerm}%")
                ->orWhere('content', 'like', "%{$searchTerm}%");
        });
    }

    /**
     * Scope to filter posts by hashtag.
     */
    public function scopeByHashtag($query, $hashtag)
    {
        return $query->whereHas('hashtags', function ($q) use ($hashtag) {
            $q->where('hashtag', $hashtag);
        });
    }

    /**
     * Scope to sort posts.
     */
    public function scopeSortBy($query, $sortBy)
    {
        switch ($sortBy) {
            case 'popular':
                return $query->withCount('likes')->orderBy('likes_count', 'desc')->orderBy('created_at', 'desc');
            case 'comments':
                return $query->withCount('comments')->orderBy('comments_count', 'desc')->orderBy('created_at', 'desc');
            case 'least_popular':
                return $query->withCount('likes')->orderBy('likes_count', 'asc')->orderBy('created_at', 'asc');
            case 'least_comments':
                return $query->withCount('comments')->orderBy('comments_count', 'asc')->orderBy('created_at', 'asc');
            case 'least_recent':
                return $query->orderBy('created_at', 'asc');
            case 'recent':
            default:
                return $query->orderBy('created_at', 'desc');
        }
    }

    /**
     * Boot the model and register observers.
     */
    protected static function boot()
    {
        parent::boot();

        // Register the observer
        static::observe(\App\Observers\PostObserver::class);
    }
}
