<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;

// Public authentication route
Route::post('/login', [AuthController::class, 'login']);

// Public event routes
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);

// Public event registration
Route::post('/registrations', [RegistrationController::class, 'store']);

// Protected administrator routes
Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);

    // Registration management
    Route::get('/registrations', [RegistrationController::class, 'index']);

    // Event management
    Route::post('/events', [EventController::class, 'store']);
    Route::put('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);

});

// Default authenticated user route
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');