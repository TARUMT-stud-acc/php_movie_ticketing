<?php

namespace App\Events;

use App\Models\Post;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $post;
    public $changes;

    /**
     * Create a new event instance.
     */
    public function __construct(Post $post, array $changes = [])
    {
        $this->post = $post;
        $this->changes = $changes;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('forum'),
            new Channel('posts'),
            new PrivateChannel('user.' . $this->post->author_id)
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'post' => [
                'id' => $this->post->id,
                'title' => $this->post->title,
                'content' => $this->post->content,
                'author' => [
                    'id' => $this->post->author->id,
                    'name' => $this->post->author->name,
                ],
                'hashtags' => $this->post->hashtags->pluck('hashtag'),
                'like_count' => $this->post->like_count,
                'comment_count' => $this->post->comment_count,
                'updated_at' => $this->post->updated_at,
            ],
            'changes' => $this->changes
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'post.updated';
    }
}
