<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MovieManagementController;
use App\Http\Controllers\HallManagementController;
use App\Http\Controllers\SeatManagementController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Api\ForumController;
use App\Http\Controllers\Api\PostController;
/*
|--------------------------------------------------------------------------
| API Routes for User Module Integration
|--------------------------------------------------------------------------
|
| These routes provide RESTful API access to cinema data for user modules.
| All routes are prefixed with /api and include CORS support.
|
*/



// User API Routes - Single Controller
Route::prefix('v1')->group(function () {
    // Cinema endpoints
    Route::get('/cinemas', [UserApiController::class, 'getCinemas'])->name('api.cinemas.index');
    Route::get('/cinemas/{id}', [UserApiController::class, 'getCinema'])->name('api.cinemas.show');

    // Movie endpoints
    Route::get('/movies', [UserApiController::class, 'getMovies'])->name('api.movies.index');
    Route::get('/movies/{id}', [UserApiController::class, 'getMovie'])->name('api.movies.show');

    // Showtime endpoints
    Route::get('/showtimes', [UserApiController::class, 'getShowtimes'])->name('api.showtimes.index');

    // Seat Layout endpoints
    Route::get('/seat-layouts/{showtime_id}', [UserApiController::class, 'getSeatLayout'])->name('api.seat-layouts.show');

    // Seat Reservation endpoints
    Route::post('/seat-reservations', [UserApiController::class, 'lockSeats'])->name('api.seat-reservations.store');

    Route::get('/singlebooking/{id}', [BookingController::class, 'singleBooking']);
    Route::get('/allbooking', [BookingController::class, 'allBooking']);

    Route::get('/forum', [ForumController::class, 'index']);
    Route::get('/forum/hashtags', [ForumController::class, 'hashtags']);
    Route::get('/forum/{id}', [ForumController::class, 'show']);
    Route::get('/forum/{id}/comments', [ForumController::class, 'getComments']);
});

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Forum interactions
    Route::post('/forum/{id}/like', [ForumController::class, 'toggleLike']);
    Route::post('/forum/{id}/comments', [ForumController::class, 'addComment']);
    Route::delete('/comments/{id}', [ForumController::class, 'deleteComment']);
    
    // Post management
    Route::post('/posts', [PostController::class, 'store']);
    Route::put('/posts/{id}', [PostController::class, 'update']);
    Route::delete('/posts/{id}', [PostController::class, 'destroy']);
    Route::get('/posts/user-posts', [PostController::class, 'userPosts']);
});
