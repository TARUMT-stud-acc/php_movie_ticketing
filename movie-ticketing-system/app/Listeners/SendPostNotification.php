<?php

namespace App\Listeners;

use App\Events\PostCreated;
use App\Notifications\NewPostNotification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendPostNotification implements ShouldQueue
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
    public function handle(PostCreated $event): void
    {
        $post = $event->post;
        
        // Get users who might be interested in this post (e.g., users who follow similar hashtags)
        $interestedUsers = $this->getInterestedUsers($post);
        
        // Send notifications to interested users
        foreach ($interestedUsers as $user) {
            // Skip notifying the post author
            if ($user->id !== $post->author_id) {
                $user->notify(new NewPostNotification($post));
            }
        }
        
        Log::info('Post notifications sent', [
            'post_id' => $post->id,
            'notifications_sent' => count($interestedUsers) - 1 // Exclude author
        ]);
    }

    /**
     * Get users who might be interested in this post
     */
    private function getInterestedUsers($post)
    {
        // For now, get all active users
        // In a real application, you might want to:
        // - Get users who follow the author
        // - Get users who have interacted with similar hashtags
        // - Get users who have liked similar posts
        return User::where('is_active', true)
                   ->where('id', '!=', $post->author_id)
                   ->limit(50) // Limit to prevent spam
                   ->get();
    }
}
