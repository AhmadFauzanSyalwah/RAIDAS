<?php

namespace Tests\Unit;

use App\Support\Klasifikasi;
use Tests\TestCase;

class KlasifikasiTest extends TestCase
{
    public function test_ketinggian_air_mengikuti_contoh_di_desain(): void
    {
        $this->assertSame('Aman', Klasifikasi::air(42));
        $this->assertSame('Netral', Klasifikasi::air(55));
        $this->assertSame('Bahaya', Klasifikasi::air(100));
    }

    public function test_status_keseluruhan_memakai_komponen_terburuk(): void
    {
        $this->assertSame('Aman', Klasifikasi::keseluruhan('Aman', 'Rendah', 'Rendah'));
        $this->assertSame('Netral', Klasifikasi::keseluruhan('Netral', 'Rendah', 'Sedang'));
        $this->assertSame('Bahaya', Klasifikasi::keseluruhan('Bahaya', Klasifikasi::kekeruhan(90), 'Banyak'));
        $this->assertSame('Aman', Klasifikasi::keseluruhan('Aman', 'Rendah', null));
    }

    public function test_sampah_tanpa_hasil_yolo_tidak_diklasifikasikan(): void
    {
        $this->assertNull(Klasifikasi::sampah(null));
        $this->assertSame('Rendah', Klasifikasi::sampah(8));
        $this->assertSame('Banyak', Klasifikasi::sampah(45));
    }

    public function test_cahaya_dan_format_angka(): void
    {
        $this->assertSame('Gelap', Klasifikasi::cahaya(10));
        $this->assertSame('Terang', Klasifikasi::cahaya(420));
        $this->assertSame('42', Klasifikasi::angka(42.0));
        $this->assertSame('42,5', Klasifikasi::angka(42.5));
        $this->assertSame('–', Klasifikasi::angka(null));
    }
}
