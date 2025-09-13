@extends('admin.adminMaster')

@section('title', 'Hall Management')

@section('content')
<div class="hall-management-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-title-section">
            <h1 class="page-title">Hall Management</h1>
        </div>
        
        <!-- Date Selector -->
        <div class="date-controls">
            <label for="dateSelect">Select Date:</label>
            <input type="date" id="dateSelect" class="form-control" 
                   value="{{ $selectedDate }}" 
                   min="{{ $minDate }}" 
                   max="{{ $maxDate }}">
        </div>
    </div>
    
    <!-- Cinema Selection Tabs -->
    <div class="cinema-tabs">
        @foreach($cinemas as $cinema)
            <button type="button" class="cinema-tab {{ $selectedCinemaId == $cinema->cinemaID ? 'active' : '' }}" 
                    data-cinema-id="{{ $cinema->cinemaID }}"
                    onclick="window.location.href='{{ route('admin.halls.index') }}?cinema={{ $cinema->cinemaID }}&date={{ $selectedDate }}'">
                <i class="fas fa-map-marker-alt"></i>
                {{ $cinema->cinemaName }}
            </button>
        @endforeach
    </div>

    <!-- Control Bar -->
    <div class="control-bar">
        <!-- Status Filters -->
        <div class="filter-group">
            <label>Filter by Status:</label>
            <div class="filter-buttons">
                <button type="button" class="filter-btn active" data-status="all">
                    <i class="fas fa-th"></i> All Halls
                </button>
                <!-- Dynamic filter buttons based on date -->
                @php
                    $isPastDate = \Carbon\Carbon::parse($selectedDate)->isPast() && 
                                 $selectedDate !== \Carbon\Carbon::now('Asia/Kuala_Lumpur')->toDateString();
                    $isToday = $selectedDate === \Carbon\Carbon::now('Asia/Kuala_Lumpur')->toDateString();
                    $isFuture = \Carbon\Carbon::parse($selectedDate)->isFuture();
                @endphp
                
                @if(!$isPastDate)
                    <button type="button" class="filter-btn" data-status="available">
                        <i class="fas fa-door-open"></i> Available
                    </button>
                    <button type="button" class="filter-btn" data-status="occupied">
                        <i class="fas fa-film"></i> Occupied
                    </button>
                    <button type="button" class="filter-btn" data-status="maintenance">
                        <i class="fas fa-tools"></i> Maintenance
                    </button>
                    <button type="button" class="filter-btn" data-status="cleaning">
                        <i class="fas fa-broom"></i> Cleaning
                    </button>
                @endif
            </div>
        </div>
        
        @if(!$isPastDate)
            <button type="button" class="add-hall-btn" id="addHallBtn">
                <i class="fas fa-plus"></i> Add New Hall
            </button>
        @endif
    </div>

    <!-- Date Info Banner -->
    <div class="date-info-banner">
        <div class="date-info-content">
            <i class="fas fa-calendar-alt"></i>
            <span>Viewing halls for 
                @if($isToday)
                    <strong>Today</strong> ({{ \Carbon\Carbon::parse($selectedDate)->format('F j, Y') }})
                @else
                    <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('F j, Y') }}</strong>
                @endif
            </span>
            @if($isToday)
                <div class="live-indicator">
                    <span class="live-dot"></span>
                    <span>Live Status - Real Time: <span id="currentTime"></span></span>
                </div>
            @endif
        </div>
    </div>

    <!-- Halls Grid - ALL DATA FROM BACKEND -->
    <div class="halls-grid" id="hallsGrid">
        @foreach($halls as $hall)
            @php
                $currentShowtime = $currentShowtimes[$hall->hallID] ?? null;
                $hallShowtimes = $dateShowtimes[$hall->hallID] ?? collect();
                $hallStatus = $hall->calculated_status; // FROM BACKEND
                $hallNotes = $hall->calculated_notes; // FROM BACKEND
            @endphp
            
            <div class="hall-card {{ $hallStatus }}" data-id="{{ $hall->hallID }}" data-status="{{ $hallStatus }}">
                <div class="hall-header">
                    <div class="hall-title-section">
                        <h4>{{ $hall->hallName }}</h4>
                    </div>
                    <div class="hall-status-badge {{ $hallStatus }}">
                        @if(!$isPastDate)
                            @switch($hallStatus)
                                @case('occupied')
                                    <i class="fas fa-film"></i>
                                    <span>{{ $isToday ? 'Now Showing' : 'Has Shows' }}</span>
                                    @break
                                @case('available')
                                    <i class="fas fa-door-open"></i>
                                    <span>Available</span>
                                    @break
                                @case('maintenance')
                                    <i class="fas fa-tools"></i>
                                    <span>Maintenance</span>
                                    @break
                                @case('cleaning')
                                    <i class="fas fa-broom"></i>
                                    <span>Cleaning</span>
                                    @break
                            @endswitch
                        @else
                            <i class="fas fa-history"></i>
                            <span>{{ $hallShowtimes->count() ?? 0 }} Shows</span>
                        @endif
                    </div>
                </div>
                
                <!-- Movie Information Section - ALL DATA FROM BACKEND -->
                <div class="movie-info-section">
                    @if($hallShowtimes->isNotEmpty())
                        @if($currentShowtime && $isToday)
                            <!-- Currently Playing -->
                            <div class="current-movie">
                                <div class="current-movie-header">
                                    <i class="fas fa-play-circle"></i>
                                    <span>Currently Playing</span>
                                </div>
                                <div class="movie-title">{{ $currentShowtime->movie->movieTitle }}</div>
                                <div class="show-time current">
                                    {{ \Carbon\Carbon::parse($currentShowtime->startTime)->format('g:i A') }} - 
                                    {{ \Carbon\Carbon::parse($currentShowtime->endTime)->format('g:i A') }}
                                </div>
                            </div>
                        @endif
                        
                        <!-- Schedule -->
                        <div class="schedule-section">
                            <div class="schedule-header">
                                <i class="fas fa-calendar-day"></i>
                                <span>{{ $hallShowtimes->count() }} Shows {{ $isFuture ? 'Scheduled' : ($isToday ? 'Today' : 'Were Scheduled') }}</span>
                            </div>
                            <div class="schedule-list">
                                @foreach($hallShowtimes->take(4) as $showtime)
                                    <div class="schedule-item {{ $currentShowtime && $currentShowtime->showtimeID === $showtime->showtimeID ? 'current' : '' }}">
                                        <div class="schedule-content">
                                            <div class="movie-name">{{ $showtime->movie->movieTitle }}</div>
                                            <div class="movie-genre">{{ $showtime->movie->genre ?? 'Action' }}</div>
                                        </div>
                                        <div class="time-slot">
                                            {{ \Carbon\Carbon::parse($showtime->startTime)->format('g:i A') }} - 
                                            {{ \Carbon\Carbon::parse($showtime->endTime)->format('g:i A') }}
                                        </div>
                                    </div>
                                @endforeach
                                @if($hallShowtimes->count() > 4)
                                    <div class="more-shows">
                                        <i class="fas fa-plus-circle"></i>
                                        +{{ $hallShowtimes->count() - 4 }} more shows
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="no-shows">
                            <div class="no-shows-icon">
                                <i class="fas fa-calendar-times"></i>
                            </div>
                            <div class="no-shows-content">
                                <span class="no-shows-title">No Shows Scheduled</span>
                                @if($isFuture)
                                    <span class="no-shows-subtitle">Available for movie assignment</span>
                                @elseif($isPastDate)
                                    <span class="no-shows-subtitle">Hall was not in use</span>
                                @else
                                    <span class="no-shows-subtitle">Available for booking</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
                
                <!-- Hall Notes - FROM BACKEND -->
                @if($hallNotes && !$isPastDate)
                    <div class="hall-notes">
                        <i class="fas fa-info-circle"></i>
                        <span>{{ $hallNotes }}</span>
                    </div>
                @endif
                
                <!-- Hall Actions -->
                @if(!$isPastDate)
                    <div class="hall-actions">
                        <button type="button" class="action-btn edit-btn" data-hall-id="{{ $hall->hallID }}">
                            <i class="fas fa-edit"></i> Edit Hall
                        </button>
                        @if($hallStatus === 'available' && $isFuture)
                            <button type="button" class="action-btn assign-btn" data-hall-id="{{ $hall->hallID }}" data-hall-name="{{ $hall->hallName }}">
                                <i class="fas fa-plus-circle"></i> Assign Movie
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Empty State -->
    @if($halls->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-building"></i>
            </div>
            <h3>No Halls Found</h3>
            <p>No halls are available for the selected cinema. Add a new hall to get started.</p>
            @if(!$isPastDate)
                <button type="button" class="add-hall-btn" onclick="document.getElementById('addHallBtn').click()">
                    <i class="fas fa-plus"></i> Add Your First Hall
                </button>
            @endif
        </div>
    @endif
</div>

<!-- Add/Edit Hall Modal -->
<div id="hallModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4 id="modalTitle">Add New Hall</h4>
            <button type="button" class="close-modal">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="hallForm">
            @csrf
            <div class="modal-body">
                <input type="hidden" id="hallID" name="hallID">
                <input type="hidden" id="cinemaID" name="cinemaID" value="{{ $selectedCinemaId }}">
                <input type="hidden" id="selectedDate" name="date" value="{{ $selectedDate }}">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="hallName">
                            <i class="fas fa-door-open"></i> Hall Name
                        </label>
                        <input type="text" id="hallName" name="hallName" class="form-control" 
                               placeholder="Enter hall name (e.g., Hall 7)" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="hallNotes">
                        <i class="fas fa-sticky-note"></i> Notes
                    </label>
                    <textarea id="hallNotes" name="hallNotes" class="form-control" rows="4" 
                              placeholder="Any additional notes about this hall..."></textarea>
                </div>

                <!-- Status Change Section (Only for Today/Future dates) -->
                <div id="statusChangeSection" style="display: none;">
                    <div class="form-group">
                        <label for="hallStatus">
                            <i class="fas fa-cog"></i> Hall Status
                        </label>
                        <select id="hallStatus" name="hallStatus" class="form-control dropdown-dark">
                            <option value="">Keep current status</option>
                        </select>
                        <small class="form-text status-help-text"></small>
                        <div id="statusRestrictionWarning" class="restriction-warning" style="display: none;">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Cannot change status while hall is occupied or cleaning. Please wait for shows to end.</span>
                        </div>
                    </div>
                </div>

                <!-- Showtime Editing Section (Only for Future dates) -->
                <div id="showtimeEditSection" style="display: none;">
                    <div class="section-title">
                        <i class="fas fa-clock"></i> Manage Scheduled Movies
                    </div>
                    <div id="showtimesList"></div>
                </div>
                
                <div class="form-info">
                    <i class="fas fa-lightbulb"></i>
                    <div class="info-content">
                        <strong>Note:</strong> New halls are automatically set to "Available" status. 
                        Status updates dynamically based on scheduled movies and maintenance.
                    </div>
                </div>
            </div>
        </form>
        
        <!-- Buttons placed BELOW all hall information -->
        <div class="modal-footer">
            <button type="submit" class="modal-btn save-btn" form="hallForm">
                <i class="fas fa-save"></i> Save Hall
            </button>
            <button type="button" class="modal-btn delete-btn" id="deleteHallBtn" style="display:none;">
                <i class="fas fa-trash-alt"></i> Delete Hall
            </button>
            <button type="button" class="modal-btn assign-btn" id="assignMovieModalBtn" style="display:none;">
                <i class="fas fa-plus-circle"></i> Assign Movie
            </button>
        </div>
    </div>
</div>

<!-- Assign Movie Modal -->
<div id="assignMovieModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4><i class="fas fa-film"></i> Assign Movie to <span id="assignHallName"></span></h4>
            <button type="button" class="close-modal-assign">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="assignMovieForm">
            @csrf
            <div class="modal-body">
                <input type="hidden" id="assignHallID" name="hallID">
                <input type="hidden" id="assignDate" name="date" value="{{ $selectedDate }}">
                
                <div class="form-group">
                    <label for="movieSelect">
                        <i class="fas fa-film"></i> Select Movie
                    </label>
                    <select id="movieSelect" name="movieID" class="form-control dropdown-dark" required>
                        <option value="">-- Select a Movie --</option>
                        @if(isset($movies))
                            @foreach($movies as $movie)
                                <option value="{{ $movie->movieID }}" data-duration="{{ $movie->duration }}">
                                    {{ $movie->movieTitle }} ({{ $movie->duration }} mins)
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="startTime">
                            <i class="fas fa-clock"></i> Start Time
                        </label>
                        <input type="time" id="startTime" name="startTime" class="form-control time-input" required>
                    </div>
                    <div class="form-group">
                        <label>
                            <i class="fas fa-clock"></i> End Time
                        </label>
                        <input type="text" id="endTimeDisplay" class="form-control" readonly 
                               placeholder="Select movie and start time">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="assignNotes">
                        <i class="fas fa-sticky-note"></i> Notes (Optional)
                    </label>
                    <textarea id="assignNotes" name="notes" class="form-control" rows="3" 
                              placeholder="Any notes for this showtime..."></textarea>
                </div>

                <!-- Time Conflict Warning -->
                <div id="timeConflictWarning" class="conflict-warning" style="display: none;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Time slot conflicts with existing showtime. Please choose another time.</span>
                </div>
            </div>
        </form>
        <!-- ASSIGN MOVIE BUTTON PLACED BELOW ALL MOVIE INFORMATION -->
        <div class="modal-footer">
            <button type="submit" class="modal-btn save-btn">
                <i class="fas fa-check"></i> Assign Movie
            </button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// FRONTEND JAVASCRIPT - UI LOGIC ONLY, NO BACKEND CALCULATIONS
document.addEventListener('DOMContentLoaded', function() {
    // Elements - UI ONLY
    const dateSelect = document.getElementById('dateSelect');
    const hallsGrid = document.getElementById('hallsGrid');
    const filterButtons = document.querySelectorAll('.filter-btn');
    const addHallBtn = document.getElementById('addHallBtn');
    const hallModal = document.getElementById('hallModal');
    const assignMovieModal = document.getElementById('assignMovieModal');
    const modalTitle = document.getElementById('modalTitle');
    const hallForm = document.getElementById('hallForm');
    const assignMovieForm = document.getElementById('assignMovieForm');
    const hallIDInput = document.getElementById('hallID');
    const deleteHallBtn = document.getElementById('deleteHallBtn');
    const assignMovieModalBtn = document.getElementById('assignMovieModalBtn');
    const movieSelect = document.getElementById('movieSelect');
    const startTimeInput = document.getElementById('startTime');
    const endTimeDisplay = document.getElementById('endTimeDisplay');
    
    // UI STATE - FRONTEND ONLY
    let currentFilter = 'all';
    let isEditing = false;
    let currentHallId = null;
    let currentCinemaId = {{ $selectedCinemaId }};
    let selectedDate = '{{ $selectedDate }}';
    let moviesToRemove = []; // Track movies to be removed
    let conflictCheckInProgress = false; // FIXED: Prevent duplicate conflict checks

    // Date type flags - FROM BACKEND
    const isToday = selectedDate === '{{ \Carbon\Carbon::now("Asia/Kuala_Lumpur")->toDateString() }}';
    const isPastDate = '{{ $isPastDate ? "true" : "false" }}' === 'true';
    const isFuture = '{{ $isFuture ? "true" : "false" }}' === 'true';

    // Update current time display - UI ONLY
    @if($isToday)
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit' 
        });
        const currentTimeElement = document.getElementById('currentTime');
        if (currentTimeElement) {
            currentTimeElement.textContent = timeString;
        }
    }
    
    updateCurrentTime();
    setInterval(updateCurrentTime, 1000);
    
    // Auto-refresh hall status - BACKEND DATA FETCH
    setInterval(function() {
        fetch(`/admin/halls/status?cinema=${currentCinemaId}&date={{ $selectedDate }}`)
            .then(response => response.json())
            .then(data => {
                updateHallStatuses(data);
            })
            .catch(error => {
                console.log('Auto-refresh failed:', error);
            });
    }, 30000);
    @endif

    // UI EVENT HANDLERS - FRONTEND ONLY

    // Date navigation
    dateSelect.addEventListener('change', function() {
        const selectedDate = this.value;
        window.location.href = `{{ route('admin.halls.index') }}?cinema=${currentCinemaId}&date=${selectedDate}`;
    });

    // Filter functionality - UI ONLY
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const status = this.dataset.status;
            
            filterButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            currentFilter = status;
            filterHalls(status);
        });
    });

    function filterHalls(status) {
        const hallCards = document.querySelectorAll('.hall-card');
        let visibleCount = 0;
        
        hallCards.forEach(card => {
            if (status === 'all' || card.dataset.status === status) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        updateFilterCounts();
    }

    // Modal management - UI ONLY
    if (addHallBtn) {
        addHallBtn.addEventListener('click', function() {
            openAddModal();
        });
    }

    function openAddModal() {
        isEditing = false;
        currentHallId = null;
        modalTitle.innerHTML = '<i class="fas fa-plus"></i> Add New Hall';
        deleteHallBtn.style.display = 'none';
        assignMovieModalBtn.style.display = 'none';
        document.getElementById('statusChangeSection').style.display = 'none';
        document.getElementById('showtimeEditSection').style.display = 'none';
        
        // FIXED: Show the info note only for add mode
        const addHallInfo = document.getElementById('addHallInfo');
        if (addHallInfo) {
            addHallInfo.style.display = 'block';
        }
        
        resetForm();
        hallModal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    // Edit hall - FETCH DATA FROM BACKEND
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-btn')) {
            const hallId = e.target.closest('.edit-btn').dataset.hallId;
            openEditModal(hallId);
        }
        
        if (e.target.closest('.assign-btn')) {
            const btn = e.target.closest('.assign-btn');
            const hallId = btn.dataset.hallId;
            const hallName = btn.dataset.hallName;
            openAssignModal(hallId, hallName);
        }
    });

    function openEditModal(hallId) {
        // FETCH DATA FROM BACKEND
        fetch(`/admin/halls/${hallId}?date=${selectedDate}`)
            .then(response => response.json())
            .then(hall => {
                isEditing = true;
                currentHallId = hallId;
                modalTitle.innerHTML = '<i class="fas fa-edit"></i> Edit Hall';
                deleteHallBtn.style.display = 'block';
                moviesToRemove = []; // Reset removal list
                
                // FIXED: Hide the info note for edit mode
                const addHallInfo = document.getElementById('addHallInfo');
                if (addHallInfo) {
                    addHallInfo.style.display = 'none';
                }
                
                // Populate form with BACKEND DATA
                hallIDInput.value = hall.hallID;
                document.getElementById('hallName').value = hall.hallName;
                document.getElementById('cinemaID').value = hall.cinemaID;
                document.getElementById('hallNotes').value = hall.hallNotes || '';
                
                // Setup sections based on BACKEND PERMISSIONS
                if (hall.canChangeMaintenance && (isToday || isFuture)) {
                    setupStatusChangeSection(hall);
                }
                
                if (hall.canEditShowtimes && isFuture) {
                    setupShowtimeEditSection(hall);
                }
                
                // FIXED: Hide Assign Movie button for future dates in Edit modal
                assignMovieModalBtn.style.display = 'none';
                
                hallModal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('Error', 'Unable to load hall information.', 'error');
            });
    }

    function setupStatusChangeSection(hall) {
        const statusSection = document.getElementById('statusChangeSection');
        const statusSelect = document.getElementById('hallStatus');
        const helpText = document.querySelector('.status-help-text');
        const warningDiv = document.getElementById('statusRestrictionWarning');
        
        statusSection.style.display = 'block';
        statusSelect.innerHTML = '<option value="">Keep current status</option>';
        statusSelect.disabled = false;
        warningDiv.style.display = 'none';
        
        // Use BACKEND DATA for available statuses
        if (hall.availableStatuses.length > 0) {
            hall.availableStatuses.forEach(status => {
                const option = document.createElement('option');
                option.value = status;
                option.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                statusSelect.appendChild(option);
            });
            
            if (isToday) {
                helpText.textContent = 'Emergency maintenance changes only.';
            } else {
                helpText.textContent = '';
            }
        } else {
            warningDiv.style.display = 'block';
            statusSelect.disabled = true;
            helpText.textContent = 'Cannot change status for current hall state.';
        }
    }

    function setupShowtimeEditSection(hall) {
        const showtimeSection = document.getElementById('showtimeEditSection');
        const showtimesList = document.getElementById('showtimesList');
        
        if (hall.showtimes && hall.showtimes.length > 0) {
            showtimeSection.style.display = 'block';
            
            let html = '<p class="section-info">You can edit start times or remove movies for future dates:</p>';
            hall.showtimes.forEach(showtime => {
                html += `
                    <div class="showtime-edit-item" data-showtime-id="${showtime.showtimeID}">
                        <div class="showtime-movie">
                            <strong>${showtime.movie.movieTitle}</strong>
                            <span class="movie-genre">${showtime.movie.genre}</span>
                        </div>
                        <div class="showtime-time-edit">
                            <label>Start Time:</label>
                            <input type="time" class="form-control time-input showtime-start-input" 
                                   value="${showtime.startTime24}" 
                                   data-showtime-id="${showtime.showtimeID}"
                                   data-duration="${showtime.movie.duration}">
                            <small class="time-display">${showtime.startTime}</small>
                        </div>
                        <div class="showtime-end-display">
                            <label>End Time:</label>
                            <input type="text" class="form-control showtime-end-time" 
                                   value="${showtime.endTime}" readonly>
                        </div>
                        <div class="showtime-actions">
                            <button type="button" class="remove-movie-btn" data-showtime-id="${showtime.showtimeID}">
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>
                `;
            });
            
            showtimesList.innerHTML = html;
            
            // FIXED: Add event listeners for time changes with 12-hour format display
            document.querySelectorAll('.showtime-start-input').forEach(input => {
                input.addEventListener('change', function() {
                    const duration = parseInt(this.dataset.duration);
                    const startTime = this.value;
                    
                    if (startTime && duration) {
                        // Convert to 12-hour format for display
                        const [hours24, minutes] = startTime.split(':').map(Number);
                        const startDate = new Date();
                        startDate.setHours(hours24, minutes, 0);
                        
                        // Display start time in 12-hour format
                        const startTime12 = startDate.toLocaleTimeString('en-US', {
                            hour: 'numeric',
                            minute: '2-digit',
                            hour12: true
                        });
                        
                        // Calculate end time
                        const endDate = new Date(startDate.getTime() + duration * 60000);
                        const endTime12 = endDate.toLocaleTimeString('en-US', {
                            hour: 'numeric',
                            minute: '2-digit',
                            hour12: true
                        });
                        
                        // Update displays
                        const timeDisplay = this.parentElement.querySelector('.time-display');
                        if (timeDisplay) {
                            timeDisplay.textContent = startTime12;
                        }
                        
                        const endInput = this.closest('.showtime-edit-item').querySelector('.showtime-end-time');
                        endInput.value = endTime12;
                    }
                });
            });

            // Add event listeners for movie removal with proper undo functionality
            document.querySelectorAll('.remove-movie-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const showtimeId = this.dataset.showtimeId;
                    const showtimeItem = this.closest('.showtime-edit-item');
                    
                    // Add to removal list
                    if (!moviesToRemove.includes(showtimeId)) {
                        moviesToRemove.push(showtimeId);
                    }
                    
                    // Visual feedback - mark for removal
                    showtimeItem.style.opacity = '0.5';
                    showtimeItem.style.pointerEvents = 'none';
                    showtimeItem.classList.add('marked-for-removal');
                    
                    // Change button to Undo
                    this.innerHTML = '<i class="fas fa-undo"></i> Undo';
                    this.className = 'undo-remove-btn';
                    this.style.pointerEvents = 'auto'; // Allow undo button to be clicked
                    
                    // Add undo functionality
                    this.onclick = function() {
                        // Remove from removal list
                        moviesToRemove = moviesToRemove.filter(id => id !== showtimeId);
                        
                        // Restore visual state
                        showtimeItem.style.opacity = '1';
                        showtimeItem.style.pointerEvents = 'auto';
                        showtimeItem.classList.remove('marked-for-removal');
                        
                        // Restore remove button
                        this.innerHTML = '<i class="fas fa-trash"></i> Remove';
                        this.className = 'remove-movie-btn';
                        
                        // Restore original remove functionality
                        const originalBtn = btn;
                        this.onclick = function() {
                            originalBtn.click(); // Trigger original remove logic
                        };
                    };
                });
            });
        }
    }

    // Assign movie modal - UI LOGIC
    function openAssignModal(hallId, hallName) {
        document.getElementById('assignHallID').value = hallId;
        document.getElementById('assignHallName').textContent = hallName;
        document.getElementById('timeConflictWarning').style.display = 'none';
        conflictCheckInProgress = false; // Reset conflict check flag
        assignMovieModal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    // Calculate end time - UI LOGIC ONLY
    function calculateEndTime() {
        const selectedMovie = movieSelect.options[movieSelect.selectedIndex];
        const startTime = startTimeInput.value;
        
        if (selectedMovie && selectedMovie.value && startTime) {
            const duration = parseInt(selectedMovie.dataset.duration);
            const [hours, minutes] = startTime.split(':').map(Number);
            const startDate = new Date();
            startDate.setHours(hours, minutes, 0);
            
            const endDate = new Date(startDate.getTime() + duration * 60000);
            const endTimeString = endDate.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true
            });
            
            endTimeDisplay.value = endTimeString;
            checkTimeConflict();
        } else {
            endTimeDisplay.value = '';
        }
    }

    // FIXED: Check time conflict with duplicate prevention
    function checkTimeConflict() {
        // Prevent duplicate conflict checks
        if (conflictCheckInProgress) {
            return;
        }
        
        const hallId = document.getElementById('assignHallID').value;
        const selectedMovie = movieSelect.options[movieSelect.selectedIndex];
        const startTime = startTimeInput.value;
        const conflictWarning = document.getElementById('timeConflictWarning');
        
        if (!hallId || !selectedMovie.value || !startTime) {
            conflictWarning.style.display = 'none';
            return;
        }
        
        const duration = parseInt(selectedMovie.dataset.duration);
        
        // Set flag to prevent duplicate requests
        conflictCheckInProgress = true;
        
        // BACKEND API CALL
        fetch('/admin/halls/check-conflict', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                hallID: hallId,
                date: selectedDate,
                startTime: startTime,
                duration: duration
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.hasConflict) {
                conflictWarning.style.display = 'block';
            } else {
                conflictWarning.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error checking conflict:', error);
            conflictWarning.style.display = 'none';
        })
        .finally(() => {
            // Reset flag after request completes
            conflictCheckInProgress = false;
        });
    }

    if (movieSelect) {
        movieSelect.addEventListener('change', calculateEndTime);
    }
    if (startTimeInput) {
        startTimeInput.addEventListener('change', calculateEndTime);
    }

    // FORM SUBMISSIONS - BACKEND API CALLS

    // Hall form submission
    hallForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);
        
        // Add showtime updates if editing future date
        if (isEditing && isFuture) {
            const showtimeUpdates = [];
            document.querySelectorAll('.showtime-start-input').forEach(input => {
                // Only include if not marked for removal AND has a value
                const showtimeItem = input.closest('.showtime-edit-item');
                if (!showtimeItem.classList.contains('marked-for-removal') && input.value) {
                    showtimeUpdates.push({
                        showtimeID: input.dataset.showtimeId,
                        startTime: input.value
                    });
                }
            });
            if (showtimeUpdates.length > 0) {
                data.showtimeUpdates = showtimeUpdates;
            }

            // Add movies to remove - will actually delete from database
            if (moviesToRemove.length > 0) {
                data.removeShowtimes = moviesToRemove;
            }
        }
        
        const url = isEditing ? `/admin/halls/${currentHallId}` : '/admin/halls';
        const method = isEditing ? 'PUT' : 'POST';
        
        // BACKEND API CALL
        fetch(url, {
            method: method,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showCustomAlert('Success', data.message, 'success');
                hallModal.style.display = 'none';
                document.body.style.overflow = '';
                setTimeout(() => location.reload(), 1000);
            } else {
                showCustomAlert('Error', data.message || 'An error occurred while saving.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showCustomAlert('Error', 'Unable to save hall. Please check your connection and try again.', 'error');
        });
    });

    // Assign movie form submission
    if (assignMovieForm) {
        assignMovieForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const conflictWarning = document.getElementById('timeConflictWarning');
            if (conflictWarning.style.display !== 'none') {
                showCustomAlert('Error', 'Please resolve time conflict before assigning movie.', 'error');
                return;
            }
            
            const formData = new FormData(this);
            const hallId = formData.get('hallID');
            
            // BACKEND API CALL
            fetch(`/admin/halls/${hallId}/assign-movie`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert('Success', data.message, 'success');
                    assignMovieModal.style.display = 'none';
                    document.body.style.overflow = '';
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showCustomAlert('Error', data.message || 'Unable to assign movie.', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('Error', 'Unable to assign movie. Please try again.', 'error');
            });
        });
    }

    // Delete hall
    deleteHallBtn.addEventListener('click', function() {
        showCustomConfirm(
            'Delete Hall',
            'Are you sure you want to delete this hall? This action cannot be undone and will remove all associated data.',
            'warning',
            () => {
                // BACKEND API CALL
                fetch(`/admin/halls/${currentHallId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showCustomAlert('Success', data.message, 'success');
                        hallModal.style.display = 'none';
                        document.body.style.overflow = '';
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showCustomAlert('Error', data.message || 'Unable to delete hall.', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('Error', 'Unable to delete hall. Please try again.', 'error');
                });
            }
        );
    });

    // MODAL MANAGEMENT - UI LOGIC ONLY

    // Close modal events
    document.querySelector('.close-modal').addEventListener('click', closeModal);
    if (document.querySelector('.close-modal-assign')) {
        document.querySelector('.close-modal-assign').addEventListener('click', closeAssignModal);
    }

    function closeModal() {
        hallModal.style.display = 'none';
        document.body.style.overflow = '';
        moviesToRemove = []; // Reset removal list
        conflictCheckInProgress = false; // Reset conflict check flag
    }

    function closeAssignModal() {
        assignMovieModal.style.display = 'none';
        document.body.style.overflow = '';
        if (assignMovieForm) {
            assignMovieForm.reset();
            endTimeDisplay.value = '';
            document.getElementById('timeConflictWarning').style.display = 'none';
        }
        conflictCheckInProgress = false; // Reset conflict check flag
    }

    function resetForm() {
        hallForm.reset();
        hallIDInput.value = '';
        document.getElementById('cinemaID').value = currentCinemaId;
        document.getElementById('selectedDate').value = selectedDate;
        moviesToRemove = [];
        conflictCheckInProgress = false;
    }

    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target === hallModal) {
            closeModal();
        }
        if (event.target === assignMovieModal) {
            closeAssignModal();
        }
    });

    // UI FEEDBACK FUNCTIONS - FRONTEND ONLY

    function showCustomAlert(title, message, type) {
        const alertModal = createAlertModal(title, message, type);
        document.body.appendChild(alertModal);
        alertModal.style.display = 'flex';
        
        setTimeout(() => {
            alertModal.remove();
        }, 4000);
    }

    function showCustomConfirm(title, message, type, onConfirm) {
        const confirmModal = createConfirmModal(title, message, type, onConfirm);
        document.body.appendChild(confirmModal);
        confirmModal.style.display = 'flex';
    }

    function createAlertModal(title, message, type) {
        const modal = document.createElement('div');
        modal.className = 'custom-alert-modal';
        modal.innerHTML = `
            <div class="custom-alert-content ${type}">
                <div class="alert-icon">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                </div>
                <div class="alert-text">
                    <h4>${title}</h4>
                    <p>${message}</p>
                </div>
                <button class="alert-close" onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        return modal;
    }

    function createConfirmModal(title, message, type, onConfirm) {
        const modal = document.createElement('div');
        modal.className = 'custom-confirm-modal';
        modal.innerHTML = `
            <div class="custom-confirm-content">
                <div class="confirm-header">
                    <div class="confirm-icon ${type}">
                        <i class="fas ${type === 'warning' ? 'fa-exclamation-triangle' : 'fa-question-circle'}"></i>
                    </div>
                    <h4>${title}</h4>
                </div>
                <div class="confirm-body">
                    <p>${message}</p>
                </div>
                <div class="confirm-actions">
                    <button class="confirm-btn cancel-btn" onclick="this.closest('.custom-confirm-modal').remove()">Cancel</button>
                    <button class="confirm-btn delete-btn">Delete</button>
                </div>
            </div>
        `;
        
        modal.querySelector('.delete-btn').addEventListener('click', function() {
            onConfirm();
            modal.remove();
        });
        
        return modal;
    }

    // STATUS UPDATE FUNCTIONS - USE BACKEND DATA ONLY

    function updateHallStatuses(data) {
        if (data && data.length > 0) {
            const cinemaData = data.find(c => c.cinemaID == currentCinemaId);
            if (cinemaData && cinemaData.halls) {
                cinemaData.halls.forEach(hallData => {
                    const hallCard = document.querySelector(`[data-id="${hallData.hallID}"]`);
                    if (hallCard) {
                        const oldStatus = hallCard.dataset.status;
                        const newStatus = hallData.status;
                        
                        if (oldStatus !== newStatus) {
                            hallCard.style.transform = 'scale(0.95)';
                            setTimeout(() => {
                                hallCard.className = `hall-card ${newStatus}`;
                                hallCard.dataset.status = newStatus;
                                
                                const statusBadge = hallCard.querySelector('.hall-status-badge');
                                if (statusBadge) {
                                    statusBadge.className = `hall-status-badge ${newStatus}`;
                                    updateStatusBadgeContent(statusBadge, newStatus);
                                }
                                
                                hallCard.style.transform = 'scale(1)';
                            }, 150);
                        }
                        
                        const notesElement = hallCard.querySelector('.hall-notes span');
                        if (notesElement && hallData.notes) {
                            notesElement.textContent = hallData.notes;
                        }
                    }
                });
                
                updateFilterCounts();
            }
        }
    }

    function updateStatusBadgeContent(badge, status) {
        let html = '';
        switch(status) {
            case 'occupied':
                html = `<i class="fas fa-film"></i><span>${isToday ? 'Now Showing' : 'Has Shows'}</span>`;
                break;
            case 'available':
                html = '<i class="fas fa-door-open"></i><span>Available</span>';
                break;
            case 'maintenance':
                html = '<i class="fas fa-tools"></i><span>Maintenance</span>';
                break;
            case 'cleaning':
                html = '<i class="fas fa-broom"></i><span>Cleaning</span>';
                break;
        }
        badge.innerHTML = html;
    }

    function updateFilterCounts() {
        const statusCounts = {
            all: 0,
            available: 0,
            occupied: 0,
            maintenance: 0,
            cleaning: 0
        };

        document.querySelectorAll('.hall-card').forEach(card => {
            const status = card.dataset.status;
            statusCounts.all++;
            if (statusCounts[status] !== undefined) {
                statusCounts[status]++;
            }
        });

        filterButtons.forEach(btn => {
            const status = btn.dataset.status;
            const count = statusCounts[status];
            const iconAndText = btn.innerHTML.split(' (')[0];
            
            if (status === 'all') {
                btn.innerHTML = iconAndText;
            } else if (count !== undefined) {
                btn.innerHTML = `${iconAndText} (${count})`;
            }
        });
    }

    // Initialize filter counts and animations - UI ONLY
    updateFilterCounts();

    setTimeout(() => {
        document.querySelectorAll('.hall-card').forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            card.classList.add('animate-in');
        });
    }, 100);
});
</script>
@endsection



