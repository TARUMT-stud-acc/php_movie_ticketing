<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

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

        // Make API call to get posts
        $apiUrl = config('app.url') . '/api/v1/forum';
        $params = array_filter([
            'search' => $search,
            'hashtag' => $hashtag,
            'sort' => $sort,
            'page' => $request->get('page', 1)
        ]);

        $response = Http::get($apiUrl, $params);
        
        if ($response->successful()) {
            $responseData = $response->json();
            
            // Create a simple stdClass object to avoid any pagination issues
            $posts = new \stdClass();
            $posts->data = $responseData['data'] ?? [];
            $meta = $responseData['meta'] ?? [];
            $posts->current_page = $meta['current_page'] ?? 1;
            $posts->last_page = $meta['last_page'] ?? 1;
            $posts->per_page = $meta['per_page'] ?? 10;
            $posts->total = $meta['total'] ?? 0;
            $posts->prev_page_url = ($meta['current_page'] ?? 1) > 1 
                ? request()->fullUrlWithQuery(['page' => ($meta['current_page'] ?? 1) - 1]) 
                : null;
            $posts->next_page_url = ($meta['current_page'] ?? 1) < ($meta['last_page'] ?? 1) 
                ? request()->fullUrlWithQuery(['page' => ($meta['current_page'] ?? 1) + 1]) 
                : null;
        } else {
            // Create empty object for failed requests
            $posts = new \stdClass();
            $posts->data = [];
            $posts->current_page = 1;
            $posts->last_page = 1;
            $posts->per_page = 10;
            $posts->total = 0;
            $posts->prev_page_url = null;
            $posts->next_page_url = null;
        }

        // Get popular hashtags
        $hashtagsResponse = Http::get(config('app.url') . '/api/v1/forum/hashtags');
        $hashtags = $hashtagsResponse->successful() ? $hashtagsResponse->json()['data'] : [];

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
     * Display the post history page.
     */
    public function history(Request $request)
    {
        $search = $request->get('search');
        $sort = $request->get('sort', 'recent');

        // Make API call to get user posts
        $apiUrl = config('app.url') . '/api/posts/user-posts';
        $params = array_filter([
            'search' => $search,
            'sort' => $sort
        ]);

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . session('auth_token'),
            'Accept' => 'application/json'
        ])->get($apiUrl, $params);

        $data = $response->successful() ? $response->json()['data'] : [];
        $posts = $data['posts'] ?? [];
        $stats = $data['stats'] ?? [];

        return view('forum.history', compact('posts', 'stats', 'search', 'sort'));
    }

    /**
     * Show the edit form for a specific post.
     */
    public function edit(Request $request, $id)
    {
        // Check if user is logged in
        if (!Session::has('user_id')) {
            return redirect()->route('login')->with('error', 'Please log in first.');
        }

        // Make API call to get specific post for editing
        $apiUrl = config('app.url') . '/api/posts/' . $id;
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . session('auth_token'),
            'Accept' => 'application/json'
        ])->get($apiUrl);

        if (!$response->successful()) {
            return redirect()->route('forum.history')->with('error', 'Post not found or you do not have permission to edit this post.');
        }

        $post = $response->json()['data'] ?? null;
        
        if (!$post) {
            return redirect()->route('forum.history')->with('error', 'Post not found.');
        }

        return view('forum.edit', compact('post'));
    }

    /**
     * Update a specific post.
     */
    public function update(Request $request, $id)
    {
        // Check if user is logged in
        if (!Session::has('user_id')) {
            return redirect()->route('login')->with('error', 'Please log in first.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'hashtags' => 'nullable|string'
        ]);

        // Make API call to update post
        $apiUrl = config('app.url') . '/api/posts/' . $id;
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . session('auth_token'),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->put($apiUrl, [
            'title' => $request->title,
            'content' => $request->content,
            'hashtags' => $request->hashtags
        ]);

        if ($response->successful()) {
            return redirect()->route('forum.history')->with('success', 'Post updated successfully!');
        } else {
            return back()->with('error', 'Failed to update post. Please try again.');
        }
    }

    /**
     * Delete a specific post.
     */
    public function deletePost(Request $request, $id)
    {
        // Check if user is logged in
        if (!Session::has('user_id')) {
            return redirect()->route('login')->with('error', 'Please log in first.');
        }

        // Make API call to delete post
        $apiUrl = config('app.url') . '/api/posts/' . $id;
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . session('auth_token'),
            'Accept' => 'application/json'
        ])->delete($apiUrl);

        if ($response->successful()) {
            return redirect()->route('forum.history')->with('success', 'Post deleted successfully!');
        } else {
            return back()->with('error', 'Failed to delete post. Please try again.');
        }
    }
}
