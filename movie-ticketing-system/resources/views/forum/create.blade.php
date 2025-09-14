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
            
            {{-- Hidden honeypot field to catch bots --}}
            <input type="text" name="honeypot" style="display: none;" autocomplete="off">
            
            {{-- Additional CSRF protection --}}
            <meta name="csrf-token" content="{{ csrf_token() }}">
            
            <div class="form-group">
                <label for="title">Post Title</label>
                <input type="text" id="title" name="title" class="form-control" 
                       placeholder="Enter a compelling title for your post" 
                       value="{{ old('title') }}" 
                       required 
                       maxlength="200"
                       pattern="^[a-zA-Z0-9\s\.,!?\-'&quot;()]+$"
                       title="Only letters, numbers, spaces, and basic punctuation allowed">
                @error('title')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="content">Post Content</label>
                <textarea id="content" name="content" class="form-control form-textarea" 
                          placeholder="Write your post content here..." 
                          required 
                          maxlength="5000"
                          data-security-check="true">{{ old('content') }}</textarea>
                @error('content')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="hashtags">Hashtags (optional)</label>
                <input type="text" id="hashtags" name="hashtags" class="form-control" 
                       placeholder="Enter hashtags separated by commas (e.g., #movies, #action, #review)" 
                       value="{{ old('hashtags') }}"
                       maxlength="200"
                       pattern="^[#a-zA-Z0-9\s,_-]*$"
                       title="Only letters, numbers, spaces, commas, hashes, underscores and hyphens allowed">
                @error('hashtags')
                    <div class="error-message">{{ $message }}</div>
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
    </div>
@endif
@endsection

@push('scripts')
<script>
// Security: Content validation patterns
const suspiciousPatterns = [
    /<script[\s\S]*?>[\s\S]*?<\/script>/gi,
    /<iframe[\s\S]*?>/gi,
    /javascript:/gi,
    /vbscript:/gi,
    /on\w+\s*=/gi,
    /<object[\s\S]*?>/gi,
    /<embed[\s\S]*?>/gi
];

// Security: Validate content before submission
function validateContent(content) {
    for (let pattern of suspiciousPatterns) {
        if (pattern.test(content)) {
            return false;
        }
    }
    return true;
}

// Security: Rate limiting for form submission
let lastSubmission = 0;
const SUBMISSION_COOLDOWN = 3000; // 3 seconds

// Simple image preview functionality with security checks
function previewImages(input) {
    const preview = document.getElementById('file-preview');
    const selectedFiles = document.getElementById('selected-files');
    const maxFiles = 5;
    const maxSize = 5 * 1024 * 1024; // 5MB
    
    console.log('previewImages called with files:', input.files);
    
    preview.innerHTML = '';
    selectedFiles.textContent = '';

    if (input.files && input.files.length > 0) {
        console.log('Files selected:', input.files.length);
        
        // Security: Limit number of files
        if (input.files.length > maxFiles) {
            alert(`Maximum ${maxFiles} images allowed`);
            input.value = '';
            return;
        }
        
        selectedFiles.textContent = `${input.files.length} file(s) selected`;
        
        Array.from(input.files).forEach((file, index) => {
            console.log(`Processing file ${index + 1}:`, {
                name: file.name,
                type: file.type,
                size: file.size
            });
            
            // Security: Validate file size
            if (file.size > maxSize) {
                console.error('File too large:', file.name, file.size);
                alert(`File ${file.name} is too large. Maximum size is 5MB.`);
                input.value = '';
                return;
            }
            
            // Security: Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                console.error('Invalid file type:', file.name, file.type);
                alert(`File ${file.name} is not a valid image type. Detected type: ${file.type}`);
                input.value = '';
                return;
            }
            
            console.log('File validation passed for:', file.name);
            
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

document.addEventListener('DOMContentLoaded', function() {
    // Security: Form submission validation
    const form = document.getElementById('createPostForm');
    const submitBtn = form.querySelector('button[type="submit"]');
    
    form.addEventListener('submit', function(e) {
        console.log('Form submission attempted');
        
        // Debug: Log file upload state
        const fileInput = document.getElementById('images');
        if (fileInput && fileInput.files) {
            console.log('Files to upload:', fileInput.files.length);
            Array.from(fileInput.files).forEach((file, index) => {
                console.log(`File ${index + 1}:`, {
                    name: file.name,
                    type: file.type,
                    size: file.size
                });
            });
        }
        
        const now = Date.now();
        
        // Security: Rate limiting check
        if (now - lastSubmission < SUBMISSION_COOLDOWN) {
            e.preventDefault();
            alert('Please wait before submitting again.');
            return;
        }
        
        // Security: Content validation
        const content = document.getElementById('content').value;
        const title = document.getElementById('title').value;
        
        if (!validateContent(content) || !validateContent(title)) {
            e.preventDefault();
            alert('Content contains prohibited elements.');
            return;
        }
        
        // Security: Check honeypot field
        const honeypot = form.querySelector('input[name="honeypot"]');
        if (honeypot && honeypot.value !== '') {
            e.preventDefault();
            return; // Silent fail for bots
        }
        
        // Update last submission time
        lastSubmission = now;
        
        // Disable submit button to prevent double submission
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
        
        // Re-enable after 5 seconds in case of error
        setTimeout(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Post';
        }, 5000);
    });
    
    // Security: Real-time content validation
    const contentField = document.getElementById('content');
    contentField.addEventListener('input', function() {
        const content = this.value;
        if (!validateContent(content)) {
            this.style.borderColor = '#ff6b6b';
            this.title = 'Content contains prohibited elements';
        } else {
            this.style.borderColor = '';
            this.title = '';
        }
    });
    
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
    
    // SVG Error Prevention: Fix any malformed SVG viewBox attributes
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
</script>
@endpush