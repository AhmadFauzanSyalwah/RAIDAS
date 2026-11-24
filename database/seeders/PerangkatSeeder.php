<?php

namespace Database\Seeders;

use App\Models\PerangkatIot;
use Illuminate\Database\Seeder;

class PerangkatSeeder extends Seeder
{
    public function run(): void
    {
        $lokasi = config('raidas.lokasi');

        foreach ([
            ['ESP32-S3 DevKitC-1', 'mikrokontroler'],
            ['Kamera OV2640', 'kamera'],
            ['Ultrasonik AJ-SR04M', 'sensor_ketinggian'],
            ['Sensor kekeruhan', 'sensor_kekeruhan'],
            ['BH1750', 'sensor_cahaya'],
            ['LED HPL 3W', 'lampu'],
        ] as [$nama, $jenis]) {
            PerangkatIot::firstOrCreate(
                ['nama_perangkat' => $nama],
                ['jenis_perangkat' => $jenis, 'lokasi' => $lokasi, 'status_perangkat' => 'Belum terhubung'],
            );
        }
    }
}
