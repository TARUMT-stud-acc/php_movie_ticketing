@extends('admin.adminMaster')

@section('title', 'Movie Management')

@push('head')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="movie-management-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-title-section">
            <h1 class="page-title">Movie Management</h1>
        </div>
    </div>

    <!-- Location Selection -->
    <div class="location-selection">
        <div class="location-header">
            <i class="fas fa-map-marker-alt"></i>
            <span>Select Location</span>
        </div>
        <div class="location-options">
            @foreach($cinemas as $cinema)
                <button type="button" class="location-btn {{ $selectedCinemaId == $cinema->cinemaID ? 'active' : '' }}" 
                        data-cinema-id="{{ $cinema->cinemaID }}">
                    {{ $cinema->cinemaName }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <div class="filter-group">
            <label for="dateSelect">
                <i class="fas fa-calendar-alt"></i> Select Date:
            </label>
            <input type="date" name="date" id="dateSelect" class="form-control date-picker" value="{{ $selectedDate }}">
        </div>
        
        <div class="filter-group">
            <label for="showtimeSelect">
                <i class="fas fa-clock"></i> Select Showtime:
            </label>
            <select name="showtime" id="showtimeSelect" class="form-control">
                <option value="">All Showtimes</option>
                @if(isset($showtimes))
                    @foreach($showtimes as $showtime)
                        <option value="{{ $showtime->showtimeID }}" 
                                {{ $selectedShowtimeId == $showtime->showtimeID ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::parse($showtime->startTime)->format('H:i') }} - 
                            {{ \Carbon\Carbon::parse($showtime->endTime)->format('H:i') }} | 
                            {{ $showtime->movie->movieTitle }} ({{ $showtime->hall->hallName }})
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
        
        <button type="button" class="filter-apply-btn" id="applyFilters">
            <i class="fas fa-filter"></i> Apply Filters
        </button>
    </div>

    <!-- Current Selection Info -->
    <div class="selection-info">
        <div class="info-item">
            <i class="fas fa-building"></i>
            <span>Cinema: <strong id="currentCinema">{{ $selectedCinemaId ? $cinemas->firstWhere('cinemaID', $selectedCinemaId)->cinemaName : 'Setapak Central Cinema' }}</strong></span>
        </div>
        <div class="info-item">
            <i class="fas fa-calendar"></i>
            <span>Date: <strong id="currentDate">{{ \Carbon\Carbon::parse($selectedDate)->format('F j, Y') }}</strong></span>
        </div>
        <div class="info-item">
            <i class="fas fa-film"></i>
            <span>Movies: <strong id="movieCount">{{ $movies->count() }}</strong></span>
        </div>
    </div>

    <!-- Search and Add Button -->
    <div class="actions-bar">
        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="searchMovies" class="search-input" placeholder="Search movies...">
        </div>
        <button type="button" class="add-movie-btn" id="addMovieBtn">
            <i class="fas fa-plus"></i> Add New Movie
        </button>
    </div>

    <!-- Movies Grid -->
    <div class="movies-grid" id="moviesGrid">        
        <div id="moviesContainer">
            <!-- Movies will be loaded here -->
        </div>
        
        <!-- Empty State -->
        <div class="empty-state" id="emptyState" style="display: none;">
            <div class="empty-state-icon">
                <i class="fas fa-film"></i>
            </div>
            <h3>No Movies Found</h3>
            <p>No movies are scheduled for the selected criteria.</p>
            <button type="button" class="add-movie-btn" onclick="document.getElementById('addMovieBtn').click()">
                <i class="fas fa-plus"></i> Add Your First Movie
            </button>
        </div>
    </div>
</div>

<!-- Add/Edit Movie Modal -->
<div id="movieModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4 id="modalTitle">Add New Movie</h4>
            <button type="button" class="close-modal">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="movieForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <input type="hidden" id="movieID" name="movieID">
                
                <!-- Movie Information -->
                <div class="section-title">
                    <i class="fas fa-film"></i> Movie Information
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="movieTitle">
                            <i class="fas fa-film"></i> Movie Title *
                        </label>
                        <input type="text" id="movieTitle" name="movieTitle" class="form-control" 
                               placeholder="Enter movie title" required>
                    </div>
                    <div class="form-group">
                        <label for="duration">
                            <i class="fas fa-clock"></i> Duration (minutes) *
                        </label>
                        <input type="number" id="duration" name="duration" class="form-control" 
                               placeholder="120" min="1" max="500" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="genre">
                            <i class="fas fa-tags"></i> Genre *
                        </label>
                        <select id="genre" name="genre" class="form-control" required>
                            <option value="">Select Genre</option>
                            <option value="Action">Action</option>
                            <option value="Comedy">Comedy</option>
                            <option value="Drama">Drama</option>
                            <option value="Horror">Horror</option>
                            <option value="Romance">Romance</option>
                            <option value="Sci-Fi">Sci-Fi</option>
                            <option value="Thriller">Thriller</option>
                            <option value="Animation">Animation</option>
                            <option value="Adventure">Adventure</option>
                            <option value="Fantasy">Fantasy</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="language">
                            <i class="fas fa-globe"></i> Language *
                        </label>
                        <select id="language" name="language" class="form-control" required>
                            <option value="">Select Language</option>
                            <option value="English">English</option>
                            <option value="Malay">Malay</option>
                            <option value="Chinese">Chinese</option>
                            <option value="Tamil">Tamil</option>
                            <option value="Korean">Korean</option>
                            <option value="Japanese">Japanese</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ratings">
                            <i class="fas fa-star"></i> Ratings
                        </label>
                        <select id="ratings" name="ratings" class="form-control">
                            <option value="">Select Rating</option>
                            <option value="G">G - General Audiences</option>
                            <option value="PG">PG - Parental Guidance</option>
                            <option value="PG-13">PG-13 - Parents Strongly Cautioned</option>
                            <option value="R">R - Restricted</option>
                            <option value="18+">18+ - Adults Only</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="category">
                            <i class="fas fa-layer-group"></i> Category
                        </label>
                        <input type="text" id="category" name="category" class="form-control" 
                               placeholder="e.g., Superhero, Comedy, Drama">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> Description
                    </label>
                    <textarea id="description" name="description" class="form-control" rows="4" 
                              placeholder="Enter movie description..." maxlength="1000"></textarea>
                    <div class="char-counter">
                        <span id="charCount">0</span>/1000 characters
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="moviePoster">
                        <i class="fas fa-image"></i> Movie Poster
                    </label>
                    <div class="file-upload-container">
                        <input type="file" id="moviePoster" name="moviePoster" class="file-input" 
                               accept="image/jpeg,image/png,image/jpg,image/gif">
                        <label for="moviePoster" class="file-upload-btn">
                            <i class="fas fa-upload"></i> Choose File
                        </label>
                        <span class="file-name">No file chosen</span>
                    </div>
                    <small class="form-text">Max size: 2MB. Formats: JPEG, PNG, JPG, GIF</small>
                </div>
                
                <!-- Poster Preview -->
                <div id="posterPreview" class="poster-preview" style="display: none;">
                    <label>Poster Preview:</label>
                    <img id="posterImage" src="" alt="Movie Poster Preview">
                </div>

                <!-- Showtime Assignment (Only for Add New Movie) -->
                <div id="showtimeSection" class="showtime-section">
                    <div class="section-title">
                        <i class="fas fa-clock"></i> Showtime Assignment
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="assignCinema">
                                <i class="fas fa-building"></i> Cinema *
                            </label>
                            <select id="assignCinema" name="cinemaID" class="form-control" required>
                                <option value="">Select Cinema</option>
                                @foreach($cinemas as $cinema)
                                    <option value="{{ $cinema->cinemaID }}">{{ $cinema->cinemaName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="assignHall">
                                <i class="fas fa-door-open"></i> Hall *
                            </label>
                            <select id="assignHall" name="hallID" class="form-control" required>
                                <option value="">Select Hall</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="assignDate">
                                <i class="fas fa-calendar"></i> Date *
                            </label>
                            <input type="date" id="assignDate" name="date" class="form-control date-picker" required>
                        </div>
                        <div class="form-group">
                            <label for="assignStartTime">
                                <i class="fas fa-clock"></i> Start Time *
                            </label>
                            <input type="time" id="assignStartTime" name="startTime" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="assignEndTime">
                            <i class="fas fa-clock"></i> End Time
                        </label>
                        <input type="time" id="assignEndTime" class="form-control" readonly>
                    </div>
                    
                    <div id="timeConflictWarning" class="conflict-warning" style="display: none;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>Time slot conflicts with existing showtime. Please choose another time.</span>
                    </div>
                </div>
            </div>
        </form>
        
        <!-- Save Button placed BELOW all movie information -->
        <div class="modal-footer">
            <button type="submit" class="modal-btn save-btn" form="movieForm">
                <i class="fas fa-save"></i> <span id="saveButtonText">Save Movie</span>
            </button>
            <button type="button" class="modal-btn delete-btn" id="deleteMovieBtn" style="display:none;">
                <i class="fas fa-trash-alt"></i> Delete Movie
            </button>
        </div>
    </div>
</div>

<!-- View Movie Details Modal -->
<div id="viewMovieModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4><i class="fas fa-eye"></i> Movie Details</h4>
            <button type="button" class="close-view-modal">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="movie-details">
                <div class="movie-poster-section">
                    <img id="viewPosterImage" src="" alt="Movie Poster" class="details-poster">
                </div>
                <div class="movie-info-section">
                    <h3 id="viewMovieTitle" class="details-title"></h3>
                    <div class="details-grid">
                        <div class="detail-item">
                            <label><i class="fas fa-tags"></i> Genre:</label>
                            <span id="viewGenre"></span>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-globe"></i> Language:</label>
                            <span id="viewLanguage"></span>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-clock"></i> Duration:</label>
                            <span id="viewDuration"></span>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-star"></i> Rating:</label>
                            <span id="viewRatings"></span>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-layer-group"></i> Category:</label>
                            <span id="viewCategory"></span>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-info-circle"></i> Status:</label>
                            <span id="viewStatus" class="status-text"></span>
                        </div>
                    </div>
                    <div class="detail-description">
                        <label><i class="fas fa-align-left"></i> Description:</label>
                        <p id="viewDescription"></p>
                    </div>
                    
                    <!-- Showtimes Section -->
                    <div class="detail-showtimes">
                        <div id="viewShowtimes"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="modal-btn manage-seats-btn" id="manageSeatsBtn">
                <i class="fas fa-th"></i> Manage Seats
            </button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Global variables
    let currentCinemaId = {{ $selectedCinemaId ?? ($cinemas->first()->cinemaID ?? 'null') }};
    let currentDate = '{{ $selectedDate }}';
    let currentShowtimeId = {{ $selectedShowtimeId ?? 'null' }};
    let isEditing = false;
    let currentMovieId = null;
    let currentMovieShowtimes = [];
    
    // DOM elements
    const dateSelect = document.getElementById('dateSelect');
    const showtimeSelect = document.getElementById('showtimeSelect');
    const applyFiltersBtn = document.getElementById('applyFilters');
    const searchInput = document.getElementById('searchMovies');
    const moviesContainer = document.getElementById('moviesContainer');
    const emptyState = document.getElementById('emptyState');
    const movieCountElement = document.getElementById('movieCount');
    const currentCinemaElement = document.getElementById('currentCinema');
    const currentDateElement = document.getElementById('currentDate');
    
    // Modal elements
    const addMovieBtn = document.getElementById('addMovieBtn');
    const movieModal = document.getElementById('movieModal');
    const viewMovieModal = document.getElementById('viewMovieModal');
    const movieForm = document.getElementById('movieForm');
    const modalTitle = document.getElementById('modalTitle');
    const saveButtonText = document.getElementById('saveButtonText');
    const deleteMovieBtn = document.getElementById('deleteMovieBtn');
    const showtimeSection = document.getElementById('showtimeSection');
    const posterInput = document.getElementById('moviePoster');
    const posterPreview = document.getElementById('posterPreview');
    const posterImage = document.getElementById('posterImage');
    const descriptionTextarea = document.getElementById('description');
    const charCount = document.getElementById('charCount');
    const manageSeatsBtn = document.getElementById('manageSeatsBtn');

    // Initialize
    loadMovies();
    setMinDate();
    
    // Set minimum date to today
    function setMinDate() {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('assignDate').setAttribute('min', today);
        dateSelect.setAttribute('min', '2020-01-01'); // Allow past dates for filtering
    }
    
    // Event Listeners
    
    // Cinema location selection
    document.addEventListener('click', function(e) {
        if (e.target.closest('.location-btn')) {
            const btn = e.target.closest('.location-btn');
            const cinemaId = btn.dataset.cinemaId;
            
            // Update active button
            document.querySelectorAll('.location-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            // Update current cinema
            currentCinemaId = parseInt(cinemaId);
            currentCinemaElement.textContent = btn.textContent.trim();
            
            // Reset showtime selection
            currentShowtimeId = null;
            showtimeSelect.innerHTML = '<option value="">All Showtimes</option>';
            
            // Load showtimes for new cinema
            loadShowtimes();
        }
    });
    
    // Date change
    dateSelect.addEventListener('change', function() {
        currentDate = this.value;
        updateDateDisplay();
        
        // Reset showtime selection
        currentShowtimeId = null;
        showtimeSelect.value = '';
        
        loadShowtimes();
    });
    
    // Apply filters
    applyFiltersBtn.addEventListener('click', function() {
        currentShowtimeId = showtimeSelect.value || null;
        loadMovies();
    });
    
    // Search functionality
    let searchTimeout;
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            loadMovies();
        }, 500);
    });
    
    // Add new movie
    addMovieBtn.addEventListener('click', function() {
        openAddModal();
    });
    
    // File upload handling
    posterInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        const fileName = document.querySelector('.file-name');
        
        if (file) {
            fileName.textContent = file.name;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                posterImage.src = e.target.result;
                posterPreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else {
            fileName.textContent = 'No file chosen';
            posterPreview.style.display = 'none';
        }
    });
    
    // Duration and start time change for end time calculation
    document.getElementById('duration').addEventListener('input', calculateEndTime);
    document.getElementById('assignStartTime').addEventListener('change', function() {
        calculateEndTime();
        checkTimeConflict();
    });
    
    // Cinema change for hall loading and validation
    document.getElementById('assignCinema').addEventListener('change', function() {
        loadHalls();
        checkTimeConflict();
    });
    
    // Hall change for validation
    document.getElementById('assignHall').addEventListener('change', checkTimeConflict);
    
    // Date change for validation
    document.getElementById('assignDate').addEventListener('change', function() {
        const selectedDate = this.value;
        const today = new Date().toISOString().split('T')[0];
        
        // Prevent selecting past dates
        if (selectedDate < today) {
            showAlert('Invalid Date', 'Cannot select past dates for new showtimes.', 'error');
            this.value = today;
            return;
        }
        checkTimeConflict();
    });
    
    // Character counter
    descriptionTextarea.addEventListener('input', function() {
        charCount.textContent = this.value.length;
    });
    
    // Movie form submission - FIXED UPDATE FUNCTIONALITY
    movieForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Prevent double submission
        const submitBtn = document.querySelector('.save-btn');
        if (submitBtn.disabled) return;
        
        if (!isEditing) {
            // Validate showtime fields for new movies
            if (!validateShowtimeFields()) {
                return;
            }
        }
        
        saveMovie();
    });
    
    // Alternative way to handle update - direct button click
    document.addEventListener('click', function(e) {
        if (e.target.closest('.save-btn') && isEditing) {
            e.preventDefault();
            saveMovie();
        }
    });
    
    // Delete movie
    deleteMovieBtn.addEventListener('click', function() {
        deleteMovie();
    });
    
    // Manage seats button
    manageSeatsBtn.addEventListener('click', function() {
        // Redirect to seat management for this movie
        window.location.href = '/admin/seats';
    });
    
    // Close modals
    document.querySelector('.close-modal').addEventListener('click', closeMovieModal);
    document.querySelector('.close-view-modal').addEventListener('click', closeViewModal);
    
    // Close modal on outside click
    window.addEventListener('click', function(e) {
        if (e.target === movieModal) {
            closeMovieModal();
        }
        if (e.target === viewMovieModal) {
            closeViewModal();
        }
    });
    
    // Functions
    
    function updateDateDisplay() {
        const dateObj = new Date(currentDate);
        const formattedDate = dateObj.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        currentDateElement.textContent = formattedDate;
    }
    
    function validateShowtimeFields() {
        const requiredFields = ['assignCinema', 'assignHall', 'assignDate', 'assignStartTime'];
        const missingFields = [];
        
        requiredFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (!field.value.trim()) {
                missingFields.push(field.previousElementSibling.textContent.replace('*', '').trim());
            }
        });
        
        if (missingFields.length > 0) {
            showAlert('Missing Information', `Please fill in the following fields:\n• ${missingFields.join('\n• ')}`, 'error');
            return false;
        }
        
        // Check for time conflicts
        const conflictWarning = document.getElementById('timeConflictWarning');
        if (conflictWarning.style.display !== 'none') {
            showAlert('Time Conflict', 'Please resolve the time conflict before saving.', 'error');
            return false;
        }
        
        return true;
    }
    
    function checkTimeConflict() {
        const hallId = document.getElementById('assignHall').value;
        const date = document.getElementById('assignDate').value;
        const startTime = document.getElementById('assignStartTime').value;
        const duration = document.getElementById('duration').value;
        const conflictWarning = document.getElementById('timeConflictWarning');
        
        if (!hallId || !date || !startTime || !duration) {
            conflictWarning.style.display = 'none';
            return;
        }
        
        const params = new URLSearchParams({
            hallID: hallId,
            date: date,
            startTime: startTime,
            duration: duration
        });
        
        if (isEditing && currentMovieId) {
            params.append('excludeMovieId', currentMovieId);
        }
        
        fetch(`/admin/movies/check-time-conflict?${params}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.hasConflict) {
                        conflictWarning.style.display = 'block';
                    } else {
                        conflictWarning.style.display = 'none';
                    }
                    
                    // Update end time
                    if (data.endTime) {
                        document.getElementById('assignEndTime').value = data.endTime;
                    }
                }
            })
            .catch(error => {
                console.error('Error checking time conflict:', error);
            });
    }
    
    function loadShowtimes() {
        if (!currentCinemaId || !currentDate) return;
        
        fetch(`/admin/movies/showtimes?cinema_id=${currentCinemaId}&date=${currentDate}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateShowtimeOptions(data.data);
                    loadMovies();
                } else {
                    console.error('Error loading showtimes:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
    
    function loadHalls() {
        const cinemaId = document.getElementById('assignCinema').value;
        if (!cinemaId) {
            document.getElementById('assignHall').innerHTML = '<option value="">Select Hall</option>';
            return;
        }
        
        fetch(`/admin/movies/halls?cinema_id=${cinemaId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const hallSelect = document.getElementById('assignHall');
                    hallSelect.innerHTML = '<option value="">Select Hall</option>';
                    data.data.forEach(hall => {
                        const option = document.createElement('option');
                        option.value = hall.hallID;
                        option.textContent = hall.display;
                        hallSelect.appendChild(option);
                    });
                } else {
                    console.error('Error loading halls:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
    
    function updateShowtimeOptions(showtimes) {
        showtimeSelect.innerHTML = '<option value="">All Showtimes</option>';
        
        showtimes.forEach(showtime => {
            const option = document.createElement('option');
            option.value = showtime.showtimeID;
            // FIXED: Remove duplicate "Hall" text
            option.textContent = showtime.startTime + ' - ' + showtime.endTime + ' | ' + 
                               showtime.movie + ' (' + showtime.hall + ')';
            showtimeSelect.appendChild(option);
        });
        
        // Reset current showtime if it doesn't exist in new list
        if (currentShowtimeId) {
            const exists = showtimes.some(st => st.showtimeID == currentShowtimeId);
            if (!exists) {
                currentShowtimeId = null;
            } else {
                showtimeSelect.value = currentShowtimeId;
            }
        }
    }
    
    function loadMovies() {
        const params = new URLSearchParams();
        
        if (currentCinemaId) {
            params.append('cinema_id', currentCinemaId);
        }
        
        params.append('date', currentDate);
        
        if (currentShowtimeId) {
            params.append('showtime_id', currentShowtimeId);
        }
        
        if (searchInput.value.trim()) {
            params.append('search', searchInput.value.trim());
        }
        
        fetch(`/admin/movies/get-movies?${params}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayMovies(data.data);
                    movieCountElement.textContent = data.total;
                } else {
                    console.error('Error loading movies:', data.message);
                    showEmptyState();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showEmptyState();
            });
    }
    
    function calculateEndTime() {
        const duration = document.getElementById('duration').value;
        const startTime = document.getElementById('assignStartTime').value;
        const endTimeDisplay = document.getElementById('assignEndTime');
        
        if (duration && startTime) {
            const [hours, minutes] = startTime.split(':').map(Number);
            const startDate = new Date();
            startDate.setHours(hours, minutes, 0);
            
            const endDate = new Date(startDate.getTime() + parseInt(duration) * 60000);
            const endTimeString = endDate.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            });
            
            endTimeDisplay.value = endTimeString;
        } else {
            endTimeDisplay.value = '';
        }
    }
    
    function showEmptyState() {
        moviesContainer.style.display = 'none';
        emptyState.style.display = 'flex';
        movieCountElement.textContent = '0';
    }
    
    function displayMovies(movies) {
        if (movies.length === 0) {
            showEmptyState();
            return;
        }
        
        moviesContainer.innerHTML = '';
        emptyState.style.display = 'none';
        moviesContainer.style.display = 'grid';
        
        movies.forEach(movie => {
            const movieCard = createMovieCard(movie);
            moviesContainer.appendChild(movieCard);
        });
    }
    
    function createMovieCard(movie) {
        const card = document.createElement('div');
        card.className = 'movie-card';
        card.dataset.movieId = movie.movieID;
        
        const statusClass = movie.status ? movie.status.toLowerCase().replace(/\s+/g, '-') : 'unknown';
        
        // FIXED: Proper image URL handling with multiple fallbacks
        let posterUrl = movie.moviePoster;
        
        // If no poster, use default
        if (!posterUrl || posterUrl === 'images/default-movie.jpg') {
            posterUrl = '/images/default-movie.jpg';
        } else if (!posterUrl.startsWith('http') && !posterUrl.startsWith('/')) {
            // Add leading slash if missing
            posterUrl = '/' + posterUrl;
        }
        
        card.innerHTML = `
            <div class="movie-card-overlay">
                <div class="movie-actions">
                    <button class="action-icon view-btn" data-movie-id="${movie.movieID}" title="View Details">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="action-icon edit-btn" data-movie-id="${movie.movieID}" title="Edit Movie">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="action-icon delete-btn" data-movie-id="${movie.movieID}" title="Delete Movie">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            </div>
            
            <div class="status-badge ${statusClass}">
                ${movie.status || 'Unknown'}
            </div>
            
            <div class="movie-poster">
                <img src="${posterUrl}" 
                    alt="${movie.movieTitle}" 
                    onerror="this.onerror=null; this.src='/images/default-movie.jpg';"
                    loading="lazy">
            </div>
            
            <div class="movie-info">
                <h4 class="movie-title" title="${movie.movieTitle}">${movie.movieTitle}</h4>
                
                <div class="movie-tags">
                    <span class="tag genre">${movie.genre}</span>
                    <span class="tag language">${movie.language}</span>
                    <span class="tag duration">${movie.duration}min</span>
                </div>
                
                ${movie.showtimes && movie.showtimes.length > 0 ? `
                    <div class="showtime-info">
                        <i class="fas fa-clock"></i>
                        <span>${movie.showtimes[0].hall}</span>
                        ${movie.showtimes[0].cinema ? ` - ${movie.showtimes[0].cinema}` : ''}
                    </div>
                ` : ''}
            </div>
        `;
        
        // Add event listeners to action buttons
        card.querySelector('.view-btn').addEventListener('click', () => viewMovie(movie.movieID));
        card.querySelector('.edit-btn').addEventListener('click', () => openEditModal(movie.movieID));
        card.querySelector('.delete-btn').addEventListener('click', () => confirmDeleteMovie(movie.movieID));
        
        return card;
    }

    function openAddModal() {
        isEditing = false;
        currentMovieId = null;
        modalTitle.innerHTML = '<i class="fas fa-plus"></i> Add New Movie';
        saveButtonText.textContent = 'Save Movie';
        deleteMovieBtn.style.display = 'none';
        showtimeSection.style.display = 'block';
        
        movieForm.reset();
        posterPreview.style.display = 'none';
        charCount.textContent = '0';
        document.querySelector('.file-name').textContent = 'No file chosen';
        document.getElementById('timeConflictWarning').style.display = 'none';
        
        // Set default cinema if one is selected
        if (currentCinemaId) {
            document.getElementById('assignCinema').value = currentCinemaId;
            loadHalls();
        }
        
        // Set default date
        document.getElementById('assignDate').value = currentDate >= new Date().toISOString().split('T')[0] ? currentDate : new Date().toISOString().split('T')[0];
        
        movieModal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    function openEditModal(movieId) {
        isEditing = true;
        currentMovieId = movieId;
        modalTitle.innerHTML = '<i class="fas fa-edit"></i> Edit Movie';
        saveButtonText.textContent = 'Update Movie';
        deleteMovieBtn.style.display = 'none'; // Hide delete button in edit modal
        showtimeSection.style.display = 'none'; // Hide showtime section for editing
        
        // Load movie data
        fetch(`/admin/movies/${movieId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const movie = data.data;
                    
                    document.getElementById('movieID').value = movie.movieID;
                    document.getElementById('movieTitle').value = movie.movieTitle;
                    document.getElementById('genre').value = movie.genre;
                    document.getElementById('language').value = movie.language;
                    document.getElementById('duration').value = movie.duration;
                    document.getElementById('ratings').value = movie.ratings || '';
                    document.getElementById('category').value = movie.category || '';
                    document.getElementById('description').value = movie.description || '';
                    
                    charCount.textContent = (movie.description || '').length;
                    
                    if (movie.moviePoster) {
                        posterImage.src = movie.moviePoster;
                        posterPreview.style.display = 'block';
                    }
                    
                    movieModal.style.display = 'block';
                    document.body.style.overflow = 'hidden';
                } else {
                    showAlert('Error', 'Unable to load movie details.', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('Error', 'Unable to load movie details.', 'error');
            });
    }
function viewMovie(movieId) {
    // Build URL with current context parameters
    const params = new URLSearchParams();
    
    
    if (currentCinemaId) {
        params.append('cinema_id', currentCinemaId);
    }
    if (currentDate) {
        params.append('date', currentDate);
    }
    
    const url = `/admin/movies/${movieId}?${params.toString()}`;
    console.log('Fetching URL:', url);
    
    fetch(url, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
        .then(response => response.json())
        .then(data => {
            console.log('Movie details response:', data);
            
            if (data.success) {
                const movie = data.data;
                currentMovieId = movieId;
                
                // Store movie showtimes for seat management
                currentMovieShowtimes = movie.showtimes || [];
                
                document.getElementById('viewPosterImage').src = movie.moviePoster;
                document.getElementById('viewMovieTitle').textContent = movie.movieTitle;
                document.getElementById('viewGenre').textContent = movie.genre;
                document.getElementById('viewLanguage').textContent = movie.language;
                document.getElementById('viewDuration').textContent = movie.duration + ' minutes';
                document.getElementById('viewRatings').textContent = movie.ratings || 'Not rated';
                document.getElementById('viewCategory').textContent = movie.category || 'No category';
                
                const statusText = document.getElementById('viewStatus');
                statusText.textContent = movie.status || 'Unknown';
                statusText.className = `status-text ${(movie.status || '').toLowerCase().replace(/\s+/g, '-')}`;
                
                document.getElementById('viewDescription').textContent = movie.description || 'No description available.';
                
                // Display filtered showtimes for current context
                const showtimesContainer = document.getElementById('viewShowtimes');
                console.log('Processing showtimes:', movie.showtimes);
                
                // Filter showtimes based on current cinema and date
                let filteredShowtimes = movie.showtimes || [];
                
                if (currentCinemaId) {
                    filteredShowtimes = filteredShowtimes.filter(showtime => 
                        showtime.cinema && parseInt(showtime.cinema.cinemaID) === parseInt(currentCinemaId)
                    );
                }
                
                if (currentDate) {
                    // Format the selected date for comparison (YYYY-MM-DD)
                    const selectedDate = new Date(currentDate);
                    const formattedSelectedDate = selectedDate.toISOString().split('T')[0];
                    
                    filteredShowtimes = filteredShowtimes.filter(showtime => {
                        // Parse the showtime date - ensure we get the exact date
                        let showtimeDate;
                        if (showtime.date) {
                            // Use the exact date string from the API response
                            showtimeDate = new Date(showtime.date);
                            const formattedShowtimeDate = showtimeDate.toISOString().split('T')[0];
                            return formattedShowtimeDate === formattedSelectedDate;
                        }
                        return false; // Skip if no date available
                    });
                }

                console.log('Filtered showtimes:', filteredShowtimes);
                
                if (filteredShowtimes.length > 0) {
                    let showtimesHtml = '';
                    
                    // Add context info showing what we're filtering by
                    if (currentCinemaId || currentDate) {
                        showtimesHtml += '<div class="context-info">';
                        showtimesHtml += '<span class="context-label">Filtered by:</span>';
                        if (currentCinemaId) {
                            const cinemaName = document.querySelector('.location-btn.active')?.textContent?.trim() || 'Selected Cinema';
                            showtimesHtml += `<span class="context-item"><i class="fas fa-building"></i> ${cinemaName}</span>`;
                        }
                        if (currentDate) {
                            const dateObj = new Date(currentDate);
                            const formattedDate = dateObj.toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            });
                            showtimesHtml += `<span class="context-item"><i class="fas fa-calendar"></i> ${formattedDate}</span>`;
                        }
                        showtimesHtml += '</div>';
                    }
                    
                    showtimesHtml += '<h4>Scheduled Showtimes:</h4><div class="showtimes-list">';
                    filteredShowtimes.forEach(showtime => {
                        const statusClass = showtime.status;
                        // Format the date for display
                        const showtimeDate = new Date(showtime.dateFormatted || showtime.date);
                        const formattedDisplayDate = showtimeDate.toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'short',
                            day: 'numeric'
                        });
                        
                        showtimesHtml += `
                            <div class="showtime-item ${statusClass}">
                                <div class="showtime-date">${formattedDisplayDate}</div>
                                <div class="showtime-time">${showtime.startTime} - ${showtime.endTime}</div>
                                <div class="showtime-location">${showtime.cinema.cinemaName} - ${showtime.hall.hallName}</div>
                                <div class="showtime-status status-${statusClass}">${showtime.status}</div>
                            </div>
                        `;
                    });
                    showtimesHtml += '</div>';
                    showtimesContainer.innerHTML = showtimesHtml;
                } else {
                    let noShowtimesMsg = 'No showtimes scheduled for this movie';
                    if (currentCinemaId || currentDate) {
                        const contextParts = [];
                        if (currentCinemaId) {
                            const cinemaName = document.querySelector('.location-btn.active')?.textContent?.trim();
                            contextParts.push(cinemaName);
                        }
                        if (currentDate) {
                            const dateObj = new Date(currentDate);
                            const formattedDate = dateObj.toLocaleDateString('en-US', { 
                                month: 'short', 
                                day: 'numeric', 
                                year: 'numeric' 
                            });
                            contextParts.push(formattedDate);
                        }
                        noShowtimesMsg += ` for ${contextParts.join(' on ')}`;
                    }
                    showtimesContainer.innerHTML = `<p class="no-showtimes">${noShowtimesMsg}.</p>`;
                }
                
                viewMovieModal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            } else {
                showAlert('Error', 'Unable to load movie details.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error', 'Unable to load movie details.', 'error');
        });
    }
    
    function saveMovie() {
        const submitBtn = document.querySelector('.save-btn');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitBtn.disabled = true;
        
        if (isEditing) {
            // Handle UPDATE operation
            const formData = new FormData();
            
            // Add all form fields to FormData
            formData.append('movieTitle', document.getElementById('movieTitle').value);
            formData.append('genre', document.getElementById('genre').value);
            formData.append('language', document.getElementById('language').value);
            formData.append('duration', document.getElementById('duration').value);
            formData.append('ratings', document.getElementById('ratings').value);
            formData.append('category', document.getElementById('category').value);
            formData.append('description', document.getElementById('description').value);
            
            // Add poster file if selected
            const posterFile = document.getElementById('moviePoster').files[0];
            if (posterFile) {
                formData.append('moviePoster', posterFile);
            }
            
            // Add Laravel method spoofing for PUT request
            formData.append('_method', 'PUT');
            formData.append('_token', '{{ csrf_token() }}');
            
            fetch(`/admin/movies/${currentMovieId}`, {
                method: 'POST', // Laravel expects POST with _method=PUT
                headers: {
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(handleSaveResponse)
            .catch(handleSaveError)
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
            
        } else {
            // Handle CREATE operation
            const formData = new FormData(movieForm);
            
            fetch('/admin/movies', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(handleSaveResponse)
            .catch(handleSaveError)
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        }
    }
    
    function handleSaveResponse(data) {
        if (data.success) {
            showAlert('Success', data.message, 'success');
            closeMovieModal();
            loadMovies();
            
            // Refresh showtimes if needed
            if (currentCinemaId && !isEditing) {
                loadShowtimes();
            }
        } else {
            if (data.errors) {
                let errorMessage = 'Validation errors:\n';
                Object.values(data.errors).forEach(errors => {
                    errors.forEach(error => errorMessage += '• ' + error + '\n');
                });
                showAlert('Validation Error', errorMessage, 'error');
            } else {
                showAlert('Error', data.message || 'An error occurred while saving.', 'error');
            }
        }
    }
    
    function handleSaveError(error) {
        console.error('Error:', error);
        showAlert('Error', 'Unable to save movie. Please check your connection and try again.', 'error');
    }
    
    function confirmDeleteMovie(movieId) {
        showConfirm(
            'Delete Movie',
            'Are you sure you want to delete this movie? This action cannot be undone and will remove all associated showtimes.',
            'warning',
            () => deleteMovieConfirmed(movieId)
        );
    }
    
    function deleteMovie() {
        if (!currentMovieId) return;
        
        showConfirm(
            'Delete Movie',
            'Are you sure you want to delete this movie? This action cannot be undone and will remove all associated showtimes.',
            'warning',
            () => deleteMovieConfirmed(currentMovieId)
        );
    }
    
    function deleteMovieConfirmed(movieId) {
        const deleteBtn = document.querySelector(`[data-movie-id="${movieId}"].delete-btn`) || deleteMovieBtn;
        const originalText = deleteBtn.innerHTML;
        
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        deleteBtn.disabled = true;
        
        fetch(`/admin/movies/${movieId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Success', data.message, 'success');
                closeMovieModal();
                loadMovies();
                
                // Refresh showtimes if needed
                if (currentCinemaId) {
                    loadShowtimes();
                }
            } else {
                showAlert('Error', data.message || 'Unable to delete movie.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error', 'Unable to delete movie. Please try again.', 'error');
        })
        .finally(() => {
            deleteBtn.innerHTML = originalText;
            deleteBtn.disabled = false;
        });
    }
    
    function closeMovieModal() {
        movieModal.style.display = 'none';
        document.body.style.overflow = '';
        movieForm.reset();
        posterPreview.style.display = 'none';
        charCount.textContent = '0';
        document.querySelector('.file-name').textContent = 'No file chosen';
        document.getElementById('timeConflictWarning').style.display = 'none';
    }
    
    function closeViewModal() {
        viewMovieModal.style.display = 'none';
        document.body.style.overflow = '';
    }
    
    function showAlert(title, message, type) {
        const alertModal = document.createElement('div');
        alertModal.className = 'custom-alert-modal';
        alertModal.innerHTML = `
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
        document.body.appendChild(alertModal);
        alertModal.style.display = 'flex'; // Changed to flex for centering
        
        setTimeout(() => {
            if (alertModal.parentNode) {
                alertModal.remove();
            }
        }, 5000);
    }
    
    function showConfirm(title, message, type, onConfirm) {
        const confirmModal = document.createElement('div');
        confirmModal.className = 'custom-confirm-modal';
        confirmModal.innerHTML = `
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
                    <button class="confirm-btn cancel-btn">Cancel</button>
                    <button class="confirm-btn delete-btn">Delete</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(confirmModal);
        confirmModal.style.display = 'flex'; // Changed to flex for centering
        
        confirmModal.querySelector('.cancel-btn').addEventListener('click', () => confirmModal.remove());
        confirmModal.querySelector('.delete-btn').addEventListener('click', () => {
            onConfirm();
            confirmModal.remove();
        });
    }
});
</script>
@endsection

