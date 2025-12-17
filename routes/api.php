<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EventSpaceController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public endpoints (no authentication required)
Route::post('/bookings', [BookingController::class, 'store']);
Route::get('/event-spaces', [EventSpaceController::class, 'index']);

// Authenticated API routes
Route::middleware('auth:sanctum')->group(function () {

    // Current user
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Profile management
    Route::prefix('admin')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    });

    // Admin routes (for superadmin, admin, and technician)
    Route::prefix('admin')->group(function () {

        // Dashboard
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

        // Bookings
        Route::apiResource('bookings', BookingController::class);
        Route::get('/bookings/calendar', [BookingController::class, 'calendar']);
        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus']);
        Route::post('/bookings/{booking}/assign-technicians', [BookingController::class, 'assignTechnicians']);
        Route::delete('/bookings/{booking}/technicians/{technician}', [BookingController::class, 'unassignTechnician']);

        // Users (Superadmin only)
        Route::apiResource('users', UserController::class);
        Route::get('/users/technicians', [UserController::class, 'technicians']);

        // Event Spaces (Superadmin only)
        Route::apiResource('event-spaces', EventSpaceController::class)->except(['index']);

        // Activity Logs
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    });
});
