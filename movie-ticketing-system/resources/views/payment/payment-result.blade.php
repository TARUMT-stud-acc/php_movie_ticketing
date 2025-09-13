@extends('layout')

@section('title', 'Payment Result - Cinema Booking')
@vite(['resources/css/payment.css'])

@section('content')
<div class="modal-overlay">
    <div class="modal-container">
        @if($data['status'] === 'success')
            <!-- Success Modal -->
            <div class="success">
                <div class="modal-icon success-icon"></div>
                <div class="modal-title">Payment Successful!</div>
                <div class="modal-message">
                    <div class="booking-details">
                        <div class="booking-row">
                            <span><strong>Booking ID:</strong></span>
                            <span>BK{{ str_pad($data['bookingId'], 6, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <div class="booking-row">
                            <span><strong>Payment Method:</strong></span>
                            <span>{{ $data['paymentMethod'] }}</span>
                        </div>
                        <div class="booking-row">
                            <span><strong>Amount Paid:</strong></span>
                            <span>RM {{ number_format($data['amount'], 2) }}</span>
                        </div>
                    </div>
                    <p>Your booking has been confirmed. You will receive a confirmation email shortly.</p>
                    <p><em>Please save your booking ID for future reference.</em></p>
                </div>
                <a href="{{ route('booking.index') }}" class="modal-button">Continue</a>
            </div>

        @elseif($data['status'] === 'failed')
            <!-- Failed Modal -->
            <div class="error">
                <div class="modal-icon error-icon"></div>
                <div class="modal-title">Payment Failed</div>
                <div class="modal-message">
                    <p>Unfortunately, your payment could not be processed.</p>
                    <div class="booking-details">
                        <div class="booking-row">
                            <span><strong>Booking ID:</strong></span>
                            <span>BK{{ str_pad($data['bookingId'], 6, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <div class="booking-row">
                            <span><strong>Payment Method:</strong></span>
                            <span>{{ $data['paymentMethod'] }}</span>
                        </div>
                    </div>
                    <p>Please try again with a different payment method or contact customer support if the problem persists.</p>
                </div>
                <a href="{{ route('booking.index') }}" class="modal-button">Try Again</a>
            </div>

        @elseif($data['status'] === 'canceled')
            <!-- Canceled Modal -->
            <div class="warning">
                <div class="modal-icon warning-icon"></div>
                <div class="modal-title">Payment Canceled</div>
                <div class="modal-message">
                    <p>Your payment has been canceled.</p>
                    <p>Please feel free to start a new booking.</p>
                </div>
                <a href="{{ route('booking.index') }}" class="modal-button">Start Over</a>
            </div>

        @else
            <!-- Timeout Modal -->
            <div class="warning">
                <div class="modal-icon warning-icon"></div>
                <div class="modal-title">Payment Timeout</div>
                <div class="modal-message">
                    <p>Your payment session has expired due to inactivity.</p>
                    <p>For security reasons, payment sessions are limited to 10 minutes. Please start a new booking to continue.</p>
                </div>
                <a href="{{ route('booking.index') }}" class="modal-button">Start Over</a>
            </div>
        @endif
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-focus on the modal button for better accessibility
    const modalButton = document.querySelector('.modal-button');
    if (modalButton) {
        modalButton.focus();
    }

    // Handle escape key to close modal (redirect to booking index)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.location.href = '{{ route("booking.index") }}';
        }
    });

    // Prevent accidental back navigation for successful payments
    @if($data['status'] === 'success')
    if (window.history && window.history.pushState) {
        window.history.pushState(null, null, window.location.href);
        window.addEventListener('popstate', function() {
            window.history.pushState(null, null, window.location.href);
            if (confirm('Are you sure you want to leave this page? Your payment has been completed successfully.')) {
                window.location.href = '{{ route("booking.index") }}';
            }
        });
    }
    @endif
});
</script>
@endsection