@section('styles')
<style>
/* Base Styles */
.movie-management-container {
    padding: 25px;
    min-height: calc(100vh - 100px);
    background: linear-gradient(135deg, rgba(30, 30, 46, 0.1), rgba(41, 39, 40, 0.1));
}

/* Page Header */
.page-header {
    margin-bottom: 30px;
}

.page-title {
    margin: 0;
    color: var(--text-color);
    font-size: 32px;
    font-weight: 700;
}

/* Location Selection - Updated Design - No "All Locations" */
.location-selection {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
}

.location-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 15px;
    color: var(--text-color);
    font-weight: 600;
    font-size: 16px;
}

.location-header i {
    color: var(--primary-blue);
    font-size: 18px;
}

.location-options {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.location-btn {
    padding: 12px 20px;
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.05));
    border: 2px solid var(--border-color);
    border-radius: 12px;
    color: var(--text-muted);
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.location-btn::before {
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

.location-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
    color: white;
}

.location-btn:hover::before {
    left: 0;
}

.location-btn.active {
    background: var(--primary-gradient);
    color: white;
    border-color: transparent;
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

.location-btn.active::before {
    left: 0;
}

/* Filter Section */
.filter-section {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    display: flex;
    gap: 20px;
    align-items: end;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    flex-direction: column;
    min-width: 200px;
    flex: 1;
}

.filter-group label {
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--text-color);
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Form control styling - FIXED: White time input icons */
.form-control {
    padding: 12px 16px;
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.02));
    border: 2px solid var(--border-color);
    border-radius: 10px;
    color: var(--text-color);
    font-size: 14px;
    transition: all 0.3s ease;
}

