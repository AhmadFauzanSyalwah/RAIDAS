<?php

namespace Tests\Feature;

use App\Models\Pemantauan;
use App\Models\PerangkatIot;
use App\Services\PencatatPembacaan;
use Database\Seeders\PerangkatSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PencatatPembacaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembacaan_bahaya_tersimpan_lengkap_dan_tidak_ganda(): void
    {
        $this->seed(PerangkatSeeder::class);
        $perangkat = PerangkatIot::utama();
        $data = [
            'captured_at' => 1793000000,
            'water_cm' => 100,
            'turbidity_ntu' => 90,
            'lux' => 420,
            'led_on' => false,
        ];

        $p = app(PencatatPembacaan::class)->simpan($perangkat, $data);

        $this->assertNotNull($p);
        $this->assertSame('Bahaya', $p->status->status_kondisi);
        $this->assertSame('Otomatis', $p->jenis_pemantauan);
        $this->assertEquals(100, $p->dataSensor->ketinggian_air);
        $this->assertNull(app(PencatatPembacaan::class)->simpan($perangkat, $data));
        $this->assertSame(1, Pemantauan::count());
    }

    public function test_data_tidak_lengkap_dilewati(): void
    {
        $this->seed(PerangkatSeeder::class);

        $this->assertNull(app(PencatatPembacaan::class)->simpan(PerangkatIot::utama(), ['captured_at' => 1793000000, 'water_cm' => 40]));
        $this->assertSame(0, Pemantauan::count());
    }
}
