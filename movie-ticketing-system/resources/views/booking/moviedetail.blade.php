@extends('layout')

@section($movieInfo['title'] ?? 'Movie Details')

 @vite(['resources/css/StyleSheet1.css'])

@section('content')

<div class="movie-details-container">
    <!-- Movie Banner Section -->
    <div class="movie-banner" style="background-image: url('{{ $movieInfo['poster_url'] }}');">
        <div class="banner-overlay">
            <div class="banner-content">
                <div class="movie-details">
                    <div class="poster-section">
                        <img src="{{ $movieInfo['poster_url'] }}" alt="{{ $movieInfo['title'] }}" class="movie-poster">
                    </div>
                    <div class="text-section">
                        <h1 class="banner-title">{{ $movieInfo['title'] }}</h1>
                        <div class="movie-meta">
                            <span class="banner-category">{{ $movieInfo['genre'] }}</span>
                            <span class="separator">|</span>
                            <span class="banner-category">{{ $movieInfo['language'] }}</span>
                            <span class="separator">|</span>
                            <span class="banner-category">{{ $movieInfo['duration'] }} mins</span>
                        </div>
                        <div class="movie-rating">
                            <span class="banner-category">{{ $movieInfo['ratings'] }}</span>
                        </div>
                        @if($movieInfo['description'])
                        <div class="movie-description">
                            <p class="banner-category">{{ $movieInfo['description'] }}</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($showDates->isNotEmpty())
        <!-- Show Dates Section -->
        <div class="date-container">
            <h3 class="section-title">Select Show Date</h3>
            <div class="date-row">
                @foreach($showDates as $index => $date)
                    <a href="{{ route('booking.moviedetail', ['id' => $id, 'date' => $date['date']]) }}" 
                       class="date-item {{ ($selectedDate === $date['date']) ? 'selected' : '' }}">
                        <div class="date-day">{{ $date['day_number'] }}</div>
                        <div class="date-month">{{ $date['month_name'] }}</div>
                    </a>
                @endforeach
            </div>
        </div>

        @if($selectedDate)
            <!-- Cinema and Showtime Selection Section -->
            <div class="selection-container">
                <div class="selection-content">
                    <!-- Cinema Selection (Left Side) -->
                    <div class="cinema-section">
                        <h3 class="section-title">Select Cinema</h3>
                        @if($cinemas->isNotEmpty())
                            @foreach($cinemas as $cinema)
                                <a href="{{ route('booking.moviedetail', [
                                    'id' => $id, 
                                    'date' => $selectedDate, 
                                    'cinema_id' => $cinema['id']
                                ]) }}" 
                                   class="cinema-item {{ $selectedCinemaId == $cinema['id'] ? 'selected' : '' }}">
                                    <div class="cinema-name">{{ $cinema['name'] }}</div>
                                
                                </a>
                            @endforeach
                        @else
                            <p class="no-data">No cinemas available for selected date.</p>
                        @endif
                    </div>

                    <!-- Showtime Selection (Right Side) -->
                    <div class="showtime-section">
                        <h3 class="section-title">Select Showtime</h3>
                        <div class="showtime-grid">
                            @if($selectedCinemaId && $showtimes->isNotEmpty())
                                @foreach($showtimes as $showtime)
                                    <a href="{{ route('booking.seat-selection', ['showtimeId' => $showtime['id']]) }}" 
                                       class="showtime-item">
                                        <div class="showtime-time">{{ $showtime['time'] }}</div>
                                        
                                        <div class="showtime-price">{{ $showtime['hall_name'] }}</div>
                                    </a>
                                @endforeach
                            @elseif($selectedCinemaId && $showtimes->isEmpty())
                                <p class="no-data">No showtimes available for selected cinema.</p>
                            @else
                                <p class="no-data">Please select a cinema to view showtimes.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @else
        <div class="no-showtimes">
            <h3>No Future Showtimes Available</h3>
            <p>This movie currently has no upcoming showtimes. Please check back later or contact the cinema for more information.</p>
            <a href="{{ route('booking.index') }}" class="btn btn-primary">Browse Other Movies</a>
        </div>
    @endif
</div>
@endsection