<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Movie;
use App\Models\Cinema;
use App\Models\Hall;
use App\Models\Showtime;
use Illuminate\Support\Facades\DB;

/**
 * BookingHistoryService - Handles booking history operations
 * Simple service to manage user booking history
 */
class BookingHistoryService
{
    /**
     * Get all bookings for a user
     */
    public function getUserBookings($userId, $filters = [])
    {
        try {
            $query = Booking::with(['showtime.movie', 'showtime.hall.cinema'])
                          ->where('userID', $userId);
            
            // Apply status filter if provided
            if (isset($filters['status']) && $filters['status'] !== 'all') {
                $query->where('status', $filters['status']);
            }
            
            // Apply date sorting
            $sortBy = isset($filters['sort']) ? $filters['sort'] : 'date_desc';
            switch($sortBy) {
                case 'date_asc':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'show_date':
                    $query->join('showtimes', 'bookings.showtimeID', '=', 'showtimes.showtimeID')
                          ->orderBy('showtimes.date', 'asc')
                          ->orderBy('showtimes.startTime', 'asc');
                    break;
                case 'date_desc':
                default:
                    $query->orderBy('created_at', 'desc');
                    break;
            }
            
            $bookings = $query->get();
            
            // Format booking data for easy display
            $formattedBookings = $bookings->map(function ($booking) {
                return $this->formatBookingData($booking);
            });
            
            return [
                'success' => true,
                'bookings' => $formattedBookings
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error loading booking history.',
                'bookings' => []
            ];
        }
    }
    
    /**
     * Get specific booking by ID
     */
    public function getBookingById($bookingId, $userId)
    {
        try {
            $booking = Booking::with(['showtime.movie', 'showtime.hall.cinema'])
                            ->where('bookingID', $bookingId)
                            ->where('userID', $userId)
                            ->first();
            
            if (!$booking) {
                return [
                    'success' => false,
                    'message' => 'Booking not found.'
                ];
            }
            
            return [
                'success' => true,
                'booking' => $this->formatBookingData($booking)
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error loading booking details.'
            ];
        }
    }
    
    /**
     * Cancel a booking
     */
    public function cancelBooking($bookingId, $userId)
    {
        try {
            // Start database transaction
            DB::beginTransaction();
            
            $booking = Booking::where('bookingID', $bookingId)
                            ->where('userID', $userId)
                            ->where('status', 'confirmed') // Can only cancel confirmed bookings
                            ->first();
            
            if (!$booking) {
                DB::rollback();
                return [
                    'success' => false,
                    'message' => 'Booking not found or cannot be cancelled.'
                ];
            }
            
            // Update booking status
            $booking->status = 'cancelled';
            $booking->save();
            
            // Free up the seats (delete from booking_seats table)
            DB::table('booking_seats')->where('bookingID', $bookingId)->delete();
            
            // Commit transaction
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'Booking cancelled successfully!'
            ];
            
        } catch (\Exception $e) {
            DB::rollback();
            return [
                'success' => false,
                'message' => 'Failed to cancel booking. Please try again.'
            ];
        }
    }
    
    /**
     * Format booking data for display
     */
    private function formatBookingData($booking)
    {
        // Get seat information
        $seats = $this->getBookingSeats($booking->bookingID);
        
        return [
            'id' => $booking->bookingID,
            'booking_reference' => 'BK' . str_pad($booking->bookingID, 6, '0', STR_PAD_LEFT),
            'movie_title' => $booking->showtime->movie->movieTitle ?? 'Unknown Movie',
            'movie_poster' => $booking->showtime->movie->moviePoster ?? '/images/default-poster.jpg',
            'cinema_name' => $booking->showtime->hall->cinema->name ?? 'Unknown Cinema',
            'hall_name' => $booking->showtime->hall->name ?? 'Unknown Hall',
            'show_date' => $booking->showtime->date ?? null,
            'show_time' => $booking->showtime->startTime ?? null,
            'seats' => $seats,
            'adult_count' => 0, // Not stored in this table structure
            'child_count' => 0, // Not stored in this table structure
            'total_price' => $booking->totalAmount,
            'status' => $booking->status,
            'booking_date' => $booking->bookingDate,
            'duration' => $booking->showtime->movie->duration ?? null
        ];
    }
    
    /**
     * Get seats for a booking
     */
    private function getBookingSeats($bookingId)
    {
        try {
            $seats = DB::table('booking_seats')
                      ->join('seats', 'booking_seats.seatID', '=', 'seats.seatID')
                      ->where('booking_seats.bookingID', $bookingId)
                      ->pluck('seats.seatNumber')
                      ->toArray();
            
            return $seats ?: ['N/A'];
            
        } catch (\Exception $e) {
            return ['N/A'];
        }
    }
    
    /**
     * Get booking statistics for user
     */
    public function getUserBookingStats($userId)
    {
        try {
            $stats = [
                'total_bookings' => Booking::where('userID', $userId)->count(),
                'confirmed_bookings' => Booking::where('userID', $userId)->where('status', 'confirmed')->count(),
                'cancelled_bookings' => Booking::where('userID', $userId)->where('status', 'cancelled')->count(),
                'pending_bookings' => Booking::where('userID', $userId)->where('status', 'pending')->count(),
                'total_spent' => Booking::where('userID', $userId)->where('status', 'confirmed')->sum('totalAmount')
            ];
            
            return [
                'success' => true,
                'stats' => $stats
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error loading booking statistics.'
            ];
        }
    }
}