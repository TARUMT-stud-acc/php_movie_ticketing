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
            @csrf
            <div class="search-box">
                <input type="text" name="search" value="{{ htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') }}" 
                       class="search-input" 
                       placeholder="Search your posts..."
                       maxlength="100"
                       pattern="^[a-zA-Z0-9\s\.,!?\-'&quot;()]+$"
                       title="Only letters, numbers, spaces, and basic punctuation allowed">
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
                                  onsubmit="return confirmDelete(this)" 
                                  style="display: inline;"
                                  data-post-id="{{ $post['id'] }}"
                                  data-post-title="{{ htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') }}">
                                @csrf
                                @method('DELETE')
                                
                                {{-- Additional security: Verify post ownership --}}
                                <input type="hidden" name="post_verification" value="{{ md5($post['id'] . session('user_id')) }}">
                                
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
                                @foreach($post['images'] as $index => $image)
                                    <img src="{{ $image }}" 
                                         alt="Post image {{ $index + 1 }}" 
                                         class="image-thumbnail post-image-display"
                                         data-full-image="{{ $image }}"
                                         style="cursor: zoom-in;">
                                @endforeach
                            </div>
                        @endif

                        @if(!empty($post['hashtags']) && count($post['hashtags']) > 0)
                            <div class="post-hashtags">
                                @if(is_array($post['hashtags']))
                                    @foreach($post['hashtags'] as $hashtag)
                                        <span class="hashtag">#{{ $hashtag }}</span>
                                    @endforeach
                                @else
                                    <div class="debug-hashtags">
                                        <p>Hashtags debug: {{ var_dump($post['hashtags']) }}</p>
                                        <span class="hashtag">{{ $post['hashtags'] }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="post-stats">
                        <div class="stat-item">
                            <i class="fas fa-heart"></i>
                            <span>{{ $post['like_count'] }}</span>
                        </div>
                        <div class="stat-item">
                            <button type="button" class="comment-toggle" onclick="toggleComments({{ $post['id'] }})">
                                <i class="fas fa-comment comment-icon"></i>
                                <span class="comment-count">{{ $post['comment_count'] }}</span>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Comments Section (initially hidden) -->
                    <div id="comments-{{ $post['id'] }}" class="comments-section" style="display: none;">
                        <div class="comments-loading" id="comments-loading-{{ $post['id'] }}">
                            <i class="fas fa-spinner fa-spin"></i> Loading comments...
                        </div>
                        <div class="comments-container" id="comments-container-{{ $post['id'] }}">
                            <!-- Comments will be loaded here via AJAX -->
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

<!-- Image Modal -->
<div id="imageModal" class="image-modal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeImageModal()">&times;</span>
        <img id="modalImage" class="modal-image" src="" alt="Enlarged image">
        <button class="modal-nav modal-prev" onclick="prevImage()">&larr;</button>
        <button class="modal-nav modal-next" onclick="nextImage()">&rarr;</button>
        <div class="modal-counter">
            <span id="currentImageIndex">1</span> / <span id="totalImages">1</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Image Modal Functionality
let currentImageIndex = 0;
let currentImageGallery = [];

// Comments functionality
function toggleComments(postId) {
    console.log('toggleComments called for post ID:', postId);
    
    const commentsSection = document.getElementById(`comments-${postId}`);
    const loadingDiv = document.getElementById(`comments-loading-${postId}`);
    const commentsContainer = document.getElementById(`comments-container-${postId}`);
    
    console.log('Elements found:', {
        commentsSection: !!commentsSection,
        loadingDiv: !!loadingDiv,
        commentsContainer: !!commentsContainer
    });
    
    if (commentsSection.style.display === 'none' || commentsSection.style.display === '') {
        // Show comments section
        commentsSection.style.display = 'block';
        loadingDiv.style.display = 'block';
        commentsContainer.style.display = 'none';
        
        // Load comments via AJAX
        loadComments(postId);
    } else {
        // Hide comments section
        commentsSection.style.display = 'none';
    }
}

function loadComments(postId) {
    console.log('loadComments called for post ID:', postId);
    
    const loadingDiv = document.getElementById(`comments-loading-${postId}`);
    const commentsContainer = document.getElementById(`comments-container-${postId}`);
    
    const url = `{{ url('/forum/post') }}/${postId}/comments`;
    console.log('Fetching comments from URL:', url);
    
    // Make AJAX request to load comments
    fetch(url)
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Comments data received:', data);
            
            loadingDiv.style.display = 'none';
            commentsContainer.style.display = 'block';
            
            if (data.success && data.comments.length > 0) {
                let commentsHtml = '<h4>Comments (' + data.comments.length + ')</h4>';
                commentsHtml += '<div class="comments-list">';
                
                data.comments.forEach(comment => {
                    commentsHtml += `
                        <div class="comment-item">
                            <div class="comment-header">
                                <strong>${escapeHtml(comment.username || 'Anonymous')}</strong>
                                <span class="comment-date">${comment.formatted_date}</span>
                            </div>
                            <div class="comment-text">${escapeHtml(comment.comment)}</div>
                        </div>
                    `;
                });
                
                commentsHtml += '</div>';
                commentsContainer.innerHTML = commentsHtml;
                console.log('Comments HTML generated and inserted');
            } else {
                commentsContainer.innerHTML = '<div class="no-comments">No comments yet.</div>';
                console.log('No comments found, showing "No comments yet" message');
            }
        })
        .catch(error => {
            console.error('Error loading comments:', error);
            loadingDiv.style.display = 'none';
            commentsContainer.style.display = 'block';
            commentsContainer.innerHTML = '<div class="comments-error">Failed to load comments. Please try again.</div>';
        });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function openImageModal(imageSrc, imageGallery = []) {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    const currentIndexSpan = document.getElementById('currentImageIndex');
    const totalImagesSpan = document.getElementById('totalImages');
    const prevBtn = document.querySelector('.modal-prev');
    const nextBtn = document.querySelector('.modal-next');
    
    if (imageGallery.length > 0) {
        currentImageGallery = imageGallery;
        currentImageIndex = imageGallery.findIndex(img => img === imageSrc);
        if (currentImageIndex === -1) currentImageIndex = 0;
        
        modalImage.src = currentImageGallery[currentImageIndex];
        currentIndexSpan.textContent = currentImageIndex + 1;
        totalImagesSpan.textContent = currentImageGallery.length;
        
        prevBtn.disabled = currentImageIndex === 0;
        nextBtn.disabled = currentImageIndex === currentImageGallery.length - 1;
        
        if (currentImageGallery.length <= 1) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
            document.querySelector('.modal-counter').style.display = 'none';
        } else {
            prevBtn.style.display = 'flex';
            nextBtn.style.display = 'flex';
            document.querySelector('.modal-counter').style.display = 'block';
        }
    } else {
        modalImage.src = imageSrc;
        currentIndexSpan.textContent = '1';
        totalImagesSpan.textContent = '1';
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
        document.querySelector('.modal-counter').style.display = 'none';
    }
    
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
    currentImageGallery = [];
    currentImageIndex = 0;
}

