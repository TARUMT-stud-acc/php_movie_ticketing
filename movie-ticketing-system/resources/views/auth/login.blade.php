@extends('layout')

@section('title', 'Cinema Login - CinemaHub')

@section('content')
<div class="login-page-wrapper">
    <div class="login-title">LOG IN</div>
    
    <div class="login-container">
        <div class="cinema-logo">
            <div class="popcorn-icon">🍿</div>
            <h1>WELCOME TO CINEMAHUB</h1>
            <p>Ready for movie night? Log in to grab your seats!</p>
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

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            
            <!-- User Type Selection -->
            <div class="user-type-selection">
                <label class="user-type-option customer-option active" data-type="customer">
                    <input type="radio" name="user_type" value="customer" checked>
                    <span>Customer</span>
                </label>
                <label class="user-type-option admin-option" data-type="admin">
                    <input type="radio" name="user_type" value="admin">
                    <span>Admin</span>
                </label>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       value="{{ old('email') }}" 
                       required 
                       placeholder="Enter your email address">
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       required 
                       placeholder="Enter your password">
            </div>

            <!-- Login Button -->
            <button type="submit" class="login-btn">LOG IN</button>

            <!-- Register Link -->
            <div class="form-footer">
                <p class="register-text">
                    Don't have an account? <a href="{{ route('register') }}" class="register-link">Register</a>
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

    .login-page-wrapper {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 120px);
        padding: 2rem;
        background-color: #000000 !important;
        width: 100%;
    }

    .login-title {
        color: #ffffff;
        font-size: 2.5rem;
        font-weight: 700;
        text-align: center;
        margin-bottom: 2rem;
        letter-spacing: 2px;
    }

    .login-container {
        background-color: #2a2a2a !important;
        border-radius: 12px;
        padding: 2.5rem;
        width: 100%;
        max-width: 480px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        position: relative;
        z-index: 10;
        border: 1px solid #404040;
    }

    .cinema-logo {
        text-align: center;
        margin-bottom: 2rem;
    }

    .popcorn-icon {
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

    .user-type-selection {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
    }

    .user-type-option {
        flex: 1;
        text-align: center;
        padding: 0.8rem;
        background-color: #1a1a1a !important;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        color: #b0b0b0 !important;
        font-weight: 500;
        position: relative;
        overflow: hidden;
        border: 1px solid #404040;
    }

    .user-type-option input[type="radio"] {
        display: none;
    }

    .user-type-option.active,
    .user-type-option:hover {
        background-color: #ff4444 !important;
        color: #ffffff !important;
        border-color: #ff4444 !important;
    }

    .admin-option:hover,
    .admin-option.active {
        background-color: #ff4444 !important;
        color: #ffffff !important;
        border-color: #ff4444 !important;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .required {
        color: #ff4444;
    }

    .form-group input,
    input[type="email"],
    input[type="password"],
    input[type="text"] {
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

    .form-group input:focus,
    input[type="email"]:focus,
    input[type="password"]:focus,
    input[type="text"]:focus {
        outline: none !important;
        border-color: #ff4444 !important;
        background-color: #1a1a1a !important;
        color: #ffffff !important;
    }

    .form-group input::placeholder,
    input[type="email"]::placeholder,
    input[type="password"]::placeholder,
    input[type="text"]::placeholder {
        color: #666666 !important;
    }

    .login-btn {
        width: 100% !important;
        padding: 1rem !important;
        background-color: #ff4444 !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 8px !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        transition: background-color 0.3s ease !important;
        margin-bottom: 1.5rem !important;
        text-transform: uppercase !important;
        letter-spacing: 1px !important;
    }

    .login-btn:hover {
        background-color: #cc3333;
    }

    .form-footer {
        text-align: center;
    }


    .register-text {
        color: #b0b0b0;
        font-size: 0.9rem;
        margin: 0;
    }

    .register-link {
        color: #ff4444;
        text-decoration: none;
        font-weight: 600;
    }

    .register-link:hover {
        text-decoration: underline;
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
    
    /* Additional input overrides for browser defaults */
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus,
    input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 30px #1a1a1a inset !important;
        -webkit-text-fill-color: #ffffff !important;
        background-color: #1a1a1a !important;
        border: 1px solid #404040 !important;
    }
    
    /* Force dark styling on all form elements */
    form input {
        background: #1a1a1a !important;
        color: #ffffff !important;
        border: 1px solid #404040 !important;
    }

    @media (max-width: 768px) {
        .login-container {
            padding: 2rem;
            margin: 1rem;
        }
        
        .cinema-logo h1 {
            font-size: 1.5rem;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // User type selection functionality
    const userTypeOptions = document.querySelectorAll('.user-type-option');
    const radioButtons = document.querySelectorAll('input[name="user_type"]');
    
    userTypeOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Remove active class from all options
            userTypeOptions.forEach(opt => opt.classList.remove('active'));
            
            // Add active class to clicked option
            this.classList.add('active');
            
            // Check the corresponding radio button
            const radioButton = this.querySelector('input[type="radio"]');
            if (radioButton) {
                radioButton.checked = true;
            }
        });
    });
    
    // Focus on email field
    document.getElementById('email').focus();
    
    // Simple form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        
        if (!email || !password) {
            e.preventDefault();
            alert('Please fill in all fields.');
        }
    });
});
</script>
@endpush