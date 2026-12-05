<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\HasilKlasifikasiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RiwayatController;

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

// API Penerimaan Hasil Klasifikasi CNN
Route::post('/hasil-klasifikasi', [HasilKlasifikasiController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('api.hasil-klasifikasi.store');

    // API Riwayat Pemantauan Mobile
Route::get('/riwayat', [RiwayatController::class, 'index'])
    ->middleware(['firebase.auth', 'throttle:60,1'])
    ->name('api.riwayat');