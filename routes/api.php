<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\AdminController;

/*
|--------------------------------------------------------------------------
| API Routes — Module 25: User Management System
|--------------------------------------------------------------------------
*/

// ─── Public Routes (no auth required) ────────────────────────────────────────

Route::prefix('auth')->group(function () {

    Route::post('/register',        [AuthController::class, 'register']);
    Route::post('/login',           [AuthController::class, 'login']);

    // Password Reset
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink']);
    Route::post('/reset-password',  [PasswordResetController::class, 'resetPassword']);
});


// ─── Protected Routes (JWT required) ─────────────────────────────────────────

Route::middleware('auth:api')->group(function () {

    // Auth Management
    Route::prefix('auth')->group(function () {
        Route::post('/logout',  [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::get('/me',       [AuthController::class, 'profile']);
    });

    // User Profile Management
    Route::prefix('profile')->group(function () {
        Route::get('/',                  [AuthController::class, 'profile']);
        Route::put('/update',            [AuthController::class, 'updateProfile']);
        Route::post('/upload-image',     [AuthController::class, 'uploadProfileImage']);
        Route::put('/change-password',   [AuthController::class, 'changePassword']);
    });


    // ─── Admin Routes (role: admin only) ─────────────────────────────────────

    Route::middleware('is_admin')->prefix('admin')->group(function () {

        // User CRUD
        Route::get('/users',                  [AdminController::class, 'index']);
        Route::get('/users/{id}',             [AdminController::class, 'show']);
        Route::put('/users/{id}',             [AdminController::class, 'update']);
        Route::delete('/users/{id}',          [AdminController::class, 'destroy']);

        // Toggle Active/Inactive
        Route::patch('/users/{id}/toggle-status', [AdminController::class, 'toggleStatus']);

        // Stats
        Route::get('/stats',                  [AdminController::class, 'stats']);
    });
});