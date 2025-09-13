
@extends('admin.adminMaster')

@section('title', 'Seat Management')

@section('content')
<div class="seat-management-container">
    <!-- Page Header with Navigation -->
    <div class="page-header">
        <div class="header-left">
            <h1 class="page-title">
                Seat Management
            </h1>
        </div>
        <div class="header-right">
            <a href="{{ route('admin.movies.index') }}" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Movies
            </a>
        </div>
    </div>

    <!-- Smart Filter Panel -->
    <div class="smart-filter-panel">
        <div class="filter-header">
            <i class="fas fa-filter"></i>
            <span>Apply Filters</span>
        </div>
        
        <form method="GET" action="{{ route('admin.seats.index') }}" class="filter-form">
            <div class="filter-grid">
                <div class="filter-item">
                    <label for="cinema">
                        <i class="fas fa-building"></i>
                        Cinema Location
                    </label>
                    <select name="cinema" id="cinema" class="form-control" onchange="this.form.submit()">
                        @foreach($cinemas as $cinema)
                            <option value="{{ $cinema->cinemaID }}" 
                                {{ $selectedCinema && $selectedCinema->cinemaID == $cinema->cinemaID ? 'selected' : '' }}>
                                {{ $cinema->cinemaName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-item">
                    <label for="date">
                        <i class="fas fa-calendar-alt"></i>
                        Select Date
                    </label>
                    <input type="date" name="date" id="date" class="form-control date-input" 
                        value="{{ $date }}" onchange="this.form.submit()">
                </div>

                @if($showtimes && $showtimes->count() > 0)
                <div class="filter-item">
                    <label for="showtime">
                        <i class="fas fa-film"></i>
                        Movie Showtime
                    </label>
                    <select name="showtime" id="showtime" class="form-control" onchange="this.form.submit()">
                        @foreach($showtimes as $showtime)
                            <option value="{{ $showtime->showtimeID }}" 
                                {{ $selectedShowtime && $selectedShowtime->showtimeID == $showtime->showtimeID ? 'selected' : '' }}>
                                {{ $showtime->movie->movieTitle }} - 
                                {{ \Carbon\Carbon::parse($showtime->startTime)->format('h:i A') }} -
                                {{ $showtime->hall->hallName }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @elseif($isFutureDate)
                <div class="no-showtimes-message">
                    <div class="no-showtimes-content">
                        <i class="fas fa-calendar-times"></i>
                        <h4>No Movies Assigned</h4>
                        <p>There are currently no movies scheduled for {{ \Carbon\Carbon::parse($date)->format('F j, Y') }}. Please assign movies first or select a different date.</p>
                    </div>
                </div>
                @endif
            </div>
        </form>
    </div>

    @if($selectedShowtime && $movie && $hall)
    <!-- Date Context Banner -->
    <div class="context-banner {{ $isPastDate ? 'past' : ($isToday ? 'today' : 'future') }}">
        <div class="context-icon">
            @if($isPastDate)
                <i class="fas fa-history"></i>
            @elseif($isToday)
                <i class="fas fa-clock"></i>
            @else
                <i class="fas fa-calendar-plus"></i>
            @endif
        </div>
        <div class="context-info">
            <div class="context-title">
                @if($isPastDate)
                    Historical View - {{ \Carbon\Carbon::parse($date)->format('F j, Y') }}
                @elseif($isToday)
                    Live Management - Today
                @else
                    Future Planning - {{ \Carbon\Carbon::parse($date)->format('F j, Y') }}
                @endif
            </div>
            <div class="context-subtitle">
                @if($isPastDate)
                    Read-only mode • Historical data viewing
                @elseif($isToday)
                    Real-time tracking • Live user bookings
                @else
                    Full admin control • All operations available
                @endif
            </div>
        </div>
        @if(!$isPastDate)
        <div class="context-actions">
            <div class="quick-stats">
                <span class="stat">{{ $seatStatistics['available'] }} Available</span>
                <span class="stat">{{ $seatStatistics['reserved'] }} Reserved</span>
                @if($isToday && $seatStatistics['in_progress'] > 0)
                <span class="stat locked">{{ $seatStatistics['in_progress'] }} In Progress</span>
                @endif
            </div>
        </div>
        @endif
    </div>

    <!-- Enhanced Movie Details Card -->
    <div class="movie-showcase-card">
        <div class="showcase-backdrop">
            <img src="{{ asset($movie->moviePoster) }}" alt="{{ $movie->movieTitle }}" class="backdrop-image">
            <div class="backdrop-overlay"></div>
        </div>
        
        <div class="showcase-content">
            <div class="movie-poster-section">
                <div class="poster-frame">
                    <img src="{{ asset($movie->moviePoster) }}" alt="{{ $movie->movieTitle }}" class="poster-image">
                    <div class="poster-shine"></div>
                </div>
            </div>
            
            <div class="movie-details-section">
                <div class="movie-header">
                    <h2 class="movie-title">{{ $movie->movieTitle }}</h2>
                    <div class="movie-metadata">
                        <span class="showtime-badge">
                            <i class="fas fa-clock"></i>
                            {{ \Carbon\Carbon::parse($selectedShowtime->startTime)->format('h:i A') }} 
                            - {{ \Carbon\Carbon::parse($selectedShowtime->endTime)->format('h:i A') }}
                        </span>
                        <span class="hall-badge">
                            <i class="fas fa-door-open"></i>
                            {{ $hall->hallName }}
                        </span>
                        <span class="date-badge">
                            <i class="fas fa-calendar"></i>
                            {{ \Carbon\Carbon::parse($selectedShowtime->date)->format('M d, Y') }}
                        </span>
                    </div>
                </div>
                
                <div class="movie-tags">
                    <span class="tag genre">{{ $movie->genre }}</span>
                    <span class="tag language">{{ $movie->language }}</span>
                    <span class="tag duration">{{ $movie->duration }} min</span>
                    @if($movie->ratings)
                    <span class="tag rating">{{ $movie->ratings }}</span>
                    @endif
                </div>
                
                <div class="movie-description">
                    <p>{{ $movie->description ?: 'No description available.' }}</p>
                </div>
                
                <div class="capacity-info">
                    <div class="capacity-bar">
                        @php
                            // Calculate occupancy rate based only on reserved seats vs total seats
                            $occupancyRate = $seatStatistics['total'] > 0 ? 
                                ($seatStatistics['reserved'] / $seatStatistics['total']) * 100 : 0;
                        @endphp
                        <div class="capacity-fill" style="width: {{ $occupancyRate }}%"></div>
                    </div>
                    <div class="capacity-text">
                        {{ $seatStatistics['reserved'] }}/{{ $seatStatistics['total'] }} seats reserved
                        ({{ number_format($occupancyRate, 1) }}%)
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Seat Management Interface -->
    <div class="seat-management-interface">
        <div class="interface-header">
            <h3 class="interface-title">
                <i class="fas fa-th"></i>
                Seat Layout Management
            </h3>
            
            @if(!$isPastDate)
            <div class="interface-controls">
                <div class="price-control-compact">
                    <span class="price-label">Seat Price:</span>
                    <div class="price-display-group">
                        <span class="price-value" id="priceDisplay">RM 15.00</span>
                        <button class="edit-price-btn" onclick="editPrice()" title="Edit Price">
                            <i class="fas fa-edit"></i>
                        </button>
                    </div>
                    <div class="price-edit-group" id="priceEdit" style="display:none;">
                        <input type="number" id="priceInput" class="price-input" value="15.00" step="0.01" min="0" max="100">
                        <button class="save-price-btn" onclick="savePrice()">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="cancel-price-btn" onclick="cancelEditPrice()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                
                <div class="action-controls">
                    @if($isFutureDate || $isToday)
                    <button class="control-btn add-seats" onclick="openAddSeatsModal()">
                        <i class="fas fa-plus"></i>
                        Add Seats
                    </button>
                    @endif
                    
                    <button class="control-btn edit-seat" onclick="openEditSeatModal()">
                        <i class="fas fa-edit"></i>
                        Edit Seat
                    </button>
                    
                    @if($isFutureDate || $isToday)
                    <button class="control-btn delete-seats" onclick="openDeleteSeatsModal()">
                        <i class="fas fa-trash"></i>
                        Delete Seats
                    </button>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <!-- Cinema Screen -->
        <div class="cinema-screen">
            <div class="screen-text">SCREEN</div>
            <div class="screen-glow"></div>
        </div>

        <!-- Seat Grid -->
        <div class="seat-grid-container">
            @if(count($seats) > 0)
                <div class="seat-grid">
                    @foreach($seats as $row => $rowSeats)
                    <div class="seat-row">
                        <div class="row-label">{{ $row }}</div>
                        <div class="row-seats">
                            @foreach($rowSeats as $seat)
                            <div class="seat {{ $seat['status'] }} {{ $seat['canBeSelected'] && !$isPastDate ? 'selectable' : 'non-selectable' }}" 
                                 data-seat-id="{{ $seat['seatID'] }}"
                                 data-seat-number="{{ $seat['seatNumber'] }}"
                                 data-can-select="{{ $seat['canBeSelected'] && !$isPastDate ? 'true' : 'false' }}"
                                 title="Seat {{ $seat['seatNumber'] }} - {{ ucfirst($seat['status']) }}">
                                <div class="seat-number">{{ substr($seat['seatNumber'], 1) }}</div>
                                @if($seat['status'] === 'locked' && isset($seat['lockInfo']))
                                    <div class="lock-indicator" data-expires="{{ $seat['lockInfo']['expiresAt'] ?? '' }}">
                                        <i class="fas fa-lock"></i>
                                        <div class="lock-timer"></div>
                                    </div>
                                @endif
                            </div>
                            @if($loop->iteration == 4)
                                <div class="aisle-space"></div>
                            @endif
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="empty-seat-grid">
                    <div class="empty-icon">
                        <i class="fas fa-chair"></i>
                    </div>
                    <h4>No Seats Available</h4>
                    <p>No seats found for this showtime configuration.</p>
                    @if(!$isPastDate)
                    <button class="control-btn add-seats" onclick="openAddSeatsModal()">
                        <i class="fas fa-plus"></i>
                        Add First Seats
                    </button>
                    @endif
                </div>
            @endif
        </div>

        <!-- Enhanced Statistics Panel -->
        <div class="statistics-panel">
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="stat-icon">
                        <i class="fas fa-chair"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number">{{ $seatStatistics['total'] }}</div>
                        <div class="stat-label">Total Seats</div>
                    </div>
                </div>
                
                <div class="stat-card available">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number">{{ $seatStatistics['available'] }}</div>
                        <div class="stat-label">Available</div>
                    </div>
                </div>
                
                <div class="stat-card reserved">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number">{{ $seatStatistics['reserved'] }}</div>
                        <div class="stat-label">Reserved</div>
                    </div>
                </div>
                
                @if($isToday && $seatStatistics['in_progress'] > 0)
                <div class="stat-card in-progress">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number">{{ $seatStatistics['in_progress'] }}</div>
                        <div class="stat-label">In Progress</div>
                    </div>
                </div>
                @endif
                
                @if(!$isPastDate)
                <div class="stat-card disabled">
                    <div class="stat-icon">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number">{{ $seatStatistics['disabled'] }}</div>
                        <div class="stat-label">Disabled</div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Legend Section -->
        <div class="legend-section">
            <h4 class="legend-title">
                <i class="fas fa-info-circle"></i>
                Seat Status Legend
            </h4>
            <div class="legend-grid">
                <div class="legend-item">
                    <div class="legend-seat available"></div>
                    <span class="legend-text">Available</span>
                </div>
                <div class="legend-item">
                    <div class="legend-seat reserved"></div>
                    <span class="legend-text">Reserved</span>
                </div>
                @if($isToday)
                <div class="legend-item">
                    <div class="legend-seat locked">
                        <div class="legend-lock">
                            <i class="fas fa-lock"></i>
                        </div>
                    </div>
                    <span class="legend-text">In Progress (Locked)</span>
                </div>
                @endif
                @if(!$isPastDate)
                <div class="legend-item">
                    <div class="legend-seat disabled"></div>
                    <span class="legend-text">Disabled</span>
                </div>
                @endif
                <div class="legend-item">
                    <div class="legend-seat selected"></div>
                    <span class="legend-text">Selected</span>
                </div>
            </div>
        </div>
    </div>

    @else
    <!-- No Selection State -->
    <div class="no-selection-state">
        <div class="no-selection-content">
            <div class="no-selection-icon">
                <i class="fas fa-theater-masks"></i>
            </div>
            <h3>Select Showtime for Seat Management</h3>
            <p>Choose a cinema, date, and showtime from the filters above to begin managing seats.</p>
            <div class="selection-guide">
                <div class="guide-step">
                    <div class="step-number">1</div>
                    <div class="step-text">Select Cinema Location</div>
                </div>
                <div class="guide-step">
                    <div class="step-number">2</div>
                    <div class="step-text">Choose Date</div>
                </div>
                <div class="guide-step">
                    <div class="step-number">3</div>
                    <div class="step-text">Pick Movie Showtime</div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Add Seats Modal -->
@if(!$isPastDate && ($isFutureDate || $isToday))
<div id="addSeatsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4>
                <i class="fas fa-plus"></i>
                Add New Seats
            </h4>
            <button class="close-modal" onclick="closeModal('addSeatsModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="modal-info">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Current Seats:</span>
                        <span class="info-value" id="currentSeatCount">{{ $seatStatistics['total'] }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Available Slots:</span>
                        <span class="info-value" id="availableSlots">{{ 60 - $seatStatistics['total'] }}</span>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="numSeatsToAdd">
                    <i class="fas fa-plus-circle"></i>
                    Number of seats to add
                </label>
                <input type="number" id="numSeatsToAdd" class="form-control" 
                       min="1" max="{{ 60 - $seatStatistics['total'] }}" value="1">
            </div>
            
            <div class="modal-note">
                <i class="fas fa-info-circle"></i>
                New seats will be added following the standard layout pattern (8 seats per row).
            </div>
        </div>
        <div class="modal-footer">
            <button class="modal-btn primary" onclick="addSeats()">
                <i class="fas fa-plus"></i>
                Add Seats
            </button>
            <button class="modal-btn secondary" onclick="closeModal('addSeatsModal')">
                Cancel
            </button>
        </div>
    </div>
</div>
@endif

<!-- Edit Seat Modal -->
@if(!$isPastDate)
<div id="editSeatModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4>
                <i class="fas fa-edit"></i>
                Edit Seat Status
            </h4>
            <button class="close-modal" onclick="closeModal('editSeatModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="selected-seat-info" id="selectedSeatInfo">
                <div class="seat-preview">
                    <div class="seat-visual"></div>
                    <div class="seat-details">
                        <div class="seat-number-display"></div>
                        <div class="seat-current-status"></div>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="editStatus">
                    <i class="fas fa-toggle-on"></i>
                    Change Status To
                </label>
                <select id="editStatus" class="form-control">
                    <option value="available">Available</option>
                    <option value="disabled">Disabled</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="editReason">
                    <i class="fas fa-comment"></i>
                    Reason (Optional)
                </label>
                <input type="text" id="editReason" class="form-control" 
                       placeholder="Enter reason for status change">
            </div>
            
            <input type="hidden" id="selectedSeatId">
            <input type="hidden" id="selectedSeatNumber">
            
            <div class="modal-note">
                <i class="fas fa-exclamation-triangle"></i>
                Reserved status is managed automatically by user bookings and cannot be set manually.
            </div>
        </div>
        <div class="modal-footer">
            <button class="modal-btn primary" onclick="updateSeatStatus()">
                <i class="fas fa-save"></i>
                Save Changes
            </button>
            <button class="modal-btn secondary" onclick="closeModal('editSeatModal')">
                Cancel
            </button>
        </div>
    </div>
</div>
@endif

<!-- Delete Seats Modal -->
@if(!$isPastDate && ($isFutureDate || $isToday))
<div id="deleteSeatsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4>
                <i class="fas fa-trash"></i>
                Delete Seats
            </h4>
            <button class="close-modal" onclick="closeModal('deleteSeatsModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="modal-info">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Current Seats:</span>
                        <span class="info-value" id="currentSeatCountDelete">{{ $seatStatistics['total'] }}</span>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="numSeatsToDelete">
                    <i class="fas fa-minus-circle"></i>
                    Number of seats to delete
                </label>
                <input type="number" id="numSeatsToDelete" class="form-control" 
                       min="1" max="{{ $seatStatistics['total'] }}" value="1">
            </div>
            
            <div class="form-group">
                <label for="deleteReason">
                    <i class="fas fa-clipboard-list"></i>
                    Reason for deletion
                </label>
                <select id="deleteReason" class="form-control">
                    <option value="Maintenance">Maintenance</option>
                    <option value="Damaged">Damaged</option>
                    <option value="Renovation">Renovation</option>
                    <option value="Safety">Safety Concerns</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            
            <div class="modal-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Warning:</strong> This action cannot be undone. Seats will be permanently removed from the layout.
            </div>
        </div>
        <div class="modal-footer">
            <button class="modal-btn danger" onclick="deleteSeats()">
                <i class="fas fa-trash"></i>
                Delete Seats
            </button>
            <button class="modal-btn secondary" onclick="closeModal('deleteSeatsModal')">
                Cancel
            </button>
        </div>
    </div>
</div>
@endif

<!-- Confirmation Modal -->
<div id="confirmationModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4 id="confirmTitle">Confirm Action</h4>
            <button class="close-modal" onclick="closeModal('confirmationModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div id="confirmMessage"></div>
        </div>
        <div class="modal-footer">
            <button class="modal-btn danger" id="confirmButton">Confirm</button>
            <button class="modal-btn secondary" onclick="closeModal('confirmationModal')">Cancel</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
let currentHallId = {{ $hall->hallID ?? 'null' }};
let currentShowtimeId = {{ $selectedShowtime->showtimeID ?? 'null' }};
let selectedSeatId = null;
let selectedSeatNumber = null;
let isPastDate = {{ $isPastDate ? 'true' : 'false' }};
let isToday = {{ $isToday ? 'true' : 'false' }};
let refreshInterval = null;

document.addEventListener('DOMContentLoaded', function() {
    // Start real-time updates for today's showtimes
    if (isToday && currentShowtimeId) {
        startRealTimeUpdates();
    }
    
    // Add click handlers to seats
    initializeSeatHandlers();
    
    // Update lock timers
    updateLockTimers();
    setInterval(updateLockTimers, 1000);
    
    // Initialize price display
    updatePriceDisplay();
});

function updatePriceDisplay() {
    if (currentHallId) {
        // Get current seat price from the first available seat
        const firstSeat = document.querySelector('.seat');
        if (firstSeat) {
            // Price will be updated via AJAX if needed
            document.getElementById('priceDisplay').textContent = 'RM 15.00';
        }
    }
}

function initializeSeatHandlers() {
    const seats = document.querySelectorAll('.seat.selectable');
    
    seats.forEach(seat => {
        seat.addEventListener('click', function() {
            if (this.dataset.canSelect === 'true') {
                // Remove previous selection
                seats.forEach(s => s.classList.remove('selected'));
                
                // Add selection to clicked seat
                this.classList.add('selected');
                selectedSeatId = this.dataset.seatId;
                selectedSeatNumber = this.dataset.seatNumber;
                
                // Update selected seat info in modal
                updateSelectedSeatInfo();
            }
        });
    });
}

function updateSelectedSeatInfo() {
    if (!selectedSeatId) return;
    
    const selectedSeat = document.querySelector(`[data-seat-id="${selectedSeatId}"]`);
    if (selectedSeat) {
        const seatVisual = document.querySelector('.seat-visual');
        const seatNumberDisplay = document.querySelector('.seat-number-display');
        const seatCurrentStatus = document.querySelector('.seat-current-status');
        
        if (seatVisual && seatNumberDisplay && seatCurrentStatus) {
            seatVisual.className = `seat-visual ${selectedSeat.classList[1]}`;
            seatNumberDisplay.textContent = `Seat ${selectedSeatNumber}`;
            seatCurrentStatus.textContent = `Current Status: ${selectedSeat.classList[1].charAt(0).toUpperCase() + selectedSeat.classList[1].slice(1)}`;
        }
    }
}

function startRealTimeUpdates() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
    
    refreshInterval = setInterval(refreshSeatLayout, 30000);
}

function refreshSeatLayout() {
    if (!currentShowtimeId) return;
    
    fetch(`/admin/seats/layout?showtime_id=${currentShowtimeId}`, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateSeatDisplay(data.data);
            updateStatistics(data.data);
            updateCapacityBar(data.data);
        }
    })
    .catch(error => {
        console.error('Error refreshing seat layout:', error);
    });
}

function updateSeatDisplay(seatData) {
    seatData.rows.forEach(row => {
        row.seats.forEach(seat => {
            const seatElement = document.querySelector(`[data-seat-id="${seat.seatID}"]`);
            if (seatElement) {
                seatElement.className = `seat ${seat.status} ${seat.canBeSelected && !isPastDate ? 'selectable' : 'non-selectable'}`;
                seatElement.dataset.canSelect = seat.canBeSelected && !isPastDate ? 'true' : 'false';
                
                if (seat.status === 'locked' && seat.lockInfo) {
                    updateSeatLockTimer(seatElement, seat.lockInfo.expiresAt);
                } else {
                    removeLockTimer(seatElement);
                }
            }
        });
    });
    
    initializeSeatHandlers();
}

function updateStatistics(seatData) {
    const statElements = {
        total: document.querySelector('.stat-card.total .stat-number'),
        available: document.querySelector('.stat-card.available .stat-number'),
        reserved: document.querySelector('.stat-card.reserved .stat-number'),
        disabled: document.querySelector('.stat-card.disabled .stat-number')
    };
    
    if (statElements.total) statElements.total.textContent = seatData.totalSeats;
    if (statElements.available) statElements.available.textContent = seatData.availableSeats;
    if (statElements.reserved) statElements.reserved.textContent = seatData.reservedSeats;
    if (statElements.disabled) statElements.disabled.textContent = seatData.disabledSeats;
    
    if (isToday) {
        const inProgressElement = document.querySelector('.stat-card.in-progress .stat-number');
        if (inProgressElement) inProgressElement.textContent = seatData.lockedSeats;
    }
}

function updateCapacityBar(seatData) {
    const occupancyRate = seatData.totalSeats > 0 ? 
        (seatData.reservedSeats / seatData.totalSeats) * 100 : 0;
    
    const capacityFill = document.querySelector('.capacity-fill');
    const capacityText = document.querySelector('.capacity-text');
    
    if (capacityFill) {
        capacityFill.style.width = occupancyRate + '%';
    }
    
    if (capacityText) {
        capacityText.textContent = `${seatData.reservedSeats}/${seatData.totalSeats} seats reserved (${occupancyRate.toFixed(1)}%)`;
    }
}

function updateLockTimers() {
    const lockIndicators = document.querySelectorAll('.lock-indicator[data-expires]');
    
    lockIndicators.forEach(indicator => {
        const expiresAt = new Date(indicator.dataset.expires);
        const now = new Date();
        const remainingMs = expiresAt.getTime() - now.getTime();
        
        if (remainingMs <= 0) {
            refreshSeatLayout();
        } else {
            const minutes = Math.floor(remainingMs / 60000);
            const seconds = Math.floor((remainingMs % 60000) / 1000);
            const timerElement = indicator.querySelector('.lock-timer');
            if (timerElement) {
                timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            }
        }
    });
}

function updateSeatLockTimer(seatElement, expiresAt) {
    let indicator = seatElement.querySelector('.lock-indicator');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.className = 'lock-indicator';
        indicator.innerHTML = '<i class="fas fa-lock"></i><div class="lock-timer"></div>';
        seatElement.appendChild(indicator);
    }
    indicator.dataset.expires = expiresAt;
}

