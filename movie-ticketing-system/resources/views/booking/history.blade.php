@extends('layout')

@section('title', 'Booking History - Cinema Booking')

@section('content')
<div class="container">
    <div class="page-header">
        <h1>Booking History</h1>
        <p>View and manage your movie bookings</p>
    </div>

    <div class="booking-filters">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <label for="status">Status:</label>
                <select name="status" id="status" class="form-control" onchange="this.form.submit()">
                    <option value="all" {{ $filters['status'] == 'all' ? 'selected' : '' }}>All Bookings</option>
                    <option value="confirmed" {{ $filters['status'] == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="completed" {{ $filters['status'] == 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ $filters['status'] == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="sort">Sort by:</label>
                <select name="sort" id="sort" class="form-control" onchange="this.form.submit()">
                    <option value="date_desc" {{ $filters['sort'] == 'date_desc' ? 'selected' : '' }}>Newest First</option>
                    <option value="date_asc" {{ $filters['sort'] == 'date_asc' ? 'selected' : '' }}>Oldest First</option>
                    <option value="show_date" {{ $filters['sort'] == 'show_date' ? 'selected' : '' }}>Show Date</option>
                </select>
            </div>
        </form>
    </div>

<!-- Repeater for Booking History -->
@if(count($bookings) > 0)
    @foreach($bookings as $booking)
        <div class="booking-card">
            <div class="booking-header">
                <div class="movie-info">
                    <img src="{{ $booking['movie_poster'] }}" class="movie-poster" alt="{{ $booking['movie_title'] }}" />
                    <div class="movie-details">
                        <h3 class="movie-title">{{ $booking['movie_title'] }}</h3>
                        <span class="cinema-name">{{ $booking['cinema_name'] }}</span>
                        <br />
                        <span class="show-datetime">
                            {{ $booking['show_date'] ? \Carbon\Carbon::parse($booking['show_date'])->format('l, d F Y') : 'N/A' }} - {{ $booking['show_time'] ?? 'N/A' }}
                        </span>
                    </div>
                </div>
                <div class="booking-status">
                    <span class="status-badge status-{{ strtolower($booking['status']) }}">{{ ucfirst($booking['status']) }}</span>
                    <br />
                    <span class="booking-id">Booking ID: {{ $booking['booking_reference'] }}</span>
                </div>
            </div>
            <div class="booking-details">
                <div class="seats-info">
                    <span class="info-label">Seats:</span>
                    {{ is_array($booking['seats']) ? implode(', ', $booking['seats']) : 'N/A' }}
                    <br />
                    <span class="total-price">Total: RM {{ number_format($booking['total_price'], 2) }}</span>
                    <br />
                    <span class="booking-date">Booked on: {{ \Carbon\Carbon::parse($booking['booking_date'])->format('d M Y, H:i') }}</span>
                </div>

                @if($booking['status'] == 'completed' || $booking['status'] == 'confirmed')
                    <div class="booking-actions">
                        <button class="action-btn view-ticket" onclick="viewTicket('{{ $booking['id'] }}')">View Ticket</button>
                        <button class="action-btn cancel-booking" onclick="if(confirm('Are you sure you want to cancel this booking?')) cancelBooking('{{ $booking['id'] }}')">Cancel Booking</button>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
@else
    <div class="no-bookings-simple">
        <p>No movie bookings yet.</p>
    </div>
@endif

<!-- Ticket Modal -->
<div id="ticketModal" class="modal-overlay" style="display: none;" onclick="handleOverlayClick(event)">
    <div class="ticket-modal" onclick="event.stopPropagation()">
        <div id="ticketDetails" style="display: none;">
            <div class="ticket-container">
                <div class="ticket-header">
                    <div class="ticket-title">🎬 CINEMA TICKET</div>
                    <div class="booking-id-display">
                        <span id="ticketBookingId">BK001</span>
                    </div>
                </div>

                <!-- Arrival Time Reminder -->
                <div class="arrival-reminder">
                    <div class="reminder-icon">⏰</div>
                    <div class="reminder-text">
                        <span>Please arrive 15 minutes before showtime.</span>
                    </div>
                </div>

                <div class="ticket-content">
                    <div class="ticket-details">
                        <!-- Movie Info -->
                        <div class="detail-group">
                            <div class="detail-label">Movie:</div>
                            <div class="movie-section">
                                <div class="movie-title-large">
                                    <span id="ticketMovieTitle">Movie Title</span>
                                </div>
                            </div>
                        </div>

                        <!-- Cinema & Hall -->
                        <div class="detail-group">
                            <div class="detail-label">Cinema:</div>
                            <div class="detail-value">
                                <span id="ticketCinema">Cinema Name</span>
                            </div>
                        </div>

                        <div class="detail-group">
                            <div class="detail-label">Hall:</div>
                            <div class="detail-value">
                                <span id="ticketHall">Hall 1</span>
                            </div>
                        </div>

                        <!-- Date & Time -->
                        <div class="detail-group">
                            <div class="detail-label">Date:</div>
                            <div class="detail-value">
                                <span id="ticketDate">Date</span>
                            </div>
                        </div>

                        <div class="detail-group">
                            <div class="detail-label">Time:</div>
                            <div class="detail-value">
                                <span id="ticketTime">Time</span>
                            </div>
                        </div>

                        <!-- Seats -->
                        <div class="detail-group">
                            <div class="detail-label">Seats:</div>
                            <div class="seats-display">
                                <span id="ticketSeats">Seats</span>
                            </div>
                        </div>

                        <!-- Ticket Type -->
                        <div class="detail-group">
                            <div class="detail-label">Type:</div>
                            <div class="detail-value">
                                <span id="ticketType">Ticket Type</span>
                            </div>
                        </div>
                    </div>

                    <!-- QR Code Section -->
                    <div class="qr-section">
                        <div class="qr-code">
                            <img id="ticketQR" alt="Ticket QR Code" />
                        </div>
                        <div class="qr-label">Scan at entrance</div>
                    </div>
                </div>

                <div class="ticket-footer">
                    <div class="total-amount">
                        Total: <span id="ticketTotal">RM 0.00</span>
                    </div>

                    <!-- Instructions -->
                    <div class="ticket-instructions">
                        <div class="instruction-item">
                            <div class="instruction-number">1</div>
                            <div>Present this QR code at the cinema entrance</div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-number">2</div>
                            <div>Have a valid ID ready for verification</div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-number">3</div>
                            <div>Mobile phones must be silenced during the show</div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-number">4</div>
                            <div>Outside food and drinks are not allowed</div>
                        </div>
                    </div>

                    <button class="close-btn" onclick="closeTicket()">Close Ticket</button>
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
        padding: 2rem !important;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
        border: none !important;
        outline: none !important;
    }
    
    .page-header {
        background-color: #2a2a2a !important;
        border-radius: 12px;
        padding: 1.5rem 2rem;
        margin-bottom: 20px;
        text-align: center;
        border: 1px solid #404040 !important;
        outline: none !important;
        box-shadow: none !important;
    }
    
    .page-header h1 {
        color: #ffffff !important;
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 10px;
    }
    
    .page-header p {
        color: #b0b0b0 !important;
        font-size: 1.1rem;
        margin: 0;
    }
    
    .booking-filters {
        background-color: #2a2a2a !important;
        border-radius: 12px;
        padding: 1.5rem 2rem;
        margin-bottom: 30px;
        border: 1px solid #404040 !important;
        outline: none !important;
        box-shadow: none !important;
    }
    
    .filters-form {
        display: flex;
        gap: 30px;
        justify-content: flex-start;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .filter-group {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 150px;
    }
    
    .filter-group label {
        color: #ffffff !important;
        font-weight: 600;
        font-size: 14px;
        margin: 0;
        white-space: nowrap;
    }
    
    .filter-group .form-control {
        background-color: #1a1a1a !important;
        border: 1px solid #404040 !important;
        color: #ffffff !important;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 14px;
        min-width: 140px;
    }
    
    .filter-group .form-control:focus {
        border-color: #ff4444 !important;
        box-shadow: 0 0 0 3px rgba(255, 77, 77, 0.15);
        outline: none;
    }
    
    .booking-card {
        background-color: #2a2a2a !important;
        border: 1px solid #404040 !important;
        border-radius: 12px;
        margin-bottom: 20px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .booking-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
    }
    
    .booking-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
    }
    
    .movie-info {
        display: flex;
        gap: 15px;
        flex: 1;
    }
    
    .movie-poster {
        width: 70px;
        height: 100px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #404040 !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    }
    
    .movie-details h3 {
        color: #ffffff !important;
        font-size: 1.3rem;
        font-weight: bold;
        margin: 0 0 8px 0;
    }
    
    .cinema-name {
        color: #ff4444 !important;
        font-weight: 600;
        font-size: 1rem;
    }
    
    .show-datetime {
        color: #b0b0b0 !important;
        font-size: 0.9rem;
        margin-top: 5px;
    }
    
    .booking-status {
        text-align: right;
        min-width: 150px;
    }
    
    .status-badge {
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 0.75rem;
        text-transform: uppercase;
        margin-bottom: 8px;
        display: inline-block;
        letter-spacing: 0.5px;
    }
    
    .status-confirmed {
        background-color: rgba(6, 214, 160, 0.2);
        color: #06d6a0 !important;
        border: 1px solid #06d6a0 !important;
    }
    
    .status-completed {
        background-color: #4A90E2;
        color: #ffffff !important;
        border: none;
    }
    
    .status-cancelled {
        background-color: #E74C3C;
        color: #ffffff !important;
        border: none;
    }
    
    .booking-id {
        color: #b0b0b0 !important;
        font-size: 0.8rem;
        font-family: monospace;
    }
    
    .booking-details {
        padding: 20px;
        border-top: 1px solid #404040;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: rgba(0, 0, 0, 0.2);
    }
    
    .seats-info {
        color: #ffffff !important;
        line-height: 1.6;
    }
    
    .info-label {
        font-weight: bold;
        color: #ff4444 !important;
    }
    
    .total-price {
        font-weight: bold;
        font-size: 1.1rem;
        color: #ff4444 !important;
    }
    
    .booking-date {
        color: #b0b0b0 !important;
        font-size: 0.9rem;
    }
    
    .booking-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .action-btn {
        padding: 8px 16px;
        background-color: transparent;
        border: 1px solid #ff4444 !important;
        color: #ffffff !important;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 600;
        transition: all 0.3s ease;
        text-decoration: none;
    }
    
    .action-btn:hover {
        background-color: #ff4444 !important;
        color: white !important;
    }
    
    .no-bookings-simple {
        text-align: center;
        padding: 40px 20px;
        color: #b0b0b0 !important;
    }
    
    .no-bookings-simple p {
        color: #b0b0b0 !important;
        font-size: 1.8rem;
        margin: 0;
    }
    
    /* Modal Styles */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.8);
        z-index: 1000;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    
    .ticket-modal {
        background-color: var(--card-bg);
        border-radius: var(--border-radius);
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    }
    
    .ticket-container {
        padding: 30px;
    }
    
    .ticket-header {
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid var(--border-color);
        padding-bottom: 15px;
    }
    
    .ticket-title {
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--primary-red);
        margin-bottom: 10px;
    }
    
    .booking-id-display {
        color: var(--text-muted);
        font-family: monospace;
    }
    
    .arrival-reminder {
        display: flex;
        align-items: center;
        background-color: rgba(255, 193, 7, 0.1);
        border: 1px solid #ffc107;
        border-radius: var(--border-radius);
        padding: 10px;
        margin-bottom: 20px;
    }
    
    .reminder-icon {
        font-size: 1.5rem;
        margin-right: 10px;
    }
    
    .ticket-content {
        display: flex;
        gap: 30px;
        margin-bottom: 20px;
    }
    
    .ticket-details {
        flex: 1;
    }
    
    .detail-group {
        margin-bottom: 15px;
    }
    
    .detail-label {
        font-weight: bold;
        color: var(--text-color);
        margin-bottom: 5px;
    }
    
    .detail-value,
    .movie-title-large,
    .seats-display {
        color: var(--text-muted);
        font-size: 1rem;
    }
    
    .movie-title-large {
        font-size: 1.2rem;
        font-weight: bold;
        color: var(--primary-red);
    }
    
    .qr-section {
        text-align: center;
        min-width: 150px;
    }
    
    .qr-code img {
        max-width: 120px;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius);
    }
    
    .qr-label {
        color: var(--text-muted);
        font-size: 0.8rem;
        margin-top: 5px;
    }
    
    .ticket-footer {
        border-top: 2px solid var(--border-color);
        padding-top: 20px;
    }
    
    .total-amount {
        font-size: 1.3rem;
        font-weight: bold;
        color: var(--primary-red);
        text-align: center;
        margin-bottom: 20px;
    }
    
    .ticket-instructions {
        margin-bottom: 20px;
    }
    
    .instruction-item {
        display: flex;
        align-items: flex-start;
        margin-bottom: 8px;
        font-size: 0.9rem;
        color: var(--text-muted);
    }
    
    .instruction-number {
        background-color: var(--primary-red);
        color: white;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        font-weight: bold;
        margin-right: 10px;
        flex-shrink: 0;
    }
    
    .close-btn {
        width: 100%;
        padding: 12px;
        background-color: var(--primary-red);
        color: white;
        border: none;
        border-radius: var(--border-radius);
        font-size: 1rem;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .close-btn:hover {
        background-color: var(--primary-darkred);
        transform: translateY(-1px);
    }
    
    /* Override any potential red borders */
    .container *,
    .page-header *,
    .booking-filters *,
    .filters-form * {
        border-color: #404040 !important;
    }
    
    .container,
    .page-header,
    .booking-filters,
    .filters-form {
        border-color: #404040 !important;
    }

    @media (max-width: 768px) {
        .booking-header {
            flex-direction: column;
            gap: 15px;
        }
        
        .booking-details {
            flex-direction: column;
            gap: 15px;
        }
        
        .booking-filters {
            flex-direction: column;
            align-items: center;
        }
        
        .ticket-content {
            flex-direction: column;
        }
        
        .ticket-modal {
            margin: 20px;
            max-height: calc(100vh - 40px);
        }
    }
</style>
@endpush

@push('scripts')
<script>
// Simple overlay click handler that triggers modal close
function handleOverlayClick(event) {
    if (event.target.classList.contains('modal-overlay')) {
        closeTicket();
    }
}

function viewTicket(bookingId) {
    fetch(`/my-bookings/${bookingId}/ticket`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const ticket = data.ticket;
                const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(ticket.qr_data)}`;
                
                // Update ticket details
                document.getElementById('ticketBookingId').textContent = ticket.booking_reference;
                document.getElementById('ticketMovieTitle').textContent = ticket.movie_title;
                document.getElementById('ticketCinema').textContent = ticket.cinema_name;
                document.getElementById('ticketHall').textContent = ticket.hall_name || 'Hall 1';
                document.getElementById('ticketDate').textContent = new Date(ticket.show_date).toLocaleDateString();
                document.getElementById('ticketTime').textContent = ticket.show_time;
                document.getElementById('ticketSeats').textContent = ticket.seats.join(', ');
                document.getElementById('ticketType').textContent = `${ticket.adult_count}x Adult, ${ticket.child_count}x Child`;
                document.getElementById('ticketTotal').textContent = `RM ${parseFloat(ticket.total_price).toFixed(2)}`;
                
                // Update QR code
                document.getElementById('ticketQR').src = qrUrl;
                
                // Show modal
                document.getElementById('ticketDetails').style.display = 'block';
                document.getElementById('ticketModal').style.display = 'flex';
            } else {
                alert('Error loading ticket details: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error loading ticket details. Please try again.');
            console.error('Error:', error);
        });
}

function closeTicket() {
    document.getElementById('ticketModal').style.display = 'none';
    document.getElementById('ticketDetails').style.display = 'none';
}

function cancelBooking(bookingId) {
    if (confirm('Are you sure you want to cancel this booking? This action cannot be undone.')) {
        fetch(`/my-bookings/${bookingId}/cancel`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error cancelling booking. Please try again.');
            console.error('Error:', error);
        });
    }
}
</script>
@endpush