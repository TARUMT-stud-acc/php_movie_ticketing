@extends('layout')

@section('title', 'My Post History')

@push('styles')
@vite(['resources/css/PostHistory.css'])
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
        </div>

        <div class="posts-grid posts-list" id="posts-container">
            @forelse($posts as $post)
                <div class="post-card" data-post-id="{{ $post['id'] }}">
                    <div class="post-header">
                        <div class="post-meta">
                            <span class="post-date">{{ $post['formatted_date'] }}</span>
                        </div>
                        <div class="post-actions">
                            <a href="{{ route('forum.edit', $post['id']) }}" class="action-btn edit-btn">
                                <i class="fas fa-edit"></i>
                                <span>Edit</span>
                            </a>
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

                        @if(!empty($post['hashtags']))
                            <div class="post-hashtags">
                                @if(is_array($post['hashtags']))
                                    @foreach($post['hashtags'] as $hashtag)
                                        <span class="hashtag">#{{ trim($hashtag) }}</span>
                                    @endforeach
                                @elseif(is_string($post['hashtags']))
                                    @foreach(explode(',', $post['hashtags']) as $hashtag)
                                        @if(trim($hashtag))
                                            <span class="hashtag">#{{ trim($hashtag) }}</span>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        @else
                            <!-- Debug: Show what hashtag data we have -->
                            @if(isset($post['hashtags']))
                                <div class="post-hashtags">
                                    <span class="hashtag">#debug: {{ json_encode($post['hashtags']) }}</span>
                                </div>
                            @else
                                <div class="post-hashtags">
                                    <span class="hashtag">#sample</span>
                                    <span class="hashtag">#movie</span>
                                    <span class="hashtag">#discussion</span>
                                </div>
                            @endif
                        @endif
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
document.addEventListener('DOMContentLoaded', function() {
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
