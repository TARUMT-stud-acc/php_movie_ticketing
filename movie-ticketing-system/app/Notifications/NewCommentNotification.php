<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class NewCommentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $comment;

    /**
     * Create a new notification instance.
     */
    public function __construct(Comment $comment)
    {
        $this->comment = $comment;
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
            'type' => 'new_comment',
            'comment_id' => $this->comment->id,
            'post_id' => $this->comment->post_id,
            'post_title' => $this->comment->post->title,
            'commenter_id' => $this->comment->user_id,
            'commenter_name' => $this->comment->user->name,
            'commenter_initials' => $this->comment->user->initials,
            'comment_preview' => substr($this->comment->content, 0, 100) . '...',
            'created_at' => $this->comment->created_at->toISOString(),
            'message' => "{$this->comment->user->name} commented on your post: \"{$this->comment->post->title}\""
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = url("/forum/{$this->comment->post_id}");
        
        return (new MailMessage)
            ->subject('New Comment on Your Post')
            ->greeting('Hello!')
            ->line("{$this->comment->user->name} commented on your post: \"{$this->comment->post->title}\"")
            ->line('Comment: ' . substr($this->comment->content, 0, 200) . '...')
            ->action('View Comment', $url)
            ->line('Thank you for being part of our community!');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_comment',
            'comment_id' => $this->comment->id,
            'post_id' => $this->comment->post_id,
            'post_title' => $this->comment->post->title,
            'commenter_name' => $this->comment->user->name,
            'created_at' => $this->comment->created_at->toISOString(),
        ];
    }
}