@section('styles')
<style>
/* Base Styles */
.hall-management-container {
    padding: 25px;
    min-height: calc(100vh - 100px);
    background: linear-gradient(135deg, rgba(30, 30, 46, 0.1), rgba(41, 39, 40, 0.1));
}

/* FIXED: BLACK DROPDOWN STYLES FOR VISIBILITY */
.dropdown-dark,
.form-control.dropdown-dark,
select.form-control,
select.dropdown-dark {
    background: var(--darker-bg) !important;
    color: white !important;
    border: 2px solid var(--border-color);
}

.dropdown-dark option,
.form-control option,
select.form-control option {
    background: var(--darker-bg) !important;
    color: white !important;
    padding: 10px;
}

.dropdown-dark:focus,
select.form-control:focus {
    background: var(--darker-bg) !important;
    color: white !important;
    border-color: var(--primary-blue) !important;
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1) !important;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}

.page-title-section {
    flex: 1;
}

.page-title {
    margin: 0;
    color: var(--text-color);
    font-size: 32px;
    font-weight: 700;
}

/* Date Controls */
.date-controls {
    display: flex;
    align-items: center;
    gap: 12px;
}

.date-controls label {
    font-weight: 600;
    color: var(--text-color);
    white-space: nowrap;
    font-size: 14px;
}

