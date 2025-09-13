@extends('layout')

@section('title', 'Seat Selection')

@vite(['resources/css/StyleSheet2.css'])

@section('content')
    <div class="container">
        <!-- Display Messages -->
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <!-- Header with Movie Info -->
        <div class="header">
            <div class="movie-info">
                <img src="{{ $showtimeDetails['poster_url'] ?? '/images/default-movie.jpg' }}"
                    alt="{{ $showtimeDetails['movie_title'] }}" class="movie-poster">
                <div class="movie-details">
                    <h2>{{ $showtimeDetails['movie_title'] }}</h2>
                    <div class="booking-info">
                        <div><span>Cinema:</span> {{ $showtimeDetails['cinema_name'] }}</div>
                        <div><span>Date:</span>
                            {{ \Carbon\Carbon::parse($showtimeDetails['showtime_date'])->format('l, d M Y') }}</div>
                        <div><span>Time:</span>
                            {{ \Carbon\Carbon::parse($showtimeDetails['showtime_date'])->format('g:i A') }}</div>
                        <div><span>Base price per seat:</span> RM {{ number_format($showtimeDetails['price'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cinema Layout -->
        <div class="cinema-container">
            <div class="screen"></div>

            <!-- Seat Grid -->
            <div class="seat-grid" id="seatGrid">

                @if(isset($seatData['seats']['rows']) && count($seatData['seats']['rows']) > 0)
                    {{-- Loop through each row from the 'seats' key --}}
                    <div class="seat-map-container">
                        @foreach($seatData['seats']['rows'] as $row)
                            <div class="seat-row">
                                <div class="row-label">{{ $row['rowLetter'] }}</div>
                                <div class="seats">
                                    @foreach($row['seats'] as $seat)

                                        @php
                                            $seatID = $seat['seatID'];
                                            $seatNumber = $seat['seatNumber'];
                                            $displayNumber = substr($seatNumber, 1);

                                            // Normalize status to lowercase
                                            $status = strtolower($seat['status']);

                                            $isBooked = $status === 'reserved';
                                            $isDisabled = $status === 'disabled' || $status === 'locked';
                                            // The $selectedSeats variable should be passed from your controller
                                            $isSelected = in_array($seatNumber, $selectedSeats ?? []);
                                        @endphp

                                        {{-- Render disabled or booked seats as non-interactive divs --}}
                                        @if($isBooked || $isDisabled)
                                            <div class="seat occupied" title="Seat {{ $seatNumber }} - Not Available">
                                                {{ $displayNumber }}
                                            </div>
                                        @else
                                            {{-- Render available seats as clickable buttons --}}
                                            <form method="POST" action="{{ route('booking.select-seat') }}" style="display: inline;">
                                                @csrf
                                                <input type="hidden" name="seat" value="{{ $seatNumber }}">
                                                <input type="hidden" name="seatID" value="{{ $seatID }}">
                                                <input type="hidden" name="showtime_id" value="{{ $showtime['id'] ?? $showtimeId }}">
                                                <input type="hidden" name="action" value="{{ $isSelected ? 'deselect' : 'select' }}">
                                                <button type="submit" class="seat available {{ $isSelected ? 'selected' : '' }}"
                                                    title="Seat {{ $seatNumber }} - Click to {{ $isSelected ? 'select' : 'deselect' }}">
                                                    {{ $displayNumber }}
                                                </button>
                                            </form>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                        @endforeach
                    </div>
                @else
                    <div class="no-seats-message">
                        <p>No seats available for this showtime.</p>
                    </div>
                @endif

            </div>

            <!-- Legend -->
            <div class="legend">
                <div class="legend-item">
                    <div class="legend-seat available"></div>
                    <span>Available</span>
                </div>
                <div class="legend-item">
                    <div class="legend-seat occupied"></div>
                    <span>Occupied</span>
                </div>
                <div class="legend-item">
                    <div class="legend-seat selected"></div>
                    <span>Selected</span>
                </div>
            </div>
        </div>
       

        <!-- Enhanced Pricing Section -->
        <div class="pricing-section">
            <div class="pricing-header">
                <h3>Ticket Pricing</h3>
            </div>

            <!-- Static Pricing Rates -->
            <div class="pricing-rates">
                <div class="rate-item">Adult: RM {{ number_format($adultPrice, 2) }} per seat</div>
                <div class="rate-item">Child/Elderly/Disabled: RM {{ number_format($childElderlyPrice, 2) }} per seat</div>
            </div>

            @if(count($selectedSeats) === 0)
                <!-- No seats selected message -->
                <div class="no-seats-message">
                    <p>Select seats to see detailed pricing breakdown</p>
                </div>
            @else
                <!-- Pricing Breakdown Form -->
                <form method="POST" action="{{ route('booking.update-pricing') }}" class="pricing-form">
                    @csrf
                    <input type="hidden" name="showtime_id" value="{{ $showtimeId }}">
                    {{-- Add this hidden input to track the source of the change --}}
                    <input type="hidden" name="source_field" id="source_field" value="">

                    <div class="pricing-breakdown">
                        <div class="pricing-row">
                            <span class="pricing-label-text">Adult (RM {{ number_format($adultPrice, 2) }} each):</span>
                            {{-- Update the onchange event --}}
                            <select name="adult_count" class="pricing-dropdown"
                                onchange="document.getElementById('source_field').value='adult'; this.form.submit()">
                                @for($i = 0; $i <= count($selectedSeats); $i++)
                                    <option value="{{ $i }}" {{ $adultCount == $i ? 'selected' : '' }}>{{ $i }}</option>
                                @endfor
                            </select>
                            <span class="pricing-amount-text">RM {{ number_format($totals['adult_total'], 2) }}</span>
                        </div>

                        <div class="pricing-row">
                            <span class="pricing-label-text">Child/Elderly/Disabled (RM
                                {{ number_format($childElderlyPrice, 2) }} each):</span>
                            {{-- Update the onchange event --}}
                            <select name="child_elderly_count" class="pricing-dropdown"
                                onchange="document.getElementById('source_field').value='child'; this.form.submit()">
                                @for($i = 0; $i <= count($selectedSeats); $i++)
                                    <option value="{{ $i }}" {{ $childElderlyCount == $i ? 'selected' : '' }}>{{ $i }}</option>
                                @endfor
                            </select>
                            <span class="pricing-amount-text">RM {{ number_format($totals['child_elderly_total'], 2) }}</span>
                        </div>

                        {{-- The rest of your form... --}}
                    </div>
                </form>

                <!-- Final Total -->
                <div class="total-row">
                    <span class="total-label">Total:</span>
                    <span class="total-amount">RM {{ number_format($totals['final_total'], 2) }}</span>
                </div>
            @endif
        </div>

        <!-- Selection Summary -->
        <div class="selection-summary">
            <div class="summary-content">
                <div class="selected-seats">
                    <h3>Selected Seats</h3>
                    <div class="seat-list">
                        @if(count($selectedSeats) > 0)
                            {{ implode(', ', $selectedSeats) }}
                        @else
                            No seats selected
                        @endif
                    </div>
                </div>
                <div class="price-section">
                    <div class="total-price">
                        RM {{ number_format($totals['final_total'], 2) }}
                    </div>

                    <div class="action-buttons">
                        @if(count($selectedSeats) > 0)
                            <!-- Clear Selection Button -->
                            <form method="POST" action="{{ route('booking.clear-selection') }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary">Clear Selection</button>
                            </form>

                            <!-- Continue to Payment Button -->
                            @if(($adultCount + $childElderlyCount) === count($selectedSeats))
                                <form method="POST" action="{{ route('booking.proceed-payment') }}">
                                    @csrf
                                    <input type="hidden" name="use_external_api" value="{{ $useExternalApi ? 'true' : 'false' }}">
                                    <button type="submit" class="continue-btn">Continue to Payment</button>
                                </form>
                            @else
                                <button class="continue-btn" disabled>Continue to Payment</button>
                            @endif
                        @else
                            <button class="continue-btn" disabled>Continue to Payment</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection