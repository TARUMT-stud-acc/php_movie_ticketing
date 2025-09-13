@extends('admin.adminMaster')

@section('title', 'Dashboard')

@section('content')
<style>
/* Modern Professional Dashboard - Red/Black Theme */
:root {
    --primary-red: #dc2626;
    --accent-red: #ef4444;
    --light-red: #fca5a5;
    --dark-red: #991b1b;
    --primary-black: #0a0a0a;
    --secondary-black: #1a1a1a;
    --tertiary-black: #262626;
    --quaternary-black: #404040;
    --text-primary: #ffffff;
    --text-secondary: #d1d5db;
    --text-muted: #9ca3af;
    --border-color: #374151;
    --hover-bg: #1f2937;
    --glass-bg: rgba(26, 26, 26, 0.7);
    --shadow-primary: 0 10px 15px -3px rgba(0, 0, 0, 0.8);
    --shadow-secondary: 0 4px 6px -1px rgba(0, 0, 0, 0.5);
}

.dashboard-container {
    padding: 24px;
    background: linear-gradient(135deg, var(--primary-black) 0%, var(--secondary-black) 100%);
    min-height: 100vh;
    color: var(--text-primary);
    position: relative;
    overflow-x: hidden;
}

.dashboard-container::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 20% 20%, rgba(220, 38, 38, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(220, 38, 38, 0.05) 0%, transparent 50%);
    pointer-events: none;
    z-index: -1;
}

/* Keep original page title */
.page-title-container {
    margin-bottom: 30px;
}

.page-title {
    font-size: 32px;
    font-weight: 700;
    color: white;
    margin: 0;
}

/* Modern Grid Layout */
.dashboard-grid {
    display: grid;
    grid-template-areas: 
        "chart running"
        "hall hall";
    grid-template-columns: 2fr 1fr;
    grid-template-rows: 520px auto;
    gap: 24px;
}

/* Professional Card Base */
.card {
    background: var(--glass-bg);
    backdrop-filter: blur(10px);
    border: 1px solid var(--border-color);
    border-radius: 20px;
    box-shadow: var(--shadow-primary);
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--accent-red), transparent);
    opacity: 0.3;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.8);
}

/* Chart Section */
.chart-section {
    grid-area: chart;
    padding: 32px;
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border-color);
}

.section-title {
    font-size: 24px;
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0;
}

.section-title .icon {
    width: 28px;
    height: 28px;
    background: linear-gradient(135deg, var(--primary-red), var(--accent-red));
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

/* Modern Select Dropdown */
.select-container {
    position: relative;
    min-width: 220px;
}

.modern-select {
    width: 100%;
    padding: 12px 16px;
    background: var(--tertiary-black);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    color: var(--text-primary);
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    appearance: none;
    transition: all 0.3s ease;
    outline: none;
}

.modern-select:hover {
    background: var(--hover-bg);
    border-color: var(--primary-red);
}

.modern-select:focus {
    border-color: var(--accent-red);
    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
}

.select-arrow {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
    color: var(--text-muted);
    transition: all 0.3s ease;
}

.modern-select:focus + .select-arrow {
    color: var(--accent-red);
    transform: translateY(-50%) rotate(180deg);
}

/* Professional Chart Container */
.chart-container {
    height: 360px;
    position: relative;
    padding: 20px;
    background: rgba(0, 0, 0, 0.2);
    border-radius: 16px;
    border: 1px solid rgba(55, 65, 81, 0.3);
}

/* Running Shows Section */
.running-section {
    grid-area: running;
    padding: 32px;
    display: flex;
    flex-direction: column;
}

.running-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border-color);
}

.genre-filter {
    min-width: 140px;
}

.shows-list {
    flex: 1;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: var(--primary-red) var(--tertiary-black);
}

.shows-list::-webkit-scrollbar {
    width: 6px;
}