function removeLockTimer(seatElement) {
    const indicator = seatElement.querySelector('.lock-indicator');
    if (indicator) {
        indicator.remove();
    }
}

// Price management functions
function editPrice() {
    document.querySelector('.price-display-group').style.display = 'none';
    document.getElementById('priceEdit').style.display = 'flex';
    document.getElementById('priceInput').focus();
}

function cancelEditPrice() {
    document.getElementById('priceEdit').style.display = 'none';
    document.querySelector('.price-display-group').style.display = 'flex';
}

function savePrice() {
    const newPrice = document.getElementById('priceInput').value;
    
    fetch('/admin/seats/price', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            hallID: currentHallId,
            showtimeID: currentShowtimeId,
            seatPrice: newPrice
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('priceDisplay').textContent = `RM ${parseFloat(newPrice).toFixed(2)}`;
            cancelEditPrice();
            showNotification('Price updated successfully', 'success');
        } else {
            showNotification('Error updating price', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating price', 'error');
    });
}

// Modal management functions
function openAddSeatsModal() {
    document.getElementById('addSeatsModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function openEditSeatModal() {
    if (!selectedSeatId) {
        showNotification('Please select a seat first by clicking on it', 'warning');
        return;
    }
    updateSelectedSeatInfo();
    document.getElementById('editSeatModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function openDeleteSeatsModal() {
    document.getElementById('deleteSeatsModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = '';
}

function addSeats() {
    const numSeats = document.getElementById('numSeatsToAdd').value;

    fetch(`/admin/seats/${currentHallId}/add`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            numSeats: parseInt(numSeats),
            showtimeID: currentShowtimeId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            closeModal('addSeatsModal');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding seats', 'error');
    });
}

function updateSeatStatus() {
    const status = document.getElementById('editStatus').value;
    const reason = document.getElementById('editReason').value;

    fetch(`/admin/seats/${selectedSeatId}/status`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            seatStatus: status,
            reason: reason,
            showtimeID: currentShowtimeId,
            date: '{{ $date }}'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Seat status updated successfully', 'success');
            closeModal('editSeatModal');
            refreshSeatLayout();
        } else {
            showNotification(data.message || 'Error updating seat status', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating seat status', 'error');
    });
}

function deleteSeats() {
    const numSeats = document.getElementById('numSeatsToDelete').value;
    const reason = document.getElementById('deleteReason').value;

    fetch(`/admin/seats/${currentHallId}/delete`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            numSeats: parseInt(numSeats),
            reason: reason,
            showtimeID: currentShowtimeId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            closeModal('deleteSeatsModal');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error deleting seats', 'error');
    });
}

// Notification system
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
    
    // Animate in
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
}