/* FIXED: Time input styling for white icons on dark background */
input[type="time"].form-control {
    color: white !important;
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.02));
}

input[type="time"].form-control::-webkit-calendar-picker-indicator {
    filter: invert(1) brightness(2);
    cursor: pointer;
    opacity: 0.8;
}

input[type="time"].form-control::-webkit-calendar-picker-indicator:hover {
    opacity: 1;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1);
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.05), rgba(255, 255, 255, 0.02));
}

.form-control option {
    background: var(--darker-bg);
    color: var(--text-color);
}

/* White date picker */
.date-picker {
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.02));
    color: white !important;
    border: 2px solid var(--border-color);
}

.date-picker:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1);
}

.date-picker::-webkit-calendar-picker-indicator {
    filter: invert(1) brightness(2);
    cursor: pointer;
    opacity: 0.8;
}

.date-picker::-webkit-calendar-picker-indicator:hover {
    opacity: 1;
}

.filter-apply-btn {
    padding: 12px 24px;
    background: var(--primary-gradient);
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    height: fit-content;
}

.filter-apply-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

/* Selection Info */
.selection-info {
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.1), rgba(131, 56, 236, 0.1));
    border: 1px solid rgba(58, 134, 255, 0.2);
    border-radius: 12px;
    padding: 15px 20px;
    margin-bottom: 25px;
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text-color);
    font-size: 14px;
}