.date-controls .form-control {
    width: 180px;
    padding: 10px 14px;
    border-radius: 8px;
    border: 2px solid var(--border-color);
    background: var(--darker-bg);
    color: var(--text-color);
    transition: all 0.3s ease;
}

.date-controls .form-control:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1);
    outline: none;
}

/* WHITE DATE/TIME PICKER ICONS */
.date-controls input[type="date"]::-webkit-calendar-picker-indicator,
.time-input::-webkit-calendar-picker-indicator,
input[type="time"]::-webkit-calendar-picker-indicator {
    filter: invert(1) brightness(2) !important;
    cursor: pointer;
    opacity: 0.9 !important;
}

.date-controls input[type="date"]::-webkit-calendar-picker-indicator:hover,
.time-input::-webkit-calendar-picker-indicator:hover,
input[type="time"]::-webkit-calendar-picker-indicator:hover {
    opacity: 1 !important;
    transform: scale(1.1);
}

/* Cinema Tabs */
.cinema-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.cinema-tab {
    padding: 14px 24px;
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.05));
    border: 2px solid var(--border-color);
    border-radius: 12px;
    color: var(--text-muted);
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.cinema-tab::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: var(--primary-gradient);
    transition: left 0.3s ease;
    z-index: -1;
}

.cinema-tab:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    color: var(--text-color);
}

