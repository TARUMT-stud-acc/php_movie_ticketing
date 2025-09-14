<?php

namespace App\Observers;

use App\Models\Post;
use App\Events\PostCreated;
use App\Events\PostUpdated;
use App\Events\PostDeleted;
use Illuminate\Support\Facades\Log;

class PostObserver
{
    /**
     * Handle the Post "created" event.
     */
    public function created(Post $post): void
    {
        // Load relationships for broadcasting
        $post->load(['author', 'hashtags']);
        
        // Dispatch event for real-time updates
        event(new PostCreated($post));
        
        // Log the activity
        Log::info('New post created', [
            'post_id' => $post->id,
            'title' => $post->title,
            'author_id' => $post->userID,  // Fixed: Use userID instead of author_id
            'created_at' => $post->created_at
        ]);
    }

    /**
     * Handle the Post "updated" event.
     */
    public function updated(Post $post): void
    {
        // Get the changes made to the post
        $changes = $post->getChanges();
        
        // Load relationships for broadcasting
        $post->load(['author', 'hashtags']);
        
        // Only broadcast if there are meaningful changes
        if ($this->hasSignificantChanges($changes)) {
            event(new PostUpdated($post, $changes));
        }
        
        // Log the activity
        Log::info('Post updated', [
            'post_id' => $post->id,
            'changes' => $changes,
            'updated_at' => $post->updated_at
        ]);
    }

    /**
     * Handle the Post "deleted" event.
     */
    public function deleted(Post $post): void
    {
        // Store the post data before it's completely removed
        $postId = $post->id;
        $authorId = $post->userID;  // Fixed: Use userID instead of author_id
        
        // Only dispatch event if we have a valid author ID
        if ($authorId !== null) {
            // Dispatch event for real-time updates
            event(new PostDeleted($postId, $authorId));
        }
        
        // Log the activity
        Log::info('Post deleted', [
            'post_id' => $postId,
            'author_id' => $authorId,
            'deleted_at' => now()
        ]);
    }

    /**
     * Handle the Post "restored" event.
     */
    public function restored(Post $post): void
    {
        // Load relationships for broadcasting
        $post->load(['author', 'hashtags']);
        
        // Dispatch event for real-time updates
        event(new PostCreated($post));
        
        // Log the activity
        Log::info('Post restored', [
            'post_id' => $post->id,
            'author_id' => $post->userID,  // Fixed: Use userID instead of author_id
            'restored_at' => now()
        ]);
    }

    /**
     * Check if the changes are significant enough to broadcast
     */
    private function hasSignificantChanges(array $changes): bool
    {
        $significantFields = ['title', 'content', 'image_path', 'status'];
        
        foreach ($significantFields as $field) {
            if (array_key_exists($field, $changes)) {
                return true;
            }
        }
        
        return false;
    }
}
