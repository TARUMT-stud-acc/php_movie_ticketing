@extends('layout')

@section('title', 'Create New Post')

@push('styles')
<style>
    .create-discussion-container {
        max-width: 700px;
        margin: 2rem auto;
        background: rgba(255, 255, 255, 0.08);
        border-radius: var(--border-radius);
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: var(--shadow);
        backdrop-filter: blur(10px);
        padding: 2rem;
    }

    .form-title {
        color: var(--text-color);
        font-size: 2rem;
        font-weight: 700;
        text-align: center;
        margin-bottom: 2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        color: var(--text-color);
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        display: block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: var(--border-radius);
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-color);
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary-red);
        box-shadow: 0 0 10px rgba(255, 107, 107, 0.3);
    }

    .form-control::placeholder {
        color: rgba(255, 255, 255, 0.6);
    }

    .form-textarea {
        min-height: 120px;
        resize: vertical;
    }

    .button-container {
        display: flex;
        justify-content: center;
        gap: 1rem;
        margin-top: 2rem;
    }

    .success-message {
        text-align: center;
        color: #4ecdc4;
        background: rgba(78, 205, 196, 0.1);
        padding: 1rem;
        border-radius: var(--border-radius);
        border: 1px solid rgba(78, 205, 196, 0.3);
        margin-bottom: 1rem;
    }

    .error-message {
        text-align: center;
        color: #ff6b6b;
        background: rgba(255, 107, 107, 0.1);
        padding: 1rem;
        border-radius: var(--border-radius);
        border: 1px solid rgba(255, 107, 107, 0.3);
        margin-bottom: 1rem;
    }
</style>
@endpush

@section('content')
@if(!session('user_id'))
    <div class="create-discussion-container">
        <div class="form-title">Access Denied</div>
        <div class="error-message">
            <h3>Please log in to create a post</h3>
            <p>You need to be logged in to create new discussions.</p>
            <a href="/login" class="btn btn-primary">Go to Login</a>
        </div>
    </div>
@else
    <div class="create-discussion-container">
        <h2 class="form-title">Create a New Post</h2>
        
        @if(session('success'))
            <div class="success-message" style="display: block;">
                <h3>{{ session('success') }}</h3>
            </div>
        @endif

        @if(session('error'))
            <div class="error-message" style="display: block;">
                <h3>{{ session('error') }}</h3>
            </div>
        @endif

        <form id="createPostForm" action="{{ route('forum.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <div class="form-group">
                <label for="title">Post Title</label>
                <input type="text" id="title" name="title" class="form-control" 
                       placeholder="Enter a compelling title for your post" 
                       value="{{ old('title') }}" required>
                @error('title')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="content">Post Content</label>
                <textarea id="content" name="content" class="form-control form-textarea" 
                          placeholder="Write your post content here..." required>{{ old('content') }}</textarea>
                @error('content')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="hashtags">Hashtags (optional)</label>
                <input type="text" id="hashtags" name="hashtags" class="form-control" 
                       placeholder="Enter hashtags separated by commas (e.g., #movies, #action, #review)" 
                       value="{{ old('hashtags') }}">
                @error('hashtags')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="button-container">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Post
                </button>
                <a href="{{ route('forum.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Forum
                </a>
            </div>
        </form>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.success-message, .error-message');
    alerts.forEach(alert => {
        if (alert.style.display !== 'none') {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        }
    });
});
</script>
@endpush