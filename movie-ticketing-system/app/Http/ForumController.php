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
            'sort' => $sort
        ]);

        $response = Http::get($apiUrl, $params);
        $responseData = $response->successful() ? $response->json()['data'] : [];
        $posts = $responseData['data'] ?? $responseData;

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

        $responseData = $response->successful() ? $response->json()['data'] : [];
        $data = is_array($responseData) && isset($responseData['data']) ? $responseData : $responseData;
        $posts = $data['posts'] ?? $data;
        $stats = $data['stats'] ?? [];

        return view('forum.history', compact('posts', 'stats', 'search', 'sort'));
    }
}
