<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use Carbon\Carbon;
use App\Models\state\booking\PendingState;
use App\Models\state\booking\CanceledState;
use App\Models\state\booking\SucceededState;
use App\Models\state\booking\BookingState;

/**
 * PaymentController - handles payment functionality for movie bookings
 */
class PaymentController extends Controller
{
    public function index(Request $request, $bookingId = null)
    {
        try {
            // Get booking ID from route parameter or request
            $bookingId = $bookingId ?? $request->get('bookingId');

            if (!$bookingId) {
                return redirect()->route('booking.index')->with('error', 'Invalid booking reference.');
            }

            // Set payment time limit if not already set (10 minutes from now)
            if (!session('payment_time_limit')) {
                $paymentTimeLimit = now()->addMinutes(10)->format('Y-m-d H:i:s');
                session(['payment_time_limit' => $paymentTimeLimit]);
                Log::info("Set payment time limit: {$paymentTimeLimit}");
            }

            // Load booking details from database
            $bookingData = $this->loadBookingDetailsFromDB($bookingId);

            if (!$bookingData) {
                 return redirect()->route('error')->with('error', 'Sorry, booking not found.');
            }

            // Check if payment has expired
            if ($this->checkPaymentTimeout()) {
                return $this->showPaymentResult('timeout', '', '', '');
            }

            // Get bank options for online banking
            $bankOptions = $this->getBankOptions();

            return view('payment.index', compact('bookingData', 'bankOptions'));

        } catch (\Exception $e) {
            Log::error('Error loading payment page: ' . $e->getMessage());
            return redirect()->route('error')->with('error', 'An error occurred while loading payment page.');

        }
    }

    /**
     * FIXED: Load booking details from database
     */
    private function loadBookingDetailsFromDB($bookingId)
    {
        try {
            // Get selected seats (IDs) from session
            $selectedSeatIds = session('selected_seatsID', []);

            if (empty($selectedSeatIds)) {
                Log::error('No selected seats found in session for booking: ' . $bookingId);
                return null;
            }

            // Get booking info
            $booking = DB::table('bookings as b')
                ->join('showtimes as s', 'b.showtimeID', '=', 's.showtimeID')
                ->join('movies as m', 's.movieID', '=', 'm.movieID')
                ->join('halls as h', 's.hallID', '=', 'h.hallID')
                ->join('cinemas as c', 'h.cinemaID', '=', 'c.cinemaID')
                ->select([
                    'b.bookingID',
                    'b.totalAmount',
                    'b.userID',
                    'b.bookingDate',
                    'm.movieTitle as movieTitle',
                    'm.moviePoster as posterUrl',
                    'c.cinemaName as cinemaName',
                    'h.hallName as hallName',
                    's.date as showtimeDate',
                    's.startTime as showtimeTime'
                ])
                ->where('b.bookingID', $bookingId)
                ->first();

            if (!$booking) {
                return null;
            }

            // Fetch seat details from DB
            $seats = \App\Models\Seat::whereIn('seatID', $selectedSeatIds)->get();

            // Adult & child counts (still from session for now)
            $adultCount = session('adult_count', 0);
            $childElderlyCount = session('child_elderly_count', 0);

            // Seat price calculation - FIXED
            $adultSeats = $seats->take($adultCount);
            $childSeats = $seats->slice($adultCount, $childElderlyCount);

            $adultPrice = $adultSeats->isNotEmpty() ? $adultSeats->avg('seatPrice') : 0;
            $childElderlyPrice = $adultPrice * 0.8; // 20% discount

            $adultTotal = $adultSeats->sum('seatPrice');
            $childElderlyTotal = $childSeats->sum(function ($seat) {
                return $seat->seatPrice * 0.8; // 20% discount
            });

            Log::info('Booking for payment loaded successfully');

            return [
                'booking' => $booking,
                'selectedSeats' => $seats,
                'adultCount' => $adultCount,
                'childElderlyCount' => $childElderlyCount,
                'adultTotal' => $adultTotal,
                'childElderlyTotal' => $childElderlyTotal,
                'adultPrice' => $adultPrice,
                'childElderlyPrice' => $childElderlyPrice, // Fixed: was missing
                'subtotal' => $adultTotal + $childElderlyTotal,
                'finalTotal' => $booking->totalAmount
            ];

        } catch (\Exception $e) {
            Log::error('Error loading booking details from DB: ' . $e->getMessage());
            return redirect()->route('error')->with('error', 'Sorry an error occur while try to load booking details');
        }
    }