function prevImage() {
    if (currentImageIndex > 0) {
        currentImageIndex--;
        updateModalImage();
    }
}

function nextImage() {
    if (currentImageIndex < currentImageGallery.length - 1) {
        currentImageIndex++;
        updateModalImage();
    }
}

function updateModalImage() {
    const modalImage = document.getElementById('modalImage');
    const currentIndexSpan = document.getElementById('currentImageIndex');
    const prevBtn = document.querySelector('.modal-prev');
    const nextBtn = document.querySelector('.modal-next');
    
    modalImage.src = currentImageGallery[currentImageIndex];
    currentIndexSpan.textContent = currentImageIndex + 1;
    
    prevBtn.disabled = currentImageIndex === 0;
    nextBtn.disabled = currentImageIndex === currentImageGallery.length - 1;
}

// Initialize image modal functionality
document.addEventListener('DOMContentLoaded', function() {
    // Handle thumbnail clicks
    document.querySelectorAll('.image-thumbnail').forEach((thumbnail, index) => {
        thumbnail.addEventListener('click', function() {
            // Get all images in this post's gallery
            const postCard = this.closest('.post-card');
            const allThumbnails = postCard.querySelectorAll('.image-thumbnail');
            const imageGallery = Array.from(allThumbnails).map(thumb => thumb.getAttribute('data-full-image') || thumb.src);
            
            openImageModal(this.getAttribute('data-full-image') || this.src, imageGallery);
        });
    });
    
    // Handle keyboard navigation
    document.addEventListener('keydown', function(e) {
        const modal = document.getElementById('imageModal');
        if (modal && modal.style.display === 'flex') {
            if (e.key === 'Escape') {
                closeImageModal();
            } else if (e.key === 'ArrowLeft') {
                prevImage();
            } else if (e.key === 'ArrowRight') {
                nextImage();
            }
        }
    });
    
    // Close modal when clicking outside image
    document.getElementById('imageModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeImageModal();
        }
    });
});

