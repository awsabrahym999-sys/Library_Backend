<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('resend-otp', [UserController::class, 'ResendOtp'])
    ->middleware('throttle:3,1');

Route::post('verify-otp', [UserController::class, 'VerifyOtp'])
    ->middleware('throttle:10,1');

Route::post('register',[UserController::class,'Register']);
Route::post('login',[UserController::class,'Login']);
Route::post('logout',[UserController::class,'logout'])->middleware('auth:sanctum');
Route::middleware('auth:sanctum')->group(function () {




Route::patch('/orders/{id}/books/{bookId}/return',
    [OrderController::class, 'returnBook']);
     
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders',
    [OrderController::class, 'index']);

Route::patch('/orders/{id}/status',
    [OrderController::class, 'updateStatus']);
Route::get('/categories/search', [CategoryController::class, 'search']);

    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::get('/notifications',
        [NotificationController::class, 'index']);

    Route::patch('/notifications/read-all',
        [NotificationController::class, 'markAllAsRead']);

    Route::patch('/notifications/{id}/read',
        [NotificationController::class, 'markAsRead']);

    Route::middleware('CheckUser')->group(function () {

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::get('/reports/orders', [ReportController::class, 'ordersReport']);

Route::get('/reports/books', [ReportController::class, 'booksReport']);
        Route::put('/categories/{id}', [CategoryController::class, 'update']);

        Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

        

    });
      Route::middleware('auth:sanctum')->group(function () {

    // User & Admin
    Route::get('/books/search', [BookController::class, 'search']);
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{id}', [BookController::class, 'show']);
    Route::get('/favorites', [FavoriteController::class, 'index']);

Route::post('/favorites', [FavoriteController::class, 'store']);

Route::delete('/favorites/{book_id}', [FavoriteController::class, 'destroy']);


    // Admin Only
    Route::middleware(AdminMiddleware::class)->group(function () {

        Route::post('/books', [BookController::class, 'store']);
        Route::patch('/books/{id}', [BookController::class, 'update']);
       Route::patch('/orders/{id}/payment-status',
    [OrderController::class, 'updatePaymentStatus']);
    });
});
});