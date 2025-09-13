@extends('layout')

@section('title', 'Edit Profile - CinemaHub')

@section('content')
<div class="profile-container">
    <h2>Profile</h2>

    <!-- Edit instructions -->
    <div class="info-note">
        You can update your personal information below. Make your changes and click "Save Changes".
    </div>

    <!-- Error Messages -->
    @if(session('error'))
        <div class="error-message">
            {{ session('error') }}
        </div>
    @endif

    <!-- Success Messages -->
    @if(session('success'))
        <div class="success-message">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        
        <!-- Username -->
        <div class="form-group">
            <label for="name">Username <span style="color: var(--primary-red);">*</span></label>
            <input type="text" 
                   class="input-field" 
                   id="name" 
                   name="name" 
                   value="{{ old('name', $user->name) }}" 
                   required 
                   placeholder="Enter your full name">
        </div>

        <!-- Phone Number -->
        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="text" 
                   class="input-field" 
                   id="phone" 
                   name="phone" 
                   value="{{ old('phone', $user->phone) }}" 
                   placeholder="Add your phone number"
                   maxlength="11">
            <!-- Phone rules -->
            <div class="phone-help-text">
                <strong>Phone Number Rules:</strong><br/>
                • Numbers only (no spaces or symbols)<br/>
                • Must start with 0<br/>
                • 011xxxxxxxx: 11 digits<br/>
                • 01xxxxxxx: 10 digits<br/>
                • 03xxxxxxx: 10 digits
            </div>
        </div>

        <!-- Email -->
        <div class="form-group">
            <label for="email">Email Address <span style="color: var(--primary-red);">*</span></label>
            <input type="email" 
                   class="input-field" 
                   id="email" 
                   name="email" 
                   value="{{ old('email', $user->email) }}" 
                   required 
                   placeholder="Enter your email address">
        </div>

        <!-- Buttons Row -->
        <div class="button-group">
            <button type="submit" class="btn">Save Changes</button>
            <a href="{{ route('profile.index') }}" class="btn">Cancel</a>
        </div>
    </form>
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
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        padding: 2rem !important;
    }

    .profile-container {
        width: 100%;
        max-width: 600px;
        background-color: #2a2a2a !important;
        border-radius: 12px;
        padding: 2.5rem;
        border: 1px solid #404040;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        position: relative;
        z-index: 10;
    }

    h2 {
        text-align: center;
        margin-bottom: 2rem;
        color: #ffffff !important;
        font-size: 2rem;
        font-weight: 700;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #ffffff !important;
        font-size: 0.9rem;
    }
    
    label span {
        color: #ff4444 !important;
    }

    .input-field {
        width: 100% !important;
        padding: 0.9rem !important;
        border: 1px solid #404040 !important;
        border-radius: 8px !important;
        background-color: #1a1a1a !important;
        color: #ffffff !important;
        font-size: 0.95rem !important;
        transition: border-color 0.3s ease !important;
        box-sizing: border-box !important;
    }

    .input-field:focus {
        border-color: #ff4444 !important;
        outline: none !important;
    }

    .input-field::placeholder {
        color: #666666 !important;
        font-style: italic;
    }

    .button-group {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap; 
        margin-top: 2rem;
    }

    .btn {
        flex: 1;
        padding: 0.75rem 1rem;
        background-color: transparent !important;
        border: 2px solid #ff4444 !important;
        border-radius: 8px !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        min-width: 120px;
        font-family: 'Poppins', sans-serif !important;
        transition: all 0.3s ease !important;
        text-decoration: none !important;
        text-align: center !important;
        display: inline-block !important;
        font-size: 0.9rem !important;
    }

    .btn:hover {
        background-color: #ff4444 !important;
        color: #ffffff !important;
        text-decoration: none !important;
    }

    .info-note {
        background-color: rgba(255, 68, 68, 0.1) !important;
        border: 1px solid #ff4444 !important;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
        color: #ffffff !important;
    }

    .phone-help-text {
        font-size: 0.8rem; 
        color: #b0b0b0 !important; 
        margin-top: 0.5rem;
    }
    
    .phone-help-text strong {
        color: #ffffff !important;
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
        .profile-container {
            width: 90%;
            margin: 20px auto;
            padding: 30px 20px;
        }
        
        h2 {
            font-size: 28px;
        }
        
        .button-group {
            flex-direction: column;
        }
        
        .btn {
            margin: 5px 0;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Name validation (letters, numbers and spaces only)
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
    
    // Email availability check
    let emailTimeout;
    document.getElementById('email').addEventListener('input', function(e) {
        clearTimeout(emailTimeout);
        const email = e.target.value;
        
        emailTimeout = setTimeout(function() {
            if (email && email !== '{{ $user->email }}') {
                checkEmailAvailability(email);
            }
        }, 500);
    });
    
    function checkEmailAvailability(email) {
        fetch('{{ route("profile.check.email") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ email: email })
        })
        .then(response => response.json())
        .then(data => {
            const emailInput = document.getElementById('email');
            if (!data.available) {
                emailInput.setCustomValidity('Email is already taken by another account');
            } else {
                emailInput.setCustomValidity('');
            }
        })
        .catch(error => console.log('Error checking email:', error));
    }
});
</script>
@endpush