<?php

namespace App\Services\Builder;

use App\Models\Cinema;
use App\Models\Showtime;
use App\Models\Hall;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CinemaDashboardBuilder implements DashboardBuilderInterface
{
    private CinemaDashboard $dashboard;
    private int $cinemaId;
    private Cinema $cinema;

    public function __construct()
    {
        $this->reset();
    }

    public function reset(): self
    {
        $this->dashboard = new CinemaDashboard();
        return $this;
    }

    public function setCinema(int $cinemaId): self
    {
        $this->cinemaId = $cinemaId;
        $this->cinema = Cinema::findOrFail($cinemaId);
        return $this;
    }

    public function buildTotalShows(): self
    {
        $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        
        // Get hall IDs for this cinema
        $hallIds = $this->cinema->halls->pluck('hallID')->toArray();
        
        if (empty($hallIds)) {
            $totalShowsData = [
                'labels' => ['No Halls Available'],
                'data' => [0],
                'totalCount' => 0
            ];
        } else {
            // Get movie showtime counts for chart using hall relationship
            $movieShowCounts = DB::table('showtimes')
                ->join('movies', 'showtimes.movieID', '=', 'movies.movieID')
                ->select('movies.movieTitle', DB::raw('COUNT(*) as show_count'))
                ->whereIn('showtimes.hallID', $hallIds)
                ->where('showtimes.date', $today)
                ->groupBy('movies.movieID', 'movies.movieTitle')
                ->orderBy('show_count', 'desc')
                ->limit(10)
                ->get();

            $labels = [];
            $data = [];

            if ($movieShowCounts->isNotEmpty()) {
                foreach ($movieShowCounts as $result) {
                    $labels[] = $result->movieTitle;
                    $data[] = (int) $result->show_count;
                }
                
                $totalShowsData = [
                    'labels' => $labels,
                    'data' => $data,
                    'totalCount' => array_sum($data)
                ];
            } else {
                // Fallback data when no shows exist
                $totalShowsData = [
                    'labels' => ['No Movies Scheduled'],
                    'data' => [0],
                    'totalCount' => 0
                ];
            }
        }

        $this->dashboard->setTotalShows($totalShowsData);
        
        return $this;
    }

    public function buildRunningShows(): self
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        // Get hall IDs for this cinema
        $hallIds = $this->cinema->halls->pluck('hallID')->toArray();

        if (empty($hallIds)) {
            $this->dashboard->setRunningShows([]);
            return $this;
        }

        $runningShows = DB::table('showtimes')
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
            ->whereIn('showtimes.hallID', $hallIds)
            ->where('showtimes.date', $today)
            ->whereTime('showtimes.startTime', '<=', $currentTime)
            ->whereTime('showtimes.endTime', '>', $currentTime)
            ->orderBy('showtimes.endTime', 'asc')
            ->get();

        $formattedRunningShows = $runningShows->map(function($show) {
            return [
                'movieTitle' => $show->movieTitle,
                'moviePoster' => $show->moviePoster,
                'hallName' => $show->hallName,
                'language' => $show->language,
                'genre' => $show->genre,
                'startTime' => Carbon::createFromTimeString($show->startTime)->format('g:i A'),
                'endTime' => Carbon::createFromTimeString($show->endTime)->format('g:i A')
            ];
        })->toArray();

        $this->dashboard->setRunningShows($formattedRunningShows);
        
        return $this;
    }

    public function buildHallStatus(): self
    {
        $halls = Hall::where('cinemaID', $this->cinemaId)->get();

        $hallStatus = $halls->map(function($hall) {
            $status = $hall->real_time_status;
            $notes = $hall->real_time_notes;
            
            // Get current movie and showtime through hall's showtimes
            $now = Carbon::now('Asia/Kuala_Lumpur');
            $today = $now->toDateString();
            $currentTime = $now->toTimeString();

            $currentShowtime = $hall->showtimes()
                ->with('movie')
                ->where('date', $today)
                ->where('startTime', '<=', $currentTime)
                ->where('endTime', '>', $currentTime)
                ->first();

            $nextShowtime = $hall->showtimes()
                ->with('movie')
                ->where('date', $today)
                ->where('startTime', '>', $currentTime)
                ->orderBy('startTime')
                ->first();

            $hallData = [
                'hallID' => $hall->hallID,
                'hallName' => $hall->hallName,
                'status' => $status,
                'notes' => $notes
            ];

            // Add current movie details if occupied
            if ($status === 'occupied' && $currentShowtime) {
                $hallData['current_movie'] = [
                    'movieTitle' => $currentShowtime->movie->movieTitle,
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

        $this->dashboard->setHallStatus($hallStatus);
        
        return $this;
    }

    public function buildCinemaInfo(): self
    {
        $cinemaInfo = [
            'cinemaID' => $this->cinema->cinemaID,
            'cinemaName' => $this->cinema->cinemaName,
            'totalHalls' => $this->cinema->halls()->count()
        ];

        $this->dashboard->setCinemaInfo($cinemaInfo);
        
        return $this;
    }

    public function getResult(): CinemaDashboard
    {
        return $this->dashboard;
    }
}