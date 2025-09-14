<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MovieManagementController;
use App\Http\Controllers\HallManagementController;
use App\Http\Controllers\SeatManagementController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BookingHistoryController;
use App\Http\Controllers\ForumController;

// ==========================================
// CUSTOMER AUTHENTICATION ROUTES
// ==========================================
// Login and Registration
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'handleLogin'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'handleRegister'])->name('register.post');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout.post');

// Email check endpoint (AJAX)
Route::post('/check-email', [AuthController::class, 'checkEmail'])->name('check.email');

// ==========================================
// CUSTOMER PROFILE ROUTES
// ==========================================
Route::prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'index'])->name('index');
    Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
    Route::post('/update', [ProfileController::class, 'update'])->name('update');
    Route::get('/delete-confirm', [ProfileController::class, 'confirmDelete'])->name('delete.confirm');
    Route::post('/delete', [ProfileController::class, 'delete'])->name('delete');
    Route::post('/check-email', [ProfileController::class, 'checkEmail'])->name('check.email');
});

// ==========================================
// CUSTOMER BOOKING HISTORY ROUTES
// ==========================================
Route::prefix('my-bookings')->name('booking.')->group(function () {
    Route::get('/', [BookingHistoryController::class, 'index'])->name('history');
    Route::get('/{booking}', [BookingHistoryController::class, 'show'])->name('show');
    Route::get('/{booking}/ticket', [BookingHistoryController::class, 'ticket'])->name('ticket');
    Route::post('/{booking}/cancel', [BookingHistoryController::class, 'cancel'])->name('cancel');
    Route::get('/{booking}/qr', [BookingHistoryController::class, 'qr'])->name('qr');
    Route::post('/filter', [BookingHistoryController::class, 'filter'])->name('filter');
});

// ==========================================
// ADMIN ROUTES (EXISTING)
// ==========================================
Route::prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'getDashboardData'])->name('admin.dashboard.data');
    Route::get('/dashboard/filter-shows', [DashboardController::class, 'filterRunningShows'])->name('admin.dashboard.filter-shows');
    Route::get('/dashboard/statistics', [DashboardController::class, 'getCinemaStatistics'])->name('admin.dashboard.statistics');

    // Movie Management Routes - GET requests
    Route::get('/movies', [MovieManagementController::class, 'index'])->name('admin.movies.index');
    Route::get('/movies/get-movies', [MovieManagementController::class, 'getMovies'])->name('admin.movies.get');
    Route::get('/movies/showtimes', [MovieManagementController::class, 'getShowtimes'])->name('admin.movies.showtimes');
    Route::get('/movies/halls', [MovieManagementController::class, 'getHalls'])->name('admin.movies.halls');
    Route::get('/movies/{id}', [MovieManagementController::class, 'show'])->name('admin.movies.show');
    Route::get('/movies/check-time-conflict', [MovieManagementController::class, 'checkTimeConflict'])->name('admin.movies.check-conflict');
    
    // Movie Management Routes - POST/PUT/DELETE requests
    Route::post('/movies', [MovieManagementController::class, 'store'])->name('admin.movies.store');
    Route::put('/movies/{id}', [MovieManagementController::class, 'update'])->name('admin.movies.update');
    Route::delete('/movies/{id}', [MovieManagementController::class, 'destroy'])->name('admin.movies.destroy');
    
    // Hall Management Routes
    Route::get('/halls', [HallManagementController::class, 'index'])->name('admin.halls.index');
    Route::get('/halls/status', [HallManagementController::class, 'getHallStatus'])->name('admin.halls.status');
    Route::get('/halls/{hall}', [HallManagementController::class, 'show'])->name('admin.halls.show');
    Route::post('/halls', [HallManagementController::class, 'store'])->name('admin.halls.store');
    Route::put('/halls/{hall}', [HallManagementController::class, 'update'])->name('admin.halls.update');
    Route::delete('/halls/{hall}', [HallManagementController::class, 'destroy'])->name('admin.halls.destroy');
    Route::post('/halls/{hall}/assign-movie', [HallManagementController::class, 'assignMovie'])->name('admin.halls.assign-movie');
    Route::post('/halls/check-conflict', [HallManagementController::class, 'checkConflict'])->name('admin.halls.check-conflict');
    Route::delete('/halls/{hallId}/remove-movie/{showtimeId}', [HallManagementController::class, 'removeMovie'])->name('admin.halls.remove-movie');
    
    // Seat Management Routes
    Route::get('/seats', [SeatManagementController::class, 'index'])->name('admin.seats.index');
    Route::get('/seats/layout', [SeatManagementController::class, 'getSeatLayout'])->name('admin.seats.layout');
    Route::post('/seats/price', [SeatManagementController::class, 'updateSeatPrice'])->name('admin.seats.price');
    Route::post('/seats/{hallId}/add', [SeatManagementController::class, 'addSeats'])->name('admin.seats.add');
    Route::post('/seats/{seatId}/status', [SeatManagementController::class, 'updateSeatStatus'])->name('admin.seats.status');
    Route::post('/seats/{hallId}/delete', [SeatManagementController::class, 'deleteSeats'])->name('admin.seats.delete');
    Route::post('/seats/lock', [SeatManagementController::class, 'lockSeats'])->name('admin.seats.lock');
    Route::post('/seats/unlock', [SeatManagementController::class, 'unlockSeats'])->name('admin.seats.unlock');
    Route::post('/seats/reserve', [SeatManagementController::class, 'reserveSeats'])->name('admin.seats.reserve');
    Route::post('/seats/cleanup-expired-locks', [SeatManagementController::class, 'cleanupExpiredLocks'])->name('admin.seats.cleanup');
});