.info-item i {
    color: var(--primary-blue);
    width: 16px;
}

/* Actions Bar */
.actions-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 15px;
}

.search-container {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: 15px;
    color: var(--text-muted);
    font-size: 16px;
    z-index: 1;
}

.search-input {
    padding: 12px 15px 12px 45px;
    background: linear-gradient(135deg, var(--darker-bg), rgba(255, 255, 255, 0.02));
    border: 2px solid var(--border-color);
    border-radius: 10px;
    color: var(--text-color);
    font-size: 14px;
    width: 300px;
    transition: all 0.3s ease;
}

.search-input:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(58, 134, 255, 0.1);
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.05), rgba(255, 255, 255, 0.02));
}

.add-movie-btn {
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

.add-movie-btn:hover {
    opacity: 0.9;
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(6, 214, 160, 0.3);
}

/* Movies Grid */
.movies-grid {
    position: relative;
}

#moviesContainer {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
}

/* Movie Card */
.movie-card {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    overflow: hidden;
    position: relative;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
}

.movie-card:hover {
    transform: translateY(-12px) scale(1.02);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.movie-card:hover .movie-card-overlay {
    opacity: 1;
    visibility: visible;
}

.movie-card-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.6));
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(3px);
}

.movie-actions {
    display: flex;
    gap: 15px;
}

