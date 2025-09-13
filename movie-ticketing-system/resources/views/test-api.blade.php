<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cinema API Test Page</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .controls {
            background: #f8f9fa;
            padding: 25px;
            border-bottom: 1px solid #dee2e6;
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 130px;
        }

        .btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
        }

        .btn.success {
            background: #28a745;
        }

        .btn.success:hover {
            background: #1e7e34;
        }

        .btn.warning {
            background: #ffc107;
            color: #212529;
        }

        .btn.warning:hover {
            background: #e0a800;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        .filters input,
        .filters select {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }

        .status {
            margin: 20px 0;
            padding: 15px;
            border-radius: 6px;
            font-weight: 500;
        }

        .status.loading {
            background: #e3f2fd;
            color: #1976d2;
            border-left: 4px solid #2196f3;
        }

        .status.success {
            background: #e8f5e8;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }

        .status.error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }

        .results {
            padding: 25px;
        }

        .result-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }

        .result-header h2 {
            color: #495057;
            font-size: 1.5em;
        }

        .result-meta {
            font-size: 0.9em;
            color: #6c757d;
        }

        .json-container {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 20px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.6;
            max-height: 500px;
            overflow-y: auto;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .card h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 1.2em;
        }

        .card-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .card-info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .card-info-item:last-child {
            border-bottom: none;
        }

        .label {
            font-weight: 500;
            color: #495057;
        }

        .value {
            color: #6c757d;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-upcoming {
            background: #fff3cd;
            color: #856404;
        }

        .status-playing {
            background: #d4edda;
            color: #155724;
        }

        .status-ended {
            background: #f8d7da;
            color: #721c24;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Cinema API Test Dashboard</h1>
            <p>Test your RESTful Cinema Booking API endpoints in real-time</p>
        </div>

        <div class="controls">
            <div class="button-group">
                <button class="btn" onclick="fetchCinemas()">Get All Cinemas</button>
                <button class="btn" onclick="fetchCinemaDetails()">Get Cinema Details</button>
                <button class="btn" onclick="fetchMovies()">Get Movies</button>
                <button class="btn success" onclick="fetchShowtimes()">Get Showtimes</button>
                <button class="btn warning" onclick="fetchSeatLayout()">Get Seat Layout</button>
                <button class="btn" onclick="clearResults()">Clear Results</button>
            </div>

            <div class="filters">
                <input type="text" id="searchInput" placeholder="Search movies..." />
                <select id="cinemaSelect">
                    <option value="">All Cinemas</option>
                </select>
                <input type="date" id="dateInput" />
                <input type="number" id="showtimeInput" placeholder="Showtime ID for seat layout" />
            </div>
        </div>

        <div id="status" class="status hidden"></div>

        <div class="results">
            <div id="resultHeader" class="result-header hidden">
                <h2 id="resultTitle">API Results</h2>
                <div id="resultMeta" class="result-meta"></div>
            </div>
            <div id="resultsContainer"></div>
        </div>
    </div>

    <script>
        // Set default date to today
        document.getElementById('dateInput').valueAsDate = new Date();

        // Base API URL
        const API_BASE = '/api/v1';

        // Show status message
        function showStatus(message, type = 'loading') {
            const status = document.getElementById('status');
            status.className = `status ${type}`;
            status.textContent = message;
            status.classList.remove('hidden');

            if (type === 'loading') {
                status.innerHTML = `<span class="loading-spinner"></span>${message}`;
            }
        }

        // Hide status
        function hideStatus() {
            document.getElementById('status').classList.add('hidden');
        }

        // Show results header
        function showResultHeader(title, meta = '') {
            document.getElementById('resultTitle').textContent = title;
            document.getElementById('resultMeta').textContent = meta;
            document.getElementById('resultHeader').classList.remove('hidden');
        }

        // Clear all results
        function clearResults() {
            document.getElementById('resultsContainer').innerHTML = '';
            document.getElementById('resultHeader').classList.add('hidden');
            hideStatus();
        }

        // Generic fetch function
        async function fetchData(url, title) {
            try {
                showStatus(`Fetching ${title.toLowerCase()}...`);
                
                const response = await fetch(url);
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error?.message || `HTTP ${response.status}`);
                }

                hideStatus();
                showResultHeader(title, `Total: ${data.meta?.total || data.data?.length || 'N/A'} • Generated: ${new Date().toLocaleTimeString()}`);
                
                return data;
            } catch (error) {
                showStatus(`Error: ${error.message}`, 'error');
                console.error('API Error:', error);
                return null;
            }
        }

        // Fetch and display cinemas
        async function fetchCinemas() {
            const search = document.getElementById('searchInput').value;
            let url = `${API_BASE}/cinemas`;
            
            if (search) {
                url += `?search=${encodeURIComponent(search)}`;
            }

            const data = await fetchData(url, 'All Cinemas');
            if (!data) return;

            // Populate cinema dropdown
            const cinemaSelect = document.getElementById('cinemaSelect');
            cinemaSelect.innerHTML = '<option value="">All Cinemas</option>';
            data.data.forEach(cinema => {
                cinemaSelect.innerHTML += `<option value="${cinema.id}">${cinema.name}</option>`;
            });

            displayCinemas(data.data);
        }

        // Fetch specific cinema details
        async function fetchCinemaDetails() {
            const cinemaId = document.getElementById('cinemaSelect').value;
            
            if (!cinemaId) {
                showStatus('Please select a cinema from the dropdown first', 'error');
                return;
            }

            const url = `${API_BASE}/cinemas/${cinemaId}`;
            const data = await fetchData(url, 'Cinema Details');
            if (!data) return;

            displayCinemaDetails(data.data);
        }

        // Display cinemas in cards
        function displayCinemas(cinemas) {
            const container = document.getElementById('resultsContainer');
            
            const cardsHtml = cinemas.map(cinema => `
                <div class="card">
                    <h3>${cinema.name}</h3>
                    <div class="card-info">
                        <div class="card-info-item">
                            <span class="label">Cinema ID:</span>
                            <span class="value">${cinema.id}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Total Halls:</span>
                            <span class="value">${cinema.total_halls}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Today's Shows:</span>
                            <span class="value">${cinema.today_showtimes_count}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Available Halls:</span>
                            <span class="value">${cinema.hall_status_summary?.available || 0}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Occupied Halls:</span>
                            <span class="value">${cinema.hall_status_summary?.occupied || 0}</span>
                        </div>
                    </div>
                </div>
            `).join('');

            container.innerHTML = `<div class="cards-grid">${cardsHtml}</div>`;
        }

        // Display detailed cinema information
        function displayCinemaDetails(cinema) {
            const container = document.getElementById('resultsContainer');
            
            const hallsHtml = cinema.halls.map(hall => `
                <div class="card">
                    <h4>${hall.name}</h4>
                    <div class="card-info">
                        <div class="card-info-item">
                            <span class="label">Status:</span>
                            <span class="value">
                                <span class="status-badge status-${hall.status}">${hall.status}</span>
                            </span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Total Seats:</span>
                            <span class="value">${hall.total_seats}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Notes:</span>
                            <span class="value">${hall.notes}</span>
                        </div>
                    </div>
                </div>
            `).join('');

            const showtimesHtml = cinema.today_showtimes.map(showtime => `
                <div class="card">
                    <h4>${showtime.movie.title}</h4>
                    <div class="card-info">
                        <div class="card-info-item">
                            <span class="label">Time:</span>
                            <span class="value">${showtime.start_time} - ${showtime.end_time}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Hall:</span>
                            <span class="value">${showtime.hall.name}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Status:</span>
                            <span class="value">
                                <span class="status-badge status-${showtime.status}">${showtime.status}</span>
                            </span>
                        </div>
                    </div>
                </div>
            `).join('');

            container.innerHTML = `
                <div class="card" style="max-width: none; margin-bottom: 20px;">
                    <h3>${cinema.name} - Detailed View</h3>
                    <div class="card-info">
                        <div class="card-info-item">
                            <span class="label">Cinema ID:</span>
                            <span class="value">${cinema.id}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Total Halls:</span>
                            <span class="value">${cinema.total_halls}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Available:</span>
                            <span class="value" style="color: #28a745;">${cinema.hall_status_summary.available}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Occupied:</span>
                            <span class="value" style="color: #dc3545;">${cinema.hall_status_summary.occupied}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Cleaning:</span>
                            <span class="value" style="color: #ffc107;">${cinema.hall_status_summary.cleaning}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Maintenance:</span>
                            <span class="value" style="color: #6c757d;">${cinema.hall_status_summary.maintenance}</span>
                        </div>
                    </div>
                </div>

                <h3 style="margin: 20px 0;">Halls in ${cinema.name}</h3>
                <div class="cards-grid">
                    ${hallsHtml}
                </div>

                <h3 style="margin: 20px 0;">Today's Showtimes</h3>
                <div class="cards-grid">
                    ${showtimesHtml}
                </div>
            `;
        }

        // Fetch and display movies
        async function fetchMovies() {
            const search = document.getElementById('searchInput').value;
            const cinemaId = document.getElementById('cinemaSelect').value;
            const date = document.getElementById('dateInput').value;

            let url = `${API_BASE}/movies?`;
            const params = [];
            
            if (search) params.push(`search=${encodeURIComponent(search)}`);
            if (cinemaId) params.push(`cinema_id=${cinemaId}`);
            if (date) params.push(`date=${date}`);
            
            url += params.join('&');

            const data = await fetchData(url, 'Movies');
            if (!data) return;

            displayMovies(data.data);
        }

        // Display movies in cards
        function displayMovies(movies) {
            const container = document.getElementById('resultsContainer');
            
            const cardsHtml = movies.map(movie => {
                // Handle both old and new field naming conventions
                const movieId = movie.id || movie.movieID || 'N/A';
                const movieTitle = movie.title || movie.movieTitle || 'Untitled';
                const moviePoster = movie.moviePoster || movie.poster_url || '/Image/default-movie.jpg';
                const description = movie.description || '';
                const ratings = movie.ratings || 'Not Rated';
                const category = movie.category || 'General';
                const createdAt = movie.created_at || '';
                const updatedAt = movie.updated_at || '';
                const showtimesCount = movie.showtimes_count || (movie.showtimes ? movie.showtimes.length : 0);
                
                return `
                <div class="card">
                    <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                        <img src="${moviePoster}" 
                             alt="${movieTitle}" 
                             style="width: 80px; height: 120px; object-fit: cover; border-radius: 6px; flex-shrink: 0; background: #f8f9fa;"
                             onerror="this.src='/Image/default-movie.jpg'">
                        <div style="flex: 1;">
                            <h3 style="margin: 0 0 10px 0; font-size: 1.1em;">${movieTitle}</h3>
                            <div style="font-size: 0.9em; color: #6c757d;">
                                <strong>Movie ID:</strong> ${movieId}
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-info">
                        <div class="card-info-item">
                            <span class="label">Genre:</span>
                            <span class="value">${movie.genre || 'Unknown'}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Language:</span>
                            <span class="value">${movie.language || 'Unknown'}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Duration:</span>
                            <span class="value">${movie.duration || 0} mins</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Ratings:</span>
                            <span class="value">${ratings}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Category:</span>
                            <span class="value">${category}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Status:</span>
                            <span class="value">
                                <span class="status-badge status-${(movie.status || 'unknown').toLowerCase().replace(' ', '-')}">${movie.status || 'Unknown'}</span>
                            </span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Showtimes:</span>
                            <span class="value">${showtimesCount}</span>
                        </div>
                        
                        ${description ? `
                        <div class="card-info-item" style="border-bottom: none; padding-top: 10px;">
                            <span class="label">Description:</span>
                        </div>
                        <div style="margin-top: 5px; font-size: 0.9em; color: #495057; line-height: 1.4; background: #f8f9fa; padding: 10px; border-radius: 4px; border: 1px solid #dee2e6;">
                            ${description.length > 200 ? description.substring(0, 200) + '...' : description}
                        </div>
                        ` : '<div class="card-info-item"><span class="label">Description:</span><span class="value">No description available</span></div>'}
                        
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #dee2e6; font-size: 0.85em; color: #6c757d;">
                            ${createdAt ? `<div><strong>Created:</strong> ${new Date(createdAt).toLocaleString()}</div>` : ''}
                            ${updatedAt ? `<div><strong>Updated:</strong> ${new Date(updatedAt).toLocaleString()}</div>` : ''}
                        </div>
                    </div>
                    
                    ${movie.showtimes && movie.showtimes.length > 0 ? `
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #dee2e6;">
                        <strong style="font-size: 0.9em; color: #495057;">Sample Showtimes:</strong>
                        <div style="margin-top: 8px; display: flex; flex-wrap: wrap; gap: 8px;">
                            ${movie.showtimes.slice(0, 3).map(showtime => `
                                <div style="font-size: 0.8em; background: #f8f9fa; padding: 6px 10px; border-radius: 4px; border: 1px solid #dee2e6;">
                                    <div>${showtime.date || 'No date'} at ${showtime.start_time || 'No time'}</div>
                                    <div style="margin-top: 2px;">
                                        <span class="status-badge status-${(showtime.status || 'unknown').toLowerCase()}" style="font-size: 0.7em;">${showtime.status || 'Unknown'}</span>
                                        ${showtime.cinema ? `<span style="margin-left: 5px; color: #6c757d;">${showtime.cinema.name}</span>` : ''}
                                    </div>
                                </div>
                            `).join('')}
                            ${movie.showtimes.length > 3 ? `
                                <div style="font-size: 0.8em; color: #6c757d; padding: 6px 10px; display: flex; align-items: center;">
                                    +${movie.showtimes.length - 3} more showtimes
                                </div>
                            ` : ''}
                        </div>
                    </div>
                    ` : '<div style="margin-top: 10px; font-size: 0.9em; color: #6c757d; font-style: italic;">No showtimes available</div>'}
                </div>
            `;
            }).join('');

            container.innerHTML = `<div class="cards-grid">${cardsHtml}</div>`;
        }

        // Fetch and display showtimes
        async function fetchShowtimes() {
            const cinemaId = document.getElementById('cinemaSelect').value;
            const date = document.getElementById('dateInput').value;

            let url = `${API_BASE}/showtimes?`;
            const params = [];
            
            if (cinemaId) params.push(`cinema_id=${cinemaId}`);
            if (date) params.push(`date=${date}`);
            
            url += params.join('&');

            const data = await fetchData(url, 'Showtimes');
            if (!data) return;

            displayShowtimes(data.data);
        }

        // Display showtimes in cards
        function displayShowtimes(showtimes) {
            const container = document.getElementById('resultsContainer');
            
            const cardsHtml = showtimes.map(showtime => `
                <div class="card">
                    <h3>${showtime.movie.title}</h3>
                    <div class="card-info">
                        <div class="card-info-item">
                            <span class="label">Date:</span>
                            <span class="value">${showtime.date}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Time:</span>
                            <span class="value">${showtime.start_time} - ${showtime.end_time}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Cinema:</span>
                            <span class="value">${showtime.cinema.name}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Hall:</span>
                            <span class="value">${showtime.hall.name}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Status:</span>
                            <span class="value">
                                <span class="status-badge status-${showtime.status}">${showtime.status}</span>
                            </span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Showtime ID:</span>
                            <span class="value">${showtime.id}</span>
                        </div>
                    </div>
                </div>
            `).join('');

            container.innerHTML = `<div class="cards-grid">${cardsHtml}</div>`;
        }

        // Fetch and display seat layout
        async function fetchSeatLayout() {
            const showtimeId = document.getElementById('showtimeInput').value;
            
            if (!showtimeId) {
                showStatus('Please enter a Showtime ID', 'error');
                return;
            }

            const url = `${API_BASE}/seat-layouts/${showtimeId}`;
            const data = await fetchData(url, 'Seat Layout');
            if (!data) return;

            displaySeatLayout(data.data);
        }

        // Display seat layout
        function displaySeatLayout(seatData) {
            const container = document.getElementById('resultsContainer');
            
            const seatInfo = seatData.seat_layout;
            
            container.innerHTML = `
                <div class="card" style="max-width: none;">
                    <h3>Seat Layout - ${seatData.movie.title}</h3>
                    <div class="card-info">
                        <div class="card-info-item">
                            <span class="label">Showtime:</span>
                            <span class="value">${seatData.showtime.date} ${seatData.showtime.start_time} - ${seatData.showtime.end_time}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Cinema:</span>
                            <span class="value">${seatData.cinema.name}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Hall:</span>
                            <span class="value">${seatData.hall.name}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Total Seats:</span>
                            <span class="value">${seatInfo.totalSeats}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Available:</span>
                            <span class="value" style="color: #28a745;">${seatInfo.availableSeats}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Reserved:</span>
                            <span class="value" style="color: #dc3545;">${seatInfo.reservedSeats}</span>
                        </div>
                        <div class="card-info-item">
                            <span class="label">Locked:</span>
                            <span class="value" style="color: #ffc107;">${seatInfo.lockedSeats}</span>
                        </div>
                    </div>
                </div>
                <div class="json-container">
                    <pre>${JSON.stringify(seatData, null, 2)}</pre>
                </div>
            `;
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-load cinemas on page load
            fetchCinemas();
        });
    </script>
</body>
</html>