.cinema-tab:hover::before {
    left: 0;
}

.cinema-tab.active {
    background: var(--primary-gradient);
    color: white;
    border-color: transparent;
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

.cinema-tab.active::before {
    left: 0;
}

/* Control Bar */
.control-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 20px;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.filter-group label {
    font-weight: 600;
    color: var(--text-color);
    white-space: nowrap;
    font-size: 15px;
}

.filter-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 10px 16px;
    border-radius: 8px;
    background: var(--darker-bg);
    border: 2px solid var(--border-color);
    color: var(--text-color);
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.filter-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: var(--primary-gradient);
    transition: left 0.3s ease;
    z-index: -1;
}

.filter-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.filter-btn:hover::before {
    left: 0;
}

.filter-btn.active {
    background: var(--primary-gradient);
    color: white;
    border-color: transparent;
    box-shadow: 0 4px 15px rgba(58, 134, 255, 0.3);
}

.filter-btn.active::before {
    left: 0;
}

.add-hall-btn {
    padding: 14px 28px;
    border-radius: 12px;
    background: var(--primary-mint);
    color: black;
    border: none;
    cursor: pointer;
    font-weight: 700;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.add-hall-btn:hover {
    opacity: 0.9;
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(6, 214, 160, 0.3);
}

/* Date Info Banner */
.date-info-banner {
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.1), rgba(131, 56, 236, 0.1));
    border: 1px solid rgba(58, 134, 255, 0.2);
    border-radius: 12px;
    padding: 15px 20px;
    margin-bottom: 25px;
}

