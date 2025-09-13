<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Events\PostCreated;
use App\Events\PostUpdated;
use App\Events\PostDeleted;
use App\Events\CommentAdded;
use App\Events\PostLiked;

class RealtimeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register event listeners for real-time updates
        $this->registerEventListeners();
    }

    /**
     * Register event listeners for real-time functionality
     */
    private function registerEventListeners()
    {
        // Listen for post events and broadcast them
        Event::listen(PostCreated::class, function ($event) {
            $this->broadcastEvent('post.created', [
                'post' => $this->formatPostData($event->post),
                'timestamp' => now()->toISOString()
            ]);
        });

        Event::listen(PostUpdated::class, function ($event) {
            $this->broadcastEvent('post.updated', [
                'post' => $this->formatPostData($event->post),
                'timestamp' => now()->toISOString()
            ]);
        });

        Event::listen(PostDeleted::class, function ($event) {
            $this->broadcastEvent('post.deleted', [
                'post_id' => $event->postId,
                'timestamp' => now()->toISOString()
            ]);
        });

        Event::listen(CommentAdded::class, function ($event) {
            $this->broadcastEvent('comment.added', [
                'comment' => $this->formatCommentData($event->comment),
                'post' => $this->formatPostData($event->post),
                'timestamp' => now()->toISOString()
            ]);
        });

        Event::listen(PostLiked::class, function ($event) {
            $this->broadcastEvent('post.liked', [
                'post_id' => $event->postId,
                'user_id' => $event->userId,
                'action' => $event->action,
                'like_count' => $event->likeCount,
                'timestamp' => now()->toISOString()
            ]);
        });
    }

    /**
     * Broadcast event to connected clients
     */
    private function broadcastEvent($eventType, $data)
    {
        // In a real implementation, you would use Laravel's broadcasting system
        // For now, we'll use a simple file-based approach for demonstration
        
        $eventData = [
            'id' => time() . rand(1000, 9999),
            'event' => $eventType,
            'data' => $data,
            'timestamp' => now()->toISOString()
        ];

        // Store event in cache for SSE stream to pick up
        $events = cache()->get('realtime_events', []);
        $events[] = $eventData;
        
        // Keep only last 100 events
        if (count($events) > 100) {
            $events = array_slice($events, -100);
        }
        
        cache()->put('realtime_events', $events, now()->addMinutes(10));
    }

    /**
     * Format post data for broadcasting
     */
    private function formatPostData($post)
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'content' => $post->content,
            'author' => [
                'id' => $post->author->id,
                'name' => $post->author->name,
                'initials' => $post->author->initials,
            ],
            'hashtags' => $post->hashtags->pluck('hashtag')->toArray(),
            'like_count' => $post->likes()->count(),
            'comment_count' => $post->comments()->where('is_deleted', false)->count(),
            'formatted_date' => $post->created_at->diffForHumans(),
        ];
    }

    /**
     * Format comment data for broadcasting
     */
    private function formatCommentData($comment)
    {
        return [
            'id' => $comment->id,
            'content' => $comment->content,
            'author' => [
                'id' => $comment->user->id,
                'name' => $comment->user->name,
                'initials' => $comment->user->initials,
            ],
            'formatted_date' => $comment->created_at->diffForHumans(),
        ];
    }
}
