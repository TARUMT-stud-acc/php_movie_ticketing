@extends('layout')

@section('title', 'Delete Account - CinemaHub')

@section('content')
<div class="delete-page-wrapper">
    <div class="delete-container">
        <div class="delete-header">
            <h2><i class="fas fa-exclamation-triangle me-2"></i>Delete Account</h2>
        </div>
        <div class="delete-content">
            <!-- Warning Section -->
            <div class="warning-section">
                <div class="alert alert-danger">
                    <div class="warning-header">
                        <i class="fas fa-exclamation-triangle warning-icon"></i>
                        <h6>Warning: This action cannot be undone!</h6>
                    </div>
                    <div class="warning-content">
                        <p>Deleting your account will permanently remove:</p>
                        <div class="removal-list">
                            <div class="removal-item">
                                <i class="fas fa-user"></i>
                                <span>Your profile information</span>
                            </div>
                            <div class="removal-item">
                                <i class="fas fa-ticket-alt"></i>
                                <span>All booking history</span>
                            </div>
                            <div class="removal-item">
                                <i class="fas fa-credit-card"></i>
                                <span>Payment records</span>
                            </div>
                            <div class="removal-item">
                                <i class="fas fa-cog"></i>
                                <span>Account preferences</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Information Section -->
            <div class="info-section">
                <h6 class="section-title">
                    <i class="fas fa-user-circle me-2"></i>
                    Account to be deleted:
                </h6>
                <div class="account-details">
                    <div class="detail-row">
                        <div class="detail-label">
                            <i class="fas fa-user"></i>
                            <span>Name:</span>
                        </div>
                        <div class="detail-value">{{ $user->name }}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">
                            <i class="fas fa-envelope"></i>
                            <span>Email:</span>
                        </div>
                        <div class="detail-value">{{ $user->email }}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Member since:</span>
                        </div>
                        <div class="detail-value">{{ $user->created_at->format('F d, Y') }}</div>
                    </div>
                </div>
            </div>

            <!-- Confirmation Section -->
            <div class="confirmation-section">
                <form method="POST" action="{{ route('profile.delete') }}">
                    @csrf
                    
                    <div class="confirmation-input-group">
                        <h6 class="section-title">
                            <i class="fas fa-keyboard me-2"></i>
                            Confirmation Required
                        </h6>
                        <label for="confirm_delete" class="form-label">
                            Type <strong class="highlight-text">DELETE</strong> to confirm account deletion:
                        </label>
                        <div class="input-container">
                            <input type="text" 
                                   class="form-control confirmation-input" 
                                   id="confirm_delete" 
                                   name="confirm_delete" 
                                   required 
                                   placeholder="Type DELETE here"
                                   autocomplete="off">
                            <div class="input-status" id="inputStatus">
                                <i class="fas fa-times-circle"></i>
                            </div>
                        </div>
                        <small class="input-help">This field is case-sensitive</small>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-section">
                        <div class="button-group">
                            <button type="submit" 
                                    class="btn btn-danger delete-btn"
                                    id="deleteBtn"
                                    disabled>
                                <i class="fas fa-trash-alt"></i>
                                <span>Delete My Account</span>
                            </button>
                            <a href="{{ route('profile.index') }}" class="btn btn-secondary cancel-btn">
                                <i class="fas fa-times"></i>
                                <span>Cancel</span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
                
            <!-- Safety Tips Section -->
            <div class="safety-section">
                <h6 class="section-title safety-title">
                    <i class="fas fa-shield-alt me-2"></i>
                    Before you delete your account
                </h6>
                <div class="safety-tips">
                    <div class="tip-item">
                        <i class="fas fa-calendar-check tip-icon"></i>
                        <span>Make sure you don't have any upcoming movie bookings</span>
                    </div>
                    <div class="tip-item">
                        <i class="fas fa-download tip-icon"></i>
                        <span>Download any receipts or tickets you might need</span>
                    </div>
                    <div class="tip-item">
                        <i class="fas fa-pause-circle tip-icon"></i>
                        <span>Consider deactivating instead of deleting if you might return</span>
                    </div>
                    <div class="tip-item">
                        <i class="fas fa-headset tip-icon"></i>
                        <span>Contact support if you have any questions</span>
                    </div>
                </div>
            </div>
        </div>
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
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        padding: 2rem !important;
    }

    .delete-page-wrapper {
        width: 100%;
        max-width: 700px;
    }

    .delete-container {
        background-color: #2a2a2a !important;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        position: relative;
        z-index: 10;
        border: 1px solid #ff4444;
    }

    .delete-header {
        background-color: #ff4444 !important;
        padding: 1.5rem;
        border-radius: 12px 12px 0 0;
        text-align: center;
    }

    .delete-header h2 {
        color: #ffffff !important;
        font-size: 1.5rem;
        font-weight: 700;
        margin: 0;
    }

    .delete-content {
        padding: 0;
    }

    /* Section Spacing */
    .warning-section,
    .info-section,
    .confirmation-section,
    .safety-section {
        margin-bottom: 1.5rem;
        padding: 1.5rem;
    }

    .warning-section {
        border-radius: 12px 12px 0 0;
    }

    /* Section Titles */
    .section-title {
        color: #ffffff !important;
        font-weight: 600;
        font-size: 1rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #404040;
    }

    .safety-title {
        color: #28a745 !important;
        border-bottom-color: #28a745;
    }

    /* Warning Section */
    .alert-danger {
        background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(255, 68, 68, 0.05)) !important;
        border: 1px solid #dc3545 !important;
        border-radius: 12px;
        padding: 0;
        margin: 0;
        overflow: hidden;
    }

    .warning-header {
        background: rgba(220, 53, 69, 0.15);
        padding: 1rem 1.5rem;
        border-bottom: 1px solid rgba(220, 53, 69, 0.3);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .warning-icon {
        color: #ff6b6b !important;
        font-size: 1.2rem;
        animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {
        0%, 100% { opacity: 0.8; }
        50% { opacity: 1; }
    }

    .warning-header h6 {
        color: #ff6b6b !important;
        font-weight: 600;
        margin: 0;
    }

    .warning-content {
        padding: 1.5rem;
    }

    .warning-content p {
        color: #ffffff !important;
        margin-bottom: 1rem;
        font-weight: 500;
    }

    .removal-list {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem;
    }

    .removal-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem;
        background: rgba(255, 68, 68, 0.08);
        border-radius: 8px;
        border: 1px solid rgba(255, 68, 68, 0.15);
        transition: all 0.2s ease;
    }

    .removal-item:hover {
        background: rgba(255, 68, 68, 0.12);
        transform: translateY(-1px);
    }

    .removal-item i {
        color: #ff6b6b !important;
        font-size: 1rem;
        width: 16px;
        text-align: center;
    }

    .removal-item span {
        color: #ffffff !important;
        font-size: 0.9rem;
        font-weight: 500;
    }

    /* Account Info Section */
    .info-section {
        background: linear-gradient(135deg, #333333, #3a3a3a) !important;
        border-radius: 12px;
        border: 1px solid #555555;
    }

    .account-details {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        background: rgba(255, 255, 255, 0.03);
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .detail-label {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: #b0b0b0 !important;
        font-weight: 500;
    }

    .detail-label i {
        color: #ff4444 !important;
        width: 16px;
        text-align: center;
    }

    .detail-value {
        color: #ffffff !important;
        font-weight: 600;
        text-align: right;
    }

    /* Confirmation Section */
    .confirmation-section {
        background: linear-gradient(135deg, #2a2a2a, #333333) !important;
        border-radius: 12px;
        border: 1px solid #404040;
    }

    .confirmation-input-group {
        margin-bottom: 2rem;
    }

    .highlight-text {
        color: #ff4444 !important;
        font-size: 1.1em;
        letter-spacing: 1px;
    }

    .input-container {
        position: relative;
        margin: 1rem 0;
    }

    .confirmation-input {
        padding-right: 3rem !important;
        font-family: 'Courier New', monospace !important;
        letter-spacing: 2px !important;
        text-align: center !important;
        font-weight: bold !important;
    }

    .input-status {
        position: absolute;
        right: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: #dc3545;
        transition: all 0.3s ease;
    }

    .input-status.valid {
        color: #28a745;
    }

    .input-help {
        color: #b0b0b0 !important;
        font-size: 0.8rem;
        font-style: italic;
    }

    .form-label {
        color: #ffffff !important;
        font-weight: 600;
        margin-bottom: 0.5rem;
        display: block;
    }

    .form-control {
        width: 100% !important;
        padding: 0.9rem !important;
        background-color: #1a1a1a !important;
        border: 1px solid #404040 !important;
        border-radius: 8px !important;
        color: #ffffff !important;
        font-size: 0.95rem !important;
        transition: border-color 0.3s ease !important;
        box-sizing: border-box !important;
        margin-bottom: 0.5rem;
    }

    .form-control:focus {
        outline: none !important;
        border-color: #ff4444 !important;
    }

    .text-muted {
        color: #b0b0b0 !important;
        font-size: 0.8rem;
    }

    /* Action Buttons */
    .action-section {
        border-top: 1px solid #404040;
        padding-top: 1.5rem;
        margin-top: 1.5rem;
    }

    .button-group {
        display: flex;
        gap: 1rem;
        justify-content: center;
    }

    .btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 1rem 2rem;
        border-radius: 12px !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        min-width: 160px;
        font-family: 'Poppins', sans-serif !important;
        transition: all 0.3s ease !important;
        text-decoration: none !important;
        font-size: 0.95rem !important;
        border: none !important;
        position: relative;
        overflow: hidden;
    }

    .btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
        transition: left 0.5s ease;
    }

    .btn:hover::before {
        left: 100%;
    }

    .delete-btn {
        background: linear-gradient(135deg, #dc3545, #bb2d3b) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
    }

    .delete-btn:hover:not(:disabled) {
        background: linear-gradient(135deg, #bb2d3b, #a02834) !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
    }

    .delete-btn:disabled {
        background: linear-gradient(135deg, #666666, #555555) !important;
        color: #999999 !important;
        cursor: not-allowed !important;
        transform: none !important;
        box-shadow: none !important;
    }

    .cancel-btn {
        background: transparent !important;
        border: 2px solid #6c757d !important;
        color: #ffffff !important;
    }

    .cancel-btn:hover {
        background: rgba(108, 117, 125, 0.1) !important;
        border-color: #adb5bd !important;
        transform: translateY(-2px);
    }

    /* Safety Section */
    .safety-section {
        background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(40, 167, 69, 0.05)) !important;
        border: 1px solid #28a745 !important;
        border-radius: 12px;
    }

    .safety-tips {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .tip-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: rgba(40, 167, 69, 0.08);
        border-radius: 8px;
        border: 1px solid rgba(40, 167, 69, 0.15);
        transition: all 0.2s ease;
    }

    .tip-item:hover {
        background: rgba(40, 167, 69, 0.12);
        transform: translateX(5px);
    }

    .tip-icon {
        color: #28a745 !important;
        font-size: 1.1rem;
        width: 20px;
        text-align: center;
        flex-shrink: 0;
    }

    .tip-item span {
        color: #ffffff !important;
        font-size: 0.9rem;
        font-weight: 500;
        line-height: 1.4;
    }

    @media (max-width: 768px) {
        .delete-page-wrapper {
            margin: 1rem;
        }
        
        .warning-section,
        .info-section,
        .confirmation-section,
        .safety-section {
            padding: 1rem;
        }
        
        .removal-list {
            grid-template-columns: 1fr;
        }
        
        .detail-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .detail-value {
            text-align: left;
        }
        
        .button-group {
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .btn {
            min-width: auto;
            width: 100%;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const confirmInput = document.getElementById('confirm_delete');
    const deleteBtn = document.getElementById('deleteBtn');
    const form = document.querySelector('form');
    
    const inputStatus = document.getElementById('inputStatus');
    
    // Enhanced input validation with visual feedback
    confirmInput.addEventListener('input', function(e) {
        const value = e.target.value;
        
        if (value === 'DELETE') {
            // Valid input
            deleteBtn.disabled = false;
            deleteBtn.classList.remove('btn-secondary');
            deleteBtn.classList.add('btn-danger');
            confirmInput.style.borderColor = '#28a745';
            confirmInput.style.backgroundColor = 'rgba(40, 167, 69, 0.1)';
            inputStatus.innerHTML = '<i class="fas fa-check-circle"></i>';
            inputStatus.classList.add('valid');
        } else {
            // Invalid input
            deleteBtn.disabled = true;
            deleteBtn.classList.remove('btn-danger');
            deleteBtn.classList.add('btn-secondary');
            
            if (value.length > 0) {
                confirmInput.style.borderColor = '#dc3545';
                confirmInput.style.backgroundColor = 'rgba(220, 53, 69, 0.1)';
            } else {
                confirmInput.style.borderColor = '#404040';
                confirmInput.style.backgroundColor = '#1a1a1a';
            }
            
            inputStatus.innerHTML = '<i class="fas fa-times-circle"></i>';
            inputStatus.classList.remove('valid');
        }
    });
    
    // Final confirmation before submission
    form.addEventListener('submit', function(e) {
        if (confirmInput.value !== 'DELETE') {
            e.preventDefault();
            alert('Please type "DELETE" exactly to confirm account deletion.');
            return;
        }
        
        const confirmed = confirm('Are you absolutely sure you want to delete your account? This cannot be undone!');
        if (!confirmed) {
            e.preventDefault();
        }
    });
});
</script>
@endpush