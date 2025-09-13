<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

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
        $apiUrl = config('app.url') . '/api/forum';
        $params = array_filter([
            'search' => $search,
            'hashtag' => $hashtag,
            'sort' => $sort,
            'page' => $request->get('page', 1)
        ]);

        $response = Http::get($apiUrl, $params);
        
        if ($response->successful()) {
            $responseData = $response->json();
            $meta = $responseData['meta'] ?? [];
            
            $posts = (object) [
                'data' => $responseData['data'] ?? [],
                'current_page' => $meta['current_page'] ?? 1,
                'last_page' => $meta['last_page'] ?? 1,
                'per_page' => $meta['per_page'] ?? 10,
                'total' => $meta['total'] ?? 0,
                'prev_page_url' => ($meta['current_page'] ?? 1) > 1 
                    ? request()->fullUrlWithQuery(['page' => ($meta['current_page'] ?? 1) - 1]) 
                    : null,
                'next_page_url' => ($meta['current_page'] ?? 1) < ($meta['last_page'] ?? 1) 
                    ? request()->fullUrlWithQuery(['page' => ($meta['current_page'] ?? 1) + 1]) 
                    : null,
            ];
        } else {
            $posts = (object) [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 10,
                'total' => 0,
                'prev_page_url' => null,
                'next_page_url' => null,
            ];
        }

        // Get popular hashtags
        $hashtagsResponse = Http::get(config('app.url') . '/api/forum/hashtags');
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
}
