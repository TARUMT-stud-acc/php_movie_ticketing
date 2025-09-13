@extends('layouts.app')

@section('title', 'My Post History')

@push('styles')
<style>
    .post-history-container {
        max-width: 1000px;
        margin: 2rem auto;
    }

    .page-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .page-header h1 {
        color: var(--text-color);
        font-size: 2.5rem;
        margin-bottom: 0.5rem;
    }

    .page-header p {
        color: rgba(255, 255, 255, 0.7);
        font-size: 1.1rem;
    }

    .stats-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: rgba(255, 255, 255, 0.08);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        text-align: center;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-red);
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .filter-section {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        margin-bottom: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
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

    .posts-section {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .posts-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .posts-header h3 {
        color: var(--text-color);
        font-size: 1.5rem;
    }

    .view-toggle {
        display: flex;
        gap: 0.5rem;
    }

    .view-btn {
        padding: 0.5rem 1rem;
        border: 2px solid rgba(255, 255, 255, 0.2);
        background: transparent;
        color: rgba(255, 255, 255, 0.7);
        border-radius: var(--border-radius);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .view-btn.active {
        background: var(--primary-red);
        color: var(--text-color);
        border-color: var(--primary-red);
    }

    .view-btn:hover:not(.active) {
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-color);
    }

    .posts-grid {
        display: grid;
        gap: 1.5rem;
    }

    .posts-list .post-card {
        display: flex;
        flex-direction: column;
    }

    .posts-grid .post-card {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    }

    .post-card {
        background: rgba(255, 255, 255, 0.08);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
        position: relative;
    }

    .post-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .post-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .post-meta {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .post-date {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.6);
    }

    .post-actions {
        display: flex;
        gap: 0.5rem;
    }

    .action-btn {
        padding: 0.5rem 0.75rem;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        font-size: 0.8rem;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .edit-btn {
        background: rgba(78, 205, 196, 0.2);
        color: var(--primary-mint);
        border: 1px solid var(--primary-mint);
    }

    .edit-btn:hover {
        background: var(--primary-mint);
        color: #000;
    }

    .delete-btn {
        background: rgba(255, 107, 107, 0.2);
        color: var(--primary-red);
        border: 1px solid var(--primary-red);
    }

    .delete-btn:hover {
        background: var(--primary-red);
        color: var(--text-color);
    }

    .post-content h4 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
        font-size: 1.1rem;
    }

    .post-content p {
        color: rgba(255, 255, 255, 0.8);
        margin-bottom: 1rem;
        line-height: 1.6;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .post-image-gallery {
        display: flex;
        gap: 0.5rem;
        margin: 1rem 0;
        flex-wrap: wrap;
    }

    .post-image-display {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: var(--border-radius);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .post-hashtags {
        margin: 1rem 0;
    }

    .post-stats {
        display: flex;
        gap: 1rem;
        margin-top: auto;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        color: rgba(255, 255, 255, 0.6);
        font-size: 0.9rem;
    }

    .stat-item i {
        color: var(--primary-red);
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

    .modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
    }

    .modal-content {
        background: rgba(255, 255, 255, 0.1);
        border-radius: var(--border-radius);
        padding: 2rem;
        max-width: 500px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .modal-header h3 {
        color: var(--text-color);
        margin: 0;
    }

    .modal-close {
        background: none;
        border: none;
        color: rgba(255, 255, 255, 0.6);
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-close:hover {
        color: var(--text-color);
    }

    .modal-footer {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 1.5rem;
    }

    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-block;
    }

    .btn-primary {
        background: var(--primary-gradient);
        color: var(--text-color);
    }

    .btn-secondary {
        background: transparent;
        border: 2px solid rgba(255, 255, 255, 0.3);
        color: rgba(255, 255, 255, 0.7);
    }

    .btn-danger {
        background: var(--primary-red);
        color: var(--text-color);
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
        .post-history-container {
            margin: 1rem;
        }

        .stats-section {
            grid-template-columns: 1fr;
        }

        .filter-controls {
            flex-direction: column;
            align-items: stretch;
        }

        .search-box {
            min-width: auto;
        }

        .posts-header {
            flex-direction: column;
            gap: 1rem;
            align-items: stretch;
        }

        .view-toggle {
            justify-content: center;
        }

        .posts-grid {
            grid-template-columns: 1fr;
        }

        .modal-content {
            margin: 1rem;
            width: calc(100% - 2rem);
        }
    }
</style>
@endpush

@section('content')
<div class="post-history-container">
    <div class="page-header">
        <h1>My Post History</h1>
        <p>Manage and view all your forum posts</p>
    </div>

    <!-- Stats Section -->
    <div class="stats-section">
        <div class="stat-card">
            <div class="stat-number">{{ $stats['total_posts'] ?? 0 }}</div>
            <div class="stat-label">Total Posts</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">{{ $stats['total_likes'] ?? 0 }}</div>
            <div class="stat-label">Total Likes</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">{{ $stats['total_comments'] ?? 0 }}</div>
            <div class="stat-label">Total Comments</div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" action="{{ route('forum.history') }}" class="filter-controls">
            <div class="search-box">
                <input type="text" name="search" value="{{ $search }}" 
                       class="search-input" placeholder="Search your posts...">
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
            <a href="{{ route('forum.history') }}" class="clear-filter-btn">Clear</a>
        </form>
    </div>

    <!-- Posts Section -->
    <div class="posts-section">
        <div class="posts-header">
            <h3>Your Posts</h3>
            <div class="view-toggle">
                <button class="view-btn" data-view="grid">Grid</button>
                <button class="view-btn active" data-view="list">List</button>
            </div>
        </div>

        <div class="posts-grid posts-list" id="posts-container">
            @forelse($posts as $post)
                <div class="post-card" data-post-id="{{ $post['id'] }}">
                    <div class="post-header">
                        <div class="post-meta">
                            <span class="post-date">{{ $post['formatted_date'] }}</span>
                        </div>
                        <div class="post-actions">
                            <form method="GET" action="{{ route('forum.edit', $post['id']) }}" style="display: inline;">
                                <button type="submit" class="action-btn edit-btn">
                                    <i class="fas fa-edit"></i>
                                    <span>Edit</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('forum.delete', $post['id']) }}" 
                                  onsubmit="return confirm('Are you sure you want to delete this post?')" 
                                  style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action-btn delete-btn">
                                    <i class="fas fa-trash"></i>
                                    <span>Delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="post-content">
                        <h4>{{ $post['title'] }}</h4>
                        <p>{{ $post['content'] }}</p>
                        
                        @if(!empty($post['images']))
                            <div class="post-image-gallery">
                                @foreach($post['images'] as $image)
                                    <img src="{{ $image }}" alt="Post image" class="post-image-display">
                                @endforeach
                            </div>
                        @endif

                        <div class="post-hashtags">
                            @foreach($post['hashtags'] as $hashtag)
                                <span class="hashtag">#{{ $hashtag }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="post-stats">
                        <div class="stat-item">
                            <i class="fas fa-heart"></i>
                            <span>{{ $post['like_count'] }}</span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-comment"></i>
                            <span>{{ $post['comment_count'] }}</span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-eye"></i>
                            <span>{{ $post['view_count'] }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="no-posts">
                    <div class="no-posts-icon">📝</div>
                    <h3>No posts found</h3>
                    <p>Try adjusting your search or filter criteria</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($posts->lastPage() > 1)
            <div class="pagination" style="text-align: center; margin-top: 2rem;">
                @if($posts->currentPage() > 1)
                    <a href="{{ $posts->previousPageUrl() }}" class="btn btn-secondary">Previous</a>
                @endif
                
                <span style="margin: 0 1rem; color: rgba(255, 255, 255, 0.7);">
                    Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}
                </span>
                
                @if($posts->currentPage() < $posts->lastPage())
                    <a href="{{ $posts->nextPageUrl() }}" class="btn btn-secondary">Next</a>
                @endif
            </div>
        @endif
    </div>
</div>

<!-- Success/Error Messages -->
@if(session('success'))
    <div class="alert alert-success" style="background: rgba(78, 205, 196, 0.1); color: #4ecdc4; padding: 1rem; border-radius: var(--border-radius); margin: 1rem 0; text-align: center;">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-error" style="background: rgba(255, 107, 107, 0.1); color: #ff6b6b; padding: 1rem; border-radius: var(--border-radius); margin: 1rem 0; text-align: center;">
        {{ session('error') }}
    </div>
@endif
@endsection

@push('scripts')
<script>
// Simple view toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    // View toggle functionality
    document.querySelectorAll('.view-btn').forEach(button => {
        button.addEventListener('click', function() {
            const view = this.dataset.view;
            const container = document.getElementById('posts-container');
            
            // Update active button
            document.querySelectorAll('.view-btn').forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Update container class
            container.className = `posts-grid posts-${view}`;
        });
    });

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});
</script>
@endpush