.date-info-content {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--text-color);
    font-size: 14px;
}

.live-indicator {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
    color: var(--primary-mint);
    font-weight: 500;
    font-size: 12px;
}

.live-dot {
    width: 8px;
    height: 8px;
    background: var(--primary-mint);
    border-radius: 50%;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.7; transform: scale(1.1); }
}

/* Halls Grid */
.halls-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.hall-card {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 28px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border-top: 4px solid transparent;
    min-height: 320px;
    display: flex;
    flex-direction: column;
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
}

.hall-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), transparent);
    pointer-events: none;
    transition: opacity 0.3s ease;
    opacity: 0;
}

.hall-card:hover {
    transform: translateY(-12px) scale(1.02);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.hall-card:hover::before {
    opacity: 1;
}

.hall-card.animate-in {
    animation: slideInUp 0.6s ease forwards;
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Status-specific styling */
.hall-card.occupied {
    border-top-color: var(--primary-red);
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 91, 102, 0.03));
}

.hall-card.available {
    border-top-color: var(--primary-mint);
    background: linear-gradient(135deg, var(--card-bg), rgba(6, 214, 160, 0.03));
}

.hall-card.maintenance {
    border-top-color: var(--primary-purple);
    background: linear-gradient(135deg, var(--card-bg), rgba(131, 56, 236, 0.03));
}

