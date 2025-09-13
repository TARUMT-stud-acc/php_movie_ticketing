<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Showtime;
use App\Models\Hall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MovieManagementController extends Controller
{
    /**
     * SECURITY: SQL Injection Prevention
     * Always use parameterized queries and validate input types
     */
    private function validateId($id, $fieldName = 'ID')
    {
        if (!is_numeric($id) || $id <= 0) {
            throw new \InvalidArgumentException("Invalid {$fieldName}: must be a positive integer");
        }
        return (int)$id;
    }

    /**
     * SECURITY: XSS Prevention - Simple and effective input sanitization
     */
    private function sanitizeInput($input)
    {
        if (!is_string($input)) {
            return $input;
        }

        // Remove dangerous patterns
        $input = str_replace(['<script', '</script>', 'javascript:', 'on='], '', $input);
        
        // HTML encode
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        
        return trim($input);
    }

    /**
     * SECURITY: Validate search input against SQL injection
     */
    private function validateSearch($search)
    {
        if (empty($search)) {
            return '';
        }

        // Block dangerous SQL patterns
        $dangerous = ['union', 'select', 'insert', 'update', 'delete', 'drop', 'create', 'alter', '--', ';', '/*', '*/', 'xp_', 'sp_'];
        
        foreach ($dangerous as $pattern) {
            if (stripos($search, $pattern) !== false) {
                throw new \InvalidArgumentException('Invalid search input detected');
            }
        }

        if (strlen($search) > 100) {
            throw new \InvalidArgumentException('Search input too long');
        }

        return $this->sanitizeInput($search);
    }

    /**
     * SECURITY: Validate date input
     */
    private function validateDate($date)
    {
        if (empty($date)) {
            return Carbon::now()->toDateString();
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new \InvalidArgumentException('Invalid date format');
        }

        return $date;
    }

    /**
     * Display movie management dashboard
     */
    public function index(Request $request)
    {
        try {
            $selectedCinemaId = $request->input('cinema');
            if ($selectedCinemaId) {
                $selectedCinemaId = $this->validateId($selectedCinemaId, 'Cinema ID');
            }
            
            $selectedDate = $this->validateDate($request->input('date'));
            
            $selectedShowtimeId = $request->input('showtime');
            if ($selectedShowtimeId) {
                $selectedShowtimeId = $this->validateId($selectedShowtimeId, 'Showtime ID');
            }

            $cinemas = Cinema::orderBy('cinemaName')->get();
            $selectedCinemaId = $selectedCinemaId ?: $cinemas->first()->cinemaID;
            
            $movies = collect();
            $showtimes = collect();
            $selectedCinema = null;
            
            if ($selectedCinemaId) {
                $selectedCinema = Cinema::find($selectedCinemaId);
                
                $showtimes = Showtime::whereHas('hall', function($q) use ($selectedCinemaId) {
                    $q->where('cinemaID', $selectedCinemaId);
                })
                ->where('date', $selectedDate)
                ->with(['movie', 'hall'])
                ->orderBy('startTime')
                ->get();
                
                $movies = $this->getMoviesForCriteria($selectedCinemaId, $selectedDate, $selectedShowtimeId);
            }
            
            return view('admin.movie-management', compact(
                'cinemas', 
                'movies', 
                'showtimes',
                'selectedCinemaId', 
                'selectedDate',
                'selectedShowtimeId',
                'selectedCinema'
            ));
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get showtimes with security protection
     */
    public function getShowtimes(Request $request)
    {
        try {
            $cinemaId = $this->validateId($request->get('cinema_id'), 'Cinema ID');
            $date = $this->validateDate($request->get('date'));
            
            $showtimes = Showtime::whereHas('hall', function($q) use ($cinemaId) {
                $q->where('cinemaID', $cinemaId);
            })
            ->where('date', $date)
            ->with(['movie', 'hall'])
            ->orderBy('startTime')
            ->get()
            ->map(function($showtime) use ($date) {
                return [
                    'showtimeID' => $showtime->showtimeID,
                    'startTime' => Carbon::parse($showtime->startTime)->format('H:i'),
                    'endTime' => Carbon::parse($showtime->endTime)->format('H:i'),
                    'movie' => $this->sanitizeInput($showtime->movie->movieTitle),
                    'hall' => $this->sanitizeInput($showtime->hall->hallName),
                    'status' => $this->getShowtimeStatus($showtime, $date),
                    'display' => Carbon::parse($showtime->startTime)->format('H:i') . ' - ' . 
                               Carbon::parse($showtime->endTime)->format('H:i') . ' | ' .
                               $this->sanitizeInput($showtime->movie->movieTitle) . ' (' . 
                               $this->sanitizeInput($showtime->hall->hallName) . ')'
                ];
            });
        
            return response()->json([
                'success' => true,
                'data' => $showtimes
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get available halls with security protection
     */
    public function getHalls(Request $request)
    {
        try {
            $cinemaId = $this->validateId($request->get('cinema_id'), 'Cinema ID');
            
            $halls = Hall::where('cinemaID', $cinemaId)
                ->orderBy('hallName')
                ->get()
                ->map(function($hall) {
                    return [
                        'hallID' => $hall->hallID,
                        'hallName' => $this->sanitizeInput($hall->hallName),
                        'display' => $this->sanitizeInput($hall->hallName)
                    ];
                });
            
            return response()->json([
                'success' => true,
                'data' => $halls
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get movies with security protection
     */
    public function getMovies(Request $request)
    {
        try {
            $cinemaId = $this->validateId($request->get('cinema_id'), 'Cinema ID');
            $date = $this->validateDate($request->get('date'));
            
            $showtimeId = $request->get('showtime_id');
            if ($showtimeId) {
                $showtimeId = $this->validateId($showtimeId, 'Showtime ID');
            }
            
            $search = $this->validateSearch($request->get('search'));
            
            $movies = $this->getMoviesForCriteria($cinemaId, $date, $showtimeId, $search);
            
            return response()->json([
                'success' => true,
                'data' => $movies,
                'total' => $movies->count()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Show movie details with security protection
     */
    public function show($id, Request $request = null)
    {
        $request = $request ?: request();
        
        try {
            $movieId = $this->validateId($id, 'Movie ID');
            
            $cinemaId = $request->get('cinema_id');
            if ($cinemaId) {
                $cinemaId = $this->validateId($cinemaId, 'Cinema ID');
            }
            
            $date = $this->validateDate($request->get('date'));
            
            $movie = Movie::find($movieId);
            
            if (!$movie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Movie not found'
                ], 404);
            }
            
            $showtimesQuery = $movie->showtimes()->with(['cinema', 'hall']);
            
            if ($cinemaId) {
                $showtimesQuery->whereHas('hall', function($q) use ($cinemaId) {
                    $q->where('cinemaID', $cinemaId);
                });
            }
            
            if ($date) {
                $showtimesQuery->where('date', $date);
            }
            
            $showtimes = $showtimesQuery->orderBy('date', 'asc')
                                      ->orderBy('startTime', 'asc')
                                      ->get();
            
            $movieData = [
                'movieID' => $movie->movieID,
                'movieTitle' => $this->sanitizeInput($movie->movieTitle),
                'genre' => $this->sanitizeInput($movie->genre),
                'language' => $this->sanitizeInput($movie->language),
                'duration' => $movie->duration,
                'ratings' => $this->sanitizeInput($movie->ratings),
                'category' => $this->sanitizeInput($movie->category),
                'moviePoster' => $this->getMoviePosterUrl($movie->moviePoster),
                'description' => $this->sanitizeInput($movie->description),
                'status' => $this->getRealTimeMovieStatus($movie, $date),
                'showtimes' => $showtimes->map(function($showtime) use ($date) {
                    return [
                        'showtimeID' => $showtime->showtimeID,
                        'date' => Carbon::parse($showtime->date)->format('Y-m-d'),
                        'dateFormatted' => $showtime->date->format('M d, Y'),
                        'startTime' => $showtime->startTime->format('H:i'),
                        'endTime' => $showtime->endTime->format('H:i'),
                        'status' => $this->getShowtimeStatus($showtime, $date),
                        'cinema' => [
                            'cinemaID' => $showtime->cinema->cinemaID,
                            'cinemaName' => $this->sanitizeInput($showtime->cinema->cinemaName)
                        ],
                        'hall' => [
                            'hallID' => $showtime->hall->hallID,
                            'hallName' => $this->sanitizeInput($showtime->hall->hallName)
                        ]
                    ];
                }),
                'context' => [
                    'cinema_id' => $cinemaId,
                    'date' => $date,
                    'filtered' => !empty($cinemaId) || !empty($date)
                ]
            ];
            
            return response()->json([
                'success' => true,
                'data' => $movieData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Store a new movie with security protection
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'movieTitle' => 'required|string|max:255',
                'genre' => 'required|string|max:100',
                'language' => 'required|string|max:100',
                'duration' => 'required|integer|min:1|max:500',
                'ratings' => 'nullable|string|max:10',
                'category' => 'nullable|string|max:100',
                'moviePoster' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'description' => 'nullable|string|max:1000',
                'cinemaID' => 'required|integer|exists:cinemas,cinemaID',
                'hallID' => 'required|integer|exists:halls,hallID',
                'date' => 'required|date|after_or_equal:today',
                'startTime' => 'required|date_format:H:i'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $cinemaId = $this->validateId($request->cinemaID, 'Cinema ID');
            $hallId = $this->validateId($request->hallID, 'Hall ID');
            
            $hall = Hall::where('hallID', $hallId)->where('cinemaID', $cinemaId)->first();
            
            if (!$hall) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected hall does not belong to the selected cinema'
                ], 422);
            }

            $startTime = Carbon::createFromFormat('H:i', $request->startTime);
            $endTime = $startTime->copy()->addMinutes($request->duration);
            
            $conflict = Showtime::where('hallID', $hallId)
                ->where('date', $request->date)
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->whereBetween('startTime', [$startTime->format('H:i:s'), $endTime->format('H:i:s')])
                        ->orWhereBetween('endTime', [$startTime->format('H:i:s'), $endTime->format('H:i:s')])
                        ->orWhere(function ($q) use ($startTime, $endTime) {
                            $q->where('startTime', '<=', $startTime->format('H:i:s'))
                              ->where('endTime', '>=', $endTime->format('H:i:s'));
                        });
                })
                ->exists();

            if ($conflict) {
                return response()->json([
                    'success' => false,
                    'message' => 'Time slot conflicts with existing showtime. Please choose another time.'
                ], 422);
            }

            $movieData = [
                'movieTitle' => $this->sanitizeInput($request->movieTitle),
                'genre' => $this->sanitizeInput($request->genre),
                'language' => $this->sanitizeInput($request->language),
                'duration' => (int)$request->duration,
                'ratings' => $this->sanitizeInput($request->ratings),
                'category' => $this->sanitizeInput($request->category),
                'description' => $this->sanitizeInput($request->description),
            ];
            
            if ($request->hasFile('moviePoster')) {
                $file = $request->file('moviePoster');
                $filename = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '', $file->getClientOriginalName());
                
                $path = $file->storeAs('movies', $filename, 'public');
                $movieData['moviePoster'] = 'storage/' . $path;
            } else {
                $movieData['moviePoster'] = 'images/default-movie.jpg';
            }
            
            $movie = Movie::create($movieData);
            
            $showtime = Showtime::create([
                'movieID' => $movie->movieID,
                'hallID' => $hallId,
                'date' => $request->date,
                'startTime' => $startTime->format('H:i:s'),
                'endTime' => $endTime->format('H:i:s')
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Movie created successfully with showtime',
                'data' => [
                    'movie' => $movie,
                    'showtime' => $showtime
                ]
            ], 201);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update movie with security protection
     */
    public function update(Request $request, $id)
    {
        try {
            $movieId = $this->validateId($id, 'Movie ID');

            $validator = Validator::make($request->all(), [
                'movieTitle' => 'sometimes|required|string|max:255',
                'genre' => 'sometimes|required|string|max:100',
                'language' => 'sometimes|required|string|max:100',
                'duration' => 'sometimes|required|integer|min:1|max:500',
                'ratings' => 'nullable|string|max:10',
                'category' => 'nullable|string|max:100',
                'moviePoster' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'description' => 'nullable|string|max:1000'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $movie = Movie::find($movieId);
            
            if (!$movie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Movie not found'
                ], 404);
            }
            
            $data = $request->except(['moviePoster', '_method']);
            
            // Sanitize all text inputs
            foreach (['movieTitle', 'genre', 'language', 'ratings', 'category', 'description'] as $field) {
                if (isset($data[$field])) {
                    $data[$field] = $this->sanitizeInput($data[$field]);
                }
            }
            
            if ($request->hasFile('moviePoster')) {
                if ($movie->moviePoster && 
                    $movie->moviePoster !== 'images/default-movie.jpg' && 
                    Storage::disk('public')->exists(str_replace('storage/', '', $movie->moviePoster))) {
                    Storage::disk('public')->delete(str_replace('storage/', '', $movie->moviePoster));
                }
                
                $file = $request->file('moviePoster');
                $filename = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '', $file->getClientOriginalName());
                $path = $file->storeAs('movies', $filename, 'public');
                $data['moviePoster'] = 'storage/' . $path;
            }
            
            $movie->update($data);
            
            return response()->json([
                'success' => true,
                'message' => 'Movie updated successfully',
                'data' => $movie
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete movie with security protection
     */
    public function destroy($id, Request $request = null)
    {
        $request = $request ?: request();
        
        try {
            $movieId = $this->validateId($id, 'Movie ID');

            $movie = Movie::find($movieId);
            
            if (!$movie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Movie not found'
                ], 404);
            }
            
            DB::beginTransaction();
            
            try {
                $showtimes = Showtime::where('movieID', $movieId)->get();
                
                foreach ($showtimes as $showtime) {
                    DB::table('seat_schedules')->where('showtimeID', $showtime->showtimeID)->delete();
                }
                
                Showtime::where('movieID', $movieId)->delete();
                
                if ($movie->moviePoster && 
                    $movie->moviePoster !== 'images/default-movie.jpg' && 
                    Storage::disk('public')->exists(str_replace('storage/', '', $movie->moviePoster))) {
                    Storage::disk('public')->delete(str_replace('storage/', '', $movie->moviePoster));
                }
                
                $movie->delete();
                
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Movie and all related data deleted successfully'
                ]);
                
            } catch (\Exception $e) {
                DB::rollback();
                throw $e;
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check for time conflicts with security protection
     */
    public function checkTimeConflict(Request $request)
    {
        try {
            $hallId = $this->validateId($request->get('hallID'), 'Hall ID');
            $date = $this->validateDate($request->get('date'));
            $startTime = $request->get('startTime');
            $duration = $request->get('duration');
            $excludeShowtimeId = $request->get('excludeShowtimeId');
            
            if (!$startTime || !$duration) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required parameters'
                ], 400);
            }
            
            if (!preg_match('/^\d{2}:\d{2}$/', $startTime)) {
                throw new \InvalidArgumentException('Invalid time format');
            }
            
            if (!is_numeric($duration) || $duration <= 0 || $duration > 500) {
                throw new \InvalidArgumentException('Invalid duration');
            }
            
            if ($excludeShowtimeId) {
                $excludeShowtimeId = $this->validateId($excludeShowtimeId, 'Exclude Showtime ID');
            }
            
            $startTimeObj = Carbon::createFromFormat('H:i', $startTime);
            $endTimeObj = $startTimeObj->copy()->addMinutes((int)$duration);
            
            $conflictQuery = Showtime::where('hallID', $hallId)
                ->where('date', $date);
                
            if ($excludeShowtimeId) {
                $conflictQuery->where('showtimeID', '!=', $excludeShowtimeId);
            }
            
            $conflicts = $conflictQuery->get()
                ->filter(function($showtime) use ($startTimeObj, $endTimeObj) {
                    $showStart = Carbon::parse($showtime->startTime);
                    $showEnd = Carbon::parse($showtime->endTime);
                    
                    return $startTimeObj->between($showStart, $showEnd) ||
                        $endTimeObj->between($showStart, $showEnd) ||
                        ($startTimeObj->lessThanOrEqualTo($showStart) && $endTimeObj->greaterThanOrEqualTo($showEnd));
                });
            
            $hasConflict = $conflicts->isNotEmpty();
            
            return response()->json([
                'success' => true,
                'hasConflict' => $hasConflict,
                'endTime' => $endTimeObj->format('H:i'),
                'message' => $hasConflict ? 'Time slot conflicts with existing showtime' : 'Time slot is available'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Helper methods
    
    private function getMoviesForCriteria($cinemaId, $date, $showtimeId = null, $search = null)
    {
        if (!$cinemaId || !$date) {
            return collect();
        }

        if ($showtimeId) {
            $showtime = Showtime::with('movie')->find($showtimeId);
            if ($showtime) {
                $query = Movie::where('movieID', $showtime->movieID);
            } else {
                return collect();
            }
        } else {
            $query = Movie::whereHas('showtimes', function($q) use ($cinemaId, $date) {
                $q->whereHas('hall', function($hallQuery) use ($cinemaId) {
                    $hallQuery->where('cinemaID', $cinemaId);
                })->where('date', $date);
            });
        }

        if ($search) {
            $query->where('movieTitle', 'LIKE', '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%');
        }

        $movies = $query->with(['showtimes' => function($q) use ($cinemaId, $date) {
            $q->whereHas('hall', function($hallQuery) use ($cinemaId) {
                $hallQuery->where('cinemaID', $cinemaId);
            })->where('date', $date)
            ->with(['hall', 'cinema']);
        }])->get(); 

        return $movies->map(function($movie) use ($date) {
            return [
                'movieID' => $movie->movieID,
                'movieTitle' => $this->sanitizeInput($movie->movieTitle),
                'genre' => $this->sanitizeInput($movie->genre),
                'language' => $this->sanitizeInput($movie->language),
                'duration' => $movie->duration,
                'ratings' => $this->sanitizeInput($movie->ratings),
                'category' => $this->sanitizeInput($movie->category),
                'moviePoster' => $this->getMoviePosterUrl($movie->moviePoster),
                'description' => $this->sanitizeInput($movie->description),
                'status' => $this->getRealTimeMovieStatus($movie, $date),
                'showtimes' => $movie->showtimes->map(function($showtime) use ($date) {
                    return [
                        'showtimeID' => $showtime->showtimeID,
                        'startTime' => $showtime->startTime,
                        'endTime' => $showtime->endTime,
                        'hall' => $this->sanitizeInput($showtime->hall ? $showtime->hall->hallName : 'N/A'),
                        'state' => [
                            'status' => $this->getShowtimeStatus($showtime, $date),
                            'display_name' => $this->getShowtimeStatus($showtime, $date)
                        ]
                    ];
                })
            ];
        });
    }

    private function getMoviePosterUrl($posterPath)
    {
        if (!$posterPath) {
            return asset('images/default-movie.jpg');
        }
        
        if (str_starts_with($posterPath, 'http')) {
            return $posterPath;
        }
        
        return asset($posterPath);
    }

    private function getRealTimeMovieStatus($movie, $date = null): string
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $currentDate = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        
        if ($date) {
            $checkDate = Carbon::parse($date, 'Asia/Kuala_Lumpur')->format('Y-m-d');
            
            if ($checkDate < $currentDate) {
                return 'Ended';
            }
            
            if ($checkDate > $currentDate) {
                return 'Upcoming';
            }
        } else {
            $checkDate = $currentDate;
        }
        
        $todayShowtimes = $movie->showtimes()
            ->where('date', $checkDate)
            ->orderBy('startTime')
            ->get();
        
        if ($todayShowtimes->isEmpty()) {
            $hasFutureShowtimes = $movie->showtimes()
                ->where('date', '>', $checkDate)
                ->exists();
            return $hasFutureShowtimes ? 'Upcoming' : 'Ended';
        }
        
        foreach ($todayShowtimes as $showtime) {
            $startTime = $showtime->startTime instanceof Carbon ? 
                         $showtime->startTime->format('H:i:s') : 
                         $showtime->startTime;
            $endTime = $showtime->endTime instanceof Carbon ? 
                       $showtime->endTime->format('H:i:s') : 
                       $showtime->endTime;
            
            if ($currentTime >= $startTime && $currentTime < $endTime) {
                return 'On Show';
            }
        }
        
        $hasFutureShowtimesToday = $todayShowtimes->filter(function($showtime) use ($currentTime) {
            $startTime = $showtime->startTime instanceof Carbon ? 
                         $showtime->startTime->format('H:i:s') : 
                         $showtime->startTime;
            return $currentTime < $startTime;
        })->isNotEmpty();
        
        if ($hasFutureShowtimesToday) {
            return 'Upcoming';
        }
        
        $hasFutureShowtimes = $movie->showtimes()
            ->where('date', '>', $checkDate)
            ->exists();
        
        return $hasFutureShowtimes ? 'Upcoming' : 'Ended';
    }

    private function getShowtimeStatus($showtime, $contextDate = null): string
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $currentDate = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        
        $showtimeDate = Carbon::parse($showtime->date)->format('Y-m-d');
        
        if ($contextDate) {
            $contextDate = Carbon::parse($contextDate)->format('Y-m-d');
            
            if ($showtimeDate < $contextDate) {
                return 'ended';
            }
            
            if ($showtimeDate > $contextDate) {
                return 'upcoming';
            }
            
            if ($contextDate < $currentDate) {
                return 'ended';
            }
            
            if ($contextDate > $currentDate) {
                return 'upcoming';
            }
        }
        
        if ($showtimeDate < $currentDate) {
            return 'ended';
        }
        
        if ($showtimeDate > $currentDate) {
            return 'upcoming';
        }
        
        $startTime = $showtime->startTime instanceof Carbon ? 
                     $showtime->startTime->format('H:i:s') : 
                     $showtime->startTime;
        $endTime = $showtime->endTime instanceof Carbon ? 
                   $showtime->endTime->format('H:i:s') : 
                   $showtime->endTime;
        
        if ($currentTime < $startTime) {
            return 'upcoming';
        } elseif ($currentTime >= $startTime && $currentTime < $endTime) {
            return 'playing';
        } else {
            return 'ended';
        }
    }
}