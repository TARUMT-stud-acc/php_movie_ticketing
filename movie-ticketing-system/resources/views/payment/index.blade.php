@extends('layout')

@section('title', 'Payment - Cinema Booking')
@vite(['resources/css/payment.css'])

@section('content')
<div class="container">
    <div class="header">
        <h1>Complete Your Payment</h1>
        <div class="countdown">
            Time Remaining: <span id="countdown-timer">00:00</span>
        </div>
    </div>

    <div class="content">
        <div class="booking-details">
            <div class="section-title">Booking Summary</div>

            <div class="detail-row">
                <span><strong>Booking ID:</strong></span>
                <span>BK{{ str_pad($bookingData['booking']->bookingID, 6, '0', STR_PAD_LEFT) }}</span>
            </div>

            <div class="detail-row">
                <span><strong>Movie:</strong></span>
                <span>{{ $bookingData['booking']->movieTitle }}</span>
            </div>

            <div class="detail-row">
                <span><strong>Cinema:</strong></span>
                <span>{{ $bookingData['booking']->cinemaName }} - {{ $bookingData['booking']->hallName }}</span>
            </div>

            <div class="detail-row">
                <span><strong>Date:</strong></span>
                <span>{{ \Carbon\Carbon::parse($bookingData['booking']->showtimeDate)->format('l, d F Y') }}</span>
            </div>

            <div class="detail-row">
                <span><strong>Time:</strong></span>
                <span>{{ \Carbon\Carbon::parse($bookingData['booking']->showtimeTime)->format('g:i A') }}</span>
            </div>

            <div class="detail-row">
                <span><strong>Seats:</strong></span>
                <span>{{ $bookingData['selectedSeats']->map(fn($s) => $s->seatRow . $s->seatNumber)->implode(', ') }}</span>
            </div>

            <div class="cancel-booking-section">
                <form method="POST" action="{{ route('payment.cancel') }}">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $bookingData['booking']->bookingID }}">
                    <button type="submit" class="btn btn-cancel" onclick="return confirm('Are you sure you want to cancel this booking?')">
                        Cancel Booking
                    </button>
                </form>
            </div>

            <div style="margin-top: 20px;">
                <div class="section-title">Pricing Breakdown</div>

                @if($bookingData['adultCount'] > 0)
                <div class="ticket-row">
                    <div class="ticket-info">
                        <div class="ticket-type">Adult Tickets</div>
                        <div class="ticket-price">
                            {{ $bookingData['adultCount'] }} &times; RM {{ number_format($bookingData['adultPrice'], 2) }}
                        </div>
                    </div>
                    <div class="ticket-total">RM {{ number_format($bookingData['adultTotal'], 2) }}</div>
                </div>
                @endif

                @if($bookingData['childElderlyCount'] > 0)
                <div class="ticket-row">
                    <div class="ticket-info">
                        <div class="ticket-type">Child/Elderly/Disabled Tickets</div>
                        <div class="ticket-price">
                            {{ $bookingData['childElderlyCount'] }} &times; RM {{ number_format($bookingData['childElderlyPrice'], 2) }}
                        </div>
                    </div>
                    <div class="ticket-total">RM {{ number_format($bookingData['childElderlyTotal'], 2) }}</div>
                </div>
                @endif

                <div class="detail-row">
                    <span><strong>Subtotal:</strong></span>
                    <span><strong>RM {{ number_format($bookingData['subtotal'], 2) }}</strong></span>
                </div>

                <div class="detail-row total">
                    <span>Total Amount:</span>
                    <span>RM {{ number_format($bookingData['finalTotal'], 2) }}</span>
                </div>
            </div>
        </div>

        <div class="payment-section">
            <div class="section-title">Select Payment Method</div>

            <form id="payment-form" method="POST" action="{{ route('payment.process') }}">
                @csrf
                <input type="hidden" name="booking_id" value="{{ $bookingData['booking']->bookingID }}">
                <input type="hidden" name="payment_method" id="selected-payment-method">

                <div class="payment-methods">
                    <a href="#" class="payment-option" data-method="ewallet">
                        <span class="payment-icon"></span>
                        E-Wallet (Touch 'n Go, GrabPay, etc.)
                    </a>

                    <a href="#" class="payment-option" data-method="banking">
                        <span class="payment-icon"></span>
                        Online Banking (Maybank, CIMB, etc.)
                    </a>

                    <a href="#" class="payment-option" data-method="card">
                        <span class="payment-icon"></span>
                        Credit/Debit Card
                    </a>
                </div>

                <div id="ewallet-section" class="ewallet-qr hidden">
                    <div class="section-title">E-Wallet Payment</div>
                    <div class="qr-code-container" id="qr-code-container">
                        <div>Loading QR Code...</div>
                    </div>
                    <div class="qr-instructions" id="qr-instructions">
                        Scan this QR code with your e-wallet app
                    </div>
                    <div class="payment-step"><span class="step-number">1</span> Open your e-wallet app</div>
                    <div class="payment-step"><span class="step-number">2</span> Scan the QR code above</div>
                    <div class="payment-step"><span class="step-number">3</span> Confirm the payment amount</div>
                    <div class="payment-step"><span class="step-number">4</span> Click "Submit Payment" below</div>
                </div>

                <div id="banking-section" class="bank-selection hidden">
                    <div class="section-title">Select Your Bank</div>
                    <div class="bank-options">
                        @foreach($bankOptions as $value => $label)
                        <label class="bank-option">
                            <input type="radio" name="selected_bank" value="{{ $value }}">
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                    <div class="payment-step"><span class="step-number">1</span> Select your bank</div>
                    <div class="payment-step"><span class="step-number">2</span> Click "Submit Payment" to proceed</div>
                    <div class="payment-step"><span class="step-number">3</span> Complete payment on your bank's portal</div>
                </div>

                <div id="card-section" class="card-details hidden">
                    <div class="section-title">Card Details</div>
                    <div class="form-group">
                        <label for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" class="form-control" placeholder="1234567890123456" maxlength="16" pattern="\d{16}">
                        <div class="error-message" id="card-number-error"></div>
                    </div>
                    <div class="form-group">
                        <label for="cardholder_name">Cardholder Name</label>
                        <input type="text" id="cardholder_name" name="cardholder_name" class="form-control" placeholder="John Doe">
                        <div class="error-message" id="cardholder-name-error"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="expiry_date">Expiry Date</label>
                            <input type="text" id="expiry_date" name="expiry_date" class="form-control" placeholder="MM/YY" maxlength="5">
                            <div class="error-message" id="expiry-date-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="cvv">CVV</label>
                            <input type="password" id="cvv" name="cvv" class="form-control" placeholder="123" maxlength="3" pattern="\d{3}">
                            <div class="error-message" id="cvv-error"></div>
                        </div>
                    </div>
                </div>

                @if($errors->any())
                <div class="error-message" style="margin-top: 15px;">{{ $errors->first() }}</div>
                @endif

                @if(session('error'))
                <div class="error-message" style="margin-top: 15px;">{{ session('error') }}</div>
                @endif

                <button type="submit" id="submit-payment" class="btn btn-primary hidden">Submit Payment</button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Payment timeout handling
    let paymentTimeLimitStr = '{{ session("payment_time_limit") }}';
    let paymentTimeLimit = new Date(paymentTimeLimitStr);
    let countdownTimer;

    if (isNaN(paymentTimeLimit.getTime())) {
        paymentTimeLimit = new Date(Date.now() + 10 * 60 * 1000);
        console.warn('Invalid payment time limit, using 10-minute default');
    }

    function updateCountdown() {
        let now = new Date();
        let timeLeft = Math.max(0, Math.floor((paymentTimeLimit - now) / 1000));

        if (timeLeft <= 0) {
            document.getElementById('countdown-timer').innerHTML = '00:00';
            clearInterval(countdownTimer);
            
            fetch('{{ route("payment.timeout") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    booking_id: '{{ $bookingData["booking"]->bookingID }}'
                })
            }).then(() => {
                showTimeoutModal();
            }).catch(error => {
                console.error('Error handling timeout:', error);
                showTimeoutModal();
            });
            return;
        }

        let minutes = Math.floor(timeLeft / 60);
        let seconds = timeLeft % 60;
        document.getElementById('countdown-timer').innerHTML = 
            minutes.toString().padStart(2, '0') + ':' + seconds.toString().padStart(2, '0');

        if (timeLeft <= 60) {
            let timerEl = document.getElementById('countdown-timer');
            timerEl.style.color = '#ff4444';
            timerEl.style.fontWeight = 'bold';
        }
    }

    updateCountdown();
    countdownTimer = setInterval(updateCountdown, 1000);

    // Payment method selection
    document.querySelectorAll('.payment-option').forEach(option => {
        option.addEventListener('click', function(e) {
            e.preventDefault();
            
            let method = this.dataset.method;
            
            document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
            document.querySelectorAll('#ewallet-section, #banking-section, #card-section').forEach(sec => sec.classList.add('hidden'));
            
            this.classList.add('selected');
            document.getElementById('selected-payment-method').value = method;
            
            let section = document.getElementById(method + '-section');
            if (section) section.classList.remove('hidden');
            
            let submitButton = document.getElementById('submit-payment');
            if (submitButton) submitButton.classList.remove('hidden');
            
            if (method === 'ewallet') {
                document.querySelector('.ewallet-qr').classList.remove('hidden');
                generateQRCode();
                submitButton.textContent = 'I have Paid via E-Wallet';
            } else if (method === 'banking') {
                 document.querySelector('.bank-selection').classList.remove('hidden');
                submitButton.textContent = 'Proceed to Bank';
            } else if (method === 'card') {
                 document.querySelector('.card-details').classList.remove('hidden');
                submitButton.textContent = 'Process Card Payment';
            }
        });
    });

    // Form validation
    document.getElementById('payment-form').addEventListener('submit', function(e) {
        let method = document.getElementById('selected-payment-method').value;
        if (!method) {
            e.preventDefault();
            alert('Please select a payment method.');
            return;
        }
        if (method === 'card' && !validateCardForm()) {
            e.preventDefault();
        }
        if (method === 'banking' && !document.querySelector('input[name="selected_bank"]:checked')) {
            e.preventDefault();
            alert('Please select a bank for online banking payment.');
        }
    });

    // Input formatting
    document.getElementById('card_number').addEventListener('input', e => e.target.value = e.target.value.replace(/\D/g, ''));
    document.getElementById('expiry_date').addEventListener('input', e => {
        let val = e.target.value.replace(/\D/g, '');
        if (val.length >= 2) val = val.substring(0, 2) + '/' + val.substring(2, 4);
        e.target.value = val;
    });
    document.getElementById('cvv').addEventListener('input', e => e.target.value = e.target.value.replace(/\D/g, ''));

    function validateCardForm() {
        let isValid = true;
        document.querySelectorAll('.error-message').forEach(err => err.textContent = '');
        
        if (!/^\d{16}$/.test(document.getElementById('card_number').value)) {
            document.getElementById('card-number-error').textContent = 'Please enter a valid 16-digit card number.';
            isValid = false;
        }
        if (!/^[a-zA-Z\s]+$/.test(document.getElementById('cardholder_name').value)) {
            document.getElementById('cardholder-name-error').textContent = 'Please enter a valid name.';
            isValid = false;
        }
        const expiryDate = document.getElementById('expiry_date').value;
        if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(expiryDate)) {
            document.getElementById('expiry-date-error').textContent = 'Enter date in MM/YY format.';
            isValid = false;
        } else {
            const [month, year] = expiryDate.split('/');
            const expiry = new Date('20' + year, month);
            if (expiry < new Date()) {
                document.getElementById('expiry-date-error').textContent = 'Card has expired.';
                isValid = false;
            }
        }
        if (!/^\d{3}$/.test(document.getElementById('cvv').value)) {
            document.getElementById('cvv-error').textContent = 'Please enter a valid 3-digit CVV.';
            isValid = false;
        }
        return isValid;
    }

    function generateQRCode() {
        fetch('{{ route("payment.generate-qr") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                booking_id: '{{ $bookingData["booking"]->bookingID }}',
                amount: {{ $bookingData['finalTotal'] }}
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('qr-code-container').innerHTML = `<img src="${data.qrCodeUrl}" alt="QR Code for Payment">`;
                document.getElementById('qr-instructions').textContent = data.instructions;
            } else {
                document.getElementById('qr-code-container').innerHTML = 'Error generating QR code.';
            }
        })
        .catch(error => {
            console.error('Error generating QR code:', error);
            document.getElementById('qr-code-container').innerHTML = 'Error generating QR code.';
        });
    }

    function showTimeoutModal() {
        let modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal-container">
                <div class="modal-icon warning-icon"></div>
                <div class="modal-title">Payment Timeout</div>
                <div class="modal-message">
                    <p>Your payment session has expired.</p>
                    <p>Please start a new booking to continue.</p>
                </div>
                <button class="modal-button" onclick="window.location.href='{{ route('booking.index') }}'">Start Over</button>
            </div>
        `;
        document.body.appendChild(modal);
    }
});
</script>
@endsection



