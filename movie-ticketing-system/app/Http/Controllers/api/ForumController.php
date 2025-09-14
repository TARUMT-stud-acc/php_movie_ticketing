<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Hashtag;
use App\Models\Comment;
use App\Models\PostLike;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ForumController extends Controller
{
    /**
     * Get all posts with filtering and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Post::with(['author', 'hashtags', 'likes'])
                    ->withCount(['comments', 'likes']);

        // Apply search filter
        if ($request->has('search') && !empty($request->search)) {
            $query->search($request->search);
        }

        // Apply hashtag filter
        if ($request->has('hashtag') && !empty($request->hashtag)) {
            $query->byHashtag($request->hashtag);
        }

        // Apply sorting
        $sortBy = $request->get('sort', 'recent');
        $query->sortBy($sortBy);

        // Paginate results
        $posts = $query->paginate(10);

        // Transform posts for API response
        $transformedPosts = collect($posts->items())->map(function ($post) {
            return $this->transformPost($post);
        });

        return response()->json([
            'success' => true,
            'data' => $transformedPosts,
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
                'from' => $posts->firstItem(),
                'to' => $posts->lastItem(),
            ],
            'message' => 'Posts retrieved successfully'
        ]);
    }

    /**
     * Get a single post with comments.
     */
    public function show($id): JsonResponse
    {
        $post = Post::with(['author', 'hashtags', 'comments.user', 'likes'])
                   ->withCount(['comments', 'likes'])
                   ->find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        // Increment view count
        $post->increment('view_count');

        return response()->json([
            'success' => true,
            'data' => $this->transformPost($post, true),
            'message' => 'Post retrieved successfully'
        ]);
    }

    /**
     * Get popular hashtags.
     */
    public function hashtags(): JsonResponse
    {
        $hashtags = Hashtag::popular(10)->get();

        return response()->json([
            'success' => true,
            'data' => $hashtags,
            'message' => 'Hashtags retrieved successfully'
        ]);
    }

    /**
     * Toggle like for a post.
     */
    public function toggleLike($id): JsonResponse
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        $userId = Auth::id();
        $like = PostLike::where('post_id', $id)
                       ->where('user_id', $userId)
                       ->first();

        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            $like = PostLike::create([
                'post_id' => $id,
                'user_id' => $userId
            ]);
            $liked = true;
        }

        $likeCount = $post->fresh()->likes()->count();

        return response()->json([
            'success' => true,
            'data' => [
                'liked' => $liked,
                'like_count' => $likeCount
            ],
            'message' => $liked ? 'Post liked' : 'Post unliked'
        ]);
    }

    /**
     * Add a comment to a post.
     */
    public function addComment(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required|string|max:1000',
            'parent_comment_id' => 'nullable|exists:comments,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $post = Post::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        $comment = Comment::create([
            'post_id' => $id,
            'user_id' => Auth::id(),
            'parent_comment_id' => $request->input('parent_comment_id'),
            'content' => $request->input('content')
        ]);

        $comment->load('user');

        return response()->json([
            'success' => true,
            'data' => $this->transformComment($comment),
            'message' => 'Comment added successfully'
        ], 201);
    }

    /**
     * Get comments for a post.
     */
    public function getComments($id): JsonResponse
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        $comments = Comment::with('user')
                          ->where('post_id', $id)
                          ->topLevel()
                          ->notDeleted()
                          ->orderBy('created_at', 'asc')
                          ->get();

        $comments->transform(function ($comment) {
            return $this->transformComment($comment);
        });

        return response()->json([
            'success' => true,
            'data' => $comments,
            'message' => 'Comments retrieved successfully'
        ]);
    }

    /**
     * Delete a comment.
     */
    public function deleteComment($id): JsonResponse
    {
        $comment = Comment::where('id', $id)
                         ->where('user_id', Auth::id())
                         ->first();

        if (!$comment) {
            return response()->json([
                'success' => false,
                'message' => 'Comment not found or unauthorized'
            ], 404);
        }

        $comment->update(['is_deleted' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }

    /**
     * Transform post data for API response.
     */
    private function transformPost($post, $includeComments = false)
    {
        $data = [
            'id' => $post->id,
            'title' => $post->title,
            'content' => $post->content,
            'images' => $post->images,
            'author' => [
                'id' => $post->author->id,
                'name' => $post->author->name,
                'username' => $post->author->username,
                'initials' => $post->author->initials,
                'profile_image' => $post->author->profile_image
            ],
            'hashtags' => $post->hashtags->pluck('hashtag'),
            'like_count' => $post->like_count,
            'comment_count' => $post->comment_count,
            'view_count' => $post->view_count,
            'is_liked' => Auth::check() ? $post->isLikedBy(Auth::id()) : false,
            'created_at' => $post->created_at,
            'formatted_date' => $this->formatDate($post->created_at)
        ];

        if ($includeComments) {
            $data['comments'] = $post->comments->map(function ($comment) {
                return $this->transformComment($comment);
            });
        }

        return $data;
    }

    /**
     * Transform comment data for API response.
     */
    private function transformComment($comment)
    {
        // Handle case where comment user might be null (deleted user)
        $author = $comment->user ? [
            'id' => $comment->user->id,
            'name' => $comment->user->name,
            'username' => $comment->user->username,
            'initials' => $comment->user->initials
        ] : [
            'id' => null,
            'name' => 'Deleted User',
            'username' => 'deleted_user',
            'initials' => 'DU'
        ];

        return [
            'id' => $comment->id,
            'content' => $comment->content,
            'author' => $author,
            'created_at' => $comment->created_at,
            'formatted_date' => $this->formatDate($comment->created_at),
            'can_delete' => $comment->user_id === Auth::id()
        ];
    }

    /**
     * Format date for display.
     */
    private function formatDate($date)
    {
        $now = now();
        $diff = $now->diffInMinutes($date);

        if ($diff < 1) {
            return 'Just now';
        } elseif ($diff < 60) {
            return $diff . 'm ago';
        } elseif ($diff < 1440) {
            return $now->diffInHours($date) . 'h ago';
        } elseif ($diff < 10080) {
            return $now->diffInDays($date) . 'd ago';
        } else {
            return $date->format('M d, Y');
        }
    }
}
