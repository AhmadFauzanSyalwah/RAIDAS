<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataSensor extends Model
{
    protected $table = 'data_sensor';

    protected $primaryKey = 'id_data';

    public $timestamps = false;

    protected $guarded = [];
}