.hall-card.cleaning {
    border-top-color: var(--primary-blue);
    background: linear-gradient(135deg, var(--card-bg), rgba(58, 134, 255, 0.03));
}

.hall-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 24px;
}

.hall-title-section h4 {
    margin: 0 0 4px 0;
    font-size: 22px;
    color: var(--text-color);
    font-weight: 700;
}

.hall-status-badge {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 25px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
    overflow: hidden;
}

.hall-status-badge.occupied {
    background: linear-gradient(135deg, rgba(255, 91, 102, 0.2), rgba(255, 91, 102, 0.3));
    color: var(--primary-red);
    border: 1px solid rgba(255, 91, 102, 0.3);
}

.hall-status-badge.available {
    background: linear-gradient(135deg, rgba(6, 214, 160, 0.2), rgba(6, 214, 160, 0.3));
    color: var(--primary-mint);
    border: 1px solid rgba(6, 214, 160, 0.3);
}

.hall-status-badge.maintenance {
    background: linear-gradient(135deg, rgba(131, 56, 236, 0.2), rgba(131, 56, 236, 0.3));
    color: var(--primary-purple);
    border: 1px solid rgba(131, 56, 236, 0.3);
}

.hall-status-badge.cleaning {
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.2), rgba(58, 134, 255, 0.3));
    color: var(--primary-blue);
    border: 1px solid rgba(58, 134, 255, 0.3);
}

/* Movie Info Section */
.movie-info-section {
    flex: 1;
    margin-bottom: 24px;
}

.current-movie {
    background: linear-gradient(135deg, rgba(255, 91, 102, 0.1), rgba(255, 91, 102, 0.05));
    border: 1px solid rgba(255, 91, 102, 0.2);
    padding: 18px;
    border-radius: 12px;
    margin-bottom: 18px;
    position: relative;
    overflow: hidden;
}

.current-movie::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: var(--primary-red);
}

.current-movie-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    font-size: 12px;
    color: var(--primary-red);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.movie-title {
    font-weight: 700;
    font-size: 17px;
    margin: 0 0 10px 0;
    color: var(--text-color);
    line-height: 1.3;
}

.show-time {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: var(--text-muted);
    font-family: 'SF Mono', monospace;
}

.show-time.current {
    color: var(--primary-red);
    font-weight: 600;
}