// Close modal on outside click
window.addEventListener('click', function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    });
});

// Cleanup interval on page unload
window.addEventListener('beforeunload', function() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>
@endsection

@section('styles')
<style>
/* ===== RED-BLACK THEME VARIABLES ===== */
:root {
    --primary-red: #FF5B66;
    --secondary-red: #e74c3c;
    --dark-red: #c0392b;
    --primary-black: #1a1a1a;
    --secondary-black: #2d2d2d;
    --light-black: #3a3a3a;
    --text-white: #ffffff;
    --text-gray: #b0b0b0;
    --text-muted: #808080;
    --border-color: rgba(255, 255, 255, 0.1);
    --card-bg: rgba(26, 26, 26, 0.9);
    --darker-bg: #1a1a1a;
    --border-radius: 12px;
    --red-gradient: linear-gradient(135deg, var(--primary-red), var(--secondary-red));
}


/* ===== PAGE HEADER ===== */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 30px;
}


.back-btn {
    padding: 14px 24px;
    background: var(--red-gradient);
    border: none;
    border-radius: var(--border-radius);
    color: var(--text-white);
    text-decoration: none;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.back-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 91, 102, 0.3);
    text-decoration: none;
    color: var(--text-white);
}

/* ===== SMART FILTER PANEL ===== */
.smart-filter-panel {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid var(--border-color);
    backdrop-filter: blur(10px);
}

