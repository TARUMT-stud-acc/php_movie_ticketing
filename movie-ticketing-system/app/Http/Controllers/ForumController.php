<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Post;
use App\Models\Hashtag;
use App\Models\Comment;
use App\Models\PostLike;
use App\Events\PostLiked;
use App\Events\CommentAdded;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ForumController extends Controller
{
    /**
     * Display the forum page.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $hashtag = $request->get('hashtag');
        $sort = $request->get('sort', 'recent');

        // Get posts directly from database instead of API call
        $postsQuery = Post::with(['author', 'hashtags']);

        // Apply search filter
        if (!empty($search)) {
            $postsQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                      ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Apply hashtag filter
        if (!empty($hashtag)) {
            $postsQuery->whereHas('hashtags', function ($query) use ($hashtag) {
                $query->where('hashtag', $hashtag);
            });
        }

        // Apply sorting
        $posts = $postsQuery->sortBy($sort)->paginate(10);

        // Get popular hashtags directly from database
        $hashtags = Hashtag::withCount('posts')
            ->orderBy('posts_count', 'desc')
            ->limit(10)
            ->get();

        return view('forum.index', compact('posts', 'hashtags', 'search', 'hashtag', 'sort'));
    }

    /**
     * Display the create post page.
     */
    public function create()
    {
        return view('forum.create');
    }

    /**
     * Handle post creation form submission.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|min:3|max:200',
            'content' => 'required|string|min:10|max:5000',
            'hashtags' => 'nullable|string|max:200',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // 5MB max
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        if (!Session::has('user_id')) {
            return redirect()->route('login')->with('error', 'Please log in to create a post.');
        }
        
        $user = \App\Models\User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return redirect()->route('login')->with('error', 'User not found.');
        }

        // Create the post
        try {
            $post = Post::create([
                'title' => $request->title,
                'content' => $request->input('content'),
                'userID' => $user->userID,
            ]);
            
            Log::info('Post created successfully', [
                'post_id' => $post->id,
                'title' => $post->title,
                'user_id' => $user->userID
            ]);
            
            // Dispatch PostCreated event
            event(new \App\Events\PostCreated($post));
            
        } catch (\Exception $e) {
            Log::error('Error creating post: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create post. Please try again.');
        }

        // Handle image uploads
        if ($request->hasFile('images')) {
            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('forum/posts', 'public');
                $imagePaths[] = $path;
            }
            $post->image_path = implode('|', $imagePaths);
            $post->save();
        }

        // Process hashtags
        if (!empty($request->hashtags)) {
            try {
                $this->processHashtags($post->id, $request->hashtags);
                Log::info('Hashtags processed successfully', [
                    'post_id' => $post->id,
                    'hashtags' => $request->hashtags
                ]);
            } catch (\Exception $e) {
                Log::error('Error processing hashtags: ' . $e->getMessage());
                // Don't fail the entire post creation for hashtag errors
            }
        }

        return redirect()->route('forum.index')
            ->with('success', 'Post created successfully!');
    }

    /**
     * Display the post history page.
     */
    public function history(Request $request)
    {
        if (!Session::has('user_id')) {
            return redirect()->route('login')->with('error', 'Please log in to view your post history.');
        }

        $user = \App\Models\User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return redirect()->route('login')->with('error', 'User not found.');
        }

        $search = $request->get('search');
        $sort = $request->get('sort', 'recent');

        // Get user posts directly from database
        $postsQuery = Post::where('userID', $user->userID)->with(['hashtags', 'likes', 'comments']);

        // Apply search filter
        if (!empty($search)) {
            $postsQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                      ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $posts = $postsQuery->sortBy($sort)->paginate(10);

        // Transform posts data for the view
        $posts->getCollection()->transform(function ($post) {
            return [
                'id' => $post->id,
                'title' => $post->title,
                'content' => $post->content,
                'formatted_date' => $post->created_at->diffForHumans(),
                'like_count' => $post->like_count,
                'comment_count' => $post->comment_count,
                'hashtags' => $post->hashtags->pluck('hashtag')->toArray(),
                'images' => $post->images,
                'created_at' => $post->created_at,
                'updated_at' => $post->updated_at,
            ];
        });

        // Calculate user statistics
        $stats = [
            'total_posts' => Post::where('userID', $user->userID)->count(),
            'total_likes' => Post::where('userID', $user->userID)->sum('noOfLikes'),
            'total_comments' => Post::where('userID', $user->userID)->sum('noOfComments'),
            'total_likes_given' => PostLike::where('userID', $user->userID)->count(),
            'total_comments_made' => Comment::where('userID', $user->userID)->where('is_deleted', false)->count(),
        ];

        return view('forum.history', compact('posts', 'stats', 'search', 'sort'));
    }

    /**
     * Handle post like/unlike.
     */
    public function toggleLike(Request $request, $id)
    {
        if (!Session::has('user_id')) {
            return redirect()->back()->with('error', 'Please log in to like posts.');
        }
        
        $user = \App\Models\User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return redirect()->back()->with('error', 'User not found.');
        }

        $post = Post::findOrFail($id);
        $like = PostLike::where('postID', $id)
                       ->where('userID', $user->userID)
                       ->first();

        if ($like) {
            $like->delete();
            $liked = false;
            $action = 'unliked';
            // Create a temporary like object for the event
            $likeForEvent = new PostLike(['postID' => $id, 'userID' => $user->userID]);
        } else {
            $like = PostLike::create([
                'postID' => $id,
                'userID' => $user->userID
            ]);
            $liked = true;
            $action = 'liked';
            $likeForEvent = $like;
        }

        // Dispatch PostLiked event for real-time updates
        event(new PostLiked($likeForEvent, $action));

        // Log the action for debugging
        Log::info('Like toggle action', [
            'post_id' => $id,
            'user_id' => $user->userID,
            'action' => $action,
            'liked' => $liked,
            'current_like_count' => $post->fresh()->noOfLikes
        ]);

        return redirect()->back()->with('success', $liked ? 'Post liked!' : 'Post unliked!');
    }

    /**
     * Handle comment submission.
     */
    public function addComment(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required|string|min:1|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', 'Invalid comment.');
        }

        if (!Session::has('user_id')) {
            return redirect()->back()->with('error', 'Please log in to comment.');
        }
        
        $user = \App\Models\User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return redirect()->back()->with('error', 'User not found.');
        }

        $post = Post::findOrFail($id);

        try {
            $comment = Comment::create([
                'postID' => $id,
                'userID' => $user->userID,
                'content' => $request->input('content'),
                'is_deleted' => false,
            ]);

            // Load the user relationship for the event
            $comment->load('user');

            // Dispatch CommentAdded event for real-time updates
            event(new CommentAdded($comment));

            // Log the action for debugging
            Log::info('Comment added successfully', [
                'comment_id' => $comment->id,
                'post_id' => $id,
                'user_id' => $user->userID,
                'current_comment_count' => $post->fresh()->noOfComments
            ]);

            return redirect()->back()->with('success', 'Comment added successfully!');
        } catch (\Exception $e) {
            Log::error('Error adding comment: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to add comment. Please try again.');
        }
    }

    /**
     * Handle post deletion.
     */
    public function deletePost(Request $request, $id)
    {
        if (!Session::has('user_id')) {
            return redirect()->back()->with('error', 'Please log in to delete posts.');
        }

        $user = \App\Models\User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return redirect()->back()->with('error', 'User not found.');
        }

        $post = Post::findOrFail($id);

        // Check if user owns the post
        if ($post->userID !== $user->userID) {
            return redirect()->back()->with('error', 'You can only delete your own posts.');
        }

        try {
            // Use database transaction to ensure data integrity
            DB::transaction(function () use ($post, $id) {
                // Get all comments for this post (including replies)
                $comments = Comment::where('postID', $id)->get();
                
                // Delete comment likes first (if CommentLike model exists)
                if (class_exists('\App\Models\CommentLike')) {
                    foreach ($comments as $comment) {
                        \App\Models\CommentLike::where('commentID', $comment->id)->delete();
                    }
                }
                
                // Delete all comments related to this post
                Comment::where('postID', $id)->delete();
                
                // Delete all post likes
                PostLike::where('postID', $id)->delete();
                
                // Delete post hashtag relationships (pivot table entries)
                $post->hashtags()->detach();
                
                // Finally delete the post
                $post->delete();
            });

            return redirect()->back()->with('success', 'Post and all related data deleted successfully!');
            
        } catch (\Exception $e) {
            Log::error('Post deletion failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to delete post. Please try again. Error: ' . $e->getMessage());
        }
    }

    /**
     * Display the edit post page.
     */
    public function edit($id)
    {
        if (!Session::has('user_id')) {
            return redirect()->route('login')->with('error', 'Please log in to edit posts.');
        }

        $user = \App\Models\User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return redirect()->route('login')->with('error', 'User not found.');
        }

        $post = Post::findOrFail($id);

        // Check if user owns the post
        if ($post->userID !== $user->userID) {
            return redirect()->back()->with('error', 'You can only edit your own posts.');
        }

        return view('forum.edit', compact('post'));
    }

    /**
     * Handle post updating.
     */
    public function update(Request $request, $id)
    {
        if (!Session::has('user_id')) {
            return redirect()->route('login')->with('error', 'Please log in to edit posts.');
        }

        $user = \App\Models\User::where('userID', Session::get('user_id'))->first();
        if (!$user) {
            return redirect()->route('login')->with('error', 'User not found.');
        }

        $post = Post::findOrFail($id);

        // Check if user owns the post
        if ($post->userID !== $user->userID) {
            return redirect()->back()->with('error', 'You can only edit your own posts.');
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|min:3|max:200',
            'content' => 'required|string|min:10|max:5000',
            'hashtags' => 'nullable|string|max:200',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        // Update post
        $post->update([
            'title' => $request->title,
            'content' => $request->input('content'),
        ]);

        // Handle new image uploads
        if ($request->hasFile('images')) {
            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('forum/posts', 'public');
                $imagePaths[] = $path;
            }
            
            // Append to existing images
            $existingImages = $post->image_path ? explode('|', $post->image_path) : [];
            $allImages = array_merge($existingImages, $imagePaths);
            $post->image_path = implode('|', $allImages);
            $post->save();
        }

        // Handle image deletion
        if ($request->has('delete_images')) {
            $imagesToDelete = explode('|', $request->delete_images);
            $existingImages = $post->image_path ? explode('|', $post->image_path) : [];
            $remainingImages = array_diff($existingImages, $imagesToDelete);
            $post->image_path = implode('|', $remainingImages);
            $post->save();
        }

        // Process hashtags
        if (!empty($request->hashtags)) {
            // Remove existing hashtags
            $post->hashtags()->detach();
            // Add new hashtags
            $this->processHashtags($post->id, $request->hashtags);
        }

        return redirect()->route('forum.history')->with('success', 'Post updated successfully!');
    }

    /**
     * Handle post editing (legacy method for API compatibility).
     */
    public function editPost(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->back()->with('error', 'Please log in to edit posts.');
        }

        $post = Post::findOrFail($id);

        // Check if user owns the post
        if ($post->userID !== $user->userID) {
            return redirect()->back()->with('error', 'You can only edit your own posts.');
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|min:3|max:200',
            'content' => 'required|string|min:10|max:5000',
            'hashtags' => 'nullable|string|max:200',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        // Update post
        $post->update([
            'title' => $request->title,
            'content' => $request->input('content'),
        ]);

        // Handle new image uploads
        if ($request->hasFile('images')) {
            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('forum/posts', 'public');
                $imagePaths[] = $path;
            }
            
            // Append to existing images
            $existingImages = $post->image_path ? explode('|', $post->image_path) : [];
            $allImages = array_merge($existingImages, $imagePaths);
            $post->image_path = implode('|', $allImages);
            $post->save();
        }

        // Handle image deletion
        if ($request->has('delete_images')) {
            $imagesToDelete = explode('|', $request->delete_images);
            $existingImages = $post->image_path ? explode('|', $post->image_path) : [];
            $remainingImages = array_diff($existingImages, $imagesToDelete);
            $post->image_path = implode('|', $remainingImages);
            $post->save();
        }

        // Process hashtags
        if (!empty($request->hashtags)) {
            // Remove existing hashtags
            $post->hashtags()->detach();
            // Add new hashtags
            $this->processHashtags($post->id, $request->hashtags);
        }

        return redirect()->back()->with('success', 'Post updated successfully!');
    }

    /**
     * Process hashtags for a post.
     */
    private function processHashtags($postId, $hashtagsText)
    {
        // Extract hashtags from text
        preg_match_all('/#(\w+)/', $hashtagsText, $matches);
        $hashtags = $matches[1];

        foreach ($hashtags as $hashtag) {
            // Create or find hashtag
            $hashtagModel = Hashtag::firstOrCreate(['hashtag' => $hashtag]);

            // Attach to post if not already attached
            $post = Post::find($postId);
            if ($post && !$post->hashtags->contains($hashtagModel->id)) {
                $post->hashtags()->attach($hashtagModel->id);
            }
        }
    }

    /**
     * Get post statistics.
     */
    public function getPostStats($id)
    {
        $post = Post::findOrFail($id);
        
        return response()->json([
            'like_count' => $post->likes()->count(),
            'comment_count' => $post->comments()->where('is_deleted', false)->count(),
            'view_count' => $post->view_count ?? 0,
        ]);
    }

    /**
     * Get user statistics.
     */
    public function getUserStats()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $stats = [
            'total_posts' => Post::where('userID', $user->userID)->count(),
            'total_likes_received' => Post::where('userID', $user->userID)->sum('noOfLikes'),
            'total_comments_received' => Post::where('userID', $user->userID)->sum('noOfComments'),
            'total_likes_given' => PostLike::where('userID', $user->userID)->count(),
            'total_comments_made' => Comment::where('userID', $user->userID)->where('is_deleted', false)->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Search posts with AJAX.
     */
    public function searchPosts(Request $request)
    {
        $searchTerm = $request->get('search', '');
        $hashtagFilter = $request->get('hashtag', '');
        $sortBy = $request->get('sort', 'recent');

        $postsQuery = Post::with(['author', 'hashtags', 'likes', 'comments'])
            ->where('status', 'published');

        if (!empty($searchTerm)) {
            $postsQuery->where(function ($query) use ($searchTerm) {
                $query->where('title', 'like', "%{$searchTerm}%")
                      ->orWhere('content', 'like', "%{$searchTerm}%");
            });
        }

        if (!empty($hashtagFilter)) {
            $postsQuery->whereHas('hashtags', function ($query) use ($hashtagFilter) {
                $query->where('hashtag', $hashtagFilter);
            });
        }

        $posts = $postsQuery->sortBy($sortBy)->paginate(10);

        return response()->json([
            'success' => true,
            'posts' => $posts->items(),
            'pagination' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ]
        ]);
    }
}
