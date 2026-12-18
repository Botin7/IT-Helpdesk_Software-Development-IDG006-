<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\TicketCommentController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;


// Public Authentication Endpoint
Route::post('/login', [AuthController::class, 'login']);

// Protected Sanctum Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Tickets & Comments
    Route::apiResource('tickets', TicketController::class);
    Route::post('/tickets/{ticket}/comments', [TicketCommentController::class, 'store']);

    // Notifications (In-App Bell)
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    // CSV & PDF Reports
    Route::get('/reports/tickets/csv', [ReportController::class, 'exportTicketsCsv']);
    Route::get('/reports/tickets/pdf', [ReportController::class, 'exportTicketsPdf']);

    // Shared Lookups
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/technicians', fn () => app(UserController::class)->index(
        request()->merge(['role' => 'technician'])
    ));

    // My Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);

    // Administrator-Only Routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class)->except(['show']);
        Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
        Route::get('/reports/technicians/pdf', [ReportController::class, 'exportTechnicianPerformancePdf']);
    });
});
