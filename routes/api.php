<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmailAuthController;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::prefix('email')->group(function(){
    Route::post('/register',[EmailAuthController::class,'register']);
    Route::post('/verify-otp',[EmailAuthController::class,'verifyEmail'])->middleware('throttle:5,1');
    Route::post('/resend-otp',[EmailAuthController::class,'resendOtp'])->middleware('throttle:5,1');
    Route::post('/login',[EmailAuthController::class,'login'])->middleware('throttle:10,1');
});

Route::post('/forgot-password',[EmailAuthController::class,'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password',[EmailAuthController::class,'resetPassword'])->middleware('throttle:5,1');

/*
|--------------------------------------------------------------------------
| Logged-in users (borrower and admin)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // --- Account (Zakia) ---
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']); // POST because it can upload a file

    // --- Orders of the borrower (Zakia) ---
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
    Route::patch('/orders/{id}/receive', [OrderController::class, 'receive'])->whereNumber('id');

    // --- Browse books, favorites, notifications (Raghad) ---
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);
    Route::get('books', [BookController::class, 'index']);
    Route::get('books/{book}', [BookController::class, 'show']);

    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::post('favorites/{book}/toggle', [FavoriteController::class, 'toggle']);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::patch('notifications/{notification}/mark-as-read', [NotificationController::class, 'markAsRead']);

    /*
    |----------------------------------------------------------------------
    | Admin only (library owner)
    |----------------------------------------------------------------------
    */
    Route::middleware('admin')->group(function () {

        // Reports (Raghad)
        Route::get('reports/orders', [ReportController::class, 'ordersReport']);
        Route::get('reports/borrowed-books', [ReportController::class, 'borrowedBooksReport']);

        Route::prefix('admin')->group(function () {
            // Orders (Zakia)
            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
            Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus']);
            Route::patch('/orders/{order}/payment-status', [AdminOrderController::class, 'updatePaymentStatus']);

            // Categories and books (Raghad)
            Route::post('categories', [CategoryController::class, 'store']);
            Route::match(['put', 'patch'], 'categories/{category}', [CategoryController::class, 'update']);
            Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

            Route::post('books', [BookController::class, 'store']);
            Route::match(['put', 'patch'], 'books/{book}', [BookController::class, 'update']);
            Route::delete('books/{book}', [BookController::class, 'destroy']);
        });
    });
});
