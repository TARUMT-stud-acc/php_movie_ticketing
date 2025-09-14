@extends('layout')

@section('title', 'Create Post')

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

    .file-upload-container {
        position: relative;
    }

    .file-upload-btn {
        padding: 0.75rem 1rem;
        background: var(--primary-mint);
        color: #000;
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: var(--border-radius);
        cursor: pointer;
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-block;
    }

    .file-upload-btn:hover {
        background: #3bb5ad;
        transform: translateY(-2px);
    }

    .file-upload-input {
        position: absolute;
        left: -9999px;
        opacity: 0;
    }

    .selected-files {
        margin-top: 0.5rem;
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.8);
    }

    .file-preview {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .file-preview-item {
        position: relative;
        width: 100px;
        height: 100px;
        border-radius: var(--border-radius);
        overflow: hidden;
        border: 2px solid rgba(255, 255, 255, 0.2);
    }

    .file-preview-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .file-preview-item .remove-file {
        position: absolute;
        top: 0.25rem;
        right: 0.25rem;
        background: rgba(255, 0, 0, 0.8);
        color: white;
        border: none;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        cursor: pointer;
        font-size: 0.8rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .hashtag-suggestions {
        position: absolute;
        width: 100%;
        background: #2c3e50;
        border: 1px solid #34495e;
        border-radius: var(--border-radius);
        z-index: 1000;
        max-height: 200px;
        overflow-y: auto;
        margin-top: 0.25rem;
        display: none;
    }

    .suggestion-item {
        padding: 0.75rem;
        cursor: pointer;
        color: #ecf0f1;
        transition: background-color 0.2s;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .suggestion-item:hover {
        background: #34495e;
    }

    .suggestion-item:last-child {
        border-bottom: none;
    }

    .loading {
        text-align: center;
        padding: 2rem;
        color: rgba(255, 255, 255, 0.6);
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

    @media (max-width: 768px) {
        .create-discussion-container {
            margin: 1rem;
            padding: 1.5rem;
        }

        .button-container {
            flex-direction: column;
        }

        .file-preview {
            justify-content: center;
        }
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
        
        <!-- Success/Error Messages -->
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

        <form method="POST" action="{{ route('forum.store') }}" enctype="multipart/form-data">
        @csrf
        
        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" class="form-control" 
                   placeholder="Enter post title..." 
                   value="{{ old('title') }}" required maxlength="200">
            @error('title')
                <div class="error-message" style="display: block; margin-top: 0.5rem;">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label for="content">Content</label>
            <textarea id="content" name="content" class="form-control form-textarea" 
                      placeholder="Share your thoughts..." 
                      required maxlength="5000">{{ old('content') }}</textarea>
            @error('content')
                <div class="error-message" style="display: block; margin-top: 0.5rem;">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label for="hashtags">Hashtags</label>
            <input type="text" id="hashtags" name="hashtags" class="form-control" 
                   placeholder="Enter hashtags separated by spaces (e.g., #movies #action #review)" 
                   value="{{ old('hashtags') }}" maxlength="200">
            @error('hashtags')
                <div class="error-message" style="display: block; margin-top: 0.5rem;">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label>Attach Images (Optional)</label>
            <div class="file-upload-container">
                <input type="file" id="images" name="images[]" class="form-control" 
                       accept="image/*" multiple onchange="previewImages(this)">
                <div class="selected-files" id="selected-files"></div>
            </div>
            <div class="file-preview" id="file-preview"></div>
            @error('images.*')
                <div class="error-message" style="display: block; margin-top: 0.5rem;">
                    {{ $message }}
                </div>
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

    <div id="success-message" class="success-message" style="display: none;">
        <h3>Post Created Successfully!</h3>
        <p>Your post is now live in the forum.</p>
    </div>

    <div id="error-message" class="error-message" style="display: none;">
        <h3>Error Creating Post</h3>
        <p id="error-text"></p>
    </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
// Simple image preview functionality
function previewImages(input) {
    const preview = document.getElementById('file-preview');
    const selectedFiles = document.getElementById('selected-files');
    preview.innerHTML = '';
    selectedFiles.textContent = '';

    if (input.files && input.files.length > 0) {
        selectedFiles.textContent = `${input.files.length} file(s) selected`;
        
        Array.from(input.files).forEach((file, index) => {
            if (file.type.startsWith('image/')) {
                const previewItem = document.createElement('div');
                previewItem.className = 'file-preview-item';
                
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                
                previewItem.appendChild(img);
                preview.appendChild(previewItem);
            }
        });
    }
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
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
