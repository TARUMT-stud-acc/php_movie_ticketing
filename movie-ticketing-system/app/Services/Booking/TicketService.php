<?php

namespace App\Services\Booking;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/**
 * TicketService - Handles ticket operations
 * Simple service for ticket display and QR generation
 */
class TicketService
{
    /**
     * Get detailed ticket information
     */
    public function getTicketInfo($bookingId, $userId)
    {
        try {
            $booking = Booking::with(['showtime.movie', 'showtime.hall.cinema'])
                            ->where('id', $bookingId)
                            ->where('user_id', $userId)
                            ->first();
            
            if (!$booking) {
                return [
                    'success' => false,
                    'message' => 'Ticket not found.'
                ];
            }
            
            // Get seat information
            $seats = $this->getTicketSeats($bookingId);
            
            // Format ticket data
            $ticketData = [
                'booking_reference' => 'BK' . str_pad($booking->id, 6, '0', STR_PAD_LEFT),
                'movie_title' => $booking->showtime->movie->title,
                'cinema_name' => $booking->showtime->hall->cinema->name,
                'hall_name' => $booking->showtime->hall->name,
                'show_date' => $booking->showtime->show_date,
                'show_time' => $booking->showtime->show_time,
                'seats' => $seats,
                'adult_count' => $booking->adult_count ?? 0,
                'child_count' => $booking->child_count ?? 0,
                'total_price' => $booking->total_price,
                'status' => $booking->status,
                'duration' => $booking->showtime->movie->duration ?? 'N/A',
                'qr_data' => $this->generateQRData($bookingId, $userId)
            ];
            
            return [
                'success' => true,
                'ticket' => $ticketData
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error loading ticket information.'
            ];
        }
    }
    
    /**
     * Generate QR code data for ticket
     */
    public function generateQRData($bookingId, $userId)
    {
        try {
            $booking = Booking::with('showtime')
                            ->where('id', $bookingId)
                            ->where('user_id', $userId)
                            ->first();
            
            if (!$booking) {
                return null;
            }
            
            // Create QR data string
            $qrData = sprintf(
                'TICKET:%s:%s:%s',
                'BK' . str_pad($booking->id, 6, '0', STR_PAD_LEFT),
                $booking->showtime->show_date ? $booking->showtime->show_date->format('Y-m-d') : 'N/A',
                $booking->showtime->show_time ? $booking->showtime->show_time->format('H:i') : 'N/A'
            );
            
            return $qrData;
            
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * Get seats for ticket display
     */
    private function getTicketSeats($bookingId)
    {
        try {
            $seats = DB::table('booking_seats')
                      ->join('seat_schedules', 'booking_seats.seat_schedule_id', '=', 'seat_schedules.id')
                      ->join('seats', 'seat_schedules.seat_id', '=', 'seats.id')
                      ->where('booking_seats.booking_id', $bookingId)
                      ->pluck('seats.seat_number')
                      ->toArray();
            
            return $seats;
            
        } catch (\Exception $e) {
            return ['N/A'];
        }
    }
    
    /**
     * Format ticket type string
     */
    public function formatTicketTypes($adultCount, $childCount)
    {
        $types = [];
        
        if ($adultCount > 0) {
            $types[] = $adultCount . 'x Adult';
        }
        
        if ($childCount > 0) {
            $types[] = $childCount . 'x Child';
        }
        
        return empty($types) ? 'Standard Ticket' : implode(', ', $types);
    }
    
    /**
     * Calculate arrival time (15 minutes before show)
     */
    public function getArrivalTime($showDate, $showTime)
    {
        try {
            if (!$showDate || !$showTime) {
                return 'Please arrive 15 minutes early';
            }
            
            $showDateTime = \Carbon\Carbon::parse($showDate . ' ' . $showTime);
            $arrivalTime = $showDateTime->subMinutes(15);
            
            return 'Please arrive by ' . $arrivalTime->format('H:i') . ' (15 minutes before showtime)';
            
        } catch (\Exception $e) {
            return 'Please arrive 15 minutes early';
        }
    }
    
    /**
     * Generate QR code URL using external service
     */
    public function getQRCodeUrl($qrData)
    {
        if (!$qrData) {
            return null;
        }
        
        // Use QR Server API for generating QR codes
        return 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($qrData);
    }
}