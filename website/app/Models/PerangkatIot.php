<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerangkatIot extends Model
{
    protected $table = 'perangkat_iot';

    protected $primaryKey = 'id_perangkat';

    public $timestamps = false;

    protected $guarded = [];

    public static function utama(): ?self
    {
        return static::where('jenis_perangkat', 'mikrokontroler')->first();
    }
}
