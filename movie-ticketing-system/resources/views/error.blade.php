@extends('layout')

@section('title', 'Payment Result - Cinema Booking')
@vite(['resources/css/payment.css'])

@section('content')
    <div class="flex flex-col items-center justify-center min-h-[60vh] text-center">
        {{-- Error message --}}
        @if(session('error'))
            <p class="text-red-600 text-xl font-semibold">
                {{ session('error') }}
            </p>
        @else
            <p class="text-red-600 text-xl font-semibold">
                An unexpected error occurred. Please try again later.
            </p>
        @endif

        {{-- Back to home link --}}
        <div class="mt-6">
            <a href="{{ route('booking.index') }}" class="text-blue-600 hover:underline text-lg">
                Return to Booking
            </a>
        </div>
    </div>
@endsection