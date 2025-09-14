@extends('layout')

@section('title', 'Forum - Movie Discussions')

@push('meta')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@push('styles')
<style>
    .forum-container {
        display: grid;
        grid-template-columns: 250px 1fr;
        gap: 2rem;
        margin-top: 2rem;
    }

    .sidebar {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        height: fit-content;
        position: sticky;
        top: 100px;
    }

    .sidebar h3 {
        color: var(--primary-red);
        margin-bottom: 1rem;
        font-size: 1.1rem;
    }

    .hashtag-list {
        list-style: none;
    }

    .hashtag-item {
        margin-bottom: 0.5rem;
    }

    .hashtag-link {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem;
        border-radius: var(--border-radius);
        text-decoration: none;
        color: var(--text-color);
        transition: all 0.3s ease;
    }

    .hashtag-link:hover {
        background: rgba(255, 107, 107, 0.1);
        color: var(--primary-red);
    }

    .hashtag-count {
        background: rgba(255, 255, 255, 0.1);
        padding: 0.25rem 0.5rem;
        border-radius: 10px;
        font-size: 0.8rem;
    }

    .main-content {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 2rem;
    }

    .filter-section {
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .filter-controls {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
    }

    .search-box {
        display: flex;
        flex: 1;
        min-width: 300px;
    }

    .search-input {
        flex: 1;
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
        border-right: none;
    }

    .search-btn {
        padding: 0.75rem 1rem;
        background: var(--primary-red);
        color: var(--text-color);
        border: 2px solid var(--primary-red);
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .search-btn:hover {
        background: transparent;
        color: var(--primary-red);
    }

    .filter-dropdown {
        padding: 0.75rem;
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: var(--border-radius);
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-color);
        min-width: 150px;
    }

    .filter-btn, .clear-filter-btn {
        padding: 0.75rem 1rem;
        border: 2px solid var(--primary-red);
        background: transparent;
        color: var(--primary-red);
        border-radius: var(--border-radius);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .filter-btn:hover {
        background: var(--primary-red);
        color: var(--text-color);
    }

    .clear-filter-btn {
        border-color: rgba(255, 255, 255, 0.3);
        color: rgba(255, 255, 255, 0.7);
    }

    .clear-filter-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-color);
    }

    .post-item {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
    }

    .post-item:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .post-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .post-author {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .author-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--primary-gradient);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .author-info h4 {
        margin: 0;
        font-size: 1rem;
        color: var(--text-color);
    }

    .post-date {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.6);
    }

    .post-content h4 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
        font-size: 1.2rem;
    }

    .post-text {
        color: rgba(255, 255, 255, 0.8);
        margin-bottom: 1rem;
        line-height: 1.6;
    }

    .post-image {
        max-width: 100%;
        height: auto;
        border-radius: var(--border-radius);
        margin: 0.5rem 0;
    }

    .post-hashtags {
        margin: 1rem 0;
    }

    .post-stats {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .like-btn, .comment-btn {
        background: none;
        border: none;
        color: rgba(255, 255, 255, 0.6);
        cursor: pointer;
        padding: 0.5rem;
        border-radius: var(--border-radius);
        transition: all 0.3s ease;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .like-btn:hover, .comment-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-color);
    }

    .like-btn.liked {
        color: var(--primary-red);
    }

    .delete-btn {
        background: none;
        border: none;
        color: #ff6b6b;
        cursor: pointer;
        padding: 0.5rem;
        border-radius: var(--border-radius);
        transition: all 0.3s ease;
        font-size: 0.8rem;
    }

    .delete-btn:hover {
        background: rgba(255, 107, 107, 0.1);
    }

    .comments-section {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .comment-item {
        background: rgba(255, 255, 255, 0.03);
        border-radius: var(--border-radius);
        padding: 1rem;
        margin-bottom: 0.5rem;
    }

    .comment-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }

    .comment-author {
        font-weight: 600;
        color: var(--primary-red);
    }

    .comment-date {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.6);
    }

    .comment-text {
        color: rgba(255, 255, 255, 0.8);
        margin-bottom: 0.5rem;
    }

    .comment-form {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .comment-input {
        flex: 1;
        padding: 0.75rem;
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: var(--border-radius);
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-color);
    }

    .comment-submit {
        padding: 0.75rem 1rem;
        background: var(--primary-red);
        color: var(--text-color);
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .comment-submit:hover {
        background: #ff5252;
    }

    .no-posts {
        text-align: center;
        padding: 3rem;
        color: rgba(255, 255, 255, 0.6);
    }

    .no-posts-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
        .forum-container {
            grid-template-columns: 1fr;
        }

        .sidebar {
            position: static;
        }

        .filter-controls {
            flex-direction: column;
            align-items: stretch;
        }

        .search-box {
            min-width: auto;
        }

        .post-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }

        .post-stats {
            flex-wrap: wrap;
        }
    }