.filter-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    color: var(--text-white);
    font-weight: 600;
    font-size: 16px;
}

.filter-header i {
    color: var(--primary-blue);
    font-size: 18px;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.filter-item {
    display: flex;
    flex-direction: column;
}

.filter-item label {
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--text-white);
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ===== NO SHOWTIMES MESSAGE ===== */
.no-showtimes-message {
    grid-column: 1 / -1;
    background: linear-gradient(135deg, rgba(255, 91, 102, 0.1), rgba(231, 76, 60, 0.05));
    border: 1px solid rgba(255, 91, 102, 0.3);
    border-radius: var(--border-radius);
    padding: 20px;
    text-align: center;
}

.no-showtimes-content i {
    font-size: 48px;
    color: var(--primary-red);
    margin-bottom: 15px;
}

.no-showtimes-content h4 {
    color: var(--text-white);
    margin-bottom: 10px;
    font-size: 20px;
}

.no-showtimes-content p {
    color: var(--text-muted);
    margin: 0;
    line-height: 1.5;
}

/* ===== FORM CONTROLS - FIXED DROPDOWN COLORS ===== */
.form-control {
    padding: 12px 16px;
    background:  var(--secondary-black);
    border: 2px solid var(--border-color);
    border-radius: 10px;
    color: #ffffff !important; /* White text */
    font-size: 14px;
    transition: all 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1);
    background: #2d3748 !important;
    color: #ffffff !important;
}

