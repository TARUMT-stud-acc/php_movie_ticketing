<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - CinemaHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    @vite(['resources/css/admin.css'])
    @yield('styles')
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="logo">
            <h2>CinemaHub</h2>
        </div>

        <div class="nav-container">
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ Request::is('admin/dashboard') ? 'active' : '' }}">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.movies.index') }}" class="nav-link {{ Request::is('admin/movies*') ? 'active' : '' }}">
                        <i class="fas fa-film"></i>
                        <span>Movie Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.halls.index') }}" class="nav-link {{ Request::is('admin/halls*') ? 'active' : '' }}">
                        <i class="fas fa-landmark"></i>
                        <span>Hall Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.seats.index') }}" class="nav-link {{ Request::is('admin/seats*') ? 'active' : '' }}">
                        <i class="fas fa-couch"></i>
                        <span>Seat Management</span>
                    </a>
                </li>
            </ul>

            <div class="admin-logout" style="margin-top: auto; padding-top: 0;">
                <div class="admin-info">
                    <div class="admin-avatar">AD</div>
                    <div class="admin-details">
                        <div class="admin-name">Administrator</div>
                        <div class="admin-role">Admin</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" style="margin-top: 0;">
                    @csrf
                    <button type="submit" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Log Out</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="main-content">
        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @vite(['resources/js/dashboard.js'])
    @yield('scripts')
</body>
</html>