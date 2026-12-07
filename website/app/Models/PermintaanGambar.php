<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermintaanGambar extends Model
{
    protected $table = 'permintaan_gambar';

    protected $primaryKey = 'id_permintaan';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['waktu_permintaan' => 'datetime'];
    }
}
