<?php

return [
    'device_key' => env('RAIDAS_DEVICE_KEY', 'raidas-01'),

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

    // Ambang awal dicocokkan dengan contoh baris di desain (42 cm Aman, 55 cm
    // Netral, 100 cm Bahaya). Kalibrasi ulang dengan pengukuran di saluran asli.
    'ambang' => [
        'air' => ['netral' => 50, 'bahaya' => 80],
        'kekeruhan' => ['sedang' => 25, 'tinggi' => 75],
        'sampah' => ['sedang' => 15, 'banyak' => 40],
        'gelap_lux' => 50,
    ],

    'fastapi' => [
        'base_url' => rtrim(env('FASTAPI_BASE_URL', 'http://192.168.100.25:8000'), '/'),
        'timeout'  => (int) env('FASTAPI_TIMEOUT', 10),
    ],
];