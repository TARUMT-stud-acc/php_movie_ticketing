<?php

namespace App\Http\Controllers;

use App\Console\Commands\CleanupExpiredSeatLocks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Api\UserApiController;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\state\booking\PendingState;
use App\Models\state\booking\CanceledState;
use App\Models\state\booking\SucceededState;
use App\Models\state\booking\BookingState;


/**
 * BookingController - handles movie booking functionality
 */
class BookingController extends Controller
{
    protected $userApiController;

    public function __construct(UserApiController $userApiController)
    {
        $this->userApiController = $userApiController;
    }

    /**
     * Get movies data from internal API controller or external API
     * @param array $filters
     * @param bool $useExternalApi
     */
    private function getMoviesData($filters = [], $useExternalApi = false)
    {
        try {
            if ($useExternalApi) {
                return $this->getMoviesFromExternalApi($filters);
            } else {
                return $this->getMoviesFromInternalApi($filters);
            }
        } catch (\Exception $e) {
            Log::error('Error getting movies data: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Internal API method using UserApiController directly
     */
    private function getMoviesFromInternalApi($filters = [])
    {
        try {
            // Create a new request object with the filters
            $request = new Request($filters);

            Log::info('Making internal API request via UserApiController', [
                'filters' => $filters
            ]);

            // Call the UserApiController method directly
            $response = $this->userApiController->getMovies($request);

            // Extract JSON data from the response
            $responseData = $response->getData(true);

            if ($response->getStatusCode() === 200) {
                // Filter movies to only include those with future showtimes
                if (isset($responseData['data'])) {
                    $responseData['data'] = $this->filterMoviesWithFutureShowtimes($responseData['data']);

                    // Update the total count in meta if pagination is being used
                    if (isset($responseData['meta']['total'])) {
                        $responseData['meta']['total'] = count($responseData['data']);
                    }
                }

                Log::info('Internal API request successful', [
                    'total_movies' => $responseData['meta']['total'] ?? count($responseData['data'] ?? []),
                    'movies_with_future_showtimes' => count($responseData['data'] ?? [])
                ]);
                return $responseData;
            } else {
                Log::error('Internal API request failed', [
                    'status' => $response->getStatusCode(),
                    'response' => $responseData
                ]);
                return null;
            }

        } catch (\Exception $e) {
            Log::error('Error calling internal movies API: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * External API method (for backward compatibility or external calls)
     */
    private function getMoviesFromExternalApi($filters = [])
    {
        try {
            // Check if API base URL is configured
            $apiBaseUrl = config('app.api_base_url');
            if (empty($apiBaseUrl)) {
                Log::error('API base URL not configured in .env file');
                return null;
            }

            // Build API URL
            $apiUrl = rtrim($apiBaseUrl, '/') . '/api/v1/movies';

            // Remove empty filters
            $cleanFilters = array_filter($filters, function ($value) {
                return !empty($value) && $value !== '';
            });

            Log::info('Making external API request', [
                'url' => $apiUrl,
                'filters' => $cleanFilters
            ]);

            // Make API request
            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->get($apiUrl, $cleanFilters);

            if ($response->successful()) {
                $data = $response->json();

                // Filter movies to only include those with future showtimes
                if (isset($data['data'])) {
                    $data['data'] = $this->filterMoviesWithFutureShowtimes($data['data']);

                    // Update the total count in meta if pagination is being used
                    if (isset($data['meta']['total'])) {
                        $data['meta']['total'] = count($data['data']);
                    }
                }

                Log::info('External API request successful', [
                    'total_movies' => $data['meta']['total'] ?? count($data['data'] ?? []),
                    'movies_with_future_showtimes' => count($data['data'] ?? [])
                ]);
                return $data;
            } else {
                Log::error('External API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'url' => $apiUrl
                ]);
                return null;
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('API connection failed: ' . $e->getMessage());
            return null;
        } catch (\Exception $e) {
            Log::error('Error calling external movies API: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Filter movies to only include those with future showtimes
     */
    private function filterMoviesWithFutureShowtimes($movies)
    {
        $currentDateTime = now('Asia/Kuala_Lumpur');
        $currentDate = $currentDateTime->format('Y-m-d');
        $currentTime = $currentDateTime->format('H:i');

        return array_filter($movies, function ($movie) use ($currentDate, $currentTime) {
            if (!isset($movie['showtimes']) || empty($movie['showtimes'])) {
                return false; // No showtimes means not bookable
            }

            // Check if movie has any future showtimes
            foreach ($movie['showtimes'] as $showtime) {
                $showtimeDate = $showtime['date'] ?? null;
                $showtimeStartTime = $showtime['start_time'] ?? null;

                if (!$showtimeDate || !$showtimeStartTime) {
                    continue; // Skip invalid showtimes
                }

                // If showtime is on a future date, it's valid
                if ($showtimeDate > $currentDate) {
                    return true;
                }

                // If showtime is today, check if start time is in the future
                if ($showtimeDate === $currentDate && $showtimeStartTime > $currentTime) {
                    return true;
                }
            }

            return false; // No future showtimes found
        });
    }

    /**
     * Updated index method to get movies with future showtimes
     */
    public function index(Request $request)
    {
        try {
            // Auto-detect: if request has 'use_external_api' query param, use external API
            $useExternalApi = filter_var($request->query('use_external_api', false), FILTER_VALIDATE_BOOLEAN);

            // Step 1: Get ALL movies (will be filtered for future showtimes in the API methods)
            $allData = $this->getMoviesData([], $useExternalApi);

            // Check for data before proceeding
            if (!$allData || !isset($allData['data'])) {
                Log::error('Response missing data field for filters', ['response' => $allData]);
                return back()->with('error', 'Unable to load movie filters. Please check your connection.');
            }
          

            $allMovies = collect($allData['data']);

            // Get unique genres and ratings from movies with future showtimes
            $genres = $allMovies->pluck('genre')
                ->filter(function ($value) {
                    return !empty($value);
                })
                ->flatMap(function ($genre) {
                    return array_map('trim', explode(',', $genre));
                })
                ->unique()
                ->sort()
                ->values();

            $ratings = $allMovies->pluck('ratings')
                ->filter(function ($value) {
                    return !empty($value);
                })
                ->unique()
                ->sort()
                ->values();

            // Step 2: Get filtered movies for the main display
            $genre = $request->get('genre', '');
            $rating = $request->get('rating', '');
            $search = $request->get('search', '');

            // Map the filter names to match your UserApiController expected parameters
            $apiFilters = [
                'genre' => $genre,
                'ratings' => $rating,
                'search' => $search,
            ];

            $displayData = $this->getMoviesData($apiFilters, $useExternalApi);

            if (!$displayData || !isset($displayData['data'])) {
                Log::error('Response missing data field for display', ['response' => $displayData]);
                return back()->with('error', 'Invalid response from movie service. Please try again.');
            }

            $movies = collect($displayData['data']);
            $meta = $displayData['meta'] ?? [];

            Log::info('Movies loaded for booking', [
                'total_movies_with_future_showtimes' => $movies->count(),
                'filters_applied' => array_filter($apiFilters)
            ]);

            return view('booking.index', compact('movies', 'genres', 'ratings', 'genre', 'rating', 'search', 'meta'));

        } catch (\Exception $ex) {
            Log::error('Error loading movies for booking: ' . $ex->getMessage(), [
                'trace' => $ex->getTraceAsString()
            ]);
            return back()->with('error', 'An error occurred while loading movies for booking. Please try again.');
        }
    }

    /**
     * Show movie details with available showtimes for booking
     */
    public function movieDetails(Request $request, $id)
    {
        try {
            $useExternalApi = filter_var($request->query('use_external_api', false), FILTER_VALIDATE_BOOLEAN);

            // Get movie details from API
            $movieData = $this->getMovieDetailsData($id, $useExternalApi);

            if (!$movieData) {
                return back()->with('error', 'Movie not found or no future showtimes available.');
            }

            // Get URL parameters for selections
            $selectedDate = $request->get('date');
            $selectedCinemaId = $request->get('cinema_id');

            // Process movie data to get organized information
            $movieInfo = $this->processMovieData($movieData);
            $showDates = $this->getShowDatesFromMovie($movieData);

            // Auto-select first date if no date selected
            if (!$selectedDate && $showDates->isNotEmpty()) {
                $selectedDate = $showDates->first()['date'];
            }

            // Get cinemas and showtimes based on selections
            $cinemas = collect();
            $showtimes = collect();

            if ($selectedDate) {
                $cinemas = $this->getCinemasForDate($movieData, $selectedDate);

                if ($selectedCinemaId && $cinemas->where('id', $selectedCinemaId)->isNotEmpty()) {
                    $showtimes = $this->getShowtimesForCinema($movieData, $selectedDate, $selectedCinemaId);
                }
            }

            return view('booking.moviedetail', compact(
                'movieInfo',
                'showDates',
                'cinemas',
                'showtimes',
                'selectedDate',
                'selectedCinemaId',
                'id'
            ));

        } catch (\Exception $ex) {
            Log::error('Error loading movie details for booking: ' . $ex->getMessage());
            return back()->with('error', 'Movie not found.');
        }
    }

    /**
     * Get movie details from API (internal or external)
     */
    private function getMovieDetailsData($movieId, $useExternalApi = false)
    {
        try {
            if ($useExternalApi) {
                return $this->getMovieDetailsFromExternalApi($movieId);
            } else {
                return $this->getMovieDetailsFromInternalApi($movieId);
            }
        } catch (\Exception $e) {
            Log::error('Error getting movie details: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get movie details from internal API
     */
    private function getMovieDetailsFromInternalApi($movieId)
    {
        try {
            $request = new Request();
            $response = $this->userApiController->getMovie($movieId);
            $responseData = $response->getData(true);

            if ($response->getStatusCode() === 200) {
                $movieData = $responseData['data'];

                // Filter to only future showtimes
                $movieData['showtimes'] = $this->filterFutureShowtimes($movieData['showtimes'] ?? []);

                // Only return movie if it has future showtimes
                return !empty($movieData['showtimes']) ? $movieData : null;
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Error calling internal movie details API: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get movie details from external API
     */
    private function getMovieDetailsFromExternalApi($movieId)
    {
        try {
            $apiBaseUrl = config('app.api_base_url');
            if (empty($apiBaseUrl)) {
                Log::error('API base URL not configured');
                return null;
            }

            $apiUrl = rtrim($apiBaseUrl, '/') . "/api/v1/movies/{$movieId}";

            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->get($apiUrl);

            if ($response->successful()) {
                $data = $response->json();
                $movieData = $data['data'];

                // Filter to only future showtimes
                $movieData['showtimes'] = $this->filterFutureShowtimes($movieData['showtimes'] ?? []);

                // Only return movie if it has future showtimes
                return !empty($movieData['showtimes']) ? $movieData : null;
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Error calling external movie details API: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Filter showtimes to only include future ones
     */
    private function filterFutureShowtimes($showtimes)
    {
        $currentDateTime = now('Asia/Kuala_Lumpur');
        $currentDate = $currentDateTime->format('Y-m-d');
        $currentTime = $currentDateTime->format('H:i');

        return array_filter($showtimes, function ($showtime) use ($currentDate, $currentTime) {
            $showtimeDate = $showtime['date'] ?? null;
            $showtimeStartTime = $showtime['start_time'] ?? null;

            if (!$showtimeDate || !$showtimeStartTime) {
                return false;
            }

            // Future dates are valid
            if ($showtimeDate > $currentDate) {
                return true;
            }

            // For today, check if start time is in the future
            if ($showtimeDate === $currentDate && $showtimeStartTime > $currentTime) {
                return true;
            }

            return false;
        });
    }

    /**
     * Process movie data for display
     */
    private function processMovieData($movieData)
    {
        return [
            'id' => $movieData['id'] ?? $movieData['movieID'] ?? '',
            'title' => $movieData['title'] ?? $movieData['movieTitle'] ?? '',
            'genre' => $movieData['genre'] ?? '',
            'language' => $movieData['language'] ?? 'English',
            'duration' => $movieData['duration'] ?? '',
            'ratings' => $movieData['ratings'] ?? '',
            'description' => $movieData['description'] ?? '',
            'poster_url' => $movieData['poster_url'] ?? $movieData['moviePoster'] ?? '/images/default-movie.jpg'
        ];
    }

    /**
     * Get unique show dates from movie showtimes
     */
    private function getShowDatesFromMovie($movieData)
    {
        $dates = collect($movieData['showtimes'] ?? [])
            ->pluck('date')
            ->unique()
            ->sort()
            ->map(function ($date) {
                $dateObj = \Carbon\Carbon::parse($date);
                return [
                    'date' => $date,
                    'day_number' => $dateObj->day,
                    'month_name' => strtoupper($dateObj->format('M')),
                    'formatted_date' => $dateObj->format('D, M j')
                ];
            })
            ->values();

        return $dates;
    }

    /**
     * Get cinemas available for a specific date
     */
    private function getCinemasForDate($movieData, $selectedDate)
    {
        return collect($movieData['showtimes'] ?? [])
            ->where('date', $selectedDate)
            ->groupBy('cinema.id')
            ->map(function ($showtimes, $cinemaId) {
                $firstShowtime = $showtimes->first();
                return [
                    'id' => $cinemaId,
                    'name' => $firstShowtime['cinema']['name'],

                ];
            })
            ->values();
    }

    /**
     * Get showtimes for a specific cinema and date
     */
    private function getShowtimesForCinema($movieData, $selectedDate, $cinemaId)
    {
        return collect($movieData['showtimes'] ?? [])
            ->where('date', $selectedDate)
            ->where('cinema.id', $cinemaId)
            ->map(function ($showtime) {
                return [
                    'id' => $showtime['id'],
                    'time' => \Carbon\Carbon::parse($showtime['start_time'])->format('g:i A'),

                    'hall_name' => $showtime['hall']['name'] ?? 'Hall'
                ];
            })
            ->sortBy('time')
            ->values();
    }


    public function seatSelection(Request $request)
    {
        $this->cleanupExpiredBookings();
        try {
            $showtimeId = $request->get('showtimeId');

            if (!$showtimeId) {
                return redirect()->route('booking.index')->with('error', 'Showtime ID is required.');
            }

            $useExternalApi = filter_var($request->query('use_external_api', false), FILTER_VALIDATE_BOOLEAN);

            // Get seat layout (which now includes all necessary data)
            $seatData = $this->getSeatLayout($showtimeId, $useExternalApi);

            if (!$seatData) {
                return redirect()->route('booking.index')->with('error', 'Unable to load seat information.');
            }

          

            // Extract showtime details from seat layout response
            $showtimeDetails = [
                'movie_title' => $seatData['movie']['title'],
                'poster_url' => $seatData['movie']['poster_url'],
                'cinema_name' => $seatData['cinema']['name'],
                'showtime_date' => $seatData['showtime']['date'] . ' ' . $seatData['showtime']['start_time'],
                'price' => $seatData['seat_price']
            ];

            // Calculate pricing using the actual seat price from API
            $adultPrice = $seatData['seat_price'];
            $childElderlyPrice = $adultPrice * 0.8; // 20% discount

            // Get current selection from session if exists
            $selectedSeats = session('selected_seats', []);
            $selectedSeatsID = session('selected_seatsID', []);
            $adultCount = session('adult_count', 0);
            $childElderlyCount = session('child_elderly_count', 0);

            // Calculate totals
            $totals = $this->calculateTotals($adultCount, $childElderlyCount, $adultPrice, $childElderlyPrice);

            return view('booking.seat-selection', compact(
                'showtimeDetails',
                'seatData',
                'showtimeId',
                'adultPrice',
                'childElderlyPrice',
                'selectedSeats',
                'adultCount',
                'childElderlyCount',
                'totals',
                'useExternalApi'
            ));

        } catch (\Exception $ex) {
            Log::error('Error loading seat selection: ' . $ex->getMessage());
            return redirect()->route('booking.index')->with('error', 'An error occurred while loading seat selection.');
        }
    }

    /**
     * Handle seat selection/deselection
     */
    public function selectSeat(Request $request)
    {
        
        try {
            $seatNumber = $request->input('seat');
            $showtimeId = $request->input('showtime_id');
            $seatID = $request->input('seatID');
            $action = $request->input('action'); // 'select' or 'deselect'

            if (!$seatNumber || !$showtimeId || !$seatID) {
                return redirect()->back()->with('error', 'Invalid seat selection.');
            }

            // ✅ Check if the seat is already locked/occupied in DB
            $seatStatus = \DB::table('seat_schedules')
                ->where('showtimeID', $showtimeId)
                ->where('seatID', $seatID)
                ->value('lockedAt');

            if ($action === 'select') {
                if ($seatStatus != null) {
                    return redirect()->back()->with('error', "Seat {$seatNumber} is not available.");
                }
            }

            // ✅ Get current selections from session
            $selectedSeats = session('selected_seats', []);     // seatNumbers
            $selectedSeatsID = session('selected_seatsID', []); // seatIDs
            $adultCount = session('adult_count', 0);
            $childElderlyCount = session('child_elderly_count', 0);

            if ($action === 'select') {
                // ✅ Max 8 seats check
                if (count($selectedSeats) >= 8) {
                    return redirect()->back()->with('error', 'Maximum 8 seats can be selected.');
                }

                // ✅ Add if not already in session
                if (!in_array($seatID, $selectedSeatsID)) {
                    $selectedSeats[] = $seatNumber;
                    $selectedSeatsID[] = $seatID;
                    $adultCount++; // default new seat = adult
                }
            } else {
                // ✅ Remove seatNumber and seatID
                $selectedSeats = array_values(array_filter($selectedSeats, function ($seat) use ($seatNumber) {
                    return $seat !== $seatNumber;
                }));

                $selectedSeatsID = array_values(array_filter($selectedSeatsID, function ($id) use ($seatID) {
                    return $id != $seatID;
                }));

                // ✅ Adjust counts
                if ($adultCount > 0) {
                    $adultCount--;
                } elseif ($childElderlyCount > 0) {
                    $childElderlyCount--;
                }
            }

            // ✅ Store updated session
            session([
                'selected_seats' => $selectedSeats,   // seat numbers for display
                'selected_seatsID' => $selectedSeatsID, // seat IDs for logic
                'adult_count' => $adultCount,
                'child_elderly_count' => $childElderlyCount,
                'showtime_id' => $showtimeId
            ]);

            return redirect()->back();

        } catch (\Exception $ex) {
            Log::error('Error selecting seat: ' . $ex->getMessage());
            return redirect()->back()->with('error', 'An error occurred while selecting seat.');
        }
    }

    /**
     * Update pricing allocation
     */
    public function updatePricing(Request $request)
    {
        try {
            $source = $request->input('source_field');
            $totalSelectedSeats = count(session('selected_seats', []));

            if ($source === 'adult') {
                // If adult count was changed, calculate child count
                $adultCount = (int) $request->input('adult_count', 0);
                $childElderlyCount = $totalSelectedSeats - $adultCount;
            } elseif ($source === 'child') {
                // If child count was changed, calculate adult count
                $childElderlyCount = (int) $request->input('child_elderly_count', 0);
                $adultCount = $totalSelectedSeats - $childElderlyCount;
            } else {
                // Default behavior if no source is set (should not happen with the form changes)
                $adultCount = (int) $request->input('adult_count', $totalSelectedSeats);
                $childElderlyCount = 0;
            }

            // Ensure counts are not negative
            if ($adultCount < 0)
                $adultCount = 0;
            if ($childElderlyCount < 0)
                $childElderlyCount = 0;

            // Store updated counts in session
            session([
                'adult_count' => $adultCount,
                'child_elderly_count' => $childElderlyCount
            ]);

            return redirect()->back();

        } catch (\Exception $ex) {
            Log::error('Error updating pricing: ' . $ex->getMessage());
            return redirect()->back()->with('error', 'An error occurred while updating pricing.');
        }
    }

    /**
     * Clear seat selection
     */
    public function clearSelection(Request $request)
    {
        try {
            session()->forget(['selected_seats', 'selected_seatsID', 'adult_count', 'child_elderly_count']);
            return redirect()->back()->with('success', 'Selection cleared.');
        } catch (\Exception $ex) {
            Log::error('Error clearing selection: ' . $ex->getMessage());
            return redirect()->back()->with('error', 'An error occurred while clearing selection.');
        }
    }

    /**
     * Process seat selection and redirect to payment
     */
    public function proceedToPayment(Request $request)
    {
        try {
            $showtimeId = session('showtime_id') ?? $request->input('showtime_id');
            $selectedSeats = session('selected_seats', []);
            $selectedSeatsID = session('selected_seatsID', []);
            $adultCount = session('adult_count', 0);
            $childElderlyCount = session('child_elderly_count', 0);
            $useExternalApi = filter_var($request->query('use_external_api', false), FILTER_VALIDATE_BOOLEAN);

            // Validation
            if (empty($selectedSeats) || count($selectedSeats) === 0) {
                return redirect()->back()->with('error', 'Please select at least one seat.');
            }

            if (($adultCount + $childElderlyCount) !== count($selectedSeats)) {
                return redirect()->back()->with('error', 'Please allocate all selected seats to pricing categories.');
            }
            $unavailableSeats = \DB::table('seat_schedules')
                ->where('showtimeID', $showtimeId)
                ->whereIn('seatID', $selectedSeatsID)
                ->where('status', '!=', 'available')
                ->pluck('seatID')
                ->toArray();

            if (!empty($unavailableSeats)) {
                // Clear the selection since some seats are unavailable
                $this->clearSelection($request);

                return redirect()->back()->with(
                    'error',
                    'Some of your selected seats are no longer available. Please re-select.'
                );
            }

            // Check seat availability and lock seats
            $lockResult = $this->lockSeatsForPayment($showtimeId, $selectedSeats, $useExternalApi);

            if (!$lockResult['success']) {
                return redirect()->back()->with('error', $lockResult['message']);
            }

            // Create booking record
            $bookingId = $this->createBookingRecord($showtimeId, $selectedSeats, $adultCount, $childElderlyCount, $useExternalApi);

            if (!$bookingId) {
                // Unlock seats if booking creation failed
                $this->unlockSeats($showtimeId, $selectedSeats, $useExternalApi);
                return redirect()->back()->with('error', 'Failed to create booking. Please try again.');
            }

            // Store booking info in session
            session([
                'booking_id' => $bookingId,
                'payment_time_limit' => now()->addMinutes(5)
            ]);


            return redirect()->route('payment.index', ['bookingId' => $bookingId])
                ->with('success', 'Seats locked successfully. Please complete payment within 5 minutes.');

        } catch (\Exception $ex) {
            Log::error('Error processing payment: ' . $ex->getMessage());
            return redirect()->back()->with('error', 'An error occurred while processing your request.');
        }
    }

    /**
     * Calculate totals for pricing display
     */
    private function calculateTotals($adultCount, $childElderlyCount, $adultPrice, $childElderlyPrice)
    {
        $adultTotal = $adultCount * $adultPrice;
        $childElderlyTotal = $childElderlyCount * $childElderlyPrice;
        $subtotal = $adultTotal + $childElderlyTotal;

        return [
            'adult_total' => $adultTotal,
            'child_elderly_total' => $childElderlyTotal,
            'subtotal' => $subtotal,
            'final_total' => $subtotal
        ];
    }

    /**
     * Get seat layout for showtime
     */
    private function getSeatLayout($showtimeId, $useExternalApi = false)
    {
        try {
            if ($useExternalApi) {
                return $this->getSeatLayoutFromExternalApi($showtimeId);
            } else {
                return $this->getSeatLayoutFromInternalApi($showtimeId);
            }
        } catch (\Exception $e) {
            Log::error('Error getting seat layout: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get seat layout from internal API
     */
    private function getSeatLayoutFromInternalApi($showtimeId)
    {
        try {
            $response = $this->userApiController->getSeatLayout($showtimeId);

            $responseData = $response->getData(true);

            if ($response->getStatusCode() === 200 && isset($responseData['data'])) {
                // Extract and flatten the structure for easier access
                $data = $responseData['data'];

                return [
                    'showtime' => $data['showtime'],
                    'movie' => $data['movie'],
                    'cinema' => $data['cinema'],
                    'hall' => $data['hall'],
                    'seats' => $data['seat_layout'], // The actual seat data
                    'seat_price' => $data['seat_price'], // Extract the seat price
                    'meta' => $data['meta'] ?? null
                ];
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Error calling internal seat layout API: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get seat layout from external API
     */
    private function getSeatLayoutFromExternalApi($showtimeId)
    {
        try {
            $apiBaseUrl = config('app.api_base_url');
            if (empty($apiBaseUrl)) {
                Log::error('API base URL not configured');
                return null;
            }

            $apiUrl = rtrim($apiBaseUrl, '/') . "/api/v1/showtimes/{$showtimeId}/seats";

            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->get($apiUrl);

            if ($response->successful()) {
                $responseData = $response->json();

                if (isset($responseData['data'])) {
                    // Extract and flatten the structure similar to internal API
                    $data = $responseData['data'];

                    return [
                        'showtime' => $data['showtime'],
                        'movie' => $data['movie'],
                        'cinema' => $data['cinema'],
                        'hall' => $data['hall'],
                        'seats' => $data['seat_layout'], // The actual seat data
                        'seat_price' => $data['seat_price'], // Extract the seat price
                        'meta' => $data['meta'] ?? null
                    ];
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Error calling external seat layout API: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Lock seats for payment processing
     */
    private function lockSeatsForPayment($showtimeId, $selectedSeats, $useExternalApi = false)
    {
        try {
            if ($useExternalApi) {
                return $this->lockSeatsViaExternalApi($showtimeId, $selectedSeats);
            } else {
                return $this->lockSeatsViaInternalApi($showtimeId, $selectedSeats);
            }
        } catch (\Exception $e) {
            Log::error('Error locking seats: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Unable to lock seats. Please try again.'
            ];
        }
    }

    /**
     * Lock seats via internal API
     */
    private function lockSeatsViaInternalApi($showtimeId, $selectedSeats)
    {
        try {
            $request = new Request([
                'showtime_id' => $showtimeId,
                'seat_numbers' => $selectedSeats,
                'user_id' => auth()->id()
            ]);

            $response = $this->userApiController->lockSeats($request);
            $responseData = $response->getData(true);
            $statusCode = $response->getStatusCode();

            if ($statusCode === 201) {
                // All seats locked successfully
                return [
                    'success' => true,
                    'message' => 'Seats locked successfully',
                    'data' => $responseData['data']
                ];
            } elseif ($statusCode === 409) {
                // Some or all seats unavailable
                $data = $responseData['data'] ?? [];
                $failedLocks = $data['failed_locks'] ?? [];
                // Make sure it's always an array
                if (!is_array($failedLocks)) {
                    $failedLocks = [];
                }

                if (!empty($failedLocks)) {
                    // Remove failed seats from session
                    $updatedSeats = array_diff($selectedSeats, $failedLocks);
                    session(['selected_seats' => $updatedSeats]);

                    return [
                        'success' => false,
                        'message' => 'Some seats are no longer available. They have been removed from your selection.',
                        'failed' => $failedLocks,
                        'remaining' => $updatedSeats
                    ];

                }

                return [
                    'success' => false,
                    'message' => 'Unable to lock seats. They may be taken by another user.'
                ];
            } else {
                // Other error
                $error = $responseData['error'] ?? [];
                return [
                    'success' => false,
                    'message' => $error['message'] ?? 'Failed to lock seats.'
                ];
            }
        } catch (\Exception $e) {
            Log::error('Error calling internal lock seats API: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Unable to lock seats. Please try again.'
            ];
        }
    }


    /**
     * Lock seats via external API
     */
    private function lockSeatsViaExternalApi($showtimeId, $selectedSeats)
    {
        try {
            $apiBaseUrl = config('app.api_base_url');
            if (empty($apiBaseUrl)) {
                Log::error('API base URL not configured');
                return [
                    'success' => false,
                    'message' => 'Service temporarily unavailable.'
                ];
            }

            $apiUrl = rtrim($apiBaseUrl, '/') . "/api/v1/showtimes/seats/lock";

            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->post($apiUrl, [
                    'showtime_id' => $showtimeId,
                    'seat_numbers' => $selectedSeats,
                    'user_id' => auth()->id()
                ]);

            if ($response->status() === 201) {
                // All seats locked successfully
                return [
                    'success' => true,
                    'message' => 'Seats locked successfully',
                    'data' => $response->json('data')
                ];
            } elseif ($response->status() === 409) {
                // Partial failure or seats unavailable
                $data = $response->json('data', []);
                $failedLocks = $data['failed_locks'] ?? 0;

                if ($failedLocks > 0) {
                    $updatedSeats = array_diff($selectedSeats, $failedLocks);
                    session(['selected_seats' => $updatedSeats]);
                    return [
                        'success' => false,
                        'message' => 'Some seats are no longer available. Please select different seats.'
                    ];

                }

                return [
                    'success' => false,
                    'message' => 'Unable to lock seats. They may be taken by another user.'
                ];
            } else {
                // Other error
                $error = $response->json('error', []);
                return [
                    'success' => false,
                    'message' => $error['message'] ?? 'Failed to lock seats.'
                ];
            }

        } catch (\Exception $e) {
            Log::error('Error calling external lock seats API: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Unable to lock seats. Please try again.'
            ];
        }
    }

    /**
     * Create booking record
     */
    private function createBookingRecord($showtimeId, $selectedSeats, $adultCount, $childElderlyCount, $useExternalApi = false)
    {
        try {
            // Get seat pricing for total calculation
            $seatData = $this->getSeatLayout($showtimeId, $useExternalApi);
            if (!$seatData) {
                Log::error('Unable to get seat data for booking creation');
                return null;
            }

            $adultPrice = $seatData['seat_price'];
            $childElderlyPrice = $adultPrice * 0.8;
            $totalAmount = ($adultCount * $adultPrice) + ($childElderlyCount * $childElderlyPrice);

            // Create the booking record
            $booking = Booking::create([
                'showtimeID' => $showtimeId,
                'userID' => 1, // replace with session user later
                'bookingDate' => now(),
                'status' => (new PendingState())->getStatus(), // ✅ consistent state
                'totalAmount' => $totalAmount
            ]);

            // // Create booking seat records
            // $this->createBookingSeats($booking->bookingID, $selectedSeats, $adultCount, $childElderlyCount, $adultPrice, $childElderlyPrice);

            return $booking->bookingID;

        } catch (\Exception $e) {
            Log::error('Error creating booking record: ' . $e->getMessage());
             return redirect()->route('error')->with('error', 'Soory, an error occured while creating booking. We will fixed this as soon as possible (T-T)');
            
        }
    }



    /**
     * Unlock seats (release locks)
     */
    private function unlockSeats($showtimeId, $selectedSeats, $useExternalApi = false)
    {
        try {
            if ($useExternalApi) {
                return $this->unlockSeatsViaExternalApi($showtimeId, $selectedSeats);
            } else {
                return $this->unlockSeatsViaInternalApi($showtimeId, $selectedSeats);
            }
        } catch (\Exception $e) {
            Log::error('Error unlocking seats: ' . $e->getMessage());
            return false;
        }
    }

    public function cleanupExpiredBookings()
    {
        try {
            
            $expiredBookings = Booking::where('status', 'pending')
                ->where('bookingDate', '<', now()->subMinutes(5))
                ->get();

            foreach ($expiredBookings as $booking) {
                // Update booking status to timeout
                $booking->setState(new CanceledState());

                // Unlock seats for this booking
                $this->unlockSeatsForExpiredBooking($booking->bookingID, $booking->showtimeID);

                Log::info('Cleaned up expired booking', ['booking_id' => $booking->bookingID]);
            }

            Log::info('Cleanup completed', ['expired_bookings_count' => $expiredBookings->count()]);

        } catch (\Exception $e) {
            Log::error('Error cleaning up expired bookings: ' . $e->getMessage());
        }
    }

    /**
     * Unlock seats for expired booking
     */
    private function unlockSeatsForExpiredBooking($bookingId, $showtimeId)
    {
        try {
            
            \DB::table('seat_schedules')
                ->where('showtimeID', $showtimeId)
                ->where('status', 'locked')
                ->where('lockedAt', '<', now()->subMinutes(5))
                ->update([
                    'status' => 'available',
                    'lockedBy' => null,
                    'lockedAt' => null
                ]);

            Log::info('Unlocked seats for expired booking', [
                'booking_id' => $bookingId,
                'showtime_id' => $showtimeId
            ]);

        } catch (\Exception $e) {
            Log::error('Error unlocking seats for expired booking: ' . $e->getMessage());
        }
    }

    /**
     * Unlock seats via internal API
     */
    private function unlockSeatsViaInternalApi($showtimeId, $selectedSeats)
    {
        try {
            $seatController = app(SeatManagementController::class);

            $request = new Request([
                'showtime_id' => $showtimeId,
                'seat_numbers' => $selectedSeats
            ]);

            // Directly call her method
            $response = $seatController->unlockSeats($request);

            // $response is a JsonResponse
            $responseData = $response->getData(true);

            return $response->getStatusCode() === 200 && $responseData['success'] === true;

        } catch (\Exception $e) {
            Log::error('Error calling SeatManagementController@unlockSeats: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Unlock seats via external API
     */
    private function unlockSeatsViaExternalApi($showtimeId, $selectedSeats)
    {
        try {
            $apiBaseUrl = config('app.api_base_url');
            if (empty($apiBaseUrl)) {
                Log::error('API base URL not configured');
                return false;
            }

            $apiUrl = rtrim($apiBaseUrl, '/') . "/api/v1/showtimes/seats/unlock";

            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->post($apiUrl, [
                    'showtime_id' => $showtimeId,
                    'seat_numbers' => $selectedSeats,
                    'user_id' => auth()->id()
                ]);

            return $response->successful();

        } catch (\Exception $e) {
            Log::error('Error calling external unlock seats API: ' . $e->getMessage());
            return false;
        }
    }

     // Fetch a single booking detail
    public function singleBooking($bookingId, Request $request)
    {
        $userId = session('userID'); // get from session

        if (!$userId) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $booking = Booking::with([
            'showtime.movie',
            'showtime.hall.cinema',
            'bookingSeats.seat',
            'payment'
        ])
        ->where('bookingID', $bookingId)
        ->where('userID', $userId)
        ->first();

        if (!$booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        return response()->json([
            'bookingID'   => $booking->bookingID,
            'bookingDate' => $booking->bookingDate,
            'totalAmount' => $booking->totalAmount,
            'status'      => $booking->status,

            'movie' => [
                'title'    => $booking->showtime->movie->movieTitle,
                'poster'   => $booking->showtime->movie->moviePoster,
                'duration' => $booking->showtime->movie->duration,
            ],

            'showtime' => [
                'id'    => $booking->showtime->showtimeID,
                'date'  => $booking->showtime->date->toDateString(),
                'start' => $booking->showtime->startTime->format('H:i'),
                'end'   => $booking->showtime->endTime->format('H:i'),
            ],

            'cinema' => [
                'name' => $booking->showtime->hall->cinema->cinemaName ?? null,
                'hall' => $booking->showtime->hall->hallName ?? null,
            ],

            'seats' => $booking->bookingSeats->map(function ($seat) {
                return [
                    'seatNumber' => $seat->seat->seatNumber,
                    'seatRow'    => $seat->seat->seatRow,
                    'price'      => $seat->price,
                ];
            }),
        ]);
    }

    // Fetch all bookings for logged-in user
    public function allBooking(Request $request)
    {
        $userId = session('userID');

        if (!$userId) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $bookings = Booking::with(['showtime.movie', 'showtime.hall.cinema'])
            ->where('userID', $userId)
            ->get()
            ->map(function ($booking) {
                return [
                    'bookingID'   => $booking->bookingID,
                    'bookingDate' => $booking->bookingDate,
                    'totalAmount' => $booking->totalAmount,
                    'status'      => $booking->status,
                    'movie'       => $booking->showtime->movie->movieTitle,
                    'cinema'      => $booking->showtime->hall->cinema->name ?? null,
                    'hall'        => $booking->showtime->hall->hallName ?? null,
                    'date'        => $booking->showtime->date->toDateString(),
                    'start'       => $booking->showtime->startTime->format('H:i'),
                ];
            });

        return response()->json($bookings);
    }



}