.form-control option {
    background: var(--secondary-black) !important;
    color: #ffffff !important; /* White text in options */
    padding: 8px;
}

.form-control select {
    background: #2d3748 !important;
    color: #ffffff !important;
}

/* Date input styling - WHITE calendar picker */

.date-input {
    background: var(--secondary-black) !important;
    color: #ffffff !important;
    border: 2px solid var(--border-color);
}

.date-input:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1);
}

.date-input::-webkit-calendar-picker-indicator {
    filter: invert(1) brightness(2); /* White calendar icon */
    cursor: pointer;
    opacity: 0.8;
}

.date-input::-webkit-calendar-picker-indicator:hover {
    opacity: 1;
}

/* ===== CONTEXT BANNER ===== */
.context-banner {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px 25px;
    border-radius: 16px;
    margin-bottom: 25px;
    backdrop-filter: blur(10px);
    border: 1px solid;
}

.context-banner.past {
    background: linear-gradient(135deg, rgba(255, 167, 38, 0.1), rgba(255, 193, 7, 0.05));
    border-color: rgba(255, 167, 38, 0.3);
    color: #ffa726;
}

.context-banner.today {
    background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(129, 199, 132, 0.05));
    border-color: rgba(76, 175, 80, 0.3);
    color: #4caf50;
}

.context-banner.future {
    background: linear-gradient(135deg, rgba(33, 150, 243, 0.1), rgba(100, 181, 246, 0.05));
    border-color: rgba(33, 150, 243, 0.3);
    color: #2196f3;
}
.context-icon {
    font-size: 24px;
    flex-shrink: 0;
}

.context-info {
    flex: 1;
}

.context-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 4px;
}

.context-subtitle {
    font-size: 14px;
    opacity: 0.8;
}

.context-actions .quick-stats {
    display: flex;
    gap: 15px;
}

