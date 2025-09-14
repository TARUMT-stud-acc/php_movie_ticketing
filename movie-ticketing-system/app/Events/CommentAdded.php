<?php

namespace App\Events;

use App\Models\Comment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommentAdded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $comment;

    /**
     * Create a new event instance.
     */
    public function __construct(Comment $comment)
    {
        $this->comment = $comment;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('forum'),
            new Channel('post.' . $this->comment->postID),
            new PrivateChannel('user.' . $this->comment->post->userID)
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'comment' => [
                'id' => $this->comment->id,
                'content' => $this->comment->content,
                'author' => [
                    'id' => $this->comment->user->userID,
                    'name' => $this->comment->user->name,
                    'initials' => $this->comment->user->initials ?? substr($this->comment->user->name, 0, 2),
                ],
                'post_id' => $this->comment->postID,
                'created_at' => $this->comment->created_at,
                'formatted_date' => $this->comment->created_at->diffForHumans(),
            ],
            'post' => [
                'id' => $this->comment->post->id,
                'title' => $this->comment->post->title,
                'comment_count' => $this->comment->post->comment_count,
            ]
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'comment.added';
    }
}
