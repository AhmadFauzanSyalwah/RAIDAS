<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\HasilKlasifikasiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RiwayatController;
use App\Http\Controllers\KontrolController;

Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API RAIDAS berhasil diakses.',
    ]);
});

// Registrasi token FCM perangkat
Route::post('/device-tokens', [DeviceTokenController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('api.device-tokens.store');

// Menonaktifkan token FCM saat pengguna logout
Route::post('/device-tokens/deactivate', [DeviceTokenController::class, 'deactivate'])
    ->middleware('throttle:30,1')
    ->name('api.device-tokens.deactivate');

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

// Kontrol sistem dari aplikasi RAIDAS Mobile
Route::middleware(['firebase.auth', 'throttle:30,1'])->group(function () {
    Route::post('/kontrol/ambil', [KontrolController::class, 'ambil'])
        ->name('api.kontrol.ambil');

    Route::post('/kontrol/led', [KontrolController::class, 'led'])
        ->name('api.kontrol.led');

    // Riwayat aktivitas kontrol LED
    Route::get('/kontrol/led/aktivitas', [KontrolController::class, 'aktivitasLed'])
        ->name('api.kontrol.led.aktivitas');

    Route::post('/kontrol/interval', [KontrolController::class, 'interval'])
        ->name('api.kontrol.interval');
});