.action-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 18px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    backdrop-filter: blur(10px);
}

.action-icon.view-btn {
    background: rgba(58, 134, 255, 0.2);
}

.action-icon.view-btn:hover {
    background: var(--primary-blue);
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.4);
}

.action-icon.edit-btn {
    background: rgba(6, 214, 160, 0.2);
}

.action-icon.edit-btn:hover {
    background: var(--primary-mint);
    color: black;
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(6, 214, 160, 0.4);
}

.action-icon.delete-btn {
    background: rgba(255, 91, 102, 0.2);
}

.action-icon.delete-btn:hover {
    background: var(--primary-red);
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(255, 91, 102, 0.4);
}

.status-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    z-index: 5;
    backdrop-filter: blur(10px);
}

.status-badge.upcoming {
    background: rgba(58, 134, 255, 0.2);
    color: var(--primary-blue);
    border: 1px solid rgba(58, 134, 255, 0.4);
}

.status-badge.on-show {
    background: rgba(6, 214, 160, 0.2);
    color: var(--primary-mint);
    border: 1px solid rgba(6, 214, 160, 0.4);
}

.status-badge.ended {
    background: rgba(255, 91, 102, 0.2);
    color: var(--primary-red);
    border: 1px solid rgba(255, 91, 102, 0.4);
}

