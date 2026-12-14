<?php

use App\Http\Controllers\AmbilDataController;
use App\Http\Controllers\Api\PengaduanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\KontrolController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/beranda');

Route::view('/tentang-raidas', 'tentang-raidas')->name('tentang');

Route::get('/tentang-raidas/unduh/srs', function () {
    $candidates = [
        public_path('docs/DOKUMEN SOFTWARE REQUIREMENTS SPECIFICATION.pdf'),
        public_path('docs/DOKUMEN SOFTWARE REQUIREMENTS SPECIFICATION_2.pdf'),
    ];

    foreach ($candidates as $path) {
        if (is_file($path)) {
            return response()->download($path, basename($path));
        }
    }

    abort(404, 'File Dokumen SRS tidak ditemukan.');
})->name('tentang.unduh.srs');

Route::get('/tentang-raidas/unduh/panduan', function () {
    $candidates = [
        public_path('docs/Panduan Penggunaan Website_RAIDAS.pdf'),
        public_path('docs/Panduan Penggunaan Website_RAIDAS_2.pdf'),
    ];

    foreach ($candidates as $path) {
        if (is_file($path)) {
            return response()->download($path, basename($path));
        }
    }

    abort(404, 'File Panduan Penggunaan Website tidak ditemukan.');
})->name('tentang.unduh.panduan');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'destroy'])->name('logout');

    // Halaman & aksi Pengaduan Warga (Admin Web)
    Route::get('/pengaduan', function () {
        return view('pengaduan.index');
    })->name('pengaduan');
    Route::get('/pengaduan/data', [PengaduanController::class, 'adminIndex'])->name('pengaduan.data');
    Route::patch('/pengaduan/{pengaduan}', [PengaduanController::class, 'adminUpdate'])->name('pengaduan.update');
    Route::delete('/pengaduan/{pengaduan}', [PengaduanController::class, 'adminDestroy'])->name('pengaduan.destroy');

    Route::get('/beranda', [HalamanController::class, 'beranda'])->name('beranda');
    Route::post('/beranda/ambil-data', [AmbilDataController::class, 'ambil'])->name('beranda.ambil');
    Route::get('/beranda/pratinjau', [HalamanController::class, 'pratinjau'])->name('pratinjau');
    Route::get('/beranda/visual', [HalamanController::class, 'visual'])->name('visual');
    Route::get('/peringatan', [HalamanController::class, 'peringatan'])->name('peringatan');
    Route::get('/air', [HalamanController::class, 'air'])->name('air');
    Route::get('/air/kekeruhan', [HalamanController::class, 'kekeruhanAir'])->name('air.kekeruhan');
    Route::get('/cahaya', [HalamanController::class, 'cahaya'])->name('cahaya');
    Route::get('/cahaya/led', [HalamanController::class, 'led'])->name('led');
    Route::get('/kamera', [HalamanController::class, 'kamera'])->name('kamera');
    Route::get('/kamera/ambil', [HalamanController::class, 'ambilKamera'])->name('kamera.ambil');
    Route::get('/kamera/penumpukan', [HalamanController::class, 'penumpukan'])->name('kamera.penumpukan');
    Route::get('/riwayat', [HalamanController::class, 'riwayat'])->name('riwayat');
    Route::get('/riwayat/waktu-pencatatan', [HalamanController::class, 'waktuPencatatan'])->name('riwayat.waktu');
    Route::get('/riwayat/grafik', [HalamanController::class, 'riwayatGrafik'])->name('riwayat.grafik');
    Route::get('/perangkat', [HalamanController::class, 'perangkat'])->name('perangkat');
    Route::get('/perangkat/konektivitas', [HalamanController::class, 'konektivitas'])->name('perangkat.konektivitas');
    Route::get('/pengaturan', [HalamanController::class, 'pengaturan'])->name('pengaturan');
    Route::get('/pengaturan/pengguna', [HalamanController::class, 'pengguna'])->name('pengaturan.pengguna');

    Route::get('/firebase/token', [KontrolController::class, 'token'])->name('firebase.token');
    Route::post('/kontrol/ambil', [KontrolController::class, 'ambil'])->name('kontrol.ambil');
    Route::post('/kontrol/led', [KontrolController::class, 'led'])->name('kontrol.led');
    Route::post('/kontrol/interval', [KontrolController::class, 'interval'])->name('kontrol.interval');

    Route::post('/kamera/ambil', [AmbilDataController::class, 'ambil'])->name('kamera.ambil.proses');
    Route::put('/kamera/interval', [AmbilDataController::class, 'ubahInterval'])->name('kamera.interval.update');
    Route::get('/kamera/interval', [AmbilDataController::class, 'statusInterval'])->name('kamera.interval.status');
});