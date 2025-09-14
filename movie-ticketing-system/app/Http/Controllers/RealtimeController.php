<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use App\Models\Post;
use App\Models\Comment;
use App\Models\PostLike;
use App\Models\User;
use App\Events\PostCreated;
use App\Events\PostUpdated;
use App\Events\PostDeleted;
use App\Events\CommentAdded;
use App\Events\PostLiked;
use Illuminate\Support\Facades\Log;

class RealtimeController extends Controller
{
    /**
     * Server-Sent Events endpoint for real-time forum updates
     */
    public function stream(Request $request)
    {
        // Use custom session-based authentication
        if (!Session::has('user_id')) {
            return response('Unauthorized', 401);
        }
        
        $user = User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return response('Unauthorized', 401);
        }

        // Set proper SSE headers
        $response = new Response();
        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('Connection', 'keep-alive');
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Headers', 'Cache-Control');
        $response->headers->set('X-Accel-Buffering', 'no'); // Disable nginx buffering

        return $response->setCallback(function () use ($user) {
            $this->streamForumUpdates($user);
        });
    }

    /**
     * Stream forum updates using Server-Sent Events
     */
    private function streamForumUpdates($user)
    {
        $lastEventId = 0;
        $timeout = 30; // 30 seconds timeout
        $startTime = time();
        $maxDuration = 300; // 5 minutes max connection time
        $connectionStart = time();
        Log::info('Starting realtime stream for user: ' . $user->userID);

        // Send initial connection event
        if (!$this->sendSSE("connection", "connected", $lastEventId)) {
            Log::error('Failed to send initial connection event');
            return;
        }

        while (true) {
            // Check if connection has been running too long
            if (time() - $connectionStart > $maxDuration) {
                $this->sendSSE("connection", "timeout", $lastEventId);
                break;
            }

            // Check for client disconnect
            if (connection_aborted()) {
                break;
            }

            // Check for timeout and send keepalive
            if (time() - $startTime > $timeout) {
                $this->sendSSE("keepalive", "ping", $lastEventId);
                $startTime = time();
            }

            // Get recent forum activity
            try {
                $updates = $this->getRecentUpdates($lastEventId);
                foreach ($updates as $update) {
                    if (!$this->sendSSE($update['event'], $update['data'], $update['id'])) {
                        Log::error('Failed to send SSE event: ' . $update['event']);
                        break 2; // Break out of both loops
                    }
                    $lastEventId = $update['id'];
                }
            } catch (\Exception $e) {
            } catch (\Exception $e) {
                Log::error('Error in realtime stream loop: ' . $e->getMessage());
                break;
            }
            // Sleep for 1 second before checking again
            sleep(1);
        }

        // Send disconnect event
        $this->sendSSE("connection", "disconnected", $lastEventId);
    }

    /**
     * Send Server-Sent Event
     */
    private function sendSSE($event, $data, $id)
    {
        try {
            echo "id: {$id}\n";
            echo "event: {$event}\n";
            echo "data: " . json_encode($data) . "\n\n";
            
            if (ob_get_level()) {
                ob_flush();
            }
            flush();
        } catch (\Exception $e) {
            // Connection lost, stop streaming
            return false;
        }
        return true;
    }

    /**
     * Get recent forum updates since last event ID
     */
    private function getRecentUpdates($lastEventId)
    {
        // Get cached real-time events
        $events = cache()->get('realtime_events', []);
        
        // Filter events newer than last event ID
        $updates = array_filter($events, function ($event) use ($lastEventId) {
            return $event['id'] > $lastEventId;
        });

        // If no cached events, fall back to database queries
        if (empty($updates)) {
            $updates = $this->getDatabaseUpdates($lastEventId);
        }

        return array_values($updates);
    }

    /**
     * Get updates from database as fallback
     */
        private function getDatabaseUpdates($lastEventId)
    {
        $updates = [];

        // Get recent posts (last 5 minutes)
        $recentPosts = Post::with(['author', 'hashtags', 'likes', 'comments'])
            ->where('created_at', '>', now()->subMinutes(5))
            ->where('id', '>', $lastEventId)
            ->orderBy('id', 'asc')
            ->limit(10)
            ->get();

        foreach ($recentPosts as $post) {
            $updates[] = [
                'id' => $post->id,
                'event' => 'post.created',
                'data' => [
                    'post' => $this->formatPostData($post),
                    'timestamp' => $post->created_at->toISOString()
                ]
            ];
        }

        // Get recent comments (last 5 minutes)
        try {
            $recentComments = Comment::with(['user', 'post'])
                ->where('created_at', '>', now()->subMinutes(5))
                ->where('id', '>', $lastEventId)
                ->orderBy('id', 'asc')
                ->limit(10)
                ->get();

            foreach ($recentComments as $comment) {
                $updates[] = [
                    'id' => $comment->id + 100000, // Offset to avoid ID conflicts
                    'event' => 'comment.added',
                    'data' => [
                        'comment' => $this->formatCommentData($comment),
                        'post' => $this->formatPostData($comment->post),
                        'timestamp' => $comment->created_at->toISOString()
                    ]
                ];
            }
        } catch (\Exception $e) {
            Log::error('Error fetching comments for realtime updates: ' . $e->getMessage());
        }

        // Get recent likes (last 5 minutes)
        try {
            $recentLikes = PostLike::with(['user', 'post'])
                ->where('created_at', '>', now()->subMinutes(5))
                ->where('id', '>', $lastEventId)
                ->orderBy('id', 'asc')
                ->limit(10)
                ->get();

            foreach ($recentLikes as $like) {
                $updates[] = [
                    'id' => $like->id + 200000, // Offset to avoid ID conflicts
                    'event' => 'post.liked',
                    'data' => [
                        'post_id' => $like->postID,
                        'user' => $this->formatUserData($like->user),
                        'post' => $this->formatPostData($like->post),
                        'action' => 'liked',
                        'like_count' => $like->post->likes()->count(),
                        'timestamp' => $like->created_at->toISOString()
                    ]
                ];
            }
        } catch (\Exception $e) {
            Log::error('Error fetching likes for realtime updates: ' . $e->getMessage());
        }

        return $updates; // Add missing return statement
    }

    /**
     * Format post data for real-time updates
     */
    private function formatPostData($post)
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'content' => $post->content,
            'author' => $this->formatUserData($post->author),
            'hashtags' => $post->hashtags->pluck('hashtag')->toArray(),
            'like_count' => $post->likes()->count(),
            'comment_count' => $post->comments()->where('is_deleted', false)->count(),
            'view_count' => $post->view_count ?? 0,
            'formatted_date' => $post->created_at->diffForHumans(),
            'images' => $post->image_path ? explode('|', $post->image_path) : [],
            'is_liked' => false, // Will be determined client-side
        ];
    }

    /**
     * Format comment data for real-time updates
     */
    private function formatCommentData($comment)
    {
        return [
            'id' => $comment->id,
            'content' => $comment->content,
            'author' => $this->formatUserData($comment->user),
            'formatted_date' => $comment->created_at->diffForHumans(),
            'post_id' => $comment->post_id,
        ];
    }

    /**
     * Format user data for real-time updates
     */
    private function formatUserData($user)
    {
        return [
            'id' => $user->userID,
            'name' => $user->name ?? ($user->firstName . ' ' . $user->lastName),
            'initials' => $this->getUserInitials($user),
            'avatar' => $user->avatar ?? null,
        ];
    }

    /**
     * Get user initials
     */
    private function getUserInitials($user)
    {
        if ($user->name) {
            $names = explode(' ', $user->name);
            return strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
        } else {
            return strtoupper(substr($user->firstName, 0, 1) . substr($user->lastName, 0, 1));
        }
    }

    /**
     * Get real-time statistics
     */
    public function getStats()
    {
        // Use custom session-based authentication
        if (!Session::has('user_id')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $user = User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $stats = [
            'total_posts' => Post::count(),
            'total_comments' => Comment::where('is_deleted', false)->count(),
            'total_likes' => PostLike::count(),
            'online_users' => $this->getOnlineUsersCount(),
            'recent_activity' => $this->getRecentActivity(),
        ];

        return response()->json($stats);
    }

    /**
     * Get online users count (simplified implementation)
     */
    private function getOnlineUsersCount()
    {
        // In a real implementation, you would track active sessions
        // For now, return a random number between 5-50
        return rand(5, 50);
    }

    /**
     * Get recent forum activity
     */
    private function getRecentActivity()
    {
        $activities = [];

        // Recent posts
        $recentPosts = Post::with('author')
            ->where('created_at', '>', now()->subHours(1))
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentPosts as $post) {
            $activities[] = [
                'type' => 'post_created',
                'user' => $post->author->name,
                'action' => 'created a new post',
                'target' => $post->title,
                'timestamp' => $post->created_at->diffForHumans(),
            ];
        }

        // Recent comments
        $recentComments = Comment::with(['user', 'post'])
            ->where('created_at', '>', now()->subHours(1))
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentComments as $comment) {
            $activities[] = [
                'type' => 'comment_added',
                'user' => $comment->user->name,
                'action' => 'commented on',
                'target' => $comment->post->title,
                'timestamp' => $comment->created_at->diffForHumans(),
            ];
        }

        // Sort by timestamp and return top 10
        usort($activities, function ($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });

        return array_slice($activities, 0, 10);
    }

    /**
     * Get live post updates for a specific post
     */
    public function getPostUpdates($postId)
    {
        $post = Post::with(['author', 'hashtags', 'likes', 'comments.user'])
            ->findOrFail($postId);

        $updates = [
            'post' => $this->formatPostData($post),
            'comments' => $post->comments()->where('is_deleted', false)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->limit(20)
                ->get()
                ->map(function ($comment) {
                    return $this->formatCommentData($comment);
                }),
            'likes' => $post->likes()->with('user')->get()->map(function ($like) {
                return $this->formatUserData($like->user);
            }),
        ];

        return response()->json($updates);
    }

    /**
     * Get live user activity
     */
    public function getUserActivity($userId)
    {
        $user = \App\Models\User::findOrFail($userId);
        
        $activity = [
            'user' => $this->formatUserData($user),
            'recent_posts' => $user->posts()
                ->with(['hashtags', 'likes', 'comments'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($post) {
                    return $this->formatPostData($post);
                }),
            'recent_comments' => $user->comments()
                ->with('post')
                ->where('is_deleted', false)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($comment) {
                    return $this->formatCommentData($comment);
                }),
        ];

        return response()->json($activity);
    }

    /**
     * Broadcast a custom event
     */
    public function broadcastEvent(Request $request)
    {
        // Use custom session-based authentication
        if (!Session::has('user_id')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $user = User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $eventType = $request->input('event_type');
        $data = $request->input('data', []);

        // Validate event type
        $allowedEvents = ['post.created', 'post.updated', 'post.deleted', 'comment.added', 'post.liked'];
        if (!in_array($eventType, $allowedEvents)) {
            return response()->json(['error' => 'Invalid event type'], 400);
        }

        // Dispatch the event
        switch ($eventType) {
            case 'post.created':
                event(new PostCreated($data['post']));
                break;
            case 'post.updated':
                event(new PostUpdated($data['post']));
                break;
            case 'post.deleted':
                $authorId = $data['author_id'] ?? $user->id;
                event(new PostDeleted($data['post_id'], $authorId));
                break;
            case 'comment.added':
                event(new CommentAdded($data['comment'], $data['post']));
                break;
            case 'post.liked':
                event(new PostLiked($data['post_id'], $data['user_id'], $data['action']));
                break;
        }

        return response()->json(['success' => true, 'message' => 'Event broadcasted']);
    }
}