Route::prefix('booking')->name('booking.')->group(function () {
    // Existing routes
    Route::get('/', [BookingController::class, 'index'])->name('index');

    // Movie details route - handles all parameter combinations
    Route::get('/movie/{id}', [BookingController::class, 'movieDetails'])->name('moviedetail');


    // Seat selection route (you'll need to implement this controller method)
    Route::get('/seat-selection', [BookingController::class, 'seatSelection'])->name('seat-selection');
    Route::post('/select-seat', [BookingController::class, 'selectSeat'])->name('select-seat');
    Route::post('/update-pricing', [BookingController::class, 'updatepricing'])->name('update-pricing');
    Route::post('/clear-selection', [BookingController::class, 'clearSelection'])->name('clear-selection');
    Route::post('/proceed-payment', [BookingController::class, 'proceedToPayment'])->name('proceed-payment');

});

// Show payment page
Route::get('/payment/{bookingId?}', [PaymentController::class, 'index'])->name('payment.index');

// Process payment
Route::post('/payment/process', [PaymentController::class, 'processPayment'])->name('payment.process');

// Cancel booking
Route::post('/payment/cancel', [PaymentController::class, 'cancelBooking'])->name('payment.cancel');

// Handle timeout (AJAX)
Route::post('/payment/timeout', [PaymentController::class, 'handleTimeout'])->name('payment.timeout');

// Generate QR code for e-wallet payment (AJAX)
Route::post('/payment/generate-qr', [PaymentController::class, 'generateQRCode'])->name('payment.generate-qr');

// Show payment result page
Route::get('/payment/result/{status}/{bookingId?}/{paymentMethod?}/{amount?}', [PaymentController::class, 'showPaymentResult'])
    ->name('payment.result');

Route::get('/error', function () {
    return view('error');
})->name('error');

Route::get('/', function () {
    return redirect('/forum');
});

// Forum routes
Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
Route::get('/forum/create', [ForumController::class, 'create'])->name('forum.create');
Route::post('/forum', [ForumController::class, 'store'])->name('forum.store');
Route::get('/forum/history', [ForumController::class, 'history'])->name('forum.history');

// Post interaction routes
Route::post('/forum/{id}/like', [ForumController::class, 'toggleLike'])->name('forum.like');
Route::post('/forum/{id}/comment', [ForumController::class, 'addComment'])->name('forum.comment');
Route::get('/forum/post/{id}/comments', [ForumController::class, 'getComments'])->name('forum.comments');
Route::delete('/forum/{id}', [ForumController::class, 'deletePost'])->name('forum.delete');
Route::get('/forum/{id}/edit', [ForumController::class, 'edit'])->name('forum.edit');
Route::put('/forum/{id}', [ForumController::class, 'update'])->name('forum.update');

// Test routes for debugging image upload
Route::get('/test-upload', function () {
    return view('test-upload');
});

