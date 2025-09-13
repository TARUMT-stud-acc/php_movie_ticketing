<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Facades\BookingFacade;
use Illuminate\Support\Facades\Session;

/**
 * BookingHistoryController - Handles booking history operations
 * Simple controller for viewing booking history and tickets
 */
class BookingHistoryController extends Controller
{
    private $bookingFacade;

    public function __construct()
    {
        $this->bookingFacade = new BookingFacade();
        
        // Check if user is logged in
        $this->middleware(function ($request, $next) {
            if (!Session::has('user_id')) {
                return redirect()->route('login')->with('error', 'Please login to view your booking history.');
            }
            return $next($request);
        });
    }

    /**
     * Show booking history page
     */
    public function index(Request $request)
    {
        $userId = Session::get('user_id');
        
        // Get filters from request
        $filters = [
            'status' => $request->get('status', 'all'),
            'sort' => $request->get('sort', 'date_desc')
        ];
        
        // Get booking history using facade
        $result = $this->bookingFacade->getBookingHistory($userId, $filters);
        
        if ($result['success']) {
            return view('booking.history', [
                'bookings' => $result['bookings'],
                'filters' => $filters
            ]);
        } else {
            return view('booking.history', [
                'bookings' => [],
                'filters' => $filters,
                'error' => $result['message']
            ]);
        }
    }

    /**
     * Show booking details
     */
    public function show($bookingId)
    {
        $userId = Session::get('user_id');
        
        // Get booking details
        $result = $this->bookingFacade->getBookingDetails($bookingId, $userId);
        
        if ($result['success']) {
            return view('booking.details', [
                'booking' => $result['booking']
            ]);
        } else {
            return redirect()->route('booking.history')->with('error', $result['message']);
        }
    }

    /**
     * Show ticket details modal (AJAX)
     */
    public function ticket($bookingId)
    {
        $userId = Session::get('user_id');
        
        // Get ticket details
        $result = $this->bookingFacade->getTicketDetails($bookingId, $userId);
        
        if ($result['success']) {
            return response()->json([
                'success' => true,
                'ticket' => $result['ticket']
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $result['message']
            ]);
        }
    }

    /**
     * Cancel a booking
     */
    public function cancel(Request $request, $bookingId)
    {
        $userId = Session::get('user_id');
        
        // Cancel the booking
        $result = $this->bookingFacade->cancelBooking($bookingId, $userId);
        
        if ($result['success']) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message']
                ]);
            } else {
                return redirect()->route('booking.history')->with('success', $result['message']);
            }
        } else {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ]);
            } else {
                return back()->with('error', $result['message']);
            }
        }
    }

    /**
     * Generate and display QR code for ticket
     */
    public function qr($bookingId)
    {
        $userId = Session::get('user_id');
        
        // Generate QR data
        $qrData = $this->bookingFacade->generateTicketQR($bookingId, $userId);
        
        if ($qrData) {
            // Redirect to QR code image
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qrData);
            return redirect($qrUrl);
        } else {
            return back()->with('error', 'Unable to generate QR code for this ticket.');
        }
    }

    /**
     * Filter bookings (AJAX)
     */
    public function filter(Request $request)
    {
        $userId = Session::get('user_id');
        
        // Get filters
        $filters = [
            'status' => $request->get('status', 'all'),
            'sort' => $request->get('sort', 'date_desc')
        ];
        
        // Get filtered bookings
        $result = $this->bookingFacade->getBookingHistory($userId, $filters);
        
        if ($result['success']) {
            return response()->json([
                'success' => true,
                'bookings' => $result['bookings'],
                'html' => view('booking.partials.booking-list', ['bookings' => $result['bookings']])->render()
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $result['message']
            ]);
        }
    }
}