.quick-stats .stat {
    padding: 6px 12px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.quick-stats .stat.locked {
    background: rgba(255, 91, 102, 0.2);
    color: var(--primary-red);
}

/* ===== MOVIE SHOWCASE CARD ===== */
.movie-showcase-card {
    position: relative;
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 30px;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
    border: 1px solid var(--border-color);
    backdrop-filter: blur(10px);
}

.showcase-backdrop {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.backdrop-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: blur(20px) brightness(0.3);
}

.backdrop-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.6));
}

.showcase-content {
    position: relative;
    z-index: 2;
    display: flex;
    gap: 30px;
    padding: 40px;
    align-items: flex-start;
}

.movie-poster-section {
    flex-shrink: 0;
}

.poster-frame {
    position: relative;
    width: 240px;
    height: 360px;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
}

.poster-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.poster-shine {
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transform: rotate(45deg);
    animation: shine 3s infinite;
}

@keyframes shine {
    0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
    50% { transform: translateX(100%) translateY(100%) rotate(45deg); }
    100% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
}

.movie-details-section {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.movie-header .movie-title {
    margin: 0 0 15px 0;
    color: var(--text-white);
    font-size: 28px;
    font-weight: 800;
    line-height: 1.2;
}

.movie-metadata {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.showtime-badge, .hall-badge, .date-badge {
    padding: 8px 16px;
    border-radius: 25px;
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    backdrop-filter: blur(10px);
}

.showtime-badge {
    background: rgba(58, 134, 255, 0.2);
    color: var(--primary-blue);
    border: 1px solid rgba(58, 134, 255, 0.3);
}

.hall-badge {
    background: rgba(131, 56, 236, 0.2);
    color: var(--primary-purple);
    border: 1px solid rgba(131, 56, 236, 0.3);
}

.date-badge {
    background: rgba(6, 214, 160, 0.2);
    color: var(--primary-mint);
    border: 1px solid rgba(6, 214, 160, 0.3);
}

.movie-tags {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.tag {
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.tag.genre {
    background: rgba(131, 56, 236, 0.2);
    color: var(--primary-purple);
    border: 1px solid rgba(131, 56, 236, 0.3);
}

.tag.language {
    background: rgba(6, 214, 160, 0.2);
    color: var(--primary-mint);
    border: 1px solid rgba(6, 214, 160, 0.3);
}

.tag.duration, .tag.rating {
    background: rgba(255, 91, 102, 0.2);
    color: var(--primary-red);
    border: 1px solid rgba(255, 91, 102, 0.3);
}

.movie-description p {
    color: var(--text-muted);
    line-height: 1.6;
    font-size: 14px;
    margin: 0;
}

.capacity-info {
    margin-top: auto;
}

.capacity-bar {
    height: 8px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 8px;
}

.capacity-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-mint), var(--primary-blue));
    border-radius: 4px;
    transition: width 0.3s ease;
}

.capacity-text {
    font-size: 13px;
    color: var(--text-muted);
    font-weight: 500;
}


/* ===== SEAT MANAGEMENT INTERFACE ===== */
.seat-management-interface {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 20px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
    border: 1px solid var(--border-color);
    backdrop-filter: blur(10px);
}

.interface-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}

.interface-title {
    margin: 0;
    color: var(--text-white);
    font-size: 22px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 12px;
}

.interface-title i {
    color: var(--primary-blue);
}

.interface-controls {
    display: flex;
    align-items: center;
    gap: 25px;
    flex-wrap: wrap;
}

/* ===== PRICE CONTROL ===== */
.price-control-compact {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.price-label {
    font-size: 14px;
    color: var(--text-muted);
    font-weight: 500;
}

.price-display-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.price-value {
    font-weight: 700;
    font-size: 16px;
    color: var(--primary-mint);
}

.edit-price-btn {
    background: none;
    border: none;
    color: var(--primary-mint);
    cursor: pointer;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.2s ease;
}

.edit-price-btn:hover {
    background: rgba(58, 134, 255, 0.1);
    transform: scale(1.1);
}

.price-edit-group {
    display: none;
    align-items: center;
    gap: 8px;
}

.price-input {
    width: 80px;
    padding: 6px 10px;
    background: var(--darker-bg);
    border: 1px solid var(--border-color);
    border-radius: 6px;
    color: var(--text-white);
    font-size: 14px;
}

.save-price-btn, .cancel-price-btn {
    background: none;
    border: 1px solid;
    padding: 6px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.save-price-btn {
    color: var(--primary-red);
    border-color: var(--primary-red);
}

.save-price-btn:hover {
    background: var(--primary-red);
    color: white;
}

.cancel-price-btn {
    color: var(--text-muted);
    border-color: var(--text-muted);
}

.cancel-price-btn:hover {
    background: var(--text-muted);
    color: var(--primary-black);
}

/* ===== ACTION CONTROLS ===== */
.action-controls {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.control-btn {
    padding: 12px 20px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.control-btn.add-seats {
    background: var(--primary-mint);
    color: white;
}

.control-btn.add-seats:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 91, 102, 0.3);
}

.control-btn.edit-seat {
    background: var(--primary-blue);
    color: white;
}

.control-btn.edit-seat:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

.control-btn.delete-seats {
    background: var(--primary-red);
    color: white;
}

.control-btn.delete-seats:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 91, 102, 0.3);
}


/* ===== CINEMA SCREEN ===== */
.cinema-screen {
    position: relative;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-align: center;
    padding: 15px;
    margin: 0 auto 40px;
    border-radius: 25px;
    font-weight: bold;
    font-size: 18px;
    letter-spacing: 3px;
    width: 80%;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    overflow: hidden;
}

.screen-text {
    position: relative;
    z-index: 2;
}

.screen-glow {
    position: absolute;
    bottom: -10px;
    left: 10%;
    right: 10%;
    height: 20px;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    border-radius: 50%;
    filter: blur(10px);
}


/* ===== SEAT GRID ===== */
.seat-grid-container {
    margin: 40px 0;
}

.seat-grid {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 30px;
    background: linear-gradient(135deg, rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.1));
    border-radius: 20px;
    backdrop-filter: blur(5px);
}

.seat-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.row-label {
    font-weight: 800;
    color: var(--primary-blue);
    font-size: 18px;
    width: 30px;
    text-align: center;
}

.row-seats {
    display: flex;
    gap: 4px;
    align-items: center;
}

.seat {
    width: 45px;
    height: 45px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
    position: relative;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 2px solid;
    cursor: default;
}

.seat.selectable {
    cursor: pointer;
}