.schedule-section {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.03), rgba(255, 255, 255, 0.01));
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 18px;
    backdrop-filter: blur(10px);
}

.schedule-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-color);
}

.schedule-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.schedule-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 15px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    transition: all 0.3s ease;
}

.schedule-item.current {
    background: linear-gradient(135deg, rgba(255, 91, 102, 0.1), rgba(255, 91, 102, 0.05));
    border-color: rgba(255, 91, 102, 0.3);
}

.schedule-content {
    flex: 1;
    margin-right: 15px;
}

.movie-name {
    font-size: 14px;
    color: var(--text-color);
    font-weight: 600;
    margin-bottom: 2px;
    line-height: 1.3;
}

.movie-genre {
    font-size: 11px;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 500;
}

.time-slot {
    font-size: 12px;
    color: var(--text-muted);
    font-family: 'SF Mono', monospace;
    white-space: nowrap;
    font-weight: 500;
    background: rgba(255, 255, 255, 0.05);
    padding: 4px 8px;
    border-radius: 4px;
}

.more-shows {
    text-align: center;
    font-size: 12px;
    color: var(--text-muted);
    font-style: italic;
    padding: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.03);
    border-radius: 6px;
    border: 1px dashed rgba(255, 255, 255, 0.1);
}

.no-shows {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    padding: 40px 20px;
    text-align: center;
}

.no-shows-icon {
    font-size: 36px;
    color: var(--text-muted);
    margin-bottom: 12px;
    opacity: 0.6;
}

.no-shows-content {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.no-shows-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--text-color);
}

.no-shows-subtitle {
    font-size: 13px;
    color: var(--text-muted);
}

/* Hall Notes */
.hall-notes {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
    color: var(--text-muted);
    line-height: 1.5;
    padding: 15px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    margin-bottom: 24px;
    backdrop-filter: blur(5px);
}

.hall-notes i {
    color: var(--primary-blue);
    margin-top: 2px;
    font-size: 14px;
}

/* Hall Actions */
.hall-actions {
    display: flex;
    gap: 12px;
    margin-top: auto;
}

.action-btn {
    flex: 1;
    padding: 14px 18px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: none;
}

.action-btn.edit-btn {
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.05));
    border: 2px solid var(--border-color);
    color: var(--text-color);
}

.action-btn.edit-btn:hover {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.action-btn.assign-btn {
    background: linear-gradient(135deg, var(--primary-blue), rgba(58, 134, 255, 0.8));
    color: white;
    border: 2px solid transparent;
}

.action-btn.assign-btn:hover {
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.9), var(--primary-blue));
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    color: var(--text-muted);
}

.empty-state-icon {
    font-size: 64px;
    margin-bottom: 24px;
    opacity: 0.6;
}

.empty-state h3 {
    font-size: 24px;
    color: var(--text-color);
    margin-bottom: 12px;
}

.empty-state p {
    font-size: 16px;
    margin-bottom: 32px;
    line-height: 1.5;
}

/* Modal Styles */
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
    animation: fadeIn 0.3s ease;
}

.modal-content {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    margin: 3% auto;
    border-radius: 20px;
    width: 90%;
    max-width: 800px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    overflow: hidden;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(20px);
    animation: slideInUp 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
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

.close-modal, .close-modal-assign {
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

.close-modal:hover, .close-modal-assign:hover {
    color: var(--text-color);
    background: rgba(255, 255, 255, 0.1);
    transform: scale(1.1);
}

.modal-body {
    padding: 30px;
    width:100%;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 16px;
    font-weight: 700;
    color: var(--text-color);
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.section-title i {
    color: var(--primary-blue);
}

.section-info {
    font-size: 14px;
    color: var(--text-muted);
    margin-bottom: 20px;
    padding: 12px;
    background: rgba(58, 134, 255, 0.1);
    border-radius: 8px;
    border-left: 4px solid var(--primary-blue);
}

.form-row {
    display: flex;
    gap: 20px;
}

.form-group {
    margin-bottom: 24px;
    flex: 1;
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

.form-control, .time-input {
    width: 100%;
    padding: 14px 16px;
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.02));
    border: 2px solid var(--border-color);
    border-radius: 10px;
    color: var(--text-color);
    font-size: 14px;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.form-control:focus, .time-input:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1);
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.05), rgba(255, 255, 255, 0.02));
}

.form-control::placeholder {
    color: var(--text-muted);
    opacity: 0.7;
}

textarea.form-control {
    resize: vertical;
    min-height: 100px;
    line-height: 1.6;
    font-family: inherit;
}

.form-info {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px;
    background: linear-gradient(135deg, rgba(6, 214, 160, 0.1), rgba(6, 214, 160, 0.05));
    border: 1px solid rgba(6, 214, 160, 0.2);
    border-radius: 10px;
    font-size: 13px;
    color: var(--text-color);
    line-height: 1.5;
}

.form-info i {
    color: var(--primary-mint);
    margin-top: 2px;
    font-size: 14px;
}

.info-content {
    flex: 1;
}

.form-text {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 5px;
}

.status-help-text {
    font-style: italic;
}