    /**
     * Get bank options for online banking
     */
    private function getBankOptions()
    {
        return [
            'maybank' => 'Maybank2u',
            'cimb' => 'CIMB Clicks',
            'publicbank' => 'Public Bank',
            'hongleong' => 'Hong Leong Bank',
            'rhb' => 'RHB Bank',
            'ambank' => 'AmBank'
        ];
    }

    /**
     * Cancel booking
     */
    public function cancelBooking(Request $request)
    {
        try {
            $bookingId = $request->get('booking_id');

            if (!$bookingId) {
                return redirect()->back()->with('error', 'Invalid booking reference.');
            }

            // Update booking status to cancelled
            $this->updateBookingStatus($bookingId, new CanceledState());

            // Unlock seats
            $this->unlockSeatsForBooking($bookingId);

            return $this->showPaymentResult('canceled', $bookingId, 'canceled', '');

        } catch (\Exception $e) {
            Log::error('Error cancelling booking: ' . $e->getMessage());
             return redirect()->route('error')->with('error', 'An error occurred while cancel the booking. You can wait for ten minutes for automatically cancel');
        }
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request)
    {
        try {
            $bookingId = $request->get('booking_id');
            $paymentMethod = $request->get('payment_method');

            if (!$bookingId || !$paymentMethod) {
                return redirect()->back()->with('error', 'Missing required payment information.');
            }

            // Check timeout one more time
            if ($this->checkPaymentTimeout()) {
                return $this->showPaymentResult('timeout', '', '', '');
            }

            // Validate payment method specific data
            $validationResult = $this->validatePaymentMethod($request, $paymentMethod);
            if (!$validationResult['valid']) {
                return redirect()->back()->with('error', $validationResult['message']);
            }

            // Load booking data
            $bookingData = $this->loadBookingDetailsFromDB($bookingId);
            if (!$bookingData) {
                return redirect()->back()->with('error', 'Booking not found.');
            }

            // Simulate payment processing
            $paymentResult = $this->simulatePaymentProcessing($paymentMethod, $request, $bookingData);

            if ($paymentResult['success']) {
                // Insert payment record
                $paymentId = $this->insertPaymentRecord($bookingId, $bookingData['finalTotal'], $paymentResult['details']);

                // Update booking status
                $this->updateBookingStatus($bookingId, new SucceededState());

                // Update seat status to booked
                $this->updateSeatStatusToBooked($bookingId, $bookingData['selectedSeats']);

                // Create booking seats (tickets)
                $this->createBookingSeats($bookingId, $bookingData);

                // Clear session data
                $this->clearBookingSession();

                return $this->showPaymentResult('success', $bookingId, $paymentResult['details'], $bookingData['finalTotal']);
            } else {
                return $this->showPaymentResult('failed', $bookingId, $paymentResult['details'], $bookingData['finalTotal']);
            }

        } catch (\Exception $e) {
            Log::error('Error processing payment: ' . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred while processing payment.');
        }
    }

    /**
     * Validate payment method specific data
     */
    private function validatePaymentMethod(Request $request, $paymentMethod)
    {
        switch ($paymentMethod) {
            case 'card':
                $rules = [
                    'card_number' => ['required', 'digits:16'],
                    'cardholder_name' => ['required', 'regex:/^[a-zA-Z\s]+$/'],
                    'expiry_date' => ['required', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
                    'cvv' => ['required', 'digits:3'],
                ];

                $messages = [
                    'card_number.digits' => 'Card number must be exactly 16 digits.',
                    'cardholder_name.regex' => 'Cardholder name should only contain letters and spaces.',
                    'expiry_date.regex' => 'Expiry date must be in MM/YY format, e.g. 11/25.',
                    'cvv.digits' => 'CVV must be exactly 3 digits.',
                ];

                $validator = validator($request->all(), $rules, $messages);

                if ($validator->fails()) {
                    return ['valid' => false, 'message' => $validator->errors()->first()];
                }


                // Check if card has expired
                $expiryParts = explode('/', $request->get('expiry_date'));
                $expiryDate = Carbon::createFromDate(2000 + intval($expiryParts[1]), intval($expiryParts[0]), 1)->endOfMonth();

                if ($expiryDate->isPast()) {
                    return ['valid' => false, 'message' => 'Card has expired.'];
                }
                break;

            case 'banking':
                if (!$request->get('selected_bank')) {
                    return ['valid' => false, 'message' => 'Please select a bank for online banking payment.'];
                }
                break;

            case 'ewallet':
                // For e-wallet, assume QR code scanning validation
                break;
        }

        return ['valid' => true, 'message' => ''];
    }

    /**
     * Simulate payment processing
     */
    private function simulatePaymentProcessing($paymentMethod, Request $request, $bookingData)
    {
        // Simulate processing time
        usleep(2000000); // 2 seconds

        $paymentDetails = '';

        switch ($paymentMethod) {
            case 'card':
                $cardNumber = $request->get('card_number');
                $paymentDetails = 'Card ending in ' . substr($cardNumber, -4);
                break;
            case 'banking':
                $bankOptions = $this->getBankOptions();
                $selectedBank = $request->get('selected_bank');
                $paymentDetails = 'Online Banking - ' . ($bankOptions[$selectedBank] ?? 'Unknown Bank');
                break;
            case 'ewallet':
                $paymentDetails = 'E-Wallet Payment';
                break;
        }

        // For demo purposes, assume payment always succeeds
        return [
            'success' => true,
            'details' => $paymentDetails
        ];
    }

    /**
     * Insert payment record
     */
    private function insertPaymentRecord($bookingId, $amount, $paymentMethod)
    {
        try {
            $payment = Payment::create([
                'bookingID' => $bookingId,
                'amount' => $amount,
                'paymentDate' => now(),
                'paymentMethod' => $paymentMethod
            ]);

            Log::info("Inserted payment record {$payment->paymentID} for booking {$bookingId} with amount {$amount}");

            return $payment->paymentID;

        } catch (\Exception $e) {
            Log::error('Error inserting payment record: ' . $e->getMessage());
            return redirect()->route('error')->with('error', 'An error occurred during payment process. We will fix it as soon as possible');
        }
    }

    /**
     * Update booking status
     */
    private function updateBookingStatus(int $bookingId, BookingState $state): void
    {
        try {
            $booking = Booking::findOrFail($bookingId);
            $booking->setState($state);

            Log::info("Updated booking {$bookingId} status to {$state->getStatus()}");
        } catch (\Exception $e) {
            Log::error("Error updating booking status for {$bookingId}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update seat status to booked
     */
    private function updateSeatStatusToBooked($bookingId, $selectedSeats)
    {
        try {
            // Get showtime ID from booking
            $booking = Booking::find($bookingId);
            if (!$booking) {
                Log::error("Booking {$bookingId} not found for seat status update");
                return;
            }

            $showtimeId = $booking->showtimeID;
            $updatedSeats = 0;

            // Update seats status - assuming you have a seat_schedules table
            foreach ($selectedSeats as $seat) {
                $updated = DB::table('seat_schedules')
                    ->where('showtimeID', $showtimeId)
                    ->where('seatID', $seat->seatID)
                    ->update([
                        'status' => 'reserved',
                        'lockedBy' => null,
                        'lockedAt' => null
                    ]);

                $updatedSeats += $updated;
            }

            Log::info("Updated {$updatedSeats} seats to booked status for booking {$bookingId}");

        } catch (\Exception $e) {
            Log::error('Error updating seat status to booked: ' . $e->getMessage());
             return redirect()->route('error')->with('error', 'Sorry, an error occured while updating seat status. We will fix it as soon as possible (T -T)');
            
        }
    }


    /**
     * Create booking seats (tickets) for the booking
     */
    private function createBookingSeats($bookingId, $bookingData)
    {
        try {
            $selectedSeatsID = session('selected_seatsID', []);
            $adultCount = $bookingData['adultCount'];
            $childElderlyCount = $bookingData['childElderlyCount'];
            $adultPrice = $bookingData['adultPrice'];
            $childElderlyPrice = $bookingData['childElderlyPrice'];

            $booking = Booking::find($bookingId);
            if (!$booking) {
                Log::error("Booking {$bookingId} not found for booking seat creation");
                return;
            }

            $showtimeId = $booking->showtimeID;
            $adultSeatsCreated = 0;
            $childSeatsCreated = 0;
            $totalSeatsCreated = 0;

            foreach ($selectedSeatsID as $seatID) {
                // Get seat ID from seat_schedules table
                $seatRecord = DB::table('seat_schedules')
                    ->where('showtimeID', $showtimeId)
                    ->where('seatID', $seatID)
                    ->first();

                if ($seatRecord) {
                    // Determine seat price based on adult/child count
                    if ($adultSeatsCreated < $adultCount) {
                        $seatPrice = $adultPrice;
                        $adultSeatsCreated++;
                    } else if ($childSeatsCreated < $childElderlyCount) {
                        $seatPrice = $childElderlyPrice;
                        $childSeatsCreated++;
                    } else {
                        // Fallback to adult price
                        $seatPrice = $adultPrice;
                    }

                    // Create booking seat record
                    BookingSeat::create([
                        'bookingID' => $bookingId,
                        'seatID' => $seatRecord->seatID,
                        'showtimeID' => $showtimeId,
                        'price' => $seatPrice
                    ]);

                    $totalSeatsCreated++;
                    Log::info("Created booking seat for seat {$seatID} (SeatID: {$seatRecord->seatID}) with price {$seatPrice}");
                } else {
                    Log::error("Could not find seat record for seat {$seatID} in showtime {$showtimeId}");
                    
                }
            }

            Log::info("Successfully created {$totalSeatsCreated} booking seats for booking {$bookingId} ({$adultSeatsCreated} Adult price, {$childSeatsCreated} Child price)");

        } catch (\Exception $e) {
            Log::error('Error creating booking seats: ' . $e->getMessage());
             return redirect()->route('error')->with('error', 'Soory, an error occured while allocating booking seat. We will fixed this as soon as possible (T-T)');
                
            
        }
    }

    /**
     * Unlock seats for booking (when cancelled or timeout)
     */
    private function unlockSeatsForBooking($bookingId)
    {
        try {
            $booking = Booking::find($bookingId);
            if (!$booking) {
                return;
            }

            $showtimeId = $booking->showtimeID;
            $selectedSeatsID = session('selected_seatsID', []);

            foreach ($selectedSeatsID as $seatID) {
                DB::table('seat_schedules')
                    ->where('showtimeID', $showtimeId)
                    ->where('seatID', $seatID)
                    ->update([
                        'status' => 'available',
                        'lockedBy' => null,
                        'lockedAt' => null
                    ]);
            }

            Log::info("Unlocked seats for booking {$bookingId}");

        } catch (\Exception $e) {
            Log::error('Error unlocking seats for booking: ' . $e->getMessage());
        }
    }

    /**
     * FIXED: Check if payment has timed out
     */
    private function checkPaymentTimeout()
    {
        $paymentTimeLimit = session('payment_time_limit');

        if (!$paymentTimeLimit) {
            return true;
        }

        try {
            $timeLimit = Carbon::parse($paymentTimeLimit);
            return now()->greaterThanOrEqualTo($timeLimit);
        } catch (\Exception $e) {
            Log::error('Error parsing payment time limit: ' . $e->getMessage());
            return true;
        }
    }

    /**
     * Clear booking session data
     */
    private function clearBookingSession()
    {
        session()->forget([
            'selected_seats',
            'selected_seatsID',
            'adult_count',
            'child_elderly_count',
            'showtime_id',
            'booking_id',
            'payment_time_limit'
        ]);
    }

    /**
     * Show payment result
     */
    private function showPaymentResult($status, $bookingId, $paymentMethod, $amount)
    {
        $data = [
            'status' => $status,
            'bookingId' => $bookingId,
            'paymentMethod' => $paymentMethod,
            'amount' => $amount
        ];

        return view('payment.payment-result', compact('data'));
    }

    /**
     * Handle payment timeout via AJAX
     */
    public function handleTimeout(Request $request)
    {
        try {
            $bookingId = $request->get('booking_id');

            if ($bookingId) {
                // Update booking status to timeout/cancelled
                $this->updateBookingStatus($bookingId, new CanceledState());

                // Unlock seats
                $this->unlockSeatsForBooking($bookingId);
            }

            // Clear session
            $this->clearBookingSession();

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Error handling payment timeout: ' . $e->getMessage());
            return response()->json(['success' => false]);
        }
    }

    /**
     * Generate QR code for e-wallet payment
     */
    public function generateQRCode(Request $request)
    {
        try {
            $bookingId = $request->get('booking_id');
            $amount = $request->get('amount');

            // Create QR code content
            $qrContent = "PAY:{$amount}:BOOKING:{$bookingId}:CINEMA_PAYMENT";

            // For demo purposes, use QR code generator URL
            $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qrContent);

            return response()->json([
                'success' => true,
                'qrCodeUrl' => $qrCodeUrl,
                'instructions' => "Scan this QR code with your e-wallet app to pay RM " . number_format($amount, 2)
            ]);

        } catch (\Exception $e) {
            Log::error('Error generating QR code: ' . $e->getMessage());
            return response()->json(['success' => false]);
        }
    }
}