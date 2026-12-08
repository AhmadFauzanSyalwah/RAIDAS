<?php

return [
    'device_key' => env('RAIDAS_DEVICE_KEY', 'raidas-01'),

    // ID perangkat ESP32-CAM untuk proses capture.
    'camera_device_id' => env('RAIDAS_CAMERA_DEVICE_ID', 'esp32-01'),

    'lokasi' => 'Jl. Bau Massepe, Parepare',

    'interval_menit' => 60,

    'tunggu_permintaan_detik' => 120,

    'fungsi_perangkat' => [
        'mikrokontroler' => 'Mikrokontroler utama',
        'kamera' => 'Data visual saluran',
        'sensor_ketinggian' => 'Ketinggian air',
        'sensor_kekeruhan' => 'Kekeruhan air',
        'sensor_cahaya' => 'Intensitas cahaya',
        'lampu' => 'Pencahayaan tambahan',
    ],

    // Ambang pemantauan.
    'ambang' => [
        'air' => ['netral' => 50, 'bahaya' => 80],
        'kekeruhan' => ['sedang' => 25, 'tinggi' => 75],
        'sampah' => ['sedang' => 15, 'banyak' => 40],
        'gelap_lux' => 50,
    ],

    // Koneksi ke IoT Backend untuk kamera dan scheduler.
    'camera_backend' => [
        'base_url' => rtrim(
            env(
                'RAIDAS_CAMERA_BACKEND_URL',
                'http://iot-backend:8000'
            ),
            '/'
        ),
    ],

    // URL publik CNN untuk gambar yang ditampilkan browser.
    'cnn_public_url' => rtrim(
        env('RAIDAS_CNN_PUBLIC_URL', 'http://localhost:8001'),
        '/'
    ),

    // Koneksi internal Website ke CNN Backend.
    'fastapi' => [
        'base_url' => rtrim(
            env('FASTAPI_URL', 'http://cnn-backend:8001'),
            '/'
        ),
        'timeout' => (int) env('FASTAPI_TIMEOUT', 10),
    ],
];
