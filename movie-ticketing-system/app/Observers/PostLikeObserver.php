<?php

namespace App\Observers;

use App\Models\PostLike;
use App\Events\PostLiked;

class PostLikeObserver
{
    /**
     * Handle the PostLike "created" event.
     */
    public function created(PostLike $postLike): void
    {
        // Load relationships for broadcasting
        $postLike->load(['user', 'post']);
        
        // Update post like count
        $post = $postLike->post;
        if ($post) {
            $post->increment('noOfLikes');
        }
        
        // Dispatch event for real-time updates
        event(new PostLiked($postLike, 'liked'));
        
        // Log the activity
        \Log::info('Post liked', [
            'post_id' => $postLike->postID,
            'user_id' => $postLike->userID,
            'liked_at' => $postLike->created_at
        ]);
    }

    /**
     * Handle the PostLike "deleted" event.
     */
    public function deleted(PostLike $postLike): void
    {
        // Load relationships for broadcasting
        $postLike->load(['user', 'post']);
        
        // Update post like count
        $post = $postLike->post;
        if ($post) {
            $post->decrement('noOfLikes');
        }
        
        // Dispatch event for real-time updates
        event(new PostLiked($postLike, 'unliked'));
        
        // Log the activity
        \Log::info('Post unliked', [
            'post_id' => $postLike->postID,
            'user_id' => $postLike->userID,
            'unliked_at' => now()
        ]);
    }
}
