<?php

namespace App\Notifications;

use App\Models\PostLike;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class PostLikedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $postLike;

    /**
     * Create a new notification instance.
     */
    public function __construct(PostLike $postLike)
    {
        $this->postLike = $postLike;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'post_liked',
            'post_id' => $this->postLike->post_id,
            'post_title' => $this->postLike->post->title,
            'liker_id' => $this->postLike->user_id,
            'liker_name' => $this->postLike->user->name,
            'liker_initials' => $this->postLike->user->initials,
            'like_count' => $this->postLike->post->like_count,
            'created_at' => $this->postLike->created_at->toISOString(),
            'message' => "{$this->postLike->user->name} liked your post: \"{$this->postLike->post->title}\""
        ];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'post_liked',
            'post_id' => $this->postLike->post_id,
            'post_title' => $this->postLike->post->title,
            'liker_name' => $this->postLike->user->name,
            'like_count' => $this->postLike->post->like_count,
            'created_at' => $this->postLike->created_at->toISOString(),
        ];
    }
}
