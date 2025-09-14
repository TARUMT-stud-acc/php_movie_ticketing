<?php

namespace App\Listeners;

use App\Events\PostCreated;
use App\Events\PostUpdated;
use App\Events\PostDeleted;
use App\Events\CommentAdded;
use App\Events\PostLiked;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class LogForumActivity implements ShouldQueue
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
     * Handle the event.
     */
    public function handle($event): void
    {
        $this->__invoke($event);
    }

    /**
     * Handle the event - required for ShouldQueue listeners.
     */
    public function __invoke($event): void
    {
        match (get_class($event)) {
            PostCreated::class => $this->handlePostCreated($event),
            PostUpdated::class => $this->handlePostUpdated($event),
            PostDeleted::class => $this->handlePostDeleted($event),
            CommentAdded::class => $this->handleCommentAdded($event),
            PostLiked::class => $this->handlePostLiked($event),
            default => null,
        };
    }

    /**
     * Handle post created event.
     */
    public function handlePostCreated(PostCreated $event): void
    {
        Log::channel('forum')->info('Post created', [
            'event' => 'post.created',
            'post_id' => $event->post->id,
            'title' => $event->post->title,
            'author_id' => $event->post->author_id,
            'author_name' => $event->post->author->name,
            'hashtags' => $event->post->hashtags->pluck('hashtag')->toArray(),
            'created_at' => $event->post->created_at->toISOString(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Handle post updated event.
     */
    public function handlePostUpdated(PostUpdated $event): void
    {
        Log::channel('forum')->info('Post updated', [
            'event' => 'post.updated',
            'post_id' => $event->post->id,
            'title' => $event->post->title,
            'author_id' => $event->post->author_id,
            'changes' => $event->changes,
            'updated_at' => $event->post->updated_at->toISOString(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Handle post deleted event.
     */
    public function handlePostDeleted(PostDeleted $event): void
    {
        Log::channel('forum')->info('Post deleted', [
            'event' => 'post.deleted',
            'post_id' => $event->postId,
            'author_id' => $event->authorId,
            'deleted_at' => now()->toISOString(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Handle comment added event.
     */
    public function handleCommentAdded(CommentAdded $event): void
    {
        Log::channel('forum')->info('Comment added', [
            'event' => 'comment.added',
            'comment_id' => $event->comment->id,
            'post_id' => $event->comment->post_id,
            'post_title' => $event->comment->post->title,
            'user_id' => $event->comment->user_id,
            'user_name' => $event->comment->user->name,
            'content_preview' => substr($event->comment->content, 0, 100),
            'created_at' => $event->comment->created_at->toISOString(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Handle post liked event.
     */
    public function handlePostLiked(PostLiked $event): void
    {
        Log::channel('forum')->info('Post liked', [
            'event' => 'post.liked',
            'post_id' => $event->postLike->post_id,
            'post_title' => $event->postLike->post->title,
            'user_id' => $event->postLike->user_id,
            'user_name' => $event->postLike->user->name,
            'action' => $event->action,
            'liked_at' => $event->postLike->created_at->toISOString(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }
}
