<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class NewPostNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $post;

    /**
     * Create a new notification instance.
     */
    public function __construct(Post $post)
    {
        $this->post = $post;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'new_post',
            'post_id' => $this->post->id,
            'post_title' => $this->post->title,
            'author_id' => $this->post->author_id,
            'author_name' => $this->post->author->name,
            'author_initials' => $this->post->author->initials,
            'hashtags' => $this->post->hashtags->pluck('hashtag')->toArray(),
            'created_at' => $this->post->created_at->toISOString(),
            'message' => "{$this->post->author->name} created a new post: \"{$this->post->title}\""
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = url("/forum/{$this->post->id}");
        
        return (new MailMessage)
            ->subject('New Post in Movie Forum')
            ->greeting('Hello!')
            ->line("{$this->post->author->name} has created a new post: \"{$this->post->title}\"")
            ->line(substr($this->post->content, 0, 200) . '...')
            ->action('View Post', $url)
            ->line('Thank you for being part of our community!');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_post',
            'post_id' => $this->post->id,
            'post_title' => $this->post->title,
            'author_name' => $this->post->author->name,
            'created_at' => $this->post->created_at->toISOString(),
        ];
    }
}
