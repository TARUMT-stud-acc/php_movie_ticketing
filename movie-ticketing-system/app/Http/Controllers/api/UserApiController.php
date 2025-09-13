<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Cinema;
use App\Models\Hall;
use App\Models\Showtime;
use App\Models\Seat;
use App\Models\SeatSchedule;
use App\Services\Composite\HallComposite;
use Illuminate\Http\Request;
use Carbon\Carbon;

/**
 * Consolidated RESTful Cinema API Controller
 * Handles all user-facing API endpoints
 */
class UserApiController extends Controller
{
    // ===============================
    // CINEMA RESOURCE METHODS
    // ===============================
    
    /**
     * Get all cinemas
     * GET /api/v1/cinemas
     */
    public function getCinemas(Request $request)
    {
        try {
            $query = Cinema::query();
            
            // Filtering
            if ($request->has('search')) {
                $query->where('cinemaName', 'LIKE', '%' . $request->search . '%');
            }
            
            // Sorting - Fixed the sorting logic
            $sortBy = $request->get('sort', 'cinemaName');
            $order = $request->get('order', 'asc');
            
            if (in_array($sortBy, ['cinemaName', 'created_at'])) {
                $query->orderBy($sortBy, $order);
            } else {
                $query->orderByRaw("FIELD(cinemaName, 'Setapak Central Cinema', 'Sunway Pyramid Cinema', 'Mid Valley Cinema', 'Pavilion KL Cinema')");
            }
            
            // Get all cinemas first, then paginate if needed
            $allCinemas = $query->get();
            
            // Apply pagination if requested
            $perPage = $request->get('per_page', 15);
            if ($perPage && $perPage < 100) {
                $cinemas = $query->paginate($perPage);
                /** @var \Illuminate\Pagination\LengthAwarePaginator $cinemas */
                $cinemasCollection = $cinemas->getCollection();
            } else {
                $cinemasCollection = $allCinemas;
                $cinemas = null; // No pagination
            }
            
            $data = $cinemasCollection->map(function($cinema) {
                $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
                
                return [
                    'id' => $cinema->cinemaID,
                    'name' => $cinema->cinemaName,
                    'total_halls' => $cinema->halls()->count(),
                    'today_showtimes_count' => $cinema->showtimes()
                        ->where('date', $today)
                        ->count(),
                    'hall_status_summary' => $this->getHallStatusSummary($cinema),
                    'created_at' => $cinema->created_at,
                    'updated_at' => $cinema->updated_at
                ];
            });

            // Build response based on whether pagination was used
            if ($cinemas) {
                return response()->json([
                    'data' => $data,
                    'meta' => [
                        'current_page' => $cinemas->currentPage(),
                        'per_page' => $cinemas->perPage(),
                        'total' => $cinemas->total(),
                        'last_page' => $cinemas->lastPage(),
                        'generated_at' => Carbon::now('Asia/Kuala_Lumpur')
                    ],
                    'links' => [
                        'first' => $cinemas->url(1),
                        'last' => $cinemas->url($cinemas->lastPage()),
                        'prev' => $cinemas->previousPageUrl(),
                        'next' => $cinemas->nextPageUrl()
                    ]
                ], 200);
            } else {
                return response()->json([
                    'data' => $data,
                    'meta' => [
                        'total' => $data->count(),
                        'generated_at' => Carbon::now('Asia/Kuala_Lumpur')
                    ]
                ], 200);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'type' => 'server_error',
                    'message' => 'Unable to retrieve cinemas',
                    'details' => config('app.debug') ? $e->getMessage() : null
                ]
            ], 500);
        }
    }

    /**
     * Get specific cinema
     * GET /api/v1/cinemas/{id}
     */
    public function getCinema($id)
    {
        try {
            $cinema = Cinema::with(['halls'])->findOrFail($id);
            
            $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
            
            $data = [
                'id' => $cinema->cinemaID,
                'name' => $cinema->cinemaName,
                'total_halls' => $cinema->halls->count(),
                'created_at' => $cinema->created_at,
                'updated_at' => $cinema->updated_at,
                'halls' => $cinema->halls->map(function($hall) {
                    return [
                        'id' => $hall->hallID,
                        'name' => $hall->hallName,
                        'status' => $hall->real_time_status ?? 'available',
                        'notes' => $hall->real_time_notes ?? 'No notes',
                        'total_seats' => $hall->seats()->count()
                    ];
                }),
                'today_showtimes' => $this->getTodayShowtimes($cinema, $today),
                'hall_status_summary' => $this->getHallStatusSummary($cinema)
            ];
            
            return response()->json(['data' => $data], 200);
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => [
                    'type' => 'not_found',
                    'message' => 'Cinema not found',
                    'resource_id' => $id
                ]
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'type' => 'server_error',
                    'message' => 'Error retrieving cinema details',
                    'details' => config('app.debug') ? $e->getMessage() : null
                ]
            ], 500);
        }
    }

    // ===============================
    // MOVIE RESOURCE METHODS
    // ===============================
    
    /**
     * Get all movies with complete details
     * GET /api/v1/movies
     */
    public function getMovies(Request $request)
    {
        try {
            $query = Movie::query();
            
            // Apply filters
            if ($request->has('genre')) {
                $query->where('genre', 'LIKE', '%' . $request->genre . '%');
            }
            
            if ($request->has('category')) {
                $query->where('category', 'LIKE', '%' . $request->category . '%');
            }
            
            if ($request->has('language')) {
                $query->where('language', $request->language);
            }
            
            if ($request->has('search')) {
                $query->where('movieTitle', 'LIKE', '%' . $request->search . '%');
            }
            
            if ($request->has('cinema_id')) {
                $query->whereHas('showtimes', function($q) use ($request) {
                    $q->whereHas('hall', function($hallQuery) use ($request) {
                        $hallQuery->where('cinemaID', $request->cinema_id);
                    });
                });
            }
            
            if ($request->has('date')) {
                $query->whereHas('showtimes', function($q) use ($request) {
                    $q->where('date', $request->date);
                });
            }
            
            // Sorting
            $sortBy = $request->get('sort', 'movieTitle');
            $order = $request->get('order', 'asc');
            
            if (in_array($sortBy, ['movieTitle', 'genre', 'duration', 'created_at'])) {
                $query->orderBy($sortBy, $order);
            }
            
            // Get all movies or paginate
            $perPage = $request->get('per_page');
            if ($perPage && $perPage < 100) {
                $movies = $query->with(['showtimes.cinema', 'showtimes.hall'])->paginate($perPage);
                /** @var \Illuminate\Pagination\LengthAwarePaginator $movies */
                $moviesCollection = $movies->getCollection();
            } else {
                $moviesCollection = $query->with(['showtimes.cinema', 'showtimes.hall'])->get();
                $movies = null;
            }
            
            $data = $moviesCollection->map(function($movie) {
                return [
                    'id' => $movie->movieID,
                    'movieID' => $movie->movieID, // Include both for compatibility
                    'title' => $movie->movieTitle,
                    'movieTitle' => $movie->movieTitle, // Include both for compatibility
                    'description' => $movie->description,
                    'genre' => $movie->genre,
                    'language' => $movie->language,
                    'duration' => $movie->duration,
                    'ratings' => $movie->ratings,
                    'category' => $movie->category,
                    'moviePoster' => $movie->moviePoster ? asset($movie->moviePoster) : asset('/Image/default-movie.jpg'),
                    'poster_url' => $movie->moviePoster ? asset($movie->moviePoster) : asset('/Image/default-movie.jpg'), // Include both for compatibility
                    'status' => $this->getRealTimeMovieStatus($movie),
                    'created_at' => $movie->created_at,
                    'updated_at' => $movie->updated_at,
                    'showtimes_count' => $movie->showtimes->count(),
                    'showtimes' => $movie->showtimes->map(function($showtime) {
                        return [
                            'id' => $showtime->showtimeID,
                            'date' => $showtime->date->format('Y-m-d'),
                            'start_time' => $showtime->startTime->format('H:i'),
                            'end_time' => $showtime->endTime->format('H:i'),
                            'status' => $this->getShowtimeStatus($showtime),
                            'cinema' => [
                                'id' => $showtime->cinema->cinemaID,
                                'name' => $showtime->cinema->cinemaName
                            ],
                            'hall' => [
                                'id' => $showtime->hall->hallID,
                                'name' => $showtime->hall->hallName
                            ]
                        ];
                    })
                ];
            });
            
            // Filter by status after transformation if requested
            if ($request->has('status')) {
                $data = $data->filter(function($movie) use ($request) {
                    return strtolower($movie['status']) === strtolower($request->status);
                })->values();
            }
            
            // Build response based on pagination
            if ($movies) {
                return response()->json([
                    'data' => $data,
                    'meta' => [
                        'current_page' => $movies->currentPage(),
                        'per_page' => $movies->perPage(),
                        'total' => $movies->total(),
                        'last_page' => $movies->lastPage(),
                        'generated_at' => Carbon::now('Asia/Kuala_Lumpur')
                    ],
                    'links' => [
                        'first' => $movies->url(1),
                        'last' => $movies->url($movies->lastPage()),
                        'prev' => $movies->previousPageUrl(),
                        'next' => $movies->nextPageUrl()
                    ]
                ], 200);
            } else {
                return response()->json([
                    'data' => $data,
                    'meta' => [
                        'total' => $data->count(),
                        'generated_at' => Carbon::now('Asia/Kuala_Lumpur')
                    ]
                ], 200);
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'type' => 'server_error',
                    'message' => 'Unable to retrieve movies',
                    'details' => config('app.debug') ? $e->getMessage() : null
                ]
            ], 500);
        }
    }

    /**
     * Get specific movie
     * GET /api/v1/movies/{id}
     */
    public function getMovie($id)
    {
        try {
            $movie = Movie::with(['showtimes.cinema', 'showtimes.hall'])->findOrFail($id);
            
            $data = [
                'id' => $movie->movieID,
                'title' => $movie->movieTitle,
                'genre' => $movie->genre,
                'language' => $movie->language,
                'duration' => $movie->duration,
                'ratings' => $movie->ratings,
                'category' => $movie->category,
                'poster_url' => asset($movie->moviePoster ?: '/Image/default-movie.jpg'),
                'description' => $movie->description,
                'status' => $this->getRealTimeMovieStatus($movie),
                'showtimes' => $movie->showtimes->map(function($showtime) {
                    return [
                        'id' => $showtime->showtimeID,
                        'date' => $showtime->date->format('Y-m-d'),
                        'start_time' => $showtime->startTime->format('H:i'),
                        'end_time' => $showtime->endTime->format('H:i'),
                        'status' => $this->getShowtimeStatus($showtime),
                        'cinema' => [
                            'id' => $showtime->cinema->cinemaID,
                            'name' => $showtime->cinema->cinemaName
                        ],
                        'hall' => [
                            'id' => $showtime->hall->hallID,
                            'name' => $showtime->hall->hallName
                        ]
                    ];
                })
            ];
            
            return response()->json(['data' => $data], 200);
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => [
                    'type' => 'not_found',
                    'message' => 'Movie not found'
                ]
            ], 404);
        }
    }

    /**
     * Get all showtimes
     * GET /api/v1/showtimes
     */
    public function getShowtimes(Request $request)
    {
        try {
            $query = Showtime::with(['movie', 'hall.cinema']);
            
            // Apply filters
            if ($request->has('cinema_id')) {
                $query->whereHas('hall', function($q) use ($request) {
                    $q->where('cinemaID', $request->cinema_id);
                });
            }
            
            if ($request->has('movie_id')) {
                $query->where('movieID', $request->movie_id);
            }
            
            if ($request->has('hall_id')) {
                $query->where('hallID', $request->hall_id);
            }
            
            if ($request->has('date')) {
                $query->where('date', $request->date);
            } else {
                // Default to today and future dates
                $query->where('date', '>=', Carbon::now('Asia/Kuala_Lumpur')->toDateString());
            }
            
            $query->orderBy('date')->orderBy('startTime');
            
            // Get all or paginate
            $perPage = $request->get('per_page');
            if ($perPage && $perPage < 100) {
                $showtimes = $query->paginate($perPage);
                /** @var \Illuminate\Pagination\LengthAwarePaginator $showtimes */
                $showtimesCollection = $showtimes->getCollection();
            } else {
                $showtimesCollection = $query->get();
                $showtimes = null;
            }
            
            $data = $showtimesCollection->map(function($showtime) {
                return [
                    'id' => $showtime->showtimeID,
                    'date' => $showtime->date->format('Y-m-d'),
                    'start_time' => $showtime->startTime->format('H:i'),
                    'end_time' => $showtime->endTime->format('H:i'),
                    'status' => $this->getShowtimeStatus($showtime),
                    'movie' => [
                        'id' => $showtime->movie->movieID,
                        'title' => $showtime->movie->movieTitle,
                        'genre' => $showtime->movie->genre,
                        'language' => $showtime->movie->language,
                        'duration' => $showtime->movie->duration,
                        'poster_url' => asset($showtime->movie->moviePoster ?: '/Image/default-movie.jpg')
                    ],
                    'cinema' => [
                        'id' => $showtime->hall->cinema->cinemaID,
                        'name' => $showtime->hall->cinema->cinemaName
                    ],
                    'hall' => [
                        'id' => $showtime->hall->hallID,
                        'name' => $showtime->hall->hallName
                    ]
                ];
            });
            
            // Filter by status if requested
            if ($request->has('status')) {
                $data = $data->filter(function($showtime) use ($request) {
                    return $showtime['status'] === $request->status;
                })->values();
            }
            
            // Build response
            if ($showtimes) {
                return response()->json([
                    'data' => $data,
                    'meta' => [
                        'current_page' => $showtimes->currentPage(),
                        'per_page' => $showtimes->perPage(),
                        'total' => $showtimes->total(),
                        'last_page' => $showtimes->lastPage(),
                        'generated_at' => Carbon::now('Asia/Kuala_Lumpur')
                    ]
                ], 200);
            } else {
                return response()->json([
                    'data' => $data,
                    'meta' => [
                        'total' => $data->count(),
                        'generated_at' => Carbon::now('Asia/Kuala_Lumpur')
                    ]
                ], 200);
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'type' => 'server_error',
                    'message' => 'Unable to retrieve showtimes',
                    'details' => config('app.debug') ? $e->getMessage() : null
                ]
            ], 500);
        }
    }

    // ===============================
    // SEAT MANAGEMENT METHODS
    // ===============================
    
    /**
     * Get seat layout for showtime
     * GET /api/v1/seat-layouts/{showtime_id}
     */
    public function getSeatLayout($showtimeId)
    {
        try {
            $showtime = Showtime::with(['hall', 'movie', 'hall.cinema'])->findOrFail($showtimeId);
            
            $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
            $cleanedLocks = $hallComposite->cleanupExpiredLocks();
            $seatInfo = $hallComposite->getSeatInfo();
            $seatPrice = $hallComposite->getSeatPrice();
            
            $data = [
                'showtime' => [
                    'id' => $showtime->showtimeID,
                    'date' => $showtime->date->format('Y-m-d'),
                    'start_time' => $showtime->startTime->format('H:i'),
                    'end_time' => $showtime->endTime->format('H:i'),
                    'status' => $this->getShowtimeStatus($showtime)
                ],
                'movie' => [
                    'id' => $showtime->movie->movieID,
                    'title' => $showtime->movie->movieTitle,
                    'poster_url' => asset($showtime->movie->moviePoster ?: '/Image/default-movie.jpg')
                ],
                'cinema' => [
                    'id' => $showtime->hall->cinema->cinemaID,
                    'name' => $showtime->hall->cinema->cinemaName
                ],
                'hall' => [
                    'id' => $showtime->hall->hallID,
                    'name' => $showtime->hall->hallName
                ],
                'seat_layout' => $seatInfo,
                'seat_price' => $seatPrice,
                'meta' => [
                    'cleaned_expired_locks' => $cleanedLocks,
                    'generated_at' => Carbon::now('Asia/Kuala_Lumpur')
                ]
            ];

            return response()->json(['data' => $data], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => [
                    'type' => 'not_found',
                    'message' => 'Showtime not found'
                ]
            ], 404);
        }
    }

    /**
     * Lock seats for booking
     * POST /api/v1/seat-reservations
     */
    public function lockSeats(Request $request)
    {
        $request->validate([
            'showtime_id' => 'required|exists:showtimes,showtimeID',
            'seat_numbers' => 'required|array|min:1',
            'seat_numbers.*' => 'required|string',
            'user_id' => 'nullable|integer'
        ]);

        try {
            $showtime = Showtime::with('hall')->findOrFail($request->showtime_id);
            $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
            
            $showtimeStatus = $this->getShowtimeStatus($showtime);
            if (!in_array($showtimeStatus, ['upcoming', 'playing'])) {
                return response()->json([
                    'error' => [
                        'type' => 'booking_unavailable',
                        'message' => 'This showtime is no longer available for booking'
                    ]
                ], 409);
            }
            
            $results = $hallComposite->lockSeats($request->seat_numbers, $request->user_id);
            
            $successfulLocks = array_filter($results, fn($result) => $result === true);
            $failedLocks = array_filter($results, fn($result) => $result === false);
            $isSuccess = count($failedLocks) === 0;
            
            return response()->json([
                'data' => [
                    'reservation_id' => uniqid('res_'),
                    'showtime_id' => $request->showtime_id,
                    'seat_numbers' => $request->seat_numbers,
                    'status' => $isSuccess ? 'locked' : 'partial_failure',
                    'successful_locks' => count($successfulLocks),
                    'failed_locks' => count($failedLocks),
                    'expires_at' => Carbon::now('Asia/Kuala_Lumpur')->addMinutes(5)->toISOString()
                ]
            ], $isSuccess ? 201 : 409);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'type' => 'server_error',
                    'message' => 'Unable to lock seats'
                ]
            ], 500);
        }
    }

    // ===============================
    // HELPER METHODS
    // ===============================

    private function getTodayShowtimes($cinema, $today)
    {
        try {
            return Showtime::whereHas('hall', function($q) use ($cinema) {
                    $q->where('cinemaID', $cinema->cinemaID);
                })
                ->where('date', $today)
                ->with(['movie', 'hall'])
                ->orderBy('startTime')
                ->get()
                ->map(function($showtime) {
                    return [
                        'id' => $showtime->showtimeID,
                        'start_time' => $showtime->startTime->format('H:i'),
                        'end_time' => $showtime->endTime->format('H:i'),
                        'status' => $this->getShowtimeStatus($showtime),
                        'movie' => [
                            'id' => $showtime->movie->movieID,
                            'title' => $showtime->movie->movieTitle,
                            'poster_url' => asset($showtime->movie->moviePoster ?: '/Image/default-movie.jpg')
                        ],
                        'hall' => [
                            'id' => $showtime->hall->hallID,
                            'name' => $showtime->hall->hallName
                        ]
                    ];
                });
        } catch (\Exception $e) {
            // Return empty collection if there's an error
            return collect();
        }
    }

    private function getRealTimeMovieStatus($movie): string
    {
        try {
            $now = Carbon::now('Asia/Kuala_Lumpur');
            
            // Check if movie has any current showtimes
            $currentShowtimes = $movie->showtimes()
                ->where('date', $now->toDateString())
                ->get()
                ->filter(function($showtime) use ($now) {
                    $startDateTime = Carbon::createFromFormat(
                        'Y-m-d H:i:s', 
                        $showtime->date->format('Y-m-d') . ' ' . $showtime->startTime->format('H:i:s'),
                        'Asia/Kuala_Lumpur'
                    );
                    $endDateTime = Carbon::createFromFormat(
                        'Y-m-d H:i:s', 
                        $showtime->date->format('Y-m-d') . ' ' . $showtime->endTime->format('H:i:s'),
                        'Asia/Kuala_Lumpur'
                    );
                    
                    return $now->between($startDateTime, $endDateTime);
                })
                ->isNotEmpty();
            
            if ($currentShowtimes) {
                return 'On Show';
            }
            
            // Check if movie has any future showtimes
            $futureShowtimes = $movie->showtimes()
                ->where('date', '>=', $now->toDateString())
                ->get()
                ->filter(function($showtime) use ($now) {
                    $startDateTime = Carbon::createFromFormat(
                        'Y-m-d H:i:s', 
                        $showtime->date->format('Y-m-d') . ' ' . $showtime->startTime->format('H:i:s'),
                        'Asia/Kuala_Lumpur'
                    );
                    return $now->lessThan($startDateTime);
                })
                ->isNotEmpty();
            
            if ($futureShowtimes) {
                return 'Upcoming';
            }
            
            return 'Ended';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    private function getShowtimeStatus($showtime): string
    {
        try {
            $now = Carbon::now('Asia/Kuala_Lumpur');
            
            $startDateTime = Carbon::createFromFormat(
                'Y-m-d H:i:s', 
                $showtime->date->format('Y-m-d') . ' ' . $showtime->startTime->format('H:i:s'),
                'Asia/Kuala_Lumpur'
            );
            
            $endDateTime = Carbon::createFromFormat(
                'Y-m-d H:i:s', 
                $showtime->date->format('Y-m-d') . ' ' . $showtime->endTime->format('H:i:s'),
                'Asia/Kuala_Lumpur'
            );

            if ($now->lessThan($startDateTime)) {
                return 'upcoming';
            } elseif ($now->between($startDateTime, $endDateTime)) {
                return 'playing';
            } else {
                return 'ended';
            }
        } catch (\Exception $e) {
            return 'unknown';
        }
    }

    private function getHallStatusSummary($cinema): array
    {
        try {
            $halls = $cinema->halls;
            
            $summary = [
                'available' => 0,
                'occupied' => 0,
                'cleaning' => 0,
                'maintenance' => 0,
                'total' => $halls->count()
            ];
            
            foreach ($halls as $hall) {
                $status = $hall->real_time_status ?? 'available';
                if (isset($summary[$status])) {
                    $summary[$status]++;
                }
            }
            
            return $summary;
        } catch (\Exception $e) {
            // Return default summary if there's an error
            return [
                'available' => 0,
                'occupied' => 0,
                'cleaning' => 0,
                'maintenance' => 0,
                'total' => 0
            ];
        }
    }
}