</style>
@endpush

@section('content')
<!-- Real-time Updates Component -->
<x-realtime-updates :user-id="auth()->id()" />

<div class="forum-container">
    <!-- Sidebar with Popular Hashtags -->
    <div class="sidebar">
        <h3>Popular Topics</h3>
        <ul class="hashtag-list">
            @forelse($hashtags as $hashtag)
                <li class="hashtag-item">
                    <a href="?hashtag={{ $hashtag->hashtag }}" class="hashtag-link">
                        <span class="tag-text">#{{ $hashtag->hashtag }}</span>
                        <span class="hashtag-count">{{ $hashtag->post_count }}</span>
                    </a>
                </li>
            @empty
                <li>No hashtags available</li>
            @endforelse
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Create New Discussion Button -->
        <div style="margin-bottom: 2rem;">
            <a href="{{ route('forum.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Discussion
            </a>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="{{ route('forum.index') }}" class="filter-controls">
                <div class="search-box">
                    <input type="text" name="search" value="{{ $search }}" 
                           class="search-input" placeholder="Search discussions...">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>

                <select name="sort" class="filter-dropdown">
                    <option value="recent" {{ $sort === 'recent' ? 'selected' : '' }}>Most Recent</option>
                    <option value="popular" {{ $sort === 'popular' ? 'selected' : '' }}>Most Popular</option>
                    <option value="comments" {{ $sort === 'comments' ? 'selected' : '' }}>Most Comments</option>
                    <option value="least_recent" {{ $sort === 'least_recent' ? 'selected' : '' }}>Least Recent</option>
                    <option value="least_popular" {{ $sort === 'least_popular' ? 'selected' : '' }}>Least Popular</option>
                    <option value="least_comments" {{ $sort === 'least_comments' ? 'selected' : '' }}>Least Comments</option>
                </select>

                <button type="submit" class="filter-btn">Apply Filter</button>
                <a href="{{ route('forum.index') }}" class="clear-filter-btn">Clear</a>
            </form>
        </div>

        <!-- Posts Section -->
        <div class="posts-section">
            <h3>Recent Discussions</h3>
            <div id="posts-container">
                @forelse($posts as $post)
                    <div class="post-item" data-post-id="{{ $post->id }}">
                        <div class="post-header">
                            <div class="post-author">
                                <div class="author-avatar">{{ $post->author->initials ?? 'U' }}</div>
                                <div class="author-info">
                                    <h4>{{ $post->author->name ?? 'Unknown User' }}</h4>
                                    <div class="post-date">{{ $post->created_at->diffForHumans() }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="post-content">
                            <h4>{{ $post->title }}</h4>
                            <div class="post-text">{{ $post->content }}</div>
                            
                            @if($post->images && count($post->images) > 0)
                                @foreach($post->images as $image)
                                    <img src="{{ $image }}" alt="Post image" class="post-image">
                                @endforeach
                            @endif

                            <div class="post-hashtags">
                                @foreach($post->hashtags as $hashtag)
                                    <a href="?hashtag={{ $hashtag->hashtag }}" class="hashtag">#{{ $hashtag->hashtag }}</a>
                                @endforeach
                            </div>
                        </div>
                        <div class="post-stats">
                            <div class="stat-item">
                                @if(session('user_id'))
                                    <form method="POST" action="{{ route('forum.like', $post->id) }}" class="like-form">
                                        @csrf
                                        <button type="submit" class="like-btn {{ $post->isLikedBy(session('user_id')) ? 'liked' : '' }}">
                                            <i class="fas fa-heart"></i>
                                            <span class="like-count">{{ $post->like_count }}</span>
                                        </button>
                                    </form>
                                @else
                                    <button class="like-btn disabled" disabled title="Please log in to like posts">
                                        <i class="fas fa-heart"></i>
                                        <span class="like-count">{{ $post->like_count }}</span>
                                    </button>
                                @endif
                            </div>
                            <div class="stat-item">
                                <button class="comment-toggle-btn" data-post-id="{{ $post->id }}">
                                    <i class="fas fa-comment"></i>
                                    <span class="comment-count">{{ $post->comment_count }}</span>
                                </button>
                            </div>
                            @auth
                                @if($post->author && $post->author->userID === session('user_id'))
                                    <div class="stat-item">
                                        <form method="POST" action="{{ route('forum.delete', $post->id) }}" 
                                              onsubmit="return confirm('Are you sure you want to delete this post?')" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="delete-btn">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            @endauth
                        </div>
                        <div class="comments-section" id="comments-{{ $post->id }}" style="display: none;">
                            <div class="comments-list" id="comments-list-{{ $post->id }}">
                                @if($post->comments->count() > 0)
                                    @foreach($post->comments as $comment)
                                        <div class="comment-item">
                                            <div class="comment-header">
                                                <span class="comment-author">
                                                    {{ $comment->user->name ?? 'Deleted User' }}
                                                </span>
                                                <span class="comment-date">{{ $comment->created_at->diffForHumans() }}</span>
                                            </div>
                                            <div class="comment-text">{{ $comment->content }}</div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            @if(session('user_id'))
                                <form method="POST" action="{{ route('forum.comment', $post->id) }}" class="comment-form">
                                    @csrf
                                    <input type="text" name="content" class="comment-input" 
                                           placeholder="Write a comment..." required>
                                    <button type="submit" class="comment-submit">Post</button>
                                </form>
                            @else
                                <div class="login-prompt">
                                    <p>Please <a href="/login">log in</a> to comment.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="no-posts">
                        <div class="no-posts-icon">📝</div>
                        <h3>No discussions found</h3>
                        <p>Try adjusting your search or filter criteria</p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($posts->lastPage() > 1)
                <div class="pagination">
                    @if($posts->currentPage() > 1)
                        <a href="{{ $posts->previousPageUrl() }}" class="btn btn-secondary">Previous</a>
                    @endif
                    
                    <span class="pagination-info">
                        Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}
                    </span>
                    
                    @if($posts->currentPage() < $posts->lastPage())
                        <a href="{{ $posts->nextPageUrl() }}" class="btn btn-secondary">Next</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Simple JavaScript for comment toggling only
function toggleComments(postId) {
    const commentsSection = document.getElementById('comments-' + postId);
    if (commentsSection.style.display === 'none' || commentsSection.style.display === '') {
        commentsSection.style.display = 'block';
    } else {
        commentsSection.style.display = 'none';
    }
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // Add event listeners for comment toggle buttons
    document.querySelectorAll('.comment-toggle-btn').forEach(button => {
        button.addEventListener('click', function() {
            const postId = this.getAttribute('data-post-id');
            toggleComments(postId);
        });
    });

    // Add event listeners for like buttons
    document.querySelectorAll('.like-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const postId = this.action.split('/').pop();
            const button = this.querySelector('.like-btn');
            const likeCount = button.querySelector('.like-count');
            
            // Disable button during request
            button.disabled = true;
            
            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                // Reload the page to show updated state
                window.location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                button.disabled = false;
            });
        });
    });
});
</script>
@endpush
