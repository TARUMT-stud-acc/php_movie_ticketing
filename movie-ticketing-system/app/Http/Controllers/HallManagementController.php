<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\HallCompositeManager;
use App\Services\CinemaCompositeManager;
use App\Services\Commands\MovieCommandInvoker;
use App\Services\Commands\CreateMovieCommand;
use App\Models\Cinema;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\Showtime;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class HallManagementController extends Controller
{
    protected $hallManager;
    protected $cinemaManager;
    protected $commandInvoker;

    public function __construct(
        HallCompositeManager $hallManager,
        CinemaCompositeManager $cinemaManager,
        MovieCommandInvoker $commandInvoker
    ) {
        $this->hallManager = $hallManager;
        $this->cinemaManager = $cinemaManager;
        $this->commandInvoker = $commandInvoker;
    }

    /**
     * Display hall management dashboard for selected date
     */
    public function index(Request $request)
    {
        // Get all cinemas
        $cinemas = Cinema::all();
        
        // Get selected cinema ID (default to first cinema if not specified)
        $selectedCinemaId = $request->get('cinema', $cinemas->first()->cinemaID ?? 1);
        
        // Get selected date (default to today)
        $selectedDate = $request->get('date', Carbon::now('Asia/Kuala_Lumpur')->toDateString());
        
        // Validate date is within allowed range (past 30 days to future 30 days)
        $minDate = Carbon::now('Asia/Kuala_Lumpur')->subDays(30)->toDateString();
        $maxDate = Carbon::now('Asia/Kuala_Lumpur')->addDays(30)->toDateString();
        
        if ($selectedDate < $minDate || $selectedDate > $maxDate) {
            $selectedDate = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        }
        
        // Get halls for selected cinema - PURE PHP LOGIC
        $halls = Hall::where('cinemaID', $selectedCinemaId)->get();
        
        // Calculate status for each hall - BACKEND LOGIC ONLY
        foreach ($halls as $hall) {
            $hall->calculated_status = $this->calculateHallStatusForDate($hall, $selectedDate);
            $hall->calculated_notes = $this->calculateHallNotesForDate($hall, $selectedDate);
            
            // Get showtimes for this specific date
            $hall->showtimes_for_date = Showtime::where('hallID', $hall->hallID)
                ->where('date', $selectedDate)
                ->with('movie')
                ->orderBy('startTime')
                ->get();
        }
        
        // Get showtimes for the selected date - organized by hall
        $dateShowtimes = [];
        $currentShowtimes = [];
        
        foreach ($halls as $hall) {
            if ($hall->showtimes_for_date->count() > 0) {
                $dateShowtimes[$hall->hallID] = $hall->showtimes_for_date;
            }
            
            // Get current showtime for today only
            if ($selectedDate === Carbon::now('Asia/Kuala_Lumpur')->toDateString()) {
                $currentShowtime = $this->getCurrentShowtime($hall->hallID, $selectedDate);
                if ($currentShowtime) {
                    $currentShowtimes[$hall->hallID] = $currentShowtime;
                }
            }
        }

        // Get all movies for assign movie feature
        $movies = Movie::all();
        
        return view('admin.hall-management', compact(
            'cinemas', 
            'selectedCinemaId', 
            'selectedDate',
            'halls', 
            'currentShowtimes',
            'dateShowtimes',
            'minDate',
            'maxDate',
            'movies'
        ));
    }

    /**
     * BACKEND LOGIC: Calculate hall status for specific date
     */
    private function calculateHallStatusForDate($hall, $date)
    {
        $selectedDate = Carbon::parse($date, 'Asia/Kuala_Lumpur');
        $today = Carbon::now('Asia/Kuala_Lumpur');
        $todayString = $today->toDateString();
        
        // For TODAY - use real-time status calculation
        if ($date === $todayString) {
            // Check maintenance first
            if ($hall->hallStatus === 'maintenance') {
                return 'maintenance';
            }
            
            $currentTime = $today->toTimeString();
            
            // Check if currently showing
            $isCurrentlyShowing = Showtime::where('hallID', $hall->hallID)
                ->where('date', $date)
                ->whereTime('startTime', '<=', $currentTime)
                ->whereTime('endTime', '>', $currentTime)
                ->exists();
                
            if ($isCurrentlyShowing) {
                return 'occupied';
            }
            
            // Check if cleaning (30 minutes after show ended)
            $thirtyMinutesAgo = $today->copy()->subMinutes(30)->toTimeString();
            $wasRecentlyShowing = Showtime::where('hallID', $hall->hallID)
                ->where('date', $date)
                ->whereTime('endTime', '>', $thirtyMinutesAgo)
                ->whereTime('endTime', '<=', $currentTime)
                ->exists();
                
            if ($wasRecentlyShowing) {
                return 'cleaning';
            }
            
            return 'available';
        }
        
        // For PAST dates
        if ($selectedDate->isPast()) {
            return 'past-date';
        }
        
        // For FUTURE dates - FIXED LOGIC
        if ($selectedDate->isFuture()) {
            // Check maintenance status first
            if ($hall->hallStatus === 'maintenance') {
                return 'maintenance';
            }
            
            // For future dates, halls are ALWAYS available regardless of scheduled movies
            // Movies are scheduled but not "occupied" until the actual date
            return 'available';
        }
        
        return 'available';
    }

    /**
     * BACKEND LOGIC: Calculate hall notes for specific date
     */
    private function calculateHallNotesForDate($hall, $date)
    {
        $selectedDate = Carbon::parse($date, 'Asia/Kuala_Lumpur');
        $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        
        // Get showtimes for this date
        $showtimes = Showtime::where('hallID', $hall->hallID)
            ->where('date', $date)
            ->with('movie')
            ->count();
        
        // For past dates
        if ($selectedDate->isPast() && $date !== $today) {
            return $showtimes > 0 ? "{$showtimes} shows were scheduled" : 'No shows were scheduled';
        }
        
        // For today
        if ($date === $today) {
            return $hall->real_time_notes ?? 'Available for booking';
        }
        
        // For future dates
        if ($selectedDate->isFuture()) {
            if ($hall->hallStatus === 'maintenance') {
                return 'Scheduled maintenance';
            }
            return $showtimes > 0 ? "Scheduled: {$showtimes} shows" : 'No shows scheduled';
        }
        
        return $hall->hallNotes ?? 'Available for booking';
    }

    /**
     * BACKEND LOGIC: Get current showtime for today
     */
    private function getCurrentShowtime($hallId, $date)
    {
        $now = Carbon::now('Asia/Kuala_Lumpur');
        $currentTime = $now->toTimeString();
        
        return Showtime::where('hallID', $hallId)
            ->where('date', $date)
            ->whereTime('startTime', '<=', $currentTime)
            ->whereTime('endTime', '>', $currentTime)
            ->with('movie')
            ->first();
    }
    
    /**
     * Get hall details with current status
     */
    public function show($hallId)
    {
        $hall = Hall::with('cinema')->findOrFail($hallId);
        $selectedDate = request()->get('date', Carbon::now('Asia/Kuala_Lumpur')->toDateString());
        
        // Get showtimes for selected date
        $showtimes = Showtime::where('hallID', $hallId)
            ->where('date', $selectedDate)
            ->with('movie')
            ->orderBy('startTime')
            ->get()
            ->map(function ($showtime) {
                // Convert 24-hour format to 12-hour format with AM/PM
                $startTime = Carbon::parse($showtime->startTime)->format('g:i A');
                $endTime = Carbon::parse($showtime->endTime)->format('g:i A');
                
                return [
                    'showtimeID' => $showtime->showtimeID,
                    'startTime' => $startTime,
                    'endTime' => $endTime,
                    'startTime24' => substr($showtime->startTime, 0, 5), // For time input (24-hour format)
                    'movie' => [
                        'movieID' => $showtime->movie->movieID,
                        'movieTitle' => $showtime->movie->movieTitle,
                        'duration' => $showtime->movie->duration,
                        'genre' => $showtime->movie->genre
                    ]
                ];
            });
        
        // Determine what actions are allowed based on date and current status
        $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
        $isToday = $selectedDate === $today;
        $isFuture = Carbon::parse($selectedDate, 'Asia/Kuala_Lumpur')->isFuture();
        $currentStatus = $this->calculateHallStatusForDate($hall, $selectedDate);
        
        $canChangeMaintenance = false;
        $canEditShowtimes = false;
        $canRemoveMovies = false;
        $availableStatuses = [];
        
        // TODAY: Only allow available halls to go to maintenance
        if ($isToday) {
            if ($currentStatus === 'available') {
                $canChangeMaintenance = true;
                $availableStatuses = ['maintenance'];
            } elseif ($hall->hallStatus === 'maintenance') {
                $canChangeMaintenance = true;
                $availableStatuses = ['available'];
            }
        }
        
        // FUTURE: Allow maintenance, showtime editing, and movie removal
        if ($isFuture) {
            $canChangeMaintenance = true;
            $canEditShowtimes = true;
            $canRemoveMovies = true; // Allow movie removal for future dates
            
            if ($hall->hallStatus === 'maintenance') {
                $availableStatuses = ['available'];
            } else {
                $availableStatuses = ['maintenance'];
            }
        }
        
        return response()->json([
            'hallID' => $hall->hallID,
            'hallName' => $hall->hallName,
            'hallStatus' => $hall->hallStatus,
            'currentStatus' => $currentStatus,
            'hallNotes' => $hall->hallNotes,
            'cinemaID' => $hall->cinemaID,
            'cinemaName' => $hall->cinema->cinemaName,
            'showtimes' => $showtimes,
            'canChangeMaintenance' => $canChangeMaintenance,
            'canEditShowtimes' => $canEditShowtimes,
            'canRemoveMovies' => $canRemoveMovies,
            'availableStatuses' => $availableStatuses,
            'isToday' => $isToday,
            'isFuture' => $isFuture,
            'selectedDate' => $selectedDate
        ]);
    }
    
    /**
     * Store a new hall
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cinemaID' => 'required|exists:cinemas,cinemaID',
            'hallName' => 'required|string|max:255',
            'hallNotes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }
        
        try {
            // Check for duplicate hall name in same cinema
            $exists = Hall::where('cinemaID', $request->cinemaID)
                ->where('hallName', $request->hallName)
                ->exists();
                
            if ($exists) {
                throw new \Exception('A hall with this name already exists in this cinema.');
            }
            
            $hall = Hall::create([
                'cinemaID' => $request->cinemaID,
                'hallName' => $request->hallName,
                'hallStatus' => 'available',
                'hallNotes' => $request->hallNotes ?? '',
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Hall created successfully',
                'hall' => $hall
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Update hall with proper status handling and showtime management
     */
    public function update(Request $request, $hallId)
    {
        $validator = Validator::make($request->all(), [
            'hallName' => 'required|string|max:255',
            'hallNotes' => 'nullable|string',
            'hallStatus' => 'nullable|in:available,maintenance',
            'showtimeUpdates' => 'nullable|array',
            'showtimeUpdates.*.showtimeID' => 'required_with:showtimeUpdates|exists:showtimes,showtimeID',
            'showtimeUpdates.*.startTime' => 'required_with:showtimeUpdates|date_format:H:i',
            'removeShowtimes' => 'nullable|array',
            'removeShowtimes.*' => 'exists:showtimes,showtimeID'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }
        
        try {
            DB::beginTransaction();
            
            $hall = Hall::findOrFail($hallId);
            $selectedDate = $request->get('date', Carbon::now('Asia/Kuala_Lumpur')->toDateString());
            
            // FIXED: Handle movie removal for future dates FIRST - ACTUAL DELETION
            if ($request->has('removeShowtimes') && !empty($request->removeShowtimes)) {
                $isFuture = Carbon::parse($selectedDate, 'Asia/Kuala_Lumpur')->isFuture();
                
                if ($isFuture) {
                    // DELETE showtimes from database FIRST
                    $deletedCount = Showtime::whereIn('showtimeID', $request->removeShowtimes)
                        ->where('hallID', $hallId)
                        ->where('date', $selectedDate)
                        ->delete();
                        
                    if ($deletedCount === 0) {
                        throw new \Exception('No showtimes were found to delete.');
                    }
                }
            }
            
            // Handle showtime updates for future dates
            if ($request->has('showtimeUpdates') && !empty($request->showtimeUpdates)) {
                $isFuture = Carbon::parse($selectedDate, 'Asia/Kuala_Lumpur')->isFuture();
                
                if ($isFuture) {
                    foreach ($request->showtimeUpdates as $update) {
                        $showtime = Showtime::with('movie')->find($update['showtimeID']);
                        if ($showtime && $showtime->hallID == $hallId) {
                            // Calculate new end time
                            $startTime = Carbon::createFromFormat('H:i', $update['startTime']);
                            $endTime = $startTime->copy()->addMinutes($showtime->movie->duration);
                            
                            // Check for conflicts (exclude current showtime)
                            if (!$this->hasTimeConflict($hallId, $showtime->date, $update['startTime'] . ':00', $endTime->format('H:i:s'), $showtime->showtimeID)) {
                                $showtime->update([
                                    'startTime' => $update['startTime'] . ':00',
                                    'endTime' => $endTime->format('H:i:s')
                                ]);
                            } else {
                                throw new \Exception('Time conflict detected for ' . $showtime->movie->movieTitle);
                            }
                        }
                    }
                }
            }
            
            // Update basic hall information - ENSURE hallStatus is never NULL
            $updateData = [
                'hallName' => $request->hallName,
                'hallNotes' => $request->hallNotes ?? '', // Ensure notes is never null
            ];
            
            // Handle status update with proper validation - ENSURE STATUS IS NEVER NULL
            if ($request->has('hallStatus') && !empty($request->hallStatus)) {
                $currentStatus = $this->calculateHallStatusForDate($hall, $selectedDate);
                $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
                
                if ($selectedDate === $today) {
                    // Today: only available halls can go to maintenance
                    if ($currentStatus === 'available' && $request->hallStatus === 'maintenance') {
                        $updateData['hallStatus'] = 'maintenance';
                    } elseif ($hall->hallStatus === 'maintenance' && $request->hallStatus === 'available') {
                        $updateData['hallStatus'] = 'available';
                    }
                    // If no valid change, keep existing status
                    else {
                        $updateData['hallStatus'] = $hall->hallStatus ?? 'available';
                    }
                } elseif (Carbon::parse($selectedDate, 'Asia/Kuala_Lumpur')->isFuture()) {
                    // Future: allow maintenance changes
                    $updateData['hallStatus'] = $request->hallStatus;
                } else {
                    // Default: maintain current status
                    $updateData['hallStatus'] = $hall->hallStatus ?? 'available';
                }
            } else {
                // Ensure status is never null - keep current or default to available
                $updateData['hallStatus'] = $hall->hallStatus ?? 'available';
            }
            
            // Update hall with safe data
            $hall->update($updateData);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Hall updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Delete hall
     */
    public function destroy($hallId)
    {
        try {
            $hall = Hall::findOrFail($hallId);
            
            // Check for future showtimes
            $hasFutureShowtimes = Showtime::where('hallID', $hallId)
                ->where('date', '>=', Carbon::now('Asia/Kuala_Lumpur')->toDateString())
                ->exists();
                
            if ($hasFutureShowtimes) {
                throw new \Exception('Cannot delete hall with scheduled showtimes.');
            }
            
            $hall->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Hall deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * FIXED: Check time conflict - Enhanced with better error handling
     */
    public function checkConflict(Request $request)
    {
        try {
            $request->validate([
                'hallID' => 'required|integer',
                'date' => 'required|date',
                'startTime' => 'required|string',
                'duration' => 'required|integer'
            ]);
            
            $startTime = $request->startTime . ':00';
            $endTime = Carbon::createFromFormat('H:i', $request->startTime)
                ->addMinutes($request->duration)
                ->format('H:i:s');
            
            $hasConflict = $this->hasTimeConflict(
                $request->hallID,
                $request->date,
                $startTime,
                $endTime
            );
            
            return response()->json([
                'hasConflict' => $hasConflict,
                'message' => $hasConflict ? 'Time slot conflicts with existing showtime' : 'No conflict found'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'hasConflict' => false,
                'message' => 'Error checking conflict: ' . $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * BACKEND LOGIC: Check for time conflicts
     */
    private function hasTimeConflict($hallId, $date, $startTime, $endTime, $excludeShowtimeId = null)
    {
        $query = Showtime::where('hallID', $hallId)
            ->where('date', $date);
            
        if ($excludeShowtimeId) {
            $query->where('showtimeID', '!=', $excludeShowtimeId);
        }
        
        return $query->where(function($q) use ($startTime, $endTime) {
            $q->where('startTime', '<', $endTime)
              ->where('endTime', '>', $startTime);
        })->exists();
    }
    
    /**
     * FIXED: Assign movie to hall - Enhanced with better conflict handling
     */
    public function assignMovie(Request $request, $hallId)
    {
        $validator = Validator::make($request->all(), [
            'movieID' => 'required|exists:movies,movieID',
            'date' => 'required|date|after_or_equal:today',
            'startTime' => 'required|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }
        
        try {
            DB::beginTransaction();
            
            $hall = Hall::findOrFail($hallId);
            $movie = Movie::findOrFail($request->movieID);
            
            // Ensure date is future
            if (Carbon::parse($request->date)->isPast()) {
                throw new \Exception('Cannot assign movies to past dates');
            }
            
            // Calculate end time
            $startTime = Carbon::createFromFormat('H:i', $request->startTime);
            $endTime = $startTime->copy()->addMinutes($movie->duration);
            
            // Check for conflicts - Single conflict check to prevent duplicate notifications
            if ($this->hasTimeConflict($hallId, $request->date, $request->startTime . ':00', $endTime->format('H:i:s'))) {
                throw new \Exception('Time slot conflicts with existing showtime');
            }
            
            // Create showtime
            $showtime = Showtime::create([
                'movieID' => $request->movieID,
                'hallID' => $hallId,
                'date' => $request->date,
                'startTime' => $request->startTime . ':00',
                'endTime' => $endTime->format('H:i:s'),
            ]);
            
            // Update hall notes if provided
            if ($request->notes) {
                $hall->update(['hallNotes' => $request->notes]);
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Movie assigned successfully',
                'showtime' => $showtime
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Remove movie from hall for future dates
     */
    public function removeMovie(Request $request, $hallId, $showtimeId)
    {
        try {
            $showtime = Showtime::where('showtimeID', $showtimeId)
                ->where('hallID', $hallId)
                ->first();
            
            if (!$showtime) {
                throw new \Exception('Showtime not found');
            }
            
            // Only allow removal for future dates
            if (Carbon::parse($showtime->date)->isPast()) {
                throw new \Exception('Cannot remove movies from past dates');
            }
            
            $showtime->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Movie removed successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Get real-time hall status for AJAX updates - BACKEND LOGIC ONLY
     */
    public function getHallStatus(Request $request)
    {
        $cinemaId = $request->get('cinema');
        $date = $request->get('date', Carbon::now('Asia/Kuala_Lumpur')->toDateString());
        
        $query = Hall::with('cinema');
        
        if ($cinemaId) {
            $query->where('cinemaID', $cinemaId);
        }
        
        $halls = $query->get();
        
        $data = $halls->groupBy('cinemaID')->map(function ($cinemaHalls, $cinemaId) use ($date) {
            $cinema = $cinemaHalls->first()->cinema;
            
            $hallData = $cinemaHalls->map(function ($hall) use ($date) {
                return [
                    'hallID' => $hall->hallID,
                    'hallName' => $hall->hallName,
                    'status' => $this->calculateHallStatusForDate($hall, $date),
                    'notes' => $this->calculateHallNotesForDate($hall, $date)
                ];
            });
            
            return [
                'cinemaID' => $cinema->cinemaID,
                'cinemaName' => $cinema->cinemaName,
                'halls' => $hallData,
            ];
        })->values();
        
        return response()->json($data);
    }
}