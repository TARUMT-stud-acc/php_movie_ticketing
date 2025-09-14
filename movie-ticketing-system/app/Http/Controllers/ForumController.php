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
     * Security middleware and rate limiting
     */
    public function __construct()
    {
        // Apply rate limiting to prevent spam
        $this->middleware('throttle:60,1')->only(['store', 'addComment', 'toggleLike']);
        
        // Additional security middleware for sensitive operations
        $this->middleware('throttle:10,1')->only(['deletePost', 'update']);
    }

    /**
     * Validate user access and prevent broken access control
     */
    private function validateUserAccess($userId = null)
    {
        // Check if user is authenticated
        if (!Session::has('user_id')) {
            throw new \Exception('Authentication required');
        }

        $sessionUserId = Session::get('user_id');
        
        // Validate session user exists
        $user = \App\Models\User::where('userID', $sessionUserId)->first();
        if (!$user) {
            Session::flush(); // Clear invalid session
            throw new \Exception('Invalid user session');
        }

        // If specific user ID provided, validate ownership
        if ($userId && $userId !== $sessionUserId) {
            throw new \Exception('Access denied: Insufficient permissions');
        }

        return $user;
    }

    /**
     * Sanitize and validate input data to prevent mass assignment
     */
    private function sanitizePostData(Request $request, $isUpdate = false)
    {
        // Define allowed fields only
        $allowedFields = [
            'title' => 'required|string|min:3|max:200',
            'content' => 'required|string|min:10|max:5000',
            'hashtags' => 'nullable|string|max:200',
        ];

        if (!$isUpdate) {
            $allowedFields['images.*'] = 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120';
        }

        // For file validation, we need to validate the entire request, not just selected fields
        $dataToValidate = $request->only(['title', 'content', 'hashtags']);
        
        // Add images for validation if they exist
        if ($request->hasFile('images')) {
            $dataToValidate['images'] = $request->file('images');
            Log::info('Images added to validation', [
                'image_count' => count($request->file('images')),
                'first_image_mime' => $request->file('images')[0]->getMimeType() ?? 'unknown'
            ]);
        }
        
        Log::info('Data being validated', [
            'data_keys' => array_keys($dataToValidate),
            'validation_rules' => $allowedFields
        ]);
        
        // Validate the data
        $validator = Validator::make($dataToValidate, $allowedFields);
        
        if ($validator->fails()) {
            throw new \Exception('Validation failed: ' . implode(', ', $validator->errors()->all()));
        }

        // Return only sanitized, allowed data (excluding images as they're handled separately)
        return [
            'title' => strip_tags(trim($request->input('title'))),
            'content' => strip_tags($request->input('content'), '<p><br><strong><em><ul><ol><li>'),
            'hashtags' => $request->input('hashtags', ''),
        ];
    }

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
        try {
            // Validate user access and get authenticated user
            $user = $this->validateUserAccess();
            
            // Sanitize and validate input data
            $sanitizedData = $this->sanitizePostData($request);
            
            // Additional security: Check for suspicious content
            if ($this->containsSuspiciousContent($sanitizedData['content'])) {
                Log::warning('Suspicious content detected', [
                    'user_id' => $user->userID,
                    'content_preview' => substr($sanitizedData['content'], 0, 100)
                ]);
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Content contains prohibited elements.');
            }

            // Create the post with explicit field assignment (prevent mass assignment)
            $post = new Post();
            $post->title = $sanitizedData['title'];
            $post->content = $sanitizedData['content'];
            $post->userID = $user->userID; // Force authenticated user ID
            $post->noOfLikes = 0; // Explicitly set to prevent manipulation
            $post->noOfComments = 0; // Explicitly set to prevent manipulation
            $post->save();

            // Handle image uploads with additional validation
            if ($request->hasFile('images')) {
                $this->handleImageUpload($request, $post, $user->userID);
            }

            // Process hashtags with validation
            if (!empty($sanitizedData['hashtags'])) {
                $this->processHashtagsSecure($post->id, $sanitizedData['hashtags'], $user->userID);
            }

            Log::info('Post created successfully', [
                'post_id' => $post->id,
                'user_id' => $user->userID,
                'title' => $sanitizedData['title']
            ]);

            return redirect()->route('forum.index')
                ->with('success', 'Post created successfully!');
                
        } catch (\Exception $e) {
            Log::error('Post creation failed', [
                'user_id' => Session::get('user_id'),
                'error' => $e->getMessage()
            ]);
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create post: ' . $e->getMessage());
        }
    }

    /**
     * Check for suspicious content patterns
     */
    private function containsSuspiciousContent($content)
    {
        $suspiciousPatterns = [
            '/<script/i',
            '/<iframe/i',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload=/i',
            '/onclick=/i',
            '/onerror=/i',
            '/<object/i',
            '/<embed/i',
        ];

        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Handle secure image upload with validation
     */
    private function handleImageUpload(Request $request, Post $post, $userId)
    {
        $imagePaths = [];
        $maxFileSize = 5 * 1024 * 1024; // 5MB
        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        
        Log::info('handleImageUpload called', [
            'has_files' => $request->hasFile('images'),
            'files_count' => $request->hasFile('images') ? count($request->file('images')) : 0
        ]);
        
        if (!$request->hasFile('images') || !$request->file('images')) {
            Log::warning('No images found in request');
            return;
        }
        
        foreach ($request->file('images') as $image) {
            Log::info('Processing image', [
                'original_name' => $image->getClientOriginalName(),
                'mime_type' => $image->getMimeType(),
                'size' => $image->getSize(),
                'extension' => $image->getClientOriginalExtension()
            ]);
            
            // Validate file size
            if ($image->getSize() > $maxFileSize) {
                Log::error('Image file too large', [
                    'file' => $image->getClientOriginalName(),
                    'size' => $image->getSize(),
                    'max_size' => $maxFileSize
                ]);
                throw new \Exception('Image file too large. Maximum size is 5MB.');
            }
            
            // Validate MIME type
            if (!in_array($image->getMimeType(), $allowedMimes)) {
                Log::error('Invalid image MIME type', [
                    'file' => $image->getClientOriginalName(),
                    'mime_type' => $image->getMimeType(),
                    'allowed_mimes' => $allowedMimes
                ]);
                throw new \Exception('Invalid image type. Only JPEG, PNG, and GIF are allowed.');
            }
            
            // Generate secure filename
            $filename = 'post_' . $post->id . '_' . time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            
            // Define custom upload path in resources/image/forum
            $uploadPath = resource_path('image/forum');
            $relativePath = 'resources/image/forum/' . $filename;
            
            Log::info('Attempting to store image', [
                'filename' => $filename,
                'upload_path' => $uploadPath,
                'relative_path' => $relativePath
            ]);
            
            try {
                // Ensure directory exists
                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }
                
                // Move uploaded file to resources/image/forum directory
                $fullPath = $uploadPath . DIRECTORY_SEPARATOR . $filename;
                $image->move($uploadPath, $filename);
                $imagePaths[] = $relativePath;
                
                Log::info('Image stored successfully', [
                    'filename' => $filename,
                    'full_path' => $fullPath,
                    'relative_path' => $relativePath
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to store image', [
                    'filename' => $filename,
                    'error' => $e->getMessage()
                ]);
                throw new \Exception('Failed to store image: ' . $e->getMessage());
            }
        }
        
        if (!empty($imagePaths)) {
            $post->image_path = implode('|', $imagePaths);
            $post->save();
            
            Log::info('Post updated with image paths', [
                'post_id' => $post->id,
                'image_paths' => $imagePaths
            ]);
        }
    }

    /**
     * Process hashtags with security validation
     */
    private function processHashtagsSecure($postId, $hashtagsText, $userId)
    {
        // Sanitize hashtags
        $hashtagsText = strip_tags($hashtagsText);
        $hashtagsText = preg_replace('/[^a-zA-Z0-9\s#,_-]/', '', $hashtagsText);
        
        // Limit number of hashtags
        $hashtags = array_slice(
            array_filter(
                array_map('trim', explode(',', $hashtagsText))
            ), 
            0, 10 // Max 10 hashtags
        );

        $post = Post::findOrFail($postId);
        
        // Verify post ownership
        if ($post->userID !== $userId) {
            throw new \Exception('Access denied: Cannot modify hashtags for this post');
        }

        foreach ($hashtags as $hashtagText) {
            $hashtagText = ltrim($hashtagText, '#'); // Remove # prefix if present
            $hashtagText = substr($hashtagText, 0, 50); // Limit length
            
            if (strlen($hashtagText) >= 2) {
                $hashtag = Hashtag::firstOrCreate(['hashtag' => $hashtagText]);
                
                Log::info('Processing hashtag', [
                    'hashtag_text' => $hashtagText,
                    'hashtag_id' => $hashtag->id,
                    'post_id' => $postId
                ]);
                
                // Check if relationship already exists
                if (!$post->hashtags()->where('hashtagID', $hashtag->id)->exists()) {
                    $post->hashtags()->attach($hashtag->id);
                    Log::info('Hashtag attached to post', [
                        'hashtag_id' => $hashtag->id,
                        'post_id' => $postId
                    ]);
                } else {
                    Log::info('Hashtag relationship already exists', [
                        'hashtag_id' => $hashtag->id,
                        'post_id' => $postId
                    ]);
                }
            }
        }
    }

    /**
     * Display the post history page.
     */
    public function history(Request $request)
    {
        try {
            // Validate user access
            $user = $this->validateUserAccess();
            
            // Sanitize search input to prevent XSS
            $search = $request->get('search');
            if ($search) {
                $search = strip_tags(trim($search));
                $search = htmlspecialchars($search, ENT_QUOTES, 'UTF-8');
            }
            
            // Validate and sanitize sort parameter
            $allowedSortOptions = ['recent', 'popular', 'comments', 'least_recent', 'least_popular', 'least_comments'];
            $sort = $request->get('sort', 'recent');
            if (!in_array($sort, $allowedSortOptions)) {
                $sort = 'recent'; // Default to safe option
            }

            // Log access attempt for security monitoring
            Log::info('Post history accessed', [
                'user_id' => $user->userID,
                'search_query' => $search,
                'sort_option' => $sort
            ]);

            // Get user posts with strict ownership validation
            $postsQuery = Post::where('userID', $user->userID)
                            ->with(['hashtags', 'likes', 'comments']);

            // Apply sanitized search filter
            if (!empty($search)) {
                $postsQuery->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                          ->orWhere('content', 'like', "%{$search}%");
                });
            }

            // Apply sorting with validation
            $posts = $postsQuery->sortBy($sort)->paginate(10);

            // Transform posts data with security considerations
            $posts->getCollection()->transform(function ($post) use ($user) {
                // Double-check ownership during transformation
                if ($post->userID !== $user->userID) {
                    Log::warning('Unauthorized post access attempt', [
                        'user_id' => $user->userID,
                        'post_id' => $post->id,
                        'post_owner' => $post->userID
                    ]);
                    return null; // Filter out unauthorized posts
                }
                
                return [
                    'id' => $post->id,
                    'title' => htmlspecialchars($post->title, ENT_QUOTES, 'UTF-8'),
                    'content' => htmlspecialchars(substr($post->content, 0, 200), ENT_QUOTES, 'UTF-8') . '...',
                    'formatted_date' => $post->created_at->diffForHumans(),
                    'like_count' => (int) $post->like_count,
                    'comment_count' => (int) $post->comment_count,
                    'hashtags' => $post->hashtags->pluck('hashtag')->toArray(),
                    'images' => $this->sanitizeImagePaths($post->images),
                    'created_at' => $post->created_at,
                    'updated_at' => $post->updated_at,
                ];
            });

            // Filter out null values (unauthorized posts)
            $posts->setCollection($posts->getCollection()->filter());

            // Calculate user statistics with ownership validation
            $stats = [
                'total_posts' => Post::where('userID', $user->userID)->count(),
                'total_likes' => Post::where('userID', $user->userID)->sum('noOfLikes'),
                'total_comments' => Comment::whereHas('post', function ($query) use ($user) {
                    $query->where('userID', $user->userID);
                })->count(),
            ];

            return view('forum.history', compact('posts', 'stats', 'search', 'sort'));
            
        } catch (\Exception $e) {
            Log::error('Post history access failed', [
                'user_id' => Session::get('user_id'),
                'error' => $e->getMessage()
            ]);
            
            return redirect()->route('login')->with('error', $e->getMessage());
        }
    }

    /**
     * Sanitize image paths to prevent path traversal
     */
    private function sanitizeImagePaths($images)
    {
        if (empty($images)) {
            return [];
        }
        
        if (is_string($images)) {
            $imageArray = explode('|', $images);
        } else {
            $imageArray = $images;
        }
        
        return array_map(function($path) {
            // Remove any path traversal attempts
            $path = str_replace(['../', '../', '..\\'], '', $path);
            return htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
        }, $imageArray);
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
        try {
            // Validate user access
            $user = $this->validateUserAccess();
            
            // Validate post ID format
            if (!is_numeric($id) || $id <= 0) {
                throw new \Exception('Invalid post ID');
            }
            
            $post = Post::findOrFail($id);

            // Strict ownership validation
            $this->validateUserAccess($post->userID);

            // Log access attempt
            Log::info('Post edit page accessed', [
                'user_id' => $user->userID,
                'post_id' => $id
            ]);

            // Sanitize post data for display
            $post->title = htmlspecialchars($post->title, ENT_QUOTES, 'UTF-8');
            $post->content = htmlspecialchars($post->content, ENT_QUOTES, 'UTF-8');
            
            return view('forum.edit', compact('post'));
            
        } catch (\Exception $e) {
            Log::warning('Unauthorized post edit attempt', [
                'user_id' => Session::get('user_id'),
                'post_id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->route('forum.history')
                ->with('error', 'Access denied: ' . $e->getMessage());
        }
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

    /**
     * Get comments for a specific post (AJAX endpoint)
     */
    public function getComments($id)
    {
        try {
            Log::info('Getting comments for post', ['post_id' => $id]);
            
            $post = Post::findOrFail($id);
            Log::info('Post found', ['post_id' => $id]);
            
            // First, let's try a simple query without joins to isolate the issue
            $rawComments = Comment::where('postID', $id)
                ->where('is_deleted', false)
                ->orderBy('created_at', 'asc')
                ->get();
            
            Log::info('Raw comments found', ['count' => $rawComments->count()]);
            
            if ($rawComments->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'comments' => [],
                    'count' => 0
                ]);
            }
            
            // Now try to get user information for each comment
            $comments = [];
            foreach ($rawComments as $comment) {
                try {
                    $user = \App\Models\User::find($comment->userID);
                    $username = 'Anonymous';
                    
                    if ($user) {
                        $username = $user->name ?? trim(($user->firstName ?? '') . ' ' . ($user->lastName ?? ''));
                        if (empty($username)) {
                            $username = 'User #' . $user->userID;
                        }
                    }
                    
                    $comments[] = [
                        'id' => $comment->id,
                        'comment' => htmlspecialchars($comment->content ?? '', ENT_QUOTES, 'UTF-8'),
                        'username' => htmlspecialchars($username, ENT_QUOTES, 'UTF-8'),
                        'created_at' => $comment->created_at ? $comment->created_at->toISOString() : null,
                        'formatted_date' => $comment->created_at ? $comment->created_at->diffForHumans() : 'Unknown time',
                    ];
                } catch (\Exception $commentError) {
                    Log::error('Error processing individual comment', [
                        'comment_id' => $comment->id,
                        'error' => $commentError->getMessage()
                    ]);
                    
                    // Include the comment anyway with default values
                    $comments[] = [
                        'id' => $comment->id,
                        'comment' => htmlspecialchars($comment->content ?? '', ENT_QUOTES, 'UTF-8'),
                        'username' => 'Unknown User',
                        'created_at' => null,
                        'formatted_date' => 'Unknown time',
                    ];
                }
            }

            Log::info('Comments processed successfully', ['final_count' => count($comments)]);
            
            return response()->json([
                'success' => true,
                'comments' => $comments,
                'count' => count($comments)
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to load comments', [
                'post_id' => $id,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load comments: ' . $e->getMessage(),
                'comments' => []
            ], 500);
        }
    }
}
