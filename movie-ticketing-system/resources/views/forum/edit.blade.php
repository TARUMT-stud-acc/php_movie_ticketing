@extends('layouts.app')

@section('title', 'Edit Post')

@push('styles')
<style>
    .edit-post-container {
        max-width: 800px;
        margin: 2rem auto;
        padding: 0 1rem;
    }

    .edit-post-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .edit-post-header h1 {
        color: var(--primary-red);
        margin-bottom: 0.5rem;
    }

    .edit-post-form {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--text-color);
        font-weight: 600;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: var(--border-radius);
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-color);
        font-size: 1rem;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary-red);
        box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
    }

    .form-control::placeholder {
        color: rgba(255, 255, 255, 0.5);
    }

    .form-help {
        display: block;
        margin-top: 0.25rem;
        color: rgba(255, 255, 255, 0.6);
        font-size: 0.9rem;
    }

    .error-message {
        display: block;
        margin-top: 0.25rem;
        color: #ff6b6b;
        font-size: 0.9rem;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        justify-content: center;
        margin-top: 2rem;
    }

    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        font-size: 1rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
    }

    .btn-primary {
        background: var(--primary-red);
        color: var(--text-color);
    }

    .btn-primary:hover {
        background: #ff5252;
        transform: translateY(-2px);
    }

    .btn-secondary {
        background: transparent;
        color: var(--text-color);
        border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .btn-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: var(--primary-red);
    }

    .alert {
        padding: 12px 20px;
        margin: 10px 0;
        border-radius: 4px;
        transition: opacity 0.3s ease;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .current-images {
        margin: 1rem 0;
    }

    .image-gallery {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-top: 0.5rem;
    }

    .image-item {
        position: relative;
        width: 100px;
        height: 100px;
        border-radius: var(--border-radius);
        overflow: hidden;
        border: 2px solid rgba(255, 255, 255, 0.2);
    }

    .image-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .image-item .remove-image {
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

    .image-preview {
        margin-top: 10px;
        padding: 10px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: var(--border-radius);
        text-align: center;
    }

    .image-preview img {
        max-width: 200px;
        border-radius: var(--border-radius);
        margin-top: 10px;
    }
</style>
@endpush

@section('content')
<div class="edit-post-container">
    <div class="edit-post-header">
        <h1>Edit Post</h1>
        <p>Update your forum post</p>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error">
            {{ session('error') }}
        </div>
    @endif

    <div class="edit-post-form">
        <form method="POST" action="{{ route('forum.edit', $post->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            
            <div class="form-group">
                <label for="title">Post Title</label>
                <input type="text" id="title" name="title" class="form-control" 
                       placeholder="Enter post title..." 
                       value="{{ old('title', $post->title) }}" required maxlength="200">
                @error('title')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="content">Post Content</label>
                <textarea id="content" name="content" class="form-control" rows="8" 
                          placeholder="Share your thoughts..." 
                          required maxlength="5000">{{ old('content', $post->content) }}</textarea>
                @error('content')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="hashtags">Hashtags</label>
                <input type="text" id="hashtags" name="hashtags" class="form-control" 
                       placeholder="Enter hashtags separated by spaces (e.g., #movies #action #review)"
                       value="{{ old('hashtags', $post->hashtags->pluck('hashtag')->map(fn($tag) => '#' . $tag)->join(' ')) }}" maxlength="200">
                @error('hashtags')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>

            @if($post->image_path)
                <div class="form-group">
                    <label>Current Images</label>
                    <div class="current-images">
                        <div class="image-gallery">
                            @foreach(explode('|', $post->image_path) as $image)
                                <div class="image-item">
                                    <img src="{{ Storage::url($image) }}" alt="Post image">
                                    <button type="button" class="remove-image" onclick="removeImage('{{ $image }}')">×</button>
                                </div>
                            @endforeach
                        </div>
                        <input type="hidden" id="delete_images" name="delete_images" value="">
                    </div>
                </div>
            @endif

            <div class="form-group">
                <label for="images">Add New Images (Optional)</label>
                <input type="file" id="images" name="images[]" class="form-control" 
                       accept="image/*" multiple onchange="previewImages(this)">
                <small class="form-help">You can upload up to 5 images (max 5MB each)</small>
                @error('images.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror
                <div id="imagePreview" class="image-preview" style="display: none;"></div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Post
                </button>
                <a href="{{ route('forum.history') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to History
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Simple image preview functionality
function previewImages(input) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    preview.style.display = 'none';

    if (input.files && input.files.length > 0) {
        preview.style.display = 'block';
        
        Array.from(input.files).forEach((file, index) => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.alt = 'Preview ' + (index + 1);
                    img.style.margin = '5px';
                    img.style.maxWidth = '150px';
                    img.style.maxHeight = '150px';
                    img.style.objectFit = 'cover';
                    img.style.borderRadius = '4px';
                    preview.appendChild(img);
                };
                reader.readAsDataURL(file);
            }
        });
    }
}

// Remove image functionality
function removeImage(imagePath) {
    const deleteImagesInput = document.getElementById('delete_images');
    let deletedImages = deleteImagesInput.value ? deleteImagesInput.value.split('|') : [];
    
    if (!deletedImages.includes(imagePath)) {
        deletedImages.push(imagePath);
        deleteImagesInput.value = deletedImages.join('|');
    }
    
    // Remove from display
    event.target.parentElement.remove();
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
});
</script>
@endsection
