<?php

namespace App\Support;

class Klasifikasi
{
    public static function air(float $cm): string
    {
        $a = config('raidas.ambang.air');

        return $cm >= $a['bahaya'] ? 'Bahaya' : ($cm >= $a['netral'] ? 'Netral' : 'Aman');
    }

    public static function kekeruhan(float $ntu): string
    {
        $a = config('raidas.ambang.kekeruhan');

        return $ntu >= $a['tinggi'] ? 'Tinggi' : ($ntu >= $a['sedang'] ? 'Sedang' : 'Rendah');
    }

    public static function sampah(?float $areaPersen): ?string
    {
        if ($areaPersen === null) {
            return null;
        }
        $a = config('raidas.ambang.sampah');

        return $areaPersen >= $a['banyak'] ? 'Banyak' : ($areaPersen >= $a['sedang'] ? 'Sedang' : 'Rendah');
    }

    public static function cahaya(float $lux): string
    {
        return $lux < config('raidas.ambang.gelap_lux') ? 'Gelap' : 'Terang';
    }

    /** Status keseluruhan mengikuti komponen yang paling buruk. */
    public static function keseluruhan(string $air, string $kekeruhan, ?string $sampah): string
    {
        $skor = max(
            ['Aman' => 0, 'Netral' => 1, 'Bahaya' => 2][$air],
            ['Rendah' => 0, 'Sedang' => 1, 'Tinggi' => 2][$kekeruhan],
            $sampah === null ? 0 : ['Rendah' => 0, 'Sedang' => 1, 'Banyak' => 2][$sampah],
        );

        return ['Aman', 'Netral', 'Bahaya'][$skor];
    }

    public static function angka(?float $nilai): string
    {
        if ($nilai === null) {
            return '–';
        }

        return rtrim(rtrim(number_format($nilai, 1, ',', ''), '0'), ',');
    }

    public static function kelasBadge(?string $label): string
    {
        if ($label === null || trim($label) === '') {
            return 'nt';
        }

        return match (strtolower(trim($label))) {
            'aman', 'rendah', 'aktif', 'bersih' => 'sf',
            'netral', 'sedang', 'siaga', 'menyala', 'kotor' => 'wb',
            'bahaya', 'tinggi', 'banyak', 'tidak aktif', 'penuh' => 'db',
            default => 'nt',
        };
    }
}