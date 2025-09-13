<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Cinema;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\SeatSchedule;
use App\Services\Composite\HallComposite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SeatManagementController extends Controller
{
    public function index(Request $request)
    {
        // Get parameters from request or URL
        $cinemaId = $request->input('cinema');
        $showtimeId = $request->input('showtime');
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));

        // Get cinemas for dropdown
        $cinemas = Cinema::orderByRaw("FIELD(cinemaName, 'Setapak Central Cinema', 'Sunway Pyramid Cinema', 'Mid Valley Cinema', 'Pavilion KL Cinema')")->get();
        
        // Get selected cinema (default to first)
        $selectedCinema = $cinemaId ? Cinema::find($cinemaId) : $cinemas->first();
        
        // Calculate date context variables
        $selectedDate = Carbon::parse($date);
        $today = Carbon::now('Asia/Kuala_Lumpur');
        $isPastDate = $selectedDate->isPast() && !$selectedDate->isToday();
        $isToday = $selectedDate->isToday();
        $isFutureDate = $selectedDate->isFuture();
        
        // Initialize variables
        $showtimes = collect();
        $selectedShowtime = null;
        $movie = null;
        $hall = null;
        $seats = [];
        $seatStatistics = [
            'total' => 0,
            'available' => 0,
            'reserved' => 0,
            'in_progress' => 0,
            'disabled' => 0
        ];

        if ($selectedCinema && $date) {
            // Get showtimes for selected cinema and date
        $showtimes = Showtime::whereHas('hall', function($q) use ($selectedCinema) {
                $q->where('cinemaID', $selectedCinema->cinemaID);
            })
            ->whereDate('date', $date)
            ->with(['movie', 'hall'])
            ->orderBy('startTime')
            ->get();

            // For future dates, don't maintain previous selection if no showtimes exist
            if ($isFutureDate && $showtimes->count() === 0) {
                // Reset selection for future dates with no showtimes
                $selectedShowtime = null;
                $movie = null;
                $hall = null;
                $seats = [];
            } else {
                // Get selected showtime only if showtimes exist
                if ($showtimeId && $showtimes->count() > 0) {
                    $selectedShowtime = $showtimes->where('showtimeID', $showtimeId)->first();
                    // If the requested showtime doesn't exist for this date, select first available
                    if (!$selectedShowtime) {
                        $selectedShowtime = $showtimes->first();
                    }
                } elseif ($showtimes->count() > 0) {
                    $selectedShowtime = $showtimes->first();
                }

                // Load seat management data if showtime is selected
                if ($selectedShowtime) {
                    $movie = $selectedShowtime->movie;
                    $hall = $selectedShowtime->hall;
                    
                    // Handle seat status initialization based on date type
                    $this->initializeSeatStatusByDate($selectedShowtime, $date, $isPastDate, $isToday, $isFutureDate);
                    
                    // Create hall composite for seat management
                    $hallComposite = new HallComposite($hall, $selectedShowtime->showtimeID);
                    
                    // Clean up expired locks for today's showtimes
                    if ($isToday) {
                        $hallComposite->cleanupExpiredLocks();
                    }
                    
                    // Get seat info and organize by rows
                    $seatInfo = $hallComposite->getSeatInfo();
                    $seatStatistics = [
                        'total' => $seatInfo['totalSeats'],
                        'available' => $seatInfo['availableSeats'],
                        'reserved' => $seatInfo['reservedSeats'],
                        'in_progress' => $seatInfo['lockedSeats'],
                        'disabled' => $seatInfo['disabledSeats']
                    ];
                    
                    // Organize seats by rows for display
                    $seats = [];
                    foreach ($seatInfo['rows'] as $rowInfo) {
                        $seats[$rowInfo['rowLetter']] = $rowInfo['seats'];
                    }
                }
            }
        }

        return view('admin.seat-management', compact(
            'cinemas',
            'showtimes',
            'selectedCinema',
            'selectedShowtime',
            'movie',
            'hall',
            'seats',
            'seatStatistics',
            'date',
            'isPastDate',
            'isToday',
            'isFutureDate'
        ));
    }

    /**
     * Initialize seat status based on date type
     */
    private function initializeSeatStatusByDate($showtime, $date, $isPastDate, $isToday, $isFutureDate)
    {
        $seats = Seat::where('hallID', $showtime->hallID)->get();
        
        foreach ($seats as $seat) {
            $seatSchedule = SeatSchedule::where('seatID', $seat->seatID)
                ->where('showtimeID', $showtime->showtimeID)
                ->first();
            
            if (!$seatSchedule) {
                // Create seat schedule based on date type
                if ($isFutureDate) {
                    // Future dates: Default to available
                    SeatSchedule::create([
                        'seatID' => $seat->seatID,
                        'showtimeID' => $showtime->showtimeID,
                        'status' => 'available'
                    ]);
                } elseif ($isToday) {
                    // Today: Default to available, will be updated real-time
                    SeatSchedule::create([
                        'seatID' => $seat->seatID,
                        'showtimeID' => $showtime->showtimeID,
                        'status' => 'available'
                    ]);
                } elseif ($isPastDate) {
                    // Past dates: Keep existing or set to available
                    SeatSchedule::create([
                        'seatID' => $seat->seatID,
                        'showtimeID' => $showtime->showtimeID,
                        'status' => 'available'
                    ]);
                }
            } else {
                // Update existing schedule based on date type
                if ($isFutureDate) {
                    // Reset future dates to available
                    $seatSchedule->update([
                        'status' => 'available',
                        'lockedAt' => null,
                        'lockedBy' => null
                    ]);
                } elseif ($isToday) {
                    // For today, only reset locked seats to available if expired
                    if ($seatSchedule->status === 'locked' && $seatSchedule->lockedAt) {
                        $lockedTime = Carbon::parse($seatSchedule->lockedAt);
                        $now = Carbon::now('Asia/Kuala_Lumpur');
                        
                        if ($now->diffInMinutes($lockedTime) >= 5) {
                            $seatSchedule->update([
                                'status' => 'available',
                                'lockedAt' => null,
                                'lockedBy' => null
                            ]);
                        }
                    }
                } elseif ($isPastDate) {
                    // Past dates: Only allow available and reserved status
                    if (!in_array($seatSchedule->status, ['available', 'reserved'])) {
                        $seatSchedule->update(['status' => 'available']);
                    }
                }
            }
        }
    }

    /**
     * Update seat price for all seats in a hall
     */
    public function updateSeatPrice(Request $request)
    {
        $request->validate([
            'hallID' => 'required|exists:halls,hallID',
            'seatPrice' => 'required|numeric|min:0'
        ]);

        try {
            // Update all seats in the hall
            Seat::where('hallID', $request->hallID)
                ->update(['seatPrice' => $request->seatPrice]);

            return response()->json([
                'success' => true,
                'message' => 'Seat prices updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating seat prices: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add seats to a hall
     */
    public function addSeats(Request $request, $hallId)
    {
        $request->validate([
            'numSeats' => 'required|integer|min:1|max:20'
        ]);

        try {
            $hall = Hall::findOrFail($hallId);
            $showtimeId = $request->input('showtimeID');
            
            $hallComposite = new HallComposite($hall, $showtimeId);
            $newSeats = $hallComposite->addSeats($request->numSeats);

            return response()->json([
                'success' => true,
                'message' => count($newSeats) . ' seats added successfully',
                'data' => $newSeats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update seat status with date-based validation
     */
    public function updateSeatStatus(Request $request, $seatId)
    {
        $date = $request->input('date');
        $selectedDate = Carbon::parse($date);
        $today = Carbon::now('Asia/Kuala_Lumpur');
        $isPastDate = $selectedDate->isPast() && !$selectedDate->isToday();
        $isToday = $selectedDate->isToday();
        
        // Define allowed statuses based on date
        $allowedStatuses = [];
        if ($isPastDate) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot modify seat status for past dates'
            ], 422);
        } elseif ($isToday) {
            $allowedStatuses = ['available', 'disabled'];
        } else {
            $allowedStatuses = ['available', 'disabled'];
        }
        
        // Validate request
        $request->validate([
            'seatStatus' => 'required|in:' . implode(',', $allowedStatuses),
            'reason' => 'nullable|string|max:255'
        ]);

        try {
            $showtimeId = $request->input('showtimeID');
            
            if ($showtimeId) {
                // Update seat schedule status
                $seatSchedule = SeatSchedule::where('seatID', $seatId)
                    ->where('showtimeID', $showtimeId)
                    ->first();
                    
                if ($seatSchedule) {
                    $seatSchedule->update(['status' => $request->seatStatus]);
                } else {
                    // Create new seat schedule if doesn't exist
                    SeatSchedule::create([
                        'seatID' => $seatId,
                        'showtimeID' => $showtimeId,
                        'status' => $request->seatStatus
                    ]);
                }
            } else {
                // Update seat's default status
                $seat = Seat::findOrFail($seatId);
                $seat->update(['seatStatus' => $request->seatStatus]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Seat status updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating seat status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete seats from a hall - FIXED FOREIGN KEY CONSTRAINT
     */
    public function deleteSeats(Request $request, $hallId)
    {
        $request->validate([
            'numSeats' => 'required|integer|min:1',
            'reason' => 'required|string|max:255'
        ]);

        try {
            DB::beginTransaction();
            
            $hall = Hall::findOrFail($hallId);
            
            // Get seats to delete (last seats based on seat number)
            $seatsToDelete = Seat::where('hallID', $hallId)
                ->orderByDesc('seatID')
                ->limit($request->numSeats)
                ->get();

            $deletedSeats = [];
            
            foreach ($seatsToDelete as $seat) {
                // First delete all related seat schedules
                SeatSchedule::where('seatID', $seat->seatID)->delete();
                
                // Then delete the seat
                $deletedSeats[] = $seat->toArray();
                $seat->delete();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($deletedSeats) . ' seats deleted successfully',
                'data' => $deletedSeats
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error deleting seats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get real-time seat layout for a showtime
     */
    public function getSeatLayout(Request $request)
    {
        $showtimeId = $request->input('showtime_id');
        $hallId = $request->input('hall_id');

        if (!$showtimeId && !$hallId) {
            return response()->json([
                'success' => false,
                'message' => 'Either showtime_id or hall_id is required'
            ], 400);
        }

        try {
            if ($showtimeId) {
                $showtime = Showtime::with('hall')->findOrFail($showtimeId);
                $hall = $showtime->hall;
            } else {
                $hall = Hall::findOrFail($hallId);
                $showtimeId = null;
            }

            $hallComposite = new HallComposite($hall, $showtimeId);
            
            // Clean up expired locks for today's showtimes only
            $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
            if ($showtimeId && $showtime->date->format('Y-m-d') === $today) {
                $hallComposite->cleanupExpiredLocks();
            }
            
            $seatInfo = $hallComposite->getSeatInfo();

            return response()->json([
                'success' => true,
                'data' => $seatInfo,
                'timestamp' => Carbon::now('Asia/Kuala_Lumpur')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving seat layout: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lock seats for user (called from user module)
     */
    public function lockSeats(Request $request)
    {
        $request->validate([
            'showtime_id' => 'required|exists:showtimes,showtimeID',
            'seat_numbers' => 'required|array',
            'seat_numbers.*' => 'required|string',
            'user_id' => 'nullable|integer'
        ]);

        try {
            $showtime = Showtime::with('hall')->findOrFail($request->showtime_id);
            $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
            
            $results = $hallComposite->lockSeats($request->seat_numbers, $request->user_id);
            
            return response()->json([
                'success' => true,
                'message' => 'Seats lock attempt completed',
                'data' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error locking seats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unlock seats (called from user module or cleanup)
     */
    public function unlockSeats(Request $request)
    {
        $request->validate([
            'showtime_id' => 'required|exists:showtimes,showtimeID',
            'seat_numbers' => 'required|array',
            'seat_numbers.*' => 'required|string'
        ]);

        try {
            $showtime = Showtime::with('hall')->findOrFail($request->showtime_id);
            $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
            
            $results = $hallComposite->unlockSeats($request->seat_numbers);
            
            return response()->json([
                'success' => true,
                'message' => 'Seats unlock attempt completed',
                'data' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error unlocking seats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reserve seats after successful payment
     */
    public function reserveSeats(Request $request)
    {
        $request->validate([
            'showtime_id' => 'required|exists:showtimes,showtimeID',
            'seat_numbers' => 'required|array',
            'seat_numbers.*' => 'required|string'
        ]);

        try {
            $showtime = Showtime::with('hall')->findOrFail($request->showtime_id);
            $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
            
            $results = $hallComposite->reserveSeats($request->seat_numbers);
            
            return response()->json([
                'success' => true,
                'message' => 'Seats reservation attempt completed',
                'data' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error reserving seats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cleanup expired seat locks (called by scheduler)
     */
    public function cleanupExpiredLocks()
    {
        try {
            $today = Carbon::now('Asia/Kuala_Lumpur')->toDateString();
            
            // Get all showtimes for today and future
            $showtimes = Showtime::where('date', '>=', $today)->with('hall')->get();
            
            $totalCleaned = 0;
            foreach ($showtimes as $showtime) {
                $hallComposite = new HallComposite($showtime->hall, $showtime->showtimeID);
                $cleaned = $hallComposite->cleanupExpiredLocks();
                $totalCleaned += $cleaned;
            }

            return response()->json([
                'success' => true,
                'message' => "Cleaned up {$totalCleaned} expired seat locks",
                'cleaned_count' => $totalCleaned
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error cleaning up expired locks: ' . $e->getMessage()
            ], 500);
        }
    }
}