.seat.selectable:hover {
    transform: translateY(-3px) scale(1.05);
}


/* Seat status styles */
.seat.available {
    background: linear-gradient(135deg, #ffffff, #f7fafc);
    color: #2d3748;
    border-color: #e2e8f0;
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.1);
}

.seat.available.selectable:hover {
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
    border-color: var(--primary-blue);
}

.seat.reserved {
    background: linear-gradient(135deg, #4a5568, #2d3748);
    color: white;
    border-color: #1a202c;
    box-shadow: 0 4px 15px rgba(74, 85, 104, 0.3);
}

.seat.locked {
    background: linear-gradient(135deg, var(--primary-red), rgba(255, 91, 102, 0.8));
    color: white;
    border-color: rgba(255, 91, 102, 0.5);
    animation: pulse-lock 2s infinite;
    box-shadow: 0 4px 15px rgba(255, 91, 102, 0.4);
}

@keyframes pulse-lock {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.8; transform: scale(0.98); }
}

.seat.disabled {
    background: linear-gradient(135deg, #1a202c, #2d3748);
    color: #4a5568;
    border-color: #2d3748;
    opacity: 0.6;
}

.seat.selected {
    background: linear-gradient(135deg, var(--primary-blue), rgba(58, 134, 255, 0.8));
    color: white;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.3), 0 8px 25px rgba(58, 134, 255, 0.4);
    transform: translateY(-3px) scale(1.1);
}

.seat-number {
    position: relative;
    z-index: 2;
}

.aisle-space {
    width: 20px;
}

/* Lock indicator */
.lock-indicator {
    position: absolute;
    top: -8px;
    right: -8px;
    background: rgba(192, 57, 43, 0.9);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    border: 2px solid white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.lock-timer {
    position: absolute;
    top: 25px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 600;
    white-space: nowrap;
}

/* ===== EMPTY SEAT GRID ===== */
.empty-seat-grid {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-muted);
}

.empty-icon {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: 0.6;
}

.empty-seat-grid h4 {
    font-size: 24px;
    color: var(--text-white);
    margin-bottom: 12px;
}

.empty-seat-grid p {
    font-size: 16px;
    margin-bottom: 30px;
}

/* ===== STATISTICS PANEL ===== */
.statistics-panel {
    margin: 30px 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.stat-card.total .stat-icon {
    background: var(--red-gradient);
    color: white;
}

.stat-card.available .stat-icon {
    background: linear-gradient(135deg, #48bb78, rgba(72, 187, 120, 0.8));
    color: white;
}

.stat-card.reserved .stat-icon {
    background: var(--red-gradient);
    color: white;
}

.stat-card.in-progress .stat-icon {
    background: linear-gradient(135deg, var(--secondary-red), var(--dark-red));
    color: white;
}

.stat-card.disabled .stat-icon {
    background: linear-gradient(135deg, var(--secondary-black), var(--light-black));
    color: var(--text-muted);
}

.stat-content {
    flex: 1;
}

.stat-number {
    font-size: 24px;
    font-weight: 800;
    color: var(--text-white);
    margin-bottom: 4px;
}

.stat-label {
    font-size: 14px;
    color: var(--text-muted);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ===== LEGEND SECTION ===== */
.legend-section {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 25px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
}

.legend-title {
    margin: 0 0 20px 0;
    color: var(--text-white);
    font-size: 18px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
}

.legend-title i {
    color: var(--primary-blue);
}

.legend-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}


.legend-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.02);
    transition: all 0.2s ease;
}

.legend-item:hover {
    background: rgba(255, 255, 255, 0.05);
}

.legend-seat {
    width: 35px;
    height: 35px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
    position: relative;
    border: 2px solid;
}

