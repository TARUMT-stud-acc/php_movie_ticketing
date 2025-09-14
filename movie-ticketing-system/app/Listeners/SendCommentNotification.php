<?php

namespace App\Listeners;

use App\Events\CommentAdded;
use App\Notifications\NewCommentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendCommentNotification implements ShouldQueue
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
    public function handle(CommentAdded $event): void
    {
        $comment = $event->comment;
        $post = $comment->post;
        
        // Notify the post author (if they're not the commenter)
        if ($post->userID !== $comment->userID) {
            $post->author->notify(new NewCommentNotification($comment));
        }
        
        // Notify other users who have commented on this post
        $otherCommenters = $post->allComments()
            ->where('userID', '!=', $comment->userID)
            ->where('userID', '!=', $post->userID)
            ->distinct()
            ->pluck('userID');
        
        foreach ($otherCommenters as $userId) {
            $user = \App\Models\User::find($userId);
            if ($user) {
                $user->notify(new NewCommentNotification($comment));
            }
        }

        Log::info('Comment notifications sent', [
            'comment_id' => $comment->id,
            'post_id' => $post->id,
            'notifications_sent' => $otherCommenters->count() + 1
        ]);
    }
}
