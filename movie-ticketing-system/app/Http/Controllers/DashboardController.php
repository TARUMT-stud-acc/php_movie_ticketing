<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Builder\DashboardDirector;
use App\Services\Builder\CinemaDashboardBuilder;
use App\Models\Cinema;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    protected $dashboardDirector;
    protected $dashboardBuilder;

    public function __construct(
        DashboardDirector $dashboardDirector,
        CinemaDashboardBuilder $dashboardBuilder
    ) {
        $this->dashboardDirector = $dashboardDirector;
        $this->dashboardBuilder = $dashboardBuilder;
    }

    /**
     * Display the dashboard page
     */
    public function index(Request $request)
    {
        try {
            // Get selected cinema ID or default to Setapak Central Cinema
            $selectedCinemaId = $request->get('cinema');
            
            if (!$selectedCinemaId) {
                $defaultCinema = Cinema::where('cinemaName', 'Setapak Central Cinema')->first();
                if (!$defaultCinema) {
                    $defaultCinema = Cinema::orderByRaw("FIELD(cinemaName, 'Setapak Central Cinema', 'Sunway Pyramid Cinema', 'Mid Valley Cinema', 'Pavilion KL Cinema')")
                        ->first();
                }
                $selectedCinemaId = $defaultCinema ? $defaultCinema->cinemaID : 1;
            }

            // Use Director and Builder to construct dashboard
            $dashboard = $this->dashboardDirector->buildCinemaDashboard(
                $this->dashboardBuilder,
                $selectedCinemaId
            );

            // Get all cinemas for dropdown
            $allCinemas = Cinema::orderByRaw("FIELD(cinemaName, 'Setapak Central Cinema', 'Sunway Pyramid Cinema', 'Mid Valley Cinema', 'Pavilion KL Cinema')")
                ->select('cinemaID', 'cinemaName')
                ->get();

            // Get unique genres for filter
            $genres = \DB::table('movies')
                ->join('showtimes', 'movies.movieID', '=', 'showtimes.movieID')
                ->join('halls', 'showtimes.hallID', '=', 'halls.hallID')
                ->where('halls.cinemaID', $selectedCinemaId)
                ->where('showtimes.date', now()->toDateString())
                ->whereTime('showtimes.startTime', '<=', now()->toTimeString())
                ->whereTime('showtimes.endTime', '>', now()->toTimeString())
                ->distinct()
                ->pluck('movies.genre')
                ->filter()
                ->sort()
                ->values();

            return view('admin.dashboard', [
                'dashboard' => $dashboard,
                'cinemas' => $allCinemas,
                'selectedCinemaId' => $selectedCinemaId,
                'genres' => $genres
            ]);

        } catch (\Exception $e) {
            Log::error('Dashboard Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Get fallback data
            $allCinemas = Cinema::select('cinemaID', 'cinemaName')->get();
            
            return view('admin.dashboard', [
                'error' => 'Unable to load dashboard data. Please try again later.',
                'dashboard' => null,
                'cinemas' => $allCinemas,
                'selectedCinemaId' => 1,
                'genres' => collect()
            ]);
        }
    }
    
    /**
     * Get dashboard data via AJAX for cinema switching
     */
    public function getDashboardData(Request $request)
    {
        try {
            $cinemaId = $request->get('cinema');
            
            if (!$cinemaId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cinema ID is required'
                ], 400);
            }

            // Build dashboard for selected cinema
            $dashboard = $this->dashboardDirector->buildCinemaDashboard(
                $this->dashboardBuilder,
                $cinemaId
            );

            // Get unique genres for the selected cinema - FIX HERE
            $genres = \DB::table('movies')
                ->join('showtimes', 'movies.movieID', '=', 'showtimes.movieID')
                ->join('halls', 'showtimes.hallID', '=', 'halls.hallID')
                ->where('halls.cinemaID', $cinemaId) // ✅ Fixed: use $cinemaId
                ->where('showtimes.date', now()->toDateString())
                ->whereTime('showtimes.startTime', '<=', now()->toTimeString())
                ->whereTime('showtimes.endTime', '>', now()->toTimeString())
                ->distinct()
                ->pluck('movies.genre')
                ->filter()
                ->sort()
                ->values();
            
            return response()->json([
                'success' => true,
                'data' => $dashboard->toArray(),
                'genres' => $genres,
                'message' => 'Dashboard data retrieved successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Dashboard AJAX Error: ' . $e->getMessage(), [
                'cinema_id' => $request->get('cinema'),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to retrieve dashboard data',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Filter running shows by genre
     */
    public function filterRunningShows(Request $request)
    {
        try {
            $cinemaId = $request->get('cinema');
            $genre = $request->get('genre');
            
            if (!$cinemaId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cinema ID is required'
                ], 400);
            }

            $now = \Carbon\Carbon::now('Asia/Kuala_Lumpur');
            $today = $now->toDateString();
            $currentTime = $now->toTimeString();

            $query = \DB::table('showtimes')
                ->join('movies', 'showtimes.movieID', '=', 'movies.movieID')
                ->join('halls', 'showtimes.hallID', '=', 'halls.hallID')
                ->select(
                    'movies.movieTitle',
                    'movies.moviePoster',
                    'movies.language',
                    'movies.genre',
                    'halls.hallName',
                    'showtimes.startTime',
                    'showtimes.endTime'
                )
                ->where('halls.cinemaID', $cinemaId)
                ->where('showtimes.date', $today)
                ->whereTime('showtimes.startTime', '<=', $currentTime)
                ->whereTime('showtimes.endTime', '>', $currentTime)
                ->orderBy('showtimes.endTime', 'asc');

            // Apply genre filter if specified and not 'all'
            if ($genre && $genre !== 'all') {
                $query->where('movies.genre', $genre);
            }

            $runningShows = $query->get();

            $formattedRunningShows = $runningShows->map(function($show) {
                return [
                    'movieTitle' => $show->movieTitle,
                    'moviePoster' => $show->moviePoster,
                    'hallName' => $show->hallName,
                    'language' => $show->language,
                    'genre' => $show->genre,
                    'startTime' => \Carbon\Carbon::createFromTimeString($show->startTime)->format('g:i A'),
                    'endTime' => \Carbon\Carbon::createFromTimeString($show->endTime)->format('g:i A')
                ];
            })->toArray();

            return response()->json([
                'success' => true,
                'data' => $formattedRunningShows,
                'message' => 'Filtered shows retrieved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Filter Running Shows Error: ' . $e->getMessage(), [
                'cinema_id' => $request->get('cinema'),
                'genre' => $request->get('genre')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to filter shows',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get cinema-specific statistics
     */
    public function getCinemaStatistics(Request $request)
    {
        $cinemaId = $request->get('cinema');
        
        if (!$cinemaId) {
            return response()->json([
                'success' => false,
                'message' => 'Cinema ID is required'
            ], 400);
        }

        try {
            $dashboard = $this->dashboardDirector->buildCinemaDashboard(
                $this->dashboardBuilder,
                $cinemaId
            );
            
            return response()->json([
                'success' => true,
                'data' => [
                    'totalShows' => $dashboard->getTotalShows(),
                    'runningShows' => $dashboard->getRunningShows(),
                    'hallStatus' => $dashboard->getHallStatus(),
                    'cinema' => $dashboard->getCinema()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Cinema Statistics Error: ' . $e->getMessage(), [
                'cinema_id' => $cinemaId
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to retrieve cinema statistics',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}