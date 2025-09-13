<?php

namespace App\Observers;

use App\Models\Comment;
use App\Events\CommentAdded;

class CommentObserver
{
    /**
     * Handle the Comment "created" event.
     */
    public function created(Comment $comment): void
    {
        // Load relationships for broadcasting
        $comment->load(['user', 'post']);
        
        // Only broadcast if comment is not deleted
        if (!$comment->is_deleted) {
            event(new CommentAdded($comment));
        }
        
        // Log the activity
        \Log::info('New comment added', [
            'comment_id' => $comment->id,
            'post_id' => $comment->post_id,
            'user_id' => $comment->user_id,
            'content_preview' => substr($comment->content, 0, 50) . '...',
            'created_at' => $comment->created_at
        ]);
    }

    /**
     * Handle the Comment "updated" event.
     */
    public function updated(Comment $comment): void
    {
        // Get the changes made to the comment
        $changes = $comment->getChanges();
        
        // Load relationships for broadcasting
        $comment->load(['user', 'post']);
        
        // If comment was restored (undeleted), broadcast it
        if (array_key_exists('is_deleted', $changes) && !$comment->is_deleted) {
            event(new CommentAdded($comment));
        }
        
        // Log the activity
        \Log::info('Comment updated', [
            'comment_id' => $comment->id,
            'changes' => $changes,
            'updated_at' => $comment->updated_at
        ]);
    }

    /**
     * Handle the Comment "deleted" event.
     */
    public function deleted(Comment $comment): void
    {
        // Log the activity
        \Log::info('Comment deleted', [
            'comment_id' => $comment->id,
            'post_id' => $comment->post_id,
            'user_id' => $comment->user_id,
            'deleted_at' => now()
        ]);
    }

    /**
     * Handle the Comment "restored" event.
     */
    public function restored(Comment $comment): void
    {
        // Load relationships for broadcasting
        $comment->load(['user', 'post']);
        
        // Dispatch event for real-time updates
        event(new CommentAdded($comment));
        
        // Log the activity
        \Log::info('Comment restored', [
            'comment_id' => $comment->id,
            'post_id' => $comment->post_id,
            'user_id' => $comment->user_id,
            'restored_at' => now()
        ]);
    }
}
