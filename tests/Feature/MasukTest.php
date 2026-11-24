<?php

namespace Tests\Feature;

use App\Models\Operator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasukTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/beranda')->assertRedirect('/masuk');
        $this->get('/')->assertRedirect('/beranda');
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan(): void
    {
        Operator::create(['nama_operator' => 'Operator RAIDAS', 'username' => 'operator', 'password' => 'rahasia-123']);

        $this->from('/masuk')->post('/masuk', ['username' => 'operator', 'password' => 'salah'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_operator_bisa_masuk_dan_melihat_beranda_kosong(): void
    {
        Operator::create(['nama_operator' => 'Operator RAIDAS', 'username' => 'operator', 'password' => 'rahasia-123']);

        $this->post('/masuk', ['username' => 'operator', 'password' => 'rahasia-123'])->assertRedirect('/beranda');
        $this->get('/beranda')->assertOk()->assertSee('Belum ada data dari perangkat.');
    }
}
