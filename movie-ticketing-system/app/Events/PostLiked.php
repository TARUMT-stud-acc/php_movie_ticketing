<?php

namespace App\Events;

use App\Models\PostLike;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostLiked implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $postLike;
    public $action; // 'liked' or 'unliked'

    /**
     * Create a new event instance.
     */
    public function __construct(PostLike $postLike, string $action = 'liked')
    {
        $this->postLike = $postLike;
        $this->action = $action;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('forum'),
            new Channel('post.' . $this->postLike->post_id),
            new PrivateChannel('user.' . $this->postLike->post->author_id)
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'post_id' => $this->postLike->post_id,
            'user_id' => $this->postLike->user_id,
            'action' => $this->action,
            'like_count' => $this->postLike->post->like_count,
            'user' => [
                'id' => $this->postLike->user->id,
                'name' => $this->postLike->user->name,
            ],
            'post' => [
                'id' => $this->postLike->post->id,
                'title' => $this->postLike->post->title,
            ]
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'post.liked';
    }
}