.shows-list::-webkit-scrollbar-track {
    background: var(--tertiary-black);
    border-radius: 3px;
}

.shows-list::-webkit-scrollbar-thumb {
    background: var(--primary-red);
    border-radius: 3px;
}

/* Modern Show Items */
.show-item {
    display: flex;
    align-items: center;
    padding: 20px;
    margin-bottom: 16px;
    border: 1px solid var(--border-color);
    border-radius: 16px;
    transition: all 0.4s ease;
    position: relative;
    overflow: hidden;
}

.show-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    transition: left 0.6s ease;
}

.show-item:hover::before {
    left: 100%;
}

.show-poster {
    width: 60px;
    height: 80px;
    border-radius: 12px;
    overflow: hidden;
    margin-right: 20px;
    flex-shrink: 0;
    position: relative;
    box-shadow: var(--shadow-secondary);
}

.show-poster img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.show-item:hover .show-poster img {
    transform: scale(1.05);
}

.show-details {
    flex: 1;
}

.show-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--text-primary);
    margin: 0 0 12px 0;
    line-height: 1.3;
}

.show-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.meta-tag {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border: 1px solid transparent;
    transition: all 0.3s ease;
}

.meta-tag.hall {
    background: rgba(59, 130, 246, 0.2);
    color: #60a5fa;
    border-color: rgba(59, 130, 246, 0.3);
}

.meta-tag.language {
    background: rgba(16, 185, 129, 0.2);
    color: #34d399;
    border-color: rgba(16, 185, 129, 0.3);
}

.meta-tag.genre {
    background: rgba(139, 92, 246, 0.2);
    color: #a78bfa;
    border-color: rgba(139, 92, 246, 0.3);
}

.show-time {
    font-size: 14px;
    font-weight: 700;
    color: var(--accent-red);
    text-align: right;
    white-space: nowrap;
    background: rgba(220, 38, 38, 0.1);
    padding: 8px 12px;
    border-radius: 8px;
    border: 1px solid rgba(220, 38, 38, 0.2);
}

.no-shows {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-muted);
}

.no-shows-icon {
    font-size: 64px;
    opacity: 0.3;
    margin-bottom: 16px;
    color: var(--primary-red);
}

/* Hall Status Section */
.hall-section {
    grid-area: hall;
    padding: 32px;
}

.hall-header {
    margin-bottom: 32px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border-color);
}

.hall-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 20px;
}

/* Modern Hall Cards */
.hall-card {
    background: linear-gradient(135deg, var(--tertiary-black), rgba(64, 64, 64, 0.3));
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 24px;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.hall-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: var(--quaternary-black);
    transition: all 0.4s ease;
}

.hall-card.available::before {
    background: linear-gradient(90deg, #10b981, #059669);
}
        
.hall-card.occupied::before {
    background: linear-gradient(90deg, #ef4444, #dc2626);
}

.hall-card.cleaning::before {
    background: linear-gradient(90deg, #3b82f6, #1d4ed8);
}
        
.hall-card.maintenance::before {
    background: linear-gradient(90deg, #8b5cf6, #7c3aed);
}

.hall-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.8);
}


.hall-card:hover::before {
    width: 6px;
}

.hall-name {
    font-size: 20px;
    font-weight: 700;
    margin: 0 0 12px 0;
    color: var(--text-primary);
}

.hall-status {
    font-size: 14px;
    font-weight: 500;
    color: var(--text-secondary);
    margin-bottom: 8px;
    line-height: 1.4;
}

.hall-time {
    font-size: 12px;
    color: var(--text-muted);
    font-weight: 500;
}

.status-indicator {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.1); opacity: 0.8; }
}

.hall-card.available .status-indicator {
    background: radial-gradient(circle, #10b981, #059669);
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.4);
}