// Security: Enhanced delete confirmation with rate limiting
let lastDeleteAttempt = 0;
const DELETE_COOLDOWN = 2000; // 2 seconds between delete attempts

function confirmDelete(form) {
    const now = Date.now();
    
    // Security: Rate limiting for delete operations
    if (now - lastDeleteAttempt < DELETE_COOLDOWN) {
        alert('Please wait before attempting another delete operation.');
        return false;
    }
    
    const postTitle = form.getAttribute('data-post-title') || 'this post';
    const postId = form.getAttribute('data-post-id');
    
    // Security: Additional validation
    if (!postId || isNaN(postId)) {
        alert('Invalid post ID. Operation cancelled.');
        return false;
    }
    
    const confirmation = confirm(`Are you sure you want to permanently delete "${postTitle}"?\n\nThis action cannot be undone.`);
    
    if (confirmation) {
        lastDeleteAttempt = now;
        
        // Disable the form to prevent double-submission
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        }
        
        // Log the delete attempt (client-side for security audit)
        console.log(`Delete operation initiated for post ID: ${postId} at ${new Date().toISOString()}`);
    }
    
    return confirmation;
}

// Security: Input sanitization for search
function sanitizeSearchInput() {
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            // Remove potentially dangerous characters
            this.value = this.value.replace(/[<>\"']/g, '');
            
            // Limit length
            if (this.value.length > 100) {
                this.value = this.value.substring(0, 100);
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize security measures
    sanitizeSearchInput();
    
    // Security: Validate sort parameter
    const sortDropdown = document.querySelector('select[name="sort"]');
    if (sortDropdown) {
        const allowedValues = ['recent', 'popular', 'comments', 'least_recent', 'least_popular', 'least_comments'];
        
        sortDropdown.addEventListener('change', function() {
            if (!allowedValues.includes(this.value)) {
                this.value = 'recent'; // Default to safe option
            }
        });
    }
    
    // Security: Prevent form injection in search
    const filterForm = document.querySelector('.filter-controls');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            const searchInput = this.querySelector('input[name="search"]');
            if (searchInput && searchInput.value.includes('<') || searchInput.value.includes('>')) {
                e.preventDefault();
                alert('Invalid characters in search query.');
                return false;
            }
        });
    }
    
    // Auto-hide alerts with security consideration
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // Sanitize alert content before showing
        const alertContent = alert.textContent;
        if (alertContent.includes('<script') || alertContent.includes('javascript:')) {
            alert.remove(); // Remove potentially malicious alerts
            return;
        }
        
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
    
    // SVG Error Prevention: Fix any malformed SVG viewBox attributes
    document.addEventListener('DOMContentLoaded', function() {
        const svgElements = document.querySelectorAll('svg[viewBox]');
        svgElements.forEach(svg => {
            const viewBox = svg.getAttribute('viewBox');
            // Check if viewBox contains percentage values (invalid)
            if (viewBox && viewBox.includes('%')) {
                console.warn('Fixed malformed SVG viewBox:', viewBox);
                // Convert "0 0 100% 4" to "0 0 100 4"
                const fixedViewBox = viewBox.replace(/(\d+)%/g, '$1');
                svg.setAttribute('viewBox', fixedViewBox);
            }
        });
    });
});
</script>
@endpush