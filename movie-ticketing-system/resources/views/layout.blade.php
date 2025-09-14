<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>CinemaHub - Movie Ticketing System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- CSS -->
     @vite(['resources/css/UserMaster.css'])
     
     <!-- Page-specific styles -->
     @stack('styles')
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <div class="logo">
                <a href="{{ url('/movies') }}">
                    <h1>CinemaHub</h1>
                </a>
            </div>
            
            <nav class="main-nav">
                <ul class="nav-list">
                    <li><a href="{{ url('/') }}">HOME</a></li>
                    <li><a href="{{ route('booking.index') }}">MOVIES</a></li>
                    <li><a href="{{ url('/forum') }}">FORUM</a></li>
                    @if(session('user_name'))
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle">ACCOUNT <i class="fas fa-chevron-down"></i></a>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('profile.index') }}">My Profile</a></li>
                            <li><a href="{{ route('booking.history') }}">Booking History</a></li>
                            <li><a href="{{ route('forum.history') }}">Post History</a></li>
                            <li class="divider"></li>
                            <li><a href="{{ route('logout') }}" class="logout-link">Logout</a></li>
                        </ul>
                    </li>
                    @endif
                </ul>
            </nav>

            <!-- User Authentication Section -->
            <div class="auth-section" id="authSection">
                @if(session('user_name'))
                    <div class="user-info">
                        <span class="welcome-text">Welcome, </span>
                        <span class="username">{{ session('user_name') }}</span>
                        <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                            @csrf
                            <button type="submit" class="logout-btn">LOGOUT</button>
                        </form>
                    </div>
                @else
                    <div class="guest-links">
                        <a href="{{ route('login') }}" class="auth-link">Login</a>
                        <a href="{{ route('register') }}" class="auth-link register-btn">Register</a>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="main-content">
        @yield('content')
    </main>

    <!-- Footer -->
    @if(!request()->is('login') && !request()->is('register'))
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>CinemaHub</h3>
                <p>Your premier destination for movie tickets and entertainment. Experience the magic of cinema with the latest blockbusters, classic films, and exclusive screenings.</p>
            </div>
            
            <div class="footer-section">
                <h4>Contact Us</h4>
                <div class="contact-info">
                    <p><strong>📧</strong> <a href="mailto:support@cinemahub.com">support@cinemahub.com</a></p>
                    <p><strong>📞</strong> <a href="tel:+60111234567">+6011 123 4567</a></p>
                    <p><strong>📍</strong> 123, Jalan Cinema, Movie, 12345 Kuala Lumpur</p>
                </div>
                <div class="social-links">
                    <a href="https://www.facebook.com/TGVCinemas/" title="Facebook">
                        <img src="{{ asset('Image/facebook.svg') }}" alt="Facebook" />
                    </a>
                    <a href="https://www.instagram.com/tgvcinemas/#" title="Instagram">
                        <img src="{{ asset('Image/instagram.svg') }}" alt="Instagram" />
                    </a>
                    <a href="https://www.tiktok.com/@tgvcinemasmy" title="TikTok">
                        <img src="{{ asset('Image/tiktok.svg') }}" alt="TikTok" />
                    </a>
                </div>
            </div>
            
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="{{ url('/movies') }}">Now Showing</a></li>
                    <li><a href="{{ url('/coming-soon') }}">Coming Soon</a></li>
                    <li><a href="{{ url('/theaters') }}">Theaters</a></li>
                    <li><a href="{{ url('/forum') }}">Community Forum</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="footer-container">
                <p>&copy; 2025 CinemaHub Movie Ticketing System. All rights reserved.</p>
                <div class="footer-links">
                    <a href="{{ url('/privacy') }}">Privacy Policy</a>
                    <a href="{{ url('/terms') }}">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>
    @endif
    
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
        // Set up CSRF token for AJAX requests
        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        window.axios.defaults.headers.common['Accept'] = 'application/json';
        window.axios.defaults.headers.common['Content-Type'] = 'application/json';
    </script>
    <!-- Page-specific scripts -->
    @stack('scripts')
</body>
</html>