.movie-poster {
    position: relative;
    height: 0;
    padding-bottom: 150%;
    overflow: hidden;
}

.movie-poster img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.movie-card:hover .movie-poster img {
    transform: scale(1.1);
}

.movie-info {
    padding: 20px;
}

.movie-title {
    margin: 0 0 12px 0;
    font-size: 18px;
    color: var(--text-color);
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.3;
}

.movie-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 15px;
}

.tag {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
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

.tag.duration {
    background: rgba(255, 91, 102, 0.2);
    color: var(--primary-red);
    border: 1px solid rgba(255, 91, 102, 0.3);
}

.showtime-info {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text-muted);
    font-size: 13px;
    margin-bottom: 15px;
    font-weight: 500;
}

.showtime-info i {
    color: var(--primary-blue);
}

/* Empty State */
.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 80px 20px;
    color: var(--text-muted);
    text-align: center;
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
    /* FIXED: Center the modal content */
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    margin: 0 auto;
    border-radius: 20px;
    width: calc(100vw - 40px); /* FIXED: Full viewport width minus padding */
    max-width: 900px; /* FIXED: Increased max-width for better span */
    border: 1px solid rgba(255, 255, 255, 0.1);
    overflow: hidden;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(20px);
    animation: slideInUp 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    margin-top: 70px;
}