Route::post('/test-upload', function (Illuminate\Http\Request $request) {
    \Log::info('Test upload attempted', [
        'has_file' => $request->hasFile('test_image'),
        'request_all' => $request->all()
    ]);
    
    if ($request->hasFile('test_image')) {
        $file = $request->file('test_image');
        \Log::info('File details', [
            'name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'extension' => $file->getClientOriginalExtension()
        ]);
        
        try {
            $path = $file->store('test-uploads', 'public');
            \Log::info('File stored successfully', ['path' => $path]);
            return redirect()->back()->with('success', 'File uploaded successfully! Path: ' . $path);
        } catch (\Exception $e) {
            \Log::error('File upload failed', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }
    
    return redirect()->back()->with('error', 'No file selected');
});

// Image serving route for resources/image/forum uploads
Route::get('/image/forum/{filename}', function ($filename) {
    $path = resource_path('image/forum/' . $filename);
    
    if (!file_exists($path)) {
        abort(404);
    }
    
    $file = file_get_contents($path);
    $mimeType = mime_content_type($path);
    
    return response($file, 200)->header('Content-Type', $mimeType);
})->where('filename', '.*');

// Debug route to check current user
Route::get('/debug-user', function () {
    $user = Auth::user();
    if ($user) {
        return response()->json([
            'authenticated' => true,
            'user_id' => $user->userID,
            'email' => $user->email,
            'name' => $user->name
        ]);
    }
    return response()->json(['authenticated' => false]);
});

// Statistics routes
Route::get('/forum/{id}/stats', [ForumController::class, 'getPostStats'])->name('forum.stats');
Route::get('/user/stats', [ForumController::class, 'getUserStats'])->name('user.stats');

// Search routes
Route::get('/forum/search', [ForumController::class, 'searchPosts'])->name('forum.search');

// Real-time routes (custom authentication handled in controller)
Route::get('/realtime/stream', [App\Http\Controllers\RealtimeController::class, 'stream'])->name('realtime.stream');
Route::get('/realtime/stats', [App\Http\Controllers\RealtimeController::class, 'getStats'])->name('realtime.stats');
Route::get('/realtime/post/{id}', [App\Http\Controllers\RealtimeController::class, 'getPostUpdates'])->name('realtime.post');
Route::get('/realtime/user/{id}', [App\Http\Controllers\RealtimeController::class, 'getUserActivity'])->name('realtime.user');
Route::post('/realtime/broadcast', [App\Http\Controllers\RealtimeController::class, 'broadcastEvent'])->name('realtime.broadcast');
Route::get('/realtime/dashboard', function () {
    return view('realtime-dashboard');
})->name('realtime.dashboard');

// Test endpoint for realtime connection
Route::get('/realtime/test', function () {
    if (!session('user_id')) {
        return response('Unauthorized', 401);
    }
    
    return response()->json([
        'status' => 'ok',
        'user_id' => session('user_id'),
        'message' => 'Realtime test endpoint working'
    ]);
})->name('realtime.test');

// Test endpoint for like functionality
Route::get('/test-like/{postId}', function ($postId) {
    if (!session('user_id')) {
        return response('Unauthorized', 401);
    }
    
    $post = \App\Models\Post::find($postId);
    if (!$post) {
        return response('Post not found', 404);
    }
    
    $userId = session('user_id');
    $isLiked = $post->isLikedBy($userId);
    $likeCount = $post->like_count;
    
    return response()->json([
        'post_id' => $postId,
        'user_id' => $userId,
        'is_liked' => $isLiked,
        'like_count' => $likeCount,
        'noOfLikes' => $post->noOfLikes,
        'total_likes_in_db' => $post->likes()->count()
    ]);
})->name('test.like');

// Test endpoint for comment functionality
Route::get('/test-comment/{postId}', function ($postId) {
    if (!session('user_id')) {
        return response('Unauthorized', 401);
    }
    
    $post = \App\Models\Post::find($postId);
    if (!$post) {
        return response('Post not found', 404);
    }
    
    $commentCount = $post->comment_count;
    $totalCommentsInDb = $post->comments()->count();
    
    return response()->json([
        'post_id' => $postId,
        'comment_count' => $commentCount,
        'noOfComments' => $post->noOfComments,
        'total_comments_in_db' => $totalCommentsInDb,
        'comments' => $post->comments()->with('user')->get()->map(function($comment) {
            return [
                'id' => $comment->id,
                'content' => $comment->content,
                'author' => $comment->user->name ?? 'Unknown',
                'created_at' => $comment->created_at
            ];
        })
    ]);
})->name('test.comment');

// Test page route
Route::get('/test-api', function () {
    return view('test-api');
})->name('test.api');




// Root redirect - go to booking page if logged in, otherwise login
Route::get('/', function () {
    if (session('user_id')) {
        return redirect('/booking');
    }
    return redirect('/login');
});