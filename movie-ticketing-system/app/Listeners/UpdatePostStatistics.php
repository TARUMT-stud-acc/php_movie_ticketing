<?php

namespace App\Listeners;

use App\Events\PostCreated;
use App\Events\PostDeleted;
use App\Events\CommentAdded;
use App\Events\PostLiked;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class UpdatePostStatistics implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle post created event.
     */
    public function handlePostCreated(PostCreated $event): void
    {
        $this->updateGlobalStatistics();
        $this->updateUserStatistics($event->post->author_id);
        $this->updateHashtagStatistics($event->post);
        
        Log::info('Statistics updated for new post', [
            'post_id' => $event->post->id,
            'author_id' => $event->post->author_id
        ]);
    }

    /**
     * Handle post deleted event.
     */
    public function handlePostDeleted(PostDeleted $event): void
    {
        $this->updateGlobalStatistics();
        $this->updateUserStatistics($event->authorId);
        
        Log::info('Statistics updated for deleted post', [
            'post_id' => $event->postId,
            'author_id' => $event->authorId
        ]);
    }

    /**
     * Handle comment added event.
     */
    public function handleCommentAdded(CommentAdded $event): void
    {
        $this->updatePostStatistics($event->comment->post_id);
        $this->updateUserStatistics($event->comment->user_id);
        
        Log::info('Statistics updated for new comment', [
            'comment_id' => $event->comment->id,
            'post_id' => $event->comment->post_id
        ]);
    }

    /**
     * Handle post liked event.
     */
    public function handlePostLiked(PostLiked $event): void
    {
        $this->updatePostStatistics($event->postLike->post_id);
        $this->updateUserStatistics($event->postLike->user_id);
        
        Log::info('Statistics updated for post like', [
            'post_id' => $event->postLike->post_id,
            'user_id' => $event->postLike->user_id,
            'action' => $event->action
        ]);
    }

    /**
     * Update global forum statistics
     */
    private function updateGlobalStatistics(): void
    {
        $stats = [
            'total_posts' => \App\Models\Post::count(),
            'total_comments' => \App\Models\Comment::where('is_deleted', false)->count(),
            'total_likes' => \App\Models\PostLike::count(),
            'total_users' => \App\Models\User::where('is_active', true)->count(),
            'updated_at' => now()
        ];
        
        Cache::put('forum_statistics', $stats, 3600); // Cache for 1 hour
    }

    /**
     * Update user-specific statistics
     */
    private function updateUserStatistics(int $userId): void
    {
        $user = \App\Models\User::find($userId);
        if (!$user) return;
        
        $stats = [
            'total_posts' => $user->posts()->count(),
            'total_likes_received' => $user->posts()->withCount('likes')->get()->sum('likes_count'),
            'total_comments_received' => $user->posts()->withCount('comments')->get()->sum('comments_count'),
            'total_likes_given' => $user->likes()->count(),
            'total_comments_made' => $user->comments()->where('is_deleted', false)->count(),
            'updated_at' => now()
        ];
        
        Cache::put("user_statistics_{$userId}", $stats, 3600);
    }

    /**
     * Update post-specific statistics
     */
    private function updatePostStatistics(int $postId): void
    {
        $post = \App\Models\Post::find($postId);
        if (!$post) return;
        
        $stats = [
            'like_count' => $post->likes()->count(),
            'comment_count' => $post->comments()->where('is_deleted', false)->count(),
            'view_count' => $post->view_count,
            'updated_at' => now()
        ];
        
        Cache::put("post_statistics_{$postId}", $stats, 1800); // Cache for 30 minutes
    }

    /**
     * Update hashtag statistics
     */
    private function updateHashtagStatistics($post): void
    {
        foreach ($post->hashtags as $hashtag) {
            $stats = [
                'post_count' => $hashtag->posts()->count(),
                'updated_at' => now()
            ];
            
            Cache::put("hashtag_statistics_{$hashtag->id}", $stats, 3600);
        }
    }
}