.hall-card.occupied .status-indicator {
    background: radial-gradient(circle, #ef4444, #dc2626);
    box-shadow: 0 0 10px rgba(239, 68, 68, 0.4);
}

.hall-card.cleaning .status-indicator {
    background-color: var(--primary-blue);
    box-shadow: 0 0 10px blue;
}

.hall-card.maintenance .status-indicator {
    background-color: var(--primary-purple);
    box-shadow: 0 0 10px purple;
}

/* Loading States */
.loading {
    opacity: 0.6;
    pointer-events: none;
    position: relative;
}

.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 24px;
    height: 24px;
    margin: -12px 0 0 -12px;
    border: 3px solid transparent;
    border-top: 3px solid var(--accent-red);
    border-radius: 50%;
    animation: spin 1s linear infinite;
    z-index: 10;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Error Messages */
.error-message {
    background: linear-gradient(135deg, var(--primary-red), var(--dark-red));
    color: var(--text-primary);
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: var(--shadow-secondary);
    border: 1px solid var(--accent-red);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .dashboard-grid {
        grid-template-areas: 
            "chart"
            "running"
            "hall";
        grid-template-columns: 1fr;
        grid-template-rows: auto auto auto;
    }
}

@media (max-width: 768px) {
    .dashboard-container {
        padding: 16px;
    }
    
    .card {
        padding: 20px;
    }
    
    .chart-section,
    .running-section,
    .hall-section {
        padding: 20px;
    }
    
    .chart-container {
        height: 280px;
    }
    
    .hall-grid {
        grid-template-columns: 1fr;
    }
    
    .section-title {
        font-size: 20px;
    }
}

/* Professional fade-in animation */
.dashboard-container > * {
    animation: fadeInUp 0.6s ease-out forwards;
}

.dashboard-container > *:nth-child(2) { animation-delay: 0.1s; }
.dashboard-container > *:nth-child(3) { animation-delay: 0.2s; }

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<div class="dashboard-container">
    @if(isset($error))
    <div class="error-message">
        <i class="fas fa-exclamation-triangle"></i> 
        <span>{{ $error }}</span>
    </div>
    @endif

    <!-- Dashboard title -->
    <div class="page-title-container">
        <h1 class="page-title">Dashboard</h1>
    </div>

    <!-- Modern Dashboard Grid -->
    <div class="dashboard-grid">
        
        <!-- Chart Section -->
        <div class="card chart-section">
            <div class="chart-header">
                <h3 class="section-title">
                    <div class="icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    Total Shows Today
                </h3>
                <div class="select-container">
                    <select id="locationSelect" class="modern-select" onchange="updateCinema()">
                        @if(isset($cinemas))
                            @foreach($cinemas as $cinema)
                                <option value="{{ $cinema->cinemaID }}" 
                                    {{ $cinema->cinemaID == $selectedCinemaId ? 'selected' : '' }}>
                                    {{ $cinema->cinemaName }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <div class="select-arrow">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="totalShowsChart"></canvas>
            </div>
        </div>

        <!-- Running Shows Section -->
        <div class="card running-section">
            <div class="running-header">
                <h3 class="section-title">
                    <div class="icon">
                        <i class="fas fa-play"></i>
                    </div>
                    Now Playing
                </h3>
                <div class="select-container genre-filter">
                    <select id="genreFilter" class="modern-select" onchange="filterRunningShowsByGenre()">
                        <option value="all">All Genres</option>
                        @if(isset($genres))
                            @foreach($genres as $genre)
                                <option value="{{ $genre }}">{{ $genre }}</option>
                            @endforeach
                        @endif
                    </select>
                    <div class="select-arrow">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
            <div class="shows-list" id="runningShowsList">
                @if($dashboard && !empty($dashboard->getRunningShows()))
                    @foreach($dashboard->getRunningShows() as $show)
                        <div class="show-item" data-genre="{{ $show['genre'] }}">
                            <div class="show-poster">
                                <img src="{{ $show['moviePoster'] ? asset($show['moviePoster']) : asset('/Image/default-poster.jpg') }}" 
                                     alt="{{ $show['movieTitle'] }}" 
                                     onerror="this.src='{{ asset('/Image/default-poster.jpg') }}'" />
                            </div>
                            <div class="show-details">
                                <h4 class="show-title">{{ $show['movieTitle'] }}</h4>
                                <div class="show-meta">
                                    <span class="meta-tag hall">{{ $show['hallName'] }}</span>
                                    <span class="meta-tag language">{{ $show['language'] }}</span>
                                    <span class="meta-tag genre">{{ $show['genre'] }}</span>
                                </div>
                            </div>
                            <div class="show-time">{{ $show['startTime'] }} - {{ $show['endTime'] }}</div>
                        </div>
                    @endforeach
                @else
                    <div class="no-shows">
                        <div class="no-shows-icon">
                            <i class="fas fa-film"></i>
                        </div>
                        <p>No movies currently playing</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Hall Status Section -->
        <div class="card hall-section">
            <div class="hall-header">
                <h3 class="section-title">
                    <div class="icon">
                        <i class="fas fa-building"></i>
                    </div>
                    Hall Status Overview
                </h3>
            </div>
            <div class="hall-grid" id="hallStatusGrid">
                @if($dashboard && !empty($dashboard->getHallStatus()))
                    @foreach($dashboard->getHallStatus() as $hall)
                        <div class="hall-card {{ $hall['status'] }}" onclick="window.location.href='/admin/halls'">
                            <h4 class="hall-name">{{ $hall['hallName'] }}</h4>
                            <div class="hall-status">
                                @if($hall['status'] === 'occupied' && isset($hall['current_movie']))
                                    {{ $hall['current_movie']['movieTitle'] }}
                                @elseif($hall['status'] === 'cleaning')
                                    Cleaning in progress
                                @elseif($hall['status'] === 'maintenance')
                                    Under maintenance
                                @elseif(isset($hall['next_showtime']))
                                    Next: {{ $hall['next_showtime']['movieTitle'] }}
                                @else
                                    Available for booking
                                @endif
                            </div>
                            @if($hall['status'] === 'occupied' && isset($hall['current_movie']))
                                <div class="hall-time">{{ $hall['current_movie']['startTime'] }} - {{ $hall['current_movie']['endTime'] }}</div>
                            @elseif(isset($hall['next_showtime']))
                                <div class="hall-time">Starting at {{ $hall['next_showtime']['startTime'] }}</div>
                            @endif
                            <div class="status-indicator"></div>
                        </div>
                    @endforeach
                @else
                    <div style="text-align: center; padding: 40px; color: var(--text-muted); grid-column: 1/-1;">
                        <div class="no-shows-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <p>No hall data available</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let totalShowsChart = null;
let currentGenres = [];

// Initialize on load
document.addEventListener('DOMContentLoaded', function() {
    initializeChart();
    
    @if(isset($genres))
        currentGenres = @json($genres);
    @endif
});

function initializeChart() {
    const ctx = document.getElementById('totalShowsChart').getContext('2d');
    const initialData = @if($dashboard) @json($dashboard->getTotalShows()) @else {labels: [], data: [], totalCount: 0} @endif;
    
    // Register the Poppins font if not already available
    Chart.register({
        id: 'poppins-font',
        beforeDraw: function(chart) {
            if (chart.options.plugins.tooltip) {
                chart.options.plugins.tooltip.titleFont = {
                    family: "'Poppins', sans-serif",
                    size: 13,
                    weight: '600'
                };
                chart.options.plugins.tooltip.bodyFont = {
                    family: "'Poppins', sans-serif",
                    size: 12,
                    weight: '400'
                };
            }
        }
    });
    
    // Solid red color with 0.8 opacity
    const baseColor = '#dc2626'; // Primary red from your theme
    const hoverColor = '#dc2626'; // Same color but full opacity on hover
    
    const chartData = {
        labels: initialData.labels || [],
        datasets: [{
            label: 'Shows',
            data: initialData.data || [],
            backgroundColor: baseColor + 'CC', // CC = 80% opacity in hex
            borderColor: 'transparent', // Remove borders
            borderWidth: 0, // No border
            borderRadius: 8,
            borderSkipped: false,
            hoverBackgroundColor: baseColor, // Full opacity on hover
            hoverBorderColor: 'transparent',
            hoverBorderWidth: 0
        }]
    };

    const config = {
        type: 'bar',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false,
                    labels: {
                        font: {
                            family: "'Poppins', sans-serif",
                            size: 12,
                            weight: '500'
                        },
                        color: 'rgba(255, 255, 255, 0.7)'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(10, 10, 10, 0.95)',
                    titleColor: '#ffffff',
                    bodyColor: 'rgba(255, 255, 255, 0.7)',
                    borderColor: '#dc2626',
                    borderWidth: 1,
                    cornerRadius: 12,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        title: function(context) {
                            return context[0].label;
                        },
                        label: function(context) {
                            return `Shows Today: ${context.parsed.y}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)',
                        stepSize: 1,
                        font: {
                            family: "'Poppins', sans-serif",
                            size: 12,
                            weight: '500'
                        },
                        callback: function(value) {
                            return Number.isInteger(value) ? value : '';
                        }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)',
                        drawBorder: false,
                        lineWidth: 1
                    }
                },
                x: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)',
                        maxRotation: 45,
                        minRotation: 0,
                        font: {
                            family: "'Poppins', sans-serif",
                            size: 12,
                            weight: '500'
                        }
                    },
                    grid: {
                        display: false,
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            animation: {
                duration: 1200,
                easing: 'easeOutQuart'
            },
            hover: {
                animationDuration: 300
            }
        }
    };

    if (totalShowsChart) {
        totalShowsChart.destroy();
    }
    
    totalShowsChart = new Chart(ctx, config);
}

function updateChart(data) {
    if (totalShowsChart && data) {
        totalShowsChart.data.labels = data.labels || [];
        totalShowsChart.data.datasets[0].data = data.data || [];
        totalShowsChart.update('active');
    }
}

function updateCinema() {
    const cinemaId = document.getElementById('locationSelect').value;
    
    if (!cinemaId) return;
    
    const container = document.querySelector('.dashboard-container');
    container.classList.add('loading');
    
    fetch(`/admin/dashboard/data?cinema=${cinemaId}`)
        .then(response => response.json())
        .then(response => {
            if (response.success) {
                const data = response.data;
                updateChart(data.totalShows);
                updateRunningShows(data.runningShows || []);
                updateHallStatus(data.hallStatus || []);
                updateGenreFilter(response.genres || []);
            } else {
                console.error('Server error:', response.message);
                showError('Failed to load cinema data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Network error occurred');
        })
        .finally(() => {
            container.classList.remove('loading');
        });
}

function updateGenreFilter(genres) {
    const genreFilter = document.getElementById('genreFilter');
    const currentValue = genreFilter.value;
    
    genreFilter.innerHTML = '<option value="all">All Genres</option>';
    
    genres.forEach(genre => {
        const option = document.createElement('option');
        option.value = genre;
        option.textContent = genre;
        if (genre === currentValue) {
            option.selected = true;
        }
        genreFilter.appendChild(option);
    });
    
    currentGenres = genres;
}

function filterRunningShowsByGenre() {
    const cinemaId = document.getElementById('locationSelect').value;
    const genre = document.getElementById('genreFilter').value;
    
    if (!cinemaId) return;
    
    const showsList = document.getElementById('runningShowsList');
    showsList.style.opacity = '0.6';
    
    fetch(`/admin/dashboard/filter-shows?cinema=${cinemaId}&genre=${genre}`)
        .then(response => response.json())
        .then(response => {
            if (response.success) {
                updateRunningShows(response.data || []);
            } else {
                console.error('Filter error:', response.message);
                showError('Failed to filter shows');
            }
        })
        .catch(error => {
            console.error('Filter error:', error);
            showError('Network error occurred while filtering');
        })
        .finally(() => {
            showsList.style.opacity = '1';
        });
}

function updateRunningShows(shows) {
    const showsList = document.getElementById('runningShowsList');
    showsList.innerHTML = '';

    if (!shows || shows.length === 0) {
        showsList.innerHTML = `
            <div class="no-shows">
                <div class="no-shows-icon">
                    <i class="fas fa-film"></i>
                </div>
                <p>No movies currently playing</p>
            </div>
        `;
        return;
    }

    shows.forEach(show => {
        const showItem = document.createElement('div');
        showItem.className = 'show-item';
        showItem.setAttribute('data-genre', show.genre);
        showItem.innerHTML = `
            <div class="show-poster">
                <img src="${show.moviePoster || '/Image/default-poster.jpg'}" 
                     alt="${show.movieTitle}" 
                     onerror="this.src='/Image/default-poster.jpg'" />
            </div>
            <div class="show-details">
                <h4 class="show-title">${show.movieTitle}</h4>
                <div class="show-meta">
                    <span class="meta-tag hall">${show.hallName}</span>
                    <span class="meta-tag language">${show.language}</span>
                    <span class="meta-tag genre">${show.genre}</span>
                </div>
            </div>
            <div class="show-time">${show.startTime} - ${show.endTime}</div>
        `;
        showsList.appendChild(showItem);
    });
}

function updateHallStatus(halls) {
    const hallGrid = document.getElementById('hallStatusGrid');
    hallGrid.innerHTML = '';

    if (!halls || halls.length === 0) {
        hallGrid.innerHTML = `
            <div style="text-align: center; padding: 40px; color: var(--text-muted); grid-column: 1/-1;">
                <div class="no-shows-icon">
                    <i class="fas fa-building"></i>
                </div>
                <p>No hall data available</p>
            </div>
        `;
        return;
    }

    halls.forEach(hall => {
        const status = hall.status || 'available';
        
        const hallCard = document.createElement('div');
        hallCard.className = `hall-card ${status}`;
        hallCard.onclick = function() { window.location.href = '/admin/halls'; };
        
        let statusInfo = 'Available for booking';
        let timeInfo = '';
        
        if (status === 'occupied' && hall.current_movie) {
            statusInfo = hall.current_movie.movieTitle;
            timeInfo = `${hall.current_movie.startTime} - ${hall.current_movie.endTime}`;
        } else if (status === 'cleaning') {
            statusInfo = 'Cleaning in progress';
        } else if (status === 'maintenance') {
            statusInfo = 'Under maintenance';
        } else if (hall.next_showtime) {
            statusInfo = `Next: ${hall.next_showtime.movieTitle}`;
            timeInfo = `Starting at ${hall.next_showtime.startTime}`;
        }
        
        hallCard.innerHTML = `
            <h4 class="hall-name">${hall.hallName}</h4>
            <div class="hall-status">${statusInfo}</div>
            ${timeInfo ? `<div class="hall-time">${timeInfo}</div>` : ''}
            <div class="status-indicator"></div>
        `;

        hallGrid.appendChild(hallCard);
    });
}

function showError(message) {
    console.error(message);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.style.position = 'fixed';
    errorDiv.style.top = '20px';
    errorDiv.style.right = '20px';
    errorDiv.style.zIndex = '9999';
    errorDiv.style.minWidth = '320px';
    errorDiv.innerHTML = `
        <i class="fas fa-exclamation-triangle"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(errorDiv);
    
    setTimeout(() => {
        if (errorDiv.parentNode) {
            errorDiv.parentNode.removeChild(errorDiv);
        }
    }, 5000);
}
</script>
@endsection