/* FIXED: Ensure modal body spans full width */
.modal-body {
    padding: 30px;
    width: 100%;
    box-sizing: border-box;
}

/* FIXED: Ensure form elements span full width */
.form-row {
    display: flex;
    gap: 20px;
    width: 100%;
}

.form-group {
    margin-bottom: 24px;
    flex: 1;
    width: 100%;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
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

.close-modal, .close-view-modal {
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

.close-modal:hover, .close-view-modal:hover {
    color: var(--text-color);
    background: rgba(255, 255, 255, 0.1);
    transform: scale(1.1);
}

.modal-body {
    padding: 30px;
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

.form-text {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 5px;
}

.char-counter {
    text-align: right;
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 5px;
}

/* Custom File Upload */
.file-upload-container {
    display: flex;
    align-items: center;
    gap: 15px;
}

.file-input {
    display: none;
}

.file-upload-btn {
    padding: 12px 20px;
    background: linear-gradient(135deg, var(--primary-blue), rgba(58, 134, 255, 0.8));
    color: white;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.file-upload-btn:hover {
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.9), var(--primary-blue));
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

.file-name {
    color: var(--text-muted);
    font-size: 13px;
}

.poster-preview {
    margin-bottom: 20px;
}

.poster-preview img {
    max-width: 200px;
    max-height: 300px;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.poster-preview label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    color: var(--text-color);
}

/* Showtime Section */
.showtime-section {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.conflict-warning {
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

.conflict-warning i {
    color: var(--primary-red);
}

/* FIXED: Modal Footer - Button placement BELOW all movie information */
.modal-footer {
    padding: 25px 30px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.modal-btn {
    width: 100%;
    padding: 14px 24px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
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

.modal-btn.edit-btn {
    background: linear-gradient(135deg, var(--primary-blue), rgba(58, 134, 255, 0.8));
    color: white;
}

.modal-btn.edit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(58, 134, 255, 0.3);
}

.modal-btn.manage-seats-btn {
    background: var(--primary-blue);
    color: white;
}

.modal-btn.manage-seats-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(131, 56, 236, 0.3);
}

/* View Movie Modal Styles */
.movie-details {
    display: flex;
    gap: 30px;
    align-items: flex-start;
}

.movie-poster-section {
    flex-shrink: 0;
}

.details-poster {
    width: 200px;
    height: 300px;
    object-fit: cover;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.movie-info-section {
    flex: 1;
}

.details-title {
    margin: 0 0 20px 0;
    font-size: 24px;
    color: var(--text-color);
    font-weight: 700;
    line-height: 1.3;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.detail-item label {
    font-size: 12px;
    color: var(--text-muted);
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.detail-item span {
    font-size: 14px;
    color: var(--text-color);
    font-weight: 500;
}

/* Status text styling for view modal */
.status-text {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
}

.status-text.upcoming {
    background: rgba(58, 134, 255, 0.2);
    color: var(--primary-blue);
    border: 1px solid rgba(58, 134, 255, 0.4);
    width: 7vw;
}

.status-text.on-show {
    background: rgba(6, 214, 160, 0.2);
    color: var(--primary-mint);
    border: 1px solid rgba(6, 214, 160, 0.4);
    width: 100px;
}

.status-text.ended {
    background: rgba(255, 91, 102, 0.2);
    color: var(--primary-red);
    border: 1px solid rgba(255, 91, 102, 0.4);
    width: 90px;
}

.detail-description {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 20px;
}

.detail-description label {
    font-size: 14px;
    color: var(--text-color);
    font-weight: 600;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.detail-description p {
    margin: 0;
    line-height: 1.6;
    color: var(--text-muted);
}

/* Showtimes display in view modal */
.detail-showtimes {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 20px;
    margin-top: 20px;
}

.context-info {
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.1), rgba(131, 56, 236, 0.1));
    border: 1px solid rgba(58, 134, 255, 0.2);
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 15px;
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.context-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: var(--primary-blue);
}

.context-item i {
    font-size: 14px;
}

.no-showtimes {
    color: var(--text-muted);
    font-style: italic;
    text-align: center;
    padding: 20px;
    background: rgba(255, 255, 255, 0.02);
    border-radius: 8px;
    border: 1px dashed rgba(255, 255, 255, 0.1);
}

.detail-showtimes h4 {
    color: var(--text-color);
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.detail-showtimes h4::before {
    content: '🎬';
    font-size: 18px;
}

.showtimes-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 200px;
    overflow-y: auto;
    padding-right: 8px; /* Space for custom scrollbar */
}

.showtime-item {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    padding: 12px;
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto;
    gap: 10px;
    align-items: center;
    transition: all 0.3s ease;
}

.showtime-item:hover {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
}

.showtime-date {
    font-size: 13px;
    font-weight: 600;
    color: var(--primary-blue);
}

.showtime-time {
    font-size: 13px;
    font-weight: 500;
    color: var(--text-color);
}

.showtime-location {
    font-size: 12px;
    color: var(--text-muted);
}

.showtime-status {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-upcoming {
    background: rgba(58, 134, 255, 0.2);
    color: var(--primary-blue);
    border: 1px solid rgba(58, 134, 255, 0.4);
}

.status-playing {
    background: rgba(6, 214, 160, 0.2);
    color: var(--primary-mint);
    border: 1px solid rgba(6, 214, 160, 0.4);
}

.status-ended {
    background: rgba(255, 91, 102, 0.2);
    color: var(--primary-red);
    border: 1px solid rgba(255, 91, 102, 0.4);
}

/* ===== CUSTOM SCROLLBAR STYLING ===== */

/* Main scrollbar for all containers */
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

/* Special styling for modal content scrollbars */
.modal-content::-webkit-scrollbar {
    width: 10px;
}

.modal-content::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--primary-red), rgba(255, 91, 102, 0.8));
    border-radius: 12px;
    border: 2px solid transparent;
    background-clip: content-box;
}

.modal-content::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, rgba(255, 91, 102, 0.9), var(--primary-red));
    background-clip: content-box;
    box-shadow: inset 0 0 0 2px rgba(255, 91, 102, 0.3);
}

/* UPDATED: Showtimes list scrollbar - BLACK COLOR */
.showtimes-list::-webkit-scrollbar {
    width: 8px;
}

.showtimes-list::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.2);
    border-radius: 8px;
}

.showtimes-list::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #000000, rgba(0, 0, 0, 0.8));
    border-radius: 8px;
    transition: all 0.3s ease;
}

