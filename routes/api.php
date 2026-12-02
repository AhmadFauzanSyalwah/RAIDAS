<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokenController;
use Illuminate\Support\Facades\Route;

Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API RAIDAS berhasil diakses.',
    ]);
});

Route::post('/device-tokens', [DeviceTokenController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('api.device-tokens.store');

// API Dashboard Mobile
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['firebase.auth', 'throttle:60,1'])
    ->name('api.dashboard');