@extends('layout')

@section('title', 'Cinema Registration - CinemaHub')

@section('content')
<div class="register-page-wrapper">
    <div class="register-title">CREATE ACCOUNT</div>

    <div class="register-container">
        <div class="cinema-logo">
            <div class="icon">🎟️</div>
            <h1>JOIN CINEMAHUB</h1>
            <p>Your ultimate movie journey starts here!</p>
        </div>

        <!-- Error Messages -->
        @if(session('error'))
            <div class="error-message">
                {{ session('error') }}
            </div>
        @endif

        <!-- Validation Errors -->
        @if($errors->any())
            <div class="error-message">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Success Messages -->
        @if(session('success'))
            <div class="success-message">
                {{ session('success') }}
            </div>
        @endif
    
    <form method="POST" action="{{ route('register.post') }}">
        @csrf
        
        <div class="form-group">
            <label for="name">
                Full Name <span style="color: var(--primary-red);">*</span>
            </label>
            <input type="text" 
                   class="form-control" 
                   id="name" 
                   name="name" 
                   value="{{ old('name') }}" 
                   required 
                   placeholder="Enter your full name">
            <div class="password-requirements">Only letters, numbers, and spaces allowed</div>
        </div>

        <div class="form-group">
            <label for="email">
                Email Address <span style="color: var(--primary-red);">*</span>
            </label>
            <input type="email" 
                   class="form-control" 
                   id="email" 
                   name="email" 
                   value="{{ old('email') }}" 
                   required 
                   placeholder="Enter your email address">
        </div>

        <div class="form-group">
            <label for="phone">
                Phone Number
            </label>
            <input type="text" 
                   class="form-control" 
                   id="phone" 
                   name="phone" 
                   value="{{ old('phone') }}" 
                   placeholder="e.g., 0123456789">
            <div class="password-requirements">Malaysian format: 10-11 digits starting with 0</div>
        </div>

        <div class="form-group">
            <label for="password">
                Password <span style="color: var(--primary-red);">*</span>
            </label>
            <input type="password" 
                   class="form-control" 
                   id="password" 
                   name="password" 
                   required 
                   placeholder="Enter your password">
            <div class="password-requirements">At least 6 characters long</div>
        </div>

        <div class="form-group">
            <label for="password_confirmation">
                Confirm Password <span style="color: var(--primary-red);">*</span>
            </label>
            <input type="password" 
                   class="form-control" 
                   id="password_confirmation" 
                   name="password_confirmation" 
                   required 
                   placeholder="Confirm your password">
        </div>

        <div class="security-questions-section">
            <h4>Security Question for Account Recovery</h4>
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="security_question">Security Question <span style="color: var(--primary-red);">*</span></label>
                <select class="form-control" id="security_question" name="security_question">
                    <option value="">Select a security question</option>
                    <option value="pet">What was the name of your first pet?</option>
                    <option value="town">What is the name of the town where you were born?</option>
                    <option value="school">What is the name of your favourite game?</option>
                    <option value="movie">What was your favorite childhood movie?</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label for="security_answer">Security Answer <span style="color: var(--primary-red);">*</span></label>
                <input type="text" 
                       class="form-control" 
                       id="security_answer" 
                       name="security_answer" 
                       value="{{ old('security_answer') }}" 
                       placeholder="Enter your answer">
            </div>
        </div>

        <button type="submit" class="btn-register">
            Submit
        </button>

        <div style="text-align: center;">
            <p style="margin-bottom: 0; color: var(--text-muted);">
                Already have an account? 
                <a href="{{ route('login') }}" style="color: var(--primary-red); text-decoration: none; font-weight: 600;">
                    Log in
                </a>
            </p>
        </div>
    </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    body {
        background-color: #000000 !important;
        margin: 0;
        padding: 0;
    }
    
    .main-content {
        background-color: #000000 !important;
        min-height: calc(100vh - 120px) !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .register-page-wrapper {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 120px);
        padding: 2rem;
        background-color: #000000 !important;
        width: 100%;
    }

    .register-title {
        color: #ffffff;
        font-size: 2.5rem;
        font-weight: 700;
        text-align: center;
        margin-bottom: 2rem;
        letter-spacing: 2px;
    }

    .register-container {
        background-color: #2a2a2a !important;
        border-radius: 12px;
        padding: 2.5rem;
        width: 100%;
        max-width: 600px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        position: relative;
        z-index: 10;
        border: 1px solid #404040;
    }

    .cinema-logo {
        text-align: center;
        margin-bottom: 2rem;
    }

    .icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        display: block;
    }

    .cinema-logo h1 {
        color: #ffffff;
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        letter-spacing: 1px;
    }

    .cinema-logo p {
        color: #b0b0b0;
        font-size: 0.95rem;
        margin-bottom: 0;
    }

    .form-group {
        margin-bottom: 1.5rem;
        position: relative;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #ffffff !important;
        font-weight: 600;
        font-size: 0.9rem;
    }
    
    .form-group label span {
        color: #ff4444 !important;
    }

    .form-control, select {
        width: 100% !important;
        padding: 0.9rem !important;
        background-color: #1a1a1a !important;
        border: 1px solid #404040 !important;
        border-radius: 8px !important;
        color: #ffffff !important;
        font-size: 0.95rem !important;
        transition: border-color 0.3s ease !important;
        box-sizing: border-box !important;
    }

    .form-control:focus, select:focus {
        outline: none !important;
        border-color: #ff4444 !important;
    }

    .security-questions-section {
        background-color: #333333 !important;
        padding: 1.5rem;
        border-radius: 8px;
        border: 1px solid #555555;
        margin-top: 1.5rem;
    }

    .security-questions-section h4 {
        color: #ffffff !important;
        font-size: 1rem;
        margin-bottom: 1rem;
        font-weight: 600;
    }

    .password-requirements {
        font-size: 0.8rem;
        color: #b0b0b0 !important;
        margin-top: 0.3rem;
        padding-left: 0.3rem;
    }

    .btn-register {
        width: 100% !important;
        padding: 1rem !important;
        background-color: #ff4444 !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 8px !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        transition: all 0.3s ease !important;
        margin-top: 1.5rem !important;
        margin-bottom: 1rem !important;
        text-transform: uppercase !important;
        letter-spacing: 1px !important;
        font-family: 'Poppins', sans-serif !important;
    }

    .btn-register:hover {
        background-color: #cc3333 !important;
    }
    
    /* Link styling */
    a {
        color: #ff4444 !important;
        text-decoration: none !important;
    }
    
    a:hover {
        text-decoration: underline !important;
    }
    
    /* Text color overrides */
    p {
        color: #b0b0b0 !important;
    }

    .error-message {
        background-color: rgba(255, 68, 68, 0.2) !important;
        border: 1px solid #ff4444 !important;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
        color: #ff6666 !important;
        font-weight: 500;
        text-align: center;
    }

    .success-message {
        background-color: rgba(34, 197, 94, 0.2) !important;
        border: 1px solid #22c55e !important;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
        color: #4ade80 !important;
        font-weight: 500;
        text-align: center;
    }

    @media (max-width: 768px) {
        .register-container {
            width: 90vw;
            padding: 30px;
        }
        
        .register-title {
            font-size: 28px;
            padding-top: 20px;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Focus on name field
    document.getElementById('name').focus();
    
    // Password confirmation validation
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('password_confirmation');
    
    function validatePasswords() {
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Passwords do not match');
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    password.addEventListener('change', validatePasswords);
    confirmPassword.addEventListener('keyup', validatePasswords);
    
    // Name validation (letters, numbers, and spaces only)
    document.getElementById('name').addEventListener('input', function(e) {
        const value = e.target.value;
        const regex = /^[a-zA-Z0-9\s]*$/;
        if (!regex.test(value)) {
            e.target.setCustomValidity('Name must only contain letters, numbers, and spaces');
        } else {
            e.target.setCustomValidity('');
        }
    });
    
    // Phone validation
    document.getElementById('phone').addEventListener('input', function(e) {
        const value = e.target.value;
        if (value && !/^\d+$/.test(value)) {
            e.target.setCustomValidity('Phone number must contain only digits');
        } else if (value && !value.startsWith('0')) {
            e.target.setCustomValidity('Phone number must start with 0');
        } else if (value && (value.length < 10 || value.length > 11)) {
            e.target.setCustomValidity('Phone number must be 10-11 digits long');
        } else {
            e.target.setCustomValidity('');
        }
    });
});
</script>
@endpush