.legend-seat.available {
    background: linear-gradient(135deg, #ffffff, #f7fafc);
    color: #2d3748;
    border-color: #e2e8f0;
}

.legend-seat.reserved {
    background: linear-gradient(135deg, #4a5568, #2d3748);
    color: white;
    border-color: #1a202c;
}

.legend-seat.locked {
    background: linear-gradient(135deg, var(--primary-red), rgba(255, 91, 102, 0.8));
    color: white;
    border-color: rgba(255, 91, 102, 0.5);
}

.legend-seat.disabled {
    background: linear-gradient(135deg, #1a202c, #2d3748);
    color: #4a5568;
    border-color: #2d3748;
    opacity: 0.6;
}

.legend-seat.selected {
    background: linear-gradient(135deg, var(--primary-blue), rgba(58, 134, 255, 0.8));
    color: white;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 2px rgba(58, 134, 255, 0.3);
}

.legend-lock {
    position: absolute;
    top: -6px;
    right: -6px;
    background: rgba(255, 91, 102, 0.9);
    color: white;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 8px;
}

.legend-text {
    color: var(--text-color);
    font-weight: 500;
    font-size: 14px;
}
/* ===== NO SELECTION STATE ===== */
.no-selection-state {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 500px;
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 20px;
    backdrop-filter: blur(10px);
    border: 1px solid var(--border-color);
}

.no-selection-content {
    text-align: center;
    max-width: 500px;
}

.no-selection-icon {
    font-size: 80px;
    margin-bottom: 30px;
    opacity: 0.8;
    color: var(--primary-red);
}

.no-selection-content h3 {
    font-size: 28px;
    color: var(--text-color);
    margin-bottom: 16px;
    font-weight: 700;
}

.no-selection-content p {
    font-size: 16px;
    color: var(--text-muted);
    margin-bottom: 40px;
    line-height: 1.6;
}

.selection-guide {
    display: flex;
    justify-content: center;
    gap: 30px;
    flex-wrap: wrap;
}

.guide-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.step-number {
    width: 40px;
    height: 40px;
    background: var(--primary-gradient);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 18px;
}

.step-text {
    color: var(--text-muted);
    font-size: 14px;
    font-weight: 500;
    text-align: center;
}

/* ===== MODAL STYLES - WHITE/BLACK THEME WITH BLUE NOTES ===== */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.8);
    backdrop-filter: blur(5px);
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 20px;
    width: calc(100vw - 40px);
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    animation: modalSlideIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-50px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.modal-header {
    padding: 25px 30px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h4 {
    margin: 0;
    color: var(--text-color);
    font-size: 20px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
}


.close-modal {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--text-muted);
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.close-modal:hover {
    color: var(--text-color);
    background: rgba(255, 255, 255, 0.1);
    transform: scale(1.1);
}

.modal-body {
    padding: 30px;
}

.modal-info {
    background: rgba(255, 255, 255, 0.02);
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
}

.info-label {
    color: var(--text-muted);
    font-size: 14px;
    font-weight: 500;
}

.info-value {
    color: var(--text-color);
    font-weight: 700;
    font-size: 16px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    color: var(--text-color);
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.selected-seat-info {
    background: rgba(255, 255, 255, 0.02);
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.seat-preview {
    display: flex;
    align-items: center;
    gap: 15px;
}

.seat-visual {
    width: 45px;
    height: 45px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
    border: 2px solid;
}

.seat-details {
    flex: 1;
}

.seat-number-display {
    font-size: 18px;
    font-weight: 700;
    color: var(--text-color);
    margin-bottom: 4px;
}

.seat-current-status {
    font-size: 14px;
    color: var(--text-muted);
}

/* Modal notes - BLUE theme */
.modal-note, .modal-warning {
    padding: 15px;
    border-radius: 10px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 14px;
    line-height: 1.5;
}

.modal-warning,.modal-note {
    background: rgba(255, 167, 38, 0.1);
    border: 1px solid rgba(255, 167, 38, 0.2);
    color: #ffa726;
}

.modal-warning strong {
    font-weight: 700;
}

.modal-footer {
    padding: 25px 30px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    gap: 15px;
    justify-content: flex-end;
}

.modal-btn {
    padding: 14px 24px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.modal-btn.primary {
    background: var(--primary-mint);
    color: black;
}

.modal-btn.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(6, 214, 160, 0.3);
}

.modal-btn.danger {
    background: var(--primary-red);
    color: white;
}

.modal-btn.danger:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 91, 102, 0.3);
}

.modal-btn.secondary {
    background: var(--darker-bg);
    color: var(--text-color);
    border: 1px solid var(--border-color);
}

.modal-btn.secondary:hover {
    background: rgba(255, 255, 255, 0.1);
}

/* ===== NOTIFICATION SYSTEM ===== */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1001;
    opacity: 0;
    transform: translateX(20%);
    max-width: 400px;
}

.notification.show {
    opacity: 1;
    transform: translateX(0);
}

.notification-content {
    background: linear-gradient(135deg, var(--primary-black), rgba(0, 0, 0, 0.9));
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(20px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
}

.notification.success{
    background: black;
}
.notification.success .notification-content {
    background: linear-gradient(135deg, var(--primary-black), rgba(0, 0, 0, 0.95));
}

.notification.error .notification-content {
    border-color: var(--primary-red);
    color: var(--primary-red);
    background: linear-gradient(135deg, var(--primary-black), rgba(0, 0, 0, 0.95));
}

.notification.warning .notification-content {
    border-color: #ffa726;
    color: #ffa726;
    background: linear-gradient(135deg, var(--primary-black), rgba(0, 0, 0, 0.95));
}

.notification-content i {
    font-size: 20px;
    flex-shrink: 0;
    color: inherit;
}

.notification-content span {
    flex: 1;
    color: var(--text-white);
    font-weight: 500;
}

.notification-content button {
    background: none;
    border: none;
    color: var(--text-gray);
    cursor: pointer;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.2s ease;
}

.notification-content button:hover {
    background: rgba(255, 255, 255, 0.1);
    color: var(--text-white);
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 1200px) {
    .showcase-content {
        flex-direction: column;
        text-align: center;
    }
    
    .poster-frame {
        width: 200px;
        height: 300px;
        margin: 0 auto;
    }
    
    .interface-header {
        flex-direction: column;
        align-items: stretch;
        gap: 20px;
    }
    
    .interface-controls {
        justify-content: center;
    }
}

@media (max-width: 768px) {
    .seat-management-container {
        padding: 15px;
    }
    
    .page-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .filter-grid {
        grid-template-columns: 1fr;
    }
    
    .context-banner {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .showcase-content {
        padding: 25px;
    }
    
    .poster-frame {
        width: 180px;
        height: 270px;
    }
    
    .movie-header .movie-title {
        font-size: 24px;
    }
    
    .movie-metadata {
        justify-content: center;
    }
    
    .interface-controls {
        flex-direction: column;
    }
    
    .action-controls {
        justify-content: center;
    }
    
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }
    
    .legend-grid {
        grid-template-columns: 1fr;
    }
    
    .seat {
        width: 40px;
        height: 40px;
        font-size: 13px;
    }
    
    .row-label {
        font-size: 16px;
        width: 25px;
    }
    
    .modal-content {
        width: calc(100vw - 20px);
    }
    
    .modal-footer {
        flex-direction: column;
    }
    
    .modal-btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .page-title {
        font-size: 28px;
    }
    
    .poster-frame {
        width: 160px;
        height: 240px;
    }
    
    .movie-header .movie-title {
        font-size: 20px;
    }
    
    .seat {
        width: 35px;
        height: 35px;
        font-size: 12px;
    }
    
    .seat-grid {
        padding: 20px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .selection-guide {
        flex-direction: column;
        gap: 20px;
    }
}

/* ===== ACCESSIBILITY ===== */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

@media (prefers-contrast: high) {
    .seat, .legend-seat {
        border-width: 3px;
    }
    
    .modal-content, .smart-filter-panel, .context-banner {
        border-width: 2px;
    }
}

/* Focus styles for accessibility */
.seat.selectable:focus,
.control-btn:focus,
.modal-btn:focus,
.form-control:focus,
.back-btn:focus {
    outline: 3px solid var(--primary-blue);
    outline-offset: 2px;
}

/* ===== SCROLLBAR STYLING ===== */
*::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

*::-webkit-scrollbar-track {
    background: rgba(41, 39, 40, 0.3);
    border-radius: 10px;
}

*::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--primary-red), rgba(255, 91, 102, 0.8));
    border-radius: 10px;
    transition: all 0.3s ease;
}

*::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, rgba(255, 91, 102, 0.9), var(--primary-red));
    box-shadow: 0 0 8px rgba(255, 91, 102, 0.5);
}

*::-webkit-scrollbar-corner {
    background: rgba(41, 39, 40, 0.3);
}

/* Firefox scrollbar support */
* {
    scrollbar-width: thin;
    scrollbar-color: var(--primary-red) rgba(41, 39, 40, 0.3);
}

</style>
@endsection