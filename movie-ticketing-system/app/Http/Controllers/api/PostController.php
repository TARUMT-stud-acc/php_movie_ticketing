<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Hashtag;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostController extends Controller
{
    /**
     * Create a new post.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:200',
            'content' => 'required|string|max:5000',
            'hashtags' => 'nullable|string|max:200',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Handle image uploads
            $imagePaths = [];
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $filename = Str::uuid() . '.' . $image->getClientOriginalExtension();
                    $path = $image->storeAs('forum', $filename, 'public');
                    $imagePaths[] = Storage::url($path);
                }
            }

            // Create post
            $post = Post::create([
                'title' => $request->title,
                'content' => $request->input('content'),
                'image_path' => implode(';', $imagePaths),
                'userID' => Auth::user()->userID,
                'status' => 'published'
            ]);

            // Process hashtags
            if ($request->hashtags) {
                $this->processHashtags($post->id, $request->hashtags);
            }

            $post->load(['author', 'hashtags']);

            return response()->json([
                'success' => true,
                'data' => $this->transformPost($post),
                'message' => 'Post created successfully'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating post: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a post.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $post = Post::where('id', $id)
                   ->where('userID', Auth::user()->userID)
                   ->first();

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found or unauthorized'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:200',
            'content' => 'required|string|max:5000',
            'hashtags' => 'nullable|string|max:200',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Handle image deletion
            $currentImages = $post->images;
            if ($request->has('delete_images')) {
                $imagesToDelete = $request->delete_images;
                $currentImages = array_filter($currentImages, function($image) use ($imagesToDelete) {
                    $filename = basename($image);
                    return !in_array($filename, $imagesToDelete);
                });
            }

            // Handle new image uploads
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $filename = Str::uuid() . '.' . $image->getClientOriginalExtension();
                    $path = $image->storeAs('forum', $filename, 'public');
                    $currentImages[] = Storage::url($path);
                }
            }

            // Update post
            $post->update([
                'title' => $request->title,
                'content' => $request->input('content'),
                'image_path' => implode(';', $currentImages)
            ]);

            // Update hashtags
            if ($request->hashtags !== null) {
                $this->updateHashtags($post->id, $request->hashtags);
            }

            $post->load(['author', 'hashtags']);

            return response()->json([
                'success' => true,
                'data' => $this->transformPost($post),
                'message' => 'Post updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating post: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a post.
     */
    public function destroy($id): JsonResponse
    {
        $post = Post::where('id', $id)
                   ->where('userID', Auth::user()->userID)
                   ->first();

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found or unauthorized'
            ], 404);
        }

        try {
            // Delete associated images from storage
            foreach ($post->images as $image) {
                $path = str_replace('/storage/', '', $image);
                Storage::disk('public')->delete($path);
            }

            $post->delete();

            return response()->json([
                'success' => true,
                'message' => 'Post deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting post: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's posts.
     */
    public function userPosts(Request $request): JsonResponse
    {
        $query = Post::with(['author', 'hashtags'])
                    ->withCount(['comments', 'likes'])
                    ->where('userID', Auth::user()->userID);

        // Apply search filter
        if ($request->has('search') && !empty($request->search)) {
            $query->search($request->search);
        }

        // Apply sorting
        $sortBy = $request->get('sort', 'recent');
        $query->sortBy($sortBy);

        // Paginate results
        $paginator = $query->paginate(10);

        // Transform posts for API response without using getCollection()
        $transformed = array_map(function ($post) {
            return $this->transformPost($post);
        }, $paginator->items());

        // Rebuild paginator array with transformed data (avoid calling toArray() on interface)
        $posts = [
            'data' => $transformed,
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];

        // Get user statistics
        $stats = $this->getUserStats();

        return response()->json([
            'success' => true,
            'data' => [
                'posts' => $posts,
                'stats' => $stats
            ],
            'message' => 'User posts retrieved successfully'
        ]);
    }

    /**
     * Process hashtags for a post.
     */
    private function processHashtags($postId, $hashtagsText)
    {
        if (empty($hashtagsText)) {
            return;
        }

        $hashtags = array_filter(
            array_map('trim', preg_split('/[\s,#]+/', $hashtagsText)),
            function($tag) {
                return !empty($tag);
            }
        );

        foreach ($hashtags as $hashtag) {
            $hashtag = strtolower($hashtag);
            
            $hashtagModel = Hashtag::firstOrCreate(['hashtag' => $hashtag]);
            
            $hashtagModel->posts()->syncWithoutDetaching([$postId]);
        }
    }

    /**
     * Update hashtags for a post.
     */
    private function updateHashtags($postId, $hashtagsText)
    {
        // Remove existing hashtags
        Post::find($postId)->hashtags()->detach();

        // Add new hashtags
        $this->processHashtags($postId, $hashtagsText);
    }

    /**
     * Get user statistics.
     */
    private function getUserStats()
    {
        $userId = Auth::id();
        
        $totalPosts = Post::where('userID', $userId)->count();
        $totalLikes = Post::where('userID', $userId)
                         ->join('post_likes', 'posts.id', '=', 'post_likes.post_id')
                         ->count();
        $totalComments = Post::where('userID', $userId)
                            ->join('comments', 'posts.id', '=', 'comments.post_id')
                            ->where('comments.is_deleted', false)
                            ->count();

        return [
            'total_posts' => $totalPosts,
            'total_likes' => $totalLikes,
            'total_comments' => $totalComments
        ];
    }

    /**
     * Transform post data for API response.
     */
    private function transformPost($post)
    {
        return [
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
