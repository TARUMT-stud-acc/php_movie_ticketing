@extends('layout')

@section('title', 'Movie Collection')

 @vite(['resources/css/StyleSheet1.css'])

@section('content')
    <div class="title-head">
        <h1 class="page-title">Movie Collection</h1>
    </div>

    <!-- Main Content Container -->
    <div class="main-container">
        
        <!-- Left Sidebar Filter -->
        <div class="filter-sidebar">
            <h3 class="filter-title">Filter Movies</h3>
            
            <form method="GET" action="{{ route('booking.index') }}" id="filterForm">
                <div class="filter-group">
                    <label class="filter-label">Genre</label>
                    <select name="genre" class="filter-dropdown" onchange="document.getElementById('filterForm').submit();">
                        <option value="">All Genres</option>
                        @foreach($genres as $genreOption)
                            <option value="{{ $genreOption }}" {{ $genre == $genreOption ? 'selected' : '' }}>
                                {{ $genreOption }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Rating</label>
                    <select name="rating" class="filter-dropdown" onchange="document.getElementById('filterForm').submit();">
                        <option value="">All Ratings</option>
                        @foreach($ratings as $ratingOption)
                            <option value="{{ $ratingOption }}" {{ $rating == $ratingOption ? 'selected' : '' }}>
                                {{ $ratingOption }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <a href="{{ route('booking.index') }}" class="action-btn reset-btn">Reset All</a>
            </form>
        </div>

        <!-- Movie Grid -->
        <div class="movie-grid">
            @if($movies->count() > 0)
                @foreach($movies as $movie)
                    <a href="{{ route('booking.moviedetail', ['id' => $movie['movieID']]) }}" class="movie-card-link">
                        <div class="movie-card">
                            <img src="{{ $movie['moviePoster'] }}" alt="{{ $movie['movieTitle'] }}" class="movie-poster" />
                            <div class="movie-info">
                                <h4 class="movie-title">{{ $movie['movieTitle'] }}</h4>
                                <p>{{ $movie['genre'] }} | {{ $movie['duration'] }} min</p>
                                <p>Rating: {{ $movie['ratings'] }}</p>
                                <p>Status: <span class="movie-status status-{{ strtolower($movie['status']) }}">{{ $movie['status'] }}</span></p>
                            </div>
                        </div>
                    </a>
                @endforeach
            @else
                <div class="no-movies-message">
                    <h3>No movies found</h3>
                    <p>No movies match your current filter criteria. Try adjusting your filters or check back later.</p>
                    <a href="{{ route('booking.index') }}" class="action-btn">View All Movies</a>
                </div>
            @endif
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-error">
            {{ session('error') }}
        </div>
    @endif
@endsection

@section('scripts')
    <script>
        // Optional: Add loading indicator when filters change
        document.addEventListener('DOMContentLoaded', function() {
            const filterDropdowns = document.querySelectorAll('.filter-dropdown');
            
            filterDropdowns.forEach(dropdown => {
                dropdown.addEventListener('change', function() {
                    // Add loading class to show user something is happening
                    document.querySelector('.movie-grid').classList.add('loading');
                });
            });
        });
    </script>
@endsection