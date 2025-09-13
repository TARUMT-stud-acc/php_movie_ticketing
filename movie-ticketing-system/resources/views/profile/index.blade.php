@extends('layout')

@section('title', 'Customer Profile - CinemaHub')

@section('content')
<div class="profile-container">
    <h2>Profile</h2>

    <!-- Success Messages -->
    @if(session('success'))
        <div class="success-message">
            {{ session('success') }}
        </div>
    @endif

    <!-- Error Messages -->
    @if(session('error'))
        <div class="error-message">
            {{ session('error') }}
        </div>
    @endif

    <!-- Username -->
    <div class="form-group">
        <label>Username <span style="color: var(--primary-red);">*</span></label>
        <input type="text" class="input-field" value="{{ $user->name }}" readonly>
    </div>

    <!-- Phone Number -->
    <div class="form-group">
        <label>Phone Number</label>
        <input type="text" class="input-field" value="{{ $user->phone ?? 'Add your phone number' }}" readonly>
    </div>

    <!-- Email -->
    <div class="form-group">
        <label>Email Address <span style="color: var(--primary-red);">*</span></label>
        <input type="email" class="input-field" value="{{ $user->email }}" readonly>
    </div>

    <!-- Buttons Row -->
    <div class="button-group">
        <a href="{{ route('profile.edit') }}" class="btn">Edit Profile</a>
        <a href="{{ route('booking.history') }}" class="btn">Booking History</a>
        <a href="#" class="btn" onclick="deleteAccount(); return false;">Delete Account</a>
    </div>

    <!-- Logout -->
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn-large">LOGOUT</button>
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

    .input-field[readonly] {
        background-color: #1a1a1a !important;
        cursor: default;
        border-color: #404040 !important;
    }

    .button-group {
        display: flex;
        justify-content: space-between;
        gap: 0.5rem;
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

    .btn-large {
        display: block !important;
        width: 100% !important;
        margin-top: 2rem !important;
        padding: 1rem !important;
        font-size: 1rem !important;
        background-color: #ff4444 !important;
        border: none !important;
        border-radius: 8px !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        font-family: 'Poppins', sans-serif !important;
        transition: all 0.3s ease !important;
        text-transform: uppercase !important;
        letter-spacing: 1px !important;
    }

    .btn-large:hover {
        background-color: #cc3333 !important;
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
function deleteAccount() {
    // Simple confirmation dialog like in your image
    if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
        // Make AJAX request to delete account
        fetch('{{ route("profile.delete") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                confirm_delete: 'DELETE'
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert('Account deleted successfully.');
                // Clear session by making a logout request before redirecting
                fetch('{{ route("logout") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    }
                }).finally(() => {
                    window.location.href = '{{ route("login") }}';
                });
            } else {
                alert('Error: ' + (data.message || 'Failed to delete account.'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the account.');
        });
    }
}
</script>
@endpush