.showtimes-list::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, rgba(0, 0, 0, 0.9), #000000);
    box-shadow: 0 0 8px rgba(0, 0, 0, 0.5);
}

/* Select dropdowns scrollbar */
select::-webkit-scrollbar {
    width: 8px;
}

select::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--primary-red), rgba(255, 91, 102, 0.8));
    border-radius: 8px;
}

/* Firefox scrollbar support */
* {
    scrollbar-width: thin;
    scrollbar-color: var(--primary-red) rgba(41, 39, 40, 0.3);
}

/* UPDATED: Firefox scrollbar for showtimes list - BLACK */
.showtimes-list {
    scrollbar-width: thin;
    scrollbar-color: #000000 rgba(0, 0, 0, 0.2);
}

/* FIXED: Custom Alert Styles - Center positioning */
.custom-alert-modal, .custom-confirm-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    display: flex;
    align-items: center; /* FIXED: Center vertically */
    justify-content: center; /* FIXED: Center horizontally */
    z-index: 1001;
    backdrop-filter: blur(3px);
}

.custom-alert-content, .custom-confirm-content {
    background: linear-gradient(135deg, var(--card-bg), rgba(255, 255, 255, 0.02));
    border-radius: 16px;
    padding: 30px;
    max-width: 400px;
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
    font-size: 24px;
    margin-top: 2px;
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
    margin: 0 0 8px 0;
    font-size: 18px;
    color: var(--text-color);
    font-weight: 700;
}

.alert-text p {
    margin: 0;
    font-size: 14px;
    color: var(--text-muted);
    line-height: 1.5;
    white-space: pre-line;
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
    margin-left: auto;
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
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s ease;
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
@media (max-width: 1200px) {
    #moviesContainer {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    }
    
    .page-title {
        font-size: 28px;
    }
}

@media (max-width: 768px) {
    .movie-management-container {
        padding: 15px;
    }
    
    .location-options {
        gap: 8px;
    }
    
    .location-btn {
        padding: 10px 16px;
        font-size: 12px;
    }
    
    .filter-section {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .filter-group {
        min-width: auto;
    }
    
    .selection-info {
        flex-direction: column;
        gap: 15px;
    }
    
    .actions-bar {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .search-input {
        width: 100%;
    }
    
    .add-movie-btn {
        width: 100%;
        justify-content: center;
    }
    
    #moviesContainer {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 20px;
    }
    
    .modal-content {
        width: calc(100vw - 20px); /* FIXED: Better mobile width */
        max-width: none; /* FIXED: Remove max-width on mobile */
        margin: 10px auto;
    }
    
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .movie-details {
        flex-direction: column;
        gap: 20px;
    }
    
    .details-poster {
        width: 150px;
        height: 225px;
        align-self: center;
    }
    
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .file-upload-container {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}

@media (max-width: 480px) {
    .page-title {
        font-size: 24px;
    }
    
    .location-btn {
        padding: 8px 12px;
        font-size: 11px;
    }
    
    #moviesContainer {
        grid-template-columns: 1fr;
    }
    
    .modal-content {
        border-radius: 12px;
    }
    
    .modal-header, .modal-body, .modal-footer {
        padding: 20px;
    }
    
    .custom-alert-content, .custom-confirm-content {
        padding: 25px;
        border-radius: 12px;
    }
}

/* Focus styles for accessibility */
.location-btn:focus,
.filter-apply-btn:focus,
.add-movie-btn:focus,
.action-icon:focus,
.modal-btn:focus,
.form-control:focus,
.file-upload-btn:focus {
    outline: 3px solid var(--primary-blue);
    outline-offset: 2px;
}

/* High contrast mode support */
@media (prefers-contrast: high) {
    .movie-card {
        border: 2px solid var(--text-color);
    }
    
    .status-badge {
        border-width: 2px;
    }
    
    .location-btn, .modal-btn {
        border-width: 2px;
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    .movie-card,
    .location-btn,
    .modal-btn,
    .modal-content,
    .action-icon {
        animation: none;
        transition: none;
    }
}
</style>
@endsection