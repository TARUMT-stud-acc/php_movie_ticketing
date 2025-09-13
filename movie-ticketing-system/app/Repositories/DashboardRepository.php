<?php

namespace App\Repositories;

use App\Models\Showtime;
use App\Models\Movie;
use App\Models\Hall;
use App\Models\Cinema;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardRepository extends BaseRepository
{
    protected $showtimeRepository;
    protected $movieRepository;
    protected $hallRepository;
    protected $cinemaRepository;

    public function __construct(
        Showtime $model,
        ShowtimeRepository $showtimeRepository,
        MovieRepository $movieRepository,
        HallRepository $hallRepository,
        CinemaRepository $cinemaRepository
    ) {
        parent::__construct($model);
        $this->showtimeRepository = $showtimeRepository;
        $this->movieRepository = $movieRepository;
        $this->hallRepository = $hallRepository;
        $this->cinemaRepository = $cinemaRepository;
    }

    /**
     * Get dashboard data with optional cinema filtering
     */
    public function getDashboardData($cinemaId = null)
    {
        $today = Carbon::now()->toDateString();
        
        return [
            'totalShows' => $this->getTotalShowsToday($cinemaId),
            'totalOrders' => 0, // Placeholder as requested
            'totalSeats' => 0, // Placeholder as requested
            'totalRevenue' => 0, // Placeholder as requested
            'mostBookedShows' => $this->getMostBookedShows($cinemaId),
            'runningShows' => $this->getRunningShows($cinemaId),
            'hallStatus' => $this->getHallStatus($cinemaId),
            'cinemas' => $this->getAllCinemas()
        ];
    }

    /**
     * Get total shows scheduled for today
     */
    private function getTotalShowsToday($cinemaId = null)
    {
        $query = Showtime::where('date', Carbon::now()->toDateString());
        
        if ($cinemaId) {
            $query->where('cinemaID', $cinemaId);
        }
        
        return $query->count();
    }

    /**
     * Get most booked shows data for chart - only for selected cinema or default to first cinema
     */
    private function getMostBookedShows($cinemaId = null)
    {
        // If no cinema selected, get first cinema
        if (!$cinemaId) {
            $firstCinema = Cinema::first();
            if ($firstCinema) {
                $cinemaId = $firstCinema->cinemaID;
            }
        }

        if (!$cinemaId) {
            return [
                'labels' => ['No Data'],
                'data' => [0]
            ];
        }

        $query = DB::table('showtimes')
            ->join('movies', 'showtimes.movieID', '=', 'movies.movieID')
            ->select('movies.movieTitle', DB::raw('COUNT(*) as show_count'))
            ->where('showtimes.date', '>=', Carbon::now()->subDays(7)->toDateString())
            ->where('showtimes.date', '<=', Carbon::now()->toDateString())
            ->where('showtimes.cinemaID', $cinemaId)
            ->groupBy('movies.movieID', 'movies.movieTitle')
            ->orderBy('show_count', 'desc')
            ->limit(7);

        $results = $query->get();

        $labels = [];
        $data = [];

        foreach ($results as $result) {
            $labels[] = $result->movieTitle;
            $data[] = $result->show_count;
        }

        // If no data, return default structure
        if (empty($labels)) {
            return [
                'labels' => ['No Movies'],
                'data' => [0]
            ];
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }

    /**
     * Get currently running shows with their hall details
     */
    private function getRunningShows($cinemaId = null)
    {
        $now = Carbon::now();
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        $query = DB::table('showtimes')
            ->join('movies', 'showtimes.movieID', '=', 'movies.movieID')
            ->join('halls', 'showtimes.hallID', '=', 'halls.hallID')
            ->join('cinemas', 'showtimes.cinemaID', '=', 'cinemas.cinemaID')
            ->select(
                'movies.movieTitle',
                'movies.moviePoster',
                'movies.language',
                'movies.genre',
                'halls.hallName',
                'cinemas.cinemaName',
                'showtimes.startTime',
                'showtimes.endTime'
            )
            ->where('showtimes.date', $today)
            ->whereTime('showtimes.startTime', '<=', $currentTime)
            ->whereTime('showtimes.endTime', '>', $currentTime);

        if ($cinemaId) {
            $query->where('showtimes.cinemaID', $cinemaId);
        }

        $results = $query->orderBy('showtimes.endTime', 'asc')->get();

        return $results->map(function($show) {
            return [
                'movieTitle' => $show->movieTitle,
                'moviePoster' => $show->moviePoster,
                'hallName' => $show->hallName,
                'cinemaName' => $show->cinemaName,
                'language' => $show->language,
                'genre' => $show->genre,
                'startTime' => Carbon::createFromTimeString($show->startTime)->format('g:i A'),
                'endTime' => Carbon::createFromTimeString($show->endTime)->format('g:i A')
            ];
        })->toArray();
    }

    /**
     * Get detailed hall status with real-time information
     */
    private function getHallStatus($cinemaId = null)
    {
        $query = Hall::with(['cinema']);

        if ($cinemaId) {
            $query->where('cinemaID', $cinemaId);
        }

        $halls = $query->get();

        return $halls->map(function($hall) {
            $status = $hall->real_time_status;
            $notes = $hall->real_time_notes;
            $currentMovie = $hall->current_movie;
            $currentShowtime = $hall->current_showtime;
            $nextShowtime = $hall->next_showtime;

            $hallData = [
                'hallName' => $hall->hallName,
                'cinemaName' => $hall->cinema->cinemaName,
                'status' => $status,
                'notes' => $notes
            ];

            // Add current movie details if occupied
            if ($status === 'occupied' && $currentMovie && $currentShowtime) {
                $hallData['current_movie'] = [
                    'movieTitle' => $currentMovie->movieTitle,
                    'startTime' => Carbon::createFromTimeString($currentShowtime->startTime)->format('g:i A'),
                    'endTime' => Carbon::createFromTimeString($currentShowtime->endTime)->format('g:i A')
                ];
            }

            // Add next show details if available
            if ($nextShowtime) {
                $hallData['next_showtime'] = [
                    'movieTitle' => $nextShowtime->movie->movieTitle,
                    'startTime' => Carbon::createFromTimeString($nextShowtime->startTime)->format('g:i A')
                ];
            }

            return $hallData;
        })->toArray();
    }

    /**
     * Get all cinemas
     */
    private function getAllCinemas()
    {
        return Cinema::select('cinemaID', 'cinemaName')->get();
    }

    /**
     * Get dashboard statistics for a specific cinema
     */
    public function getCinemaStatistics($cinemaId)
    {
        $today = Carbon::now()->toDateString();
        
        return [
            'totalHalls' => Hall::where('cinemaID', $cinemaId)->count(),
            'totalShowsToday' => Showtime::where('cinemaID', $cinemaId)
                ->where('date', $today)
                ->count(),
            'occupiedHalls' => $this->getOccupiedHallsCount($cinemaId),
            'availableHalls' => $this->getAvailableHallsCount($cinemaId)
        ];
    }

    /**
     * Get count of occupied halls for a cinema
     */
    private function getOccupiedHallsCount($cinemaId)
    {
        $today = Carbon::now()->toDateString();
        $currentTime = Carbon::now()->toTimeString();

        return Showtime::where('cinemaID', $cinemaId)
            ->where('date', $today)
            ->where('startTime', '<=', $currentTime)
            ->where('endTime', '>', $currentTime)
            ->distinct('hallID')
            ->count('hallID');
    }

    /**
     * Get count of available halls for a cinema
     */
    private function getAvailableHallsCount($cinemaId)
    {
        $totalHalls = Hall::where('cinemaID', $cinemaId)->count();
        $occupiedHalls = $this->getOccupiedHallsCount($cinemaId);
        
        return $totalHalls - $occupiedHalls;
    }

    /**
     * Get movies with show count for a specific date range
     */
    public function getMoviesWithShowCount($cinemaId = null, $startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? Carbon::now()->subDays(7)->toDateString();
        $endDate = $endDate ?? Carbon::now()->toDateString();

        $query = DB::table('movies')
            ->join('showtimes', 'movies.movieID', '=', 'showtimes.movieID')
            ->select(
                'movies.movieID',
                'movies.movieTitle',
                'movies.moviePoster',
                'movies.genre',
                'movies.language',
                DB::raw('COUNT(showtimes.showtimeID) as total_shows'),
                DB::raw('COUNT(DISTINCT showtimes.date) as show_days')
            )
            ->whereBetween('showtimes.date', [$startDate, $endDate])
            ->groupBy('movies.movieID', 'movies.movieTitle', 'movies.moviePoster', 'movies.genre', 'movies.language')
            ->orderBy('total_shows', 'desc');

        if ($cinemaId) {
            $query->where('showtimes.cinemaID', $cinemaId);
        }

        return $query->get();
    }
}