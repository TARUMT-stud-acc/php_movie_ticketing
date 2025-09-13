<?php

namespace App\Facades;

use App\Services\Booking\BookingHistoryService;
use App\Services\Booking\TicketService;

/**
 * BookingFacade - Simple interface for booking operations
 * This facade handles booking history and ticket operations
 */
class BookingFacade
{
    private $bookingHistoryService;
    private $ticketService;

    public function __construct()
    {
        $this->bookingHistoryService = new BookingHistoryService();
        $this->ticketService = new TicketService();
    }

    /**
     * Get user booking history
     */
    public function getBookingHistory($userId, $filters = [])
    {
        return $this->bookingHistoryService->getUserBookings($userId, $filters);
    }

    /**
     * Get specific booking details
     */
    public function getBookingDetails($bookingId, $userId)
    {
        return $this->bookingHistoryService->getBookingById($bookingId, $userId);
    }

    /**
     * Cancel a booking
     */
    public function cancelBooking($bookingId, $userId)
    {
        return $this->bookingHistoryService->cancelBooking($bookingId, $userId);
    }

    /**
     * Get ticket details
     */
    public function getTicketDetails($bookingId, $userId)
    {
        return $this->ticketService->getTicketInfo($bookingId, $userId);
    }

    /**
     * Generate QR code data for ticket
     */
    public function generateTicketQR($bookingId, $userId)
    {
        return $this->ticketService->generateQRData($bookingId, $userId);
    }
}