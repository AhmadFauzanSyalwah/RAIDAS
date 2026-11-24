<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenumpukanSampah extends Model
{
    protected $table = 'penumpukan_sampah';

    protected $primaryKey = 'id_penumpukan';

    public $timestamps = false;

    protected $guarded = [];
}