/* WARNING STYLES */
.restriction-warning, .conflict-warning {
    background: rgba(255, 91, 102, 0.1);
    border: 1px solid rgba(255, 91, 102, 0.3);
    border-radius: 8px;
    padding: 12px;
    margin-top: 10px;
    color: var(--primary-red);
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.restriction-warning i, .conflict-warning i {
    color: var(--primary-red);
    font-size: 14px;
}


/* Conflict warning enhancement */
.conflict-warning {
    animation: shake 0.5s ease-in-out;
}

@keyframes shake {
    0%, 20%, 40%, 60%, 80%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
}

/* Loading state for conflict check */
.conflict-checking {
    position: relative;
    pointer-events: none;
    opacity: 0.7;
}

.conflict-checking::after {
    content: '';
    position: absolute;
    top: 50%;
    right: 10px;
    width: 16px;
    height: 16px;
    border: 2px solid var(--primary-blue);
    border-top: 2px solid transparent;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    transform: translateY(-50%);
}

@keyframes spin {
    0% { transform: translateY(-50%) rotate(0deg); }
    100% { transform: translateY(-50%) rotate(360deg); }
}

/* Showtime Editing Styles */
.showtime-edit-item {
    display: grid;
    grid-template-columns: 2fr 1.2fr 1.2fr auto;
    gap: 15px;
    align-items: start;
    padding: 18px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    margin-bottom: 15px;
    transition: all 0.3s ease;
}

.showtime-edit-item[style*="opacity: 0.5"] {
    background: rgba(255, 91, 102, 0.1);
    border-color: rgba(255, 91, 102, 0.3);
}

.showtime-edit-item.marked-for-removal {
    background: rgba(255, 91, 102, 0.1) !important;
    border-color: rgba(255, 91, 102, 0.3) !important;
    transition: all 0.3s ease;
}

.showtime-edit-item.marked-for-removal .showtime-movie strong {
    text-decoration: line-through;
    color: var(--text-muted);
}

.showtime-edit-item.marked-for-removal .movie-genre {
    text-decoration: line-through;
    opacity: 0.5;
}

.showtime-edit-item.marked-for-removal .showtime-start-input,
.showtime-edit-item.marked-for-removal .showtime-end-time {
    background: rgba(255, 91, 102, 0.1);
    text-decoration: line-through;
    color: var(--text-muted);
}

.showtime-edit-item.marked-for-removal .time-input {
    cursor: not-allowed;
    opacity: 0.5;
}

.showtime-edit-item.marked-for-removal .time-display {
    opacity: 0.5;
    text-decoration: line-through;
}

/* Ensure undo button is always clickable even when parent is disabled */
.showtime-edit-item[style*="pointer-events: none"] .undo-remove-btn {
    pointer-events: auto !important;
    position: relative;
    z-index: 10;
}

.time-display {
    display: block;
    font-size: 11px;
    color: var(--primary-blue) !important;
    margin-top: 4px;
    font-weight: 600;
    text-align: center;
    background: rgba(58, 134, 255, 0.1);
    padding: 2px 6px;
    border-radius: 4px;
    font-family: 'SF Mono', monospace;
}


/* Ensure undo button is always clickable even when parent is disabled */
.showtime-edit-item[style*="pointer-events: none"] .undo-remove-btn {
    pointer-events: auto !important;
    position: relative;
    z-index: 10;
}

.showtime-edit-item.marked-for-removal::before {
    content: 'âš  Scheduled for removal';
    position: absolute;
    top: -5px;
    right: 10px;
    background: var(--primary-red);
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 3px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    z-index: 5;
}

.showtime-movie strong {
    color: var(--text-color);
    display: block;
    font-size: 14px;
    margin-bottom: 4px;
}

.movie-genre {
    color: var(--text-muted);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.showtime-time-edit {
    position: relative;
}


.showtime-time-edit label,
.showtime-end-display label {
    font-size: 12px;
    color: var(--text-muted);
    margin-bottom: 6px;
}

.showtime-actions {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.remove-movie-btn, .undo-remove-btn {
    padding: 8px 12px;
    background: var(--primary-red);
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
}

.remove-movie-btn:hover {
    background: rgba(255, 91, 102, 0.8);
    transform: translateY(-2px);
}

.undo-remove-btn {
    padding: 8px 12px !important;
    background: var(--primary-mint) !important;
    color: black !important;
    border: none !important;
    border-radius: 6px !important;
    cursor: pointer !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
    transition: all 0.3s ease !important;
    pointer-events: auto !important; /* Override parent pointer-events: none */
}

.undo-remove-btn:hover {
    background: rgba(6, 214, 160, 0.8) !important;
    transform: translateY(-2px) !important;
}

/* Remove button active state */
.remove-movie-btn:active {
    transform: translateY(1px);
}

.undo-remove-btn:active {
    transform: translateY(1px) !important;
}


/* BUTTONS PLACED BELOW ALL HALL INFORMATION */
.modal-footer {
    padding: 25px 30px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
}

.modal-btn {
    padding: 14px 28px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    min-width: 150px;
    justify-content: center;
}

.modal-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.modal-btn:hover::before {
    left: 100%;
}

.modal-btn.save-btn {
    background: linear-gradient(135deg, var(--primary-mint), rgba(6, 214, 160, 0.8));
    color: black;
}

.modal-btn.save-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(6, 214, 160, 0.3);
}

.modal-btn.delete-btn {
    background: linear-gradient(135deg, var(--primary-red), rgba(255, 91, 102, 0.8));
    color: white;
}

.modal-btn.delete-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 91, 102, 0.3);
}

.modal-btn.assign-btn {
    background: linear-gradient(135deg, var(--primary-blue), rgba(58, 134, 255, 0.8));
    color: white;
}

.modal-btn.assign-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

/* CUSTOM ALERT STYLES - POSITIONED AT MIDDLE TOP OF SCREEN */
.custom-alert-modal, .custom-confirm-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    display: flex;
    align-items: flex-start;
    justify-content: center;
    z-index: 1001;
    backdrop-filter: blur(3px);
    padding-top: 10vh;
}

.custom-alert-content, .custom-confirm-content {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 30px;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    animation: slideDown 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.custom-alert-content {
    display: flex;
    gap: 15px;
    align-items: flex-start;
}

.alert-icon {
    font-size: 28px;
    margin-top: 2px;
    flex-shrink: 0;
}

.custom-alert-content.success .alert-icon {
    color: var(--primary-mint);
}

.custom-alert-content.error .alert-icon {
    color: var(--primary-red);
}

.custom-alert-content.info .alert-icon {
    color: var(--primary-blue);
}

.alert-text {
    flex: 1;
}

.alert-text h4 {
    margin: 0 0 10px 0;
    font-size: 18px;
    color: var(--text-color);
    font-weight: 700;
}

.alert-text p {
    margin: 0;
    font-size: 14px;
    color: var(--text-muted);
    line-height: 1.5;
}

.alert-close {
    background: rgba(255, 255, 255, 0.1);
    border: none;
    color: var(--text-muted);
    width: 32px;
    height: 32px;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    margin-left: 10px;
    flex-shrink: 0;
}

.alert-close:hover {
    background: rgba(255, 255, 255, 0.2);
    color: var(--text-color);
}

.confirm-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.confirm-icon {
    font-size: 32px;
    flex-shrink: 0;
}

.confirm-icon.warning {
    color: var(--primary-red);
}

.confirm-header h4 {
    margin: 0;
    font-size: 20px;
    color: var(--text-color);
    font-weight: 700;
}

.confirm-body p {
    margin: 0 0 25px 0;
    font-size: 14px;
    color: var(--text-muted);
    line-height: 1.6;
}

.confirm-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}

.confirm-btn {
    padding: 12px 20px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s ease;
    min-width: 100px;
}

.confirm-btn.cancel-btn {
    background: var(--darker-bg);
    color: var(--text-color);
    border: 1px solid var(--border-color);
}

.confirm-btn.cancel-btn:hover {
    background: rgba(255, 255, 255, 0.1);
}

.confirm-btn.delete-btn {
    background: var(--primary-red);
    color: white;
}

.confirm-btn.delete-btn:hover {
    opacity: 0.9;
    transform: translateY(-2px);
}

/* Responsive Design */
@media (max-width: 768px) {
    .hall-management-container {
        padding: 15px;
    }
    
    .halls-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .modal-content {
        width: 95%;
        margin: 5% auto;
    }
    
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .showtime-edit-item {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    
    .modal-footer {
        flex-direction: column;
    }
    
    .modal-btn {
        width: 100%;
    }
    
    .custom-alert-modal, .custom-confirm-modal {
        padding-top: 5vh;
    }
    
    .custom-alert-content, .custom-confirm-content {
        width: 95%;
        padding: 25px;
    }
}

@media (max-width: 480px) {
    .page-title {
        font-size: 24px;
    }
    
    .cinema-tabs {
        gap: 8px;
    }
    
    .cinema-tab {
        padding: 10px 16px;
        font-size: 12px;
    }
    
    .filter-buttons {
        gap: 6px;
    }
    
    .filter-btn {
        padding: 8px 12px;
        font-size: 12px;
    }
    
    .halls-grid {
        grid-template-columns: 1fr;
    }
    
    .hall-card {
        padding: 20px;
    }
}

/* Focus styles for accessibility */
.cinema-tab:focus,
.filter-btn:focus,
.add-hall-btn:focus,
.action-btn:focus,
.modal-btn:focus,
.form-control:focus,
.time-input:focus {
    outline: 3px solid var(--primary-blue);
    outline-offset: 2px;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>
@endsection

